<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiProviderLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'provider',
        'model_id',
        'operation_type',
        'success',
        'failure_category',
        'duration_ms',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'success' => 'boolean',
            'duration_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public static function pruneOlderThanDays(int $days = 30): int
    {
        return static::query()
            ->where('created_at', '<', now()->subDays(max(1, $days)))
            ->delete();
    }
}
