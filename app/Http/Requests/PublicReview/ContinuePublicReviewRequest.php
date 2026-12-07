<?php

namespace App\Http\Requests\PublicReview;

use App\Services\PublicReviewService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContinuePublicReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(PublicReviewService $service): array
    {
        $business = $service->resolveActivePublicBusiness((string) $this->route('businessSlug'));
        $allowedTopics = $service->getExperienceTopics($business);

        return [
            'topics' => ['required', 'array', 'min:1', 'max:10'],
            'topics.*' => ['required', 'string', Rule::in($allowedTopics)],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'topics.required' => 'Please select at least one experience topic to continue.',
            'topics.min' => 'Please select at least one experience topic to continue.',
            'topics.*.in' => 'One or more selected experience topics are invalid for this business.',
        ];
    }
}

