<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\QrCodeService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BusinessQrController extends Controller
{
    public function show(Business $business, QrCodeService $qrCodeService): View
    {
        Gate::authorize('view', $business);

        $business->load('setting');

        $isBusinessActive = $business->status === Business::STATUS_ACTIVE;
        $isPublicEnabled = $business->setting?->is_public_page_enabled ?? true;

        return view('businesses.qr.show', [
            'business' => $business,
            'publicUrl' => $qrCodeService->publicUrlFor($business),
            'qrSvg' => $qrCodeService->generateSvg($business),
            'isLivePublicly' => $isBusinessActive && $isPublicEnabled,
            'isBusinessActive' => $isBusinessActive,
            'isPublicEnabled' => $isPublicEnabled,
        ]);
    }

    public function download(Business $business, string $format, QrCodeService $qrCodeService): Response
    {
        Gate::authorize('view', $business);

        if (! in_array($format, ['png', 'svg'], true)) {
            abort(404);
        }

        $content = $format === 'png'
            ? $qrCodeService->generatePng($business)
            : $qrCodeService->generateSvg($business);

        $contentType = $format === 'png'
            ? 'image/png'
            : 'image/svg+xml';

        $filename = $qrCodeService->downloadFilename($business, $format);

        return response($content, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function print(Business $business, QrCodeService $qrCodeService): View
    {
        Gate::authorize('view', $business);

        $business->load('setting');

        return view('businesses.qr.print', [
            'business' => $business,
            'publicUrl' => $qrCodeService->publicUrlFor($business),
            'qrSvg' => $qrCodeService->generateSvg($business, 12),
        ]);
    }
}

