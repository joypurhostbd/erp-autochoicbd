<?php

declare(strict_types=1);

namespace App\Ship\Actions;

use App\Ship\Abstracts\Actions\Action;
use App\Ship\Services\BarcodeGeneratorService;

class GenerateBarcodeAction extends Action
{
    public function __construct(
        protected BarcodeGeneratorService $barcodeGenerator
    ) {}

    /**
     * Execute barcode or QR code SVG generation.
     *
     * @param  string  $code  Data string to encode
     * @param  string  $type  Format type ('barcode' or 'qr')
     * @param  int  $width  Width or size in pixels
     * @param  int  $height  Height in pixels (for 1D barcode)
     * @return string SVG content string
     */
    public function run(
        string $code,
        string $type = 'barcode',
        int $width = 250,
        int $height = 60
    ): string {
        if ($type === 'qr') {
            return $this->barcodeGenerator->generateQrCodeSvg($code, $width);
        }

        return $this->barcodeGenerator->generateSvgBarcode($code, $width, $height);
    }
}
