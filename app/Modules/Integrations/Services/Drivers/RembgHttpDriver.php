<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services\Drivers;

use App\Ship\Contracts\ImageBackgroundRemovalInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class RembgHttpDriver implements ImageBackgroundRemovalInterface
{
    public function __construct(
        protected string $endpoint,
        protected string $apiKey = '',
        protected string $apiMode = 'openai_compatible',
        protected string $model = 'rembg',
        protected int $timeout = 15
    ) {}

    /**
     * Remove background from image binary using remote rembg microservice.
     * Supports both OpenAI-compatible API protocol and legacy rembg /api/remove protocol.
     */
    public function removeBackground(string $imageBinaryRaw, string $format = 'png'): string
    {
        if (empty($imageBinaryRaw)) {
            throw new RuntimeException('Empty image binary provided for AI background removal.');
        }

        if (empty($this->endpoint)) {
            throw new RuntimeException('AI background removal endpoint is not configured in settings.');
        }

        $startTime = microtime(true);
        $outFormat = ($format === 'webp') ? 'webp' : 'png';

        if ($this->apiMode === 'legacy') {
            return $this->processLegacyRembg($imageBinaryRaw, $outFormat, $startTime);
        }

        return $this->processOpenAiCompatible($imageBinaryRaw, $outFormat, $startTime);
    }

    /**
     * Process image removal using OpenAI-compatible (/v1/images/edits) specification.
     */
    protected function processOpenAiCompatible(string $imageBinaryRaw, string $format, float $startTime): string
    {
        $url = $this->resolveOpenAiEditsUrl($this->endpoint);

        $headers = [];
        if (! empty($this->apiKey)) {
            $headers['Authorization'] = 'Bearer '.$this->apiKey;
            $headers['X-API-Key'] = $this->apiKey;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($headers)
                ->attach('image', $imageBinaryRaw, 'product_image.png')
                ->post($url, [
                    'model' => $this->model,
                    'prompt' => 'Remove background completely and isolate foreground subject with transparency',
                    'background' => 'transparent',
                    'output_format' => $format,
                    'response_format' => 'b64_json',
                ]);

            $durationMs = round((microtime(true) - $startTime) * 1000, 2);

            if (! $response->successful()) {
                $errorBody = $response->body();
                Log::error("RembgHttpDriver [OpenAI-Compatible]: API returned HTTP {$response->status()} in {$durationMs}ms: {$errorBody}");
                throw new RuntimeException("AI Background Removal (OpenAI-compatible) failed with HTTP status {$response->status()}: {$errorBody}");
            }

            // 1. Check for standard OpenAI JSON payload
            $contentType = (string) $response->header('Content-Type');
            if (str_contains($contentType, 'application/json')) {
                $data = $response->json();
                $item = $data['data'][0] ?? null;

                if (! empty($item['b64_json'])) {
                    $decoded = base64_decode($item['b64_json'], true);
                    if ($decoded !== false && ! empty($decoded)) {
                        Log::info("RembgHttpDriver [OpenAI-Compatible]: Decoded b64 image in {$durationMs}ms (".strlen($decoded).' bytes)');

                        return $decoded;
                    }
                }

                $outputUrl = $item['url'] ?? null;
                if (! empty($outputUrl) && is_string($outputUrl)) {
                    $dlResponse = Http::timeout($this->timeout)->get($outputUrl);
                    if ($dlResponse->successful() && ! empty($dlResponse->body())) {
                        Log::info("RembgHttpDriver [OpenAI-Compatible]: Downloaded image from URL in {$durationMs}ms (".strlen($dlResponse->body()).' bytes)');

                        return $dlResponse->body();
                    }
                }
            }

            // 2. Direct binary fallback (if the microservice streamed the raw image)
            $outputBytes = $response->body();
            if (! empty($outputBytes)) {
                Log::info("RembgHttpDriver [OpenAI-Compatible]: Received direct binary response in {$durationMs}ms (".strlen($outputBytes).' bytes)');

                return $outputBytes;
            }

            throw new RuntimeException('AI Background Removal service returned an empty response.');
        } catch (\Throwable $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            Log::error("RembgHttpDriver [OpenAI-Compatible] exception after {$durationMs}ms: ".$e->getMessage());

            throw $e;
        }
    }

    /**
     * Process image removal using legacy danielgatis/rembg (/api/remove) specification.
     */
    protected function processLegacyRembg(string $imageBinaryRaw, string $format, float $startTime): string
    {
        $headers = [];
        if (! empty($this->apiKey)) {
            $headers['X-API-Key'] = $this->apiKey;
            $headers['Authorization'] = 'Bearer '.$this->apiKey;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($headers)
                ->attach('file', $imageBinaryRaw, 'product_image.'.$format)
                ->post($this->endpoint);

            $durationMs = round((microtime(true) - $startTime) * 1000, 2);

            if (! $response->successful()) {
                $errorBody = $response->body();
                Log::error("RembgHttpDriver [Legacy]: API returned HTTP {$response->status()} in {$durationMs}ms: {$errorBody}");
                throw new RuntimeException("AI Background Removal failed with HTTP status {$response->status()}: {$errorBody}");
            }

            $outputBytes = $response->body();
            if (empty($outputBytes)) {
                throw new RuntimeException('AI Background Removal service returned an empty response.');
            }

            Log::info("RembgHttpDriver [Legacy]: Successfully removed background in {$durationMs}ms (".strlen($outputBytes).' bytes returned)');

            return $outputBytes;
        } catch (\Throwable $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            Log::error("RembgHttpDriver [Legacy] exception after {$durationMs}ms: ".$e->getMessage());

            throw $e;
        }
    }

    /**
     * Perform live health check on the AI backend service.
     */
    public function healthCheck(): array
    {
        if (empty($this->endpoint)) {
            return [
                'status' => false,
                'message' => 'AI Endpoint URL is not configured.',
                'latency_ms' => 0.0,
                'details' => [],
            ];
        }

        $headers = [];
        if (! empty($this->apiKey)) {
            $headers['Authorization'] = 'Bearer '.$this->apiKey;
            $headers['X-API-Key'] = $this->apiKey;
        }

        $start = microtime(true);

        if ($this->apiMode === 'openai_compatible') {
            return $this->healthCheckOpenAiCompatible($headers, $start);
        }

        return $this->healthCheckLegacy($headers, $start);
    }

    /**
     * Health check for OpenAI-compatible microservice.
     */
    protected function healthCheckOpenAiCompatible(array $headers, float $start): array
    {
        $modelsUrl = $this->resolveOpenAiModelsUrl($this->endpoint);

        try {
            $response = Http::timeout(5)->withHeaders($headers)->get($modelsUrl);
            $latency = round((microtime(true) - $start) * 1000, 2);

            if ($response->successful()) {
                $json = $response->json() ?? [];

                return [
                    'status' => true,
                    'message' => "Connection successful. OpenAI-compatible AI microservice is online (Model: {$this->model}).",
                    'latency_ms' => $latency,
                    'details' => is_array($json) ? $json : ['raw' => $response->body()],
                ];
            }

            // Fallback: try root or /health
            $healthUrl = $this->resolveFallbackHealthUrl($this->endpoint);
            $probe = Http::timeout(5)->withHeaders($headers)->get($healthUrl);
            $probeLatency = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => $probe->status() < 500,
                'message' => $probe->successful()
                    ? 'Connection successful via fallback health check.'
                    : "Service responded with HTTP {$probe->status()}",
                'latency_ms' => $probeLatency,
                'details' => ['status_code' => $probe->status()],
            ];
        } catch (\Throwable $e) {
            $latency = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => false,
                'message' => 'Connection failed: '.$e->getMessage(),
                'latency_ms' => $latency,
                'details' => ['error' => $e->getMessage()],
            ];
        }
    }

    /**
     * Health check for legacy rembg standalone service.
     */
    protected function healthCheckLegacy(array $headers, float $start): array
    {
        $healthUrl = $this->resolveFallbackHealthUrl($this->endpoint);

        try {
            $response = Http::timeout(5)->withHeaders($headers)->get($healthUrl);
            $latency = round((microtime(true) - $start) * 1000, 2);

            if ($response->successful()) {
                $json = $response->json() ?? [];

                return [
                    'status' => true,
                    'message' => 'Connection successful. AI VPS is online and healthy.',
                    'latency_ms' => $latency,
                    'details' => is_array($json) ? $json : ['raw' => $response->body()],
                ];
            }

            $probe = Http::timeout(5)->withHeaders($headers)->get($this->endpoint);
            $probeLatency = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => $probe->status() < 500,
                'message' => "Service responded with HTTP {$probe->status()}",
                'latency_ms' => $probeLatency,
                'details' => ['status_code' => $probe->status()],
            ];
        } catch (\Throwable $e) {
            $latency = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => false,
                'message' => 'Connection failed: '.$e->getMessage(),
                'latency_ms' => $latency,
                'details' => ['error' => $e->getMessage()],
            ];
        }
    }

    /**
     * Normalize URL for OpenAI-compatible /v1/images/edits endpoint.
     */
    protected function resolveOpenAiEditsUrl(string $endpoint): string
    {
        $trimmed = rtrim($endpoint, '/');
        if (str_ends_with($trimmed, '/images/edits')) {
            return $trimmed;
        }

        if (str_ends_with($trimmed, '/v1')) {
            return "{$trimmed}/images/edits";
        }

        return "{$trimmed}/v1/images/edits";
    }

    /**
     * Normalize URL for OpenAI-compatible /v1/models endpoint.
     */
    protected function resolveOpenAiModelsUrl(string $endpoint): string
    {
        $trimmed = rtrim($endpoint, '/');
        if (str_ends_with($trimmed, '/images/edits')) {
            $base = preg_replace('#/images/edits$#', '', $trimmed);

            return "{$base}/models";
        }

        if (str_ends_with($trimmed, '/v1')) {
            return "{$trimmed}/models";
        }

        return "{$trimmed}/v1/models";
    }

    /**
     * Normalize URL for fallback /health probe.
     */
    protected function resolveFallbackHealthUrl(string $endpoint): string
    {
        $parsed = parse_url($endpoint);
        $scheme = $parsed['scheme'] ?? 'http';
        $host = $parsed['host'] ?? '127.0.0.1';
        $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';

        return "{$scheme}://{$host}{$port}/health";
    }

    /**
     * Discover available AI models from remote OpenAI-compatible microservice.
     *
     * @return array{success: bool, models: array<int, string>, recommended: ?string, message: string}
     */
    public function discoverModels(): array
    {
        if (empty($this->endpoint)) {
            return [
                'success' => false,
                'models' => [],
                'recommended' => null,
                'message' => 'Endpoint URL is required to auto-detect models.',
            ];
        }

        $modelsUrl = $this->resolveOpenAiModelsUrl($this->endpoint);
        $headers = [];
        if (! empty($this->apiKey)) {
            $headers['Authorization'] = 'Bearer '.$this->apiKey;
            $headers['X-API-Key'] = $this->apiKey;
        }

        try {
            $response = Http::timeout(6)->withHeaders($headers)->get($modelsUrl);

            if ($response->successful()) {
                $json = $response->json() ?? [];
                $rawModels = $json['data'] ?? (isset($json[0]) ? $json : []);
                $modelIds = [];

                if (is_array($rawModels)) {
                    foreach ($rawModels as $item) {
                        if (is_array($item) && ! empty($item['id'])) {
                            $modelIds[] = (string) $item['id'];
                        } elseif (is_string($item) && ! empty($item)) {
                            $modelIds[] = $item;
                        }
                    }
                }

                $modelIds = array_values(array_unique(array_filter($modelIds)));

                if (! empty($modelIds)) {
                    // Smart recommendation: prefer birefnet, rembg, u2net if present, else first
                    $recommended = $modelIds[0];
                    foreach ($modelIds as $id) {
                        if (stripos($id, 'birefnet') !== false || stripos($id, 'rembg') !== false || stripos($id, 'u2net') !== false) {
                            $recommended = $id;
                            break;
                        }
                    }

                    return [
                        'success' => true,
                        'models' => $modelIds,
                        'recommended' => $recommended,
                        'message' => 'Successfully detected '.count($modelIds).' model(s) from remote microservice.',
                    ];
                }
            }

            return [
                'success' => false,
                'models' => [],
                'recommended' => null,
                'message' => "Remote server responded with HTTP {$response->status()} or empty model list.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'models' => [],
                'recommended' => null,
                'message' => 'Failed to connect to models endpoint: '.$e->getMessage(),
            ];
        }
    }
}
