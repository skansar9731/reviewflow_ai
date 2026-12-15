<?php

namespace App\Http\Controllers;

use App\Services\AppDownloadService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AppDownloadsController extends Controller
{
    public function index(AppDownloadService $downloads): View
    {
        return view('downloads.index', [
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
