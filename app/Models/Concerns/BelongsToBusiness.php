<?php

namespace App\Models\Concerns;

use App\Models\Business;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Shared tenant-scoping contract for models owned by a Business.
 *
 * Every tenant-scoped model in ReviewFlow AI must define a `business_id`
 * foreign key and use this trait so queries can be isolated per business.
 */
trait BelongsToBusiness
{
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function scopeForBusiness(Builder $query, Business|int $business): Builder
    {
        $businessId = $business instanceof Business ? $business->getKey() : $business;

        return $query->where($this->qualifyColumn('business_id'), $businessId);
    }
}

