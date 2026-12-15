<x-app-layout title="Dashboard">
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                Welcome back, {{ $user->name }}
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Manage your business profiles, branding, and Google review readiness from one place.
            </p>
        </div>

        @if ($user->hasActiveSubscription() || $businesses->isEmpty())
            <a href="{{ route('businesses.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                </svg>
                Create Business
            </a>
        @else
            <a href="{{ route('subscription.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                Choose Subscription Plan
            </a>
        @endif
    </div>

    @if ($businesses->isNotEmpty() && ! $user->hasActiveSubscription())
        <div role="status" class="mb-6 flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold">Active Subscription Required</p>
                <p class="text-xs text-amber-800">Subscribe to an active plan to unlock business editing, QR codes, and analytics.</p>
            </div>
            <a href="{{ route('subscription.index') }}"
               class="inline-flex shrink-0 items-center justify-center rounded-xl bg-amber-900 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-800">
                View Plans
            </a>
        </div>
    @endif

    <div class="mb-8 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Account</p>
            <p class="mt-2 truncate text-base font-semibold text-slate-900">{{ $user->name }}</p>
            <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Your Businesses</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $businesses->count() }}</p>
            <p class="text-xs text-slate-500">Active &amp; managed workspaces</p>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">30-Day Funnel Activity</p>
            <div class="mt-2 flex items-baseline gap-4">
                <div>
                    <span class="text-2xl font-bold text-slate-900">{{ number_format($analyticsSummary['counts']['public_page_view']) }}</span>
                    <span class="text-xs text-slate-500">visits</span>
                </div>
                <div>
                    <span class="text-2xl font-bold text-emerald-700">{{ number_format($analyticsSummary['counts']['copy_and_open_google']) }}</span>
                    <span class="text-xs text-slate-500">Google clicks</span>
                </div>
            </div>
            <p class="mt-0.5 text-[11px] text-slate-500">Outbound handoff clicks only (last 30 days)</p>
        </div>
    </div>

    @if ($businesses->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-xs">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-semibold text-slate-900">No businesses yet</h2>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-slate-600">
                Create your first business profile to configure your branding, Google review link, and prepare for QR review collection.
            </p>
            <div class="mt-6">
                <a href="{{ route('businesses.create') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                    Create your first business
                </a>
            </div>
        </div>
    @else
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($businesses as $business)
                <article class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs transition hover:border-indigo-200 hover:shadow-md">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3.5">
                                @if ($business->logoUrl())
                                    <img src="{{ $business->logoUrl() }}" alt="{{ $business->name }} logo"
                                         class="h-12 w-12 rounded-xl border border-slate-200 object-cover">
                                @else
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-base font-bold text-indigo-700">
                                        {{ strtoupper(substr($business->name, 0, 2)) }}
                                    </div>
                                @endif

                                <div class="min-w-0">
                                    <h2 class="truncate text-base font-semibold text-slate-900">
                                        <a href="{{ route('businesses.show', $business) }}" class="hover:text-indigo-600">
                                            {{ $business->name }}
                                        </a>
                                    </h2>
                                    <p class="truncate text-xs text-slate-500">{{ $business->category ?? 'Uncategorized' }}</p>
                                </div>
                            </div>

                            <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $business->status === \App\Models\Business::STATUS_ACTIVE ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/20' }}">
                                {{ ucfirst($business->status) }}
                            </span>
                        </div>

                        <p class="mt-4 line-clamp-2 text-sm text-slate-600">
                            {{ $business->description ?: 'No business description added yet.' }}
                        </p>

                        <div class="mt-4 space-y-1.5 border-t border-slate-100 pt-4 text-xs text-slate-500">
                            <div class="flex items-center justify-between gap-2">
                                <span>Slug</span>
                                <code class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-700">{{ $business->slug }}</code>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span>Google Review Link</span>
                                @if ($business->google_review_url)
                                    <span class="font-medium text-emerald-700">Configured</span>
                                @else
                                    <span class="text-amber-600">Not set</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center gap-2 border-t border-slate-100 pt-4">
                        @if ($user->isSuperAdmin() || $business->hasActiveSubscription())
                            <a href="{{ route('businesses.show', $business) }}"
                               class="flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-center text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                Details
                            </a>
                            <a href="{{ route('businesses.qr.show', $business) }}"
                               class="flex-1 rounded-xl border border-indigo-200 bg-white px-3 py-2 text-center text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50">
                                QR Code
                            </a>
                            <a href="{{ route('businesses.edit', $business) }}"
                               class="flex-1 rounded-xl bg-indigo-50 px-3 py-2 text-center text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                                Edit
                            </a>
                        @else
                            <a href="{{ route('subscription.index', ['business' => $business->id]) }}"
                               class="flex-1 rounded-xl bg-indigo-600 px-3 py-2 text-center text-xs font-semibold text-white transition hover:bg-indigo-700">
                                Subscribe to Unlock Features
                            </a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <section class="mt-8 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-semibold text-slate-900">Your Subscriptions</h2>
                <p class="mt-0.5 text-xs text-slate-500">Current plan validity, payment receipts, and subscription history for your businesses.</p>
            </div>

            <div class="mt-5 space-y-5">
                @foreach ($businesses as $business)
                    @php
                        $currentSub = $business->latestSubscription;
                        $previousSubs = $business->subscriptions->filter(fn ($s) => $currentSub && $s->id !== $currentSub->id);
                        $payments = $business->subscriptionPayments;
                    @endphp
                    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 sm:p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-900">{{ $business->name }}</h3>
                            @if ($currentSub)
                                @php($eff = $currentSub->effectiveStatus())
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ match($eff) { 'active' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20', 'expiring_soon' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20', 'expired' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20', 'pending' => 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-600/20', default => 'bg-slate-100 text-slate-600' } }}">
                                    {{ $currentSub->statusLabel() }}
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                    No Active Plan
                                </span>
                            @endif
                        </div>

                        @if ($currentSub)
                            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
                                <div class="rounded-xl bg-white p-3 text-xs shadow-2xs">
                                    <p class="text-slate-400">Current Plan</p>
                                    <p class="mt-0.5 font-semibold text-slate-900">{{ $currentSub->plan?->name }}</p>
                                </div>
                                <div class="rounded-xl bg-white p-3 text-xs shadow-2xs">
                                    <p class="text-slate-400">Plan Price</p>
                                    <p class="mt-0.5 font-semibold text-slate-900">{{ $currentSub->formattedAmount() }}</p>
                                </div>
                                <div class="rounded-xl bg-white p-3 text-xs shadow-2xs">
                                    <p class="text-slate-400">Start Date</p>
                                    <p class="mt-0.5 font-semibold text-slate-900">{{ $currentSub->starts_at?->format('M d, Y') }}</p>
                                </div>
                                <div class="rounded-xl bg-white p-3 text-xs shadow-2xs">
                                    <p class="text-slate-400">Expiry Date</p>
                                    <p class="mt-0.5 font-semibold text-slate-900">{{ $currentSub->expires_at?->format('M d, Y') }}</p>
                                </div>
                                <div class="col-span-2 rounded-xl bg-white p-3 text-xs shadow-2xs sm:col-span-1">
                                    <p class="text-slate-400">Days Remaining</p>
                                    <p class="mt-0.5 font-bold text-indigo-700">{{ $currentSub->daysRemaining() }} {{ Str::plural('day', $currentSub->daysRemaining()) }}</p>
                                </div>
                            </div>

                            <div class="mt-4 grid gap-4 md:grid-cols-2">
                                <div class="rounded-xl bg-white p-3.5 text-xs">
                                    <p class="font-semibold text-slate-800">Payment History</p>
                                    @if ($payments->isEmpty())
                                        <p class="mt-1.5 text-slate-500">No payments recorded yet.</p>
                                    @else
                                        <ul class="mt-2 space-y-1.5">
                                            @foreach ($payments as $pay)
                                                <li class="flex items-center justify-between gap-2 border-b border-slate-100 pb-1 last:border-0 last:pb-0">
                                                    <span class="text-slate-700">{{ $pay->formattedAmount() }} ({{ $pay->methodLabel() }})</span>
                                                    <span class="text-slate-500">{{ ucfirst($pay->payment_status) }} · {{ $pay->payment_date?->format('M d, Y') ?? 'Pending' }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>

                                <div class="rounded-xl bg-white p-3.5 text-xs">
                                    <p class="font-semibold text-slate-800">Previous Subscriptions</p>
                                    @if ($previousSubs->isEmpty())
                                        <p class="mt-1.5 text-slate-500">No previous subscriptions.</p>
                                    @else
                                        <ul class="mt-2 space-y-1.5">
                                            @foreach ($previousSubs as $prev)
                                                <li class="flex items-center justify-between gap-2 border-b border-slate-100 pb-1 last:border-0 last:pb-0">
                                                    <span class="text-slate-700">{{ $prev->plan?->name }} ({{ $prev->statusLabel() }})</span>
                                                    <span class="text-slate-500">{{ $prev->starts_at?->format('M d, Y') }} &rarr; {{ $prev->expires_at?->format('M d, Y') }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        @else
                            <p class="mt-2 text-xs text-slate-500">No subscription assigned yet. Contact GSM DIGITAL SOLUTIONS AI to activate a plan.</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</x-app-layout>

