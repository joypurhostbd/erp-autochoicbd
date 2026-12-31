<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Commands;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Jobs\OutboxPublisherJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Artisan command to dispatch OutboxPublisherJob for all tenants.
 * Uses the Ship-layer job that integrates IdempotencyService
 * for duplicate event prevention.
 *
 * Scheduled in routes/console.php to run every minute.
 *
 * This is an alternative to OutboxPublishCommand — both commands
 * can coexist. OutboxPublishCommand dispatches the legacy
 * OutboxPublisher + OutboxConsumer two-step pattern, while this
 * command dispatches the single-step OutboxPublisherJob that
 * processes events inline with idempotency checks.
 */
class ProcessOutboxCommand extends Command
{
    protected $signature = 'outbox:process
        {--limit=50 : Max events to claim per tenant per run}
        {--tenant= : Run for a specific tenant ID only}';

    protected $description = 'Dispatch OutboxPublisherJob to process pending outbox events with idempotency';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $specificTenant = $this->option('tenant');

        if ($specificTenant) {
            $tenants = Tenant::where('id', $specificTenant)->get();
            if ($tenants->isEmpty()) {
                $this->error("Tenant {$specificTenant} not found.");

                return self::FAILURE;
            }
        } else {
            $tenants = Tenant::all();
        }

        $dispatched = 0;

        foreach ($tenants as $tenant) {
            try {
                $hasPending = false;
                try {
                    tenancy()->initialize($tenant);
                    if (Schema::hasTable('outbox_events')) {
                        $hasPending = DB::table('outbox_events')
                            ->where('status', 'pending')
                            ->exists();
                    }
                } finally {
                    tenancy()->end();
                }

                if (! $hasPending) {
                    continue;
                }

                OutboxPublisherJob::dispatch(
                    tenantId: $tenant->id,
                    batchSize: $limit,
                )->onQueue('outbox');
                $dispatched++;
            } catch (\Throwable $e) {
                $this->warn("Failed to dispatch OutboxPublisherJob for tenant {$tenant->id}: {$e->getMessage()}");
            }
        }

        $this->info("Outbox: Dispatched publisher jobs for {$dispatched} tenant(s).");

        return self::SUCCESS;
    }
}
