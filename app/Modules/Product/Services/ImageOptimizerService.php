<?php

declare(strict_types=1);

namespace App\Modules\Product\Services;

use App\Ship\Contracts\ImageOptimizerInterface;
use Illuminate\Support\Facades\Log;

class ImageOptimizerService implements ImageOptimizerInterface
{
    /**
     * Optimize an image with aspect ratio preservation and convert to WebP.
     */
    public function optimize(string $imageBinaryRaw, int $maxDimension = 1200, int $quality = 80): string
    {
        if (empty($imageBinaryRaw)) {
            return '';
        }

        if (! extension_loaded('gd')) {
            Log::warning('ImageOptimizerService: PHP GD extension not available, skipping image optimization.');

            return $imageBinaryRaw;
        }

        $source = @imagecreatefromstring($imageBinaryRaw);
        if ($source === false) {
            Log::warning('ImageOptimizerService: Unable to decode image binary string.');

            return $imageBinaryRaw;
        }

        try {
            $origWidth = imagesx($source);
            $origHeight = imagesy($source);

            if ($origWidth <= 0 || $origHeight <= 0) {
                return $imageBinaryRaw;
            }

            $dimensions = $this->calculateFitDimensions($origWidth, $origHeight, $maxDimension);
            $newWidth = $dimensions['width'];
            $newHeight = $dimensions['height'];

            $target = imagecreatetruecolor($newWidth, $newHeight);
            if ($target === false) {
                return $imageBinaryRaw;
            }

            // Preserve alpha channel transparency for PNG/WebP
            imagealphablending($target, false);
            imagesavealpha($target, true);
            $transparent = imagecolorallocatealpha($target, 255, 255, 255, 127);
            if ($transparent !== false) {
                imagefilledrectangle($target, 0, 0, $newWidth, $newHeight, $transparent);
            }

            imagecopyresampled(
                $target,
                $source,
                0,
                0,
                0,
                0,
                $newWidth,
                $newHeight,
                $origWidth,
                $origHeight
            );

            // Buffer WebP output
            ob_start();
            $success = function_exists('imagewebp')
                ? imagewebp($target, null, max(1, min(100, $quality)))
                : imagejpeg($target, null, max(1, min(100, $quality)));
            $optimizedData = ob_get_clean();

            imagedestroy($target);

            return ($success && $optimizedData !== false && strlen($optimizedData) > 0)
                ? $optimizedData
                : $imageBinaryRaw;
        } catch (\Throwable $e) {
            Log::error('ImageOptimizerService optimization failed: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return $imageBinaryRaw;
        } finally {
            if (is_resource($source) || (is_object($source) && $source instanceof \GdImage)) {
                imagedestroy($source);
            }
        }
    }

    /**
     * Calculate aspect-ratio preserved dimensions fitting within max bounding box.
     */
    public function calculateFitDimensions(int $originalWidth, int $originalHeight, int $maxDimension = 1200): array
    {
        if ($originalWidth <= 0 || $originalHeight <= 0) {
            return ['width' => $maxDimension, 'height' => $maxDimension];
        }

        // Scale factor bounded by 1.0 so we never stretch or upscale small images
        $scale = min(
            1.0,
            $maxDimension / max(1, $originalWidth),
            $maxDimension / max(1, $originalHeight)
        );

        return [
            'width' => max(1, (int) round($originalWidth * $scale)),
            'height' => max(1, (int) round($originalHeight * $scale)),
        ];
    }

    /**
     * Composite transparent cutout onto a pure studio white (#ffffff) canvas.
     */
    public function applyStudioWhiteBackground(string $imageBinaryRaw): string
    {
        return $this->applyCanvasColorBackground($imageBinaryRaw, 255, 255, 255);
    }

    /**
     * Composite transparent cutout onto a pure studio black (#000000) canvas.
     */
    public function applyStudioBlackBackground(string $imageBinaryRaw): string
    {
        return $this->applyCanvasColorBackground($imageBinaryRaw, 0, 0, 0);
    }

    /**
     * Composite transparent cutout onto a custom solid RGB color canvas.
     */
    public function applyCanvasColorBackground(string $imageBinaryRaw, int $red, int $green, int $blue): string
    {
        if (empty($imageBinaryRaw) || ! extension_loaded('gd')) {
            return $imageBinaryRaw;
        }

        $source = @imagecreatefromstring($imageBinaryRaw);
        if ($source === false) {
            return $imageBinaryRaw;
        }

        try {
            $width = imagesx($source);
            $height = imagesy($source);

            $canvas = imagecreatetruecolor($width, $height);
            if ($canvas === false) {
                return $imageBinaryRaw;
            }

            $clampedRed = max(0, min(255, $red));
            $clampedGreen = max(0, min(255, $green));
            $clampedBlue = max(0, min(255, $blue));

            // Fill canvas with target solid color
            $canvasColor = imagecolorallocate($canvas, $clampedRed, $clampedGreen, $clampedBlue);
            imagefill($canvas, 0, 0, $canvasColor);

            // Enable alpha blending on canvas to cleanly blend the transparent subject onto canvas color
            imagealphablending($canvas, true);

            imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);

            ob_start();
            $success = function_exists('imagewebp')
                ? imagewebp($canvas, null, 85)
                : imagejpeg($canvas, null, 85);
            $result = ob_get_clean();

            imagedestroy($canvas);

            return ($success && $result !== false) ? $result : $imageBinaryRaw;
        } catch (\Throwable $e) {
            Log::warning('ImageOptimizerService: Failed to apply canvas color background: '.$e->getMessage());

            return $imageBinaryRaw;
        } finally {
            if (is_resource($source) || (is_object($source) && $source instanceof \GdImage)) {
                imagedestroy($source);
            }
        }
    }
}
