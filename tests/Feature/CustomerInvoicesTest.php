<?php

use App\Models\Business;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeCustomerInvoice(User $owner, string $bizName, string $slug, string $invoiceNumber): Invoice
{
    $business = Business::create([
        'owner_id' => $owner->id,
        'name' => $bizName,
        'slug' => $slug,
        'status' => Business::STATUS_ACTIVE,
    ]);

    $plan = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();
    $sub = app(SubscriptionService::class)->assignPlan($business, $plan, $owner, [
        'starts_at' => '2026-12-01',
        'mark_as_paid' => true,
    ]);

    $invoice = Invoice::create([
        'invoice_number' => $invoiceNumber,
        'financial_year' => '2026-27',
        'sequence_number' => (int) substr($invoiceNumber, -4),
        'invoice_date' => '2026-12-12',
        'supplier_legal_name' => 'GSM Digital Solutions Pvt Ltd',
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
    ]);

    InvoiceItem::create([
        'invoice_id' => $invoice->id,
        'subscription_plan_id' => $plan->id,
        'description' => 'Monthly Subscription',
        'quantity' => 1,
        'unit_price' => '499.00',
        'taxable_amount' => '499.00',
        'line_total' => '499.00',
    ]);

    return $invoice;
}

test('customer can access my invoices page and sees empty state when no invoices exist', function () {
    $customer = User::factory()->create(['email' => 'empty-inv@example.com']);

    $this->get(route('invoices.index'))->assertRedirect(route('login'));

    $this->actingAs($customer)
        ->get(route('invoices.index'))
        ->assertOk()
        ->assertSee('My Invoices')
        ->assertSee('No invoices available yet. Your subscription invoices will appear here after successful payment and invoice generation.');
});

test('customer sees only their own invoices and can view and download their PDFs', function () {
    $customerA = User::factory()->create(['name' => 'Owner A', 'email' => 'ownera-inv@example.com']);
    $customerB = User::factory()->create(['name' => 'Owner B', 'email' => 'ownerb-inv@example.com']);

    $invoiceA = makeCustomerInvoice($customerA, 'GSM Digital Solution', 'gsm-digital-solution', 'GSM/2026-27/0501');
    $invoiceB = makeCustomerInvoice($customerB, 'AMD Motors', 'amd-motors', 'GSM/2026-27/0502');

    // Customer A sees only Invoice A, never Invoice B
    $this->actingAs($customerA)
        ->get(route('invoices.index'))
        ->assertOk()
        ->assertSee('GSM/2026-27/0501')
        ->assertSee('GSM Digital Solution')
        ->assertSee('Monthly')
        ->assertSee('Dec 01, 2026')
        ->assertSee('Jan 01, 2027')
        ->assertSee('499.00')
        ->assertSee('md:hidden', false)
        ->assertSee('md:block', false)
        ->assertDontSee('GSM/2026-27/0502')
        ->assertDontSee('AMD Motors');

    // Customer A can view and download Invoice A PDF
    $viewResp = $this->actingAs($customerA)->get(route('invoices.pdf', $invoiceA));
    $viewResp->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($viewResp->getContent())->toStartWith('%PDF-');

    $dlResp = $this->actingAs($customerA)->get(route('invoices.download', $invoiceA));
    $dlResp->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($dlResp->headers->get('Content-Disposition'))->toContain('attachment;')
        ->and($dlResp->getContent())->toStartWith('%PDF-');

    // Customer A cannot view or download Customer B's invoice PDF via URL manipulation
    $this->actingAs($customerA)->get(route('invoices.pdf', $invoiceB))->assertForbidden();
    $this->actingAs($customerA)->get(route('invoices.download', $invoiceB))->assertForbidden();
});
