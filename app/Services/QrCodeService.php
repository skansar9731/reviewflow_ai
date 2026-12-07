<?php

namespace App\Services;

use App\Models\Business;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrCodeService
{
    public function publicUrlFor(Business $business): string
    {
        return route('public.review.show', ['businessSlug' => $business->slug]);
    }

    public function generateSvg(Business $business, int $scale = 10): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::H,
            'scale' => $scale,
            'addQuietzone' => true,
            'quietzoneSize' => 4,
            'outputBase64' => false,
            'drawLightModules' => false,
            'svgAddXmlHeader' => true,
            'svgDefs' => '<style>rect.dark{fill:#000000;}</style>',
            'cssClass' => 'rf-qr-svg',
        ]);

        return (new QRCode($options))->render($this->publicUrlFor($business));
    }

    public function generatePng(Business $business, int $scale = 24): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::H,
            'scale' => $scale,
            'addQuietzone' => true,
            'quietzoneSize' => 4,
            'imageTransparent' => false,
            'bgColor' => [255, 255, 255],
            'outputBase64' => false,
        ]);

        return (new QRCode($options))->render($this->publicUrlFor($business));
    }

    public function downloadFilename(Business $business, string $format): string
    {
        return "{$business->slug}-review-qr.{$format}";
    }
}

