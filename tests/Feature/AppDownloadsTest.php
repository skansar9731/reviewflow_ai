<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppDownloadsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_access_app_downloads_and_cannot_access_admin_downloads(): void
    {
        $customer = User::factory()->create(['email' => 'customer@example.com']);

        $this->actingAs($customer)
            ->get(route('downloads.index'))
            ->assertOk()
            ->assertSee('Android App (APK)')
            ->assertSee('Web App (PWA)')
            ->assertSee('Install Web App Now')
            ->assertSee('App Downloads')
            ->assertDontSee('Desktop Application');

        $this->actingAs($customer)
            ->get(route('admin.downloads.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('admin.downloads.android'))
            ->assertForbidden();
    }

    public function test_super_admin_can_access_admin_app_downloads_without_desktop_card(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        config(['reviewflow.super_admin_emails' => ['admin@example.com']]);

        $this->actingAs($admin)
            ->get(route('admin.downloads.index'))
            ->assertOk()
            ->assertSee('Android App (APK)')
            ->assertSee('Web App (PWA)')
            ->assertDontSee('Desktop Application');
    }

    public function test_guests_cannot_access_app_downloads(): void
    {
        $this->get(route('downloads.index'))->assertRedirect(route('login'));
        $this->get(route('downloads.android'))->assertRedirect(route('login'));
    }

    public function test_missing_apk_shows_unavailable_state_and_returns_404_on_download(): void
    {
        $customer = User::factory()->create();
        config(['reviewflow.android.apk_filename' => 'non-existent-test-package.apk']);

        $this->actingAs($customer)
            ->get(route('downloads.index'))
            ->assertOk()
            ->assertSee('Not Published')
            ->assertSee('Android APK Not Yet Available');

        $this->actingAs($customer)
            ->get(route('downloads.android'))
            ->assertNotFound();
    }

    public function test_published_apk_displays_metadata_and_streams_with_correct_headers(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        config(['reviewflow.super_admin_emails' => ['admin@example.com']]);

        $dir = public_path('downloads');
        $createdDir = false;
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
            $createdDir = true;
        }

        $testApk = $dir . DIRECTORY_SEPARATOR . 'test-release.apk';
        file_put_contents($testApk, 'PK-TEST-APK-BINARY-CONTENT');

        config([
            'reviewflow.android.apk_filename' => 'test-release.apk',
            'reviewflow.android.apk_version' => '1.2.0',
            'reviewflow.android.apk_release_date' => 'Dec 15, 2026',
            'reviewflow.android.package_id' => 'com.gsmdigitalsolutions.ai',
        ]);

        try {
            $this->actingAs($customer)
                ->get(route('downloads.index'))
                ->assertOk()
                ->assertSee('Available')
                ->assertSee('v1.2.0')
                ->assertSee('Dec 15, 2026')
                ->assertSee('com.gsmdigitalsolutions.ai')
                ->assertSee('Download Android APK');

            $download = $this->actingAs($customer)->get(route('downloads.android'));
            $download->assertOk()
                ->assertHeader('Content-Type', 'application/vnd.android.package-archive');
            $this->assertStringContainsString(
                'test-release.apk',
                (string) $download->headers->get('Content-Disposition')
            );

            $adminDownload = $this->actingAs($admin)->get(route('admin.downloads.android'));
            $adminDownload->assertOk()
                ->assertHeader('Content-Type', 'application/vnd.android.package-archive');
        } finally {
            @unlink($testApk);
            if ($createdDir && is_dir($dir) && count(scandir($dir) ?: []) <= 2) {
                @rmdir($dir);
            }
        }
    }

    public function test_digital_asset_links_endpoint_returns_valid_json(): void
    {
        config(['reviewflow.android.sha256_fingerprints' => []]);
        $this->get(route('well-known.assetlinks'))
            ->assertOk()
            ->assertExactJson([]);

        config([
            'reviewflow.android.package_id' => 'com.gsmdigitalsolutions.ai',
            'reviewflow.android.sha256_fingerprints' => ['AA:BB:CC:DD'],
        ]);

        $this->get(route('well-known.assetlinks'))
            ->assertOk()
            ->assertJsonPath('0.target.package_name', 'com.gsmdigitalsolutions.ai')
            ->assertJsonPath('0.target.sha256_cert_fingerprints.0', 'AA:BB:CC:DD');
    }
}
