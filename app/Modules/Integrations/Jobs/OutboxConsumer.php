<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Jobs;

use App\Events\OutboxEventDispatched;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Services\IdempotencyService;
use App\Ship\Services\OutboxService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

/**
 * OutboxConsumer processes a single outbox event.
 *
 * It is idempotent — safe to retry. The event is already claimed
 * (status='processing') by OutboxPublisher before this job is dispatched.
 *
 * On success: marks event as 'published'.
 * On failure: marks event as 'failed' with error_message and schedules retry with backoff.
 *
 * Uses IdempotencyService to prevent duplicate domain event dispatch.
 */
class OutboxConsumer implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 60;

    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     * Exponential backoff: 30s, 2m, 5m.
     */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public int $eventId,
        public string $tenantId,
    ) {}

    public function handle(OutboxService $outboxService, IdempotencyService $idempotencyService): void
    {
        // Initialize tenancy
        $tenant = Tenant::find($this->tenantId);
        if (! $tenant) {
            Log::warning("OutboxConsumer: Tenant {$this->tenantId} not found, skipping event {$this->eventId}.");

            return;
        }

        tenancy()->initialize($tenant);

        try {
            $event = DB::table('outbox_events')->where('id', $this->eventId)->first();

            if (! $event) {
                Log::warning("OutboxConsumer: Event {$this->eventId} not found.");

                return;
            }

            // Idempotent check: if already published, skip
            if ($event->status === 'published') {
                Log::info("OutboxConsumer: Event {$this->eventId} already published, skipping.");

                return;
            }

            // Use IdempotencyService to prevent duplicate domain event dispatch
            $isNew = $idempotencyService->tryProcess(
                eventId: $event->event_id,
                eventType: $event->event_type,
                aggregateType: $event->aggregate_type,
                aggregateId: $event->aggregate_id,
            );

            if (! $isNew) {
                Log::info("OutboxConsumer: Event {$this->eventId} already processed (idempotent), marking published.");
                $outboxService->markPublished($this->eventId);

                return;
            }

            // Process the event
            $this->processEvent($event);

            // Mark as published
            $outboxService->markPublished($this->eventId);

            Log::info("OutboxConsumer: Event {$this->eventId} ({$event->event_type}) published successfully.");
        } catch (\Throwable $e) {
            Log::error("OutboxConsumer: Event {$this->eventId} failed: {$e->getMessage()}", [
                'exception' => $e,
            ]);

            $outboxService->markFailed($this->eventId, $e->getMessage());

            // Re-throw so Laravel's queue retry mechanism can also retry the job
            throw $e;
        } finally {
            tenancy()->end();
        }
    }

    /**
     * Process the outbox event by dispatching it to the Laravel event system.
     *
     * This is the core "publishing" logic. The event type string is used
     * to fire a generic event that listeners can subscribe to.
     */
    private function processEvent(object $event): void
    {
        $payload = json_decode($event->payload, true) ?? [];

        // Dispatch as a generic domain event that listeners can subscribe to.
        // Using event() broadcast — any registered listeners for this event_type will fire.
        $domainEvent = new OutboxEventDispatched(
            eventId: $event->event_id,
            eventType: $event->event_type,
            aggregateType: $event->aggregate_type,
            aggregateId: $event->aggregate_id,
            payload: $payload,
            tenantId: $event->tenant_id,
        );

        event($domainEvent);
    }
}
