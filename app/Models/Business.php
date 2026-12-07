<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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

