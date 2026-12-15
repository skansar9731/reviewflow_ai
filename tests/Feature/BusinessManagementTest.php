<?php

use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('dashboard shows empty state when user has no businesses', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('No businesses yet')
        ->assertSee($user->name);
});

test('user can create business with unique slug, owner membership, default settings, and logo upload', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    grantUserSubscription($user);

    $logo = UploadedFile::fake()->image('my-unsafe-logo-name.png', 200, 200);

    $response = $this->actingAs($user)->post('/businesses', [
        'name' => 'Bluebell Plastic Industries',
        'category' => 'Manufacturing',
        'description' => 'Precision plastic molding.',
        'website' => 'https://bluebell.example.com',
        'google_review_url' => 'https://g.page/r/bluebell/review',
        'logo' => $logo,
    ]);

    $business = Business::where('slug', 'bluebell-plastic-industries')->first();

    expect($business)->not->toBeNull()
        ->and($business->owner_id)->toBe($user->id)
        ->and($business->status)->toBe(Business::STATUS_ACTIVE)
        ->and($business->setting)->not->toBeNull()
        ->and($business->setting->default_tone)->toBe('friendly')
        ->and($business->setting->is_public_page_enabled)->toBeTrue()
        ->and($business->logo_path)->not->toBeNull()
        ->and($business->logo_path)->not->toContain('my-unsafe-logo-name');

    Storage::disk('public')->assertExists($business->logo_path);

    $pivot = $business->users()->whereKey($user->id)->first()?->pivot;
    expect($pivot?->role)->toBe(BusinessUser::ROLE_OWNER);

    $response->assertRedirect(route('subscription.index', ['business' => $business->id]));

    // Creating another business with the same name generates a unique slug variation
    $this->actingAs($user)->post('/businesses', [
        'name' => 'Bluebell Plastic Industries',
        'category' => 'Manufacturing',
    ])->assertRedirect();

    expect(Business::where('slug', 'bluebell-plastic-industries-2')->exists())->toBeTrue();
});

test('user can specify custom category when Other is selected', function () {
    $user = User::factory()->create();
    grantUserSubscription($user);

    $this->actingAs($user)->post('/businesses', [
        'name' => 'Paws & Claws',
        'category' => 'Other',
        'custom_category' => 'Pet Grooming',
    ])->assertRedirect();

    $business = Business::where('slug', 'paws-claws')->first();
    expect($business?->category)->toBe('Pet Grooming');
});

test('owner can update business profile and settings', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Apex Dental',
        'category' => 'Healthcare / Clinic',
    ]);

    $business = Business::where('slug', 'apex-dental')->firstOrFail();
    subscribeBusiness($business, $owner);

    $this->actingAs($owner)
        ->put(route('businesses.update', $business), [
            'name' => 'Apex Dental Studio',
            'slug' => 'apex-dental-studio',
            'category' => 'Healthcare / Clinic',
            'description' => 'Modern dental care.',
            'website' => 'https://apexdental.example.com',
            'google_review_url' => 'https://g.page/r/apex/review',
            'status' => Business::STATUS_INACTIVE,
        ])
        ->assertRedirect(route('businesses.show', $business));

    $business->refresh();
    expect($business->name)->toBe('Apex Dental Studio')
        ->and($business->slug)->toBe('apex-dental-studio')
        ->and($business->status)->toBe(Business::STATUS_INACTIVE);

    $this->actingAs($owner)
        ->patch(route('businesses.settings.update', $business), [
            'default_tone' => 'professional',
            'primary_color' => '#4F46E5',
            'accent_color' => '#7C3AED',
            'welcome_heading' => 'Tell us about your visit',
            'is_public_page_enabled' => '1',
        ])
        ->assertRedirect(route('businesses.edit', $business));

    $business->setting->refresh();
    expect($business->setting->default_tone)->toBe('professional')
        ->and($business->setting->primary_color)->toBe('#4F46E5')
        ->and($business->setting->welcome_heading)->toBe('Tell us about your visit');
});

