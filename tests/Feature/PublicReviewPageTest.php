<?php

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('active business public review page loads without login and displays business details', function () {
    $owner = User::factory()->create(['email' => 'private-owner@example.com']);
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'GSM Digital Solution',
        'category' => 'Professional Services',
        'google_review_url' => 'https://g.page/r/gsm-digital/review',
    ]);
    auth()->logout();

    $response = $this->get(route('public.review.show', 'gsm-digital-solution'));

    $response->assertOk()
        ->assertSee('GSM Digital Solution')
        ->assertSee('Professional Services')
        ->assertDontSee('private-owner@example.com')
        ->assertDontSee('Dashboard');
});

test('public review page displays configured logo and falls back to initials without logo', function () {
    Storage::fake('public');
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Logo Cafe',
        'category' => 'Restaurant / Cafe',
        'logo' => UploadedFile::fake()->image('cafe.png', 120, 120),
    ]);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'No Logo Hotel',
        'category' => 'Hotel / Hospitality',
    ]);
    auth()->logout();

    $logoBusiness = Business::where('slug', 'logo-cafe')->firstOrFail();

    $this->get(route('public.review.show', 'logo-cafe'))
        ->assertOk()
        ->assertSee($logoBusiness->logoUrl(), false);

    $this->get(route('public.review.show', 'no-logo-hotel'))
        ->assertOk()
        ->assertSee('NO');
});

test('public review page respects custom welcome heading, subheading, and safe branding colors', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Hotel Sun',
        'category' => 'Hotel / Hospitality',
    ]);

    $business = Business::where('slug', 'hotel-sun')->firstOrFail();
    subscribeBusiness($business, $owner);

    $this->actingAs($owner)->patch(route('businesses.settings.update', $business), [
        'default_tone' => 'warm',
        'primary_color' => '#0EA5E9',
        'accent_color' => '#14B8A6',
        'welcome_heading' => 'Welcome to Hotel Sun!',
        'welcome_subheading' => 'We would love to hear about your stay.',
        'is_public_page_enabled' => '1',
    ]);
    auth()->logout();

    $this->get(route('public.review.show', 'hotel-sun'))
        ->assertOk()
        ->assertSee('Welcome to Hotel Sun!')
        ->assertSee('We would love to hear about your stay.')
        ->assertSee('--rf-primary: #0EA5E9;', false)
        ->assertSee('--rf-accent: #14B8A6;', false);
});

test('unsafe css values in branding colors fall back to default theme', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Safe Theme Co',
        'category' => 'Retail / Shop',
    ]);

    $business = Business::where('slug', 'safe-theme-co')->firstOrFail();
    $business->setting->update([
        'primary_color' => 'red; }</style><script>alert(1)</script>',
        'accent_color' => 'invalid',
    ]);
    auth()->logout();

    $this->get(route('public.review.show', 'safe-theme-co'))
        ->assertOk()
        ->assertSee('--rf-primary: #4F46E5;', false)
        ->assertSee('--rf-accent: #7C3AED;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('disabled public page, inactive business, and invalid slug return 404', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Disabled Page Biz',
        'category' => 'Retail / Shop',
    ]);
    $disabledBiz = Business::where('slug', 'disabled-page-biz')->firstOrFail();
    $disabledBiz->setting->update(['is_public_page_enabled' => false]);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Inactive Biz',
        'category' => 'Retail / Shop',
    ]);
    $inactiveBiz = Business::where('slug', 'inactive-biz')->firstOrFail();
    $inactiveBiz->update(['status' => Business::STATUS_INACTIVE]);

    auth()->logout();

    $this->get(route('public.review.show', 'disabled-page-biz'))->assertNotFound();
    $this->get(route('public.review.show', 'inactive-biz'))->assertNotFound();
    $this->get(route('public.review.show', 'does-not-exist-slug'))->assertNotFound();
});

test('business A and business B public pages are strictly isolated', function () {
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();
    grantUserSubscription($ownerA);
    grantUserSubscription($ownerB);

    $this->actingAs($ownerA)->post('/businesses', [
        'name' => 'Alpha Bakery',
        'category' => 'Restaurant / Cafe',
    ]);

    $this->actingAs($ownerB)->post('/businesses', [
        'name' => 'Beta Motors',
        'category' => 'Automobile / Service Center',
    ]);

    auth()->logout();

    $this->get(route('public.review.show', 'alpha-bakery'))
        ->assertOk()
        ->assertSee('Alpha Bakery')
        ->assertSee('Food quality')
        ->assertDontSee('Beta Motors')
        ->assertDontSee('Repair experience');
});

test('experience topics load defaults and custom topics and reject invalid selections', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Bluebell',
        'category' => 'Manufacturing',
        'google_review_url' => 'https://g.page/r/bluebell/review',
    ]);

    $business = Business::where('slug', 'bluebell')->firstOrFail();
    subscribeBusiness($business, $owner);

    // Default category topics load
    $this->get(route('public.review.show', 'bluebell'))
        ->assertOk()
        ->assertSee('Order handling')
        ->assertSee('Packaging');

    // Custom topics via settings override defaults
    $this->actingAs($owner)->patch(route('businesses.settings.update', $business), [
        'default_tone' => 'professional',
        'is_public_page_enabled' => '1',
        'experience_topics_text' => "Custom Molding Quality\nOn-time Dispatch",
    ]);
    auth()->logout();

    $this->get(route('public.review.show', 'bluebell'))
        ->assertOk()
        ->assertSee('Custom Molding Quality')
        ->assertSee('On-time Dispatch');

    // Empty selection is rejected
    $this->post(route('public.review.continue', 'bluebell'), [
        'topics' => [],
    ])->assertSessionHasErrors('topics');

    // Arbitrary injected topic not configured for this business is rejected
    $this->post(route('public.review.continue', 'bluebell'), [
        'topics' => ['Injected Fake Topic'],
    ])->assertSessionHasErrors('topics.0');

    // Valid selection continues cleanly to next step
    $this->followingRedirects()->post(route('public.review.continue', 'bluebell'), [
        'topics' => ['Custom Molding Quality'],
        'note' => 'Great batch consistency.',
    ])
        ->assertOk()
        ->assertSee('Custom Molding Quality')
        ->assertSee('Great batch consistency.')
        ->assertSee('https://g.page/r/bluebell/review');
});

test('business details page shows public review URL and preview status', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Preview Test Biz',
        'category' => 'Education',
    ]);

    $business = Business::where('slug', 'preview-test-biz')->firstOrFail();
    subscribeBusiness($business, $owner);

    $this->actingAs($owner)
        ->get(route('businesses.show', $business))
        ->assertOk()
        ->assertSee(route('public.review.show', 'preview-test-biz'))
        ->assertSee('Preview Public Review Page');

    $business->setting->update(['is_public_page_enabled' => false]);

    $this->actingAs($owner)
        ->get(route('businesses.show', $business))
        ->assertOk()
        ->assertSee('Public Page Disabled')
        ->assertDontSee('Preview Public Review Page');
});

