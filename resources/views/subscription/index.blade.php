<x-app-layout title="Subscription & Plans">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Subscription &amp; Plans</h1>
            <p class="mt-1 text-sm text-slate-600">Manage your plan, view payment status, and unlock full business management features.</p>
        </div>
        <a href="{{ route('dashboard') }}"
           class="inline-flex w-full shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50 sm:w-auto">
            &larr; Back to Dashboard
        </a>
    </div>

    @if (session('error'))
        <div role="alert" class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    @if (! $gatewayAvailable)
        <div role="status" class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <p class="font-semibold">Payment Gateway Unavailable</p>
            <p class="mt-0.5 text-xs text-amber-800">
                Online checkout is currently disabled. Please contact GSM DIGITAL SOLUTIONS AI to complete payment and activate your plan.
            </p>
        </div>
    @endif

    @if ($businesses->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-xs sm:p-10">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-bold text-slate-900">Create Your Business First</h2>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-slate-600">
                Before choosing a subscription plan, create your first business profile so your plan can be linked to it.
            </p>
            <div class="mt-6">
                <a href="{{ route('businesses.create') }}"
                   class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                    + Create Your Business
                </a>
            </div>
        </div>
    @else
        @if ($businesses->count() > 1)
            <div class="mb-6 flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-slate-500">Select Business:</span>
                @foreach ($businesses as $biz)
                    <a href="{{ route('subscription.index', ['business' => $biz->id]) }}"
                       class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $selectedBusiness && $selectedBusiness->id === $biz->id ? 'bg-indigo-600 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                        {{ $biz->name }}
                    </a>
                @endforeach
            </div>
        @endif

        @if ($selectedBusiness)
            @php
                $currentSub = $selectedBusiness->latestSubscription;
                $latestPayment = $selectedBusiness->subscriptionPayments->first();
                $previousSubs = $selectedBusiness->subscriptions->filter(fn ($s) => $currentSub && $s->id !== $currentSub->id);
            @endphp

            <section class="mb-8 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ $selectedBusiness->name }} — Current Subscription</h2>
                        <p class="text-xs text-slate-500">Server-verified subscription and payment status.</p>
                    </div>
                    @if ($currentSub)
                        @php($eff = $currentSub->effectiveStatus())
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ match($eff) { 'active' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20', 'expiring_soon' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20', 'expired' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20', 'pending' => 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-600/20', default => 'bg-slate-100 text-slate-600' } }}">
                            {{ $currentSub->statusLabel() }}
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                            No Active Subscription
                        </span>
                    @endif
                </div>

                @if ($currentSub)
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                        <div class="rounded-xl bg-slate-50 p-3 text-xs">
                            <p class="text-slate-400">Plan</p>
                            <p class="mt-0.5 font-semibold text-slate-900">{{ $currentSub->plan?->name }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 text-xs">
                            <p class="text-slate-400">Price</p>
                            <p class="mt-0.5 font-semibold text-slate-900">{{ $currentSub->formattedAmount() }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 text-xs">
                            <p class="text-slate-400">Start Date</p>
                            <p class="mt-0.5 font-semibold text-slate-900">{{ $currentSub->starts_at?->format('M d, Y') }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 text-xs">
                            <p class="text-slate-400">Expiry Date</p>
                            <p class="mt-0.5 font-semibold text-slate-900">{{ $currentSub->expires_at?->format('M d, Y') }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 text-xs">
                            <p class="text-slate-400">Days Remaining</p>
                            <p class="mt-0.5 font-bold text-indigo-700">{{ $currentSub->daysRemaining() }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 text-xs">
                            <p class="text-slate-400">Payment</p>
                            <p class="mt-0.5 font-semibold text-slate-900">{{ ucfirst($currentSub->payment_status) }}</p>
                            @if ($latestPayment?->reference_id)
                                <p class="truncate text-[11px] text-slate-500">Ref: {{ $latestPayment->reference_id }}</p>
                            @endif
                        </div>
                    </div>
                @else
                    <p class="mt-4 text-sm text-slate-600">You do not have an active subscription yet. Choose a plan below to unlock business management, QR codes, and analytics.</p>
                @endif
            </section>

            <section class="mb-8">
                <h2 class="mb-4 text-base font-semibold text-slate-900">Available Plans</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($plans as $plan)
                        <article class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-base font-bold text-slate-900">{{ $plan->name }}</h3>
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700">
                                        {{ $plan->duration_months }} {{ Str::plural('month', $plan->duration_months) }}
                                    </span>
                                </div>
                                <p class="mt-3 text-2xl font-extrabold text-slate-900">{{ $plan->formattedPrice() }}</p>
                                @if ($plan->description)
                                    <p class="mt-2 text-xs leading-relaxed text-slate-600">{{ $plan->description }}</p>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('subscription.checkout') }}" class="mt-5">
                                @csrf
                                <input type="hidden" name="business_id" value="{{ $selectedBusiness->id }}">
                                <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                <button type="submit"
                                        @disabled(! $gatewayAvailable)
                                        class="w-full rounded-xl px-4 py-2.5 text-sm font-semibold transition {{ $gatewayAvailable ? 'bg-indigo-600 text-white shadow-xs hover:bg-indigo-700' : 'cursor-not-allowed border border-slate-200 bg-slate-100 text-slate-500' }}">
                                    {{ $gatewayAvailable ? 'Select Plan & Pay' : 'Gateway Unavailable' }}
                                </button>
                            </form>
                        </article>
                    @endforeach
                </div>
            </section>

            <div class="grid gap-6 md:grid-cols-2">
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                    <h2 class="text-base font-semibold text-slate-900">Payment History</h2>
                    @if ($selectedBusiness->subscriptionPayments->isEmpty())
                        <p class="mt-3 text-xs text-slate-500">No payments recorded yet.</p>
                    @else
                        <div class="mt-3 space-y-2.5">
                            @foreach ($selectedBusiness->subscriptionPayments as $pay)
                                <div class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 p-3 text-xs">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900">{{ $pay->formattedAmount() }} · {{ $pay->methodLabel() }}</p>
                                        <p class="truncate text-slate-500">Ref: {{ $pay->reference_id ?: ($pay->gateway_order_id ?: 'N/A') }}</p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $pay->payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($pay->payment_status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                            {{ ucfirst($pay->payment_status) }}
                                        </span>
                                        <p class="mt-0.5 text-[11px] text-slate-400">{{ $pay->payment_date?->format('M d, Y') ?? $pay->created_at?->format('M d, Y') }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                    <h2 class="text-base font-semibold text-slate-900">Previous Subscriptions</h2>
                    @if ($previousSubs->isEmpty())
                        <p class="mt-3 text-xs text-slate-500">No previous subscriptions.</p>
                    @else
                        <div class="mt-3 space-y-2.5">
                            @foreach ($previousSubs as $prev)
                                <div class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 p-3 text-xs">
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $prev->plan?->name }}</p>
                                        <p class="text-slate-500">{{ $prev->starts_at?->format('M d, Y') }} &rarr; {{ $prev->expires_at?->format('M d, Y') }}</p>
                                    </div>
                                    <span class="font-medium text-slate-700">{{ $prev->statusLabel() }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>
        @endif
    @endif
</x-app-layout>
