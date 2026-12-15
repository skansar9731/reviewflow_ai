<?php

namespace App\Http\Controllers;

use App\Http\Requests\Business\StoreBusinessRequest;
use App\Http\Requests\Business\UpdateBusinessRequest;
use App\Models\Business;
use App\Services\Analytics\FunnelAnalyticsService;
use App\Services\BusinessOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BusinessController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('dashboard');
    }

    public function create(): View
    {
        Gate::authorize('create', Business::class);

        return view('businesses.create');
    }

    public function store(StoreBusinessRequest $request, BusinessOnboardingService $onboarding): RedirectResponse
    {
        Gate::authorize('create', Business::class);

        $business = $onboarding->createForUser(
            $request->user(),
            $request->validated(),
            $request->file('logo')
        );

        if (! $request->user()->isSuperAdmin() && ! $business->hasActiveSubscription()) {
            return redirect()
                ->route('subscription.index', ['business' => $business->getKey()])
                ->with('status', 'Business created! Choose a subscription plan below to activate and unlock all features.');
        }

        return redirect()
            ->route('businesses.show', $business)
            ->with('status', 'Business created successfully.');
    }

    public function show(Request $request, Business $business, FunnelAnalyticsService $analytics): View
    {
        Gate::authorize('view', $business);

        $business->load(['owner', 'setting', 'users']);

        return view('businesses.show', [
            'business' => $business,
            'analytics' => $analytics->summaryForBusiness($business, $request->query('range')),
        ]);
    }

    public function edit(Business $business): View
    {
        Gate::authorize('update', $business);

        $business->load('setting');

        return view('businesses.edit', [
            'business' => $business,
        ]);
    }

    public function update(UpdateBusinessRequest $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $validated = $request->validated();
        $logoPath = $business->logo_path;

        if ($request->hasFile('logo')) {
            $newLogoPath = Storage::disk('public')->putFile('business-logos', $request->file('logo'));

            if ($newLogoPath === false) {
                return back()
                    ->withInput()
                    ->withErrors(['logo' => 'Failed to store the uploaded logo. Please check storage permissions and try again.']);
            }

            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }

            $logoPath = $newLogoPath;
        } elseif ($request->boolean('remove_logo') && $logoPath) {
            Storage::disk('public')->delete($logoPath);
            $logoPath = null;
        }

        $business->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'website' => $validated['website'] ?? null,
            'google_review_url' => $validated['google_review_url'] ?? null,
            'status' => $validated['status'],
            'logo_path' => $logoPath,
        ]);

        return redirect()
            ->route('businesses.show', $business)
            ->with('status', 'Business profile updated successfully.');
    }

    public function destroy(Business $business): RedirectResponse
    {
        Gate::authorize('delete', $business);

        if ($business->logo_path) {
            Storage::disk('public')->delete($business->logo_path);
        }

        $business->delete();

        return redirect()
            ->route('dashboard')
            ->with('status', 'Business deleted successfully.');
    }
}

