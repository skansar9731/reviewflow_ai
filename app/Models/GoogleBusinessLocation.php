<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoogleBusinessLocation extends Model
{
    use HasFactory;

    public const SYNC_IDLE = 'idle';
    public const SYNC_SYNCING = 'syncing';
    public const SYNC_SYNCED = 'synced';
    public const SYNC_FAILED = 'failed';

    protected $fillable = [
        'business_id',
        'google_business_connection_id',
        'google_account_name',
        'google_location_name',
        'location_title',
        'store_code',
        'is_selected',
        'sync_status',
        'last_sync_error',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'is_selected' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(GoogleBusinessConnection::class, 'google_business_connection_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(GoogleReview::class)->latest('google_created_at')->latest('id');
    }

    /**
     * Build the v4 parent resource name: accounts/{accountId}/locations/{locationId}.
     */
    public function v4ParentResourceName(): string
    {
        $loc = ltrim($this->google_location_name, '/');
        if (str_starts_with($loc, 'accounts/')) {
            return $loc;
        }

        $acct = rtrim($this->google_account_name, '/');

        return "{$acct}/{$loc}";
    }
}
