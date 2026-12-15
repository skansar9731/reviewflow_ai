<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessSubscription extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRING_SOON = 'expiring_soon';

    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_FAILED = 'failed';
    public const PAYMENT_REFUNDED = 'refunded';

    protected $fillable = [
        'business_id',
        'plan_id',
        'previous_subscription_id',
        'assigned_by',
        'starts_at',
        'expires_at',
        'subscription_status',
        'payment_status',
        'payment_method',
        'amount',
        'currency',
        'notes',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'expires_at' => 'date',
            'amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function previousSubscription(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_subscription_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class, 'business_subscription_id')->latest('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SubscriptionLog::class, 'business_subscription_id')->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'business_subscription_id')->latest('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('subscription_status', self::STATUS_ACTIVE);
    }

    public function isCurrentlyValid(?CarbonInterface $asOf = null): bool
    {
        $today = ($asOf ?? now())->startOfDay();

        return $this->subscription_status === self::STATUS_ACTIVE
            && $this->expires_at !== null
            && $this->expires_at->startOfDay()->greaterThanOrEqualTo($today);
    }

    public function daysRemaining(?CarbonInterface $asOf = null): int
    {
        if (! $this->expires_at) {
            return 0;
        }

        $today = ($asOf ?? now())->startOfDay();
        $diff = (int) $today->diffInDays($this->expires_at->startOfDay(), false);

        return max(0, $diff);
    }

    public function effectiveStatus(?CarbonInterface $asOf = null): string
    {
        if ($this->subscription_status === self::STATUS_CANCELLED) {
            return self::STATUS_CANCELLED;
        }

        if ($this->subscription_status === self::STATUS_PENDING) {
            return self::STATUS_PENDING;
        }

        $today = ($asOf ?? now())->startOfDay();
        if (! $this->expires_at || $this->expires_at->startOfDay()->lessThan($today)) {
            return self::STATUS_EXPIRED;
        }

        if ($this->daysRemaining($today) <= 7) {
            return self::STATUS_EXPIRING_SOON;
        }

        return self::STATUS_ACTIVE;
    }

    public function statusLabel(?CarbonInterface $asOf = null): string
    {
        return match ($this->effectiveStatus($asOf)) {
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_EXPIRING_SOON => 'Expiring Soon',
            self::STATUS_EXPIRED => 'Expired',
            self::STATUS_PENDING => 'Pending Payment',
            self::STATUS_CANCELLED => 'Cancelled',
            default => ucfirst($this->subscription_status),
        };
    }

    public function formattedAmount(): string
    {
        $symbol = strtoupper($this->currency) === 'INR' ? '₹' : strtoupper($this->currency) . ' ';

        return $symbol . number_format((float) $this->amount, 2);
    }
}
