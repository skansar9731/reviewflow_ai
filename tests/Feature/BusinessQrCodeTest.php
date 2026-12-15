<?php

use App\Models\Business;
use App\Models\User;
use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('authorized owner can view QR management page with public URL and preview', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'GSM Digital Solution',
        'category' => 'Professional Services',
        'google_review_url' => 'https://g.page/r/gsm-digital/review',
    ]);

    $business = Business::where('slug', 'gsm-digital-solution')->firstOrFail();
    subscribeBusiness($business, $owner);
    $expectedUrl = route('public.review.show', 'gsm-digital-solution');

    $this->actingAs($owner)
        ->get(route('businesses.qr.show', $business))
        ->assertOk()
        ->assertSee('GSM Digital Solution')
        ->assertSee($expectedUrl)
        ->assertSee('Scan this QR code using your phone camera to open your customer feedback page.')
        ->assertSee('<svg', false);
});

test('unauthorized user cannot access another business QR management, download, or print pages', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);
    $outsider = User::factory()->create();

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Private Studio',
        'category' => 'Beauty / Salon',
    ]);

    $business = Business::where('slug', 'private-studio')->firstOrFail();
    subscribeBusiness($business, $owner);

    $this->actingAs($outsider)->get(route('businesses.qr.show', $business))->assertForbidden();
    $this->actingAs($outsider)->get(route('businesses.qr.download', ['business' => $business, 'format' => 'png']))->assertForbidden();
    $this->actingAs($outsider)->get(route('businesses.qr.download', ['business' => $business, 'format' => 'svg']))->assertForbidden();
    $this->actingAs($outsider)->get(route('businesses.qr.print', $business))->assertForbidden();
});

test('QR service generates unique QR codes encoding configured APP_URL', function () {
    config(['app.url' => 'https://reviewflow.example.com']);
    url()->forceRootUrl('https://reviewflow.example.com');
    url()->forceScheme('https');

    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Alpha Store',
        'category' => 'Retail / Shop',
    ]);
    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Beta Store',
        'category' => 'Retail / Shop',
    ]);

    $alpha = Business::where('slug', 'alpha-store')->firstOrFail();
    $beta = Business::where('slug', 'beta-store')->firstOrFail();

    $service = app(QrCodeService::class);

    expect($service->publicUrlFor($alpha))->toBe('https://reviewflow.example.com/r/alpha-store')
        ->and($service->publicUrlFor($beta))->toBe('https://reviewflow.example.com/r/beta-store')
        ->and($service->generateSvg($alpha))->not->toBe($service->generateSvg($beta));

    url()->forceScheme(null);
    url()->forceRootUrl(null);
});

test('QR download returns high-resolution PNG and crisp SVG with business-specific filenames', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'GSM Digital Solution',
        'category' => 'Professional Services',
    ]);

    $business = Business::where('slug', 'gsm-digital-solution')->firstOrFail();
    subscribeBusiness($business, $owner);

    $pngResponse = $this->actingAs($owner)
        ->get(route('businesses.qr.download', ['business' => $business, 'format' => 'png']));

    $pngResponse->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('Content-Disposition', 'attachment; filename="gsm-digital-solution-review-qr.png"');

    $pngBinary = $pngResponse->getContent();
    expect(substr($pngBinary, 0, 8))->toBe("\x89PNG\r\n\x1a\n");

    $imageSize = getimagesizefromstring($pngBinary);
    expect($imageSize)->not->toBeFalse()
        ->and($imageSize[0])->toBeGreaterThanOrEqual(600)
        ->and($imageSize[1])->toBeGreaterThanOrEqual(600);

    $svgResponse = $this->actingAs($owner)
        ->get(route('businesses.qr.download', ['business' => $business, 'format' => 'svg']));

    $svgResponse->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml')
        ->assertHeader('Content-Disposition', 'attachment; filename="gsm-digital-solution-review-qr.svg"');

    expect($svgResponse->getContent())->toContain('<svg');
});

test('print page renders cleanly with and without a business logo', function () {
    Storage::fake('public');
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'No Logo Cafe',
        'category' => 'Restaurant / Cafe',
    ]);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Logo Bistro',
        'category' => 'Restaurant / Cafe',
        'logo' => UploadedFile::fake()->image('bistro.png', 120, 120),
    ]);

    $noLogo = Business::where('slug', 'no-logo-cafe')->firstOrFail();
    $withLogo = Business::where('slug', 'logo-bistro')->firstOrFail();
    subscribeBusiness($noLogo, $owner);
    subscribeBusiness($withLogo, $owner);

    $this->actingAs($owner)
        ->get(route('businesses.qr.print', $noLogo))
        ->assertOk()
        ->assertSee('No Logo Cafe')
        ->assertSee('SCAN TO SHARE YOUR EXPERIENCE')
        ->assertSee('Google Review')
        ->assertSee('Powered by GSM DIGITAL SOLUTIONS')
        ->assertSee('NO')
        ->assertSee('<svg', false);

    $this->actingAs($owner)
        ->get(route('businesses.qr.print', $withLogo))
        ->assertOk()
        ->assertSee('Logo Bistro')
        ->assertSee($withLogo->logoUrl(), false);
});

test('inactive and disabled businesses show safe warning on QR management page', function () {
    $owner = User::factory()->create();
    grantUserSubscription($owner);

    $this->actingAs($owner)->post('/businesses', [
        'name' => 'Paused Shop',
        'category' => 'Retail / Shop',
    ]);

    $business = Business::where('slug', 'paused-shop')->firstOrFail();
    subscribeBusiness($business, $owner);
    $business->setting->update(['is_public_page_enabled' => false]);

    $this->actingAs($owner)
        ->get(route('businesses.qr.show', $business))
        ->assertOk()
        ->assertSee('Public Page Disabled');

    $business->update(['status' => Business::STATUS_INACTIVE]);

    $this->actingAs($owner)
        ->get(route('businesses.qr.show', $business))
        ->assertOk()
        ->assertSee('Business Inactive');
});

