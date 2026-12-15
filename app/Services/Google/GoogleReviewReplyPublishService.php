<?php

namespace App\Services\Google;

use App\Models\Business;
use App\Models\GoogleBusinessConnection;
use App\Models\GoogleReview;
use App\Models\GoogleReviewReply;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class GoogleReviewReplyPublishService
{
    public const REVIEWS_BASE_URL = 'https://mybusiness.googleapis.com/v4';

    public function __construct(
        private readonly GoogleBusinessProfileService $profileService,
    ) {}

    public function publish(Business $business, GoogleReview $review, User $actor): GoogleReviewReply
    {
        $connection = $business->googleConnection;

        if (! $connection || ! $connection->isConnected()) {
            throw new RuntimeException('Google Business Profile is not connected for this business.');
        }

        if (! $connection->hasPublishingScope()) {
            throw new RuntimeException(
                'Additional Google Business Profile permission (business.manage) is required to publish replies. Please reconnect your Google Business Profile.'
            );
        }

        $location = $review->location;
        if (
            ! $location
            || $review->business_id !== $business->getKey()
            || $location->google_business_connection_id !== $connection->getKey()
        ) {
            throw new RuntimeException('This review does not belong to an authorized Google Business location for this business.');
        }

        $accessToken = $this->profileService->getValidAccessToken($connection);

        $locked = DB::transaction(function () use ($review, $business) {
            $reply = GoogleReviewReply::query()
                ->where('google_review_id', $review->getKey())
                ->where('business_id', $business->getKey())
                ->lockForUpdate()
                ->first();

            if (! $reply) {
                throw new RuntimeException('No draft or approved reply exists for this review.');
            }

            if ($reply->status === GoogleReviewReply::STATUS_PUBLISHED) {
                throw new RuntimeException('This review reply has already been published to Google.');
            }

            if ($reply->status === GoogleReviewReply::STATUS_PUBLISHING) {
                throw new RuntimeException('This reply is currently being published. Please wait a moment.');
            }

            if (! $reply->isApprovedAndUnchanged()) {
                throw new RuntimeException('Reply must be explicitly approved and unmodified before publishing.');
            }

            $wasReconciliationNeeded = (bool) $reply->reconciliation_required;
            $approvedText = trim((string) $reply->approved_text);

            $reply->update([
                'status' => GoogleReviewReply::STATUS_PUBLISHING,
                'last_error' => null,
            ]);

            return [
                'reply' => $reply,
                'approved_text' => $approvedText,
                'reconciliation_required' => $wasReconciliationNeeded,
            ];
        });

        /** @var GoogleReviewReply $reply */
        $reply = $locked['reply'];
        $approvedText = $locked['approved_text'];
        $reconciliationRequired = $locked['reconciliation_required'];

        $reviewResourceName = rtrim($location->v4ParentResourceName(), '/') . '/reviews/' . $review->google_review_id;

        if ($reconciliationRequired) {
            $reconciled = $this->reconcileRemoteReply($accessToken, $reviewResourceName, $approvedText);
            if ($reconciled) {
                return $this->markPublished($reply, $review, $approvedText);
            }
        }

        $replyUrl = self::REVIEWS_BASE_URL . '/' . $reviewResourceName . '/reply';

        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(15)
                ->put($replyUrl, [
                    'comment' => $approvedText,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Google review reply publish timed out; attempting remote reconciliation.', [
                'business_id' => $business->getKey(),
                'google_review_id' => $review->getKey(),
                'google_review_reply_id' => $reply->getKey(),
                'actor_user_id' => $actor->getKey(),
            ]);

            if ($this->reconcileRemoteReply($accessToken, $reviewResourceName, $approvedText)) {
                return $this->markPublished($reply, $review, $approvedText);
            }

            $this->markFailed(
                $reply,
                'Publishing request timed out before confirmation from Google. Retry will check Google first to avoid duplicate publishing.',
                reconciliationRequired: true,
            );

            throw new RuntimeException('Publishing timed out. Please retry — the system will verify Google status before sending again.');
        } catch (Throwable $e) {
            $this->markFailed(
                $reply,
                'Unexpected error while publishing reply to Google.',
                reconciliationRequired: false,
            );

            Log::error('Google review reply publish exception.', [
                'business_id' => $business->getKey(),
                'google_review_id' => $review->getKey(),
                'google_review_reply_id' => $reply->getKey(),
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('Unable to publish reply to Google right now. Please try again.');
        }

        if (! $response->successful()) {
            $status = $response->status();
            $message = in_array($status, [401, 403], true)
                ? 'Google rejected publishing authorization (HTTP ' . $status . '). Please reconnect your Google Business Profile with management permissions.'
                : 'Google Business Profile API returned HTTP ' . $status . ' while publishing reply.';

            $this->markFailed($reply, $message, reconciliationRequired: false);

            Log::warning('Google review reply publish failed.', [
                'business_id' => $business->getKey(),
                'google_review_id' => $review->getKey(),
                'google_review_reply_id' => $reply->getKey(),
                'http_status' => $status,
            ]);

            throw new RuntimeException($message);
        }

        return $this->markPublished($reply, $review, $approvedText);
    }

    protected function reconcileRemoteReply(string $accessToken, string $reviewResourceName, string $expectedComment): bool
    {
        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(10)
                ->get(self::REVIEWS_BASE_URL . '/' . $reviewResourceName);

            if (! $response->successful()) {
                return false;
            }

            $remoteComment = trim((string) data_get($response->json(), 'reviewReply.comment', ''));

            return $remoteComment !== '' && $remoteComment === trim($expectedComment);
        } catch (Throwable) {
            return false;
        }
    }

    protected function markPublished(GoogleReviewReply $reply, GoogleReview $review, string $approvedText): GoogleReviewReply
    {
        return DB::transaction(function () use ($reply, $review, $approvedText) {
            $now = now();

            $reply->update([
                'status' => GoogleReviewReply::STATUS_PUBLISHED,
                'published_text' => $approvedText,
                'published_at' => $now,
                'last_error' => null,
                'reconciliation_required' => false,
            ]);

            $review->update([
                'review_reply_comment' => $approvedText,
                'review_reply_updated_at' => $now,
            ]);

            return $reply->fresh();
        });
    }

    protected function markFailed(GoogleReviewReply $reply, string $message, bool $reconciliationRequired): void
    {
        $reply->update([
            'status' => GoogleReviewReply::STATUS_FAILED,
            'last_error' => $message,
            'reconciliation_required' => $reconciliationRequired,
        ]);
    }
}
