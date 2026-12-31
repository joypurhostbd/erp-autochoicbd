<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Jobs;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Services\OutboxService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * OutboxPublisher polls pending outbox_events for each tenant,
 * claims them with row-level locking (FOR UPDATE SKIP LOCKED),
 * and dispatches an OutboxConsumer job for each event.
 *
 * This job is dispatched by the OutboxPublishCommand artisan command
 * on a scheduled interval (everyMinute via routes/console.php).
 */
class OutboxPublisher implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 120;

    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $backoff = 30;

    public function __construct(
        public string $tenantId,
        public int $batchSize = 50,
    ) {}

    public function handle(OutboxService $outboxService): void
    {
        // Initialize tenancy for this tenant
        $tenant = Tenant::find($this->tenantId);
        if (! $tenant) {
            Log::warning("OutboxPublisher: Tenant {$this->tenantId} not found, skipping.");

            return;
        }

        tenancy()->initialize($tenant);

        try {
            $claimed = $outboxService->claimPending($this->batchSize);

            if (empty($claimed)) {
                return;
            }

            foreach ($claimed as $event) {
                // Mark as processing
                $outboxService->markProcessing((int) $event->id);

                // Dispatch consumer job for this event
                OutboxConsumer::dispatch(
                    eventId: (int) $event->id,
                    tenantId: $this->tenantId,
                )->onQueue('outbox');
            }

            Log::info('OutboxPublisher: Dispatched '.count($claimed)." outbox events for tenant {$this->tenantId}.");
        } finally {
            tenancy()->end();
        }
    }
}
