<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Services\Subscriptions\RazorpayGatewayService;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerSubscriptionController extends Controller
{
    public function index(Request $request, RazorpayGatewayService $razorpay): View
    {
        $user = $request->user();

        $businesses = Business::query()
            ->where(function ($query) use ($user): void {
                $query->where('owner_id', $user->getKey())
                    ->orWhereHas('users', fn ($q) => $q->where('users.id', $user->getKey()));
            })
            ->with([
                'latestSubscription.plan',
                'subscriptions.plan',
                'subscriptionPayments.plan',
            ])
            ->orderBy('name')
            ->get();

        $selectedBusinessId = (int) $request->query('business', $businesses->first()?->getKey() ?? 0);
        $selectedBusiness = $businesses->firstWhere('id', $selectedBusinessId) ?? $businesses->first();

        $plans = SubscriptionPlan::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('duration_months')
            ->get();

        return view('subscription.index', [
            'user' => $user,
            'businesses' => $businesses,
            'selectedBusiness' => $selectedBusiness,
            'plans' => $plans,
            'gatewayAvailable' => $razorpay->isConfigured(),
        ]);
    }

    public function checkout(
        Request $request,
        SubscriptionService $service,
        RazorpayGatewayService $razorpay,
    ): View|RedirectResponse {
        $validated = $request->validate([
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
        ]);

        $user = $request->user();
        $business = Business::findOrFail($validated['business_id']);

        if (! $business->hasMember($user) && ! $user->isSuperAdmin()) {
            abort(403);
        }

        $plan = SubscriptionPlan::query()
            ->active()
            ->findOrFail($validated['plan_id']);

        if (! $razorpay->isConfigured()) {
            return redirect()
                ->route('subscription.index', ['business' => $business->getKey()])
                ->with('error', 'Payment Gateway Unavailable. Please contact GSM DIGITAL SOLUTIONS AI for manual payment verification.');
        }

        ['subscription' => $subscription, 'payment' => $payment] = $service->initiateCustomerCheckout($business, $plan, $user);

        try {
            $order = $razorpay->createOrder($subscription, $payment);
        } catch (\Throwable $e) {
            $razorpay->markPaymentFailed($subscription, null, null, ['error' => $e->getMessage()]);

            return redirect()
                ->route('subscription.index', ['business' => $business->getKey()])
                ->with('error', 'Payment Gateway Unavailable: ' . $e->getMessage());
        }

        return view('subscription.checkout', [
            'business' => $business,
            'plan' => $plan,
            'subscription' => $subscription,
            'payment' => $payment->fresh(),
            'order' => $order,
            'user' => $user,
        ]);
    }

    public function verify(Request $request, RazorpayGatewayService $razorpay): RedirectResponse
    {
        $validated = $request->validate([
            'business_subscription_id' => ['required', 'integer', 'exists:business_subscriptions,id'],
            'razorpay_order_id' => ['required', 'string', 'max:120'],
            'razorpay_payment_id' => ['required', 'string', 'max:120'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $subscription = BusinessSubscription::with('business')->findOrFail($validated['business_subscription_id']);

        if (! $subscription->business->hasMember($user) && ! $user->isSuperAdmin()) {
            abort(403);
        }

        $orderBelongsToSubscription = SubscriptionPayment::query()
            ->where('business_subscription_id', $subscription->getKey())
            ->where('gateway_order_id', $validated['razorpay_order_id'])
            ->exists();

        if (! $orderBelongsToSubscription) {
            return redirect()
                ->route('subscription.index', ['business' => $subscription->business_id])
                ->with('error', 'Order reference does not match this subscription.');
        }

        $valid = $razorpay->verifyCheckoutSignature(
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature']
        );

        if (! $valid) {
            $razorpay->markPaymentFailed(
                $subscription,
                $validated['razorpay_order_id'],
                $validated['razorpay_payment_id'],
                ['reason' => 'Invalid checkout signature']
            );

            return redirect()
                ->route('subscription.index', ['business' => $subscription->business_id])
                ->with('error', 'Payment signature verification failed. Your subscription was not activated.');
        }

        $payment = $razorpay->activateFromVerifiedPayment(
            $subscription,
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature']
        );

        return redirect()
            ->route('subscription.status', $payment)
            ->with('status', 'Payment verified! Your subscription is now Active.');
    }

    public function fail(Request $request, RazorpayGatewayService $razorpay): RedirectResponse
    {
        $validated = $request->validate([
            'business_subscription_id' => ['required', 'integer', 'exists:business_subscriptions,id'],
            'razorpay_order_id' => ['nullable', 'string', 'max:120'],
            'razorpay_payment_id' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $subscription = BusinessSubscription::with('business')->findOrFail($validated['business_subscription_id']);

        if (! $subscription->business->hasMember($user) && ! $user->isSuperAdmin()) {
            abort(403);
        }

        $razorpay->markPaymentFailed(
            $subscription,
            $validated['razorpay_order_id'] ?? null,
            $validated['razorpay_payment_id'] ?? null,
            ['reason' => 'Customer cancelled or payment failed']
        );

        return redirect()
            ->route('subscription.index', ['business' => $subscription->business_id])
            ->with('error', 'Payment was cancelled or failed. Your subscription remains inactive.');
    }

    public function status(Request $request, SubscriptionPayment $payment): View
    {
        $user = $request->user();
        $payment->load(['business', 'subscription.plan', 'plan']);

        if (! $payment->business->hasMember($user) && ! $user->isSuperAdmin()) {
            abort(403);
        }

        return view('subscription.status', [
            'payment' => $payment,
            'subscription' => $payment->subscription,
            'business' => $payment->business,
        ]);
    }
}
