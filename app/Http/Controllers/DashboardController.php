<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\Analytics\FunnelAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, FunnelAnalyticsService $analytics): View
    {
        $user = $request->user();

        $businesses = Business::query()
            ->where(function ($query) use ($user): void {
                $query->where('owner_id', $user->getKey())
                    ->orWhereHas('users', fn ($q) => $q->where('users.id', $user->getKey()));
            })
            ->with([
                'setting',
                'owner',
                'latestSubscription.plan',
                'subscriptions.plan',
                'subscriptionPayments.plan',
            ])
            ->latest()
            ->get();

        $summary = $analytics->summaryForBusinesses($businesses->pluck('id')->all(), '30d');

        return view('dashboard', [
            'user' => $user,
            'businesses' => $businesses,
            'analyticsSummary' => $summary,
        ]);
    }
}
