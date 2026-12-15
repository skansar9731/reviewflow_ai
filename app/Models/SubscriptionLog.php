<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    public const ACTION_ASSIGNED = 'assigned';
    public const ACTION_PLAN_CHANGED = 'plan_changed';
    public const ACTION_RENEWED = 'renewed';
    public const ACTION_EXTENDED = 'extended';
    public const ACTION_PAYMENT_RECEIVED = 'payment_received';
    public const ACTION_CANCELLED = 'cancelled';
    public const ACTION_REMINDER_SENT = 'reminder_sent';

    public const MILESTONE_7_DAYS = '7_days_before';
    public const MILESTONE_3_DAYS = '3_days_before';
    public const MILESTONE_EXPIRY_DAY = 'expiry_day';
    public const MILESTONE_EXPIRED = 'expired';

    protected $fillable = [
        'business_id',
        'business_subscription_id',
        'actor_id',
        'action',
        'milestone',
        'description',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(BusinessSubscription::class, 'business_subscription_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
