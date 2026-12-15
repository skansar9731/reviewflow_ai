<?php

use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\Invoice;
use App\Models\InvoiceSequence;
use App\Models\PlatformGstSetting;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Invoices\InvoiceGenerationService;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function setupAutoInvoiceEnv(array $gstOverrides = [], ?string $customerStateCode = '27'): array
{
    $admin = User::factory()->create(['email' => 'autoinv-admin@gsmdigitalsolutions.com']);
    config([
        'reviewflow.super_admin_emails' => ['autoinv-admin@gsmdigitalsolutions.com'],
        'services.razorpay.enabled' => true,
        'services.razorpay.key_id' => 'rzp_test_auto',
        'services.razorpay.key_secret' => 'rzp_secret_auto',
        'services.razorpay.webhook_secret' => 'whsec_auto_123',
    ]);

    $gst = PlatformGstSetting::create(array_merge([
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
    ], $gstOverrides));

    $owner = User::factory()->create(['name' => 'Auto Owner', 'email' => 'autoowner@example.com']);
    $business = Business::create([
        'owner_id' => $owner->id,
        'name' => 'GSM Digital Solution',
        'slug' => 'gsm-digital-solution',
        'status' => Business::STATUS_ACTIVE,
    ]);
    $business->users()->attach($owner->id, ['role' => 'owner']);
    $business->setting()->create([
        'is_public_page_enabled' => true,
        'preferences' => $customerStateCode ? ['billing_state_code' => $customerStateCode] : [],
    ]);

    return [$admin, $gst, $owner, $business];
}

test('A, B, O, P, Q, R. verified browser payment generates exactly one invoice with exact subscription dates and correct visibility', function () {
    [$admin, $gst, $owner, $business] = setupAutoInvoiceEnv([], '27');
    $plan = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();

    Http::fake([
        'https://api.razorpay.com/v1/orders' => Http::response([
            'id' => 'order_auto_001',
            'amount' => 49900,
            'currency' => 'INR',
            'status' => 'created',
        ], 200),
    ]);

    // C & D. Checkout initiation (pending) generates NO invoice
    $this->actingAs($owner)
        ->post(route('subscription.checkout'), [
            'business_id' => $business->id,
            'plan_id' => $plan->id,
        ])
        ->assertOk();

    expect(Invoice::count())->toBe(0);

    $sub = BusinessSubscription::where('business_id', $business->id)->latest('id')->firstOrFail();
    $sig = hash_hmac('sha256', 'order_auto_001|pay_auto_001', 'rzp_secret_auto');

    // A & B. Verified payment activates subscription and generates 1 invoice with exact subscription dates
    $this->actingAs($owner)
        ->post(route('subscription.verify'), [
            'business_subscription_id' => $sub->id,
            'razorpay_order_id' => 'order_auto_001',
            'razorpay_payment_id' => 'pay_auto_001',
            'razorpay_signature' => $sig,
        ])
        ->assertRedirect();

    expect(Invoice::count())->toBe(1);
    $invoice = Invoice::firstOrFail();
    $payment = SubscriptionPayment::where('business_subscription_id', $sub->id)->firstOrFail();

    // O. Linked to correct subscription payment & exact subscription dates
    expect($payment->invoice_id)->toBe($invoice->id)
        ->and($invoice->subscription_payment_id)->toBe($payment->id)
        ->and($invoice->subscription_start_date?->toDateString())->toBe($sub->starts_at?->toDateString())
        ->and($invoice->subscription_end_date?->toDateString())->toBe($sub->expires_at?->toDateString())
        ->and($invoice->cgst_amount)->toBe('44.91')
        ->and($invoice->sgst_amount)->toBe('44.91')
        ->and($invoice->igst_amount)->toBe('0.00')
        ->and($invoice->grand_total)->toBe('588.82');

    // P. Visible in customer My Invoices + PDF works
    $this->actingAs($owner)
        ->get(route('invoices.index'))
        ->assertOk()
        ->assertSee($invoice->invoice_number);

    $this->actingAs($owner)
        ->get(route('invoices.pdf', $invoice))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    // Q. Visible in Super Admin Billing
    $this->actingAs($admin)
        ->get(route('admin.billing.index'))
        ->assertOk()
        ->assertSee($invoice->invoice_number);

    // R. Another customer cannot access this invoice or PDF
    $outsider = User::factory()->create(['email' => 'outsider-inv@example.com']);
    $this->actingAs($outsider)->get(route('invoices.pdf', $invoice))->assertForbidden();
    $this->actingAs($outsider)->get(route('invoices.download', $invoice))->assertForbidden();
});

