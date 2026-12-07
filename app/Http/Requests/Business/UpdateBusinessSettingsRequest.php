<?php

namespace App\Http\Requests\Business;

use App\Models\Business;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBusinessSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Business|null $business */
        $business = $this->route('business');

        return $this->user() !== null
            && $business !== null
            && $this->user()->can('update', $business);
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'default_tone' => ['required', 'string', Rule::in(['friendly', 'professional', 'warm', 'concise'])],
            'welcome_heading' => ['nullable', 'string', 'max:255'],
            'welcome_subheading' => ['nullable', 'string', 'max:255'],
            'is_public_page_enabled' => ['nullable', 'boolean'],
            'experience_topics_text' => ['nullable', 'string', 'max:1500'],
        ];
    }
}

