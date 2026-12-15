<?php

use App\Models\Business;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeBillingAdmin(): User
{
    $admin = User::factory()->create(['email' => 'billing-admin@gsmdigitalsolutions.com']);
    config(['reviewflow.super_admin_emails' => ['billing-admin@gsmdigitalsolutions.com']]);

    return $admin;
}

function createSampleInvoice(User $owner, Business $business, User $admin, array $overrides = []): Invoice
{
    $plan = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();
    $sub = app(SubscriptionService::class)->assignPlan($business, $plan, $admin, [
        'starts_at' => '2026-12-01',
        'mark_as_paid' => ($overrides['payment_status'] ?? Invoice::PAYMENT_PAID) === Invoice::PAYMENT_PAID,
    ]);

    static $seq = 1;
    $num = $seq++;

    $invoice = Invoice::create(array_merge([
        'invoice_number' => sprintf('GSM/2026-27/%04d', $num),
        'financial_year' => '2026-27',
        'sequence_number' => $num,
        'invoice_date' => '2026-12-12',
        'supplier_legal_name' => 'GSM Digital Solutions',
        'user_id' => $owner->id,
        'business_id' => $business->id,
        'business_subscription_id' => $sub->id,
        'subscription_start_date' => $sub->starts_at?->toDateString(),
        'subscription_end_date' => $sub->expires_at?->toDateString(),
        'customer_name' => $owner->name,
        'customer_email' => $owner->email,
        'currency' => 'INR',
        'taxable_amount' => '499.00',
        'total_gst_amount' => '0.00',
        'grand_total' => '499.00',
        'amount_paid' => '499.00',
        'balance_due' => '0.00',
        'payment_status' => Invoice::PAYMENT_PAID,
        'invoice_status' => Invoice::STATUS_ISSUED,
        'issued_at' => now(),
    ], $overrides));

    InvoiceItem::create([
        'invoice_id' => $invoice->id,
        'subscription_plan_id' => $plan->id,
        'description' => 'Monthly Subscription Plan',
        'quantity' => 1,
        'unit_price' => '499.00',
        'taxable_amount' => '499.00',
        'line_total' => '499.00',
    ]);

    return $invoice;
}

test('super admin can access billing page and customer is denied with 403', function () {
    $admin = makeBillingAdmin();
    $customer = User::factory()->create(['email' => 'cust-bill@example.com']);

    $this->get(route('admin.billing.index'))->assertRedirect(route('login'));

    $this->actingAs($customer)
        ->get(route('admin.billing.index'))
        ->assertForbidden();

    // Billing link must not appear in customer navigation
    $this->actingAs($customer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(route('admin.billing.index'), false);

    $this->actingAs($admin)
        ->get(route('admin.billing.index'))
        ->assertOk()
        ->assertSee('Billing')
        ->assertSee('No invoices recorded yet');
});

test('billing page displays accurate totals, listing fields, mobile cards, and invoice details', function () {
    $admin = makeBillingAdmin();
    $ownerA = User::factory()->create(['name' => 'Shaikh Ansar', 'email' => 'ansar@example.com']);
    $bizA = Business::create([
        'owner_id' => $ownerA->id,
        'name' => 'GSM Digital Solution',
        'slug' => 'gsm-digital-solution',
        'status' => Business::STATUS_ACTIVE,
    ]);

    $ownerB = User::factory()->create(['name' => 'Syed Hasan', 'email' => 'amd@example.com']);
    $bizB = Business::create([
        'owner_id' => $ownerB->id,
        'name' => 'AMD Motors',
        'slug' => 'amd-motors',
        'status' => Business::STATUS_ACTIVE,
    ]);

    $inv1 = createSampleInvoice($ownerA, $bizA, $admin, [
        'invoice_number' => 'GSM/2026-27/0101',
        'taxable_amount' => '1000.00',
        'total_gst_amount' => '180.00',
        'grand_total' => '1180.00',
        'amount_paid' => '1180.00',
        'balance_due' => '0.00',
        'payment_status' => Invoice::PAYMENT_PAID,
    ]);

    $inv2 = createSampleInvoice($ownerB, $bizB, $admin, [
        'invoice_number' => 'GSM/2026-27/0102',
        'taxable_amount' => '500.00',
        'total_gst_amount' => '90.00',
        'grand_total' => '590.00',
        'amount_paid' => '0.00',
        'balance_due' => '590.00',
        'payment_status' => Invoice::PAYMENT_UNPAID,
    ]);

    // Total invoiced = 1770.00, Total paid = 1180.00, Pending = 590.00
    $this->actingAs($admin)
        ->get(route('admin.billing.index'))
        ->assertOk()
        ->assertSee('GSM/2026-27/0101')
        ->assertSee('GSM/2026-27/0102')
        ->assertSee('GSM Digital Solution')
        ->assertSee('AMD Motors')
        ->assertSee('1,770.00')
        ->assertSee('1,180.00')
        ->assertSee('590.00')
        ->assertSee('md:hidden', false)
        ->assertSee('md:block', false);

    // Invoice detail view
    $this->actingAs($admin)
        ->get(route('admin.billing.show', $inv1))
        ->assertOk()
        ->assertSee('GSM/2026-27/0101')
        ->assertSee('Dec 01, 2026')
        ->assertSee('Jan 01, 2027');

    // Customer isolation: ownerA cannot access ownerB's billing detail
    $this->actingAs($ownerA)
        ->get(route('admin.billing.show', $inv2))
        ->assertForbidden();
});

test('billing search, payment status filter, date range filter, and pagination work', function () {
    $admin = makeBillingAdmin();
    $owner = User::factory()->create(['name' => 'Filter Owner', 'email' => 'filter@example.com']);
    $biz = Business::create([
        'owner_id' => $owner->id,
        'name' => 'Filter Biz',
        'slug' => 'filter-biz',
        'status' => Business::STATUS_ACTIVE,
    ]);

    createSampleInvoice($owner, $biz, $admin, [
        'invoice_number' => 'GSM/2026-27/0201',
        'invoice_date' => '2026-11-01',
        'payment_status' => Invoice::PAYMENT_PAID,
    ]);

    createSampleInvoice($owner, $biz, $admin, [
        'invoice_number' => 'GSM/2026-27/0202',
        'invoice_date' => '2026-12-10',
        'payment_status' => Invoice::PAYMENT_UNPAID,
        'amount_paid' => '0.00',
        'balance_due' => '499.00',
    ]);

    // Search by invoice number
    $this->actingAs($admin)
        ->get(route('admin.billing.index', ['search' => '0201']))
        ->assertOk()
        ->assertSee('GSM/2026-27/0201')
        ->assertDontSee('GSM/2026-27/0202');

    // Filter by payment status
    $this->actingAs($admin)
        ->get(route('admin.billing.index', ['payment_status' => 'unpaid']))
        ->assertOk()
        ->assertSee('GSM/2026-27/0202')
        ->assertDontSee('GSM/2026-27/0201');

    // Filter by date range
    $this->actingAs($admin)
        ->get(route('admin.billing.index', ['date_from' => '2026-12-01', 'date_to' => '2026-12-31']))
        ->assertOk()
        ->assertSee('GSM/2026-27/0202')
        ->assertDontSee('GSM/2026-27/0201');

    // Pagination (16 total -> page 2 has 1 item)
    for ($i = 3; $i <= 16; $i++) {
        createSampleInvoice($owner, $biz, $admin, [
            'invoice_number' => sprintf('GSM/2026-27/%04d', 200 + $i),
            'invoice_date' => '2026-12-11',
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.billing.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('GSM/2026-27/0201');
});
