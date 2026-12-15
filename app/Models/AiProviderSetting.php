<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiProviderSetting extends Model
{
    public const PROVIDER_GEMINI = 'gemini';
    public const PROVIDER_OPENAI = 'openai';
    public const PROVIDER_FALLBACK = 'fallback';

    public const PROVIDERS = [
        self::PROVIDER_GEMINI,
        self::PROVIDER_OPENAI,
        self::PROVIDER_FALLBACK,
    ];

    protected $fillable = [
        'primary_provider',
        'secondary_provider',
        'fallback_enabled',
        'gemini_enabled',
        'openai_enabled',
        'gemini_api_key',
        'openai_api_key',
        'openai_base_url',
        'request_timeout',
        'updated_by',
    ];

    protected $hidden = [
        'gemini_api_key',
        'openai_api_key',
    ];

    protected function casts(): array
    {
        return [
            'fallback_enabled' => 'boolean',
            'gemini_enabled' => 'boolean',
            'openai_enabled' => 'boolean',
            'gemini_api_key' => 'encrypted',
            'openai_api_key' => 'encrypted',
            'request_timeout' => 'integer',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
