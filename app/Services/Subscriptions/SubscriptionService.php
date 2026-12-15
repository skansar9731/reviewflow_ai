<?php

namespace App\Services\Subscriptions;

use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\SubscriptionLog;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function addCalendarMonths(CarbonInterface $date, int $months): CarbonImmutable
    {
        return CarbonImmutable::instance($date)->startOfDay()->addMonthsNoOverflow($months);
    }

    /**
     * @param  array{starts_at?: string|CarbonInterface|null, mark_as_paid?: bool, payment_method?: string|null, payment_date?: string|null, reference_id?: string|null, amount?: float|int|string|null, notes?: string|null}  $options
     */
    public function assignPlan(
        Business $business,
        SubscriptionPlan $plan,
        User $admin,
        array $options = [],
    ): BusinessSubscription {
        return DB::transaction(function () use ($business, $plan, $admin, $options): BusinessSubscription {
            $startsAt = isset($options['starts_at'])
                ? CarbonImmutable::parse($options['starts_at'])->startOfDay()
                : CarbonImmutable::today();

            $expiresAt = $this->addCalendarMonths($startsAt, $plan->duration_months);
            $markAsPaid = (bool) ($options['mark_as_paid'] ?? false);
            $amount = isset($options['amount']) && $options['amount'] !== ''
                ? round((float) $options['amount'], 2)
                : round((float) $plan->price, 2);
            $paymentMethod = $options['payment_method'] ?? ($markAsPaid ? SubscriptionPayment::METHOD_CASH : null);

            $previous = BusinessSubscription::query()
                ->where('business_id', $business->getKey())
                ->latest('id')
                ->first();

            if ($previous && in_array($previous->subscription_status, [BusinessSubscription::STATUS_ACTIVE, BusinessSubscription::STATUS_PENDING], true)) {
                $previous->update([
                    'subscription_status' => BusinessSubscription::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                ]);
            }

            $subscription = BusinessSubscription::create([
                'business_id' => $business->getKey(),
                'plan_id' => $plan->getKey(),
                'previous_subscription_id' => $previous?->getKey(),
                'assigned_by' => $admin->getKey(),
                'starts_at' => $startsAt->toDateString(),
                'expires_at' => $expiresAt->toDateString(),
                'subscription_status' => $markAsPaid
                    ? BusinessSubscription::STATUS_ACTIVE
                    : BusinessSubscription::STATUS_PENDING,
                'payment_status' => $markAsPaid
                    ? BusinessSubscription::PAYMENT_PAID
                    : BusinessSubscription::PAYMENT_PENDING,
                'payment_method' => $paymentMethod,
                'amount' => $amount,
                'currency' => $plan->currency,
                'notes' => $options['notes'] ?? null,
            ]);

            SubscriptionPayment::create([
                'business_id' => $business->getKey(),
                'business_subscription_id' => $subscription->getKey(),
                'plan_id' => $plan->getKey(),
                'recorded_by' => $markAsPaid ? $admin->getKey() : null,
                'amount' => $amount,
                'currency' => $plan->currency,
                'payment_method' => $paymentMethod ?? SubscriptionPayment::METHOD_CASH,
                'payment_status' => $markAsPaid
                    ? SubscriptionPayment::STATUS_PAID
                    : SubscriptionPayment::STATUS_PENDING,
                'payment_date' => $markAsPaid
                    ? ($options['payment_date'] ?? $startsAt->toDateString())
                    : null,
                'reference_id' => $options['reference_id'] ?? null,
                'gateway' => SubscriptionPayment::GATEWAY_MANUAL,
                'notes' => $options['notes'] ?? null,
                'paid_at' => $markAsPaid ? now() : null,
            ]);

            $this->log(
                $business,
                $subscription,
                $admin,
                SubscriptionLog::ACTION_ASSIGNED,
                sprintf(
                    'Assigned %s plan (%s to %s) — %s.',
                    $plan->name,
                    $startsAt->format('Y-m-d'),
                    $expiresAt->format('Y-m-d'),
                    $markAsPaid ? 'Paid & Active' : 'Pending Payment'
                ),
                null,
                ['plan_id' => $plan->getKey(), 'amount' => $amount, 'paid' => $markAsPaid]
            );

            return $subscription->fresh(['plan', 'payments', 'logs']);
        });
    }

    /**
     * Create a pending self-service subscription and payment without disturbing any currently active subscription.
     *
     * @return array{subscription: BusinessSubscription, payment: SubscriptionPayment}
     */
    public function initiateCustomerCheckout(
        Business $business,
        SubscriptionPlan $plan,
        User $customer,
    ): array {
        return DB::transaction(function () use ($business, $plan, $customer): array {
            $today = CarbonImmutable::today();
            $currentValid = $business->activeSubscription($today);
            $latestAny = $business->subscriptions()->first();

            $startsAt = $currentValid && $currentValid->expires_at
                ? CarbonImmutable::instance($currentValid->expires_at)->startOfDay()
                : $today;

            $expiresAt = $this->addCalendarMonths($startsAt, $plan->duration_months);
            $amount = round((float) $plan->price, 2);

            $subscription = BusinessSubscription::create([
                'business_id' => $business->getKey(),
                'plan_id' => $plan->getKey(),
                'previous_subscription_id' => $latestAny?->getKey(),
                'assigned_by' => $customer->getKey(),
                'starts_at' => $startsAt->toDateString(),
                'expires_at' => $expiresAt->toDateString(),
                'subscription_status' => BusinessSubscription::STATUS_PENDING,
                'payment_status' => BusinessSubscription::PAYMENT_PENDING,
                'payment_method' => SubscriptionPayment::METHOD_RAZORPAY,
                'amount' => $amount,
                'currency' => $plan->currency,
            ]);

            $payment = SubscriptionPayment::create([
                'business_id' => $business->getKey(),
                'business_subscription_id' => $subscription->getKey(),
                'plan_id' => $plan->getKey(),
                'recorded_by' => null,
                'amount' => $amount,
                'currency' => $plan->currency,
                'payment_method' => SubscriptionPayment::METHOD_RAZORPAY,
                'payment_status' => SubscriptionPayment::STATUS_PENDING,
                'gateway' => SubscriptionPayment::GATEWAY_RAZORPAY,
            ]);

            $this->log(
                $business,
                $subscription,
                $customer,
                SubscriptionLog::ACTION_ASSIGNED,
                sprintf('Customer initiated %s plan checkout (%s to %s) — Pending Payment.', $plan->name, $startsAt->format('Y-m-d'), $expiresAt->format('Y-m-d')),
                null,
                ['plan_id' => $plan->getKey(), 'amount' => $amount, 'self_service' => true]
            );

            return [
                'subscription' => $subscription->fresh(['plan', 'business']),
                'payment' => $payment,
            ];
        });
    }

    /**
     * @param  array{mark_as_paid?: bool, payment_method?: string|null, reference_id?: string|null, notes?: string|null}  $options
     */
    public function changePlan(
        BusinessSubscription $current,
        SubscriptionPlan $newPlan,
        User $admin,
        array $options = [],
    ): BusinessSubscription {
        return DB::transaction(function () use ($current, $newPlan, $admin, $options): BusinessSubscription {
            $today = CarbonImmutable::today();
            $markAsPaid = (bool) ($options['mark_as_paid'] ?? false);
            $startsAt = $today;
            $expiresAt = $this->addCalendarMonths($startsAt, $newPlan->duration_months);
            $amount = round((float) $newPlan->price, 2);
            $paymentMethod = $options['payment_method'] ?? ($markAsPaid ? SubscriptionPayment::METHOD_CASH : null);

            if (in_array($current->subscription_status, [BusinessSubscription::STATUS_ACTIVE, BusinessSubscription::STATUS_PENDING], true)) {
                $current->update([
                    'subscription_status' => BusinessSubscription::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                ]);
            }

            $next = BusinessSubscription::create([
                'business_id' => $current->business_id,
                'plan_id' => $newPlan->getKey(),
                'previous_subscription_id' => $current->getKey(),
                'assigned_by' => $admin->getKey(),
                'starts_at' => $startsAt->toDateString(),
                'expires_at' => $expiresAt->toDateString(),
                'subscription_status' => $markAsPaid
                    ? BusinessSubscription::STATUS_ACTIVE
                    : BusinessSubscription::STATUS_PENDING,
                'payment_status' => $markAsPaid
                    ? BusinessSubscription::PAYMENT_PAID
                    : BusinessSubscription::PAYMENT_PENDING,
                'payment_method' => $paymentMethod,
                'amount' => $amount,
                'currency' => $newPlan->currency,
                'notes' => $options['notes'] ?? null,
            ]);

            SubscriptionPayment::create([
                'business_id' => $current->business_id,
                'business_subscription_id' => $next->getKey(),
                'plan_id' => $newPlan->getKey(),
                'recorded_by' => $markAsPaid ? $admin->getKey() : null,
                'amount' => $amount,
                'currency' => $newPlan->currency,
                'payment_method' => $paymentMethod ?? SubscriptionPayment::METHOD_CASH,
                'payment_status' => $markAsPaid
                    ? SubscriptionPayment::STATUS_PAID
                    : SubscriptionPayment::STATUS_PENDING,
                'payment_date' => $markAsPaid ? $today->toDateString() : null,
                'reference_id' => $options['reference_id'] ?? null,
                'gateway' => SubscriptionPayment::GATEWAY_MANUAL,
                'notes' => $options['notes'] ?? null,
                'paid_at' => $markAsPaid ? now() : null,
            ]);

            $this->log(
                $current->business,
                $next,
                $admin,
                SubscriptionLog::ACTION_PLAN_CHANGED,
                sprintf('Changed plan to %s (%s to %s).', $newPlan->name, $startsAt->format('Y-m-d'), $expiresAt->format('Y-m-d')),
                null,
                ['previous_subscription_id' => $current->getKey(), 'new_plan_id' => $newPlan->getKey()]
            );

            return $next->fresh(['plan', 'payments', 'logs']);
        });
    }

    /**
     * Renew from existing expiry if still active; renew from renewalDate if expired.
     *
     * @param  array{renewal_date?: string|CarbonInterface|null, mark_as_paid?: bool, payment_method?: string|null, payment_date?: string|null, reference_id?: string|null, amount?: float|int|string|null, notes?: string|null}  $options
     */
    public function renewSubscription(
        BusinessSubscription $current,
        SubscriptionPlan $plan,
        User $admin,
        array $options = [],
    ): BusinessSubscription {
        return DB::transaction(function () use ($current, $plan, $admin, $options): BusinessSubscription {
            $renewalDate = isset($options['renewal_date'])
                ? CarbonImmutable::parse($options['renewal_date'])->startOfDay()
                : CarbonImmutable::today();

            $isStillValid = $current->subscription_status === BusinessSubscription::STATUS_ACTIVE
                && $current->expires_at !== null
                && $current->expires_at->startOfDay()->greaterThanOrEqualTo($renewalDate);

            // Preserve remaining validity on active subscriptions by extending from existing expiry.
            $startsAt = $isStillValid
                ? CarbonImmutable::instance($current->expires_at)->startOfDay()
                : $renewalDate;

            $expiresAt = $this->addCalendarMonths($startsAt, $plan->duration_months);
            $markAsPaid = (bool) ($options['mark_as_paid'] ?? false);
            $amount = isset($options['amount']) && $options['amount'] !== ''
                ? round((float) $options['amount'], 2)
                : round((float) $plan->price, 2);
            $paymentMethod = $options['payment_method'] ?? ($markAsPaid ? SubscriptionPayment::METHOD_CASH : null);

            if ($current->subscription_status === BusinessSubscription::STATUS_ACTIVE && ! $isStillValid) {
                $current->update(['subscription_status' => BusinessSubscription::STATUS_EXPIRED]);
            }

            $renewed = BusinessSubscription::create([
                'business_id' => $current->business_id,
                'plan_id' => $plan->getKey(),
                'previous_subscription_id' => $current->getKey(),
                'assigned_by' => $admin->getKey(),
                'starts_at' => $startsAt->toDateString(),
                'expires_at' => $expiresAt->toDateString(),
                'subscription_status' => $markAsPaid
                    ? BusinessSubscription::STATUS_ACTIVE
                    : BusinessSubscription::STATUS_PENDING,
                'payment_status' => $markAsPaid
                    ? BusinessSubscription::PAYMENT_PAID
                    : BusinessSubscription::PAYMENT_PENDING,
                'payment_method' => $paymentMethod,
                'amount' => $amount,
                'currency' => $plan->currency,
                'notes' => $options['notes'] ?? null,
            ]);

            SubscriptionPayment::create([
                'business_id' => $current->business_id,
                'business_subscription_id' => $renewed->getKey(),
                'plan_id' => $plan->getKey(),
                'recorded_by' => $markAsPaid ? $admin->getKey() : null,
                'amount' => $amount,
                'currency' => $plan->currency,
                'payment_method' => $paymentMethod ?? SubscriptionPayment::METHOD_CASH,
                'payment_status' => $markAsPaid
                    ? SubscriptionPayment::STATUS_PAID
                    : SubscriptionPayment::PAYMENT_PENDING,
                'payment_date' => $markAsPaid
                    ? ($options['payment_date'] ?? $renewalDate->toDateString())
                    : null,
                'reference_id' => $options['reference_id'] ?? null,
                'gateway' => SubscriptionPayment::GATEWAY_MANUAL,
                'notes' => $options['notes'] ?? null,
                'paid_at' => $markAsPaid ? now() : null,
            ]);

            $this->log(
                $current->business,
                $renewed,
                $admin,
                SubscriptionLog::ACTION_RENEWED,
                sprintf(
                    'Renewed %s plan (%s to %s) from previous #%d.',
                    $plan->name,
                    $startsAt->format('Y-m-d'),
                    $expiresAt->format('Y-m-d'),
                    $current->getKey()
                ),
                null,
                ['previous_subscription_id' => $current->getKey(), 'extended_from_expiry' => $isStillValid]
            );

            return $renewed->fresh(['plan', 'payments', 'logs']);
        });
    }

    public function extendValidity(
        BusinessSubscription $subscription,
        int $days,
        User $admin,
        ?string $notes = null,
    ): BusinessSubscription {
        return DB::transaction(function () use ($subscription, $days, $admin, $notes): BusinessSubscription {
            $base = $subscription->expires_at && $subscription->expires_at->startOfDay()->greaterThan(CarbonImmutable::today())
                ? CarbonImmutable::instance($subscription->expires_at)->startOfDay()
                : CarbonImmutable::today();

            $newExpiry = $base->addDays($days);

            $subscription->update([
                'expires_at' => $newExpiry->toDateString(),
                'subscription_status' => BusinessSubscription::STATUS_ACTIVE,
            ]);

            $this->log(
                $subscription->business,
                $subscription,
                $admin,
                SubscriptionLog::ACTION_EXTENDED,
                sprintf('Extended validity by %d day(s) until %s.%s', $days, $newExpiry->format('Y-m-d'), $notes ? ' ' . $notes : ''),
                null,
                ['days_added' => $days, 'new_expires_at' => $newExpiry->toDateString()]
            );

            return $subscription->fresh();
        });
    }

    /**
     * Record a manual payment and activate subscription idempotently.
     *
     * @param  array{amount: float|int|string, payment_method: string, payment_date: string, reference_id?: string|null, notes?: string|null}  $data
     */
    public function recordManualPayment(
        BusinessSubscription $subscription,
        User $admin,
        array $data,
    ): SubscriptionPayment {
        $payment = DB::transaction(function () use ($subscription, $admin, $data): SubscriptionPayment {
            /** @var BusinessSubscription $locked */
            $locked = BusinessSubscription::query()->lockForUpdate()->findOrFail($subscription->getKey());

            $existingPaid = SubscriptionPayment::query()
                ->where('business_subscription_id', $locked->getKey())
                ->where('payment_status', SubscriptionPayment::STATUS_PAID)
                ->first();

            // Prevent duplicate activation if payment was already processed.
            if ($locked->payment_status === BusinessSubscription::PAYMENT_PAID && $existingPaid) {
                return $existingPaid;
            }

            $amount = round((float) $data['amount'], 2);

            $pendingPayment = SubscriptionPayment::query()
                ->where('business_subscription_id', $locked->getKey())
                ->where('payment_status', SubscriptionPayment::STATUS_PENDING)
                ->latest('id')
                ->first();

            $attributes = [
                'business_id' => $locked->business_id,
                'business_subscription_id' => $locked->getKey(),
                'plan_id' => $locked->plan_id,
                'recorded_by' => $admin->getKey(),
                'amount' => $amount,
                'currency' => $locked->currency,
                'payment_method' => $data['payment_method'],
                'payment_status' => SubscriptionPayment::STATUS_PAID,
                'payment_date' => $data['payment_date'],
                'reference_id' => $data['reference_id'] ?? null,
                'gateway' => SubscriptionPayment::GATEWAY_MANUAL,
                'notes' => $data['notes'] ?? null,
                'paid_at' => now(),
            ];

            if ($pendingPayment) {
                $pendingPayment->update($attributes);
                $payment = $pendingPayment->fresh();
            } else {
                $payment = SubscriptionPayment::create($attributes);
            }

            $locked->update([
                'subscription_status' => BusinessSubscription::STATUS_ACTIVE,
                'payment_status' => BusinessSubscription::PAYMENT_PAID,
                'payment_method' => $data['payment_method'],
                'amount' => $amount,
            ]);

            $this->log(
                $locked->business,
                $locked,
                $admin,
                SubscriptionLog::ACTION_PAYMENT_RECEIVED,
                sprintf(
                    'Manual %s payment of %s %s recorded (Ref: %s). Subscription activated.',
                    $payment->methodLabel(),
                    $locked->currency,
                    number_format($amount, 2),
                    $payment->reference_id ?: 'N/A'
                ),
                null,
                ['payment_id' => $payment->getKey(), 'method' => $payment->payment_method, 'amount' => $amount]
            );

            return $payment;
        });

        app(\App\Services\Invoices\InvoiceGenerationService::class)
            ->generateSafelyForPayment($payment);

        return $payment->fresh();
    }

    public function cancelSubscription(
        BusinessSubscription $subscription,
        User $admin,
        ?string $reason = null,
    ): BusinessSubscription {
        return DB::transaction(function () use ($subscription, $admin, $reason): BusinessSubscription {
            $subscription->update([
                'subscription_status' => BusinessSubscription::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ]);

            $this->log(
                $subscription->business,
                $subscription,
                $admin,
                SubscriptionLog::ACTION_CANCELLED,
                'Subscription cancelled.' . ($reason ? ' Reason: ' . $reason : ''),
                null,
                ['reason' => $reason]
            );

            return $subscription->fresh();
        });
    }

    /**
     * @return array{total: int, active: int, expired: int, expiring_7d: int, pending_payments: int, total_revenue: float}
     */
    public function adminSummary(?CarbonInterface $asOf = null): array
    {
        $today = ($asOf ?? now())->startOfDay();
        $inSevenDays = $today->copy()->addDays(7);

        $total = BusinessSubscription::count();
        $active = BusinessSubscription::query()
            ->where('subscription_status', BusinessSubscription::STATUS_ACTIVE)
            ->whereDate('expires_at', '>=', $today->toDateString())
            ->count();
        $expired = BusinessSubscription::query()
            ->where(function ($q) use ($today): void {
                $q->where('subscription_status', BusinessSubscription::STATUS_EXPIRED)
                    ->orWhere(function ($q2) use ($today): void {
                        $q2->where('subscription_status', BusinessSubscription::STATUS_ACTIVE)
                            ->whereDate('expires_at', '<', $today->toDateString());
                    });
            })
            ->count();
        $expiring7d = BusinessSubscription::query()
            ->where('subscription_status', BusinessSubscription::STATUS_ACTIVE)
            ->whereDate('expires_at', '>=', $today->toDateString())
            ->whereDate('expires_at', '<=', $inSevenDays->toDateString())
            ->count();
        $pendingPayments = SubscriptionPayment::query()
            ->where('payment_status', SubscriptionPayment::STATUS_PENDING)
            ->count();
        $totalRevenue = (float) SubscriptionPayment::query()
            ->where('payment_status', SubscriptionPayment::STATUS_PAID)
            ->sum('amount');

        return [
            'total' => $total,
            'active' => $active,
            'expired' => $expired,
            'expiring_7d' => $expiring7d,
            'pending_payments' => $pendingPayments,
            'total_revenue' => $totalRevenue,
        ];
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        Business $business,
        ?BusinessSubscription $subscription,
        ?User $actor,
        string $action,
        string $description,
        ?string $milestone = null,
        array $metadata = [],
    ): SubscriptionLog {
        return SubscriptionLog::create([
            'business_id' => $business->getKey(),
            'business_subscription_id' => $subscription?->getKey(),
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'milestone' => $milestone,
            'description' => $description,
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ]);
    }
}
