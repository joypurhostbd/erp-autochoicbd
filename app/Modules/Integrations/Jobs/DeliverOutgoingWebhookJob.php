<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Jobs;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Models\Webhook;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Services\SsrfProtectionService;
use App\Ship\Services\WebhookSignatureService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Delivers an outgoing webhook event payload to a subscriber endpoint asynchronously.
 *
 * Enforces:
 * - Tenant isolation
 * - SSRF protection (rejects loopback/private/link-local networks)
 * - HMAC-SHA256 signature verification headers
 * - Bounded HTTP timeout (10s request, 5s connect)
 * - Bounded exponential backoff retry for 5xx/network errors
 * - Terminal handling for 4xx client errors (no unbounded retry)
 * - Safe logging (no secret tokens or sensitive credentials)
 */
class DeliverOutgoingWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 20;

    public int $tries = 3;

    /**
     * Seconds to wait before each retry attempt.
     */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public int|string $webhookId,
        public string $tenantId,
        public string $eventType,
        public array $payload,
        public string $deliveryId,
        public string $timestamp,
    ) {
        $this->onQueue('webhooks');
    }

    public function handle(
        IntegrationsRepositoryInterface $repository,
        WebhookSignatureService $signatureService,
        SsrfProtectionService $ssrfProtection,
    ): void {
        $tenant = Tenant::find($this->tenantId);
        if (! $tenant) {
            Log::warning("DeliverOutgoingWebhookJob: Tenant {$this->tenantId} not found, skipping webhook delivery.");

            return;
        }

        tenancy()->initialize($tenant);

        try {
            /** @var Webhook|null $webhook */
            $webhook = $repository->findWebhookById($this->webhookId);
            if (! $webhook || ! $webhook->is_active) {
                return;
            }

            // Verify webhook subscribes to this event
            $events = is_array($webhook->events) ? $webhook->events : [];
            if (! in_array($this->eventType, $events, true)) {
                return;
            }

            // SSRF Protection
            $allowPrivateForTesting = app()->environment('testing', 'local');
            try {
                $ssrfProtection->isSafeUrl($webhook->url, $allowPrivateForTesting);
            } catch (\InvalidArgumentException $e) {
                Log::warning('DeliverOutgoingWebhookJob: SSRF protection blocked target URL', [
                    'webhook_id' => $webhook->id,
                    'tenant_id' => $this->tenantId,
                    'reason' => $e->getMessage(),
                ]);
                $repository->recordWebhookDelivery($webhook, 400);

                return;
            }

            $wrappedPayload = [
                'event_id' => $this->deliveryId,
                'event_type' => $this->eventType,
                'occurred_at' => $this->timestamp,
                'tenant_id' => $this->tenantId,
                'version' => '1.0',
                'data' => $this->payload,
            ];

            $body = json_encode($wrappedPayload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $secret = (string) ($webhook->secret ?? '');
            $signature = $secret !== '' ? $signatureService->sign($body, $secret) : '';

            $headers = [
                'Content-Type' => 'application/json',
                'User-Agent' => 'MaccPro-Webhook-Delivery/1.0',
                'X-MaccPro-Event' => $this->eventType,
                'X-MaccPro-Signature' => $signature,
                'X-MaccPro-Delivery-Id' => $this->deliveryId,
                'X-MaccPro-Timestamp' => $this->timestamp,
            ];

            $startTime = microtime(true);
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->withHeaders($headers)
                ->withBody($body, 'application/json')
                ->post($webhook->url);

            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            $statusCode = $response->status();

            $repository->recordWebhookDelivery($webhook, $statusCode);

            Log::info('Outgoing webhook delivered', [
                'webhook_id' => $webhook->id,
                'delivery_id' => $this->deliveryId,
                'event_type' => $this->eventType,
                'status_code' => $statusCode,
                'duration_ms' => $durationMs,
            ]);

            if ($response->successful()) {
                return;
            }

            if ($response->clientError()) {
                // 4xx client errors (e.g. 400, 401, 403, 404, 422) are terminal; do not retry
                Log::warning('Outgoing webhook rejected with client error (non-retryable)', [
                    'webhook_id' => $webhook->id,
                    'delivery_id' => $this->deliveryId,
                    'event_type' => $this->eventType,
                    'status_code' => $statusCode,
                ]);

                return;
            }

            // 5xx server errors or other unexpected statuses — throw to trigger bounded queue retry
            throw new RuntimeException("Webhook endpoint returned HTTP {$statusCode}");
        } catch (Throwable $e) {
            if (isset($webhook) && ! isset($statusCode)) {
                $repository->recordWebhookDelivery($webhook, 0);
            }

            Log::error('Outgoing webhook delivery failed with exception', [
                'webhook_id' => $this->webhookId,
                'delivery_id' => $this->deliveryId,
                'event_type' => $this->eventType,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        } finally {
            tenancy()->end();
        }
    }
}
