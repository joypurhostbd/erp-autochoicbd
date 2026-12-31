<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services\Drivers;

use App\Ship\Contracts\ImageBackgroundRemovalInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OpenAiImageRemovalDriver implements ImageBackgroundRemovalInterface
{
    public function __construct(
        protected string $apiKey = '',
        protected string $model = 'gpt-image-2.5-sunburst',
        protected string $prompt = 'Remove the background completely and isolate the subject on a pure transparent background.',
        protected int $timeout = 30
    ) {}

    /**
     * Remove background from image binary using OpenAI Images Edits API.
     */
    public function removeBackground(string $imageBinaryRaw, string $format = 'png'): string
    {
        if (empty($imageBinaryRaw)) {
            throw new RuntimeException('Empty image binary provided for AI background removal.');
        }

        if (empty($this->apiKey)) {
            throw new RuntimeException('OpenAI API Key is not configured in Super Admin settings.');
        }

        $startTime = microtime(true);
        $url = 'https://api.openai.com/v1/images/edits';
        $outFormat = ($format === 'webp') ? 'webp' : 'png';

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$this->apiKey,
                ])
                ->attach('image', $imageBinaryRaw, 'product_image.png')
                ->post($url, [
                    'model' => $this->model,
                    'prompt' => $this->prompt,
                    'background' => 'transparent',
                    'output_format' => $outFormat,
                ]);

            $durationMs = round((microtime(true) - $startTime) * 1000, 2);

            if (! $response->successful()) {
                $errorBody = $response->body();
                Log::error("OpenAiImageRemovalDriver: API returned HTTP {$response->status()} in {$durationMs}ms: {$errorBody}");
                throw new RuntimeException("OpenAI Image API failed with HTTP status {$response->status()}: {$errorBody}");
            }

            $data = $response->json();
            $item = $data['data'][0] ?? null;

            if (empty($item)) {
                throw new RuntimeException('OpenAI Image API returned empty result data.');
            }

            // If base64 json is present
            if (! empty($item['b64_json'])) {
                $decoded = base64_decode($item['b64_json'], true);
                if ($decoded !== false && ! empty($decoded)) {
                    Log::info("OpenAiImageRemovalDriver: Successfully extracted b64 image in {$durationMs}ms (".strlen($decoded).' bytes)');

                    return $decoded;
                }
            }

            // If image URL is returned
            $outputUrl = $item['url'] ?? null;
            if (empty($outputUrl) || ! is_string($outputUrl)) {
                throw new RuntimeException('OpenAI Image API did not return a valid output image URL or base64 data.');
            }

            $downloadResponse = Http::timeout($this->timeout)->get($outputUrl);
            if (! $downloadResponse->successful() || empty($downloadResponse->body())) {
                throw new RuntimeException("Failed to download processed image from OpenAI ({$outputUrl}).");
            }

            $outputBytes = $downloadResponse->body();
            Log::info("OpenAiImageRemovalDriver: Successfully removed background via OpenAI ({$this->model}) in {$durationMs}ms (".strlen($outputBytes).' bytes)');

            return $outputBytes;
        } catch (\Throwable $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            Log::error("OpenAiImageRemovalDriver exception after {$durationMs}ms: ".$e->getMessage());

            throw $e;
        }
    }

    /**
     * Perform live health check on OpenAI API.
     * Uses models list endpoint to verify credentials with zero image generation cost.
     */
    public function healthCheck(): array
    {
        if (empty($this->apiKey)) {
            return [
                'status' => false,
                'message' => 'OpenAI API Key is not configured in Super Admin settings.',
                'latency_ms' => 0.0,
                'details' => [],
            ];
        }

        $start = microtime(true);

        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$this->apiKey,
                ])
                ->get('https://api.openai.com/v1/models');

            $latency = round((microtime(true) - $start) * 1000, 2);

            if ($response->successful()) {
                $data = $response->json() ?? [];

                return [
                    'status' => true,
                    'message' => "OpenAI API is active and connected. (Selected Model: {$this->model})",
                    'latency_ms' => $latency,
                    'details' => [
                        'models_count' => count($data['data'] ?? []),
                        'model' => $this->model,
                    ],
                ];
            }

            $error = $response->json('error.message') ?? $response->body();

            return [
                'status' => false,
                'message' => "OpenAI authentication failed with HTTP {$response->status()}: {$error}",
                'latency_ms' => $latency,
                'details' => ['status_code' => $response->status()],
            ];
        } catch (\Throwable $e) {
            $latency = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => false,
                'message' => 'OpenAI connection failed: '.$e->getMessage(),
                'latency_ms' => $latency,
                'details' => ['error' => $e->getMessage()],
            ];
        }
    }
}
