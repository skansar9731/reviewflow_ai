<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoogleBusinessConnection extends Model
{
    use HasFactory;

    public const STATUS_CONNECTED = 'connected';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';
    public const STATUS_DISCONNECTED = 'disconnected';
    public const STATUS_ERROR = 'error';

    protected $fillable = [
        'business_id',
        'user_id',
        'google_account_id',
        'google_account_name',
        'google_email',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'connection_status',
        'granted_scopes',
        'last_error',
        'last_synced_at',
    ];

    protected $hidden = [
        'access_token',
        'refresh_token',
    ];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(GoogleBusinessLocation::class)->orderBy('location_title');
    }

    public function isConnected(): bool
    {
        return $this->connection_status === self::STATUS_CONNECTED
            && ! empty($this->access_token);
    }

    public function isTokenExpired(): bool
    {
        if (! $this->token_expires_at) {
            return false;
        }

        return $this->token_expires_at->subSeconds(60)->isPast();
    }

    public function hasPublishingScope(): bool
    {
        if (! is_string($this->granted_scopes) || trim($this->granted_scopes) === '') {
            return false;
        }

        $scopes = preg_split('/\s+/', trim($this->granted_scopes)) ?: [];

        return in_array('https://www.googleapis.com/auth/business.manage', $scopes, true);
    }
}
