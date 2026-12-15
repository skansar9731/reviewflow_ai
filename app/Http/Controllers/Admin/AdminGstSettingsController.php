<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePlatformGstSettingsRequest;
use App\Models\PlatformGstSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminGstSettingsController extends Controller
{
    public function edit(): View
    {
        $setting = PlatformGstSetting::current();

        return view('admin.settings.business-gst', [
            'setting' => $setting,
            'states' => PlatformGstSetting::INDIAN_STATES,
            'resetPolicies' => PlatformGstSetting::RESET_POLICIES,
            'taxTreatments' => PlatformGstSetting::TAX_TREATMENTS,
        ]);
    }

    public function update(UpdatePlatformGstSettingsRequest $request): RedirectResponse
    {
        $existing = PlatformGstSetting::query()->latest('id')->first();
        $data = [
            ...$request->validated(),
            'updated_by' => $request->user()->getKey(),
        ];

        if ($existing) {
            $existing->update($data);
        } else {
            PlatformGstSetting::create($data);
        }

        return redirect()
            ->route('admin.settings.gst.edit')
            ->with('status', 'Business GST & Invoice configuration saved successfully.');
    }
}
