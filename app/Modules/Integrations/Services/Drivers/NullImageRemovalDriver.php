<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services\Drivers;

use App\Ship\Contracts\ImageBackgroundRemovalInterface;

class NullImageRemovalDriver implements ImageBackgroundRemovalInterface
{
    /**
     * Mock driver returning original binary without external calls.
     */
    public function removeBackground(string $imageBinaryRaw, string $format = 'png'): string
    {
        return $imageBinaryRaw;
    }

    /**
     * Mock health check.
     */
    public function healthCheck(): array
    {
        return [
            'status' => true,
            'message' => 'Null Driver is active (mock mode).',
            'latency_ms' => 0.1,
            'details' => ['driver' => 'null'],
        ];
    }
}
