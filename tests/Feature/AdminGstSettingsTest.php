<?php

use App\Models\PlatformGstSetting;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeGstAdmin(): User
{
    $admin = User::factory()->create(['email' => 'gst-admin@gsmdigitalsolutions.com']);
    config(['reviewflow.super_admin_emails' => ['gst-admin@gsmdigitalsolutions.com']]);

    return $admin;
}

function validGstPayload(array $overrides = []): array
{
    return array_merge([
        'legal_business_name' => 'GSM Digital Solutions Pvt Ltd',
        'trade_name' => 'GSM Digital Solutions',
        'gstin' => '27ABCDE1234F1Z5',
        'registered_address' => '101 Tech Park, MG Road, Pune',
        'state_code' => '27',
        'state' => 'Maharashtra',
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
        'default_payment_terms' => 'Due on receipt',
        'signatory_name' => 'Authorized Person',
        'signatory_designation' => 'Director',
        'invoice_footer_notes' => 'Thank you for your business.',
        'sac_code' => '998314',
        'gst_rate' => '18.00',
        'cgst_rate' => '9.00',
        'sgst_rate' => '9.00',
        'igst_rate' => '18.00',
        'tax_treatment' => PlatformGstSetting::TAX_AUTO_POS,
        'tax_applicable' => '1',
        'tax_effective_from' => '2026-04-01',
        'tax_notes' => 'Confirmed with CA.',
    ], $overrides);
}

test('super admin can access business gst settings page and unauthorized customer is rejected', function () {
    $admin = makeGstAdmin();
    $customer = User::factory()->create(['email' => 'customer-gst@example.com']);

    $this->get(route('admin.settings.gst.edit'))
        ->assertRedirect(route('login'));

    $this->actingAs($customer)
        ->get(route('admin.settings.gst.edit'))
        ->assertForbidden();

    $this->actingAs($customer)
        ->put(route('admin.settings.gst.update'), validGstPayload())
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.settings.gst.edit'))
        ->assertOk()
        ->assertSee('Business GST')
        ->assertSee('1. Business Details')
        ->assertSee('2. GST Details')
        ->assertSee('3. Invoice Configuration')
        ->assertSee('4. GST Tax Configuration');
});

test('super admin can save valid gst and invoice settings and they persist after reload', function () {
    $admin = makeGstAdmin();

    $this->actingAs($admin)
        ->put(route('admin.settings.gst.update'), validGstPayload())
        ->assertRedirect(route('admin.settings.gst.edit'))
        ->assertSessionHas('status');

    $saved = PlatformGstSetting::current();
    expect($saved->legal_business_name)->toBe('GSM Digital Solutions Pvt Ltd')
        ->and($saved->gstin)->toBe('27ABCDE1234F1Z5')
        ->and($saved->state_code)->toBe('27')
        ->and($saved->state)->toBe('Maharashtra')
        ->and($saved->invoice_prefix)->toBe('GSM')
        ->and($saved->sampleInvoiceNumber())->toBe('GSM/2026-27/0001')
        ->and((float) $saved->gst_rate)->toBe(18.0)
        ->and($saved->updated_by)->toBe($admin->id);

    $this->actingAs($admin)
        ->get(route('admin.settings.gst.edit'))
        ->assertOk()
        ->assertSee('27ABCDE1234F1Z5')
        ->assertSee('GSM Digital Solutions Pvt Ltd')
        ->assertSee('GSM/2026-27/0001');
});

test('invalid gstin format and state code mismatch are rejected', function () {
    $admin = makeGstAdmin();

    // Invalid GSTIN format
    $this->actingAs($admin)
        ->put(route('admin.settings.gst.update'), validGstPayload([
            'gstin' => 'INVALIDGSTIN123',
        ]))
        ->assertSessionHasErrors('gstin');

    // GSTIN prefix 29 (Karnataka) mismatched with state_code 27 (Maharashtra)
    $this->actingAs($admin)
        ->put(route('admin.settings.gst.update'), validGstPayload([
            'gstin' => '29ABCDE1234F1Z5',
            'state_code' => '27',
            'state' => 'Maharashtra',
        ]))
        ->assertSessionHasErrors('gstin');

    // State name mismatched with state_code
    $this->actingAs($admin)
        ->put(route('admin.settings.gst.update'), validGstPayload([
            'gstin' => '27ABCDE1234F1Z5',
            'state_code' => '27',
            'state' => 'Karnataka',
        ]))
        ->assertSessionHasErrors('state');

    expect(PlatformGstSetting::count())->toBe(0);
});

test('required supplier fields and tax configuration validation are enforced', function () {
    $admin = makeGstAdmin();

    $this->actingAs($admin)
        ->put(route('admin.settings.gst.update'), validGstPayload([
            'legal_business_name' => '',
            'registered_address' => '',
            'pin_code' => '123',
            'business_email' => 'not-an-email',
        ]))
        ->assertSessionHasErrors(['legal_business_name', 'registered_address', 'pin_code', 'business_email']);

    // CGST + SGST mismatch against gst_rate
    $this->actingAs($admin)
        ->put(route('admin.settings.gst.update'), validGstPayload([
            'tax_applicable' => '1',
            'gst_rate' => '18.00',
            'cgst_rate' => '6.00',
            'sgst_rate' => '6.00',
        ]))
        ->assertSessionHasErrors('cgst_rate');
});

test('updating invoice configuration updates existing record without duplicating and preserves subscriptions', function () {
    $admin = makeGstAdmin();

    $this->actingAs($admin)->put(route('admin.settings.gst.update'), validGstPayload());
    $this->actingAs($admin)->put(route('admin.settings.gst.update'), validGstPayload([
        'invoice_prefix' => 'GSMD',
        'financial_year' => '2027-28',
        'starting_sequence' => 10,
        'number_padding' => 5,
    ]))->assertRedirect(route('admin.settings.gst.edit'));

    expect(PlatformGstSetting::count())->toBe(1)
        ->and(PlatformGstSetting::current()->sampleInvoiceNumber())->toBe('GSMD/2027-28/00010')
        ->and(SubscriptionPlan::count())->toBe(4);
});
