<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiModel extends Model
{
    public const VERIFICATION_UNTESTED = 'untested';
    public const VERIFICATION_VERIFIED = 'verified';
    public const VERIFICATION_FAILED = 'failed';
    public const VERIFICATION_DEPRECATED = 'deprecated';

    public const HEALTH_UNKNOWN = 'unknown';
    public const HEALTH_HEALTHY = 'healthy';
    public const HEALTH_DEGRADED = 'degraded';
    public const HEALTH_UNAVAILABLE = 'unavailable';

    protected $fillable = [
        'provider',
        'model_id',
        'display_name',
        'is_active',
        'is_enabled',
        'verification_status',
        'health_status',
        'last_tested_at',
        'last_success_at',
        'last_error_category',
        'last_error_message',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_enabled' => 'boolean',
            'last_tested_at' => 'datetime',
            'last_success_at' => 'datetime',
        ];
    }

    public function isVerified(): bool
    {
        return $this->verification_status === self::VERIFICATION_VERIFIED;
    }

    public function canBeActivated(): bool
    {
        return $this->is_enabled && $this->isVerified();
    }
}
