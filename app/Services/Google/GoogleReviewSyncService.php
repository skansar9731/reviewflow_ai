<?php

namespace App\Services\Google;

use App\Models\GoogleBusinessConnection;
use App\Models\GoogleBusinessLocation;
use App\Models\GoogleReview;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleReviewSyncService
{
    public const REVIEWS_BASE_URL = 'https://mybusiness.googleapis.com/v4';

    public function __construct(
        private readonly GoogleBusinessProfileService $profileService,
    ) {}

    /**
     * Synchronize all pages of Google reviews for an authorized location.
     */
    public function syncLocation(GoogleBusinessLocation $location): int
    {
        $location->loadMissing('connection');
        $connection = $location->connection;

        if (! $connection || ! $connection->isConnected()) {
            $location->update([
                'sync_status' => GoogleBusinessLocation::SYNC_FAILED,
                'last_sync_error' => 'Google Business Profile is not connected or authorization has expired.',
            ]);

            throw new RuntimeException('Google Business Profile is not connected. Please reconnect.');
        }

        $location->update([
            'sync_status' => GoogleBusinessLocation::SYNC_SYNCING,
            'last_sync_error' => null,
        ]);

        try {
            $accessToken = $this->profileService->getValidAccessToken($connection);
            $parent = $location->v4ParentResourceName();
            $pageToken = null;
            $syncedCount = 0;
            $pageGuard = 0;

            do {
                $pageGuard++;
                $query = ['pageSize' => 50];
                if ($pageToken !== null && $pageToken !== '') {
                    $query['pageToken'] = $pageToken;
                }

                $response = Http::withToken($accessToken)
                    ->timeout(15)
                    ->get(self::REVIEWS_BASE_URL . '/' . ltrim($parent, '/') . '/reviews', $query);

                if ($response->status() === 401) {
                    $connection->update([
                        'connection_status' => GoogleBusinessConnection::STATUS_REVOKED,
                        'last_error' => 'Google authorization expired or was revoked. Please reconnect.',
                    ]);

                    throw new RuntimeException('Google authorization expired or was revoked. Please reconnect.');
                }

                if ($response->status() === 403) {
                    throw new RuntimeException('Missing Google Business Profile Reviews API permission.');
                }

                if ($response->status() === 429) {
                    throw new RuntimeException('Google API quota exceeded. Existing reviews were preserved; please retry later.');
                }

                if (! $response->successful()) {
                    throw new RuntimeException('Google Reviews API returned an error (HTTP ' . $response->status() . ').');
                }

                $reviews = $response->json('reviews');
                if (is_array($reviews)) {
                    foreach ($reviews as $reviewData) {
                        $resourceId = (string) ($reviewData['name'] ?? $reviewData['reviewId'] ?? '');
                        if ($resourceId === '') {
                            continue;
                        }

                        $reply = is_array($reviewData['reviewReply'] ?? null) ? $reviewData['reviewReply'] : null;

                        GoogleReview::updateOrCreate(
                            [
                                'google_business_location_id' => $location->getKey(),
                                'google_review_id' => $resourceId,
                            ],
                            [
                                'business_id' => $location->business_id,
                                'reviewer_name' => $reviewData['reviewer']['displayName'] ?? 'Google User',
                                'star_rating' => $this->mapStarRating($reviewData['starRating'] ?? null),
                                'comment' => $reviewData['comment'] ?? null,
                                'google_created_at' => $this->parseTimestamp($reviewData['createTime'] ?? null),
                                'google_updated_at' => $this->parseTimestamp($reviewData['updateTime'] ?? null),
                                'review_reply_comment' => $reply['comment'] ?? null,
                                'review_reply_updated_at' => $this->parseTimestamp($reply['updateTime'] ?? null),
                                'synced_at' => now(),
                            ]
                        );

                        $syncedCount++;
                    }
                }

                $pageToken = $response->json('nextPageToken');
            } while (is_string($pageToken) && $pageToken !== '' && $pageGuard < 100);

            $now = now();
            $location->update([
                'sync_status' => GoogleBusinessLocation::SYNC_SYNCED,
                'last_sync_error' => null,
                'last_synced_at' => $now,
            ]);
            $connection->update([
                'last_synced_at' => $now,
                'last_error' => null,
            ]);

            return $syncedCount;
        } catch (\Throwable $e) {
            // Never delete previously synchronized reviews on temporary API/network failures.
            $location->update([
                'sync_status' => GoogleBusinessLocation::SYNC_FAILED,
                'last_sync_error' => Str::limit($e->getMessage(), 490),
            ]);

            throw $e;
        }
    }

    private function mapStarRating(mixed $rating): int
    {
        if (is_numeric($rating)) {
            return max(1, min(5, (int) $rating));
        }

        return match (strtoupper((string) $rating)) {
            'ONE' => 1,
            'TWO' => 2,
            'THREE' => 3,
            'FOUR' => 4,
            'FIVE' => 5,
            default => 5,
        };
    }

    private function parseTimestamp(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
