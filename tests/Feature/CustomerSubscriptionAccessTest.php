<?php

use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function makeCustomerWithBusiness(string $name, string $slug, string $email): array
{
    $user = User::factory()->create(['name' => "{$name} Owner", 'email' => $email]);
    $business = Business::create([
        'owner_id' => $user->id,
        'name' => $name,
        'slug' => $slug,
        'category' => 'Professional Services',
        'google_review_url' => 'https://g.page/r/example/review',
        'status' => Business::STATUS_ACTIVE,
    ]);
    $business->users()->attach($user->id, ['role' => 'owner']);
    $business->setting()->create(['is_public_page_enabled' => true]);

    return [$user, $business];
}

function makeAdminUser(): User
{
    $admin = User::factory()->create(['email' => 'admin-sub@gsmdigitalsolutions.com']);
    config(['reviewflow.super_admin_emails' => ['admin-sub@gsmdigitalsolutions.com']]);

    return $admin;
}

test('1 & 2. customer without subscription can log in and access subscription page', function () {
    [$user, $business] = makeCustomerWithBusiness('GSM Digital Solution', 'gsm-digital-solution', 'gsm@example.com');

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Active Subscription Required');

    $this->actingAs($user)
        ->get(route('subscription.index'))
        ->assertOk()
        ->assertSee('Monthly')
        ->assertSee('Quarterly')
        ->assertSee('Half-Yearly')
        ->assertSee('Yearly');
});

test('3. customer without subscription cannot access protected business management routes', function () {
    [$user, $business] = makeCustomerWithBusiness('NoSub Biz', 'nosub-biz', 'nosub@example.com');

    $this->actingAs($user)
        ->get(route('businesses.create'))
        ->assertRedirect(route('subscription.index'));

    $this->actingAs($user)
        ->get(route('businesses.show', $business))
        ->assertRedirect(route('subscription.index', ['business' => $business->id]));

    $this->actingAs($user)
        ->get(route('businesses.edit', $business))
        ->assertRedirect(route('subscription.index', ['business' => $business->id]));

    $this->actingAs($user)
        ->get(route('businesses.qr.show', $business))
        ->assertRedirect(route('subscription.index', ['business' => $business->id]));
});

test('4. pending payment does not grant access to protected features', function () {
    $admin = makeAdminUser();
    [$user, $business] = makeCustomerWithBusiness('Pending Biz', 'pending-biz', 'pending@example.com');
    $monthly = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();

    app(SubscriptionService::class)->assignPlan($business, $monthly, $admin, ['mark_as_paid' => false]);

    $this->actingAs($user)
        ->get(route('businesses.show', $business))
        ->assertRedirect(route('subscription.index', ['business' => $business->id]));
});

test('5. expired subscription does not grant access to protected features', function () {
    $admin = makeAdminUser();
    [$user, $business] = makeCustomerWithBusiness('Expired Biz', 'expired-biz', 'expired@example.com');
    $monthly = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();

    app(SubscriptionService::class)->assignPlan($business, $monthly, $admin, [
        'starts_at' => now()->subMonths(2)->toDateString(),
        'mark_as_paid' => true,
    ]);

    $this->actingAs($user)
        ->get(route('businesses.show', $business))
        ->assertRedirect(route('subscription.index', ['business' => $business->id]));
});

