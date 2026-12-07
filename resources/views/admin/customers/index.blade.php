<x-admin-layout title="Customers">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Customer Accounts</h1>
            <p class="mt-1 text-sm text-slate-600">View registered business owners and their provisioned businesses.</p>
        </div>
        <a href="{{ route('admin.businesses.create') }}"
           class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
            + Provision Customer
        </a>
    </div>

    <form method="GET" action="{{ route('admin.customers.index') }}" class="mb-6 flex flex-col gap-2 sm:flex-row">
        <input type="text" name="search" value="{{ $search }}"
               placeholder="Search by customer name or email..."
               class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
            Search
        </button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Owned Businesses</th>
                        <th class="px-5 py-3.5">Joined</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($customers as $customer)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-900">
                                    {{ $customer->name }}
                                    @if ($customer->isSuperAdmin())
                                        <span class="ml-1.5 rounded-full bg-violet-50 px-2 py-0.5 text-[10px] font-semibold text-violet-700">Super Admin</span>
                                    @endif
                                </p>
                                <p class="text-xs text-slate-500">{{ $customer->email }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if ($customer->ownedBusinesses->isEmpty())
                                    <span class="text-xs text-slate-400">None</span>
                                @else
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($customer->ownedBusinesses as $biz)
                                            <a href="{{ route('admin.businesses.show', $biz) }}"
                                               class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 hover:bg-indigo-50 hover:text-indigo-700">
                                                {{ $biz->name }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-500">
                                {{ $customer->created_at?->format('M d, Y') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-sm text-slate-500">No customers found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $customers->links() }}
    </div>
</x-admin-layout>

