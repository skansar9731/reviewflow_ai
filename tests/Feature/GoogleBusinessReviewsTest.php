<?php

use App\Models\Business;
use App\Models\GoogleBusinessConnection;
use App\Models\GoogleBusinessLocation;
use App\Models\GoogleReview;
use App\Models\User;
use App\Services\Google\GoogleBusinessProfileService;
use App\Services\Google\GoogleReviewSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function makeGoogleBiz(string $name, string $slug, string $email): array
{
    $user = User::factory()->create(['name' => "{$name} Owner", 'email' => $email]);
    $business = Business::create([
        'owner_id' => $user->id,
        'name' => $name,
        'slug' => $slug,
        'status' => Business::STATUS_ACTIVE,
    ]);
    $business->users()->attach($user->id, ['role' => 'owner']);

    return [$user, $business];
}

function enableMockGoogleConfig(): void
{
    config([
        'services.google_business.enabled' => true,
        'services.google_business.client_id' => 'test-google-client-id',
        'services.google_business.client_secret' => 'test-google-client-secret',
        'services.google_business.redirect_uri' => 'http://localhost:8000/google-reviews/oauth/callback',
    ]);
}

test('1, 2, 3, 4, 5. customer can start OAuth, invalid state is rejected, valid callback stores encrypted tokens without exposing them', function () {
    enableMockGoogleConfig();
    [$owner, $business] = makeGoogleBiz('GSM Digital Solution', 'gsm-digital-solution', 'gsm-gbp@example.com');

    // 1. Start OAuth
    $connectResp = $this->actingAs($owner)->post(route('google-reviews.connect', $business));
    $connectResp->assertRedirect();
    $redirectUrl = $connectResp->headers->get('Location');
    expect($redirectUrl)->toContain('accounts.google.com/o/oauth2/v2/auth')
        ->and($redirectUrl)->toContain('business.manage');

    $sessionState = session('google_oauth_state.state');
    expect($sessionState)->not->toBeEmpty();

    // 2. Invalid OAuth state is rejected
    $this->actingAs($owner)
        ->get(route('google-reviews.callback', ['state' => 'wrong-state', 'code' => 'auth-code']))
        ->assertRedirect(route('google-reviews.index'))
        ->assertSessionHas('error');

    // Re-start to populate fresh state
    $this->actingAs($owner)->post(route('google-reviews.connect', $business));
    $validState = session('google_oauth_state.state');

    Http::fake([
        GoogleBusinessProfileService::OAUTH_TOKEN_URL => Http::response([
            'access_token' => 'secret-access-token-123',
            'refresh_token' => 'secret-refresh-token-456',
            'expires_in' => 3600,
        ], 200),
        GoogleBusinessProfileService::USERINFO_URL => Http::response([
            'email' => 'owner-google@gmail.com',
        ], 200),
        GoogleBusinessProfileService::ACCOUNTS_URL => Http::response([
            'accounts' => [
                ['name' => 'accounts/111222333', 'accountName' => 'GSM Google Account'],
            ],
        ], 200),
        GoogleBusinessProfileService::LOCATIONS_BASE_URL . '/accounts/111222333/locations*' => Http::response([
            'locations' => [
                ['name' => 'locations/999888777', 'title' => 'GSM Main Branch', 'storeCode' => 'GSM-01'],
            ],
        ], 200),
    ]);

    // 3. Valid callback associates connection & location with business
    $this->actingAs($owner)
        ->get(route('google-reviews.callback', ['state' => $validState, 'code' => 'valid-code-1']))
        ->assertRedirect(route('google-reviews.index', ['business' => $business->id]))
        ->assertSessionHas('status');

    $connection = GoogleBusinessConnection::where('business_id', $business->id)->firstOrFail();
    expect($connection->connection_status)->toBe(GoogleBusinessConnection::STATUS_CONNECTED)
        ->and($connection->google_email)->toBe('owner-google@gmail.com')
        ->and($connection->access_token)->toBe('secret-access-token-123')
        ->and($connection->refresh_token)->toBe('secret-refresh-token-456');

    // 4. Tokens are encrypted at rest in DB
    $rawRow = DB::table('google_business_connections')->where('id', $connection->id)->first();
    expect($rawRow->access_token)->not->toBe('secret-access-token-123')
        ->and($rawRow->refresh_token)->not->toBe('secret-refresh-token-456');

    // 5. Tokens are never exposed in frontend responses or model JSON
    expect($connection->toArray())->not->toHaveKeys(['access_token', 'refresh_token']);
    $this->actingAs($owner)
        ->get(route('google-reviews.index', ['business' => $business->id]))
        ->assertOk()
        ->assertSee('GSM Main Branch')
        ->assertDontSee('secret-access-token-123')
        ->assertDontSee('secret-refresh-token-456');
});

