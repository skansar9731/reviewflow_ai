<x-admin-layout title="Subscriptions">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Subscription Management</h1>
            <p class="mt-1 text-sm text-slate-600">Assign plans, track renewals, record manual payments, and monitor expiries.</p>
        </div>
        <a href="{{ route('admin.plans.index') }}"
           class="inline-flex w-full shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50 sm:w-auto">
            Configure Plans
        </a>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 sm:grid-cols-3 sm:gap-4 lg:grid-cols-6">
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Total</p>
            <p class="mt-1.5 text-2xl font-bold text-slate-900">{{ $summary['total'] }}</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Active</p>
            <p class="mt-1.5 text-2xl font-bold text-emerald-700">{{ $summary['active'] }}</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Expiring (7d)</p>
            <p class="mt-1.5 text-2xl font-bold text-amber-600">{{ $summary['expiring_7d'] }}</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Expired</p>
            <p class="mt-1.5 text-2xl font-bold text-rose-600">{{ $summary['expired'] }}</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Pending Pay</p>
            <p class="mt-1.5 text-2xl font-bold text-indigo-700">{{ $summary['pending_payments'] }}</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Collected</p>
            <p class="mt-1.5 text-xl font-bold text-slate-900">₹{{ number_format($summary['total_revenue'], 2) }}</p>
        </div>
    </div>

    <section class="mb-6 min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-6">
        <h2 class="text-base font-semibold text-slate-900">Assign Plan to Business</h2>
        <p class="mt-0.5 text-xs text-slate-500">Subscriptions stay Pending Payment until you record manual payment receipt.</p>

        @if ($errors->any())
            <div role="alert" class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-medium text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.subscriptions.assign') }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700">Business</label>
                <select name="business_id" required class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    <option value="">Select business...</option>
                    @foreach ($businesses as $b)
                        <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->owner?->name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Plan</label>
                <select name="plan_id" required class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    @foreach ($plans as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} — {{ $p->formattedPrice() }} ({{ $p->duration_months }}m)</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Start Date</label>
                <input type="date" name="starts_at" value="{{ now()->toDateString() }}"
                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Custom Amount (optional)</label>
                <input type="number" name="amount" step="0.01" min="0" placeholder="Uses plan price"
                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700">Payment Method</label>
                <select name="payment_method" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    @foreach ($manualMethods as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Reference / Transaction ID</label>
                <input type="text" name="reference_id" placeholder="UTR / Receipt #"
                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>
            <div class="flex items-end">
                <label class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700">
                    <input type="checkbox" name="mark_as_paid" value="1" class="rounded border-slate-300 text-indigo-600">
                    Mark manual payment received
                </label>
            </div>
            <div class="flex items-end">
                <button type="submit"
                        class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700">
                    Assign Plan
                </button>
            </div>
        </form>
    </section>

    <div class="mb-4 flex flex-wrap gap-1.5">
        @php
            $filters = [
                '' => 'All',
                'active' => 'Active',
                'expiring_7d' => 'Expiring ≤ 7d',
                'pending' => 'Pending Payment',
                'expired' => 'Expired',
                'cancelled' => 'Cancelled',
            ];
        @endphp
        @foreach ($filters as $key => $label)
            <a href="{{ route('admin.subscriptions.index', $key !== '' ? ['status' => $key] : []) }}"
               class="rounded-full px-3 py-1.5 text-xs font-semibold transition {{ $statusFilter === $key ? 'bg-indigo-600 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if ($subscriptions->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
            No subscriptions found for this filter.
        </div>
    @else
        {{-- Mobile Cards --}}
        <div class="space-y-3 md:hidden">
            @foreach ($subscriptions as $sub)
                @php($effective = $sub->effectiveStatus())
                <article class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold text-slate-900">{{ $sub->business?->name }}</h3>
                            <p class="text-xs text-slate-500">{{ $sub->business?->owner?->name }} · {{ $sub->plan?->name }}</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ match($effective) { 'active' => 'bg-emerald-50 text-emerald-700', 'expiring_soon' => 'bg-amber-50 text-amber-700', 'expired' => 'bg-rose-50 text-rose-700', 'pending' => 'bg-indigo-50 text-indigo-700', default => 'bg-slate-100 text-slate-600' } }}">
                            {{ $sub->statusLabel() }}
                        </span>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-3 text-xs">
                        <div>
                            <p class="text-slate-400">Start → Expiry</p>
                            <p class="font-medium text-slate-800">{{ $sub->starts_at?->format('M d, Y') }} → {{ $sub->expires_at?->format('M d, Y') }}</p>
                        </div>
                        <div>
                            <p class="text-slate-400">Remaining / Payment</p>
                            <p class="font-medium text-slate-800">{{ $sub->daysRemaining() }}d · {{ ucfirst($sub->payment_status) }}</p>
                        </div>
                    </div>

                    <div class="mt-3">
                        <a href="{{ route('admin.subscriptions.show', $sub) }}"
                           class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                            Manage Subscription
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop Table --}}
        <div class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs md:block">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Business &amp; Owner</th>
                            <th class="px-4 py-3">Plan</th>
                            <th class="px-4 py-3">Validity</th>
                            <th class="px-4 py-3">Days Left</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Payment</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($subscriptions as $sub)
                            @php($effective = $sub->effectiveStatus())
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-slate-900">{{ $sub->business?->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $sub->business?->owner?->name }} ({{ $sub->business?->owner?->email }})</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-medium text-slate-800">{{ $sub->plan?->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $sub->formattedAmount() }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">
                                    {{ $sub->starts_at?->format('M d, Y') }} &rarr; {{ $sub->expires_at?->format('M d, Y') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs font-semibold text-slate-800">
                                    {{ $sub->daysRemaining() }} {{ Str::plural('day', $sub->daysRemaining()) }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ match($effective) { 'active' => 'bg-emerald-50 text-emerald-700', 'expiring_soon' => 'bg-amber-50 text-amber-700', 'expired' => 'bg-rose-50 text-rose-700', 'pending' => 'bg-indigo-50 text-indigo-700', default => 'bg-slate-100 text-slate-600' } }}">
                                        {{ $sub->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-xs font-medium text-slate-700">
                                    {{ ucfirst($sub->payment_status) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <a href="{{ route('admin.subscriptions.show', $sub) }}"
                                       class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                        Manage
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6">
            {{ $subscriptions->links() }}
        </div>
    @endif
</x-admin-layout>
