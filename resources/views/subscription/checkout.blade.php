<x-app-layout title="Complete Payment">
    <div class="mx-auto max-w-lg">
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <h1 class="text-xl font-bold text-slate-900">Complete Subscription Payment</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $business->name }} — {{ $plan->name }} ({{ $plan->duration_months }} {{ Str::plural('month', $plan->duration_months) }})</p>

            <div class="mt-5 space-y-2 rounded-xl bg-slate-50 p-4 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-500">Amount</span>
                    <span class="font-bold text-slate-900">{{ $subscription->formattedAmount() }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Validity</span>
                    <span class="font-medium text-slate-800">{{ $subscription->starts_at?->format('M d, Y') }} &rarr; {{ $subscription->expires_at?->format('M d, Y') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Order Reference</span>
                    <span class="font-mono text-xs text-slate-700">{{ $order['order_id'] }}</span>
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-3">
                <button type="button" id="razorpay-pay-btn"
                        class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                    Pay {{ $subscription->formattedAmount() }} with Razorpay
                </button>
                <a href="{{ route('subscription.index', ['business' => $business->id]) }}"
                   class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Cancel &amp; Return
                </a>
            </div>
        </section>
    </div>

    <form id="razorpay-verify-form" method="POST" action="{{ route('subscription.verify') }}" class="hidden">
        @csrf
        <input type="hidden" name="business_subscription_id" value="{{ $subscription->id }}">
        <input type="hidden" name="razorpay_order_id" id="rzp_order_id" value="">
        <input type="hidden" name="razorpay_payment_id" id="rzp_payment_id" value="">
        <input type="hidden" name="razorpay_signature" id="rzp_signature" value="">
    </form>

    <form id="razorpay-fail-form" method="POST" action="{{ route('subscription.fail') }}" class="hidden">
        @csrf
        <input type="hidden" name="business_subscription_id" value="{{ $subscription->id }}">
        <input type="hidden" name="razorpay_order_id" value="{{ $order['order_id'] }}">
    </form>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        document.getElementById('razorpay-pay-btn')?.addEventListener('click', function () {
            const options = {
                key: @json($order['key_id']),
                amount: @json($order['amount_paise']),
                currency: @json($order['currency']),
                name: 'GSM DIGITAL SOLUTIONS AI',
                description: @json($plan->name . ' Subscription — ' . $business->name),
                order_id: @json($order['order_id']),
                prefill: {
                    name: @json($user->name),
                    email: @json($user->email),
                },
                handler: function (response) {
                    document.getElementById('rzp_order_id').value = response.razorpay_order_id;
                    document.getElementById('rzp_payment_id').value = response.razorpay_payment_id;
                    document.getElementById('rzp_signature').value = response.razorpay_signature;
                    document.getElementById('razorpay-verify-form').submit();
                },
                modal: {
                    ondismiss: function () {
                        document.getElementById('razorpay-fail-form').submit();
                    }
                }
            };
            const rzp = new Razorpay(options);
            rzp.on('payment.failed', function () {
                document.getElementById('razorpay-fail-form').submit();
            });
            rzp.open();
        });
    </script>
</x-app-layout>
