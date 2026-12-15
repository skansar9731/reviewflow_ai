<?php

use App\Models\Business;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PlatformGstSetting;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Invoices\AmountInWordsService;
use App\Services\Invoices\GstCalculationService;
use App\Services\Invoices\InvoiceNumberingService;
use App\Services\Invoices\InvoiceSnapshotService;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makePdfAdmin(): User
{
    $admin = User::factory()->create(['email' => 'pdf-admin@gsmdigitalsolutions.com']);
    config(['reviewflow.super_admin_emails' => ['pdf-admin@gsmdigitalsolutions.com']]);

    return $admin;
}

function makeTaxSetting(array $overrides = []): PlatformGstSetting
{
    return PlatformGstSetting::create(array_merge([
        'legal_business_name' => 'GSM Digital Solutions Pvt Ltd',
        'trade_name' => 'GSM DIGITAL SOLUTIONS',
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
        'sac_code' => '998314',
        'gst_rate' => '18.00',
        'cgst_rate' => '9.00',
        'sgst_rate' => '9.00',
        'igst_rate' => '18.00',
        'tax_treatment' => PlatformGstSetting::TAX_AUTO_POS,
        'tax_applicable' => true,
    ], $overrides));
}

test('same-state supply calculates CGST and SGST and does not treat unregistered customer as exempt', function () {
    $calc = app(GstCalculationService::class);
    $setting = makeTaxSetting(['state_code' => '27', 'gst_rate' => '18.00', 'cgst_rate' => '9.00', 'sgst_rate' => '9.00']);

    $result = $calc->calculate('1000.00', $setting, '27');

    expect($result['supply_type'])->toBe(GstCalculationService::SUPPLY_INTRA_STATE)
        ->and($result['cgst_amount'])->toBe('90.00')
        ->and($result['sgst_amount'])->toBe('90.00')
        ->and($result['igst_amount'])->toBe('0.00')
        ->and($result['total_gst_amount'])->toBe('180.00')
        ->and($result['grand_total'])->toBe('1180.00');
});

test('inter-state supply calculates IGST using configured rate and rounds accurately', function () {
    $calc = app(GstCalculationService::class);
    // Custom 12% rate (proving rate is never hardcoded to 18%)
    $setting = makeTaxSetting([
        'state_code' => '27',
        'gst_rate' => '12.00',
        'cgst_rate' => '6.00',
        'sgst_rate' => '6.00',
        'igst_rate' => '12.00',
    ]);

    $result = $calc->calculate('499.00', $setting, '29');

    expect($result['supply_type'])->toBe(GstCalculationService::SUPPLY_INTER_STATE)
        ->and($result['cgst_amount'])->toBe('0.00')
        ->and($result['sgst_amount'])->toBe('0.00')
        ->and($result['igst_amount'])->toBe('59.88')
        ->and($result['total_gst_amount'])->toBe('59.88')
        ->and($result['grand_total'])->toBe('558.88');
});

test('missing GST rate or missing place-of-supply fails safely without issuing incorrectly taxed invoice', function () {
    $calc = app(GstCalculationService::class);

    $missingRate = makeTaxSetting(['gst_rate' => null, 'cgst_rate' => null, 'sgst_rate' => null, 'igst_rate' => null]);
    expect(fn () => $calc->calculate('499.00', $missingRate, '27'))->toThrow(InvalidArgumentException::class);

    $missingCustomerState = makeTaxSetting(['state_code' => '27', 'gst_rate' => '18.00']);
    expect(fn () => $calc->calculate('499.00', $missingCustomerState, null))->toThrow(InvalidArgumentException::class);
});

test('amount in words formats Indian currency accurately', function () {
    $words = app(AmountInWordsService::class);

    expect($words->toIndianCurrencyWords('1180.00'))->toBe('Rupees One Thousand One Hundred Eighty Only')
        ->and($words->toIndianCurrencyWords('558.88'))->toBe('Rupees Five Hundred Fifty Eight and Eighty Eight Paise Only');
});

