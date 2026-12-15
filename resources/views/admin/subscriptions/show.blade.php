<x-admin-layout :title="($subscription->business?->name ?? 'Business') . ' Subscription'">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                {{ $subscription->business?->name }} — Subscription #{{ $subscription->id }}
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Owner: {{ $subscription->business?->owner?->name }} ({{ $subscription->business?->owner?->email }})
            </p>
        </div>
        <a href="{{ route('admin.subscriptions.index') }}"
           class="inline-flex w-full shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50 sm:w-auto">
            &larr; All Subscriptions
        </a>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 sm:grid-cols-4 sm:gap-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Plan</p>
            <p class="mt-1 text-lg font-bold text-slate-900">{{ $subscription->plan?->name }}</p>
            <p class="text-xs text-slate-500">{{ $subscription->formattedAmount() }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Status</p>
            <p class="mt-1 text-lg font-bold text-slate-900">{{ $subscription->statusLabel() }}</p>
            <p class="text-xs text-slate-500">Payment: {{ ucfirst($subscription->payment_status) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Start &rarr; Expiry</p>
            <p class="mt-1 text-sm font-bold text-slate-900">{{ $subscription->starts_at?->format('M d, Y') }}</p>
            <p class="text-xs text-slate-500">to {{ $subscription->expires_at?->format('M d, Y') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Days Remaining</p>
            <p class="mt-1 text-2xl font-bold text-indigo-700">{{ $subscription->daysRemaining() }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        {{-- Mark Manual Payment Received --}}
        <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Record Manual Payment</h2>
            <p class="mt-0.5 text-xs text-slate-500">Only Super Admin may record manual payments and activate pending subscriptions.</p>

            <form method="POST" action="{{ route('admin.subscriptions.payment', $subscription) }}" class="mt-4 space-y-3">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Amount</label>
                        <input type="number" name="amount" step="0.01" min="0.01" value="{{ $subscription->amount }}" required
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Method</label>
                        <select name="payment_method" required class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach ($manualMethods as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Payment Date</label>
                        <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Reference / Transaction ID</label>
                        <input type="text" name="reference_id" placeholder="UTR / Receipt #"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700">Notes</label>
                    <input type="text" name="notes" placeholder="Optional note"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit"
                        class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                    Mark Manual Payment Received
                </button>
            </form>
        </section>

        {{-- Renew / Extend / Change Plan / Cancel --}}
        <div class="space-y-4">
            <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <h2 class="text-base font-semibold text-slate-900">Renew Subscription</h2>
                <p class="mt-0.5 text-xs text-slate-500">Preserves remaining days if active, or starts today if expired.</p>
                <form method="POST" action="{{ route('admin.subscriptions.renew', $subscription) }}" class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @csrf
                    <select name="plan_id" required class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($plans as $p)
                            <option value="{{ $p->id }}" @selected($p->id === $subscription->plan_id)>{{ $p->name }} ({{ $p->formattedPrice() }})</option>
                        @endforeach
                    </select>
                    <select name="payment_method" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($manualMethods as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                        <input type="checkbox" name="mark_as_paid" value="1" class="rounded border-slate-300 text-indigo-600">
                        Mark renewal paid immediately
                    </label>
                    <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                        Renew Subscription
                    </button>
                </form>
            </section>

            <div class="grid gap-4 sm:grid-cols-2">
                <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <h3 class="text-sm font-semibold text-slate-900">Extend Validity</h3>
                    <form method="POST" action="{{ route('admin.subscriptions.extend', $subscription) }}" class="mt-2 space-y-2">
                        @csrf
                        <input type="number" name="days" min="1" max="365" value="7" required
                               class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" placeholder="Days">
                        <button type="submit" class="w-full rounded-xl border border-slate-200 bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                            Extend Days
                        </button>
                    </form>
                </section>

                <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <h3 class="text-sm font-semibold text-slate-900">Change Plan</h3>
                    <form method="POST" action="{{ route('admin.subscriptions.change-plan', $subscription) }}" class="mt-2 space-y-2">
                        @csrf
                        <select name="plan_id" required class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach ($plans as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="w-full rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                            Change Plan
                        </button>
                    </form>
                </section>
            </div>

            @if ($subscription->subscription_status !== \App\Models\BusinessSubscription::STATUS_CANCELLED)
                <section class="min-w-0 rounded-2xl border border-rose-200/70 bg-white p-4 shadow-xs">
                    <form method="POST" action="{{ route('admin.subscriptions.cancel', $subscription) }}" class="flex flex-col gap-2 sm:flex-row">
                        @csrf
                        <input type="text" name="reason" placeholder="Cancellation reason (optional)"
                               class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700">
                            Cancel Subscription
                        </button>
                    </form>
                </section>
            @endif
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Payment History</h2>
            @if ($businessPayments->isEmpty())
                <p class="mt-3 text-xs text-slate-500">No payments recorded yet.</p>
            @else
                <div class="mt-3 space-y-2.5">
                    @foreach ($businessPayments as $pay)
                        <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900">{{ $pay->formattedAmount() }} · {{ $pay->methodLabel() }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $pay->payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ ucfirst($pay->payment_status) }}
                                </span>
                            </div>
                            <p class="mt-1 text-slate-500">
                                Date: {{ $pay->payment_date?->format('M d, Y') ?? 'Pending' }} · Ref: {{ $pay->reference_id ?: ($pay->gateway_payment_id ?: 'N/A') }}
                                @if ($pay->recordedBy) · Recorded by {{ $pay->recordedBy->name }} @endif
                            </p>
                            @if ($pay->invoice_id)
                                <div class="mt-2">
                                    <a href="{{ route('admin.billing.show', $pay->invoice_id) }}"
                                       class="inline-flex rounded-lg bg-indigo-50 px-2.5 py-1 text-[11px] font-semibold text-indigo-700 hover:bg-indigo-100">
                                        View Invoice
                                    </a>
                                </div>
                            @elseif ($pay->payment_status === 'paid')
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                    @if ($pay->invoice_generation_error)
                                        <span class="text-[11px] text-rose-600">{{ $pay->invoice_generation_error }}</span>
                                    @endif
                                    <form method="POST" action="{{ route('admin.subscriptions.payment.retry-invoice', $pay) }}">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-lg bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-900 hover:bg-amber-200">
                                            Retry Invoice Generation
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Subscription History &amp; Activity Logs</h2>
            <div class="mt-3 space-y-2">
                @foreach ($businessSubscriptions as $hist)
                    <a href="{{ route('admin.subscriptions.show', $hist) }}"
                       class="block rounded-xl border p-3 text-xs transition {{ $hist->id === $subscription->id ? 'border-indigo-300 bg-indigo-50/50' : 'border-slate-100 bg-slate-50/60 hover:bg-slate-100/70' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-900">#{{ $hist->id }} · {{ $hist->plan?->name }}</span>
                            <span class="font-medium text-slate-700">{{ $hist->statusLabel() }}</span>
                        </div>
                        <p class="mt-0.5 text-slate-500">{{ $hist->starts_at?->format('M d, Y') }} &rarr; {{ $hist->expires_at?->format('M d, Y') }}</p>
                    </a>
                @endforeach
            </div>

            @if ($subscription->logs->isNotEmpty())
                <h3 class="mt-5 text-xs font-semibold uppercase tracking-wider text-slate-500">Activity Log</h3>
                <ul class="mt-2 space-y-1.5 text-xs text-slate-600">
                    @foreach ($subscription->logs as $log)
                        <li class="rounded-lg bg-slate-50 px-3 py-2">
                            <span class="font-medium text-slate-800">{{ $log->description }}</span>
                            <span class="block text-[11px] text-slate-400">{{ $log->created_at?->format('M d, Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-admin-layout>
