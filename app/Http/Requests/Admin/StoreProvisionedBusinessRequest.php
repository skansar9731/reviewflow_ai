<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Business\Concerns\ValidatesLogoUpload;
use App\Models\Business;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreProvisionedBusinessRequest extends FormRequest
{
    use ValidatesLogoUpload;

    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->filled('slug')) {
            $merged['slug'] = Str::slug($this->string('slug')->toString());
        }

        if ($this->input('category') === 'Other' && $this->filled('custom_category')) {
            $merged['category'] = trim($this->string('custom_category')->toString());
        }

        if ($this->filled('customer_email')) {
            $merged['customer_email'] = mb_strtolower(trim($this->string('customer_email')->toString()));
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'business_name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:businesses,slug'],
            'category' => ['required', 'string', 'max:100'],
            'custom_category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'google_review_url' => ['nullable', 'url:https', 'max:500'],
            'status' => ['required', 'string', Rule::in([Business::STATUS_ACTIVE, Business::STATUS_INACTIVE])],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'welcome_heading' => ['nullable', 'string', 'max:255'],
            'welcome_subheading' => ['nullable', 'string', 'max:255'],
            'default_tone' => ['nullable', 'string', Rule::in(['natural', 'friendly', 'professional', 'simple'])],
            'is_public_page_enabled' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->logoMessages(), [
            'google_review_url.url' => 'The Google Review URL must be a valid HTTPS link (starting with https://).',
        ]);
    }
}

