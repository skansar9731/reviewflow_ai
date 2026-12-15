<?php

namespace App\Services\Subscriptions;

use App\Models\BusinessSubscription;
use App\Models\SubscriptionLog;
use App\Models\SubscriptionPayment;
use App\Services\Invoices\InvoiceGenerationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Razorpay payment gateway service.
 *
 * Security invariants:
 * - Never trust amounts from the browser; always compute paise from DB plan/subscription.
 * - Never expose key_secret or webhook_secret to frontend code.
 * - Activate subscriptions only after server-side signature verification.
 * - Process callbacks and webhooks idempotently via gateway_payment_id + row lock.
 */
class RazorpayGatewayService
{
    public function __construct(
        private readonly ?InvoiceGenerationService $invoiceGenerator = null,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) config('services.razorpay.enabled', false);
    }

    public function isConfigured(): bool
    {
        return $this->isEnabled()
            && $this->keyId() !== ''
            && (string) config('services.razorpay.key_secret', '') !== '';
    }

    public function keyId(): string
    {
        return trim((string) config('services.razorpay.key_id', ''));
    }

    /**
     * Create a Razorpay order on the server using the database-backed amount.
     *
     * @return array{order_id: string, amount_paise: int, currency: string, key_id: string}
     */
    public function createOrder(BusinessSubscription $subscription, SubscriptionPayment $payment): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Payment Gateway Unavailable');
        }

        $amountPaise = (int) round(((float) $payment->amount) * 100);
        if ($amountPaise <= 0) {
            throw new RuntimeException('Invalid subscription amount.');
        }

        $currency = strtoupper((string) ($payment->currency ?: 'INR'));
        $receipt = sprintf('sub_%d_pay_%d', $subscription->getKey(), $payment->getKey());

        $response = Http::withBasicAuth($this->keyId(), (string) config('services.razorpay.key_secret'))
            ->timeout(12)
            ->acceptJson()
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountPaise,
                'currency' => $currency,
                'receipt' => $receipt,
                'notes' => [
                    'business_id' => (string) $subscription->business_id,
                    'business_subscription_id' => (string) $subscription->getKey(),
                    'subscription_payment_id' => (string) $payment->getKey(),
                ],
            ]);

        if (! $response->successful() || ! is_string($response->json('id'))) {
            throw new RuntimeException('Unable to create Razorpay payment order. Please try again later.');
        }

        $orderId = (string) $response->json('id');

        $payment->update([
            'gateway' => SubscriptionPayment::GATEWAY_RAZORPAY,
            'gateway_order_id' => $orderId,
            'gateway_payload' => $response->json(),
        ]);

        return [
            'order_id' => $orderId,
            'amount_paise' => $amountPaise,
            'currency' => $currency,
            'key_id' => $this->keyId(),
        ];
    }

    public function verifyCheckoutSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = (string) config('services.razorpay.key_secret', '');
        if ($secret === '' || $orderId === '' || $paymentId === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);

        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $rawPayload, string $signature): bool
    {
        $webhookSecret = (string) config('services.razorpay.webhook_secret', '');
        if ($webhookSecret === '' || $rawPayload === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawPayload, $webhookSecret);

        return hash_equals($expected, $signature);
    }

    /**
     * Idempotent payment activation after verified Razorpay payment or webhook.
     *
     * @param  array<string, mixed>  $payload
     */
    public function activateFromVerifiedPayment(
        BusinessSubscription $subscription,
        string $orderId,
        string $paymentId,
        ?string $signature = null,
        array $payload = [],
    ): SubscriptionPayment {
        $payment = DB::transaction(function () use ($subscription, $orderId, $paymentId, $signature, $payload): SubscriptionPayment {
            $existingByGatewayId = $this->findExistingPayment($paymentId);
            if ($existingByGatewayId && $existingByGatewayId->payment_status === SubscriptionPayment::STATUS_PAID) {
                return $existingByGatewayId;
            }

            /** @var BusinessSubscription $locked */
            $locked = BusinessSubscription::query()->lockForUpdate()->findOrFail($subscription->getKey());

            $alreadyPaid = SubscriptionPayment::query()
                ->where('business_subscription_id', $locked->getKey())
                ->where('payment_status', SubscriptionPayment::STATUS_PAID)
                ->first();

            if ($locked->payment_status === BusinessSubscription::PAYMENT_PAID && $alreadyPaid) {
                return $alreadyPaid;
            }

            $pendingPayment = SubscriptionPayment::query()
                ->where('business_subscription_id', $locked->getKey())
                ->where(function ($q) use ($orderId): void {
                    $q->where('gateway_order_id', $orderId)
                        ->orWhere('payment_status', SubscriptionPayment::STATUS_PENDING);
                })
                ->latest('id')
                ->first();

            $attributes = [
                'business_id' => $locked->business_id,
                'business_subscription_id' => $locked->getKey(),
                'plan_id' => $locked->plan_id,
                'payment_method' => SubscriptionPayment::METHOD_RAZORPAY,
                'payment_status' => SubscriptionPayment::STATUS_PAID,
                'payment_date' => now()->toDateString(),
                'reference_id' => $paymentId,
                'gateway' => SubscriptionPayment::GATEWAY_RAZORPAY,
                'gateway_order_id' => $orderId,
                'gateway_payment_id' => $paymentId,
                'gateway_signature' => $signature,
                'gateway_payload' => $payload ?: null,
                'paid_at' => now(),
            ];

            if ($pendingPayment) {
                $pendingPayment->update($attributes);
                $payment = $pendingPayment->fresh();
            } else {
                $payment = SubscriptionPayment::create([
                    ...$attributes,
                    'amount' => $locked->amount,
                    'currency' => $locked->currency,
                ]);
            }

            $locked->update([
                'subscription_status' => BusinessSubscription::STATUS_ACTIVE,
                'payment_status' => BusinessSubscription::PAYMENT_PAID,
                'payment_method' => SubscriptionPayment::METHOD_RAZORPAY,
            ]);

            SubscriptionLog::create([
                'business_id' => $locked->business_id,
                'business_subscription_id' => $locked->getKey(),
                'actor_id' => null,
                'action' => SubscriptionLog::ACTION_PAYMENT_RECEIVED,
                'description' => sprintf(
                    'Verified Razorpay payment %s (Order: %s) of %s %s. Subscription activated.',
                    $paymentId,
                    $orderId,
                    $locked->currency,
                    number_format((float) $locked->amount, 2)
                ),
                'metadata' => ['order_id' => $orderId, 'payment_id' => $paymentId],
                'created_at' => now(),
            ]);

            return $payment;
        });

        ($this->invoiceGenerator ?? app(InvoiceGenerationService::class))
            ->generateSafelyForPayment($payment);

        return $payment->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function markPaymentFailed(
        BusinessSubscription $subscription,
        ?string $orderId = null,
        ?string $paymentId = null,
        array $payload = [],
    ): void {
        DB::transaction(function () use ($subscription, $orderId, $paymentId, $payload): void {
            /** @var BusinessSubscription $locked */
            $locked = BusinessSubscription::query()->lockForUpdate()->findOrFail($subscription->getKey());

            if ($locked->payment_status === BusinessSubscription::PAYMENT_PAID) {
                return;
            }

            $pendingPayment = SubscriptionPayment::query()
                ->where('business_subscription_id', $locked->getKey())
                ->where('payment_status', SubscriptionPayment::STATUS_PENDING)
                ->latest('id')
                ->first();

            if ($pendingPayment) {
                $pendingPayment->update([
                    'payment_status' => SubscriptionPayment::STATUS_FAILED,
                    'gateway_order_id' => $orderId ?? $pendingPayment->gateway_order_id,
                    'gateway_payment_id' => $paymentId ?? $pendingPayment->gateway_payment_id,
                    'gateway_payload' => $payload ?: $pendingPayment->gateway_payload,
                ]);
            }

            $locked->update([
                'payment_status' => BusinessSubscription::PAYMENT_FAILED,
            ]);
        });
    }

    public function findExistingPayment(string $gatewayPaymentId): ?SubscriptionPayment
    {
        return SubscriptionPayment::query()
            ->where('gateway_payment_id', $gatewayPaymentId)
            ->first();
    }
}
