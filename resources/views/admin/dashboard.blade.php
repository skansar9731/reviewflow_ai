<x-admin-layout title="Dashboard">
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Platform Overview</h1>
            <p class="mt-1 text-sm text-slate-600">Provision customer businesses, manage statuses, and oversee tenants.</p>
        </div>
        <a href="{{ route('admin.businesses.create') }}"
           class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
            + Create Customer &amp; Business
        </a>
    </div>

    <div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Businesses</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $totalBusinesses }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Active Businesses</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">{{ $activeBusinesses }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Inactive Businesses</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ $inactiveBusinesses }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Customer Accounts</p>
            <p class="mt-2 text-2xl font-bold text-indigo-700">{{ $totalCustomers }}</p>
        </div>
    </div>

    <div class="mb-8">
        <x-funnel-analytics-panel
            :analytics="$analytics"
            :filter-route="route('admin.dashboard')"
            title="Platform-Wide Funnel Analytics"
        />
    </div>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-base font-semibold text-slate-900">Recently Added Businesses</h2>
            <a href="{{ route('admin.businesses.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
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

