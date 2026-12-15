<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoogleReviewReply extends Model
{
    use HasFactory;

    public const STATUS_NOT_STARTED = 'not_started';
    public const STATUS_DRAFT = 'draft';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PUBLISHING = 'publishing';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_FAILED = 'failed';

    public const SOURCE_AI = 'ai';
    public const SOURCE_TEMPLATE = 'template';

    public const LANGUAGES = ['English', 'Hindi', 'Marathi'];
    public const STYLES = ['Natural', 'Professional', 'Friendly'];

    protected $fillable = [
        'business_id',
        'google_review_id',
        'user_id',
        'language',
        'reply_style',
        'suggestions',
        'draft_text',
        'approved_text',
        'approved_text_hash',
        'approved_by',
        'approved_at',
        'published_text',
        'published_at',
        'status',
        'source_type',
        'ai_provider',
        'last_error',
        'reconciliation_required',
    ];

    protected function casts(): array
    {
        return [
            'suggestions' => 'array',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
            'reconciliation_required' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function googleReview(): BelongsTo
    {
        return $this->belongsTo(GoogleReview::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public static function hashText(string $text): string
    {
        return hash('sha256', trim($text));
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isApprovedAndUnchanged(): bool
    {
        if ($this->status !== self::STATUS_APPROVED) {
            return false;
        }

        if (! is_string($this->approved_text) || trim($this->approved_text) === '') {
            return false;
        }

        return hash_equals((string) $this->approved_text_hash, self::hashText($this->approved_text));
    }
}
