<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\GoogleReview;
use App\Models\GoogleReviewReply;
use App\Models\User;
use App\Services\Google\GoogleReviewReplyAiService;
use App\Services\Google\GoogleReviewReplyPublishService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class GoogleReviewReplyController extends Controller
{
    public function generate(
        Request $request,
        Business $business,
        GoogleReview $review,
        GoogleReviewReplyAiService $aiService,
    ): RedirectResponse|JsonResponse {
        $this->authorizeReview($request->user(), $business, $review);

        $validated = $request->validate([
            'language' => ['required', 'string', 'in:' . implode(',', GoogleReviewReply::LANGUAGES)],
            'reply_style' => ['required', 'string', 'in:' . implode(',', GoogleReviewReply::STYLES)],
        ]);

        $existing = $review->reply;
        if ($existing && in_array($existing->status, [GoogleReviewReply::STATUS_PUBLISHED, GoogleReviewReply::STATUS_PUBLISHING], true)) {
            $message = 'This review already has a published or in-flight reply and cannot be regenerated.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        $result = $aiService->generateSuggestions(
            $business,
            $review,
            $validated['language'],
            $validated['reply_style'],
        );

        $firstDraft = $result['suggestions'][0]['text'] ?? '';

        $reply = GoogleReviewReply::updateOrCreate(
            ['google_review_id' => $review->getKey()],
            [
                'business_id' => $business->getKey(),
                'user_id' => $request->user()->getKey(),
                'language' => $validated['language'],
                'reply_style' => $validated['reply_style'],
                'suggestions' => $result['suggestions'],
                'draft_text' => $firstDraft,
                'approved_text' => null,
                'approved_text_hash' => null,
                'approved_by' => null,
                'approved_at' => null,
                'status' => GoogleReviewReply::STATUS_DRAFT,
                'source_type' => $result['source_type'],
                'ai_provider' => $result['provider'],
                'last_error' => null,
                'reconciliation_required' => false,
            ]
        );

        $notice = $result['used_fallback']
            ? 'Template reply suggestions drafted (AI provider unavailable or in fallback mode). Review and approve before publishing.'
            : 'AI reply suggestions drafted. Review, edit if needed, and explicitly approve before publishing.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $notice,
                'reply' => $reply,
            ]);
        }

        return redirect()
            ->route('google-reviews.index', ['business' => $business->getKey()])
            ->with('status', $notice);
    }

    public function saveDraft(
        Request $request,
        Business $business,
        GoogleReview $review,
    ): RedirectResponse|JsonResponse {
        $this->authorizeReview($request->user(), $business, $review);

        $validated = $request->validate([
            'draft_text' => ['required', 'string', 'min:2', 'max:4096'],
        ]);

        $existing = $review->reply;
        if ($existing && in_array($existing->status, [GoogleReviewReply::STATUS_PUBLISHED, GoogleReviewReply::STATUS_PUBLISHING], true)) {
            $message = 'Published replies cannot be edited.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        $draftText = trim($validated['draft_text']);

        $reply = GoogleReviewReply::updateOrCreate(
            ['google_review_id' => $review->getKey()],
            [
                'business_id' => $business->getKey(),
                'user_id' => $request->user()->getKey(),
                'draft_text' => $draftText,
                'approved_text' => null,
                'approved_text_hash' => null,
                'approved_by' => null,
                'approved_at' => null,
                'status' => GoogleReviewReply::STATUS_DRAFT,
                'last_error' => null,
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Draft saved. Explicit approval is required before publishing.',
                'reply' => $reply,
            ]);
        }

        return redirect()
            ->route('google-reviews.index', ['business' => $business->getKey()])
            ->with('status', 'Draft saved. Explicit approval is required before publishing.');
    }

    public function approve(
        Request $request,
        Business $business,
        GoogleReview $review,
    ): RedirectResponse|JsonResponse {
        $this->authorizeReview($request->user(), $business, $review);

        $validated = $request->validate([
            'approved_text' => ['required', 'string', 'min:2', 'max:4096'],
        ]);

        $existing = $review->reply;
        if ($existing && in_array($existing->status, [GoogleReviewReply::STATUS_PUBLISHED, GoogleReviewReply::STATUS_PUBLISHING], true)) {
            $message = 'This reply is already published or currently publishing.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        $approvedText = trim($validated['approved_text']);

        $reply = GoogleReviewReply::updateOrCreate(
            ['google_review_id' => $review->getKey()],
            [
                'business_id' => $business->getKey(),
                'user_id' => $existing?->user_id ?? $request->user()->getKey(),
                'draft_text' => $approvedText,
                'approved_text' => $approvedText,
                'approved_text_hash' => GoogleReviewReply::hashText($approvedText),
                'approved_by' => $request->user()->getKey(),
                'approved_at' => now(),
                'status' => GoogleReviewReply::STATUS_APPROVED,
                'last_error' => null,
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Reply approved. You may now publish it to Google.',
                'reply' => $reply,
            ]);
        }

        return redirect()
            ->route('google-reviews.index', ['business' => $business->getKey()])
            ->with('status', 'Reply approved. Click "Publish to Google" when ready.');
    }

    public function publish(
        Request $request,
        Business $business,
        GoogleReview $review,
        GoogleReviewReplyPublishService $publishService,
    ): RedirectResponse|JsonResponse {
        $this->authorizeReview($request->user(), $business, $review);

        try {
            $reply = $publishService->publish($business, $review, $request->user());
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()
                ->route('google-reviews.index', ['business' => $business->getKey()])
                ->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Reply published to Google Business Profile.',
                'reply' => $reply,
            ]);
        }

        return redirect()
            ->route('google-reviews.index', ['business' => $business->getKey()])
            ->with('status', 'Reply published to Google Business Profile.');
    }

    private function authorizeReview(User $user, Business $business, GoogleReview $review): void
    {
        if (! $business->hasMember($user)) {
            abort(403, 'Unauthorized.');
        }

        if ($review->business_id !== $business->getKey()) {
            abort(404, 'Review not found for this business.');
        }
    }
}
