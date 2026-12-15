<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'owner_id',
    'name',
    'slug',
    'category',
    'description',
    'logo_path',
    'website',
    'google_review_url',
    'status',
])]
class Business extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_SUSPENDED = 'suspended';

    /** @var list<string> */
    public const CATEGORIES = [
        'Restaurant / Cafe',
        'Retail / Shop',
        'Hotel / Hospitality',
        'Automobile / Service Center',
        'Healthcare / Clinic',
        'Professional Services',
        'Manufacturing',
        'Education',
        'Beauty / Salon',
        'Other',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'business_user')
            ->using(BusinessUser::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function setting(): HasOne
    {
        return $this->hasOne(BusinessSetting::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(BusinessSubscription::class)->latest('id');
    }

    public function latestSubscription(): HasOne
    {
        return $this->hasOne(BusinessSubscription::class)->latestOfMany('id');
    }

    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class)->latest('id');
    }

    public function subscriptionLogs(): HasMany
    {
        return $this->hasMany(SubscriptionLog::class)->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('id');
    }

    public function googleConnection(): HasOne
    {
        return $this->hasOne(GoogleBusinessConnection::class);
    }

    public function googleLocations(): HasMany
    {
        return $this->hasMany(GoogleBusinessLocation::class)->orderBy('location_title');
    }

    public function googleReviews(): HasMany
    {
        return $this->hasMany(GoogleReview::class)->latest('google_created_at')->latest('id');
    }

    public function activeSubscription(?CarbonInterface $asOf = null): ?BusinessSubscription
    {
        $today = ($asOf ?? now())->startOfDay()->toDateString();

        return $this->subscriptions()
            ->where('subscription_status', BusinessSubscription::STATUS_ACTIVE)
            ->where('payment_status', BusinessSubscription::PAYMENT_PAID)
            ->whereDate('starts_at', '<=', $today)
            ->whereDate('expires_at', '>=', $today)
            ->first();
    }

    public function hasActiveSubscription(?CarbonInterface $asOf = null): bool
    {
        return $this->activeSubscription($asOf) !== null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->owner_id === (int) $user->getKey();
    }

    public function hasMember(User $user): bool
    {
        if ($this->isOwnedBy($user)) {
            return true;
        }

        return $this->users()->whereKey($user->getKey())->exists();
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->logo_path, '/'));
    }
}

