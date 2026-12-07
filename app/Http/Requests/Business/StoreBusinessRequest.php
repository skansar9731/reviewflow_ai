<?php

namespace App\Http\Requests\Business;

use App\Http\Requests\Business\Concerns\ValidatesLogoUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreBusinessRequest extends FormRequest
{
    use ValidatesLogoUpload;
    public function authorize(): bool
    {
        return $this->user() !== null;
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:businesses,slug'],
            'category' => ['required', 'string', 'max:100'],
            'custom_category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'google_review_url' => ['nullable', 'url:https', 'max:500'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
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
