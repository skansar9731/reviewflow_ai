<?php

namespace App\Services\Invoices;

use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\PlatformGstSetting;
use App\Models\SubscriptionPlan;
use App\Models\User;

class InvoiceSnapshotService
{
    /**
     * Build immutable supplier snapshot fields from PlatformGstSetting.
     *
     * @return array<string, mixed>
     */
    public function supplierAttributes(PlatformGstSetting $setting): array
    {
        $snapshot = [
            'legal_business_name' => $setting->legal_business_name,
            'trade_name' => $setting->trade_name,
            'gstin' => $setting->gstin,
            'registered_address' => $setting->registered_address,
            'state' => $setting->state,
            'state_code' => $setting->state_code,
            'pin_code' => $setting->pin_code,
            'business_email' => $setting->business_email,
            'business_phone' => $setting->business_phone,
            'country' => $setting->country,
        ];

        return [
            'platform_gst_setting_id' => $setting->getKey(),
            'supplier_legal_name' => (string) ($setting->legal_business_name ?: $setting->trade_name ?: 'GSM DIGITAL SOLUTIONS'),
            'supplier_trade_name' => $setting->trade_name,
            'supplier_gstin' => $setting->gstin,
            'supplier_address' => $setting->registered_address,
            'supplier_state' => $setting->state,
            'supplier_state_code' => $setting->state_code,
            'supplier_pin_code' => $setting->pin_code,
            'supplier_email' => $setting->business_email,
            'supplier_phone' => $setting->business_phone,
            'supplier_country' => $setting->country ?: 'India',
            'supplier_snapshot' => $snapshot,
        ];
    }

    /**
     * Build immutable customer & business snapshot fields.
     *
     * @param  array{customer_gstin?: string|null, customer_billing_address?: string|null, customer_state?: string|null, customer_state_code?: string|null}  $billingOverrides
     * @return array<string, mixed>
     */
    public function customerAttributes(Business $business, ?User $customer = null, array $billingOverrides = []): array
    {
        $owner = $customer ?? $business->owner;

        $snapshot = [
            'business_id' => $business->getKey(),
            'business_name' => $business->name,
            'business_slug' => $business->slug,
            'owner_id' => $owner?->getKey(),
            'owner_name' => $owner?->name,
            'owner_email' => $owner?->email,
            'customer_gstin' => $billingOverrides['customer_gstin'] ?? null,
            'customer_billing_address' => $billingOverrides['customer_billing_address'] ?? null,
            'customer_state' => $billingOverrides['customer_state'] ?? null,
            'customer_state_code' => $billingOverrides['customer_state_code'] ?? null,
        ];

        return [
            'user_id' => $owner?->getKey(),
            'business_id' => $business->getKey(),
            'customer_name' => (string) ($business->name ?: $owner?->name ?: 'Customer'),
            'customer_email' => $owner?->email,
            'customer_gstin' => $billingOverrides['customer_gstin'] ?? null,
            'customer_billing_address' => $billingOverrides['customer_billing_address'] ?? null,
            'customer_state' => $billingOverrides['customer_state'] ?? null,
            'customer_state_code' => $billingOverrides['customer_state_code'] ?? null,
            'customer_snapshot' => $snapshot,
        ];
    }

    /**
     * Build immutable tax & plan snapshot fields.
     *
     * @return array<string, mixed>
     */
    public function taxAttributes(PlatformGstSetting $setting): array
    {
        $snapshot = [
            'sac_code' => $setting->sac_code,
            'gst_rate' => $setting->gst_rate !== null ? (string) $setting->gst_rate : null,
            'cgst_rate' => $setting->cgst_rate !== null ? (string) $setting->cgst_rate : null,
            'sgst_rate' => $setting->sgst_rate !== null ? (string) $setting->sgst_rate : null,
            'igst_rate' => $setting->igst_rate !== null ? (string) $setting->igst_rate : null,
            'tax_treatment' => $setting->tax_treatment,
            'tax_applicable' => $setting->tax_applicable,
            'tax_effective_from' => $setting->tax_effective_from?->toDateString(),
        ];

        return [
            'sac_code' => $setting->sac_code,
            'gst_rate' => $setting->gst_rate,
            'tax_treatment' => $setting->tax_treatment,
            'tax_snapshot' => $snapshot,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function planSnapshot(SubscriptionPlan $plan): array
    {
        return [
            'plan_id' => $plan->getKey(),
            'name' => $plan->name,
            'slug' => $plan->slug,
            'duration_months' => $plan->duration_months,
            'price' => (string) $plan->price,
            'currency' => $plan->currency,
            'description' => $plan->description,
        ];
    }

    /**
     * Copy exact subscription start and expiry dates without recalculation.
     *
     * @return array{business_subscription_id: int, subscription_start_date: string|null, subscription_end_date: string|null}
     */
    public function subscriptionPeriodAttributes(BusinessSubscription $subscription): array
    {
        return [
            'business_subscription_id' => $subscription->getKey(),
            'subscription_start_date' => $subscription->starts_at?->toDateString(),
            'subscription_end_date' => $subscription->expires_at?->toDateString(),
        ];
    }
}
