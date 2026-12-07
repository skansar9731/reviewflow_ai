<x-public-layout
    :title="$branding['name'] . ' — AI Review Suggestions'"
    :primary-color="$branding['primary_color']"
    :accent-color="$branding['accent_color']"
>
    {{-- Top Header Controls: Back + Side-by-Side Language & Tone --}}
    <form method="POST" action="{{ route('public.review.regenerate', $branding['slug']) }}" id="regenerate-form" class="space-y-4">
        @csrf
        <input type="hidden" name="mode" id="regenerate-mode" value="replace">
        <input type="hidden" name="current_draft" id="regenerate-current-draft" value="">

        <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-4">
            <a href="{{ route('public.review.show', $branding['slug']) }}"
               aria-label="Change Experience"
               title="Change Experience"
               class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-xs transition hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
            </a>

            <div class="flex min-w-0 flex-1 items-center justify-end gap-2">
                <div class="relative min-w-0 flex-1 sm:max-w-[150px]">
                    <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-sm" aria-hidden="true">🌐</span>
                    <select id="language" name="language" aria-label="Language"
                            class="block h-10 w-full rounded-full border border-violet-200 bg-violet-50/70 pr-3 pl-8 text-xs font-semibold text-slate-800 transition focus:border-violet-500 focus:outline-none">
                        @foreach ($languages as $code => $label)
                            <option value="{{ $code }}" @selected($language === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="relative min-w-0 flex-1 sm:max-w-[150px]">
                    <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-sm" aria-hidden="true">😊</span>
                    <select id="tone" name="tone" aria-label="Tone"
                            class="block h-10 w-full rounded-full border border-violet-200 bg-violet-50/70 pr-3 pl-8 text-xs font-semibold text-slate-800 transition focus:border-violet-500 focus:outline-none">
                        @foreach ($tones as $key => $label)
                            <option value="{{ $key }}" @selected($tone === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            @if ($branding['logo_url'])
                <img src="{{ $branding['logo_url'] }}"
                     alt="{{ $branding['name'] }} logo"
                     class="h-10 w-10 shrink-0 rounded-xl border border-slate-200 object-cover">
            @else
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-xs font-bold text-white"
                     style="background-color: var(--rf-primary);">
                    {{ $branding['initials'] }}
                </div>
            @endif
            <div class="min-w-0">
                <p class="truncate text-sm font-bold text-slate-900">{{ $branding['name'] }}</p>
                <p class="truncate text-xs text-slate-500">{{ implode(' · ', $selectedTopics) }}</p>
            </div>
        </div>

        @if ($usedFallback && $notice)
            <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900">
                {{ $notice }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Heading --}}
        <div class="pt-1">
            <h1 class="flex items-center gap-2 text-lg font-bold tracking-tight text-slate-900 sm:text-xl">
                <span aria-hidden="true">✨</span>
                <span>AI Review Suggestions</span>
            </h1>
            <p class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">
                Choose a review that reflects your experience. You can edit it before sharing.
            </p>
        </div>

        {{-- Selectable AI Review Cards (scrollable list with natural page flow) --}}
        <div class="max-h-[420px] space-y-3 overflow-y-auto pr-1.5 sm:max-h-[460px]" role="radiogroup" aria-label="AI Review Suggestions">
            @foreach ($suggestions as $index => $suggestion)
                @php($isSelected = $index === 0)
                <div data-suggestion-card="{{ $index }}"
                     class="suggestion-card rounded-2xl border p-4 transition {{ $isSelected ? 'border-violet-600 bg-violet-50/50 shadow-xs ring-1 ring-violet-600/20' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="suggestion-preview text-sm leading-relaxed text-slate-800 {{ $isSelected ? 'hidden' : '' }}">
                                {{ $suggestion['text'] }}
                            </p>

                            <div class="suggestion-editor-wrap {{ $isSelected ? '' : 'hidden' }}">
                                <textarea rows="4"
                                          aria-label="Edit selected review"
                                          class="suggestion-textarea block w-full resize-y border-0 bg-transparent p-0 text-sm leading-relaxed text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0">{{ $index === 0 && $draft !== '' ? $draft : $suggestion['text'] }}</textarea>
                                <div class="mt-2 flex items-center justify-between border-t border-violet-200/60 pt-2 text-[11px] text-slate-500">
                                    <span>Tap text to edit</span>
                                    <span class="suggestion-stats"></span>
                                </div>
                            </div>
                        </div>

                        <button type="button"
                                data-select-index="{{ $index }}"
                                aria-label="Select suggestion {{ $index + 1 }}"
                                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                class="suggestion-radio mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2 transition focus:outline-none {{ $isSelected ? 'border-violet-600' : 'border-slate-300' }}">
                            <span class="suggestion-radio-dot h-3 w-3 rounded-full bg-violet-600 {{ $isSelected ? '' : 'hidden' }}"></span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Normal-flow Action Buttons (always reachable, never cut off) --}}
        <div class="space-y-3 pt-2">
            @if ($branding['google_review_url'])
                <button type="button"
                        id="copy-and-open-google-btn"
                        data-google-url="{{ $branding['google_review_url'] }}"
                        data-handoff-url="{{ route('public.review.handoff', $branding['slug']) }}"
                        class="flex min-h-[52px] w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-3.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/20 transition hover:from-indigo-700 hover:to-violet-700 focus:outline-none focus:ring-2 focus:ring-violet-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                    <svg class="h-5 w-5 shrink-0 rounded-full bg-white p-0.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    <span id="copy-and-open-label">Copy Review &amp; Open Google</span>
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </button>

                <div id="clipboard-status" class="hidden rounded-2xl border px-4 py-3 text-xs leading-relaxed" role="status"></div>

                <a id="manual-google-fallback-link"
                   href="{{ $branding['google_review_url'] }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="hidden min-h-[44px] w-full items-center justify-center rounded-2xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                    Open Google Review Page Manually &rarr;
                </a>
            @else
                <button type="button"
                        disabled
                        class="flex min-h-[48px] w-full cursor-not-allowed items-center justify-center rounded-2xl bg-slate-200 px-5 py-3 text-sm font-semibold text-slate-500">
                    Copy Review &amp; Open Google (Unavailable)
                </button>
                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-center text-xs text-amber-900">
                    Google Review link is not configured for this business yet. Please select and copy your review text above manually.
                </div>
            @endif

            <button type="submit"
                    id="regenerate-btn"
                    class="flex min-h-[46px] w-full items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50 disabled:opacity-60">
                <span>Get More Options</span>
            </button>

            <a href="{{ route('public.review.show', $branding['slug']) }}"
               class="flex min-h-[44px] w-full items-center justify-center rounded-2xl px-4 py-2 text-xs font-semibold text-slate-500 transition hover:text-slate-800">
                &larr; Change Experience
            </a>
        </div>
    </form>

    <script>
        (function () {
            const cards = Array.from(document.querySelectorAll('.suggestion-card'));
            const copyAndOpenBtn = document.getElementById('copy-and-open-google-btn');
            const copyAndOpenLabel = document.getElementById('copy-and-open-label');
            const clipboardStatus = document.getElementById('clipboard-status');
            const manualFallbackLink = document.getElementById('manual-google-fallback-link');
            const regenerateForm = document.getElementById('regenerate-form');
            const regenerateBtn = document.getElementById('regenerate-btn');
            let selectedIndex = cards.length > 0 ? 0 : -1;

            function getActiveTextarea() {
                if (selectedIndex < 0 || !cards[selectedIndex]) return null;
                return cards[selectedIndex].querySelector('.suggestion-textarea');
            }

            function updateCardStats(card) {
                const ta = card.querySelector('.suggestion-textarea');
                const stats = card.querySelector('.suggestion-stats');
                if (!ta || !stats) return;
                const trimmed = ta.value.trim();
                const words = trimmed ? trimmed.split(/\s+/).length : 0;
                stats.textContent = `${words} words · ${ta.value.length} chars`;
            }

            function updatePrimaryButtonState() {
                if (!copyAndOpenBtn) return;
                const activeTa = getActiveTextarea();
                copyAndOpenBtn.disabled = !activeTa || activeTa.value.trim() === '';
            }

            function selectCard(index) {
                selectedIndex = index;
                cards.forEach((card, i) => {
                    const preview = card.querySelector('.suggestion-preview');
                    const editorWrap = card.querySelector('.suggestion-editor-wrap');
                    const radio = card.querySelector('.suggestion-radio');
                    const dot = card.querySelector('.suggestion-radio-dot');

                    if (i === index) {
                        card.classList.remove('border-slate-200', 'bg-white', 'hover:border-slate-300');
                        card.classList.add('border-violet-600', 'bg-violet-50/50', 'shadow-xs', 'ring-1', 'ring-violet-600/20');
                        preview?.classList.add('hidden');
                        editorWrap?.classList.remove('hidden');
                        radio?.classList.remove('border-slate-300');
                        radio?.classList.add('border-violet-600');
                        radio?.setAttribute('aria-pressed', 'true');
                        dot?.classList.remove('hidden');
                        updateCardStats(card);
                    } else {
                        const ta = card.querySelector('.suggestion-textarea');
                        if (preview && ta) {
                            preview.textContent = ta.value;
                        }
                        card.classList.add('border-slate-200', 'bg-white', 'hover:border-slate-300');
                        card.classList.remove('border-violet-600', 'bg-violet-50/50', 'shadow-xs', 'ring-1', 'ring-violet-600/20');
                        preview?.classList.remove('hidden');
                        editorWrap?.classList.add('hidden');
                        radio?.classList.add('border-slate-300');
                        radio?.classList.remove('border-violet-600');
                        radio?.setAttribute('aria-pressed', 'false');
                        dot?.classList.add('hidden');
                    }
                });
                updatePrimaryButtonState();
            }

            cards.forEach((card, index) => {
                const ta = card.querySelector('.suggestion-textarea');
                ta?.addEventListener('input', () => {
                    updateCardStats(card);
                    updatePrimaryButtonState();
                });

                card.addEventListener('click', (event) => {
                    if (event.target.closest('.suggestion-textarea')) {
                        return;
                    }
                    selectCard(index);
                });
            });

            if (selectedIndex >= 0) {
                selectCard(0);
            }

            function showClipboardNotice(message, isError) {
                if (!clipboardStatus) return;
                clipboardStatus.textContent = message;
                clipboardStatus.classList.remove('hidden', 'border-emerald-200', 'bg-emerald-50', 'text-emerald-800', 'border-amber-200', 'bg-amber-50', 'text-amber-900');
                clipboardStatus.classList.add(...(isError
                    ? ['border-amber-200', 'bg-amber-50', 'text-amber-900']
                    : ['border-emerald-200', 'bg-emerald-50', 'text-emerald-800']));
            }

            async function copyText(text, editor) {
                if (navigator.clipboard && window.isSecureContext) {
                    try {
                        await navigator.clipboard.writeText(text);
                        return true;
                    } catch {
                        // Fall through to execCommand fallback
                    }
                }

                if (!editor) return false;
                const prevStart = editor.selectionStart;
                const prevEnd = editor.selectionEnd;
                editor.focus();
                editor.select();
                editor.setSelectionRange(0, text.length);

                let copied = false;
                try {
                    copied = document.execCommand('copy');
                } catch {
                    copied = false;
                }

                editor.setSelectionRange(prevStart ?? 0, prevEnd ?? 0);
                return copied;
            }

            copyAndOpenBtn?.addEventListener('click', async function () {
                const googleUrl = this.getAttribute('data-google-url');
                const editor = getActiveTextarea();
                if (!googleUrl || !editor) return;

                const reviewText = editor.value.trim();
                const copied = reviewText ? await copyText(reviewText, editor) : false;

                if (copied) {
                    const handoffUrl = this.getAttribute('data-handoff-url');
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    if (handoffUrl && csrfToken) {
                        const body = new FormData();
                        body.append('_token', csrfToken);
                        if (navigator.sendBeacon) {
                            navigator.sendBeacon(handoffUrl, body);
                        } else {
                            fetch(handoffUrl, { method: 'POST', body, keepalive: true }).catch(() => {});
                        }
                    }

                    if (copyAndOpenLabel) {
                        copyAndOpenLabel.textContent = 'Copied! Opening Google...';
                    }
                    showClipboardNotice('Review copied to clipboard. Opening Google Reviews...', false);
                    window.location.assign(googleUrl);
                } else {
                    showClipboardNotice('Could not copy automatically on this browser. Please select and copy your review text above, then tap the button below to open Google Reviews.', true);
                    if (manualFallbackLink) {
                        manualFallbackLink.classList.remove('hidden');
                        manualFallbackLink.classList.add('flex');
                    }
                }
            });

            function submitRegenerate(mode) {
                const modeInput = document.getElementById('regenerate-mode');
                const draftInput = document.getElementById('regenerate-current-draft');
                if (modeInput) modeInput.value = mode;
                if (draftInput) draftInput.value = getActiveTextarea()?.value ?? '';

                if (regenerateBtn) {
                    regenerateBtn.disabled = true;
                    const label = regenerateBtn.querySelector('span');
                    if (label) label.textContent = 'Generating more options...';
                }
            }

            regenerateForm?.addEventListener('submit', () => submitRegenerate('more'));
            document.getElementById('language')?.addEventListener('change', () => {
                submitRegenerate('replace');
                regenerateForm?.submit();
            });
            document.getElementById('tone')?.addEventListener('change', () => {
                submitRegenerate('replace');
                regenerateForm?.submit();
            });
        })();
    </script>
</x-public-layout>
