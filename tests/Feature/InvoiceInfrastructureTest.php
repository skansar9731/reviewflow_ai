<?php

use App\Models\Business;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PlatformGstSetting;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Invoices\InvoiceNumberingService;
use App\Services\Invoices\InvoiceSnapshotService;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeGstConfig(array $overrides = []): PlatformGstSetting
{
    return PlatformGstSetting::create(array_merge([
        'legal_business_name' => 'GSM Digital Solutions Pvt Ltd',
        'trade_name' => 'GSM Digital Solutions',
        'gstin' => '27ABCDE1234F1Z5',
        'registered_address' => '101 Tech Park, Pune',
        'state' => 'Maharashtra',
        'state_code' => '27',
        'pin_code' => '411001',
        'business_email' => 'billing@gsmdigitalsolutions.com',
        'business_phone' => '+91 9876543210',
        'country' => 'India',
        'invoice_prefix' => 'GSM',
        'financial_year' => '2026-27',
        'starting_sequence' => 1,
        'number_padding' => 4,
        'reset_policy' => PlatformGstSetting::RESET_FINANCIAL_YEAR,
        'currency' => 'INR',
        'tax_treatment' => PlatformGstSetting::TAX_AUTO_POS,
        'tax_applicable' => false,
    ], $overrides));
}

test('invoice and invoice items persist with customer, business, subscription, and multiple payment relationships', function () {
    $gst = makeGstConfig();
    $owner = User::factory()->create(['name' => 'Owner A', 'email' => 'ownera@example.com']);
    $business = Business::create([
        'owner_id' => $owner->id,
        'name' => 'GSM Digital Solution',
        'slug' => 'gsm-digital-solution',
        'status' => Business::STATUS_ACTIVE,
    ]);
    $plan = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();
    $sub = app(SubscriptionService::class)->assignPlan($business, $plan, $owner, ['mark_as_paid' => true]);

    $numbering = app(InvoiceNumberingService::class);
    $snapshots = app(InvoiceSnapshotService::class);
    $alloc = $numbering->allocateNext($gst);

    $invoice = Invoice::create([
        ...$snapshots->supplierAttributes($gst),
        ...$snapshots->customerAttributes($business, $owner),
        ...$snapshots->taxAttributes($gst),
        'invoice_number' => $alloc['invoice_number'],
        'financial_year' => $alloc['financial_year'],
        'sequence_number' => $alloc['sequence_number'],
        'invoice_date' => '2026-12-12',
        'invoice_type' => Invoice::TYPE_TAX_INVOICE,
        'business_subscription_id' => $sub->id,
        'currency' => 'INR',
        'taxable_amount' => '499.00',
        'grand_total' => '499.00',
        'amount_paid' => '499.00',
        'balance_due' => '0.00',
        'payment_status' => Invoice::PAYMENT_PAID,
        'invoice_status' => Invoice::STATUS_ISSUED,
        'issued_at' => now(),
        'created_by' => $owner->id,
    ]);

    $item = InvoiceItem::create([
        'invoice_id' => $invoice->id,
        'subscription_plan_id' => $plan->id,
        'description' => 'Monthly Subscription Plan',
        'quantity' => 1,
        'unit_price' => '499.00',
        'taxable_amount' => '499.00',
        'line_total' => '499.00',
        'plan_snapshot' => $snapshots->planSnapshot($plan),
    ]);

    $payment = $sub->payments()->firstOrFail();
    $payment->update(['invoice_id' => $invoice->id]);

    $secondPayment = SubscriptionPayment::create([
        'business_id' => $business->id,
        'business_subscription_id' => $sub->id,
        'invoice_id' => $invoice->id,
        'plan_id' => $plan->id,
        'amount' => '0.00',
        'currency' => 'INR',
        'payment_method' => SubscriptionPayment::METHOD_CASH,
        'payment_status' => SubscriptionPayment::STATUS_PAID,
    ]);

    expect($invoice->invoice_number)->toBe('GSM/2026-27/0001')
        ->and($invoice->items)->toHaveCount(1)
        ->and($item->invoice->is($invoice))->toBeTrue()
        ->and($item->plan->is($plan))->toBeTrue()
        ->and($invoice->customer->is($owner))->toBeTrue()
        ->and($invoice->business->is($business))->toBeTrue()
        ->and($invoice->subscription->is($sub))->toBeTrue()
        ->and($invoice->payments)->toHaveCount(2)
        ->and($business->invoices)->toHaveCount(1)
        ->and($sub->invoices)->toHaveCount(1);
});

