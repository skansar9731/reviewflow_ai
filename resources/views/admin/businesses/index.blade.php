<x-admin-layout title="Businesses">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">All Businesses</h1>
            <p class="mt-1 text-sm text-slate-600">Search, inspect, activate, or edit provisioned businesses.</p>
        </div>
        <a href="{{ route('admin.businesses.create') }}"
           class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
            + Create Business
        </a>
    </div>

    <form method="GET" action="{{ route('admin.businesses.index') }}" class="mb-6 flex flex-col gap-2 sm:flex-row">
        <input type="text" name="search" value="{{ $search }}"
               placeholder="Search by business name, slug, or customer email..."
               class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        <div class="flex gap-2">
            <button type="submit"
                    class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                Search
            </button>
            @if ($search !== '')
                <a href="{{ route('admin.businesses.index') }}"
                   class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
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
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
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