test('C, D, E. failed, cancelled, pending, and invalid-signature payments never generate invoices', function () {
    [$admin, $gst, $owner, $business] = setupAutoInvoiceEnv([], '27');
    $plan = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();

    ['subscription' => $sub, 'payment' => $pay] = app(SubscriptionService::class)
        ->initiateCustomerCheckout($business, $plan, $owner);
    $pay->update(['gateway_order_id' => 'order_fail_01']);

    // E. Invalid signature
    $this->actingAs($owner)
        ->post(route('subscription.verify'), [
            'business_subscription_id' => $sub->id,
            'razorpay_order_id' => 'order_fail_01',
            'razorpay_payment_id' => 'pay_fake_01',
            'razorpay_signature' => 'bad_sig',
        ])
        ->assertRedirect();

    // C. Explicit fail callback
    $this->actingAs($owner)
        ->post(route('subscription.fail'), [
            'business_subscription_id' => $sub->id,
            'razorpay_order_id' => 'order_fail_01',
        ])
        ->assertRedirect();

    expect(Invoice::count())->toBe(0)
        ->and(InvoiceSequence::count())->toBe(0);
});

test('F, G, H, I, J. duplicate browser verify and webhook combinations never generate duplicate invoices or consume extra numbers', function () {
    [$admin, $gst, $owner, $business] = setupAutoInvoiceEnv([], '27');
    $plan = SubscriptionPlan::where('slug', 'quarterly')->firstOrFail();

    // Case H + F: Browser verify first, then duplicate verify, then webhook
    ['subscription' => $sub1, 'payment' => $pay1] = app(SubscriptionService::class)
        ->initiateCustomerCheckout($business, $plan, $owner);
    $pay1->update(['gateway_order_id' => 'order_combo_1']);

    $sig1 = hash_hmac('sha256', 'order_combo_1|pay_combo_1', 'rzp_secret_auto');
    $this->actingAs($owner)->post(route('subscription.verify'), [
        'business_subscription_id' => $sub1->id,
        'razorpay_order_id' => 'order_combo_1',
        'razorpay_payment_id' => 'pay_combo_1',
        'razorpay_signature' => $sig1,
    ])->assertRedirect();

    // F. Repeat browser verify
    $this->actingAs($owner)->post(route('subscription.verify'), [
        'business_subscription_id' => $sub1->id,
        'razorpay_order_id' => 'order_combo_1',
        'razorpay_payment_id' => 'pay_combo_1',
        'razorpay_signature' => $sig1,
    ])->assertRedirect();

    // H. Webhook arrives after browser verify
    $whPayload1 = json_encode([
        'event' => 'payment.captured',
        'payload' => ['payment' => ['entity' => ['id' => 'pay_combo_1', 'order_id' => 'order_combo_1', 'amount' => 139900]]],
    ], JSON_THROW_ON_ERROR);
    $whSig1 = hash_hmac('sha256', $whPayload1, 'whsec_auto_123');

    $this->call('POST', route('webhooks.razorpay'), [], [], [], [
        'HTTP_X_RAZORPAY_SIGNATURE' => $whSig1,
        'CONTENT_TYPE' => 'application/json',
    ], $whPayload1)->assertOk();

    expect(Invoice::count())->toBe(1)
        ->and(InvoiceSequence::firstOrFail()->last_sequence)->toBe(1);

    // Case G + I: Webhook first, duplicate webhook, then browser verify
    ['subscription' => $sub2, 'payment' => $pay2] = app(SubscriptionService::class)
        ->initiateCustomerCheckout($business, $plan, $owner);
    $pay2->update(['gateway_order_id' => 'order_combo_2']);

    $whPayload2 = json_encode([
        'event' => 'payment.captured',
        'payload' => ['payment' => ['entity' => ['id' => 'pay_combo_2', 'order_id' => 'order_combo_2', 'amount' => 139900]]],
    ], JSON_THROW_ON_ERROR);
    $whSig2 = hash_hmac('sha256', $whPayload2, 'whsec_auto_123');

    $this->call('POST', route('webhooks.razorpay'), [], [], [], [
        'HTTP_X_RAZORPAY_SIGNATURE' => $whSig2,
        'CONTENT_TYPE' => 'application/json',
    ], $whPayload2)->assertOk();

    // G. Duplicate webhook
    $this->call('POST', route('webhooks.razorpay'), [], [], [], [
        'HTTP_X_RAZORPAY_SIGNATURE' => $whSig2,
        'CONTENT_TYPE' => 'application/json',
    ], $whPayload2)->assertOk();

    // I. Browser verify after webhook
    $sig2 = hash_hmac('sha256', 'order_combo_2|pay_combo_2', 'rzp_secret_auto');
    $this->actingAs($owner)->post(route('subscription.verify'), [
        'business_subscription_id' => $sub2->id,
        'razorpay_order_id' => 'order_combo_2',
        'razorpay_payment_id' => 'pay_combo_2',
        'razorpay_signature' => $sig2,
    ])->assertRedirect();

    // J. Exactly 2 invoices total, sequence strictly at 2
    expect(Invoice::count())->toBe(2)
        ->and(InvoiceSequence::firstOrFail()->last_sequence)->toBe(2);
});

