<?php

namespace App\Services;

use App\Models\Business;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AdminProvisioningService
{
    public function __construct(private readonly BusinessOnboardingService $onboardingService)
    {
    }

    /**
     * Atomically provision a customer account (if new) and their business + settings.
     *
     * @param  array<string, mixed>  $data
     * @return array{business: Business, customer: User, customer_created: bool, setup_link: ?string}
     */
    public function provision(array $data, ?UploadedFile $logo = null): array
    {
        return DB::transaction(function () use ($data, $logo): array {
            $email = mb_strtolower(trim((string) $data['customer_email']));
            $customer = User::where('email', $email)->first();
            $customerCreated = false;

            if ($customer === null) {
                $customer = User::create([
                    'name' => trim((string) $data['customer_name']),
                    'email' => $email,
                    'password' => Hash::make(Str::random(32)),
                ]);
                $customerCreated = true;
            }

            $business = $this->onboardingService->createForUser($customer, [
                'name' => $data['business_name'],
                'slug' => $data['slug'] ?? null,
                'category' => $data['category'],
                'description' => $data['description'] ?? null,
                'website' => $data['website'] ?? null,
                'google_review_url' => $data['google_review_url'] ?? null,
            ], $logo);

            if (($data['status'] ?? Business::STATUS_ACTIVE) === Business::STATUS_INACTIVE) {
                $business->update(['status' => Business::STATUS_INACTIVE]);
            }

            $business->setting->update([
                'primary_color' => $data['primary_color'] ?? null,
                'welcome_heading' => $data['welcome_heading'] ?? null,
                'welcome_subheading' => $data['welcome_subheading'] ?? null,
                'default_tone' => $data['default_tone'] ?? 'friendly',
                'is_public_page_enabled' => (bool) ($data['is_public_page_enabled'] ?? true),
            ]);

            $setupLink = $customerCreated
                ? route('password.reset', [
                    'token' => Password::broker()->createToken($customer),
                    'email' => $customer->email,
                ])
                : null;

            return [
                'business' => $business->fresh(['owner', 'setting']),
                'customer' => $customer,
                'customer_created' => $customerCreated,
                'setup_link' => $setupLink,
            ];
        });
    }
}

