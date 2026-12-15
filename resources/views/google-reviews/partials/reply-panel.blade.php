@php
    $reply = $review->reply;
    $panelContext = $context ?? 'default';
    $editorId = "reply-editor-{$panelContext}-{$review->getKey()}";
    $status = $reply?->status ?? \App\Models\GoogleReviewReply::STATUS_NOT_STARTED;
    $canPublishScope = $connection && $connection->isConnected() && $connection->hasPublishingScope();
    $currentText = old('draft_text', old('approved_text', $reply?->approved_text ?? $reply?->draft_text ?? ''));

    $badgeClasses = match ($status) {
        'published' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'approved' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'publishing' => 'bg-purple-50 text-purple-700 border-purple-200',
        'failed' => 'bg-rose-50 text-rose-700 border-rose-200',
        'draft' => 'bg-amber-50 text-amber-800 border-amber-200',
        default => 'bg-slate-100 text-slate-600 border-slate-200',
    };

    $badgeLabel = match ($status) {
        'published' => 'Published',
        'approved' => 'Approved (Ready to Publish)',
        'publishing' => 'Publishing...',
        'failed' => 'Publish Failed',
        'draft' => 'Draft (Not Approved)',
        default => 'No Reply Draft',
    };
@endphp

<div class="mt-3 rounded-xl border border-slate-200/80 bg-white p-3 text-xs" data-reply-panel="{{ $review->getKey() }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClasses }}">
                {{ $badgeLabel }}
            </span>
            @if ($reply && $reply->source_type)
                <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600">
                    {{ $reply->source_type === 'ai' ? 'AI Generated (' . ucfirst((string) $reply->ai_provider) . ')' : 'Template Fallback' }}
                </span>
            @endif
        </div>
        @if ($reply?->approved_at && $status === 'approved')
            <span class="text-[11px] text-indigo-700">Approved {{ $reply->approved_at->format('M d, H:i') }}</span>
        @elseif ($reply?->published_at && $status === 'published')
            <span class="text-[11px] text-emerald-700">Published {{ $reply->published_at->format('M d, H:i') }}</span>
        @endif
    </div>

    @if ($reply?->last_error)
        <div role="alert" class="mt-2 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-2 text-[11px] text-rose-800">
            {{ $reply->last_error }}
        </div>
    @endif

    @if ($status === 'published')
        <div class="mt-2 rounded-lg border border-emerald-100 bg-emerald-50/50 p-2.5 text-xs text-slate-800">
            <p class="font-semibold text-emerald-900">Published Owner Reply</p>
            <p class="mt-1 whitespace-pre-line">{{ $reply->published_text }}</p>
        </div>
    @else
        {{-- Step 1: Generate AI Reply Suggestions --}}
        <form method="POST"
              action="{{ route('google-reviews.replies.generate', [$selectedBusiness, $review]) }}"
              class="mt-2.5 flex flex-wrap items-center gap-2">
            @csrf
            <select name="language"
                    aria-label="Reply Language"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                @foreach (\App\Models\GoogleReviewReply::LANGUAGES as $lang)
                    <option value="{{ $lang }}" @selected(($reply?->language ?? 'English') === $lang)>{{ $lang }}</option>
                @endforeach
            </select>

            <select name="reply_style"
                    aria-label="Reply Style"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                @foreach (\App\Models\GoogleReviewReply::STYLES as $style)
                    <option value="{{ $style }}" @selected(($reply?->reply_style ?? 'Professional') === $style)>{{ $style }}</option>
                @endforeach
            </select>

            <button type="submit"
                    class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                ✨ AI Reply
            </button>
        </form>

        {{-- Suggestion Chips --}}
        @if (! empty($reply?->suggestions))
            <div class="mt-2.5 space-y-1.5">
                <p class="text-[11px] font-semibold text-slate-600">Select a suggestion to load into editor:</p>
                <div class="grid gap-1.5">
                    @foreach ($reply->suggestions as $idx => $suggestion)
                        <button type="button"
                                data-suggestion-text="{{ $suggestion['text'] ?? '' }}"
                                data-target-review="{{ $review->getKey() }}"
                                class="js-use-suggestion rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-left text-[11px] leading-relaxed text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50/40">
                            <span class="font-semibold text-indigo-700">{{ $suggestion['style'] ?? ('Option ' . ($idx + 1)) }}:</span>
                            {{ $suggestion['text'] ?? '' }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Step 2 & 3: Edit Draft & Explicit Approval --}}
        <div class="mt-2.5 space-y-2">
            <label for="{{ $editorId }}" class="block text-[11px] font-medium text-slate-700">
                Owner Reply Draft (review and edit before approving)
            </label>
            <textarea id="{{ $editorId }}"
                      rows="3"
                      data-review-editor="{{ $review->getKey() }}"
                      placeholder="Write or generate a reply draft..."
                      class="js-reply-editor block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">{{ $currentText }}</textarea>

            <div class="flex flex-wrap items-center gap-2">
                <form method="POST"
                      action="{{ route('google-reviews.replies.draft', [$selectedBusiness, $review]) }}"
                      class="js-sync-textarea-form"
                      data-source-editor="{{ $editorId }}">
                    @csrf
                    <input type="hidden" name="draft_text" value="{{ $currentText }}">
                    <button type="submit"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Save Draft
                    </button>
                </form>

                <form method="POST"
                      action="{{ route('google-reviews.replies.approve', [$selectedBusiness, $review]) }}"
                      class="js-sync-textarea-form"
                      data-source-editor="{{ $editorId }}">
                    @csrf
                    <input type="hidden" name="approved_text" value="{{ $currentText }}">
                    <button type="submit"
                            class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                        Approve Reply
                    </button>
                </form>

                @if ($reply && $reply->isApprovedAndUnchanged())
                    <form method="POST"
                          action="{{ route('google-reviews.replies.publish', [$selectedBusiness, $review]) }}"
                          class="js-publish-reply-form"
                          data-approved-text="{{ $reply->approved_text }}">
                        @csrf
                        <button type="submit"
                                @disabled(! $canPublishScope)
                                class="rounded-lg px-3 py-1.5 text-xs font-semibold text-white {{ $canPublishScope ? 'bg-emerald-600 hover:bg-emerald-700' : 'cursor-not-allowed bg-slate-400' }}">
                            Publish to Google
                        </button>
                    </form>
                @endif
            </div>

            @if ($reply && $reply->isApprovedAndUnchanged() && ! $canPublishScope)
                <p class="text-[11px] text-amber-700">
                    Reconnect Google Business Profile with management permissions before publishing.
                </p>
            @endif
        </div>
    @endif
</div>
