<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AppDownloadService
{
    /**
     * @return array{
     *     filename: string,
     *     path: string,
     *     package_id: string,
     *     version: string,
     *     size_human: string,
     *     release_date: string,
     *     cache_key: string
     * }|null
     */
    public function getAndroidRelease(): ?array
    {
        $downloadsDir = public_path('downloads');
        if (! is_dir($downloadsDir)) {
            return null;
        }

        $configuredName = basename((string) config('reviewflow.android.apk_filename', 'gsm-digital-solutions-ai.apk'));
        if ($configuredName === '' || ! str_ends_with(strtolower($configuredName), '.apk')) {
            return null;
        }

        $candidatePath = $downloadsDir . DIRECTORY_SEPARATOR . $configuredName;

        // Fall back to first .apk in public/downloads only if configured filename isn't present.
        if (! is_file($candidatePath)) {
            $matches = glob($downloadsDir . DIRECTORY_SEPARATOR . '*.apk') ?: [];
            if ($matches === [] || ! is_file($matches[0])) {
                return null;
            }
            $candidatePath = $matches[0];
        }

        $realDir = realpath($downloadsDir);
        $realFile = realpath($candidatePath);
        if (! $realDir || ! $realFile || ! str_starts_with($realFile, $realDir)) {
            return null;
        }

        $bytes = (int) filesize($realFile);
        if ($bytes <= 0) {
            return null;
        }

        $metadata = $this->readReleaseMetadata();
        $mtime = (int) filemtime($realFile);
        $version = $metadata['version']
            ?? (config('reviewflow.android.apk_version') ?: '1.0.0');
        $releaseDate = $metadata['release_date']
            ?? (config('reviewflow.android.apk_release_date') ?: date('M d, Y', $mtime));

        return [
            'filename' => basename($realFile),
            'path' => $realFile,
            'package_id' => (string) config('reviewflow.android.package_id', 'com.gsmdigitalsolutions.ai'),
            'version' => (string) $version,
            'size_human' => $bytes >= 1048576
                ? number_format($bytes / 1048576, 2) . ' MB'
                : number_format(max(1, $bytes / 1024), 0) . ' KB',
            'release_date' => (string) $releaseDate,
            'cache_key' => $version . '-' . $mtime,
        ];
    }

    public function downloadAndroidApk(): BinaryFileResponse
    {
        $release = $this->getAndroidRelease();

        if (! $release) {
            abort(404, 'Android APK package is not available yet.');
        }

        return response()->download($release['path'], $release['filename'], [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Cache-Control' => 'no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function digitalAssetLinksPayload(): array
    {
        $fingerprints = config('reviewflow.android.sha256_fingerprints', []);
        if (! is_array($fingerprints) || $fingerprints === []) {
            return [];
        }

        return [[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => (string) config('reviewflow.android.package_id', 'com.gsmdigitalsolutions.ai'),
                'sha256_cert_fingerprints' => array_values($fingerprints),
            ],
        ]];
    }

    /**
     * @return array{version?: string, release_date?: string}
     */
    private function readReleaseMetadata(): array
    {
        $metaFile = public_path('downloads' . DIRECTORY_SEPARATOR . 'release.json');
        if (! is_file($metaFile)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($metaFile), true);

        return is_array($decoded) ? $decoded : [];
    }
}
