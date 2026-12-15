<?php

use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\SubscriptionLog;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\SubscriptionExpiryReminderNotification;
use App\Services\Subscriptions\SubscriptionReminderService;
use App\Services\Subscriptions\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

function makeSuperAdmin(): User
{
    $admin = User::factory()->create(['email' => 'superadmin@gsmdigitalsolutions.com']);
    config(['reviewflow.super_admin_emails' => ['superadmin@gsmdigitalsolutions.com']]);

    return $admin;
}

function makeBusinessWithOwner(string $name, string $slug, string $email): Business
{
    $owner = User::factory()->create(['name' => "{$name} Owner", 'email' => $email]);

    $business = Business::create([
        'owner_id' => $owner->id,
        'name' => $name,
        'slug' => $slug,
        'category' => 'Professional Services',
        'status' => Business::STATUS_ACTIVE,
    ]);

    $business->users()->attach($owner->id, ['role' => 'owner']);

    return $business;
}

test('default four subscription plans exist and super admin can update prices and toggle status', function () {
    $plans = SubscriptionPlan::orderBy('duration_months')->get();

    expect($plans)->toHaveCount(4);
    expect($plans->pluck('duration_months')->all())->toBe([1, 3, 6, 12]);
    expect($plans->pluck('name')->all())->toBe(['Monthly', 'Quarterly', 'Half-Yearly', 'Yearly']);

    $admin = makeSuperAdmin();
    $monthly = $plans->firstWhere('slug', 'monthly');

    $this->actingAs($admin)
        ->put(route('admin.plans.update', $monthly), [
            'name' => 'Monthly Pro',
            'duration_months' => 1,
            'price' => 799.00,
            'currency' => 'INR',
            'description' => 'Updated monthly plan',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.plans.index'));

    $monthly->refresh();
    expect($monthly->name)->toBe('Monthly Pro')
        ->and((float) $monthly->price)->toBe(799.0);

    $this->actingAs($admin)
        ->patch(route('admin.plans.toggle', $monthly))
        ->assertRedirect(route('admin.plans.index'));

    expect($monthly->fresh()->is_active)->toBeFalse();
});

test('subscription date calculations cover all four durations and month-end handling', function () {
    $service = app(SubscriptionService::class);

    // Standard date across all 4 durations
    $base = CarbonImmutable::parse('2026-05-10');
    expect($service->addCalendarMonths($base, 1)->toDateString())->toBe('2026-06-10');
    expect($service->addCalendarMonths($base, 3)->toDateString())->toBe('2026-08-10');
    expect($service->addCalendarMonths($base, 6)->toDateString())->toBe('2026-11-10');
    expect($service->addCalendarMonths($base, 12)->toDateString())->toBe('2027-05-10');

    // Month-end clamping
    $janEnd = CarbonImmutable::parse('2026-01-31');
    expect($service->addCalendarMonths($janEnd, 1)->toDateString())->toBe('2026-02-28');
    expect($service->addCalendarMonths($janEnd, 3)->toDateString())->toBe('2026-04-30');
    expect($service->addCalendarMonths($janEnd, 6)->toDateString())->toBe('2026-07-31');

    // Leap day + 12 months
    $leapDay = CarbonImmutable::parse('2024-02-29');
    expect($service->addCalendarMonths($leapDay, 12)->toDateString())->toBe('2025-02-28');
});

test('assigning a plan creates a pending subscription unless super admin records manual payment', function () {
    $admin = makeSuperAdmin();
    $business = makeBusinessWithOwner('GSM Digital Solution', 'gsm-digital-solution', 'gsm@example.com');
    $quarterly = SubscriptionPlan::where('slug', 'quarterly')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.subscriptions.assign'), [
            'business_id' => $business->id,
            'plan_id' => $quarterly->id,
            'starts_at' => '2026-06-01',
        ])
        ->assertRedirect();

    $sub = BusinessSubscription::where('business_id', $business->id)->firstOrFail();
    expect($sub->subscription_status)->toBe(BusinessSubscription::STATUS_PENDING)
        ->and($sub->payment_status)->toBe(BusinessSubscription::PAYMENT_PENDING)
        ->and($sub->expires_at->toDateString())->toBe('2026-09-01');
});

