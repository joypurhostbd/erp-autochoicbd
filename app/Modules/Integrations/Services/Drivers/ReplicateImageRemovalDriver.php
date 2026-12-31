<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services\Drivers;

use App\Ship\Contracts\ImageBackgroundRemovalInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ReplicateImageRemovalDriver implements ImageBackgroundRemovalInterface
{
    public function __construct(
        protected string $apiToken = '',
        protected string $model = 'lucataco/remove-bg',
        protected int $timeout = 25
    ) {}

    /**
     * Remove background from image binary using Replicate API.
     */
    public function removeBackground(string $imageBinaryRaw, string $format = 'png'): string
    {
        if (empty($imageBinaryRaw)) {
            throw new RuntimeException('Empty image binary provided for AI background removal.');
        }

        if (empty($this->apiToken)) {
            throw new RuntimeException('Replicate API token is not configured in Super Admin settings.');
        }

        $startTime = microtime(true);
        $mime = ($format === 'webp') ? 'image/webp' : 'image/png';
        $dataUri = 'data:'.$mime.';base64,'.base64_encode($imageBinaryRaw);

        $url = "https://api.replicate.com/v1/models/{$this->model}/predictions";

        try {
            // Initiate prediction with 'Prefer: wait' for synchronous response
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$this->apiToken,
                    'Prefer' => 'wait',
                    'Content-Type' => 'application/json',
                ])
                ->post($url, [
                    'input' => [
                        'image' => $dataUri,
                    ],
                ]);

            $durationMs = round((microtime(true) - $startTime) * 1000, 2);

            if (! $response->successful()) {
                $errorBody = $response->body();
                Log::error("ReplicateImageRemovalDriver: API returned HTTP {$response->status()} in {$durationMs}ms: {$errorBody}");
                throw new RuntimeException("Replicate API request failed with HTTP status {$response->status()}: {$errorBody}");
            }

            $prediction = $response->json();
            $status = $prediction['status'] ?? 'unknown';

            // If prediction is still running (wait timeout), poll urls.get until succeeded
            if (in_array($status, ['starting', 'processing'], true)) {
                $pollUrl = $prediction['urls']['get'] ?? null;
                if ($pollUrl) {
                    $prediction = $this->pollPrediction($pollUrl, maxAttempts: 10, delaySeconds: 1);
                    $status = $prediction['status'] ?? 'unknown';
                }
            }

            if ($status !== 'succeeded') {
                $errMsg = $prediction['error'] ?? 'Prediction did not succeed (status: '.$status.').';
                Log::error("ReplicateImageRemovalDriver: Prediction failed: {$errMsg}");
                throw new RuntimeException("Replicate background removal failed: {$errMsg}");
            }

            $output = $prediction['output'] ?? null;
            $outputUrl = is_array($output) ? ($output[0] ?? null) : $output;

            if (empty($outputUrl) || ! is_string($outputUrl)) {
                throw new RuntimeException('Replicate did not return a valid output image URL.');
            }

            // Download the processed image binary
            $downloadResponse = Http::timeout($this->timeout)->get($outputUrl);

            if (! $downloadResponse->successful() || empty($downloadResponse->body())) {
                throw new RuntimeException("Failed to download processed image from Replicate ({$outputUrl}).");
            }

            $outputBytes = $downloadResponse->body();
            Log::info("ReplicateImageRemovalDriver: Successfully processed image via Replicate ({$this->model}) in {$durationMs}ms (".strlen($outputBytes).' bytes)');

            return $outputBytes;
        } catch (\Throwable $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            Log::error("ReplicateImageRemovalDriver exception after {$durationMs}ms: ".$e->getMessage());

            throw $e;
        }
    }

    /**
     * Poll prediction status until finished or timed out.
     *
     * @return array<string, mixed>
     */
    protected function pollPrediction(string $pollUrl, int $maxAttempts = 10, int $delaySeconds = 1): array
    {
        for ($i = 0; $i < $maxAttempts; $i++) {
            sleep($delaySeconds);

            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$this->apiToken,
                ])
                ->get($pollUrl);

            if ($response->successful()) {
                $data = $response->json();
                $status = $data['status'] ?? 'processing';

                if (in_array($status, ['succeeded', 'failed', 'canceled'], true)) {
                    return $data;
                }
            }
        }

        return ['status' => 'timeout', 'error' => 'Replicate prediction timed out while polling.'];
    }

    /**
     * Perform live health check on Replicate API.
     */
    public function healthCheck(): array
    {
        if (empty($this->apiToken)) {
            return [
                'status' => false,
                'message' => 'Replicate API Token is not configured in settings.',
                'latency_ms' => 0.0,
                'details' => [],
            ];
        }

        $start = microtime(true);

        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$this->apiToken,
                ])
                ->get('https://api.replicate.com/v1/account');

            $latency = round((microtime(true) - $start) * 1000, 2);

            if ($response->successful()) {
                $data = $response->json() ?? [];
                $username = $data['username'] ?? 'Active Account';

                return [
                    'status' => true,
                    'message' => "Replicate API is active and connected. (Account: {$username})",
                    'latency_ms' => $latency,
                    'details' => $data,
                ];
            }

            return [
                'status' => false,
                'message' => "Replicate authentication failed with HTTP {$response->status()}",
                'latency_ms' => $latency,
                'details' => ['status_code' => $response->status()],
            ];
        } catch (\Throwable $e) {
            $latency = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => false,
                'message' => 'Replicate connection failed: '.$e->getMessage(),
                'latency_ms' => $latency,
                'details' => ['error' => $e->getMessage()],
            ];
        }
    }
}
