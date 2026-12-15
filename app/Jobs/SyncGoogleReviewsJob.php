<?php

namespace App\Jobs;

use App\Models\GoogleBusinessLocation;
use App\Services\Google\GoogleReviewSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncGoogleReviewsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 60;

    public function __construct(
        public readonly int $locationId,
    ) {}

    public function handle(GoogleReviewSyncService $syncService): void
    {
        $location = GoogleBusinessLocation::find($this->locationId);
        if (! $location) {
            return;
        }

        $syncService->syncLocation($location);
    }
}
