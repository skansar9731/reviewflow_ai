<?php

namespace App\Http\Requests\Business;

use App\Http\Requests\Business\Concerns\ValidatesLogoUpload;
use App\Models\Business;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateBusinessRequest extends FormRequest
{
    use ValidatesLogoUpload;
    public function authorize(): bool
    {
        /** @var Business|null $business */
        $business = $this->route('business');

        return $this->user() !== null
            && $business !== null
            && $this->user()->can('update', $business);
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

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Business $business */
        $business = $this->route('business');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('businesses', 'slug')->ignore($business->id),
            ],
            'category' => ['required', 'string', 'max:100'],
            'custom_category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'google_review_url' => ['nullable', 'url:https', 'max:500'],
            'status' => ['required', 'string', Rule::in([Business::STATUS_ACTIVE, Business::STATUS_INACTIVE])],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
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