test('6, 7, 8, 16. strict multi-tenant isolation blocks cross-customer connections, locations, and reviews', function () {
    enableMockGoogleConfig();
    [$ownerA, $bizA] = makeGoogleBiz('Biz A', 'biz-a-gbp', 'a-gbp@example.com');
    [$ownerB, $bizB] = makeGoogleBiz('Biz B', 'biz-b-gbp', 'b-gbp@example.com');

    $connA = GoogleBusinessConnection::create([
        'business_id' => $bizA->id,
        'user_id' => $ownerA->id,
        'google_account_id' => 'accounts/100',
        'access_token' => 'tok-a',
        'refresh_token' => 'ref-a',
        'token_expires_at' => now()->addHour(),
        'connection_status' => GoogleBusinessConnection::STATUS_CONNECTED,
    ]);

    $locA = GoogleBusinessLocation::create([
        'business_id' => $bizA->id,
        'google_business_connection_id' => $connA->id,
        'google_account_name' => 'accounts/100',
        'google_location_name' => 'locations/1001',
        'location_title' => 'Biz A Location',
        'is_selected' => true,
    ]);

    GoogleReview::create([
        'business_id' => $bizA->id,
        'google_business_location_id' => $locA->id,
        'google_review_id' => 'accounts/100/locations/1001/reviews/rev-a-1',
        'reviewer_name' => 'Secret Reviewer A',
        'star_rating' => 5,
        'comment' => 'Great work by Biz A!',
        'google_created_at' => now(),
    ]);

    // Owner B cannot connect, select location, sync, or disconnect Biz A
    $this->actingAs($ownerB)->post(route('google-reviews.connect', $bizA))->assertForbidden();
    $this->actingAs($ownerB)->post(route('google-reviews.location', $bizA), ['location_id' => $locA->id])->assertForbidden();
    $this->actingAs($ownerB)->post(route('google-reviews.sync', $bizA))->assertForbidden();
    $this->actingAs($ownerB)->post(route('google-reviews.disconnect', $bizA))->assertForbidden();

    // Owner B cannot select Biz A's location ID under Biz B (IDOR prevention)
    $this->actingAs($ownerB)
        ->post(route('google-reviews.location', $bizB), ['location_id' => $locA->id])
        ->assertNotFound();

    // Owner B's dashboard shows empty state and never leaks Biz A's reviews
    $this->actingAs($ownerB)
        ->get(route('google-reviews.index'))
        ->assertOk()
        ->assertSee('No Google reviews synchronized yet')
        ->assertDontSee('Secret Reviewer A')
        ->assertDontSee('Biz A Location');
});

