<x-admin-layout title="Billing">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Billing &amp; Invoices</h1>
            <p class="mt-1 text-sm text-slate-600">Review recorded SaaS subscription invoices, GST totals, and payment statuses.</p>
        </div>
        <a href="{{ route('admin.settings.gst.edit') }}"
           class="inline-flex w-full shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50 sm:w-auto">
            Business GST Settings
        </a>
    </div>

    {{-- Summary KPIs --}}
    <div class="mb-6 grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 sm:gap-4 lg:grid-cols-4">
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Total Invoices</p>
            <p class="mt-1.5 text-2xl font-bold text-slate-900">{{ number_format($summary['total_invoices']) }}</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Total Invoiced</p>
            <p class="mt-1.5 text-xl font-bold text-slate-900 sm:text-2xl">₹{{ number_format($summary['total_invoiced'], 2) }}</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Total Paid</p>
            <p class="mt-1.5 text-xl font-bold text-emerald-700 sm:text-2xl">₹{{ number_format($summary['total_paid'], 2) }}</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Pending Amount</p>
            <p class="mt-1.5 text-xl font-bold text-amber-600 sm:text-2xl">₹{{ number_format($summary['pending_amount'], 2) }}</p>
        </div>
    </div>

    {{-- Search & Filters --}}
    <form method="GET" action="{{ route('admin.billing.index') }}" class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <label for="billing-search" class="block text-xs font-medium text-slate-600">Search</label>
                <input id="billing-search" type="text" name="search" value="{{ $search }}"
                       placeholder="Invoice #, customer, or business..."
                       class="mt-1 block w-full min-w-0 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label for="payment_status" class="block text-xs font-medium text-slate-600">Payment Status</label>
                <select id="payment_status" name="payment_status"
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <option value="">All Statuses</option>
                    <option value="unpaid" @selected($paymentStatus === 'unpaid')>Unpaid</option>
                    <option value="partially_paid" @selected($paymentStatus === 'partially_paid')>Partially Paid</option>
                    <option value="paid" @selected($paymentStatus === 'paid')>Paid</option>
                    <option value="refunded" @selected($paymentStatus === 'refunded')>Refunded</option>
                </select>
            </div>

            <div>
                <label for="date_from" class="block text-xs font-medium text-slate-600">From Date</label>
                <input id="date_from" type="date" name="date_from" value="{{ $dateFrom }}"
                       class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label for="date_to" class="block text-xs font-medium text-slate-600">To Date</label>
                <input id="date_to" type="date" name="date_to" value="{{ $dateTo }}"
                       class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
            </div>
        </div>

        <div class="mt-3 flex flex-wrap gap-2">
            <button type="submit"
                    class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                Apply Filters
            </button>
            @if ($search !== '' || $paymentStatus !== '' || $dateFrom !== '' || $dateTo !== '')
                <a href="{{ route('admin.billing.index') }}"
                   class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    Clear
                </a>
            @endif
        </div>
    </form>

    @if ($invoices->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">No invoices recorded yet</h2>
            <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">
                Invoices will appear here after invoice generation is implemented in the upcoming phase.
            </p>
        </div>
    @else
        {{-- Mobile Compact Cards --}}
        <div class="space-y-3 md:hidden">
            @foreach ($invoices as $invoice)
                @php
                    $plan = $invoice->subscription?->plan ?? $invoice->items->first()?->plan;
                    $symbol = strtoupper($invoice->currency) === 'INR' ? '₹' : strtoupper($invoice->currency) . ' ';
                @endphp
                <article class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-mono text-sm font-bold text-slate-900">{{ $invoice->invoice_number }}</p>
                            <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $invoice->business?->name ?? $invoice->customer_name }}</p>
                            <p class="text-xs text-slate-500">{{ $invoice->customer?->name ?? $invoice->customer_name }}</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ match($invoice->payment_status) { 'paid' => 'bg-emerald-50 text-emerald-700', 'partially_paid' => 'bg-indigo-50 text-indigo-700', 'refunded' => 'bg-slate-100 text-slate-600', default => 'bg-amber-50 text-amber-700' } }}">
                            {{ str_replace('_', ' ', ucfirst($invoice->payment_status)) }}
                        </span>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-3 text-xs">
                        <div>
                            <p class="text-slate-400">Invoice Date</p>
                            <p class="font-medium text-slate-800">{{ $invoice->invoice_date?->format('M d, Y') }}</p>
                        </div>
                        <div>
                            <p class="text-slate-400">Plan &amp; Duration</p>
                            <p class="font-medium text-slate-800">
                                {{ $plan?->name ?? '—' }}@if ($plan) ({{ $plan->duration_months }}m) @endif
                            </p>
                        </div>
                        <div>
                            <p class="text-slate-400">Sub. Start &rarr; Expiry</p>
                            <p class="font-medium text-slate-800">
                                {{ $invoice->subscription_start_date?->format('M d, Y') ?? '—' }} &rarr; {{ $invoice->subscription_end_date?->format('M d, Y') ?? '—' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-slate-400">Taxable / GST / Total</p>
                            <p class="font-semibold text-slate-900">
                                {{ $symbol }}{{ number_format((float) $invoice->taxable_amount, 2) }} + {{ $symbol }}{{ number_format((float) $invoice->total_gst_amount, 2) }} = {{ $symbol }}{{ number_format((float) $invoice->grand_total, 2) }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('admin.billing.show', $invoice) }}"
                           class="inline-flex flex-1 items-center justify-center rounded-xl bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                            View Details
                        </a>
                        <a href="{{ route('admin.billing.pdf', $invoice) }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex flex-1 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            View PDF
                        </a>
                        <a href="{{ route('admin.billing.download', $invoice) }}"
                           class="inline-flex flex-1 items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                            Download PDF
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop Table --}}
        <div class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs md:block">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Invoice #</th>
                            <th class="px-4 py-3">Customer / Business</th>
                            <th class="px-4 py-3">Invoice Date</th>
                            <th class="px-4 py-3">Plan &amp; Duration</th>
                            <th class="px-4 py-3">Subscription Period</th>
                            <th class="px-4 py-3 text-right">Taxable</th>
                            <th class="px-4 py-3 text-right">GST</th>
                            <th class="px-4 py-3 text-right">Grand Total</th>
                            <th class="px-4 py-3">Payment</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @foreach ($invoices as $invoice)
                            @php
                                $plan = $invoice->subscription?->plan ?? $invoice->items->first()?->plan;
                                $symbol = strtoupper($invoice->currency) === 'INR' ? '₹' : strtoupper($invoice->currency) . ' ';
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-bold text-slate-900">
                                    {{ $invoice->invoice_number }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-slate-900">{{ $invoice->business?->name ?? $invoice->customer_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $invoice->customer?->name ?? $invoice->customer_name }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">
                                    {{ $invoice->invoice_date?->format('M d, Y') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-700">
                                    {{ $plan?->name ?? '—' }}
                                    @if ($plan)
                                        <span class="text-slate-400">({{ $plan->duration_months }} {{ Str::plural('mo', $plan->duration_months) }})</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">
                                    {{ $invoice->subscription_start_date?->format('M d, Y') ?? '—' }} &rarr; {{ $invoice->subscription_end_date?->format('M d, Y') ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right text-xs text-slate-700">
                                    {{ $symbol }}{{ number_format((float) $invoice->taxable_amount, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right text-xs text-slate-700">
                                    {{ $symbol }}{{ number_format((float) $invoice->total_gst_amount, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right text-xs font-bold text-slate-900">
                                    {{ $symbol }}{{ number_format((float) $invoice->grand_total, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ match($invoice->payment_status) { 'paid' => 'bg-emerald-50 text-emerald-700', 'partially_paid' => 'bg-indigo-50 text-indigo-700', 'refunded' => 'bg-slate-100 text-slate-600', default => 'bg-amber-50 text-amber-700' } }}">
                                        {{ str_replace('_', ' ', ucfirst($invoice->payment_status)) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.billing.show', $invoice) }}"
                                           class="rounded-lg bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                            View
                                        </a>
                                        <a href="{{ route('admin.billing.pdf', $invoice) }}" target="_blank" rel="noopener noreferrer"
                                           class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                            View PDF
                                        </a>
                                        <a href="{{ route('admin.billing.download', $invoice) }}"
                                           class="rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                            Download PDF
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6">
            {{ $invoices->links() }}
        </div>
    @endif
</x-admin-layout>
