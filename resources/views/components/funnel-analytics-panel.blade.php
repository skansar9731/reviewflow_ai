@props([
    'analytics',
    'filterRoute',
    'title' => 'Review Funnel Analytics',
    'subtitle' => 'Privacy-safe aggregate activity. Google handoff clicks measure outbound taps and do not confirm published reviews.',
])

@php
    $counts = $analytics['counts'];
    $conversions = $analytics['conversions'];
    $range = $analytics['range'];
    $daily = $analytics['daily'];
    $maxDaily = $analytics['max_daily'];

    $ranges = [
        'today' => 'Today',
        '7d' => 'Last 7 Days',
        '30d' => 'Last 30 Days',
        'all' => 'All Time',
    ];
@endphp

<section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ $subtitle }}</p>
        </div>

        <div class="flex w-full flex-wrap gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1 sm:inline-flex sm:w-auto sm:shrink-0">
            @foreach ($ranges as $key => $label)
                <a href="{{ $filterRoute . (str_contains($filterRoute, '?') ? '&' : '?') . 'range=' . $key }}"
                   class="flex-1 rounded-lg px-2.5 py-1.5 text-center text-xs font-medium whitespace-nowrap transition sm:flex-none sm:py-1 {{ $range === $key ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 lg:grid-cols-4">
        <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5 sm:p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">QR Page Visits</p>
            <p class="mt-1.5 text-2xl font-bold text-slate-900">{{ number_format($counts['public_page_view']) }}</p>
        </div>
        <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5 sm:p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Experience Selections</p>
            <p class="mt-1.5 text-2xl font-bold text-indigo-700">{{ number_format($counts['experience_selected']) }}</p>
        </div>
        <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5 sm:p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Drafts Generated</p>
            <p class="mt-1.5 text-2xl font-bold text-violet-700">{{ number_format($counts['draft_generated']) }}</p>
            <p class="mt-0.5 text-[10px] text-slate-500">Excludes failed AI calls</p>
        </div>
        <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5 sm:p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Open Google Clicks</p>
            <p class="mt-1.5 text-2xl font-bold text-emerald-700">{{ number_format($counts['copy_and_open_google']) }}</p>
            <p class="mt-0.5 text-[10px] text-slate-500">Outbound handoff clicks only</p>
        </div>
    </div>

    @if (! $analytics['has_activity'])
        <div class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center">
            <p class="text-sm font-medium text-slate-700">No funnel activity recorded for this period yet.</p>
            <p class="mt-1 text-xs text-slate-500">
                Metrics will appear automatically once customers scan your QR code and interact with the review page.
            </p>
        </div>
    @else
        <div class="mt-6 grid grid-cols-1 gap-4 sm:gap-6 lg:grid-cols-2">
            <div class="min-w-0 rounded-xl border border-slate-200/70 p-4">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Conversion Funnel</h3>
                <div class="mt-3 space-y-2.5 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 rounded-lg bg-slate-50 px-3 py-2">
                        <span class="font-medium text-slate-700">1. QR Review Page Visits</span>
                        <span class="font-bold text-slate-900">{{ number_format($counts['public_page_view']) }}</span>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 rounded-lg bg-indigo-50/60 px-3 py-2">
                        <span class="font-medium text-slate-700">2. Experience Selections</span>
                        <span class="font-bold text-indigo-700">
                            {{ number_format($counts['experience_selected']) }}
                            <span class="font-normal text-slate-500">({{ $conversions['selection_rate'] }}% of visits)</span>
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 rounded-lg bg-violet-50/60 px-3 py-2">
                        <span class="font-medium text-slate-700">3. Drafts Generated</span>
                        <span class="font-bold text-violet-700">
                            {{ number_format($counts['draft_generated']) }}
                            <span class="font-normal text-slate-500">({{ $conversions['draft_rate'] }}% of selections)</span>
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 rounded-lg bg-emerald-50/60 px-3 py-2">
                        <span class="font-medium text-slate-700">4. Copy &amp; Open Google Clicks</span>
                        <span class="font-bold text-emerald-700">
                            {{ number_format($counts['copy_and_open_google']) }}
                            <span class="font-normal text-slate-500">({{ $conversions['handoff_rate'] }}% of visits)</span>
                        </span>
                    </div>
                </div>
            </div>

            @if ($daily !== [])
                <div class="min-w-0 rounded-xl border border-slate-200/70 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Daily Activity</h3>
                        <div class="flex items-center gap-3 text-[10px] text-slate-500">
                            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-indigo-500"></span> Visits</span>
                            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> Google Clicks</span>
                        </div>
                    </div>

                    <div class="mt-4 flex h-32 w-full items-end gap-1.5 overflow-x-auto pb-1">
                        @foreach ($daily as $day)
                            @php
                                $viewHeight = $day['views'] > 0 ? max(8, (int) round(($day['views'] / $maxDaily) * 100)) : 2;
                                $handoffHeight = $day['handoffs'] > 0 ? max(8, (int) round(($day['handoffs'] / $maxDaily) * 100)) : 2;
                            @endphp
                            <div class="flex min-w-[24px] flex-1 flex-col items-center gap-1">
                                <div class="flex h-24 w-full items-end justify-center gap-0.5">
                                    <div class="w-2.5 rounded-t bg-indigo-500/85" style="height: {{ $viewHeight }}%" title="{{ $day['label'] }}: {{ $day['views'] }} visits"></div>
                                    <div class="w-2.5 rounded-t bg-emerald-500/85" style="height: {{ $handoffHeight }}%" title="{{ $day['label'] }}: {{ $day['handoffs'] }} Google clicks"></div>
                                </div>
                                <span class="text-[9px] text-slate-400">{{ $day['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif
</section>
