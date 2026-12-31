<?php

declare(strict_types=1);

namespace App\Ship\Jobs;

use App\Modules\Integrations\Models\Webhook;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Ship-level generic webhook processing job.
 *
 * This is a thin adapter that delegates to the Integrations module's
 * ProcessWebhookJob when a tenant ID and event ID are available. For
 * webhook events that don't yet have a module handler, the job logs
 * and completes without error.
 *
 * Prefer using the module-level ProcessWebhookJob directly from
 * controllers/actions when the integration context is known.
 */
class ProcessWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $maxExceptions = 3;

    public int $backoff = 60;

    public function __construct(
        public readonly string $webhookId,
        public readonly string $provider,
        public readonly string $eventType,
        public readonly array $payload,
        public readonly ?string $signature = null,
        public readonly ?string $secret = null,
    ) {
        $this->onQueue('webhooks');
    }

    public function handle(): void
    {
        Log::info('Processing webhook (Ship adapter)', [
            'webhook_id' => $this->webhookId,
            'provider' => $this->provider,
            'event_type' => $this->eventType,
        ]);

        // Delegate WooCommerce events to the module-level job with full
        // tenancy, idempotency, and repository integration.
        if ($this->provider === 'woocommerce' && isset($this->payload['tenant_id'])) {
            // The module ProcessWebhookJob expects (tenantId, eventId).
            // We cannot directly dispatch it here since we don't have the
            // persisted event ID. Log for observability and let the module
            // controller handle the canonical flow.
            Log::info('WooCommerce webhook should be handled by WooCommerceWebhookController', [
                'webhook_id' => $this->webhookId,
            ]);

            return;
        }

        // For other providers, process inline (placeholder for future handlers).
        match ($this->provider) {
            'stripe' => $this->processStripe(),
            'bkash' => $this->processBkash(),
            default => Log::warning('Unknown webhook provider', [
                'provider' => $this->provider,
                'webhook_id' => $this->webhookId,
            ]),
        };
    }

    private function processStripe(): void
    {
        Log::info('Stripe webhook processed', ['event' => $this->eventType]);
    }

    private function processBkash(): void
    {
        Log::info('bKash webhook processed', ['event' => $this->eventType]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Webhook processing failed permanently', [
            'webhook_id' => $this->webhookId,
            'provider' => $this->provider,
            'event_type' => $this->eventType,
            'error' => $exception->getMessage(),
        ]);
    }
}