test('invoice numbering generates sequential numbers, resets on new financial year, and honors never-reset policy', function () {
    $numbering = app(InvoiceNumberingService::class);
    $gst = makeGstConfig([
        'invoice_prefix' => 'GSM',
        'financial_year' => '2026-27',
        'starting_sequence' => 1,
        'number_padding' => 4,
        'reset_policy' => PlatformGstSetting::RESET_FINANCIAL_YEAR,
    ]);

    expect($numbering->allocateNext($gst)['invoice_number'])->toBe('GSM/2026-27/0001')
        ->and($numbering->allocateNext($gst)['invoice_number'])->toBe('GSM/2026-27/0002');

    // Switch financial year -> resets to starting_sequence (0001)
    $gst->update(['financial_year' => '2027-28']);
    expect($numbering->allocateNext($gst->fresh())['invoice_number'])->toBe('GSM/2027-28/0001');

    // Never-reset policy continues sequence across financial years
    $gst->update([
        'reset_policy' => PlatformGstSetting::RESET_NEVER,
        'financial_year' => '2026-27',
    ]);
    expect($numbering->allocateNext($gst->fresh())['invoice_number'])->toBe('GSM/2026-27/0001')
        ->and($numbering->allocateNext($gst->fresh())['invoice_number'])->toBe('GSM/2026-27/0002');

    $gst->update(['financial_year' => '2027-28']);
    expect($numbering->allocateNext($gst->fresh())['invoice_number'])->toBe('GSM/2027-28/0003');
});

test('invoice numbering honors configured starting sequence, padding, and fails safely on invalid financial year', function () {
    $numbering = app(InvoiceNumberingService::class);
    $gst = makeGstConfig([
        'invoice_prefix' => 'GSMD',
        'financial_year' => '2026-27',
        'starting_sequence' => 25,
        'number_padding' => 5,
    ]);

    expect($numbering->allocateNext($gst)['invoice_number'])->toBe('GSMD/2026-27/00025')
        ->and($numbering->allocateNext($gst)['invoice_number'])->toBe('GSMD/2026-27/00026');

    $badGst = makeGstConfig(['financial_year' => 'invalid-fy']);
    expect(fn () => $numbering->allocateNext($badGst))->toThrow(InvalidArgumentException::class);
});

test('database enforces unique invoice numbers and sequential allocations never collide', function () {
    $gst = makeGstConfig();
    $numbering = app(InvoiceNumberingService::class);

    $allocated = [];
    for ($i = 0; $i < 15; $i++) {
        $allocated[] = $numbering->allocateNext($gst)['invoice_number'];
    }
    expect(array_unique($allocated))->toHaveCount(15);

    Invoice::create([
        'invoice_number' => 'GSM/2026-27/0001',
        'financial_year' => '2026-27',
        'sequence_number' => 1,
        'invoice_date' => '2026-12-12',
        'supplier_legal_name' => 'GSM',
        'customer_name' => 'Cust 1',
    ]);

    expect(fn () => Invoice::create([
        'invoice_number' => 'GSM/2026-27/0001',
        'financial_year' => '2026-27',
        'sequence_number' => 1,
        'invoice_date' => '2026-12-12',
        'supplier_legal_name' => 'GSM',
        'customer_name' => 'Cust 2',
    ]))->toThrow(UniqueConstraintViolationException::class);
});