test('6, 7 & 8. razorpay checkout creates server order, rejects invalid signature, handles failure, and activates on verified signature', function () {
    config([
        'services.razorpay.enabled' => true,
        'services.razorpay.key_id' => 'rzp_test_key_123',
        'services.razorpay.key_secret' => 'rzp_test_secret_abc',
    ]);

    Http::fake([
        'https://api.razorpay.com/v1/orders' => Http::response([
            'id' => 'order_test_001',
            'amount' => 49900,
            'currency' => 'INR',
            'status' => 'created',
        ], 200),
    ]);

    [$user, $business] = makeCustomerWithBusiness('Rzp Biz', 'rzp-biz', 'rzp@example.com');
    $monthly = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();

    // Create order on server (amount read from DB plan, not browser)
    $this->actingAs($user)
        ->post(route('subscription.checkout'), [
            'business_id' => $business->id,
            'plan_id' => $monthly->id,
        ])
        ->assertOk()
        ->assertSee('order_test_001')
        ->assertDontSee('rzp_test_secret_abc');

    $subscription = BusinessSubscription::where('business_id', $business->id)->latest('id')->firstOrFail();
    expect($subscription->subscription_status)->toBe(BusinessSubscription::STATUS_PENDING);

    // 8. Invalid signature rejected
    $this->actingAs($user)
        ->post(route('subscription.verify'), [
            'business_subscription_id' => $subscription->id,
            'razorpay_order_id' => 'order_test_001',
            'razorpay_payment_id' => 'pay_bad_001',
            'razorpay_signature' => 'invalid_signature',
        ])
        ->assertRedirect(route('subscription.index', ['business' => $business->id]));

    expect($subscription->fresh()->subscription_status)->toBe(BusinessSubscription::STATUS_PENDING)
        ->and($business->fresh()->hasActiveSubscription())->toBeFalse();

    // 7. Failed payment callback does not activate
    $this->actingAs($user)
        ->post(route('subscription.fail'), [
            'business_subscription_id' => $subscription->id,
            'razorpay_order_id' => 'order_test_001',
        ])
        ->assertRedirect(route('subscription.index', ['business' => $business->id]));

    expect($subscription->fresh()->subscription_status)->toBe(BusinessSubscription::STATUS_PENDING);

    // 6. Valid signature activates subscription
    $paymentId = 'pay_valid_001';
    $validSig = hash_hmac('sha256', 'order_test_001|' . $paymentId, 'rzp_test_secret_abc');

    $this->actingAs($user)
        ->post(route('subscription.verify'), [
            'business_subscription_id' => $subscription->id,
            'razorpay_order_id' => 'order_test_001',
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $validSig,
        ])
        ->assertRedirect();

    expect($subscription->fresh()->subscription_status)->toBe(BusinessSubscription::STATUS_ACTIVE)
        ->and($subscription->fresh()->payment_status)->toBe(BusinessSubscription::PAYMENT_PAID)
        ->and($business->fresh()->hasActiveSubscription())->toBeTrue();
});

