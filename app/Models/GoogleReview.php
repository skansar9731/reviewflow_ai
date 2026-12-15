<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GoogleReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'google_business_location_id',
        'google_review_id',
        'reviewer_name',
        'star_rating',
        'comment',
        'google_created_at',
        'google_updated_at',
        'review_reply_comment',
        'review_reply_updated_at',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'star_rating' => 'integer',
            'google_created_at' => 'datetime',
            'google_updated_at' => 'datetime',
            'review_reply_updated_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(GoogleBusinessLocation::class, 'google_business_location_id');
    }

    public function reply(): HasOne
    {
        return $this->hasOne(GoogleReviewReply::class);
    }
}
