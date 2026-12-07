<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'business_id',
    'primary_color',
    'accent_color',
    'default_tone',
    'welcome_heading',
    'welcome_subheading',
    'is_public_page_enabled',
    'preferences',
])]
class BusinessSetting extends Model
{
    use BelongsToBusiness, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_public_page_enabled' => 'boolean',
            'preferences' => 'array',
        ];
    }
}

