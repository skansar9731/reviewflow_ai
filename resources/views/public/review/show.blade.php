<x-public-layout
    :title="$branding['name']"
    :primary-color="$branding['primary_color']"
    :accent-color="$branding['accent_color']"
>
    <div class="mb-3 flex items-center justify-between">
        <a href="{{ url('/businesses/1') }}"
           id="public-review-back-btn"
           aria-label="Go back"
           class="inline-flex min-h-[40px] items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-violet-500/30">
            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back</span>
        </a>
    </div>

    <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
        @if ($branding['logo_url'])
            <img src="{{ $branding['logo_url'] }}"
                 alt="{{ $branding['name'] }} logo"
                 class="h-12 w-12 shrink-0 rounded-2xl border border-slate-200 object-cover shadow-xs">
        @else
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-sm font-bold text-white shadow-xs"
                 style="background-color: var(--rf-primary);">
                {{ $branding['initials'] }}
            </div>
        @endif

        <div class="min-w-0">
            <h1 class="truncate text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                {{ $branding['name'] }}
            </h1>
            @if ($branding['category'])
                <p class="truncate text-xs font-medium text-slate-500">
                    {{ $branding['category'] }}
                </p>
            @endif
        </div>
    </div>

    <div class="mt-5">
        <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
            {{ $branding['welcome_heading'] }}
        </h2>
        <p class="mt-1 text-sm text-slate-600">
            {{ $branding['welcome_subheading'] }}
        </p>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-medium">{{ $errors->first() }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('public.review.continue', $branding['slug']) }}" id="public-review-form" class="mt-5 space-y-5">
        @csrf

        <fieldset>
            <legend class="sr-only">Select what you would like to share in your review</legend>

            @if ($topics === [])
                <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-4 text-center text-sm text-slate-500">
                    No experience topics are currently configured.
                </div>
            @else
                @php($oldTopics = old('topics'))
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($topics as $index => $topic)
                        @php($isSelected = is_array($oldTopics) ? in_array($topic, $oldTopics, true) : $index === 0)
                        <label for="topic-{{ $index }}"
                               class="topic-chip relative flex min-h-[104px] cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border p-3.5 text-center transition select-none focus-within:outline-none {{ $isSelected ? 'border-violet-600 bg-violet-50/70 text-violet-950 shadow-xs ring-1 ring-violet-600/20' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50' }}">
                            <input id="topic-{{ $index }}"
                                   type="checkbox"
                                   name="topics[]"
                                   value="{{ $topic }}"
                                   @checked($isSelected)
                                   class="sr-only topic-checkbox">

                            <span class="topic-check absolute top-2 right-2 flex h-5 w-5 items-center justify-center rounded-full transition {{ $isSelected ? 'bg-violet-600 text-white' : 'border border-slate-300 bg-white text-transparent' }}">
                                <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                                </svg>
                            </span>

                            <span class="topic-icon text-slate-600 {{ $isSelected ? 'text-violet-700' : '' }}" aria-hidden="true">
                                @switch($index % 6)
                                    @case(0)
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" /></svg>
                                        @break
                                    @case(1)
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" /></svg>
                                        @break
                                    @case(2)
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" /><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" /></svg>
                                        @break
                                    @case(3)
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>
                                        @break
                                    @case(4)
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" /></svg>
                                        @break
                                    @default
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                @endswitch
                            </span>

                            <span class="text-xs font-semibold leading-snug">{{ $topic }}</span>
                        </label>
                    @endforeach
                </div>
            @endif
        </fieldset>

        <button type="submit"
                id="continue-submit-btn"
                class="flex min-h-[52px] w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-3.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/20 transition hover:from-indigo-700 hover:to-violet-700 focus:outline-none focus:ring-2 focus:ring-violet-500 focus:ring-offset-2 disabled:opacity-60">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M9 4.5a.75.75 0 01.721.544l.813 2.846a3.75 3.75 0 002.576 2.576l2.846.813a.75.75 0 010 1.442l-2.846.813a3.75 3.75 0 00-2.576 2.576l-.813 2.846a.75.75 0 01-1.442 0l-.813-2.846a3.75 3.75 0 00-2.576-2.576l-2.846-.813a.75.75 0 010-1.442l2.846-.813A3.75 3.75 0 007.466 7.89l.813-2.846A.75.75 0 019 4.5zM18 1.5a.75.75 0 01.728.568l.258 1.036c.236.94.97 1.674 1.91 1.91l1.036.258a.75.75 0 010 1.456l-1.036.258c-.94.236-1.674.97-1.91 1.91l-.258 1.036a.75.75 0 01-1.456 0l-.258-1.036a2.625 2.625 0 00-1.91-1.91l-1.036-.258a.75.75 0 010-1.456l1.036-.258a2.625 2.625 0 001.91-1.91l.258-1.036A.75.75 0 0118 1.5z" clip-rule="evenodd" />
            </svg>
            <span>Create AI Review Suggestions &rarr;</span>
        </button>
    </form>

    <script>
        document.querySelectorAll('.topic-checkbox').forEach((checkbox) => {
            checkbox.addEventListener('change', function () {
                const chip = this.closest('.topic-chip');
                const check = chip?.querySelector('.topic-check');
                const icon = chip?.querySelector('.topic-icon');
                if (!chip || !check) return;

                if (this.checked) {
                    chip.classList.remove('border-slate-200', 'bg-white', 'text-slate-700', 'hover:border-slate-300', 'hover:bg-slate-50');
                    chip.classList.add('border-violet-600', 'bg-violet-50/70', 'text-violet-950', 'shadow-xs', 'ring-1', 'ring-violet-600/20');
                    check.classList.remove('border', 'border-slate-300', 'bg-white', 'text-transparent');
                    check.classList.add('bg-violet-600', 'text-white');
                    icon?.classList.add('text-violet-700');
                } else {
                    chip.classList.add('border-slate-200', 'bg-white', 'text-slate-700', 'hover:border-slate-300', 'hover:bg-slate-50');
                    chip.classList.remove('border-violet-600', 'bg-violet-50/70', 'text-violet-950', 'shadow-xs', 'ring-1', 'ring-violet-600/20');
                    check.classList.add('border', 'border-slate-300', 'bg-white', 'text-transparent');
                    check.classList.remove('bg-violet-600', 'text-white');
                    icon?.classList.remove('text-violet-700');
                }
            });
        });

        document.getElementById('public-review-form')?.addEventListener('submit', function () {
            const btn = document.getElementById('continue-submit-btn');
                if (btn) {
                    btn.disabled = true;
                    const label = btn.querySelector('span');
                    if (label) label.textContent = 'Creating AI suggestions...';
                }
        });
    </script>
</x-public-layout>
