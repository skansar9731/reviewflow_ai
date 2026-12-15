<?php

use App\Models\Business;
use App\Models\BusinessFunnelMetric;
use App\Models\User;
use App\Services\Analytics\FunnelAnalyticsService;
use App\Services\Analytics\FunnelEvent;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('public page view, experience selection, draft generation, and handoff record privacy-safe aggregate metrics', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Funnel Cafe',
        'category' => 'Restaurant / Cafe',
        'google_review_url' => 'https://g.page/r/funnel-cafe/review',
    ]);
    $business = Business::where('slug', 'funnel-cafe')->firstOrFail();
    auth()->logout();

    // First visit records PUBLIC_PAGE_VIEW; second refresh in same session does not double-count
    $this->get(route('public.review.show', 'funnel-cafe'))->assertOk();
    $this->get(route('public.review.show', 'funnel-cafe'))->assertOk();

    // Continue records EXPERIENCE_SELECTED and DRAFT_GENERATED
    $this->followingRedirects()->post(route('public.review.continue', 'funnel-cafe'), [
        'topics' => ['Food quality', 'Staff service'],
    ])->assertOk();

    // Handoff records COPY_AND_OPEN_GOOGLE
    $this->post(route('public.review.handoff', 'funnel-cafe'))->assertNoContent();
    $this->post(route('public.review.handoff', 'funnel-cafe'))->assertNoContent();

    $summary = app(FunnelAnalyticsService::class)->summaryForBusiness($business, 'today');

    expect($summary['counts'])->toBe([
        'public_page_view' => 1,
        'experience_selected' => 1,
        'draft_generated' => 1,
        'copy_and_open_google' => 1,
    ]);
});

test('failed AI provider generation does not count as successful DRAFT_GENERATED', function () {
    config([
        'reviewflow.ai.driver' => 'openai',
        'reviewflow.ai.openai.api_key' => 'sk-test-key',
    ]);
    Http::fake(['*' => Http::response(['error' => 'quota exceeded'], 429)]);

    $owner = User::factory()->create();
    grantUserSubscription($owner);
    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Fallback Metrics Biz',
        'category' => 'Retail / Shop',
    ]);
    $business = Business::where('slug', 'fallback-metrics-biz')->firstOrFail();
    auth()->logout();

    $this->followingRedirects()->post(route('public.review.continue', 'fallback-metrics-biz'), [
        'topics' => ['Product quality'],
    ])->assertOk();

    $summary = app(FunnelAnalyticsService::class)->summaryForBusiness($business, 'today');

    expect($summary['counts']['experience_selected'])->toBe(1)
        ->and($summary['counts']['draft_generated'])->toBe(0);
});

test('analytics date filters and empty state work accurately', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);
    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Filter Metrics Biz',
        'category' => 'Retail / Shop',
    ]);
    $business = Business::where('slug', 'filter-metrics-biz')->firstOrFail();
    subscribeBusiness($business, $owner);

    // Empty state initially
    $this->actingAs($owner)
        ->get(route('businesses.show', $business))
        ->assertOk()
        ->assertSee('No funnel activity recorded for this period yet.');

    $today = CarbonImmutable::today();

    BusinessFunnelMetric::create([
        'business_id' => $business->id,
        'event_type' => FunnelEvent::PUBLIC_PAGE_VIEW->value,
        'event_date' => $today->toDateString(),
        'event_count' => 5,
    ]);
    BusinessFunnelMetric::create([
        'business_id' => $business->id,
        'event_type' => FunnelEvent::PUBLIC_PAGE_VIEW->value,
        'event_date' => $today->subDays(10)->toDateString(),
        'event_count' => 12,
    ]);
    BusinessFunnelMetric::create([
        'business_id' => $business->id,
        'event_type' => FunnelEvent::PUBLIC_PAGE_VIEW->value,
        'event_date' => $today->subDays(45)->toDateString(),
        'event_count' => 20,
    ]);

    $service = app(FunnelAnalyticsService::class);

    expect($service->summaryForBusiness($business, 'today')['counts']['public_page_view'])->toBe(5)
        ->and($service->summaryForBusiness($business, '7d')['counts']['public_page_view'])->toBe(5)
        ->and($service->summaryForBusiness($business, '30d')['counts']['public_page_view'])->toBe(17)
        ->and($service->summaryForBusiness($business, 'all')['counts']['public_page_view'])->toBe(37);
});

test('super admin sees platform-wide aggregation while customer tenant isolation is strictly enforced', function () {
    config(['reviewflow.super_admin_emails' => ['admin@gsmdigital.example.com']]);
    $superAdmin = User::factory()->create(['email' => 'admin@gsmdigital.example.com']);
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();
    grantUserSubscription($ownerA);
    grantUserSubscription($ownerB);

    $this->actingAs($ownerA)->post('/businesses', [
        'name' => 'Tenant A Biz',
        'category' => 'Retail / Shop',
    ]);
    $this->actingAs($ownerB)->post('/businesses', [
        'name' => 'Tenant B Biz',
        'category' => 'Retail / Shop',
    ]);

    $bizA = Business::where('slug', 'tenant-a-biz')->firstOrFail();
    $bizB = Business::where('slug', 'tenant-b-biz')->firstOrFail();
    subscribeBusiness($bizA, $ownerA);
    subscribeBusiness($bizB, $ownerB);

    BusinessFunnelMetric::create([
        'business_id' => $bizA->id,
        'event_type' => FunnelEvent::PUBLIC_PAGE_VIEW->value,
        'event_date' => CarbonImmutable::today()->toDateString(),
        'event_count' => 1143,
    ]);
    BusinessFunnelMetric::create([
        'business_id' => $bizB->id,
        'event_type' => FunnelEvent::PUBLIC_PAGE_VIEW->value,
        'event_date' => CarbonImmutable::today()->toDateString(),
        'event_count' => 2987,
    ]);

    // Super Admin sees platform-wide sum (4,130)
    $this->actingAs($superAdmin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Platform-Wide Funnel Analytics')
        ->assertSee('4,130');

    // Customer A sees only their own (1,143), cannot view Customer B or /admin
    $this->actingAs($ownerA)
        ->get(route('businesses.show', $bizA))
        ->assertOk()
        ->assertSee('1,143')
        ->assertDontSee('2,987');

    $this->actingAs($ownerA)->get(route('businesses.show', $bizB))->assertForbidden();
    $this->actingAs($ownerA)->get('/admin')->assertForbidden();

    // Guest cannot access analytics pages
    auth()->logout();
    $this->get(route('businesses.show', $bizA))->assertRedirect('/login');
    $this->get('/admin')->assertRedirect('/login');
});

test('analytics failures do not break the public review flow', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);
    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Resilient Biz',
        'category' => 'Retail / Shop',
    ]);
    auth()->logout();

    $failingAnalytics = Mockery::mock(FunnelAnalyticsService::class);
    $failingAnalytics->shouldReceive('recordOnceInSession')->andReturnNull();
    $failingAnalytics->shouldReceive('record')->andReturnNull();
    app()->instance(FunnelAnalyticsService::class, $failingAnalytics);

    $this->get(route('public.review.show', 'resilient-biz'))->assertOk();
    $this->followingRedirects()->post(route('public.review.continue', 'resilient-biz'), [
        'topics' => ['Product quality'],
    ])->assertOk();
});
