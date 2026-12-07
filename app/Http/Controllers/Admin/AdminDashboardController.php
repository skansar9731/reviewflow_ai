<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use App\Services\Analytics\FunnelAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request, FunnelAnalyticsService $analytics): View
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

        return view('admin.dashboard', [
            'totalBusinesses' => $totalBusinesses,
            'activeBusinesses' => $activeBusinesses,
            'inactiveBusinesses' => $inactiveBusinesses,
            'totalCustomers' => $totalCustomers,
            'recentBusinesses' => $recentBusinesses,
            'analytics' => $analytics->platformSummary($request->query('range')),
        ]);
    }
}