test('renewal before expiry extends from existing expiry and renewal after expiry starts from renewal date while keeping history', function () {
    $admin = makeSuperAdmin();
    $service = app(SubscriptionService::class);
    $business = makeBusinessWithOwner('AMD Motors', 'amd-motors', 'amd@example.com');
    $monthly = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();
    $quarterly = SubscriptionPlan::where('slug', 'quarterly')->firstOrFail();

    // Active subscription expiring 2026-07-20
    $first = $service->assignPlan($business, $monthly, $admin, [
        'starts_at' => '2026-06-20',
        'mark_as_paid' => true,
        'payment_method' => SubscriptionPayment::METHOD_UPI,
    ]);

    // Renew early on 2026-07-10 -> must extend from 2026-07-20, not 2026-07-10
    $second = $service->renewSubscription($first, $quarterly, $admin, [
        'renewal_date' => '2026-07-10',
        'mark_as_paid' => true,
    ]);

    expect($second->starts_at->toDateString())->toBe('2026-07-20')
        ->and($second->expires_at->toDateString())->toBe('2026-10-20')
        ->and($second->previous_subscription_id)->toBe($first->id);

    // Renew after expiry (on 2026-11-05) -> must start from 2026-11-05
    $third = $service->renewSubscription($second, $monthly, $admin, [
        'renewal_date' => '2026-11-05',
        'mark_as_paid' => true,
    ]);

    expect($third->starts_at->toDateString())->toBe('2026-11-05')
        ->and($third->expires_at->toDateString())->toBe('2026-12-05')
        ->and(BusinessSubscription::where('business_id', $business->id)->count())->toBe(3);
});

test('expiry status helpers distinguish active, expiring soon, and expired subscriptions', function () {
    $admin = makeSuperAdmin();
    $service = app(SubscriptionService::class);
    $business = makeBusinessWithOwner('Status Biz', 'status-biz', 'status@example.com');
    $monthly = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();

    $sub = $service->assignPlan($business, $monthly, $admin, [
        'starts_at' => '2026-06-01',
        'mark_as_paid' => true,
    ]); // expires 2026-07-01

    expect($sub->effectiveStatus(CarbonImmutable::parse('2026-06-15')))->toBe(BusinessSubscription::STATUS_ACTIVE)
        ->and($sub->effectiveStatus(CarbonImmutable::parse('2026-06-27')))->toBe(BusinessSubscription::STATUS_EXPIRING_SOON)
        ->and($sub->effectiveStatus(CarbonImmutable::parse('2026-07-02')))->toBe(BusinessSubscription::STATUS_EXPIRED);
});

test('manual payment recording is idempotent and prevents duplicate activation', function () {
    $admin = makeSuperAdmin();
    $service = app(SubscriptionService::class);
    $business = makeBusinessWithOwner('Pay Biz', 'pay-biz', 'pay@example.com');
    $halfYearly = SubscriptionPlan::where('slug', 'half-yearly')->firstOrFail();

    $sub = $service->assignPlan($business, $halfYearly, $admin, ['mark_as_paid' => false]);
    expect($sub->subscription_status)->toBe(BusinessSubscription::STATUS_PENDING);

    $firstPay = $service->recordManualPayment($sub, $admin, [
        'amount' => 2599.00,
        'payment_method' => SubscriptionPayment::METHOD_BANK_TRANSFER,
        'payment_date' => '2026-12-11',
        'reference_id' => 'UTR123456',
    ]);

    $secondPay = $service->recordManualPayment($sub->fresh(), $admin, [
        'amount' => 2599.00,
        'payment_method' => SubscriptionPayment::METHOD_BANK_TRANSFER,
        'payment_date' => '2026-12-11',
        'reference_id' => 'UTR123456',
    ]);

    expect($firstPay->id)->toBe($secondPay->id)
        ->and($sub->fresh()->subscription_status)->toBe(BusinessSubscription::STATUS_ACTIVE)
        ->and(SubscriptionPayment::where('business_subscription_id', $sub->id)->where('payment_status', 'paid')->count())->toBe(1);
});

