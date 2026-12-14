<?php

namespace App\Services;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Picqer\Barcode\BarcodeGeneratorPNG;

class QrCodeService
{
    public function generateQrPngBase64(string $payload, int $size = 140): string
    {
        $qrCode = new QrCode($payload);
        $qrCode->setSize($size);
        $writer = new PngWriter();

        return base64_encode($writer->write($qrCode)->getString());
    }

    public function generateBarcode1dBase64(string $code, int $widthFactor = 2, int $height = 32): string
    {
        $generator = new BarcodeGeneratorPNG();

        return base64_encode(
            $generator->getBarcode($code, $generator::TYPE_CODE_128, $widthFactor, $height)
        );
    }
}
