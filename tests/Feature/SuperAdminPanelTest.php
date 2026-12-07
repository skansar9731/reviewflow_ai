<?php

use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\User;
use App\Services\AdminProvisioningService;
use App\Services\BusinessOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('super admin can access admin dashboard while normal users and guests are blocked', function () {
    config(['reviewflow.super_admin_emails' => ['owner@gsmdigital.example.com']]);

    $superAdmin = User::factory()->create(['email' => 'owner@gsmdigital.example.com']);
    $customer = User::factory()->create(['email' => 'customer@example.com']);

    $this->get('/admin')->assertRedirect('/login');
    $this->actingAs($customer)->get('/admin')->assertForbidden();
    $this->actingAs($customer)->get('/admin/businesses')->assertForbidden();
    $this->actingAs($customer)->get('/admin/customers')->assertForbidden();
    $this->actingAs($customer)->get('/admin/businesses/create')->assertForbidden();

    $this->actingAs($superAdmin)->get('/admin')->assertOk()->assertSee('Platform Overview');
    $this->actingAs($superAdmin)->get('/admin/businesses')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/customers')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/businesses/create')->assertOk();
});

test('super admin can provision customer and business with setup link, ownership, and settings', function () {
    Storage::fake('public');
    config(['reviewflow.super_admin_emails' => ['admin@gsmdigital.example.com']]);
    $superAdmin = User::factory()->create(['email' => 'admin@gsmdigital.example.com']);

    $response = $this->actingAs($superAdmin)->post(route('admin.businesses.store'), [
        'customer_name' => 'Rohan Sharma',
        'customer_email' => 'rohan@client.example.com',
        'business_name' => 'Sharma Motors',
        'category' => 'Automobile / Service Center',
        'google_review_url' => 'https://g.page/r/sharma-motors/review',
        'status' => Business::STATUS_ACTIVE,
        'primary_color' => '#2563EB',
        'welcome_heading' => 'Welcome to Sharma Motors',
        'default_tone' => 'friendly',
        'is_public_page_enabled' => '1',
        'logo' => UploadedFile::fake()->image('sharma.png', 120, 120),
    ]);

    $business = Business::where('slug', 'sharma-motors')->firstOrFail();
    $customer = User::where('email', 'rohan@client.example.com')->firstOrFail();

    $response->assertRedirect(route('admin.businesses.show', $business))
        ->assertSessionHas('setup_link');

    $setupLink = session('setup_link');
    expect($setupLink)->toContain('/reset-password/')
        ->and($business->owner_id)->toBe($customer->id)
        ->and($business->setting->primary_color)->toBe('#2563EB')
        ->and($business->setting->welcome_heading)->toBe('Welcome to Sharma Motors')
        ->and($business->users()->whereKey($customer->id)->first()?->pivot->role)->toBe(BusinessUser::ROLE_OWNER);

    // Provisioning another business with the same customer email does not duplicate the user
    $this->actingAs($superAdmin)->post(route('admin.businesses.store'), [
        'customer_name' => 'Rohan Sharma',
        'customer_email' => 'rohan@client.example.com',
        'business_name' => 'Sharma Detailing',
        'category' => 'Automobile / Service Center',
        'status' => Business::STATUS_ACTIVE,
    ])->assertRedirect();

    expect(User::where('email', 'rohan@client.example.com')->count())->toBe(1);
});

test('provisioning transaction rolls back completely on failure', function () {
    $mockOnboarding = Mockery::mock(BusinessOnboardingService::class);
    $mockOnboarding->shouldReceive('createForUser')->once()->andThrow(new RuntimeException('Simulated DB error'));

    $service = new AdminProvisioningService($mockOnboarding);

    expect(fn () => $service->provision([
        'customer_name' => 'Rollback User',
        'customer_email' => 'rollback@example.com',
        'business_name' => 'Rollback Biz',
        'category' => 'Retail / Shop',
    ]))->toThrow(RuntimeException::class);

    expect(User::where('email', 'rollback@example.com')->exists())->toBeFalse()
        ->and(Business::where('name', 'Rollback Biz')->exists())->toBeFalse();
});

