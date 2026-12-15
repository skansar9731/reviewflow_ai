<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiProviderLog;
use App\Models\Business;
use App\Models\GoogleBusinessConnection;
use App\Models\GoogleReview;
use App\Models\GoogleReviewReply;
use App\Models\Invoice;
use App\Models\User;
use App\Services\AI\AiConfigurationService;
use App\Services\Analytics\FunnelAnalyticsService;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(
        Request $request,
        FunnelAnalyticsService $analytics,
        SubscriptionService $subscriptions,
        AiConfigurationService $aiConfig,
    ): View
    {
        $totalBusinesses = Business::count();
        $activeBusinesses = Business::where('status', Business::STATUS_ACTIVE)->count();
        $inactiveBusinesses = Business::where('status', '!=', Business::STATUS_ACTIVE)->count();
        $totalCustomers = User::whereHas('ownedBusinesses')->count();

        $recentBusinesses = Business::query()
            ->with('owner')
            ->latest()
            ->limit(5)
            ->get();

        $aiTotal7d = AiProviderLog::query()->where('created_at', '>=', now()->subDays(7))->count();
        $aiFailed7d = AiProviderLog::query()->where('created_at', '>=', now()->subDays(7))->where('success', false)->count();

        $operationalStats = [
            'ai_primary' => $aiConfig->primaryProvider(),
            'ai_calls_7d' => $aiTotal7d,
            'ai_failed_7d' => $aiFailed7d,
            'ai_failure_rate_7d' => $aiTotal7d > 0 ? round(($aiFailed7d / $aiTotal7d) * 100, 1) : 0.0,
            'google_connected' => GoogleBusinessConnection::query()
                ->where('connection_status', GoogleBusinessConnection::STATUS_CONNECTED)
                ->count(),
            'google_reviews_synced' => GoogleReview::query()->count(),
            'google_replies_published' => GoogleReviewReply::query()
                ->where('status', GoogleReviewReply::STATUS_PUBLISHED)
                ->count(),
            'invoices_total' => Invoice::query()->count(),
            'invoices_paid' => Invoice::query()
                ->where('payment_status', Invoice::PAYMENT_PAID)
                ->count(),
        ];

        return view('admin.dashboard', [
            'totalBusinesses' => $totalBusinesses,
            'activeBusinesses' => $activeBusinesses,
            'inactiveBusinesses' => $inactiveBusinesses,
            'totalCustomers' => $totalCustomers,
            'recentBusinesses' => $recentBusinesses,
            'analytics' => $analytics->platformSummary($request->query('range')),
            'subscriptionSummary' => $subscriptions->adminSummary(),
            'operationalStats' => $operationalStats,
        ]);
    }
}