test('9. duplicate razorpay webhook does not duplicate activation and rejects invalid webhook signature', function () {
    config([
        'services.razorpay.enabled' => true,
        'services.razorpay.key_id' => 'rzp_test_key_123',
        'services.razorpay.key_secret' => 'rzp_test_secret_abc',
        'services.razorpay.webhook_secret' => 'whsec_test_999',
    ]);

    [$user, $business] = makeCustomerWithBusiness('Webhook Biz', 'webhook-biz', 'wh@example.com');
    $quarterly = SubscriptionPlan::where('slug', 'quarterly')->firstOrFail();

    ['subscription' => $sub, 'payment' => $pay] = app(SubscriptionService::class)
        ->initiateCustomerCheckout($business, $quarterly, $user);

    $pay->update(['gateway_order_id' => 'order_wh_100']);

    $payload = json_encode([
        'event' => 'payment.captured',
        'payload' => [
            'payment' => [
                'entity' => [
                    'id' => 'pay_wh_100',
                    'order_id' => 'order_wh_100',
                ],
            ],
        ],
    ], JSON_THROW_ON_ERROR);

    $this->postJson(route('webhooks.razorpay'), json_decode($payload, true), [
        'X-Razorpay-Signature' => 'wrong_sig',
    ])->assertForbidden();

    $validWebhookSig = hash_hmac('sha256', $payload, 'whsec_test_999');

    $this->call('POST', route('webhooks.razorpay'), [], [], [], [
        'HTTP_X_RAZORPAY_SIGNATURE' => $validWebhookSig,
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertOk();

    $this->call('POST', route('webhooks.razorpay'), [], [], [], [
        'HTTP_X_RAZORPAY_SIGNATURE' => $validWebhookSig,
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertOk();

    expect($sub->fresh()->subscription_status)->toBe(BusinessSubscription::STATUS_ACTIVE)
        ->and(SubscriptionPayment::where('business_subscription_id', $sub->id)->where('payment_status', 'paid')->count())->toBe(1);
});

test('disabled razorpay shows gateway unavailable and does not activate subscription', function () {
    config(['services.razorpay.enabled' => false]);

    [$user, $business] = makeCustomerWithBusiness('Disabled Rzp', 'disabled-rzp', 'dis@example.com');
    $monthly = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();

    $this->actingAs($user)
        ->post(route('subscription.checkout'), [
            'business_id' => $business->id,
            'plan_id' => $monthly->id,
        ])
        ->assertRedirect(route('subscription.index', ['business' => $business->id]))
        ->assertSessionHas('error');

    expect(BusinessSubscription::where('business_id', $business->id)->count())->toBe(0);
});

test('10, 11, 12, 13 & 14. active paid subscription unlocks features, super admin retains full access, cross-business isolation holds, and public QR remains accessible', function () {
    $admin = makeAdminUser();
    [$gsmOwner, $gsm] = makeCustomerWithBusiness('GSM Digital Solution', 'gsm-digital-solution', 'gsm-keep@example.com');
    [$amdOwner, $amd] = makeCustomerWithBusiness('AMD Motors', 'amd-motors', 'amd-keep@example.com');

    $monthly = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();
    app(SubscriptionService::class)->assignPlan($gsm, $monthly, $admin, ['mark_as_paid' => true]);

    // 10. Active paid subscription unlocks GSM
    $this->actingAs($gsmOwner)
        ->get(route('businesses.show', $gsm))
        ->assertOk();

    // 12. GSM's active subscription cannot unlock AMD (403 Forbidden)
    $this->actingAs($gsmOwner)
        ->get(route('businesses.show', $amd))
        ->assertForbidden();

    // AMD owner without subscription is blocked from AMD
    $this->actingAs($amdOwner)
        ->get(route('businesses.show', $amd))
        ->assertRedirect(route('subscription.index', ['business' => $amd->id]));

    // 11. Super Admin retains full access without subscription
    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();
    $this->actingAs($admin)
        ->get(route('businesses.show', $amd))
        ->assertOk();

    // 13. Public QR review page remains accessible even when business has no active subscription
    $this->get(route('public.review.show', $amd->slug))
        ->assertOk();

    // 14. Existing GSM and AMD ownership preserved
    expect($gsm->fresh()->owner_id)->toBe($gsmOwner->id)
        ->and($amd->fresh()->owner_id)->toBe($amdOwner->id);
});

test('new customer with zero businesses can create first business without subscription, stays locked until paid, then unlocks after verified payment', function () {
    config([
        'services.razorpay.enabled' => true,
        'services.razorpay.key_id' => 'rzp_test_onboard',
        'services.razorpay.key_secret' => 'rzp_secret_onboard',
    ]);

    Http::fake([
        'https://api.razorpay.com/v1/orders' => Http::response([
            'id' => 'order_onboard_01',
            'amount' => 49900,
            'currency' => 'INR',
            'status' => 'created',
        ], 200),
    ]);

    $newCustomer = User::factory()->create(['email' => 'brandnew@example.com']);

    // Subscription page before creating a business shows Create Your Business First
    $this->actingAs($newCustomer)
        ->get(route('subscription.index'))
        ->assertOk()
        ->assertSee('Create Your Business First')
        ->assertSee(route('businesses.create'), false);

    // Can access create business page and create first business without subscription
    $this->actingAs($newCustomer)
        ->get(route('businesses.create'))
        ->assertOk();

    $createResponse = $this->actingAs($newCustomer)->post('/businesses', [
        'name' => 'First Onboarding Biz',
        'category' => 'Professional Services',
        'google_review_url' => 'https://g.page/r/first-onboarding/review',
    ]);

    $business = Business::where('slug', 'first-onboarding-biz')->firstOrFail();
    $createResponse->assertRedirect(route('subscription.index', ['business' => $business->id]));

    // Protected features of the newly created business remain locked
    $this->actingAs($newCustomer)
        ->get(route('businesses.show', $business))
        ->assertRedirect(route('subscription.index', ['business' => $business->id]));
    $this->actingAs($newCustomer)
        ->get(route('businesses.edit', $business))
        ->assertRedirect(route('subscription.index', ['business' => $business->id]));
    $this->actingAs($newCustomer)
        ->get(route('businesses.qr.show', $business))
        ->assertRedirect(route('subscription.index', ['business' => $business->id]));

    // Cannot create a second unsubscribed business
    $this->actingAs($newCustomer)
        ->get(route('businesses.create'))
        ->assertRedirect(route('subscription.index'));

    // Customer selects Monthly plan and completes verified payment
    $monthly = SubscriptionPlan::where('slug', 'monthly')->firstOrFail();
    $this->actingAs($newCustomer)
        ->post(route('subscription.checkout'), [
            'business_id' => $business->id,
            'plan_id' => $monthly->id,
        ])
        ->assertOk();

    $subscription = BusinessSubscription::where('business_id', $business->id)->latest('id')->firstOrFail();
    $sig = hash_hmac('sha256', 'order_onboard_01|pay_onboard_01', 'rzp_secret_onboard');

    $this->actingAs($newCustomer)
        ->post(route('subscription.verify'), [
            'business_subscription_id' => $subscription->id,
            'razorpay_order_id' => 'order_onboard_01',
            'razorpay_payment_id' => 'pay_onboard_01',
            'razorpay_signature' => $sig,
        ])
        ->assertRedirect();

    // Now permitted business features are unlocked
    $this->actingAs($newCustomer)
        ->get(route('businesses.show', $business))
        ->assertOk();
    $this->actingAs($newCustomer)
        ->get(route('businesses.qr.show', $business))
        ->assertOk();
});
