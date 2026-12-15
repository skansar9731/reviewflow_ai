<?php

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('draft page presents multiple distinct AI review suggestions and single Copy Review & Open Google button', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Green Leaf Cafe',
        'category' => 'Restaurant / Cafe',
        'google_review_url' => 'https://g.page/r/green-leaf/review',
    ]);
    auth()->logout();

    $showResponse = $this->get(route('public.review.show', 'green-leaf-cafe'))
        ->assertOk()
        ->assertSee('How was your experience?')
        ->assertSee('Create AI Review Suggestions')
        ->assertSee('Overall experience')
        ->assertDontSee('Other (Write your own experience)')
        ->assertDontSee('name="language"', false)
        ->assertDontSee('name="tone"', false);

    // Verify Overall experience is the first topic card and checked by default
    $html = $showResponse->getContent();
    expect(strpos($html, 'Overall experience'))->toBeLessThan(strpos($html, 'Food quality'))
        ->and($html)->toContain('value="Overall experience"')
        ->and($html)->toContain('checked');

    $response = $this->followingRedirects()->post(route('public.review.continue', 'green-leaf-cafe'), [
        'topics' => ['Food quality', 'Ambience'],
    ]);

    $response->assertOk()
        ->assertSee('AI Review Suggestions')
        ->assertSee('Choose a review that reflects your experience. You can edit it before sharing.')
        ->assertSee('data-suggestion-card="0"', false)
        ->assertSee('data-suggestion-card="1"', false)
        ->assertSee('data-suggestion-card="2"', false)
        ->assertSee('Get More Options')
        ->assertSee('Change Experience')
        ->assertSee('Copy Review &amp; Open Google', false)
        ->assertDontSee('Other (Write your own experience)')
        ->assertDontSee('Your Review')
        ->assertDontSee('Continue to Google Reviews')
        ->assertSee('data-google-url="https://g.page/r/green-leaf/review"', false);

    // Verify Get More Options appends additional options without resetting edited draft
    $this->followingRedirects()->post(route('public.review.regenerate', 'green-leaf-cafe'), [
        'language' => 'en',
        'tone' => 'friendly',
        'mode' => 'more',
        'current_draft' => 'My custom edited review text.',
    ])
        ->assertOk()
        ->assertSee('My custom edited review text.')
        ->assertSee('data-suggestion-card="3"', false);
});

test('negative or neutral experiences are supported honestly and still allow Google handoff', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'City Care Clinic',
        'category' => 'Healthcare / Clinic',
        'google_review_url' => 'https://g.page/r/city-care/review',
    ]);
    auth()->logout();

    $response = $this->followingRedirects()->post(route('public.review.continue', 'city-care-clinic'), [
        'topics' => ['Wait time', 'Clear communication'],
        'note' => 'Waiting time was longer than expected, though staff explained the delay',
    ]);

    $response->assertOk()
        ->assertSee('Waiting time was longer than expected, though staff explained the delay')
        ->assertSee('data-google-url="https://g.page/r/city-care/review"', false);
});

test('different businesses use their own isolated Google Review URLs', function () {
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();
    grantUserSubscription($ownerA);
    grantUserSubscription($ownerB);

    $this->actingAs($ownerA)->post('/businesses', [
        'name' => 'Business Alpha',
        'category' => 'Retail / Shop',
        'google_review_url' => 'https://g.page/r/alpha-only/review',
    ]);

    $this->actingAs($ownerB)->post('/businesses', [
        'name' => 'Business Beta',
        'category' => 'Retail / Shop',
        'google_review_url' => 'https://g.page/r/beta-only/review',
    ]);
    auth()->logout();

    $this->followingRedirects()
        ->post(route('public.review.continue', 'business-alpha'), ['topics' => ['Product quality']])
        ->assertOk()
        ->assertSee('https://g.page/r/alpha-only/review')
        ->assertDontSee('https://g.page/r/beta-only/review');

    $this->followingRedirects()
        ->post(route('public.review.continue', 'business-beta'), ['topics' => ['Product quality']])
        ->assertOk()
        ->assertSee('https://g.page/r/beta-only/review')
        ->assertDontSee('https://g.page/r/alpha-only/review');
});

test('google review URL requires valid HTTPS URL during business creation and update', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Insecure Link Biz',
        'category' => 'Retail / Shop',
        'google_review_url' => 'http://g.page/r/insecure/review',
    ])->assertSessionHasErrors('google_review_url');

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Valid Link Biz',
        'category' => 'Retail / Shop',
        'google_review_url' => 'https://g.page/r/valid/review',
    ])->assertRedirect();

    $business = Business::where('slug', 'valid-link-biz')->firstOrFail();
    subscribeBusiness($business, $owner);

    $this->actingAs($owner)->put(route('businesses.update', $business), [
        'name' => 'Valid Link Biz',
        'slug' => 'valid-link-biz',
        'category' => 'Retail / Shop',
        'google_review_url' => 'http://example.com/not-https',
        'status' => Business::STATUS_ACTIVE,
    ])->assertSessionHasErrors('google_review_url');
});

test('PWA manifest, service worker, and icons exist and are linked in layouts', function () {
    expect(file_exists(public_path('manifest.webmanifest')))->toBeTrue()
        ->and(file_exists(public_path('sw.js')))->toBeTrue()
        ->and(file_exists(public_path('icons/icon-192.png')))->toBeTrue()
        ->and(file_exists(public_path('icons/icon-512.png')))->toBeTrue();

    $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);
    expect($manifest['name'] ?? null)->toBe('GSM DIGITAL SOLUTIONS AI')
        ->and($manifest['short_name'] ?? null)->toBe('GSM DIGITAL SOLUTIONS AI')
        ->and($manifest['display'] ?? null)->toBe('standalone');

    $this->get('/')->assertOk()->assertSee('manifest.webmanifest', false);
    $this->get('/login')->assertOk()->assertSee('manifest.webmanifest', false);
});

test('super admin check uses configured emails without exposing access to regular owners', function () {
    config(['reviewflow.super_admin_emails' => ['admin@reviewflow.example.com']]);

    $superAdmin = User::factory()->create(['email' => 'admin@reviewflow.example.com']);
    $regularOwner = User::factory()->create(['email' => 'owner@example.com']);

    expect($superAdmin->isSuperAdmin())->toBeTrue()
        ->and($regularOwner->isSuperAdmin())->toBeFalse();
});

test('customer-facing pages display GSM DIGITAL SOLUTIONS AI branding without ReviewFlow AI text', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Brand Check Biz',
        'category' => 'Retail / Shop',
    ]);
    auth()->logout();

    $this->get('/')
        ->assertOk()
        ->assertSee('GSM DIGITAL SOLUTIONS')
        ->assertDontSee('ReviewFlow AI');

    $this->get('/login')
        ->assertOk()
        ->assertSee('GSM DIGITAL SOLUTIONS')
        ->assertDontSee('ReviewFlow AI');

    $this->get(route('public.review.show', 'brand-check-biz'))
        ->assertOk()
        ->assertSee('Powered by')
        ->assertSee('GSM DIGITAL SOLUTIONS')
        ->assertDontSee('ReviewFlow AI');

    $this->followingRedirects()
        ->post(route('public.review.continue', 'brand-check-biz'), ['topics' => ['Product quality']])
        ->assertOk()
        ->assertSee('GSM DIGITAL SOLUTIONS')
        ->assertDontSee('ReviewFlow AI');
});

