<?php

declare(strict_types=1);

namespace App\Ship\Jobs;

use App\Events\OutboxEventDispatched;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Services\IdempotencyService;
use App\Ship\Services\OutboxService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * OutboxPublisherJob polls pending outbox_events for a single tenant,
 * claims them with row-level locking (FOR UPDATE SKIP LOCKED),
 * processes each event, and marks it as published or failed.
 *
 * Unlike the OutboxPublisher + OutboxConsumer two-step pattern,
 * this job processes events inline — simpler for low-volume tenants.
 *
 * Uses IdempotencyService for duplicate prevention when dispatching
 * domain events.
 *
 * Scheduled via OutboxPublishCommand (routes/console.php).
 */
class OutboxPublisherJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 180;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public string $tenantId,
        public int $batchSize = 50,
    ) {}

    public function handle(OutboxService $outboxService, IdempotencyService $idempotencyService): void
    {
        $tenant = Tenant::find($this->tenantId);
        if (! $tenant) {
            Log::warning("OutboxPublisherJob: Tenant {$this->tenantId} not found, skipping.");

            return;
        }

        tenancy()->initialize($tenant);

        try {
            $claimed = $outboxService->claimPending($this->batchSize);

            if (empty($claimed)) {
                return;
            }

            $published = 0;
            $failed = 0;

            foreach ($claimed as $event) {
                $outboxService->markProcessing((int) $event->id);

                try {
                    // Idempotency: skip if this event_id was already dispatched
                    $isNew = $idempotencyService->tryProcess(
                        eventId: $event->event_id,
                        eventType: $event->event_type,
                        aggregateType: $event->aggregate_type,
                        aggregateId: $event->aggregate_id,
                    );

                    if (! $isNew) {
                        Log::info("OutboxPublisherJob: Event {$event->event_id} already processed (idempotent), marking published.");
                        $outboxService->markPublished((int) $event->id);
                        $published++;

                        continue;
                    }

                    // Dispatch domain event
                    $payload = json_decode($event->payload, true) ?? [];
                    $domainEvent = new OutboxEventDispatched(
                        eventId: $event->event_id,
                        eventType: $event->event_type,
                        aggregateType: $event->aggregate_type,
                        aggregateId: $event->aggregate_id,
                        payload: $payload,
                        tenantId: $event->tenant_id,
                    );

                    event($domainEvent);

                    $outboxService->markPublished((int) $event->id);
                    $published++;
                } catch (\Throwable $e) {
                    Log::error("OutboxPublisherJob: Event {$event->event_id} ({$event->event_type}) failed: {$e->getMessage()}", [
                        'exception' => $e,
                        'event_id' => $event->id,
                    ]);

                    $outboxService->markFailed((int) $event->id, $e->getMessage());
                    $failed++;
                }
            }

            Log::info("OutboxPublisherJob: Tenant {$this->tenantId} — {$published} published, {$failed} failed out of ".count($claimed).' claimed.');
        } finally {
            tenancy()->end();
        }
    }
}
