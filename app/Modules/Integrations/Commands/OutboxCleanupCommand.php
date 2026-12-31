<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Commands;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Services\OutboxService;
use Illuminate\Console\Command;

/**
 * Artisan command to cleanup old published and permanently-failed outbox events.
 * Scheduled in routes/console.php to run daily.
 */
class OutboxCleanupCommand extends Command
{
    protected $signature = 'outbox:cleanup
        {--days=30 : Number of days to keep completed events}';

    protected $description = 'Cleanup old published and permanently-failed outbox events';

    public function handle(): int
    {
        $daysToKeep = max(1, (int) $this->option('days'));
        $totalDeleted = 0;

        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            try {
                $tenant->run(function () use ($daysToKeep, &$totalDeleted) {
                    $deleted = app(OutboxService::class)->cleanup($daysToKeep);
                    $totalDeleted += $deleted;
                });
            } catch (\Throwable $e) {
                $this->warn("Tenant {$tenant->id} outbox cleanup error: {$e->getMessage()}");
            }
        }

        $this->info("Outbox cleanup complete. Deleted {$totalDeleted} event(s) older than {$daysToKeep} days.");

        return self::SUCCESS;
    }
}
