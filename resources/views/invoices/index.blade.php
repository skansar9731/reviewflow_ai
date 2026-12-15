<x-app-layout title="My Invoices">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">My Invoices</h1>
            <p class="mt-1 text-sm text-slate-600">View and download your GSM DIGITAL SOLUTIONS subscription invoices.</p>
        </div>
        <a href="{{ route('dashboard') }}"
           class="inline-flex w-full shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50 sm:w-auto">
            &larr; Back to Dashboard
        </a>
    </div>

    @if ($invoices->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center shadow-xs">
            <p class="mx-auto max-w-md text-sm text-slate-600">
                No invoices available yet. Your subscription invoices will appear here after successful payment and invoice generation.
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
                            <p class="text-xs text-slate-500">Invoice Date: {{ $invoice->invoice_date?->format('M d, Y') }}</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ match($invoice->payment_status) { 'paid' => 'bg-emerald-50 text-emerald-700', 'partially_paid' => 'bg-indigo-50 text-indigo-700', 'refunded' => 'bg-slate-100 text-slate-600', default => 'bg-amber-50 text-amber-700' } }}">
                            {{ str_replace('_', ' ', ucfirst($invoice->payment_status)) }}
                        </span>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-3 text-xs">
                        <div>
                            <p class="text-slate-400">Plan &amp; Duration</p>
                            <p class="font-medium text-slate-800">
                                {{ $plan?->name ?? '—' }}@if ($plan) ({{ $plan->duration_months }}m) @endif
                            </p>
                        </div>
                        <div>
                            <p class="text-slate-400">Validity</p>
                            <p class="font-medium text-slate-800">
                                {{ $invoice->subscription_start_date?->format('M d, Y') ?? '—' }} &rarr; {{ $invoice->subscription_end_date?->format('M d, Y') ?? '—' }}
                            </p>
                        </div>
                        <div class="col-span-2">
                            <p class="text-slate-400">Taxable + GST = Grand Total</p>
                            <p class="font-semibold text-slate-900">
                                {{ $symbol }}{{ number_format((float) $invoice->taxable_amount, 2) }} + {{ $symbol }}{{ number_format((float) $invoice->total_gst_amount, 2) }} = {{ $symbol }}{{ number_format((float) $invoice->grand_total, 2) }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            View PDF
                        </a>
                        <a href="{{ route('invoices.download', $invoice) }}"
                           class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-xl bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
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
                            <th class="px-4 py-3">Invoice Date</th>
                            <th class="px-4 py-3">Business</th>
                            <th class="px-4 py-3">Plan &amp; Duration</th>
                            <th class="px-4 py-3">Subscription Period</th>
                            <th class="px-4 py-3 text-right">Taxable</th>
                            <th class="px-4 py-3 text-right">GST</th>
                            <th class="px-4 py-3 text-right">Grand Total</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">PDF</th>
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
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">
                                    {{ $invoice->invoice_date?->format('M d, Y') }}
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-900">
                                    {{ $invoice->business?->name ?? $invoice->customer_name }}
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
                                        <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" rel="noopener noreferrer"
                                           class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                            View PDF
                                        </a>
                                        <a href="{{ route('invoices.download', $invoice) }}"
                                           class="rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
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
</x-app-layout>