test('unauthorized users cannot view, edit, update, or delete another users business', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Private Clinic',
        'category' => 'Healthcare / Clinic',
    ]);

    $business = Business::where('slug', 'private-clinic')->firstOrFail();
    subscribeBusiness($business, $owner);

    $this->actingAs($outsider)->get(route('businesses.show', $business))->assertForbidden();
    $this->actingAs($outsider)->get(route('businesses.edit', $business))->assertForbidden();
    $this->actingAs($outsider)->put(route('businesses.update', $business), [
        'name' => 'Hacked Name',
        'slug' => 'private-clinic',
        'category' => 'Healthcare / Clinic',
        'status' => Business::STATUS_ACTIVE,
    ])->assertForbidden();
    $this->actingAs($outsider)->patch(route('businesses.settings.update', $business), [
        'default_tone' => 'concise',
    ])->assertForbidden();
    $this->actingAs($outsider)->delete(route('businesses.destroy', $business))->assertForbidden();

    expect($business->fresh()->name)->toBe('Private Clinic');
});

test('authorized member can view and update business but cannot delete it', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Shared Salon',
        'category' => 'Beauty / Salon',
    ]);

    $business = Business::where('slug', 'shared-salon')->firstOrFail();
    subscribeBusiness($business, $owner);
    $business->users()->attach($member->id, ['role' => BusinessUser::ROLE_MEMBER]);

    $this->actingAs($member)->get(route('businesses.show', $business))->assertOk();
    $this->actingAs($member)->get(route('businesses.edit', $business))->assertOk();
    $this->actingAs($member)->delete(route('businesses.destroy', $business))->assertForbidden();

    expect(Business::find($business->id))->not->toBeNull();
});

test('small PNG and JPG logo uploads work on create and update and invalid logos show clear errors', function () {
    Storage::fake('public');
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $png = UploadedFile::fake()->image('small-logo.png', 150, 150)->size(120);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Logo Upload Biz',
        'category' => 'Retail / Shop',
        'logo' => $png,
    ])->assertRedirect();

    $business = Business::where('slug', 'logo-upload-biz')->firstOrFail();
    subscribeBusiness($business, $owner);
    $firstLogoPath = $business->logo_path;

    expect($firstLogoPath)->not->toBeNull();
    Storage::disk('public')->assertExists($firstLogoPath);

    $jpg = UploadedFile::fake()->image('updated-logo.jpg', 180, 180)->size(150);

    $this->actingAs($owner)->put(route('businesses.update', $business), [
        'name' => 'Logo Upload Biz',
        'slug' => 'logo-upload-biz',
        'category' => 'Retail / Shop',
        'status' => Business::STATUS_ACTIVE,
        'logo' => $jpg,
    ])->assertRedirect(route('businesses.show', $business));

    $business->refresh();
    expect($business->logo_path)->not->toBe($firstLogoPath);
    Storage::disk('public')->assertMissing($firstLogoPath);
    Storage::disk('public')->assertExists($business->logo_path);

    // Oversized file (> 2048 KB) returns meaningful 2 MB message
    $tooLarge = UploadedFile::fake()->image('huge.png')->size(2500);
    $this->actingAs($owner)->put(route('businesses.update', $business), [
        'name' => 'Logo Upload Biz',
        'slug' => 'logo-upload-biz',
        'category' => 'Retail / Shop',
        'status' => Business::STATUS_ACTIVE,
        'logo' => $tooLarge,
    ])->assertSessionHasErrors('logo');
    expect(session('errors')->first('logo'))->toContain('2 MB');

    // Invalid file type returns meaningful format message
    $pdf = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');
    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Invalid Logo Biz',
        'category' => 'Retail / Shop',
        'logo' => $pdf,
    ])->assertSessionHasErrors('logo');
});