test('super admin authorization blocks non-admin customers from subscription management', function () {
    makeSuperAdmin();
    $customerBiz = makeBusinessWithOwner('Customer Biz', 'customer-biz', 'customer@example.com');
    $monthly = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();

    $this->actingAs($customerBiz->owner)
        ->get(route('admin.subscriptions.index'))
        ->assertForbidden();

    $this->actingAs($customerBiz->owner)
        ->get(route('admin.plans.index'))
        ->assertForbidden();

    $this->actingAs($customerBiz->owner)
        ->post(route('admin.subscriptions.assign'), [
            'business_id' => $customerBiz->id,
            'plan_id' => $monthly->id,
        ])
        ->assertForbidden();
});

test('customer dashboard isolates subscription data per business owner', function () {
    $admin = makeSuperAdmin();
    $service = app(SubscriptionService::class);

    $gsm = makeBusinessWithOwner('GSM Digital Solution', 'gsm-digital-solution', 'gsm-owner@example.com');
    $amd = makeBusinessWithOwner('AMD Motors', 'amd-motors', 'amd-owner@example.com');

    $monthly = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();
    $yearly = SubscriptionPlan::where('slug', 'yearly')->firstOrFail();

    $service->assignPlan($gsm, $monthly, $admin, ['mark_as_paid' => true, 'reference_id' => 'GSM-REF-1']);
    $service->assignPlan($amd, $yearly, $admin, ['mark_as_paid' => true, 'reference_id' => 'AMD-REF-9']);

    $this->actingAs($gsm->owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('GSM Digital Solution')
        ->assertSee('Monthly')
        ->assertDontSee('AMD Motors');

    // Existing business records and ownership preserved
    expect($gsm->fresh()->owner_id)->toBe($gsm->owner->id)
        ->and($amd->fresh()->owner_id)->toBe($amd->owner->id);
});

test('expiry reminders send once per milestone and prevent duplicates', function () {
    Notification::fake();

    $admin = makeSuperAdmin();
    $service = app(SubscriptionService::class);
    $reminderService = app(SubscriptionReminderService::class);

    $business = makeBusinessWithOwner('Reminder Biz', 'reminder-biz', 'rem@example.com');
    $monthly = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();

    $sub = $service->assignPlan($business, $monthly, $admin, [
        'starts_at' => '2026-06-01',
        'mark_as_paid' => true,
    ]); // expires 2026-07-01

    // 7 days before expiry (2026-06-24)
    $firstRun = $reminderService->sendDueReminders(CarbonImmutable::parse('2026-06-24'));
    $duplicateRun = $reminderService->sendDueReminders(CarbonImmutable::parse('2026-06-24'));

    expect($firstRun)->toBe(1)
        ->and($duplicateRun)->toBe(0);

    Notification::assertSentToTimes($business->owner, SubscriptionExpiryReminderNotification::class, 1);

    // 3 days before expiry (2026-06-28)
    expect($reminderService->sendDueReminders(CarbonImmutable::parse('2026-06-28')))->toBe(1);

    // Expiry day (2026-07-01)
    expect($reminderService->sendDueReminders(CarbonImmutable::parse('2026-07-01')))->toBe(1);

    // Expired (2026-07-02)
    expect($reminderService->sendDueReminders(CarbonImmutable::parse('2026-07-02')))->toBe(1);
    expect($sub->fresh()->subscription_status)->toBe(BusinessSubscription::STATUS_EXPIRED);
    expect(SubscriptionLog::where('business_subscription_id', $sub->id)->where('action', SubscriptionLog::ACTION_REMINDER_SENT)->count())->toBe(4);
});