test('super admin can view and download PDF while customer is rejected, and historical invoice PDF stays unchanged', function () {
    $admin = makePdfAdmin();
    $gst = makeTaxSetting(['state_code' => '27', 'gst_rate' => '18.00', 'cgst_rate' => '9.00', 'sgst_rate' => '9.00']);
    $calc = app(GstCalculationService::class);
    $snapshots = app(InvoiceSnapshotService::class);
    $numbering = app(InvoiceNumberingService::class);

    $owner = User::factory()->create(['name' => 'PDF Owner', 'email' => 'pdfowner@example.com']);
    $business = Business::create([
        'owner_id' => $owner->id,
        'name' => 'GSM Digital Solution',
        'slug' => 'gsm-digital-solution',
        'status' => Business::STATUS_ACTIVE,
    ]);
    $plan = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();
    $sub = app(SubscriptionService::class)->assignPlan($business, $plan, $admin, [
        'starts_at' => '2026-12-01',
        'mark_as_paid' => true,
    ]);

    $tax = $calc->calculate((string) $plan->price, $gst, '27');
    $alloc = $numbering->allocateNext($gst);

    $invoice = Invoice::create([
        ...$snapshots->supplierAttributes($gst),
        ...$snapshots->customerAttributes($business, $owner, [
            'customer_billing_address' => 'Pune, Maharashtra',
            'customer_state' => 'Maharashtra',
            'customer_state_code' => '27',
        ]),
        ...$snapshots->taxAttributes($gst),
        ...$snapshots->subscriptionPeriodAttributes($sub),
        'invoice_number' => $alloc['invoice_number'],
        'financial_year' => $alloc['financial_year'],
        'sequence_number' => $alloc['sequence_number'],
        'invoice_date' => '2026-12-12',
        'currency' => 'INR',
        'taxable_amount' => $tax['taxable_amount'],
        'cgst_amount' => $tax['cgst_amount'],
        'sgst_amount' => $tax['sgst_amount'],
        'igst_amount' => $tax['igst_amount'],
        'total_gst_amount' => $tax['total_gst_amount'],
        'grand_total' => $tax['grand_total'],
        'amount_paid' => $tax['grand_total'],
        'balance_due' => '0.00',
        'payment_status' => Invoice::PAYMENT_PAID,
        'invoice_status' => Invoice::STATUS_ISSUED,
        'issued_at' => now(),
    ]);

    InvoiceItem::create([
        'invoice_id' => $invoice->id,
        'subscription_plan_id' => $plan->id,
        'description' => $plan->name . ' Subscription',
        'quantity' => 1,
        'unit_price' => (string) $plan->price,
        'taxable_amount' => $tax['taxable_amount'],
        'sac_code' => $tax['sac_code'],
        'gst_rate' => $tax['gst_rate'],
        'cgst_amount' => $tax['cgst_amount'],
        'sgst_amount' => $tax['sgst_amount'],
        'igst_amount' => $tax['igst_amount'],
        'line_total' => $tax['grand_total'],
        'plan_snapshot' => $snapshots->planSnapshot($plan),
    ]);

    // Mutate current plan price and GST rate -> historical invoice must remain untouched
    $plan->update(['price' => 9999.00]);
    $gst->update(['gst_rate' => '5.00', 'legal_business_name' => 'Changed Legal Name']);

    // Unauthenticated and customer access denied
    $this->get(route('admin.billing.pdf', $invoice))->assertRedirect(route('login'));
    $this->actingAs($owner)->get(route('admin.billing.pdf', $invoice))->assertForbidden();
    $this->actingAs($owner)->get(route('admin.billing.download', $invoice))->assertForbidden();

    // Super Admin View PDF
    $viewResp = $this->actingAs($admin)->get(route('admin.billing.pdf', $invoice));
    $viewResp->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect($viewResp->getContent())->toStartWith('%PDF-');

    // Super Admin Download PDF
    $dlResp = $this->actingAs($admin)->get(route('admin.billing.download', $invoice));
    $dlResp->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect($dlResp->headers->get('Content-Disposition'))->toContain('attachment;')
        ->and($dlResp->getContent())->toStartWith('%PDF-');

    // Rendered PDF HTML uses snapshot values, not changed values, and never mixes CGST/SGST with IGST
    $html = view('invoices.pdf', [
        'invoice' => $invoice->fresh(['items.plan', 'subscription.plan']),
        'amountInWords' => app(AmountInWordsService::class)->toIndianCurrencyWords((string) $invoice->grand_total),
    ])->render();

    expect($html)->toContain('GSM Digital Solutions Pvt Ltd')
        ->and($html)->toContain('588.82')
        ->and($html)->toContain('CGST')
        ->and($html)->toContain('SGST')
        ->and($html)->not->toContain('IGST')
        ->and($html)->not->toContain('Changed Legal Name');
});
