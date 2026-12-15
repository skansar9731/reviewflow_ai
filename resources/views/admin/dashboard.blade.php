<x-admin-layout title="Dashboard">
    <div class="mb-6 flex flex-col gap-4 sm:mb-8 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Platform Overview</h1>
            <p class="mt-1 text-sm text-slate-600">Provision customer businesses, manage statuses, and oversee tenants.</p>
        </div>
        <a href="{{ route('admin.businesses.create') }}"
           class="inline-flex w-full shrink-0 items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 sm:w-auto">
            + Create Customer &amp; Business
        </a>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 sm:mb-8 sm:gap-4 lg:grid-cols-4">
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Total Businesses</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $totalBusinesses }}</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Active Businesses</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">{{ $activeBusinesses }}</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Inactive Businesses</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ $inactiveBusinesses }}</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Customer Accounts</p>
            <p class="mt-2 text-2xl font-bold text-indigo-700">{{ $totalCustomers }}</p>
        </div>
    </div>

    <div class="mb-6 min-w-0 sm:mb-8">
        <x-funnel-analytics-panel
            :analytics="$analytics"
            :filter-route="route('admin.dashboard')"
            title="Platform-Wide Funnel Analytics"
        />
    </div>

    <section class="mb-6 min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:mb-8 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Subscription Management</h2>
                <p class="mt-0.5 text-xs text-slate-500">Overview of customer plans, upcoming expiries, and manual collections.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.plans.index') }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Plans
                </a>
                <a href="{{ route('admin.subscriptions.index') }}" class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                    Manage Subscriptions &rarr;
                </a>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 sm:grid-cols-3 lg:grid-cols-6">
            <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ $subscriptionSummary['total'] }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Active</p>
                <p class="mt-1 text-xl font-bold text-emerald-700">{{ $subscriptionSummary['active'] }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Expiring (7d)</p>
                <p class="mt-1 text-xl font-bold text-amber-600">{{ $subscriptionSummary['expiring_7d'] }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Expired</p>
                <p class="mt-1 text-xl font-bold text-rose-600">{{ $subscriptionSummary['expired'] }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Pending Pay</p>
                <p class="mt-1 text-xl font-bold text-indigo-700">{{ $subscriptionSummary['pending_payments'] }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Revenue</p>
                <p class="mt-1 text-lg font-bold text-slate-900">₹{{ number_format($subscriptionSummary['total_revenue'], 2) }}</p>
            </div>
        </div>
    </section>

    <section class="mb-6 min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:mb-8 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">AI, Google &amp; Invoicing Operations</h2>
                <p class="mt-0.5 text-xs text-slate-500">Privacy-safe aggregate platform health metrics (no customer drafts or PII).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.ai-settings.index') }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    AI Settings
                </a>
                <a href="{{ route('admin.billing.index') }}" class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                    Billing &amp; Invoices &rarr;
                </a>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 sm:grid-cols-3 lg:grid-cols-6">
            <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">AI Provider</p>
                <p class="mt-1 text-base font-bold text-slate-900">{{ strtoupper($operationalStats['ai_primary']) }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">AI Calls (7d)</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ $operationalStats['ai_calls_7d'] }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">AI Fail Rate</p>
                <p class="mt-1 text-xl font-bold {{ $operationalStats['ai_failure_rate_7d'] > 20 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $operationalStats['ai_failure_rate_7d'] }}%</p>
            </div>
            <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Google Connected</p>
                <p class="mt-1 text-xl font-bold text-indigo-700">{{ $operationalStats['google_connected'] }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Synced / Replies</p>
                <p class="mt-1 text-lg font-bold text-slate-900">{{ $operationalStats['google_reviews_synced'] }} / {{ $operationalStats['google_replies_published'] }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Invoices (Paid)</p>
                <p class="mt-1 text-lg font-bold text-slate-900">{{ $operationalStats['invoices_total'] }} ({{ $operationalStats['invoices_paid'] }})</p>
            </div>
        </div>
    </section>

    <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-4">
            <h2 class="text-base font-semibold text-slate-900">Recently Added Businesses</h2>
            <a href="{{ route('admin.businesses.index') }}" class="shrink-0 text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                View all &rarr;
            </a>
        </div>

        @if ($recentBusinesses->isEmpty())
            <p class="mt-4 text-sm text-slate-500">No businesses provisioned yet.</p>
        @else
            <div class="mt-4 divide-y divide-slate-100">
                @foreach ($recentBusinesses as $business)
                    <div class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <a href="{{ route('admin.businesses.show', $business) }}" class="font-semibold text-slate-900 hover:text-indigo-600">
                                {{ $business->name }}
                            </a>
                            <p class="truncate text-xs text-slate-500">
                                {{ $business->category ?? 'Uncategorized' }} · Owner: {{ $business->owner?->name }} ({{ $business->owner?->email }})
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $business->status === \App\Models\Business::STATUS_ACTIVE ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ ucfirst($business->status) }}
                            </span>
                            <a href="{{ route('admin.businesses.show', $business) }}"
                               class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                Manage
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-admin-layout>

