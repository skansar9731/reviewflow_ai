<?php

namespace App\Services\Invoices;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PlatformGstSetting;
use App\Models\SubscriptionPayment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class InvoiceGenerationService
{
    public function __construct(
        private readonly InvoiceNumberingService $numbering,
        private readonly InvoiceSnapshotService $snapshots,
        private readonly GstCalculationService $gstCalculator,
    ) {}

    /**
     * Safely generate an invoice for a verified paid payment without ever failing payment activation.
     *
     * @param  array{customer_gstin?: string|null, customer_billing_address?: string|null, customer_state?: string|null, customer_state_code?: string|null}  $billingOverrides
     */
    public function generateSafelyForPayment(SubscriptionPayment $payment, array $billingOverrides = []): ?Invoice
    {
        try {
            return $this->generateForVerifiedPayment($payment, $billingOverrides);
        } catch (Throwable $e) {
            Log::warning('Automatic GST invoice generation failed; payment preserved for reconciliation.', [
                'subscription_payment_id' => $payment->getKey(),
                'business_subscription_id' => $payment->business_subscription_id,
                'business_id' => $payment->business_id,
                'error' => $e->getMessage(),
            ]);

            SubscriptionPayment::query()
                ->whereKey($payment->getKey())
                ->whereNull('invoice_id')
                ->update([
                    'invoice_generation_status' => 'failed',
                    'invoice_generation_error' => Str::limit($e->getMessage(), 490),
                ]);

            return null;
        }
    }

    /**
     * Idempotently generate an immutable invoice for a verified paid SubscriptionPayment.
     *
     * @param  array{customer_gstin?: string|null, customer_billing_address?: string|null, customer_state?: string|null, customer_state_code?: string|null}  $billingOverrides
     */
    public function generateForVerifiedPayment(SubscriptionPayment $payment, array $billingOverrides = []): Invoice
    {
        try {
            return DB::transaction(function () use ($payment, $billingOverrides): Invoice {
                /** @var SubscriptionPayment $lockedPayment */
                $lockedPayment = SubscriptionPayment::query()
                    ->with(['business.owner', 'business.setting', 'subscription.plan', 'plan'])
                    ->lockForUpdate()
                    ->findOrFail($payment->getKey());

                if ($lockedPayment->payment_status !== SubscriptionPayment::STATUS_PAID) {
                    throw new InvalidArgumentException('Invoices can only be generated for verified paid payments.');
                }

                if ($lockedPayment->invoice_id !== null) {
                    $existing = Invoice::find($lockedPayment->invoice_id);
                    if ($existing) {
                        return $existing;
                    }
                }

                $existingByPayment = Invoice::query()
                    ->where('subscription_payment_id', $lockedPayment->getKey())
                    ->first();

                if ($existingByPayment) {
                    $lockedPayment->update([
                        'invoice_id' => $existingByPayment->getKey(),
                        'invoice_generation_status' => 'generated',
                        'invoice_generation_error' => null,
                    ]);

                    return $existingByPayment;
                }

                $subscription = $lockedPayment->subscription;
                $business = $lockedPayment->business;
                if (! $subscription || ! $business) {
                    throw new InvalidArgumentException('Subscription or business record is missing for this payment.');
                }

                if ((int) $subscription->business_id !== (int) $business->getKey()) {
                    throw new InvalidArgumentException('Payment business does not match subscription business.');
                }

                if ($subscription->subscription_status !== 'active' || $subscription->payment_status !== 'paid') {
                    throw new InvalidArgumentException('Invoices can only be generated after subscription activation.');
                }

                $gstSetting = PlatformGstSetting::query()->latest('id')->first();
                if (! $gstSetting || trim((string) $gstSetting->legal_business_name) === '') {
                    throw new InvalidArgumentException('Business GST Settings must be configured before generating invoices.');
                }

                $preferences = is_array($business->setting?->preferences) ? $business->setting->preferences : [];
                $customerStateCode = $billingOverrides['customer_state_code']
                    ?? ($preferences['billing_state_code'] ?? null);
                $customerState = $billingOverrides['customer_state']
                    ?? ($preferences['billing_state'] ?? ($customerStateCode ? (PlatformGstSetting::INDIAN_STATES[$customerStateCode] ?? null) : null));
                $customerAddress = $billingOverrides['customer_billing_address']
                    ?? ($preferences['billing_address'] ?? null);
                $customerGstin = $billingOverrides['customer_gstin']
                    ?? ($preferences['billing_gstin'] ?? null);

                // Calculate GST BEFORE allocating an invoice number so invalid GST config never consumes a sequence number.
                $tax = $this->gstCalculator->calculate(
                    (string) $lockedPayment->amount,
                    $gstSetting,
                    $customerStateCode ? (string) $customerStateCode : null
                );

                $alloc = $this->numbering->allocateNext($gstSetting);
                $plan = $subscription->plan ?? $lockedPayment->plan;

                $invoice = Invoice::create([
                    ...$this->snapshots->supplierAttributes($gstSetting),
                    ...$this->snapshots->customerAttributes($business, $business->owner, [
                        'customer_gstin' => $customerGstin,
                        'customer_billing_address' => $customerAddress,
                        'customer_state' => $customerState,
                        'customer_state_code' => $customerStateCode,
                    ]),
                    ...$this->snapshots->taxAttributes($gstSetting),
                    ...$this->snapshots->subscriptionPeriodAttributes($subscription),
                    'subscription_payment_id' => $lockedPayment->getKey(),
                    'invoice_number' => $alloc['invoice_number'],
                    'financial_year' => $alloc['financial_year'],
                    'sequence_number' => $alloc['sequence_number'],
                    'invoice_date' => ($lockedPayment->payment_date ?? now())->toDateString(),
                    'invoice_type' => (float) $tax['total_gst_amount'] > 0
                        ? Invoice::TYPE_TAX_INVOICE
                        : Invoice::TYPE_BILL_OF_SUPPLY,
                    'currency' => $lockedPayment->currency ?: ($gstSetting->currency ?: 'INR'),
                    'taxable_amount' => $tax['taxable_amount'],
                    'discount_amount' => '0.00',
                    'cgst_amount' => $tax['cgst_amount'],
                    'sgst_amount' => $tax['sgst_amount'],
                    'igst_amount' => $tax['igst_amount'],
                    'total_gst_amount' => $tax['total_gst_amount'],
                    'grand_total' => $tax['grand_total'],
                    'amount_paid' => $tax['grand_total'],
                    'balance_due' => '0.00',
                    'payment_status' => Invoice::PAYMENT_PAID,
                    'invoice_status' => Invoice::STATUS_ISSUED,
                    'payment_reference' => $lockedPayment->reference_id ?: $lockedPayment->gateway_payment_id,
                    'notes' => $gstSetting->invoice_footer_notes,
                    'issued_at' => now(),
                    'paid_at' => $lockedPayment->paid_at ?? now(),
                    'created_by' => $lockedPayment->recorded_by,
                ]);

                InvoiceItem::create([
                    'invoice_id' => $invoice->getKey(),
                    'subscription_plan_id' => $plan?->getKey(),
                    'description' => $plan ? "{$plan->name} Subscription ({$plan->duration_months} " . Str::plural('month', $plan->duration_months) . ')' : 'Subscription Plan',
                    'quantity' => 1,
                    'unit_price' => $tax['taxable_amount'],
                    'discount_amount' => '0.00',
                    'taxable_amount' => $tax['taxable_amount'],
                    'sac_code' => $tax['sac_code'],
                    'gst_rate' => $tax['gst_rate'],
                    'cgst_amount' => $tax['cgst_amount'],
                    'sgst_amount' => $tax['sgst_amount'],
                    'igst_amount' => $tax['igst_amount'],
                    'line_total' => $tax['grand_total'],
                    'plan_snapshot' => $plan ? $this->snapshots->planSnapshot($plan) : null,
                ]);

                $lockedPayment->update([
                    'invoice_id' => $invoice->getKey(),
                    'invoice_generation_status' => 'generated',
                    'invoice_generation_error' => null,
                ]);

                return $invoice;
            });
        } catch (UniqueConstraintViolationException) {
            return Invoice::query()
                ->where('subscription_payment_id', $payment->getKey())
                ->firstOrFail();
        }
    }
}
