<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services\Drivers;

use App\Ship\Contracts\ImageBackgroundRemovalInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CloudflareImageRemovalDriver implements ImageBackgroundRemovalInterface
{
    public function __construct(
        protected string $accountId = '',
        protected string $apiToken = '',
        protected string $model = '@cf/briaai/birefnet',
        protected int $timeout = 20
    ) {}

    /**
     * Remove background from image binary using Cloudflare Workers AI.
     */
    public function removeBackground(string $imageBinaryRaw, string $format = 'png'): string
    {
        if (empty($imageBinaryRaw)) {
            throw new RuntimeException('Empty image binary provided for AI background removal.');
        }

        if (empty($this->accountId)) {
            throw new RuntimeException('Cloudflare Account ID is not configured in Super Admin settings.');
        }

        if (empty($this->apiToken)) {
            throw new RuntimeException('Cloudflare API Token is not configured in Super Admin settings.');
        }

        $startTime = microtime(true);
        $url = "https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/ai/run/{$this->model}";

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$this->apiToken,
                    'Content-Type' => 'application/octet-stream',
                ])
                ->withBody($imageBinaryRaw, 'application/octet-stream')
                ->post($url);

            $durationMs = round((microtime(true) - $startTime) * 1000, 2);

            if (! $response->successful()) {
                $errorBody = $response->body();
                Log::error("CloudflareImageRemovalDriver: API returned HTTP {$response->status()} in {$durationMs}ms: {$errorBody}");
                throw new RuntimeException("Cloudflare Workers AI failed with HTTP status {$response->status()}: {$errorBody}");
            }

            $outputBytes = $response->body();
            if (empty($outputBytes)) {
                throw new RuntimeException('Cloudflare Workers AI returned an empty image response.');
            }

            // Check if Cloudflare returned JSON error instead of image
            if (str_starts_with(trim($outputBytes), '{')) {
                $json = json_decode($outputBytes, true);
                if (isset($json['success']) && ! $json['success']) {
                    $errMsg = $json['errors'][0]['message'] ?? 'Cloudflare Workers AI execution failed.';
                    Log::error("CloudflareImageRemovalDriver error response: {$errMsg}");
                    throw new RuntimeException("Cloudflare Workers AI error: {$errMsg}");
                }
            }

            Log::info("CloudflareImageRemovalDriver: Successfully processed image via Workers AI ({$this->model}) in {$durationMs}ms (".strlen($outputBytes).' bytes)');

            return $outputBytes;
        } catch (\Throwable $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            Log::error("CloudflareImageRemovalDriver exception after {$durationMs}ms: ".$e->getMessage());

            throw $e;
        }
    }

    /**
     * Perform live health check on Cloudflare Workers AI connection.
     */
    public function healthCheck(): array
    {
        if (empty($this->apiToken)) {
            return [
                'status' => false,
                'message' => 'Cloudflare API Token is not configured in settings.',
                'latency_ms' => 0.0,
                'details' => [],
            ];
        }

        $start = microtime(true);

        try {
            // Verify the API token using Cloudflare verify endpoint
            $response = Http::timeout(6)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$this->apiToken,
                ])
                ->get('https://api.cloudflare.com/client/v4/user/tokens/verify');

            $latency = round((microtime(true) - $start) * 1000, 2);

            if ($response->successful()) {
                $json = $response->json() ?? [];
                if (($json['success'] ?? false) === true) {
                    $statusName = $json['result']['status'] ?? 'active';

                    return [
                        'status' => true,
                        'message' => "Connection successful. Cloudflare API Token is verified ({$statusName}).",
                        'latency_ms' => $latency,
                        'details' => $json['result'] ?? [],
                    ];
                }
            }

            $errMsg = $response->json('errors.0.message') ?? "HTTP {$response->status()}";

            return [
                'status' => false,
                'message' => "Cloudflare Token verification failed: {$errMsg}",
                'latency_ms' => $latency,
                'details' => $response->json() ?? ['status_code' => $response->status()],
            ];
        } catch (\Throwable $e) {
            $latency = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => false,
                'message' => 'Cloudflare connection failed: '.$e->getMessage(),
                'latency_ms' => $latency,
                'details' => ['error' => $e->getMessage()],
            ];
        }
    }
}
