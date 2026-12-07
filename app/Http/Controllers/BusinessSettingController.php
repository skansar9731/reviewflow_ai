<?php

namespace App\Http\Controllers;

use App\Http\Requests\Business\UpdateBusinessSettingsRequest;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class BusinessSettingController extends Controller
{
    public function update(UpdateBusinessSettingsRequest $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $validated = $request->validated();
        $topicsText = $validated['experience_topics_text'] ?? null;
        unset($validated['experience_topics_text']);

        $validated['is_public_page_enabled'] = $request->boolean('is_public_page_enabled');

        $preferences = $business->setting?->preferences ?? [];

        if (is_string($topicsText) && trim($topicsText) !== '') {
            $topics = array_values(array_unique(array_filter(
                array_map('trim', preg_split('/\r\n|\r|\n/', $topicsText) ?: []),
                fn (string $topic) => $topic !== ''
            )));
            $preferences['experience_topics'] = array_slice($topics, 0, 15);
        } else {
            unset($preferences['experience_topics']);
        }

        $validated['preferences'] = $preferences !== [] ? $preferences : null;

        $business->setting()->updateOrCreate(
            ['business_id' => $business->getKey()],
            $validated
        );

        return redirect()
            ->route('businesses.edit', $business)
            ->with('status', 'Business settings updated successfully.');
    }
}