test('K, L, N. same-state uses CGST+SGST, inter-state uses IGST, and extension leaves issued invoice immutable', function () {
    [$admin, $gst, $owner, $business] = setupAutoInvoiceEnv([], '29'); // Karnataka (inter-state from 27)
    $plan = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();

    ['subscription' => $sub, 'payment' => $pay] = app(SubscriptionService::class)
        ->initiateCustomerCheckout($business, $plan, $owner);
    $pay->update(['gateway_order_id' => 'order_inter_1']);

    $sig = hash_hmac('sha256', 'order_inter_1|pay_inter_1', 'rzp_secret_auto');
    $this->actingAs($owner)->post(route('subscription.verify'), [
        'business_subscription_id' => $sub->id,
        'razorpay_order_id' => 'order_inter_1',
        'razorpay_payment_id' => 'pay_inter_1',
        'razorpay_signature' => $sig,
    ])->assertRedirect();

    $invoice = Invoice::firstOrFail();
    $origEnd = $invoice->subscription_end_date?->toDateString();

    expect($invoice->cgst_amount)->toBe('0.00')
        ->and($invoice->sgst_amount)->toBe('0.00')
        ->and($invoice->igst_amount)->toBe('89.82')
        ->and($invoice->grand_total)->toBe('588.82');

    // N. Extend subscription -> invoice dates remain immutable
    app(SubscriptionService::class)->extendValidity($sub->fresh(), 15, $admin);
    expect($invoice->fresh()->subscription_end_date?->toDateString())->toBe($origEnd);
});

test('M. missing GST configuration preserves verified payment and subscription, logs failure, and allows controlled admin retry', function () {
    [$admin, $gst, $owner, $business] = setupAutoInvoiceEnv([], null); // Missing customer place-of-supply state code!
    $plan = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();

    ['subscription' => $sub, 'payment' => $pay] = app(SubscriptionService::class)
        ->initiateCustomerCheckout($business, $plan, $owner);
    $pay->update(['gateway_order_id' => 'order_missing_pos']);

    $sig = hash_hmac('sha256', 'order_missing_pos|pay_missing_pos', 'rzp_secret_auto');
    $this->actingAs($owner)->post(route('subscription.verify'), [
        'business_subscription_id' => $sub->id,
        'razorpay_order_id' => 'order_missing_pos',
        'razorpay_payment_id' => 'pay_missing_pos',
        'razorpay_signature' => $sig,
    ])->assertRedirect();

    // Payment & subscription succeed, zero fake invoices, failure recorded
    expect($sub->fresh()->subscription_status)->toBe(BusinessSubscription::STATUS_ACTIVE)
        ->and($pay->fresh()->payment_status)->toBe(SubscriptionPayment::STATUS_PAID)
        ->and($pay->fresh()->invoice_generation_status)->toBe('failed')
        ->and(Invoice::count())->toBe(0)
        ->and(InvoiceSequence::count())->toBe(0);

    // Fix customer place-of-supply and retry via Super Admin route
    $business->setting->update(['preferences' => ['billing_state_code' => '27']]);

    $this->actingAs($owner)
        ->post(route('admin.subscriptions.payment.retry-invoice', $pay))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.subscriptions.payment.retry-invoice', $pay))
        ->assertRedirect(route('admin.subscriptions.show', $sub));

    expect(Invoice::count())->toBe(1)
        ->and($pay->fresh()->invoice_generation_status)->toBe('generated')
        ->and($pay->fresh()->invoice_id)->toBe(Invoice::firstOrFail()->id);
});