test('issued invoice snapshots remain immutable after supplier settings, plan price, or customer edits', function () {
    $gst = makeGstConfig(['legal_business_name' => 'Original Supplier Ltd', 'gstin' => '27ABCDE1234F1Z5']);
    $owner = User::factory()->create(['name' => 'Original Owner', 'email' => 'orig@example.com']);
    $business = Business::create([
        'owner_id' => $owner->id,
        'name' => 'Original Biz Name',
        'slug' => 'orig-biz-name',
        'status' => Business::STATUS_ACTIVE,
    ]);
    $plan = SubscriptionPlan::where('slug', 'quarterly')->firstOrFail();
    $originalPrice = (string) $plan->price;

    $snapshots = app(InvoiceSnapshotService::class);
    $alloc = app(InvoiceNumberingService::class)->allocateNext($gst);

    $invoice = Invoice::create([
        ...$snapshots->supplierAttributes($gst),
        ...$snapshots->customerAttributes($business, $owner),
        ...$snapshots->taxAttributes($gst),
        'invoice_number' => $alloc['invoice_number'],
        'financial_year' => $alloc['financial_year'],
        'sequence_number' => $alloc['sequence_number'],
        'invoice_date' => '2026-12-12',
        'taxable_amount' => $originalPrice,
        'grand_total' => $originalPrice,
        'invoice_status' => Invoice::STATUS_ISSUED,
        'issued_at' => now(),
    ]);

    $item = InvoiceItem::create([
        'invoice_id' => $invoice->id,
        'subscription_plan_id' => $plan->id,
        'description' => 'Quarterly Plan',
        'quantity' => 1,
        'unit_price' => $originalPrice,
        'taxable_amount' => $originalPrice,
        'line_total' => $originalPrice,
        'plan_snapshot' => $snapshots->planSnapshot($plan),
    ]);

    // Mutate supplier GST settings, plan price, and customer/business profile
    $gst->update(['legal_business_name' => 'Renamed Supplier LLP', 'gstin' => '29XYZAB5678G1Z9']);
    $plan->update(['price' => 9999.00]);
    $business->update(['name' => 'Changed Biz Name']);
    $owner->update(['name' => 'Changed Owner']);

    $invoice->refresh();
    $item->refresh();

    expect($invoice->supplier_legal_name)->toBe('Original Supplier Ltd')
        ->and($invoice->supplier_gstin)->toBe('27ABCDE1234F1Z5')
        ->and($invoice->customer_name)->toBe('Original Biz Name')
        ->and((string) $invoice->grand_total)->toBe($originalPrice)
        ->and((string) $item->unit_price)->toBe($originalPrice);

    // Direct mutation of issued invoice snapshot fields throws LogicException
    expect(fn () => $invoice->update(['grand_total' => '1.00']))->toThrow(LogicException::class);
});

test('invoice preserves exact subscription_start_date and subscription_end_date as immutable snapshots', function () {
    $gst = makeGstConfig();
    $owner = User::factory()->create(['name' => 'Sub Date Owner', 'email' => 'subdate@example.com']);
    $business = Business::create([
        'owner_id' => $owner->id,
        'name' => 'Sub Date Biz',
        'slug' => 'sub-date-biz',
        'status' => Business::STATUS_ACTIVE,
    ]);
    $plan = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();
    $sub = app(SubscriptionService::class)->assignPlan($business, $plan, $owner, [
        'starts_at' => '2026-06-15',
        'mark_as_paid' => true,
    ]);

    $snapshots = app(InvoiceSnapshotService::class);
    $alloc = app(InvoiceNumberingService::class)->allocateNext($gst);

    $invoice = Invoice::create([
        ...$snapshots->supplierAttributes($gst),
        ...$snapshots->customerAttributes($business, $owner),
        ...$snapshots->taxAttributes($gst),
        ...$snapshots->subscriptionPeriodAttributes($sub),
        'invoice_number' => $alloc['invoice_number'],
        'financial_year' => $alloc['financial_year'],
        'sequence_number' => $alloc['sequence_number'],
        'invoice_date' => '2026-06-15',
        'invoice_status' => Invoice::STATUS_ISSUED,
        'issued_at' => now(),
    ]);

    expect($invoice->subscription_start_date?->toDateString())->toBe('2026-06-15')
        ->and($invoice->subscription_end_date?->toDateString())->toBe('2026-07-15');

    // Extending the subscription later must not alter historical invoice snapshot dates
    app(SubscriptionService::class)->extendValidity($sub, 10, $owner);
    $invoice->refresh();

    expect($invoice->subscription_start_date?->toDateString())->toBe('2026-06-15')
        ->and($invoice->subscription_end_date?->toDateString())->toBe('2026-07-15');

    expect(fn () => $invoice->update(['subscription_end_date' => '2026-08-01']))->toThrow(LogicException::class);
});
