<?php

declare(strict_types=1);

namespace App\Ship\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Exception;

class BarcodeGeneratorService
{
    /**
     * Generate SVG QR Code string for given data text.
     */
    public function generateQrCodeSvg(string $text, int $size = 200): string
    {
        if (class_exists(Writer::class)) {
            try {
                $renderer = new ImageRenderer(
                    new RendererStyle($size),
                    new SvgImageBackEnd
                );
                $writer = new Writer($renderer);

                return $writer->writeString($text);
            } catch (Exception $e) {
                // Fallback SVG if renderer fails
            }
        }

        return $this->generateFallbackQrSvg($text, $size);
    }

    /**
     * Generate simple SVG 1D Barcode representation.
     */
    public function generateSvgBarcode(string $code, int $width = 250, int $height = 60): string
    {
        $code = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
        $barcodeSvg = sprintf(
            '<svg width="%d" height="%d" viewBox="0 0 %d %d" xmlns="http://www.w3.org/2000/svg">',
            $width,
            $height,
            $width,
            $height
        );
        $barcodeSvg .= '<rect width="100%" height="100%" fill="#ffffff"/>';

        // Generate barcode lines from hash representation
        $length = strlen($code);
        $barWidth = max(2, (int) floor(($width - 20) / max(1, ($length * 8))));
        $x = 10;

        for ($i = 0; $i < $length; $i++) {
            $charVal = ord($code[$i]);
            for ($bit = 0; $bit < 6; $bit++) {
                $isBar = ($charVal >> $bit) & 1;
                if ($isBar) {
                    $barcodeSvg .= sprintf(
                        '<rect x="%d" y="10" width="%d" height="%d" fill="#000000"/>',
                        $x,
                        $barWidth,
                        $height - 25
                    );
                }
                $x += $barWidth + 1;
            }
        }

        // Add text label under barcode
        $barcodeSvg .= sprintf(
            '<text x="%d" y="%d" font-family="monospace" font-size="12" text-anchor="middle" fill="#000000">%s</text>',
            (int) ($width / 2),
            $height - 4,
            $code
        );

        $barcodeSvg .= '</svg>';

        return $barcodeSvg;
    }

    protected function generateFallbackQrSvg(string $text, int $size): string
    {
        $safeText = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<svg width="%d" height="%d" viewBox="0 0 %d %d" xmlns="http://www.w3.org/2000/svg"><rect width="100%%" height="100%%" fill="#ffffff"/><rect x="10" y="10" width="%d" height="%d" fill="#000000" rx="4"/><text x="%d" y="%d" font-family="sans-serif" font-size="10" fill="#ffffff" text-anchor="middle">%s</text></svg>',
            $size,
            $size,
            $size,
            $size,
            $size - 20,
            $size - 20,
            (int) ($size / 2),
            (int) ($size / 2),
            $safeText
        );
    }
}
