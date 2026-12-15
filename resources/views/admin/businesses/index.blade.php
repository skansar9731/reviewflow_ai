<x-admin-layout title="Businesses">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">All Businesses</h1>
            <p class="mt-1 text-sm text-slate-600">Search, inspect, activate, or edit provisioned businesses.</p>
        </div>
        <a href="{{ route('admin.businesses.create') }}"
           class="inline-flex w-full shrink-0 items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 sm:w-auto">
            + Create Business
        </a>
    </div>

    <form method="GET" action="{{ route('admin.businesses.index') }}" class="mb-6 flex flex-col gap-2 sm:flex-row">
        <input type="text" name="search" value="{{ $search }}"
               placeholder="Search by business name, slug, or customer email..."
               class="block w-full min-w-0 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        <div class="flex shrink-0 gap-2">
            <button type="submit"
                    class="flex-1 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 sm:flex-none">
                Search
            </button>
            @if ($search !== '')
                <a href="{{ route('admin.businesses.index') }}"
                   class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-50 sm:flex-none">
                    Clear
                </a>
            @endif
        </div>
    </form>

    @if ($businesses->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
            No businesses matched your search.
        </div>
    @else
        {{-- Mobile Card Layout --}}
        <div class="space-y-3 md:hidden">
            @foreach ($businesses as $business)
                <article class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold text-slate-900">{{ $business->name }}</h2>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ $business->category ?? 'Uncategorized' }}
                            </p>
                            <p class="mt-1 break-all font-mono text-[11px] text-slate-500">
                                {{ $business->slug }}
                            </p>
                        </div>
                        <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $business->status === \App\Models\Business::STATUS_ACTIVE ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20' }}">
                            {{ ucfirst($business->status) }}
                        </span>
                    </div>

                    <div class="mt-3 rounded-xl bg-slate-50 px-3 py-2.5">
                        <p class="text-xs font-semibold text-slate-800">{{ $business->owner?->name ?? '—' }}</p>
                        <p class="mt-0.5 break-all text-xs text-slate-500">{{ $business->owner?->email ?? '—' }}</p>
                        @if ($business->created_at)
                            <p class="mt-1 text-[11px] text-slate-400">Created {{ $business->created_at->format('M d, Y') }}</p>
                        @endif
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <a href="{{ route('admin.businesses.show', $business) }}"
                           class="inline-flex flex-1 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            View
                        </a>
                        <a href="{{ route('admin.businesses.edit', $business) }}"
                           class="inline-flex flex-1 items-center justify-center rounded-xl bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                            Edit
                        </a>
                        <form method="POST" action="{{ route('admin.businesses.status', $business) }}" class="flex-1">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold transition {{ $business->status === \App\Models\Business::STATUS_ACTIVE ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                {{ $business->status === \App\Models\Business::STATUS_ACTIVE ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop Table Layout --}}
        <div class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs md:block">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">Business</th>
                            <th class="px-5 py-3.5">Owner</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Created</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($businesses as $business)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ $business->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $business->category ?? 'Uncategorized' }} · <code>{{ $business->slug }}</code></p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-800">{{ $business->owner?->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $business->owner?->email }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $business->status === \App\Models\Business::STATUS_ACTIVE ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20' }}">
                                        {{ ucfirst($business->status) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-500">
                                    {{ $business->created_at?->format('M d, Y') }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.businesses.show', $business) }}"
                                           class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                            View
                                        </a>
                                        <a href="{{ route('admin.businesses.edit', $business) }}"
                                           class="rounded-lg bg-indigo-50 px-2.5 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.businesses.status', $business) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium {{ $business->status === \App\Models\Business::STATUS_ACTIVE ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $business->status === \App\Models\Business::STATUS_ACTIVE ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6">
            {{ $businesses->links() }}
        </div>
    @endif
</x-admin-layout>

