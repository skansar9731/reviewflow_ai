<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        @page {
            margin: 24px 28px;
        }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11px;
            color: #0f172a;
            line-height: 1.45;
            margin: 0;
        }
        .header-table, .meta-table, .items-table, .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
        }
        .brand-title {
            font-size: 16px;
            font-weight: 700;
            color: #312e81;
            margin: 0 0 4px 0;
        }
        .doc-title {
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
            text-align: right;
            margin: 0 0 4px 0;
        }
        .muted {
            color: #475569;
            font-size: 10px;
        }
        .wrap {
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .divider {
            border-top: 2px solid #4f46e5;
            margin: 12px 0 14px 0;
        }
        .box {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 10px 12px;
            vertical-align: top;
        }
        .box-title {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #475569;
            margin: 0 0 5px 0;
        }
        .items-table {
            margin-top: 16px;
        }
        .items-table th {
            background: #eef2ff;
            color: #1e1b4b;
            font-size: 10px;
            font-weight: 700;
            text-align: left;
            padding: 8px 8px;
            border: 1px solid #cbd5e1;
        }
        .items-table td {
            padding: 8px 8px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        .text-right {
            text-align: right !important;
        }
        .totals-wrap {
            margin-top: 14px;
            width: 100%;
        }
        .totals-table {
            width: 48%;
            margin-left: 52%;
        }
        .totals-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #e2e8f0;
        }
        .totals-grand td {
            font-size: 12px;
            font-weight: 700;
            background: #f1f5f9;
            border-top: 1.5px solid #0f172a;
            border-bottom: 1.5px solid #0f172a;
        }
        .words-box {
            margin-top: 14px;
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            font-size: 10px;
        }
        .footer {
            margin-top: 24px;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
            font-size: 9.5px;
            color: #475569;
        }
        .badge {
            display: inline-block;
            padding: 2px 7px;
            font-size: 9px;
            font-weight: 700;
            border-radius: 4px;
            background: #e0e7ff;
            color: #3730a3;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    @php
        $symbol = strtoupper((string) $invoice->currency) === 'INR' ? '₹' : strtoupper((string) $invoice->currency) . ' ';
        $plan = $invoice->subscription?->plan ?? $invoice->items->first()?->plan;
        $showIgst = (float) $invoice->igst_amount > 0;
        $showCgstSgst = ! $showIgst && ((float) $invoice->cgst_amount > 0 || (float) $invoice->sgst_amount > 0);
    @endphp

    <table class="header-table">
        <tr>
            <td style="width: 58%;" class="wrap">
                <p class="brand-title">{{ $invoice->supplier_trade_name ?: 'GSM DIGITAL SOLUTIONS' }}</p>
                <div><strong>{{ $invoice->supplier_legal_name }}</strong></div>
                @if ($invoice->supplier_gstin)
                    <div class="muted">GSTIN: <strong>{{ $invoice->supplier_gstin }}</strong></div>
                @endif
                @if ($invoice->supplier_address)
                    <div class="muted">{{ $invoice->supplier_address }}</div>
                @endif
                @if ($invoice->supplier_state || $invoice->supplier_pin_code)
                    <div class="muted">
                        {{ $invoice->supplier_state }}@if ($invoice->supplier_state_code) ({{ $invoice->supplier_state_code }})@endif
                        @if ($invoice->supplier_pin_code) — {{ $invoice->supplier_pin_code }}@endif
                    </div>
                @endif
                @if ($invoice->supplier_email || $invoice->supplier_phone)
                    <div class="muted">
                        @if ($invoice->supplier_email){{ $invoice->supplier_email }}@endif
                        @if ($invoice->supplier_email && $invoice->supplier_phone) · @endif
                        @if ($invoice->supplier_phone){{ $invoice->supplier_phone }}@endif
                    </div>
                @endif
            </td>
            <td style="width: 42%;" class="text-right">
                <p class="doc-title">{{ $invoice->total_gst_amount > 0 ? 'TAX INVOICE' : 'INVOICE' }}</p>
                <div><strong>Invoice #:</strong> {{ $invoice->invoice_number }}</div>
                <div class="muted"><strong>Invoice Date:</strong> {{ $invoice->invoice_date?->format('d M Y') }}</div>
                <div class="muted"><strong>Financial Year:</strong> {{ $invoice->financial_year }}</div>
                <div style="margin-top: 4px;">
                    <span class="badge">{{ str_replace('_', ' ', $invoice->payment_status) }}</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <table class="meta-table">
        <tr>
            <td class="box wrap" style="width: 56%;">
                <p class="box-title">Bill To</p>
                <div><strong>{{ $invoice->customer_name }}</strong></div>
                @if ($invoice->customer_gstin)
                    <div class="muted">Customer GSTIN: <strong>{{ $invoice->customer_gstin }}</strong></div>
                @endif
                @if ($invoice->customer_billing_address)
                    <div class="muted">{{ $invoice->customer_billing_address }}</div>
                @endif
                @if ($invoice->customer_state)
                    <div class="muted">
                        State: {{ $invoice->customer_state }}@if ($invoice->customer_state_code) ({{ $invoice->customer_state_code }})@endif
                    </div>
                @endif
                @if ($invoice->customer_email)
                    <div class="muted">Email: {{ $invoice->customer_email }}</div>
                @endif
            </td>
            <td style="width: 4%;"></td>
            <td class="box wrap" style="width: 40%;">
                <p class="box-title">Subscription Period</p>
                <div><strong>Plan:</strong> {{ $plan?->name ?? 'Subscription' }}</div>
                @if ($plan)
                    <div class="muted"><strong>Duration:</strong> {{ $plan->duration_months }} {{ \Illuminate\Support\Str::plural('Month', $plan->duration_months) }}</div>
                @endif
                <div class="muted"><strong>Start Date:</strong> {{ $invoice->subscription_start_date?->format('d M Y') ?? '—' }}</div>
                <div class="muted"><strong>Expiry Date:</strong> {{ $invoice->subscription_end_date?->format('d M Y') ?? '—' }}</div>
                @if ($invoice->sac_code)
                    <div class="muted"><strong>SAC Code:</strong> {{ $invoice->sac_code }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 6%;">Sr.</th>
                <th style="width: 34%;">Plan / Description</th>
                <th style="width: 12%;">Duration</th>
                <th style="width: 24%;">Subscription Period</th>
                <th style="width: 12%;" class="text-right">Plan Price</th>
                <th style="width: 12%;" class="text-right">Taxable</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($invoice->items as $idx => $item)
                @php
                    $itemPlan = $item->plan ?? $plan;
                @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="wrap">
                        <strong>{{ $itemPlan?->name ?? $item->description }}</strong>
                        @if ($itemPlan && $item->description !== $itemPlan->name)
                            <div class="muted">{{ $item->description }}</div>
                        @endif
                    </td>
                    <td>{{ $itemPlan ? $itemPlan->duration_months . ' ' . \Illuminate\Support\Str::plural('mo', $itemPlan->duration_months) : '—' }}</td>
                    <td>
                        {{ $invoice->subscription_start_date?->format('d M Y') ?? '—' }}
                        to
                        {{ $invoice->subscription_end_date?->format('d M Y') ?? '—' }}
                    </td>
                    <td class="text-right">{{ $symbol }}{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="text-right">{{ $symbol }}{{ number_format((float) $item->taxable_amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td>1</td>
                    <td>{{ $plan?->name ?? 'Subscription' }}</td>
                    <td>{{ $plan ? $plan->duration_months . ' mo' : '—' }}</td>
                    <td>{{ $invoice->subscription_start_date?->format('d M Y') ?? '—' }} to {{ $invoice->subscription_end_date?->format('d M Y') ?? '—' }}</td>
                    <td class="text-right">{{ $symbol }}{{ number_format((float) $invoice->taxable_amount, 2) }}</td>
                    <td class="text-right">{{ $symbol }}{{ number_format((float) $invoice->taxable_amount, 2) }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="totals-wrap">
        <table class="totals-table">
            <tr>
                <td>Subtotal / Taxable Amount</td>
                <td class="text-right">{{ $symbol }}{{ number_format((float) $invoice->taxable_amount, 2) }}</td>
            </tr>
            @if ((float) $invoice->discount_amount > 0)
                <tr>
                    <td>Discount</td>
                    <td class="text-right">-{{ $symbol }}{{ number_format((float) $invoice->discount_amount, 2) }}</td>
                </tr>
            @endif
            @if ($showCgstSgst)
                <tr>
                    <td>CGST @if($invoice->gst_rate)({{ number_format((float) $invoice->gst_rate / 2, 2) }}%)@endif</td>
                    <td class="text-right">{{ $symbol }}{{ number_format((float) $invoice->cgst_amount, 2) }}</td>
                </tr>
                <tr>
                    <td>SGST @if($invoice->gst_rate)({{ number_format((float) $invoice->gst_rate / 2, 2) }}%)@endif</td>
                    <td class="text-right">{{ $symbol }}{{ number_format((float) $invoice->sgst_amount, 2) }}</td>
                </tr>
            @elseif ($showIgst)
                <tr>
                    <td>IGST @if($invoice->gst_rate)({{ number_format((float) $invoice->gst_rate, 2) }}%)@endif</td>
                    <td class="text-right">{{ $symbol }}{{ number_format((float) $invoice->igst_amount, 2) }}</td>
                </tr>
            @endif
            <tr class="totals-grand">
                <td>Grand Total</td>
                <td class="text-right">{{ $symbol }}{{ number_format((float) $invoice->grand_total, 2) }}</td>
            </tr>
            <tr>
                <td>Amount Paid</td>
                <td class="text-right">{{ $symbol }}{{ number_format((float) $invoice->amount_paid, 2) }}</td>
            </tr>
            <tr>
                <td>Balance Due</td>
                <td class="text-right">{{ $symbol }}{{ number_format((float) $invoice->balance_due, 2) }}</td>
            </tr>
        </table>
    </div>

    <div class="words-box">
        <strong>Amount in Words:</strong> {{ $amountInWords }}
    </div>

    <div class="footer">
        <div><strong>Payment Status:</strong> {{ str_replace('_', ' ', ucfirst($invoice->payment_status)) }}@if ($invoice->payment_reference) · <strong>Reference:</strong> {{ $invoice->payment_reference }}@endif</div>
        @if ($invoice->notes)
            <div style="margin-top: 4px;">{{ $invoice->notes }}</div>
        @endif
        <div style="margin-top: 8px; text-align: right;">
            For <strong>{{ $invoice->supplier_legal_name }}</strong><br>
            Authorized Signatory
        </div>
    </div>
</body>
</html>
