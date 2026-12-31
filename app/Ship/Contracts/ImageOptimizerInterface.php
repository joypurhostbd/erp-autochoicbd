<?php

declare(strict_types=1);

namespace App\Ship\Contracts;

interface ImageOptimizerInterface
{
    /**
     * Optimize an image resource or file path with aspect ratio preservation and convert to WebP.
     *
     * @param  string  $imageBinaryRaw  Binary content of the image
     * @param  int  $maxDimension  Maximum width or height bounding box (default: 1200)
     * @param  int  $quality  WebP quality (0-100, default: 80)
     * @return string Optimized WebP binary content
     */
    public function optimize(string $imageBinaryRaw, int $maxDimension = 1200, int $quality = 80): string;

    /**
     * Calculate aspect-ratio preserved dimensions fitting within max bounding box.
     *
     * @return array{width: int, height: int}
     */
    public function calculateFitDimensions(int $originalWidth, int $originalHeight, int $maxDimension = 1200): array;

    /**
     * Composite transparent cutout onto a pure studio white (#ffffff) canvas.
     */
    public function applyStudioWhiteBackground(string $imageBinaryRaw): string;
}
