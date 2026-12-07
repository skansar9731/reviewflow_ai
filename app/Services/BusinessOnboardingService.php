<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessSetting;
use App\Models\BusinessUser;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class BusinessOnboardingService
{
    /**
     * Create a new business tenant, attach its owner membership,
     * and initialize its default settings atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public function createForUser(User $user, array $data, ?UploadedFile $logo = null): Business
    {
        $logoPath = null;

        if ($logo !== null) {
            $storedPath = Storage::disk('public')->putFile('business-logos', $logo);
            if ($storedPath === false) {
                throw new \RuntimeException('Failed to store the uploaded business logo.');
            }
            $logoPath = $storedPath;
        }

        try {
            return DB::transaction(function () use ($user, $data, $logoPath): Business {
                $slugSource = ! empty($data['slug']) ? (string) $data['slug'] : (string) $data['name'];

                $business = Business::create([
                    'owner_id' => $user->getKey(),
                    'name' => $data['name'],
                    'slug' => $this->generateUniqueSlug($slugSource),
                    'category' => $data['category'],
                    'description' => $data['description'] ?? null,
                    'logo_path' => $logoPath,
                    'website' => $data['website'] ?? null,
                    'google_review_url' => $data['google_review_url'] ?? null,
                    'status' => Business::STATUS_ACTIVE,
                ]);

                $business->users()->attach($user->getKey(), [
                    'role' => BusinessUser::ROLE_OWNER,
                ]);

                BusinessSetting::create([
                    'business_id' => $business->getKey(),
                    'default_tone' => 'friendly',
                    'is_public_page_enabled' => true,
                ]);

                return $business->load('setting');
            });
        } catch (Throwable $exception) {
            if ($logoPath !== null) {
                Storage::disk('public')->delete($logoPath);
            }

            throw $exception;
        }
    }

    public function generateUniqueSlug(string $value): string
    {
        $base = Str::slug($value);
        if ($base === '') {
            $base = 'business';
        }

        $slug = $base;
        $counter = 2;

        while (Business::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
