<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\GoogleBusinessConnection;
use App\Models\GoogleBusinessLocation;
use App\Models\GoogleReview;
use App\Models\GoogleReviewReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleReviewRepliesTest extends TestCase
{
    use RefreshDatabase;

    private function createBusinessWithReview(
        string $grantedScopes = 'https://www.googleapis.com/auth/business.manage',
        int $starRating = 5,
        ?string $comment = 'Excellent service and very helpful team!',
    ): array {
        $owner = User::factory()->create();
        $business = Business::create([
            'owner_id' => $owner->id,
            'name' => 'GSM Digital Solution',
            'slug' => 'gsm-digital-' . uniqid(),
            'category' => 'Digital Services',
            'google_review_url' => 'https://g.page/r/example/review',
        ]);

        $connection = GoogleBusinessConnection::create([
            'business_id' => $business->id,
            'user_id' => $owner->id,
            'google_account_id' => 'accounts/123456',
            'google_account_name' => 'GSM Account',
            'google_email' => 'owner@example.com',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'token_expires_at' => now()->addHour(),
            'connection_status' => GoogleBusinessConnection::STATUS_CONNECTED,
            'granted_scopes' => $grantedScopes,
        ]);

        $location = GoogleBusinessLocation::create([
            'business_id' => $business->id,
            'google_business_connection_id' => $connection->id,
            'google_account_name' => 'accounts/123456',
            'google_location_name' => 'locations/987654',
            'location_title' => 'GSM Main Office',
            'is_selected' => true,
        ]);

        $review = GoogleReview::create([
            'business_id' => $business->id,
            'google_business_location_id' => $location->id,
            'google_review_id' => 'rev_001',
            'reviewer_name' => 'Aarav Sharma',
            'star_rating' => $starRating,
            'comment' => $comment,
            'google_created_at' => now()->subDay(),
        ]);

        return [$owner, $business, $connection, $location, $review];
    }

    public function test_owner_can_generate_ai_suggestions_via_gemini_and_never_auto_approves_or_publishes(): void
    {
        [$owner, $business, , , $review] = $this->createBusinessWithReview();

        config([
            'reviewflow.ai.driver' => 'gemini',
            'reviewflow.ai.gemini.api_key' => 'fake-gemini-key',
            'reviewflow.ai.gemini.model' => 'gemini-2.5-flash',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'suggestions' => [
                                    ['style' => 'Professional Option 1', 'text' => 'Thank you Aarav for your kind 5-star review!'],
                                    ['style' => 'Professional Option 2', 'text' => 'We truly appreciate your feedback and support.'],
                                    ['style' => 'Professional Option 3', 'text' => 'Glad our team could assist you well!'],
                                ],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($owner)->post(route('google-reviews.replies.generate', [$business, $review]), [
            'language' => 'English',
            'reply_style' => 'Professional',
        ]);

        $response->assertRedirect(route('google-reviews.index', ['business' => $business->id]));

        $reply = GoogleReviewReply::where('google_review_id', $review->id)->firstOrFail();
        $this->assertSame(GoogleReviewReply::STATUS_DRAFT, $reply->status);
        $this->assertSame(GoogleReviewReply::SOURCE_AI, $reply->source_type);
        $this->assertSame('gemini', $reply->ai_provider);
        $this->assertCount(3, $reply->suggestions);
        $this->assertNull($reply->approved_at);
        $this->assertNull($reply->published_at);
    }

    public function test_fallback_template_suggestions_work_for_hindi_marathi_and_empty_or_low_rating_reviews(): void
    {
        config(['reviewflow.ai.driver' => 'fallback']);

        [$owner, $business, , , $review] = $this->createBusinessWithReview(starRating: 1, comment: null);

        foreach (['Hindi', 'Marathi', 'English'] as $language) {
            $this->actingAs($owner)->post(route('google-reviews.replies.generate', [$business, $review]), [
                'language' => $language,
                'reply_style' => 'Friendly',
            ])->assertRedirect();

            $reply = GoogleReviewReply::where('google_review_id', $review->id)->firstOrFail();
            $this->assertSame(GoogleReviewReply::SOURCE_TEMPLATE, $reply->source_type);
            $this->assertSame('template', $reply->ai_provider);
            $this->assertSame($language, $reply->language);
            $this->assertCount(3, $reply->suggestions);
        }
    }

    public function test_editing_draft_invalidates_previous_approval(): void
    {
        [$owner, $business, , , $review] = $this->createBusinessWithReview();

        $this->actingAs($owner)->post(route('google-reviews.replies.approve', [$business, $review]), [
            'approved_text' => 'Thank you for visiting GSM Digital Solution!',
        ])->assertRedirect();

        $reply = GoogleReviewReply::where('google_review_id', $review->id)->firstOrFail();
        $this->assertSame(GoogleReviewReply::STATUS_APPROVED, $reply->status);
        $this->assertNotNull($reply->approved_at);

        $this->actingAs($owner)->post(route('google-reviews.replies.draft', [$business, $review]), [
            'draft_text' => 'Updated draft reply text that needs fresh approval.',
        ])->assertRedirect();

        $reply->refresh();
        $this->assertSame(GoogleReviewReply::STATUS_DRAFT, $reply->status);
        $this->assertNull($reply->approved_text);
        $this->assertNull($reply->approved_text_hash);
        $this->assertNull($reply->approved_by);
        $this->assertNull($reply->approved_at);
    }

    public function test_publish_requires_explicit_approval_and_valid_hash(): void
    {
        Http::fake();
        [$owner, $business, , , $review] = $this->createBusinessWithReview();

        GoogleReviewReply::create([
            'business_id' => $business->id,
            'google_review_id' => $review->id,
            'user_id' => $owner->id,
            'draft_text' => 'Unapproved draft',
            'status' => GoogleReviewReply::STATUS_DRAFT,
        ]);

        $this->actingAs($owner)
            ->post(route('google-reviews.replies.publish', [$business, $review]))
            ->assertRedirect()
            ->assertSessionHas('error');

        Http::assertNothingSent();

        // Tampered hash even if status = approved
        GoogleReviewReply::where('google_review_id', $review->id)->update([
            'status' => GoogleReviewReply::STATUS_APPROVED,
            'approved_text' => 'Tampered text',
            'approved_text_hash' => GoogleReviewReply::hashText('Original text'),
        ]);

        $this->actingAs($owner)
            ->post(route('google-reviews.replies.publish', [$business, $review]))
            ->assertRedirect()
            ->assertSessionHas('error');

        Http::assertNothingSent();
    }

    public function test_publish_requires_business_manage_scope(): void
    {
        Http::fake();
        [$owner, $business, , , $review] = $this->createBusinessWithReview(grantedScopes: 'openid email profile');

        $this->actingAs($owner)->post(route('google-reviews.replies.approve', [$business, $review]), [
            'approved_text' => 'Approved reply text.',
        ])->assertRedirect();

        $this->actingAs($owner)
            ->post(route('google-reviews.replies.publish', [$business, $review]))
            ->assertRedirect()
            ->assertSessionHas('error');

        Http::assertNothingSent();
    }

    public function test_owner_can_publish_approved_reply_to_google_and_prevents_duplicate_publish(): void
    {
        [$owner, $business, , , $review] = $this->createBusinessWithReview();

        Http::fake([
            'https://mybusiness.googleapis.com/v4/accounts/123456/locations/987654/reviews/rev_001/reply' => Http::response([
                'comment' => 'Thank you for your 5-star review!',
                'updateTime' => now()->toIso8601String(),
            ], 200),
        ]);

        $this->actingAs($owner)->post(route('google-reviews.replies.approve', [$business, $review]), [
            'approved_text' => 'Thank you for your 5-star review!',
        ])->assertRedirect();

        $this->actingAs($owner)
            ->post(route('google-reviews.replies.publish', [$business, $review]))
            ->assertRedirect()
            ->assertSessionHas('status');

        $reply = GoogleReviewReply::where('google_review_id', $review->id)->firstOrFail();
        $this->assertSame(GoogleReviewReply::STATUS_PUBLISHED, $reply->status);
        $this->assertSame('Thank you for your 5-star review!', $reply->published_text);
        $this->assertNotNull($reply->published_at);

        $review->refresh();
        $this->assertSame('Thank you for your 5-star review!', $review->review_reply_comment);

        // Second publish attempt must be rejected without calling Google API again
        $this->actingAs($owner)
            ->post(route('google-reviews.replies.publish', [$business, $review]))
            ->assertRedirect()
            ->assertSessionHas('error');

        Http::assertSentCount(1);
    }

    public function test_timeout_reconciles_remote_reply_on_retry_without_duplicate_put(): void
    {
        [$owner, $business, , , $review] = $this->createBusinessWithReview();
        $approvedText = 'Thank you for visiting!';

        $this->actingAs($owner)->post(route('google-reviews.replies.approve', [$business, $review]), [
            'approved_text' => $approvedText,
        ])->assertRedirect();

        $getCalls = 0;
        $putCalls = 0;

        Http::fake(function ($request) use (&$getCalls, &$putCalls, $approvedText) {
            if ($request->method() === 'PUT') {
                $putCalls++;
                throw new ConnectionException('cURL error 28: Operation timed out');
            }

            if ($request->method() === 'GET') {
                $getCalls++;
                if ($getCalls === 1) {
                    return Http::response([], 500);
                }

                return Http::response([
                    'reviewReply' => ['comment' => $approvedText],
                ], 200);
            }

            return Http::response([], 404);
        });

        $this->actingAs($owner)
            ->post(route('google-reviews.replies.publish', [$business, $review]))
            ->assertRedirect()
            ->assertSessionHas('error');

        $reply = GoogleReviewReply::where('google_review_id', $review->id)->firstOrFail();
        $this->assertSame(GoogleReviewReply::STATUS_FAILED, $reply->status);
        $this->assertTrue($reply->reconciliation_required);

        // Re-approve (preserving reconciliation_required or marking approved for retry)
        $this->actingAs($owner)->post(route('google-reviews.replies.approve', [$business, $review]), [
            'approved_text' => $approvedText,
        ])->assertRedirect();

        $reply->update(['reconciliation_required' => true]);

        $this->actingAs($owner)
            ->post(route('google-reviews.replies.publish', [$business, $review]))
            ->assertRedirect()
            ->assertSessionHas('status');

        $reply->refresh();
        $this->assertSame(GoogleReviewReply::STATUS_PUBLISHED, $reply->status);
        $this->assertFalse($reply->reconciliation_required);
        $this->assertSame(1, $putCalls);
        $this->assertSame(2, $getCalls);
    }

    public function test_multi_tenant_isolation_blocks_unauthorized_users_and_cross_business_reviews(): void
    {
        [, $business, , , $review] = $this->createBusinessWithReview();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)
            ->post(route('google-reviews.replies.generate', [$business, $review]), [
                'language' => 'English',
                'reply_style' => 'Professional',
            ])
            ->assertForbidden();

        $this->actingAs($intruder)
            ->post(route('google-reviews.replies.approve', [$business, $review]), [
                'approved_text' => 'Unauthorized',
            ])
            ->assertForbidden();

        $this->actingAs($intruder)
            ->post(route('google-reviews.replies.publish', [$business, $review]))
            ->assertForbidden();

        // Cross-business review mismatch
        [$ownerB, $businessB] = $this->createBusinessWithReview();
        $this->actingAs($ownerB)
            ->post(route('google-reviews.replies.approve', [$businessB, $review]), [
                'approved_text' => 'Wrong business review',
            ])
            ->assertNotFound();
    }
}
