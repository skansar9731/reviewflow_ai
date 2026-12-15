<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'google_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function ownedBusinesses(): HasMany
    {
        return $this->hasMany(Business::class, 'owner_id');
    }

    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(Business::class, 'business_user')
            ->using(BusinessUser::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function belongsToBusiness(Business $business): bool
    {
        return $business->hasMember($this);
    }

    public function isSuperAdmin(): bool
    {
        $emails = array_map('strtolower', config('reviewflow.super_admin_emails', []));

        return in_array(strtolower($this->email), $emails, true);
    }

    public function hasActiveSubscription(?CarbonInterface $asOf = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $today = ($asOf ?? now())->startOfDay()->toDateString();

        return BusinessSubscription::query()
            ->where('subscription_status', BusinessSubscription::STATUS_ACTIVE)
            ->where('payment_status', BusinessSubscription::PAYMENT_PAID)
            ->whereDate('starts_at', '<=', $today)
            ->whereDate('expires_at', '>=', $today)
            ->whereHas('business', function ($query): void {
                $query->where('owner_id', $this->getKey())
                    ->orWhereHas('users', fn ($q) => $q->where('users.id', $this->getKey()));
            })
            ->exists();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