test('9, 10, 11, 14. review sync supports pagination, prevents duplicates, and updates existing reviews', function () {
    enableMockGoogleConfig();
    [$owner, $business] = makeGoogleBiz('Sync Biz', 'sync-biz', 'sync@example.com');

    $conn = GoogleBusinessConnection::create([
        'business_id' => $business->id,
        'user_id' => $owner->id,
        'google_account_id' => 'accounts/200',
        'access_token' => 'valid-tok',
        'refresh_token' => 'valid-ref',
        'token_expires_at' => now()->addHour(),
        'connection_status' => GoogleBusinessConnection::STATUS_CONNECTED,
    ]);

    $loc = GoogleBusinessLocation::create([
        'business_id' => $business->id,
        'google_business_connection_id' => $conn->id,
        'google_account_name' => 'accounts/200',
        'google_location_name' => 'locations/2001',
        'location_title' => 'Sync Location',
        'is_selected' => true,
    ]);

    Http::fakeSequence()
        ->push([
            'reviews' => [
                [
                    'name' => 'accounts/200/locations/2001/reviews/r1',
                    'reviewer' => ['displayName' => 'Alice'],
                    'starRating' => 'FIVE',
                    'comment' => 'Original comment',
                    'createTime' => '2026-12-01T10:00:00Z',
                    'updateTime' => '2026-12-01T10:00:00Z',
                ],
            ],
            'nextPageToken' => 'page-2-token',
        ], 200)
        ->push([
            'reviews' => [
                [
                    'name' => 'accounts/200/locations/2001/reviews/r2',
                    'reviewer' => ['displayName' => 'Bob'],
                    'starRating' => 'FOUR',
                    'comment' => 'Good service',
                    'createTime' => '2026-12-02T10:00:00Z',
                    'updateTime' => '2026-12-02T10:00:00Z',
                ],
            ],
        ], 200)
        // Second sync updates r1 without duplicating r1 or r2
        ->push([
            'reviews' => [
                [
                    'name' => 'accounts/200/locations/2001/reviews/r1',
                    'reviewer' => ['displayName' => 'Alice'],
                    'starRating' => 'FOUR',
                    'comment' => 'Updated comment',
                    'reviewReply' => ['comment' => 'Thank you Alice!', 'updateTime' => '2026-12-03T10:00:00Z'],
                    'createTime' => '2026-12-01T10:00:00Z',
                    'updateTime' => '2026-12-03T10:00:00Z',
                ],
            ],
        ], 200);

    $this->actingAs($owner)
        ->post(route('google-reviews.sync', $business))
        ->assertRedirect(route('google-reviews.index', ['business' => $business->id]))
        ->assertSessionHas('status');

    expect(GoogleReview::where('business_id', $business->id)->count())->toBe(2)
        ->and($loc->fresh()->sync_status)->toBe(GoogleBusinessLocation::SYNC_SYNCED);

    // Second manual sync updates r1 cleanly
    $this->actingAs($owner)->post(route('google-reviews.sync', $business));

    $r1 = GoogleReview::where('google_review_id', 'accounts/200/locations/2001/reviews/r1')->firstOrFail();
    expect(GoogleReview::where('business_id', $business->id)->count())->toBe(2)
        ->and($r1->comment)->toBe('Updated comment')
        ->and($r1->star_rating)->toBe(4)
        ->and($r1->review_reply_comment)->toBe('Thank you Alice!');

    // Dashboard shows KPIs and reviews
    $this->actingAs($owner)
        ->get(route('google-reviews.index', ['business' => $business->id]))
        ->assertOk()
        ->assertSee('Updated comment')
        ->assertSee('Thank you Alice!')
        ->assertSee('Bob');
});

test('12, 13, 15. API errors and expired authorization do not delete existing reviews and mark failure safely', function () {
    enableMockGoogleConfig();
    [$owner, $business] = makeGoogleBiz('Error Biz', 'err-biz', 'err-gbp@example.com');

    $conn = GoogleBusinessConnection::create([
        'business_id' => $business->id,
        'user_id' => $owner->id,
        'google_account_id' => 'accounts/300',
        'access_token' => 'expired-tok',
        'refresh_token' => 'revoked-ref',
        'token_expires_at' => now()->subHour(),
        'connection_status' => GoogleBusinessConnection::STATUS_CONNECTED,
    ]);

    $loc = GoogleBusinessLocation::create([
        'business_id' => $business->id,
        'google_business_connection_id' => $conn->id,
        'google_account_name' => 'accounts/300',
        'google_location_name' => 'locations/3001',
        'location_title' => 'Error Location',
        'is_selected' => true,
    ]);

    GoogleReview::create([
        'business_id' => $business->id,
        'google_business_location_id' => $loc->id,
        'google_review_id' => 'accounts/300/locations/3001/reviews/keep-me',
        'reviewer_name' => 'Preserved Customer',
        'star_rating' => 5,
        'comment' => 'Must not be deleted on API failure',
        'google_created_at' => now(),
    ]);

    Http::fake([
        GoogleBusinessProfileService::OAUTH_TOKEN_URL => Http::response(['error' => 'invalid_grant'], 400),
    ]);

    expect(fn () => app(GoogleReviewSyncService::class)->syncLocation($loc))->toThrow(RuntimeException::class);

    expect($conn->fresh()->connection_status)->toBe(GoogleBusinessConnection::STATUS_REVOKED)
        ->and($loc->fresh()->sync_status)->toBe(GoogleBusinessLocation::SYNC_FAILED)
        ->and(GoogleReview::where('business_id', $business->id)->count())->toBe(1);
});
