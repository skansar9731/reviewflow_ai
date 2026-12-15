<x-app-layout title="Google Reviews">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Google Reviews</h1>
            <p class="mt-1 text-sm text-slate-600">Connect your official Google Business Profile, select a location, and view synced Google reviews.</p>
        </div>
        <a href="{{ route('dashboard') }}"
           class="inline-flex w-full shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50 sm:w-auto">
            &larr; Back to Dashboard
        </a>
    </div>

    @if (session('error'))
        <div role="alert" class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    @if ($businesses->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-xs">
            <p class="text-sm text-slate-600">Create your business profile first to connect Google Business Profile.</p>
            <div class="mt-4">
                <a href="{{ route('businesses.create') }}"
                   class="inline-flex rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + Create Your Business
                </a>
            </div>
        </div>
    @else
        @if ($businesses->count() > 1)
            <div class="mb-6 flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-slate-500">Business:</span>
                @foreach ($businesses as $biz)
                    <a href="{{ route('google-reviews.index', ['business' => $biz->id]) }}"
                       class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $selectedBusiness && $selectedBusiness->id === $biz->id ? 'bg-indigo-600 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                        {{ $biz->name }}
                    </a>
                @endforeach
            </div>
        @endif

        @if ($selectedBusiness)
            {{-- Connection & Location Card --}}
            <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-slate-900">{{ $selectedBusiness->name }} — Google Business Profile</h2>
                            @if ($connection && $connection->isConnected())
                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20">
                                    Connected
                                </span>
                            @elseif ($connection && in_array($connection->connection_status, ['expired', 'revoked', 'error'], true))
                                <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-rose-600/20">
                                    {{ ucfirst($connection->connection_status) }} — Reconnect Required
                                </span>
                            @else
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                    Not Connected
                                </span>
                            @endif
                        </div>

                        @if ($connection?->google_email || $connection?->google_account_name)
                            <p class="mt-1 text-xs text-slate-500">
                                Account: {{ $connection->google_account_name ?: 'Google Business' }}
                                @if ($connection->google_email) ({{ $connection->google_email }}) @endif
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($connection && $connection->isConnected())
                            <form method="POST" action="{{ route('google-reviews.connect', $selectedBusiness) }}">
                                @csrf
                                <button type="submit"
                                        class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Reconnect
                                </button>
                            </form>
                            <form method="POST" action="{{ route('google-reviews.disconnect', $selectedBusiness) }}">
                                @csrf
                                <button type="submit"
                                        class="rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                    Disconnect
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('google-reviews.connect', $selectedBusiness) }}">
                                @csrf
                                <button type="submit"
                                        @disabled(! $googleConfigured)
                                        class="rounded-xl px-4 py-2 text-xs font-semibold text-white shadow-xs transition {{ $googleConfigured ? 'bg-indigo-600 hover:bg-indigo-700' : 'cursor-not-allowed bg-slate-400' }}">
                                    {{ $connection && in_array($connection->connection_status, ['expired', 'revoked'], true) ? 'Reconnect Google Business Profile' : 'Connect Google Business Profile' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                @if (! $googleConfigured)
                    <div role="status" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                        Google Business Profile OAuth credentials are not configured yet on this environment.
                    </div>
                @endif

                @if ($connection && $connection->isConnected() && ! $connection->hasPublishingScope())
                    <div role="alert" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                        Publishing replies requires the Google Business Profile management permission (<code>business.manage</code>). Please click <strong>Reconnect</strong> above to grant reply publishing access.
                    </div>
                @endif

                @if ($connection?->last_error)
                    <div role="alert" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                        {{ $connection->last_error }}
                    </div>
                @endif

                @if ($locations->isNotEmpty())
                    <div class="mt-4 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-end sm:justify-between">
                        <form method="POST" action="{{ route('google-reviews.location', $selectedBusiness) }}" class="flex flex-1 flex-col gap-2 sm:flex-row sm:items-end">
                            @csrf
                            <div class="flex-1">
                                <label for="location_id" class="block text-xs font-medium text-slate-700">Selected Business Location</label>
                                <select id="location_id" name="location_id"
                                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                    @foreach ($locations as $loc)
                                        <option value="{{ $loc->id }}" @selected($loc->is_selected)>
                                            {{ $loc->location_title }} @if ($loc->store_code) ({{ $loc->store_code }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit"
                                    class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Save Location
                            </button>
                        </form>

                        @if ($selectedLocation && $connection?->isConnected())
                            <form method="POST" action="{{ route('google-reviews.sync', $selectedBusiness) }}" id="google-sync-form">
                                @csrf
                                <button type="submit" id="google-sync-btn"
                                        class="w-full rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-indigo-700 sm:w-auto">
                                    Sync Reviews
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </section>

            {{-- Summary KPIs --}}
            <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Synced Reviews</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($totalReviews) }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Average Rating</p>
                    <p class="mt-1 text-2xl font-bold text-amber-600">
                        {{ $averageRating !== null ? $averageRating . ' ★' : '—' }}
                    </p>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Sync Status</p>
                    <p class="mt-1 text-sm font-bold text-slate-900">{{ $selectedLocation ? ucfirst($selectedLocation->sync_status) : 'Idle' }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Last Synced</p>
                    <p class="mt-1 text-xs font-semibold text-slate-800">{{ $selectedLocation?->last_synced_at?->format('M d, Y H:i') ?? 'Never' }}</p>
                </div>
            </div>

            @if ($selectedLocation?->last_sync_error)
                <div role="alert" class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                    Last sync error: {{ $selectedLocation->last_sync_error }}
                </div>
            @endif

            {{-- Reviews List --}}
            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Synchronized Reviews</h2>
                        <p class="text-xs text-slate-500">Reviews sourced from Google Business Profile for {{ $selectedLocation?->location_title ?? $selectedBusiness->name }}.</p>
                    </div>
                </div>

                @if ($reviews->isEmpty())
                    <div class="py-10 text-center text-sm text-slate-500">
                        No Google reviews synchronized yet. Connect your Google Business Profile, select a location, and click Sync Reviews.
                    </div>
                @else
                    {{-- Mobile Cards --}}
                    <div class="mt-4 space-y-3 md:hidden">
                        @foreach ($reviews as $review)
                            <article class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">{{ $review->reviewer_name ?: 'Google User' }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $review->google_created_at?->format('M d, Y') ?? '—' }}</p>
                                    </div>
                                    <span class="inline-flex shrink-0 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-700">
                                        {{ $review->star_rating }} ★
                                    </span>
                                </div>
                                @if ($review->comment)
                                    <p class="mt-2 text-xs leading-relaxed text-slate-700">{{ $review->comment }}</p>
                                @endif
                                @if ($review->review_reply_comment && ! $review->reply)
                                    <div class="mt-2 rounded-xl border border-indigo-100 bg-indigo-50/60 p-2.5 text-xs text-slate-700">
                                        <p class="font-semibold text-indigo-900">Owner Reply (Google)</p>
                                        <p class="mt-0.5">{{ $review->review_reply_comment }}</p>
                                    </div>
                                @endif
                                @include('google-reviews.partials.reply-panel', ['review' => $review, 'selectedBusiness' => $selectedBusiness, 'connection' => $connection, 'context' => 'mobile'])
                            </article>
                        @endforeach
                    </div>

                    {{-- Desktop Table --}}
                    <div class="mt-4 hidden overflow-x-auto md:block">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Reviewer</th>
                                    <th class="px-4 py-3">Rating</th>
                                    <th class="px-4 py-3">Review</th>
                                    <th class="px-4 py-3">Owner Response</th>
                                    <th class="px-4 py-3">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                @foreach ($reviews as $review)
                                    <tr class="align-top">
                                        <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-slate-900">
                                            {{ $review->reviewer_name ?: 'Google User' }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3.5 font-bold text-amber-600">
                                            {{ $review->star_rating }} ★
                                        </td>
                                        <td class="max-w-md px-4 py-3.5 text-xs leading-relaxed text-slate-700">
                                            {{ $review->comment ?: '—' }}
                                        </td>
                                        <td class="min-w-[320px] max-w-md px-4 py-3.5 text-xs text-slate-600">
                                            @if ($review->review_reply_comment && ! $review->reply)
                                                <div class="mb-2 rounded-lg border border-indigo-100 bg-indigo-50/60 p-2 text-xs text-slate-700">
                                                    {{ $review->review_reply_comment }}
                                                </div>
                                            @endif
                                            @include('google-reviews.partials.reply-panel', ['review' => $review, 'selectedBusiness' => $selectedBusiness, 'connection' => $connection, 'context' => 'desktop'])
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-500">
                                            {{ $review->google_created_at?->format('M d, Y') ?? '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-5">
                        {{ $reviews->links() }}
                    </div>
                @endif
            </section>
        @endif
    @endif

    <script>
        document.getElementById('google-sync-form')?.addEventListener('submit', function () {
            const btn = document.getElementById('google-sync-btn');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Syncing...';
            }
        });

        document.querySelectorAll('.js-use-suggestion').forEach(function (button) {
            button.addEventListener('click', function () {
                const text = button.getAttribute('data-suggestion-text') || '';
                const reviewId = button.getAttribute('data-target-review');
                document.querySelectorAll('[data-review-editor="' + reviewId + '"]').forEach(function (editor) {
                    editor.value = text;
                });
            });
        });

        document.querySelectorAll('.js-sync-textarea-form').forEach(function (form) {
            form.addEventListener('submit', function () {
                const editorId = form.getAttribute('data-source-editor');
                const editor = editorId ? document.getElementById(editorId) : null;
                const hidden = form.querySelector('input[type="hidden"]');
                if (editor && hidden) {
                    hidden.value = editor.value;
                }
            });
        });

        document.querySelectorAll('.js-publish-reply-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                const text = form.getAttribute('data-approved-text') || '';
                const confirmed = window.confirm(
                    'Publish this exact reply to Google Business Profile?\n\n"' + text + '"'
                );
                if (!confirmed) {
                    event.preventDefault();
                }
            });
        });
    </script>
</x-app-layout>
