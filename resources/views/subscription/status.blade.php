<x-app-layout title="Payment Status">
    <div class="mx-auto max-w-lg">
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h1 class="text-lg font-bold text-slate-900">Payment Status</h1>
                    <p class="text-xs text-slate-500">{{ $business->name }} · {{ $payment->plan?->name }}</p>
                </div>
                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $payment->payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($payment->payment_status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                    {{ ucfirst($payment->payment_status) }}
                </span>
            </div>

            <div class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-500">Amount</span>
                    <span class="font-semibold text-slate-900">{{ $payment->formattedAmount() }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Method</span>
                    <span class="font-medium text-slate-800">{{ $payment->methodLabel() }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Transaction Reference</span>
                    <span class="font-mono text-xs text-slate-700">{{ $payment->reference_id ?: ($payment->gateway_payment_id ?: 'N/A') }}</span>
                </div>
                @if ($subscription)
                    <div class="flex justify-between">
                        <span class="text-slate-500">Subscription Status</span>
                        <span class="font-semibold text-slate-900">{{ $subscription->statusLabel() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Validity</span>
                        <span class="font-medium text-slate-800">{{ $subscription->starts_at?->format('M d, Y') }} &rarr; {{ $subscription->expires_at?->format('M d, Y') }}</span>
                    </div>
                @endif
            </div>

            <div class="mt-6 flex flex-col gap-2 sm:flex-row">
                <a href="{{ route('dashboard') }}"
                   class="flex-1 rounded-xl bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-indigo-700">
                    Go to Dashboard
                </a>
                <a href="{{ route('subscription.index', ['business' => $business->id]) }}"
                   class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    View Subscription
                </a>
            </div>
        </section>
    </div>
</x-app-layout>
