<?php

namespace App\Http\Requests\PublicReview;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegeneratePublicReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'language' => ['required', 'string', Rule::in(array_keys(config('reviewflow.languages', ['en' => 'English'])))],
            'tone' => ['required', 'string', Rule::in(array_keys(config('reviewflow.tones', ['natural' => 'Natural'])))],
        ];
    }
}

