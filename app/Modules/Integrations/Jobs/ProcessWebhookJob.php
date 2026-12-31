<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Jobs;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Models\Webhook;
use App\Modules\Integrations\Models\WooCommerceWebhookEvent;
use App\Modules\Integrations\Services\WooCommerceSyncService;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Services\IdempotencyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;

/**
 * Processes a persisted WooCommerce webhook event asynchronously.
 *
 * The job re-initializes tenancy for the target tenant, guards against
 * duplicate deliveries via IdempotencyService, and delegates the actual
 * payload handling to WooCommerceSyncService. Failures are rethrown so the
 * queue retries with bounded backoff; the sync service tracks attempts and
 * terminal failure state on the WooCommerceWebhookEvent record.
 */
class ProcessWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;

    public int $tries = 3;

    /**
     * Seconds to wait before each retry attempt.
     */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public string $tenantId,
        public int $eventId,
    ) {}

    public function handle(
        IntegrationsRepositoryInterface $repository,
        IdempotencyService $idempotency,
        WooCommerceSyncService $syncService,
    ): void {
        $tenant = Tenant::find($this->tenantId);
        if (! $tenant) {
            return;
        }

        tenancy()->initialize($tenant);

        try {
            $event = $repository->findWooCommerceWebhookEvent($this->eventId);
            if (! $event) {
                return;
            }

            // Already fully processed — nothing to do.
            if ($event->status === 'processed') {
                return;
            }

            // Idempotency guard against duplicate deliveries of the same event.
            // The key is tenant-scoped because processed_events.event_id is globally unique.
            $idempotencyKey = $this->tenantId.':'.($event->event_id ?? (string) $event->id);
            if (! $idempotency->tryProcess($idempotencyKey, $event->event_type ?? 'woocommerce.webhook')) {
                // Already claimed by a prior run. Only skip when that run actually
                // completed; otherwise this is a retry after a failed attempt and
                // we must fall through and reprocess.
                $event->refresh();
                if ($event->status === 'processed') {
                    return;
                }
            }

            $config = $repository->findWooCommerceSyncConfig();
            if (! $config) {
                throw new RuntimeException("WooCommerce sync config not found for tenant {$this->tenantId}.");
            }

            $result = $syncService->processWebhook(
                config: $config,
                payload: is_array($event->payload) ? $event->payload : [],
                topic: $event->event_type,
                eventId: $event->event_id,
            );

            if (! ($result['success'] ?? false)) {
                // The sync service already recorded the failure (status/attempts/error);
                // rethrow so the queue retries this job.
                throw new RuntimeException($result['message'] ?? 'Webhook processing failed.');
            }
        } finally {
            tenancy()->end();
        }
    }
}
