<?php

declare(strict_types=1);

namespace App\Ship\Contracts;

interface ImageBackgroundRemovalInterface
{
    /**
     * Remove background from an image and return transparent/studio image binary.
     *
     * @param  string  $imageBinaryRaw  Binary content of the input image
     * @param  string  $format  Desired output format (png or webp)
     * @return string Processed image binary content
     */
    public function removeBackground(string $imageBinaryRaw, string $format = 'png'): string;

    /**
     * Perform live health check on the AI backend service.
     *
     * @return array{status: bool, message: string, latency_ms: float, details: array}
     */
    public function healthCheck(): array;
}
