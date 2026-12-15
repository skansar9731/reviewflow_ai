<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSubscriptionPlanController extends Controller
{
    public function index(): View
    {
        $plans = SubscriptionPlan::query()
            ->withCount('subscriptions')
            ->orderBy('sort_order')
            ->orderBy('duration_months')
            ->get();

        return view('admin.plans.index', [
            'plans' => $plans,
        ]);
    }

    public function update(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:36'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'currency' => ['required', 'string', 'max:10'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $plan->update([
            'name' => trim($validated['name']),
            'duration_months' => (int) $validated['duration_months'],
            'price' => round((float) $validated['price'], 2),
            'currency' => strtoupper(trim($validated['currency'])),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', $plan->is_active),
        ]);

        return redirect()
            ->route('admin.plans.index')
            ->with('status', "{$plan->name} plan updated.");
    }

    public function toggle(SubscriptionPlan $plan): RedirectResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        $state = $plan->is_active ? 'enabled' : 'disabled';

        return redirect()
            ->route('admin.plans.index')
            ->with('status', "{$plan->name} plan {$state}.");
    }
}
