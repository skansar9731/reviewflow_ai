<?php

use App\Models\Business;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeResponsiveAdmin(): User
{
    $admin = User::factory()->create(['email' => 'admin-ui@gsmdigitalsolutions.com']);
    config(['reviewflow.super_admin_emails' => ['admin-ui@gsmdigitalsolutions.com']]);

    return $admin;
}

test('super admin layout includes slide-in drawer, all 7 nav items, and zoom-friendly viewport', function () {
    $admin = makeResponsiveAdmin();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('admin-mobile-drawer', false)
        ->assertSee('admin-mobile-overlay', false)
        ->assertSee('Dashboard')
        ->assertSee('Businesses')
        ->assertSee('Customers')
        ->assertSee('Subscriptions')
        ->assertSee('Plans')
        ->assertSee('Create Business')
        ->assertSee('App Downloads')
        ->assertDontSee('user-scalable=no', false)
        ->assertDontSee('maximum-scale=1', false);
});

test('app downloads page is protected by super admin and shows honest availability plus PWA guidance', function () {
    $admin = makeResponsiveAdmin();
    $customer = User::factory()->create(['email' => 'customer-dl@example.com']);

    $this->actingAs($customer)
        ->get(route('admin.downloads.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.downloads.index'))
        ->assertOk()
        ->assertSee('Android App (APK)')
        ->assertDontSee('Desktop Application')
        ->assertSee('Web App (PWA)')
        ->assertSee('Not Published')
        ->assertSee('Add to Home screen', false);
});

test('admin customers, businesses, and subscriptions pages include mobile card layouts and desktop tables', function () {
    $admin = makeResponsiveAdmin();
    $owner = User::factory()->create(['name' => 'Owner One', 'email' => 'owner1@example.com']);
    $business = Business::create([
        'owner_id' => $owner->id,
        'name' => 'Responsive Test Biz',
        'slug' => 'responsive-test-biz',
        'category' => 'Professional Services',
        'status' => Business::STATUS_ACTIVE,
    ]);
    $plan = SubscriptionPlan::firstOrFail();
    app(SubscriptionService::class)->assignPlan($business, $plan, $admin, ['mark_as_paid' => true]);

    $this->actingAs($admin)
        ->get(route('admin.businesses.index'))
        ->assertOk()
        ->assertSee('md:hidden', false)
        ->assertSee('md:block', false)
        ->assertSee('Responsive Test Biz');

    $this->actingAs($admin)
        ->get(route('admin.customers.index'))
        ->assertOk()
        ->assertSee('md:hidden', false)
        ->assertSee('md:block', false)
        ->assertSee('Owner One');

    $this->actingAs($admin)
        ->get(route('admin.subscriptions.index'))
        ->assertOk()
        ->assertSee('md:hidden', false)
        ->assertSee('md:block', false)
        ->assertSee('Manage Subscription');
});
