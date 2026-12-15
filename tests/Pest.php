<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function grantUserSubscription(App\Models\User $user): App\Models\Business
{
    $plan = App\Models\SubscriptionPlan::firstOrFail();
    $biz = App\Models\Business::create([
        'owner_id' => $user->id,
        'name' => 'Plan Holder ' . $user->id,
        'slug' => 'plan-holder-' . $user->id . '-' . uniqid(),
        'status' => App\Models\Business::STATUS_ACTIVE,
    ]);
    $biz->users()->attach($user->id, ['role' => 'owner']);
    app(App\Services\Subscriptions\SubscriptionService::class)->assignPlan($biz, $plan, $user, ['mark_as_paid' => true]);

    return $biz;
}

function subscribeBusiness(App\Models\Business $business, ?App\Models\User $actor = null): void
{
    $plan = App\Models\SubscriptionPlan::firstOrFail();
    $user = $actor ?? $business->owner;
    app(App\Services\Subscriptions\SubscriptionService::class)->assignPlan($business, $plan, $user, ['mark_as_paid' => true]);
}

function createSubscribedBusiness(App\Models\User $owner, array $attributes): App\Models\Business
{
    $business = app(App\Services\BusinessOnboardingService::class)->createForUser($owner, $attributes);
    subscribeBusiness($business, $owner);

    return $business;
}
