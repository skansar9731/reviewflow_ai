<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AppDownloadService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminAppDownloadsController extends Controller
{
    public function __invoke(AppDownloadService $downloads): View
    {
        return view('admin.downloads.index', [
            'androidArtifact' => $downloads->getAndroidRelease(),
            'pwaManifestExists' => is_file(public_path('manifest.webmanifest')),
            'pwaSwExists' => is_file(public_path('sw.js')),
        ]);
    }

    public function downloadAndroid(AppDownloadService $downloads): BinaryFileResponse
    {
        return $downloads->downloadAndroidApk();
    }
}
