<?php

namespace App\Http\Middleware;

use App\Models\Business;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $business = $request->route('business');

        if ($business instanceof Business) {
            // Let BusinessPolicy return 403 Forbidden for outsiders without leaking subscription state.
            if (! $business->hasMember($user)) {
                return $next($request);
            }

            if (! $business->hasActiveSubscription()) {
                return redirect()
                    ->route('subscription.index', ['business' => $business->getKey()])
                    ->with('error', 'An active paid subscription is required to access business management features.');
            }

            return $next($request);
        }

        if ($request->routeIs('businesses.create', 'businesses.store') && ! $user->ownedBusinesses()->exists()) {
            return $next($request);
        }

        if (! $user->hasActiveSubscription()) {
            return redirect()
                ->route('subscription.index')
                ->with('error', 'Please subscribe to an active plan to create or manage businesses.');
        }

        return $next($request);
    }
}
