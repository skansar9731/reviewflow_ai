<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicReview\ContinuePublicReviewRequest;
use App\Http\Requests\PublicReview\RegeneratePublicReviewRequest;
use App\Models\Business;
use App\Services\AI\ReviewDraftContext;
use App\Services\AI\ReviewDraftService;
use App\Services\Analytics\FunnelAnalyticsService;
use App\Services\Analytics\FunnelEvent;
use App\Services\PublicReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicReviewController extends Controller
{
    public function show(
        Request $request,
        string $businessSlug,
        PublicReviewService $service,
        FunnelAnalyticsService $analytics,
    ): View|\Illuminate\Http\Response {
        $existing = Business::where('slug', $businessSlug)->with('setting')->first();

        if ($existing !== null && ($existing->status !== Business::STATUS_ACTIVE || ($existing->setting !== null && ! $existing->setting->is_public_page_enabled))) {
            return response()->view('public.review.unavailable', [
                'businessName' => $existing->name,
            ], 404);
        }

        $business = $service->resolveActivePublicBusiness($businessSlug);
        $analytics->recordOnceInSession($request, $business, FunnelEvent::PUBLIC_PAGE_VIEW);

        return view('public.review.show', [
            'branding' => $service->buildBranding($business),
            'topics' => $service->getExperienceTopics($business),
        ]);
    }

    public function continue(
        ContinuePublicReviewRequest $request,
        string $businessSlug,
        PublicReviewService $service,
        ReviewDraftService $draftService,
        FunnelAnalyticsService $analytics,
    ): RedirectResponse {
        $business = $service->resolveActivePublicBusiness($businessSlug);
        $validated = $request->validated();

        $analytics->record($business, FunnelEvent::EXPERIENCE_SELECTED);

        $languageCode = 'en';
        $languages = config('reviewflow.languages', ['en' => 'English']);
        $tone = $this->normalizeTone($business->setting?->default_tone);

        $context = new ReviewDraftContext(
            businessName: $business->name,
            businessCategory: $business->category,
            businessDescription: $business->description,
            selectedTopics: array_values($validated['topics']),
            customerNote: $validated['note'] ?? null,
            languageCode: $languageCode,
            languageLabel: $languages[$languageCode] ?? 'English',
            tone: $tone,
        );

        $result = $draftService->generate($context);

        if (! $result->usedFallback) {
            $analytics->record($business, FunnelEvent::DRAFT_GENERATED);
        }

        $request->session()->put($this->sessionKey($business->slug), [
            'topics' => array_values($validated['topics']),
            'note' => $validated['note'] ?? null,
            'language' => $languageCode,
            'tone' => $tone,
            'suggestions' => $result->suggestions,
            'draft' => $result->draft,
            'used_fallback' => $result->usedFallback,
            'notice' => $result->notice,
        ]);

        return redirect()->route('public.review.draft', $business->slug);
    }

    public function draft(Request $request, string $businessSlug, PublicReviewService $service): View|RedirectResponse
    {
        $business = $service->resolveActivePublicBusiness($businessSlug);
        $state = $request->session()->get($this->sessionKey($business->slug));

        if (! is_array($state) || empty($state['topics'])) {
            return redirect()->route('public.review.show', $business->slug);
        }

        return view('public.review.draft', [
            'branding' => $service->buildBranding($business),
            'selectedTopics' => $state['topics'],
            'note' => $state['note'] ?? null,
            'language' => $state['language'] ?? 'en',
            'tone' => $state['tone'] ?? 'natural',
            'suggestions' => $state['suggestions'] ?? [['style' => 'Natural', 'text' => $state['draft'] ?? '']],
            'draft' => $state['draft'] ?? '',
            'usedFallback' => (bool) ($state['used_fallback'] ?? false),
            'notice' => $state['notice'] ?? null,
            'languages' => config('reviewflow.languages', ['en' => 'English']),
            'tones' => config('reviewflow.tones', ['natural' => 'Natural']),
        ]);
    }

    public function regenerate(
        RegeneratePublicReviewRequest $request,
        string $businessSlug,
        PublicReviewService $service,
        ReviewDraftService $draftService,
        FunnelAnalyticsService $analytics,
    ): RedirectResponse {
        $business = $service->resolveActivePublicBusiness($businessSlug);
        $sessionKey = $this->sessionKey($business->slug);
        $state = $request->session()->get($sessionKey);

        if (! is_array($state) || empty($state['topics'])) {
            return redirect()->route('public.review.show', $business->slug);
        }

        $validated = $request->validated();
        $languages = config('reviewflow.languages', ['en' => 'English']);
        $languageCode = $validated['language'];
        $tone = $validated['tone'];

        $context = new ReviewDraftContext(
            businessName: $business->name,
            businessCategory: $business->category,
            businessDescription: $business->description,
            selectedTopics: array_values($state['topics']),
            customerNote: $state['note'] ?? null,
            languageCode: $languageCode,
            languageLabel: $languages[$languageCode] ?? 'English',
            tone: $tone,
            isRegeneration: true,
            previousDraft: $state['draft'] ?? null,
        );

        $result = $draftService->generate($context);

        if (! $result->usedFallback) {
            $analytics->record($business, FunnelEvent::DRAFT_GENERATED);
        }

        $mode = $request->input('mode', 'replace');
        $suggestions = $result->suggestions;

        if ($mode === 'more' && is_array($state['suggestions'] ?? null)) {
            $existingTexts = array_map(fn ($item) => $item['text'], $state['suggestions']);
            $newUnique = array_values(array_filter(
                $suggestions,
                fn ($item) => ! in_array($item['text'], $existingTexts, true)
            ));
            $suggestions = array_slice([...$state['suggestions'], ...$newUnique], 0, 9);
            $activeDraft = $request->input('current_draft') ?: ($state['draft'] ?? $result->draft);
        } else {
            $activeDraft = $result->draft;
        }

        $request->session()->put($sessionKey, [
            'topics' => $state['topics'],
            'note' => $state['note'] ?? null,
            'language' => $languageCode,
            'tone' => $tone,
            'suggestions' => $suggestions,
            'draft' => $activeDraft,
            'used_fallback' => $result->usedFallback,
            'notice' => $result->notice,
        ]);

        return redirect()->route('public.review.draft', $business->slug);
    }

    public function handoff(
        Request $request,
        string $businessSlug,
        PublicReviewService $service,
        FunnelAnalyticsService $analytics,
    ): \Illuminate\Http\Response {
        $business = $service->resolveActivePublicBusiness($businessSlug);
        $analytics->recordOnceInSession($request, $business, FunnelEvent::COPY_AND_OPEN_GOOGLE);

        return response()->noContent();
    }

    private function sessionKey(string $slug): string
    {
        return "public_review.{$slug}";
    }

    private function normalizeTone(?string $tone): string
    {
        $supported = array_keys(config('reviewflow.tones', ['natural' => 'Natural']));

        if (is_string($tone) && in_array($tone, $supported, true)) {
            return $tone;
        }

        return match ($tone) {
            'warm' => 'friendly',
            'concise' => 'simple',
            default => 'natural',
        };
    }
}
