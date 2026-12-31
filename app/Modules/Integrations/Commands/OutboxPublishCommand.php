<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Commands;

use App\Modules\Integrations\Jobs\OutboxPublisher;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;

/**
 * Artisan command to dispatch OutboxPublisher jobs for all tenants.
 * Scheduled in routes/console.php to run every minute.
 */
class OutboxPublishCommand extends Command
{
    protected $signature = 'outbox:publish
        {--limit=50 : Max events to claim per tenant per run}
        {--tenant= : Run for a specific tenant ID only}';

    protected $description = 'Dispatch OutboxPublisher jobs to process pending outbox events';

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
                OutboxPublisher::dispatch(
                    tenantId: $tenant->id,
                    batchSize: $limit,
                )->onQueue('outbox');
                $dispatched++;
            } catch (\Throwable $e) {
                $this->warn("Failed to dispatch OutboxPublisher for tenant {$tenant->id}: {$e->getMessage()}");
            }
        }

        $this->info("Outbox: Dispatched publisher jobs for {$dispatched} tenant(s).");

        return self::SUCCESS;
    }
}
