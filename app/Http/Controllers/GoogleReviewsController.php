<?php

namespace App\Http\Controllers;

use App\Jobs\SyncGoogleReviewsJob;
use App\Models\Business;
use App\Models\GoogleBusinessLocation;
use App\Models\GoogleReview;
use App\Models\User;
use App\Services\Google\GoogleBusinessProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoogleReviewsController extends Controller
{
    public function index(Request $request, GoogleBusinessProfileService $profileService): View
    {
        $user = $request->user();

        $businesses = Business::query()
            ->where(function ($query) use ($user): void {
                $query->where('owner_id', $user->getKey())
                    ->orWhereHas('users', fn ($q) => $q->where('users.id', $user->getKey()));
            })
            ->with(['googleConnection', 'googleLocations'])
            ->orderBy('name')
            ->get();

        $selectedBusinessId = (int) $request->query('business', $businesses->first()?->getKey() ?? 0);
        $selectedBusiness = $businesses->firstWhere('id', $selectedBusinessId) ?? $businesses->first();

        if ($selectedBusiness && ! $selectedBusiness->hasMember($user)) {
            abort(403, 'Unauthorized.');
        }

        $connection = $selectedBusiness?->googleConnection;
        $locations = $selectedBusiness?->googleLocations ?? collect();
        $selectedLocation = $locations->firstWhere('is_selected', true);

        $reviews = collect();
        $totalReviews = 0;
        $averageRating = null;

        if ($selectedBusiness) {
            $reviewQuery = GoogleReview::query()
                ->where('business_id', $selectedBusiness->getKey());

            if ($selectedLocation) {
                $reviewQuery->where('google_business_location_id', $selectedLocation->getKey());
            }

            $totalReviews = (clone $reviewQuery)->count();
            $avg = $totalReviews > 0 ? (clone $reviewQuery)->avg('star_rating') : null;
            $averageRating = $avg !== null ? round((float) $avg, 1) : null;

            $reviews = $reviewQuery
                ->with('reply')
                ->latest('google_created_at')
                ->latest('id')
                ->paginate(10)
                ->withQueryString();
        }

        return view('google-reviews.index', [
            'businesses' => $businesses,
            'selectedBusiness' => $selectedBusiness,
            'connection' => $connection,
            'locations' => $locations,
            'selectedLocation' => $selectedLocation,
            'reviews' => $reviews,
            'totalReviews' => $totalReviews,
            'averageRating' => $averageRating,
            'googleConfigured' => $profileService->isConfigured(),
        ]);
    }

    public function connect(
        Request $request,
        Business $business,
        GoogleBusinessProfileService $profileService,
    ): RedirectResponse {
        $this->authorizeBusiness($request->user(), $business);

        if (! $profileService->isConfigured()) {
            return redirect()
                ->route('google-reviews.index', ['business' => $business->getKey()])
                ->with('error', 'Google Business Profile API credentials are not configured yet.');
        }

        $auth = $profileService->createAuthorizationRequest($business, $request->user());

        $request->session()->put('google_oauth_state', [
            'state' => $auth['state'],
            'business_id' => $business->getKey(),
            'user_id' => $request->user()->getKey(),
        ]);

        return redirect()->away($auth['url']);
    }

    public function callback(Request $request, GoogleBusinessProfileService $profileService): RedirectResponse
    {
        $sessionState = $request->session()->pull('google_oauth_state');
        $returnedState = (string) $request->query('state', '');

        if (! is_array($sessionState)
            || ! hash_equals((string) ($sessionState['state'] ?? ''), $returnedState)
            || (int) ($sessionState['user_id'] ?? 0) !== (int) $request->user()->getKey()) {
            return redirect()
                ->route('google-reviews.index')
                ->with('error', 'Invalid or expired Google OAuth state. Please try connecting again.');
        }

        $business = Business::findOrFail((int) $sessionState['business_id']);
        $this->authorizeBusiness($request->user(), $business);

        if ($request->filled('error')) {
            return redirect()
                ->route('google-reviews.index', ['business' => $business->getKey()])
                ->with('error', 'Google authorization was denied or cancelled.');
        }

        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return redirect()
                ->route('google-reviews.index', ['business' => $business->getKey()])
                ->with('error', 'Google did not return an authorization code.');
        }

        try {
            $connection = $profileService->handleCallback($business, $request->user(), $code);
        } catch (\Throwable $e) {
            return redirect()
                ->route('google-reviews.index', ['business' => $business->getKey()])
                ->with('error', $e->getMessage());
        }

        $locationCount = $connection->locations->count();
        $message = $locationCount > 0
            ? "Google Business Profile connected ({$locationCount} location(s) found)."
            : 'Google Business Profile connected, but no business locations were found.';

        return redirect()
            ->route('google-reviews.index', ['business' => $business->getKey()])
            ->with('status', $message);
    }

    public function selectLocation(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeBusiness($request->user(), $business);

        $validated = $request->validate([
            'location_id' => ['required', 'integer'],
        ]);

        // Prevent IDOR: location must belong strictly to this business.
        $location = GoogleBusinessLocation::query()
            ->where('business_id', $business->getKey())
            ->whereKey((int) $validated['location_id'])
            ->firstOrFail();

        GoogleBusinessLocation::query()
            ->where('business_id', $business->getKey())
            ->update(['is_selected' => false]);

        $location->update(['is_selected' => true]);

        return redirect()
            ->route('google-reviews.index', ['business' => $business->getKey()])
            ->with('status', "Selected location: {$location->location_title}.");
    }

    public function sync(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeBusiness($request->user(), $business);

        $location = GoogleBusinessLocation::query()
            ->where('business_id', $business->getKey())
            ->where('is_selected', true)
            ->first();

        if (! $location) {
            return redirect()
                ->route('google-reviews.index', ['business' => $business->getKey()])
                ->with('error', 'Please select a Google Business location before syncing reviews.');
        }

        try {
            SyncGoogleReviewsJob::dispatch($location->getKey());
        } catch (\Throwable $e) {
            return redirect()
                ->route('google-reviews.index', ['business' => $business->getKey()])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('google-reviews.index', ['business' => $business->getKey()])
            ->with('status', 'Google reviews synchronization completed.');
    }

    public function disconnect(
        Request $request,
        Business $business,
        GoogleBusinessProfileService $profileService,
    ): RedirectResponse {
        $this->authorizeBusiness($request->user(), $business);

        $connection = $business->googleConnection;
        if ($connection) {
            $profileService->disconnect($connection);
        }

        return redirect()
            ->route('google-reviews.index', ['business' => $business->getKey()])
            ->with('status', 'Google Business Profile disconnected.');
    }

    private function authorizeBusiness(User $user, Business $business): void
    {
        if (! $business->hasMember($user)) {
            abort(403, 'Unauthorized.');
        }
    }
}
