<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Services\Invoices\InvoiceGenerationService;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminSubscriptionController extends Controller
{
    public function index(Request $request, SubscriptionService $service): View
    {
        $statusFilter = trim((string) $request->query('status', ''));

        $subscriptionsQuery = BusinessSubscription::query()
            ->with(['business.owner', 'plan'])
            ->latest('id');

        if ($statusFilter !== '') {
            if ($statusFilter === 'expiring_7d') {
                $today = now()->startOfDay()->toDateString();
                $in7d = now()->startOfDay()->addDays(7)->toDateString();
                $subscriptionsQuery->where('subscription_status', BusinessSubscription::STATUS_ACTIVE)
                    ->whereDate('expires_at', '>=', $today)
                    ->whereDate('expires_at', '<=', $in7d);
            } elseif ($statusFilter === 'expired') {
                $today = now()->startOfDay()->toDateString();
                $subscriptionsQuery->where(function ($q) use ($today): void {
                    $q->where('subscription_status', BusinessSubscription::STATUS_EXPIRED)
                        ->orWhere(function ($q2) use ($today): void {
                            $q2->where('subscription_status', BusinessSubscription::STATUS_ACTIVE)
                                ->whereDate('expires_at', '<', $today);
                        });
                });
            } else {
                $subscriptionsQuery->where('subscription_status', $statusFilter);
            }
        }

        return view('admin.subscriptions.index', [
            'summary' => $service->adminSummary(),
            'subscriptions' => $subscriptionsQuery->paginate(15)->withQueryString(),
            'businesses' => Business::query()->with('owner')->orderBy('name')->get(),
            'plans' => SubscriptionPlan::query()->active()->orderBy('sort_order')->get(),
            'manualMethods' => SubscriptionPayment::MANUAL_METHODS,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function show(BusinessSubscription $subscription): View
    {
        $subscription->load([
            'business.owner',
            'plan',
            'previousSubscription.plan',
            'assignedBy',
            'payments.recordedBy',
            'logs.actor',
        ]);

        $businessSubscriptions = BusinessSubscription::query()
            ->where('business_id', $subscription->business_id)
            ->with(['plan', 'assignedBy'])
            ->latest('id')
            ->get();

        $businessPayments = SubscriptionPayment::query()
            ->where('business_id', $subscription->business_id)
            ->with(['plan', 'recordedBy'])
            ->latest('id')
            ->get();

        return view('admin.subscriptions.show', [
            'subscription' => $subscription,
            'plans' => SubscriptionPlan::query()->active()->orderBy('sort_order')->get(),
            'manualMethods' => SubscriptionPayment::MANUAL_METHODS,
            'businessSubscriptions' => $businessSubscriptions,
            'businessPayments' => $businessPayments,
        ]);
    }

    public function assign(Request $request, SubscriptionService $service): RedirectResponse
    {
        $validated = $request->validate([
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'starts_at' => ['nullable', 'date'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'mark_as_paid' => ['sometimes', 'boolean'],
            'payment_method' => ['nullable', Rule::in(array_keys(SubscriptionPayment::MANUAL_METHODS))],
            'payment_date' => ['nullable', 'date'],
            'reference_id' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $business = Business::findOrFail($validated['business_id']);
        $plan = SubscriptionPlan::findOrFail($validated['plan_id']);

        $subscription = $service->assignPlan($business, $plan, $request->user(), [
            'starts_at' => $validated['starts_at'] ?? null,
            'amount' => $validated['amount'] ?? null,
            'mark_as_paid' => $request->boolean('mark_as_paid'),
            'payment_method' => $validated['payment_method'] ?? null,
            'payment_date' => $validated['payment_date'] ?? null,
            'reference_id' => $validated['reference_id'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.subscriptions.show', $subscription)
            ->with('status', "Assigned {$plan->name} plan to {$business->name}.");
    }

    public function changePlan(
        Request $request,
        BusinessSubscription $subscription,
        SubscriptionService $service,
    ): RedirectResponse {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'mark_as_paid' => ['sometimes', 'boolean'],
            'payment_method' => ['nullable', Rule::in(array_keys(SubscriptionPayment::MANUAL_METHODS))],
            'reference_id' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $newPlan = SubscriptionPlan::findOrFail($validated['plan_id']);

        $next = $service->changePlan($subscription, $newPlan, $request->user(), [
            'mark_as_paid' => $request->boolean('mark_as_paid'),
            'payment_method' => $validated['payment_method'] ?? null,
            'reference_id' => $validated['reference_id'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.subscriptions.show', $next)
            ->with('status', "Plan changed to {$newPlan->name}.");
    }

    public function renew(
        Request $request,
        BusinessSubscription $subscription,
        SubscriptionService $service,
    ): RedirectResponse {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'mark_as_paid' => ['sometimes', 'boolean'],
            'payment_method' => ['nullable', Rule::in(array_keys(SubscriptionPayment::MANUAL_METHODS))],
            'payment_date' => ['nullable', 'date'],
            'reference_id' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['plan_id']);

        $renewed = $service->renewSubscription($subscription, $plan, $request->user(), [
            'amount' => $validated['amount'] ?? null,
            'mark_as_paid' => $request->boolean('mark_as_paid'),
            'payment_method' => $validated['payment_method'] ?? null,
            'payment_date' => $validated['payment_date'] ?? null,
            'reference_id' => $validated['reference_id'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.subscriptions.show', $renewed)
            ->with('status', "Renewed {$plan->name} subscription until {$renewed->expires_at->format('M d, Y')}.");
    }

    public function extend(
        Request $request,
        BusinessSubscription $subscription,
        SubscriptionService $service,
    ): RedirectResponse {
        $validated = $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:365'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $service->extendValidity(
            $subscription,
            (int) $validated['days'],
            $request->user(),
            $validated['notes'] ?? null,
        );

        return redirect()
            ->route('admin.subscriptions.show', $updated)
            ->with('status', "Validity extended by {$validated['days']} day(s).");
    }

    public function recordPayment(
        Request $request,
        BusinessSubscription $subscription,
        SubscriptionService $service,
    ): RedirectResponse {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'payment_method' => ['required', Rule::in(array_keys(SubscriptionPayment::MANUAL_METHODS))],
            'payment_date' => ['required', 'date'],
            'reference_id' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->recordManualPayment($subscription, $request->user(), $validated);

        return redirect()
            ->route('admin.subscriptions.show', $subscription)
            ->with('status', 'Manual payment recorded and subscription activated.');
    }

    public function cancel(
        Request $request,
        BusinessSubscription $subscription,
        SubscriptionService $service,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $service->cancelSubscription($subscription, $request->user(), $validated['reason'] ?? null);

        return redirect()
            ->route('admin.subscriptions.show', $subscription)
            ->with('status', 'Subscription cancelled.');
    }

    public function retryInvoice(
        SubscriptionPayment $payment,
        InvoiceGenerationService $invoiceService,
    ): RedirectResponse {
        if ($payment->payment_status !== SubscriptionPayment::STATUS_PAID) {
            return redirect()
                ->route('admin.subscriptions.show', $payment->business_subscription_id)
                ->with('error', 'Invoices can only be generated for verified paid payments.');
        }

        $invoice = $invoiceService->generateSafelyForPayment($payment);

        if (! $invoice) {
            return redirect()
                ->route('admin.subscriptions.show', $payment->business_subscription_id)
                ->with('error', 'Invoice generation failed: ' . ($payment->fresh()->invoice_generation_error ?? 'Check Business GST Settings.'));
        }

        return redirect()
            ->route('admin.subscriptions.show', $payment->business_subscription_id)
            ->with('status', "Invoice {$invoice->invoice_number} generated successfully.");
    }
}
