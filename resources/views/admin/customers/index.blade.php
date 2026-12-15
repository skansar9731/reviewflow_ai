<x-admin-layout title="Customers">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Customer Accounts</h1>
            <p class="mt-1 text-sm text-slate-600">View registered business owners and their provisioned businesses.</p>
        </div>
        <a href="{{ route('admin.businesses.create') }}"
           class="inline-flex w-full shrink-0 items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 sm:w-auto">
            + Provision Customer
        </a>
    </div>

    <form method="GET" action="{{ route('admin.customers.index') }}" class="mb-6 flex flex-col gap-2 sm:flex-row">
        <input type="text" name="search" value="{{ $search }}"
               placeholder="Search by customer name or email..."
               class="block w-full min-w-0 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        <div class="flex shrink-0 gap-2">
            <button type="submit" class="flex-1 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 sm:flex-none">
                Search
            </button>
            @if ($search !== '')
                <a href="{{ route('admin.customers.index') }}"
                   class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-50 sm:flex-none">
                    Clear
                </a>
            @endif
        </div>
    </form>

    @if ($customers->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
            No customers found.
        </div>
    @else
        {{-- Mobile Card Layout --}}
        <div class="space-y-3 md:hidden">
            @foreach ($customers as $customer)
                <article class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold text-slate-900">{{ $customer->name }}</h2>
                            <p class="mt-0.5 break-all text-xs text-slate-500">{{ $customer->email }}</p>
                        </div>
                        @if ($customer->isSuperAdmin())
                            <span class="inline-flex shrink-0 rounded-full bg-violet-50 px-2.5 py-0.5 text-[11px] font-semibold text-violet-700 ring-1 ring-violet-600/20">
                                Super Admin
                            </span>
                        @endif
                    </div>

                    <div class="mt-3 rounded-xl bg-slate-50 p-3">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Owned Businesses</p>
                        @if ($customer->ownedBusinesses->isEmpty())
                            <p class="mt-1 text-xs text-slate-500">None</p>
                        @else
                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                @foreach ($customer->ownedBusinesses as $biz)
                                    <a href="{{ route('admin.businesses.show', $biz) }}"
                                       class="inline-flex items-center rounded-full bg-white px-2.5 py-1 text-xs font-medium text-slate-700 ring-1 ring-slate-200 hover:bg-indigo-50 hover:text-indigo-700">
                                        {{ $biz->name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                        @if ($customer->created_at)
                            <p class="mt-2 text-[11px] text-slate-400">Joined {{ $customer->created_at->format('M d, Y') }}</p>
                        @endif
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
                            <th class="px-5 py-3.5">Customer</th>
                            <th class="px-5 py-3.5">Owned Businesses</th>
                            <th class="px-5 py-3.5">Joined</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($customers as $customer)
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
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6">
            {{ $customers->links() }}
        </div>
    @endif
</x-admin-layout>
