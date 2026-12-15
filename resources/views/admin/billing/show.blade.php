<x-admin-layout :title="'Invoice ' . $invoice->invoice_number">
    @php
        $plan = $invoice->subscription?->plan ?? $invoice->items->first()?->plan;
        $symbol = strtoupper($invoice->currency) === 'INR' ? '₹' : strtoupper($invoice->currency) . ' ';
    @endphp

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <a href="{{ route('admin.billing.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                &larr; Back to Billing
            </a>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <h1 class="font-mono text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $invoice->invoice_number }}</h1>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ match($invoice->payment_status) { 'paid' => 'bg-emerald-50 text-emerald-700', 'partially_paid' => 'bg-indigo-50 text-indigo-700', 'refunded' => 'bg-slate-100 text-slate-600', default => 'bg-amber-50 text-amber-700' } }}">
                    {{ str_replace('_', ' ', ucfirst($invoice->payment_status)) }}
                </span>
            </div>
            <p class="mt-1 text-xs text-slate-500">
                Invoice Date: {{ $invoice->invoice_date?->format('M d, Y') }} · FY {{ $invoice->financial_year }} · Status: {{ ucfirst(str_replace('_', ' ', $invoice->invoice_status)) }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.billing.pdf', $invoice) }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50">
                View PDF
            </a>
            <a href="{{ route('admin.billing.download', $invoice) }}"
               class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-indigo-700">
                Download PDF
            </a>
        </div>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Supplier Snapshot</h2>
            <p class="mt-2 text-base font-bold text-slate-900">{{ $invoice->supplier_legal_name }}</p>
            @if ($invoice->supplier_trade_name)
                <p class="text-xs text-slate-500">Trade Name: {{ $invoice->supplier_trade_name }}</p>
            @endif
            <dl class="mt-3 space-y-1 text-xs text-slate-600">
                <div><span class="font-medium text-slate-700">GSTIN:</span> {{ $invoice->supplier_gstin ?: 'N/A' }}</div>
                <div><span class="font-medium text-slate-700">Address:</span> {{ $invoice->supplier_address ?: 'N/A' }}</div>
                <div><span class="font-medium text-slate-700">State:</span> {{ $invoice->supplier_state ?: 'N/A' }} ({{ $invoice->supplier_state_code ?: '—' }})</div>
                <div><span class="font-medium text-slate-700">Email / Phone:</span> {{ $invoice->supplier_email ?: '—' }} · {{ $invoice->supplier_phone ?: '—' }}</div>
            </dl>
        </section>

        <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Customer &amp; Subscription Snapshot</h2>
            <p class="mt-2 text-base font-bold text-slate-900">{{ $invoice->business?->name ?? $invoice->customer_name }}</p>
            <dl class="mt-3 space-y-1 text-xs text-slate-600">
                <div><span class="font-medium text-slate-700">Customer:</span> {{ $invoice->customer?->name ?? $invoice->customer_name }} ({{ $invoice->customer_email ?: '—' }})</div>
                <div><span class="font-medium text-slate-700">Customer GSTIN:</span> {{ $invoice->customer_gstin ?: 'Unregistered / Not Provided' }}</div>
                <div><span class="font-medium text-slate-700">Plan:</span> {{ $plan?->name ?? '—' }} @if ($plan) ({{ $plan->duration_months }} {{ Str::plural('month', $plan->duration_months) }}) @endif</div>
                <div>
                    <span class="font-medium text-slate-700">Plan Start &rarr; Expiry:</span>
                    {{ $invoice->subscription_start_date?->format('M d, Y') ?? '—' }} &rarr; {{ $invoice->subscription_end_date?->format('M d, Y') ?? '—' }}
                </div>
            </dl>
        </section>
    </div>

    <section class="mb-6 min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
        <h2 class="text-base font-semibold text-slate-900">Line Items &amp; Tax Breakdown</h2>

        @if ($invoice->items->isEmpty())
            <p class="mt-3 text-xs text-slate-500">No line items recorded.</p>
        @else
            <div class="mt-4 space-y-2 md:hidden">
                @foreach ($invoice->items as $item)
                    <div class="rounded-xl bg-slate-50 p-3 text-xs">
                        <p class="font-semibold text-slate-900">{{ $item->description }}</p>
                        <p class="mt-1 text-slate-600">Qty: {{ $item->quantity }} · SAC: {{ $item->sac_code ?: '—' }} · GST: {{ $item->gst_rate !== null ? $item->gst_rate . '%' : '—' }}</p>
                        <p class="mt-1 font-semibold text-slate-900">Total: {{ $symbol }}{{ number_format((float) $item->line_total, 2) }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5">Description</th>
                            <th class="px-3 py-2.5">SAC</th>
                            <th class="px-3 py-2.5 text-right">Qty</th>
                            <th class="px-3 py-2.5 text-right">Taxable</th>
                            <th class="px-3 py-2.5 text-right">CGST</th>
                            <th class="px-3 py-2.5 text-right">SGST</th>
                            <th class="px-3 py-2.5 text-right">IGST</th>
                            <th class="px-3 py-2.5 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($invoice->items as $item)
                            <tr>
                                <td class="px-3 py-2.5 font-medium text-slate-900">{{ $item->description }}</td>
                                <td class="px-3 py-2.5 text-slate-600">{{ $item->sac_code ?: '—' }}</td>
                                <td class="px-3 py-2.5 text-right text-slate-700">{{ $item->quantity }}</td>
                                <td class="px-3 py-2.5 text-right text-slate-700">{{ $symbol }}{{ number_format((float) $item->taxable_amount, 2) }}</td>
                                <td class="px-3 py-2.5 text-right text-slate-700">{{ $symbol }}{{ number_format((float) $item->cgst_amount, 2) }}</td>
                                <td class="px-3 py-2.5 text-right text-slate-700">{{ $symbol }}{{ number_format((float) $item->sgst_amount, 2) }}</td>
                                <td class="px-3 py-2.5 text-right text-slate-700">{{ $symbol }}{{ number_format((float) $item->igst_amount, 2) }}</td>
                                <td class="px-3 py-2.5 text-right font-semibold text-slate-900">{{ $symbol }}{{ number_format((float) $item->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="mt-5 grid gap-2 border-t border-slate-100 pt-4 text-xs sm:ml-auto sm:max-w-xs">
            <div class="flex justify-between"><span class="text-slate-500">Taxable Amount</span><span class="font-medium text-slate-800">{{ $symbol }}{{ number_format((float) $invoice->taxable_amount, 2) }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Total GST</span><span class="font-medium text-slate-800">{{ $symbol }}{{ number_format((float) $invoice->total_gst_amount, 2) }}</span></div>
            <div class="flex justify-between text-sm font-bold text-slate-900"><span>Grand Total</span><span>{{ $symbol }}{{ number_format((float) $invoice->grand_total, 2) }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Amount Paid</span><span class="font-semibold text-emerald-700">{{ $symbol }}{{ number_format((float) $invoice->amount_paid, 2) }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Balance Due</span><span class="font-semibold text-amber-700">{{ $symbol }}{{ number_format((float) $invoice->balance_due, 2) }}</span></div>
        </div>
    </section>

    <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
        <h2 class="text-base font-semibold text-slate-900">Linked Payments</h2>
        @if ($invoice->payments->isEmpty())
            <p class="mt-2 text-xs text-slate-500">No linked payment records yet.</p>
        @else
            <div class="mt-3 space-y-2 text-xs">
                @foreach ($invoice->payments as $pay)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 p-3">
                        <span class="font-semibold text-slate-900">{{ $pay->formattedAmount() }} · {{ $pay->methodLabel() }}</span>
                        <span class="text-slate-600">{{ ucfirst($pay->payment_status) }} · Ref: {{ $pay->reference_id ?: ($pay->gateway_payment_id ?: 'N/A') }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-admin-layout>
