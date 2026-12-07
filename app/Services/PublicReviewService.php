<?php

namespace App\Services;

use App\Models\Business;

class PublicReviewService
{
    public const DEFAULT_PRIMARY_COLOR = '#4F46E5';
    public const DEFAULT_ACCENT_COLOR = '#7C3AED';

    /**
     * Resolve an active business whose public review page is enabled, or abort 404.
     */
    public function resolveActivePublicBusiness(string $slug): Business
    {
        $business = Business::query()
            ->active()
            ->where('slug', $slug)
            ->with('setting')
            ->first();

        if (! $business) {
            abort(404);
        }

        if ($business->setting !== null && ! $business->setting->is_public_page_enabled) {
            abort(404);
        }

        return $business;
    }

    /**
     * Build safe, public-only branding and copy data for the customer page.
     *
     * @return array<string, mixed>
     */
    public function buildBranding(Business $business): array
    {
        $setting = $business->setting;

        return [
            'name' => $business->name,
            'slug' => $business->slug,
            'category' => $business->category,
            'description' => $business->description,
            'logo_url' => $business->logoUrl(),
            'initials' => strtoupper(substr($business->name, 0, 2)),
            'primary_color' => $this->sanitizeHexColor($setting?->primary_color, self::DEFAULT_PRIMARY_COLOR),
            'accent_color' => $this->sanitizeHexColor($setting?->accent_color, self::DEFAULT_ACCENT_COLOR),
            'welcome_heading' => $setting?->welcome_heading ?: 'How was your experience?',
            'welcome_subheading' => $setting?->welcome_subheading ?: 'Select the topics that reflect your genuine visit. Your honest feedback helps others and helps us improve.',
            'google_review_url' => $business->google_review_url,
        ];
    }

    /**
     * Return configured experience topics for the business, or category defaults.
     *
     * @return list<string>
     */
    public function getExperienceTopics(Business $business): array
    {
        $customTopics = $business->setting?->preferences['experience_topics'] ?? null;

        if (is_array($customTopics)) {
            $sanitized = array_values(array_unique(array_filter(
                array_map(fn ($topic) => is_string($topic) ? trim($topic) : '', $customTopics),
                fn (string $topic) => $topic !== ''
            )));

            if ($sanitized !== []) {
                return $sanitized;
            }
        }

        $categoryMap = config('reviewflow.default_topics', []);
        $category = $business->category;

        if (is_string($category) && isset($categoryMap[$category]) && is_array($categoryMap[$category])) {
            return $this->prioritizeOverallFirst(array_values($categoryMap[$category]));
        }

        return $this->prioritizeOverallFirst(array_values(config('reviewflow.fallback_topics', [
            'Overall experience',
            'Quality of service',
            'Staff friendliness',
            'Communication',
        ])));
    }

    /**
     * Ensure "Overall experience" (or "Overall business experience") appears first.
     *
     * @param  list<string>  $topics
     * @return list<string>
     */
    private function prioritizeOverallFirst(array $topics): array
    {
        $overallIndex = null;
        foreach ($topics as $index => $topic) {
            if (str_starts_with(mb_strtolower($topic), 'overall')) {
                $overallIndex = $index;
                break;
            }
        }

        if ($overallIndex === null) {
            return ['Overall experience', ...$topics];
        }

        if ($overallIndex === 0) {
            return $topics;
        }

        $overall = $topics[$overallIndex];
        unset($topics[$overallIndex]);

        return array_values([$overall, ...$topics]);
    }

    public function sanitizeHexColor(?string $color, string $fallback): string
    {
        if (is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1) {
            return strtoupper($color);
        }

        return $fallback;
    }
}

