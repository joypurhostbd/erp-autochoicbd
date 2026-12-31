<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services\Drivers;

use App\Ship\Contracts\ImageBackgroundRemovalInterface;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CentralGatewayImageRemovalDriver implements ImageBackgroundRemovalInterface
{
    public function __construct(
        protected CentralPlatformClientInterface $centralClient
    ) {}

    /**
     * Remove background from image binary by delegating to Central Platform AI Studio Gateway.
     */
    public function removeBackground(string $imageBinaryRaw, string $format = 'png'): string
    {
        if (empty($imageBinaryRaw)) {
            throw new RuntimeException('Empty image binary provided for AI background removal.');
        }

        $startTime = microtime(true);
        $result = $this->centralClient->removeImageBackground($imageBinaryRaw, $format);
        $durationMs = round((microtime(true) - $startTime) * 1000, 2);

        if (! ($result['success'] ?? false) || empty($result['cutout_binary'])) {
            $msg = (string) ($result['message'] ?? 'Unknown error occurred while contacting Central AI Studio Gateway.');
            Log::error("CentralGatewayImageRemovalDriver: Background removal failed in {$durationMs}ms: {$msg}");

            throw new RuntimeException($msg);
        }

        Log::info("CentralGatewayImageRemovalDriver: Background removed successfully via Central in {$durationMs}ms.", [
            'remaining_credits' => $result['remaining_credits'] ?? null,
        ]);

        return (string) $result['cutout_binary'];
    }

    /**
     * Perform live health check on Central Platform AI Gateway.
     *
     * @return array{status: bool, message: string, latency_ms: float, details: array<string, mixed>}
     */
    public function healthCheck(): array
    {
        $startTime = microtime(true);
        try {
            $wallet = $this->centralClient->getImageWalletDetails();
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);

            $balance = (int) ($wallet['balance_credits'] ?? 0);
            $hasCredits = $balance > 0;

            return [
                'status' => true,
                'message' => $hasCredits
                    ? 'Central AI Studio Gateway is connected and credits available.'
                    : 'Central AI Studio Gateway is connected, but Image Wallet balance is 0.',
                'latency_ms' => $durationMs,
                'details' => [
                    'driver' => 'central_gateway',
                    'balance_credits' => $balance,
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'status' => false,
                'message' => 'Central AI Studio Gateway connection failed: '.$e->getMessage(),
                'latency_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'details' => [
                    'driver' => 'central_gateway',
                    'error' => $e->getMessage(),
                ],
            ];
        }
    }
}