test('customer tenant isolation prevents accessing or modifying another customer business', function () {
    config(['reviewflow.super_admin_emails' => ['admin@gsmdigital.example.com']]);
    $superAdmin = User::factory()->create(['email' => 'admin@gsmdigital.example.com']);

    $this->actingAs($superAdmin)->post(route('admin.businesses.store'), [
        'customer_name' => 'Owner A',
        'customer_email' => 'ownera@example.com',
        'business_name' => 'Business A',
        'category' => 'Retail / Shop',
        'status' => Business::STATUS_ACTIVE,
    ]);
    $this->actingAs($superAdmin)->post(route('admin.businesses.store'), [
        'customer_name' => 'Owner B',
        'customer_email' => 'ownerb@example.com',
        'business_name' => 'Business B',
        'category' => 'Retail / Shop',
        'status' => Business::STATUS_ACTIVE,
    ]);

    $ownerA = User::where('email', 'ownera@example.com')->firstOrFail();
    $businessB = Business::where('slug', 'business-b')->firstOrFail();

    $this->actingAs($ownerA)->get(route('businesses.show', $businessB))->assertForbidden();
    $this->actingAs($ownerA)->get(route('businesses.edit', $businessB))->assertForbidden();
    $this->actingAs($ownerA)->get(route('businesses.qr.download', ['business' => $businessB, 'format' => 'png']))->assertForbidden();
    $this->actingAs($ownerA)->patch(route('businesses.settings.update', $businessB), ['default_tone' => 'simple'])->assertForbidden();
    $this->actingAs($ownerA)->get('/admin')->assertForbidden();
});

test('super admin can deactivate and reactivate a business without changing its QR URL', function () {
    config(['reviewflow.super_admin_emails' => ['admin@gsmdigital.example.com']]);
    $superAdmin = User::factory()->create(['email' => 'admin@gsmdigital.example.com']);

    $this->actingAs($superAdmin)->post(route('admin.businesses.store'), [
        'customer_name' => 'Cafe Owner',
        'customer_email' => 'cafe@example.com',
        'business_name' => 'Sunrise Cafe',
        'category' => 'Restaurant / Cafe',
        'status' => Business::STATUS_ACTIVE,
    ]);

    $business = Business::where('slug', 'sunrise-cafe')->firstOrFail();
    $originalPublicUrl = route('public.review.show', $business->slug);

    $this->get($originalPublicUrl)->assertOk()->assertSee('Sunrise Cafe');

    // Deactivate
    $this->actingAs($superAdmin)->patch(route('admin.businesses.status', $business))->assertRedirect();
    expect($business->fresh()->status)->toBe(Business::STATUS_INACTIVE);

    auth()->logout();
    $this->get($originalPublicUrl)
        ->assertNotFound()
        ->assertSee('currently unavailable');
    $this->post(route('public.review.continue', $business->slug), ['topics' => ['Food quality']])
        ->assertNotFound();

    // Reactivate
    $this->actingAs($superAdmin)->patch(route('admin.businesses.status', $business))->assertRedirect();
    expect($business->fresh()->status)->toBe(Business::STATUS_ACTIVE);

    auth()->logout();
    $this->get($originalPublicUrl)->assertOk()->assertSee('Sunrise Cafe');
});

test('disabling public registration blocks self-registration while preserving login and password reset', function () {
    config(['reviewflow.allow_public_registration' => false]);

    $existingUser = User::factory()->create();

    $this->get('/register')
        ->assertOk()
        ->assertSee('Account Provisioning Required');

    $this->post('/register', [
        'name' => 'Blocked User',
        'email' => 'blocked@example.com',
        'password' => 'SecurePass123!',
        'password_confirmation' => 'SecurePass123!',
    ])->assertForbidden();

    $this->get('/login')->assertOk()->assertDontSee('Create one');
    $this->get('/forgot-password')->assertOk();
    $this->actingAs($existingUser)->get('/dashboard')->assertOk();
});

