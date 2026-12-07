<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProvisionedBusinessRequest;
use App\Http\Requests\Business\UpdateBusinessRequest;
use App\Models\Business;
use App\Services\AdminProvisioningService;
use App\Services\Analytics\FunnelAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminBusinessController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());

        $businesses = Business::query()
            ->with('owner')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhereHas('owner', function ($ownerQuery) use ($search): void {
                            $ownerQuery->where('email', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.businesses.index', [
            'businesses' => $businesses,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.businesses.create');
    }

    public function store(StoreProvisionedBusinessRequest $request, AdminProvisioningService $provisioning): RedirectResponse
    {
        $result = $provisioning->provision(
            $request->validated(),
            $request->file('logo')
        );

        $business = $result['business'];
        $message = $result['customer_created']
            ? 'Customer account and business provisioned successfully. Share the one-time password setup link below with the customer.'
            : 'Business provisioned and linked to the existing customer account.';

        return redirect()
            ->route('admin.businesses.show', $business)
            ->with('status', $message)
            ->with('setup_link', $result['setup_link']);
    }

    public function show(Request $request, Business $business, FunnelAnalyticsService $analytics): View
    {
        $business->load(['owner', 'setting', 'users']);

        return view('admin.businesses.show', [
            'business' => $business,
            'analytics' => $analytics->summaryForBusiness($business, $request->query('range')),
        ]);
    }

    public function edit(Business $business): View
    {
        $business->load(['owner', 'setting']);

        return view('admin.businesses.edit', [
            'business' => $business,
        ]);
    }

    public function update(UpdateBusinessRequest $request, Business $business): RedirectResponse
    {
        $validated = $request->validated();
        $logoPath = $business->logo_path;

        if ($request->hasFile('logo')) {
            $newLogoPath = Storage::disk('public')->putFile('business-logos', $request->file('logo'));

            if ($newLogoPath === false) {
                return back()
                    ->withInput()
                    ->withErrors(['logo' => 'Failed to store the uploaded logo.']);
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
            ->route('admin.businesses.show', $business)
            ->with('status', 'Business updated successfully.');
    }

    public function toggleStatus(Business $business): RedirectResponse
    {
        $newStatus = $business->status === Business::STATUS_ACTIVE
            ? Business::STATUS_INACTIVE
            : Business::STATUS_ACTIVE;

        $business->update(['status' => $newStatus]);

        return back()->with('status', "Business status updated to {$newStatus}.");
    }
}

