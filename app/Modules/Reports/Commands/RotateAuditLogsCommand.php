<?php

declare(strict_types=1);

namespace App\Modules\Reports\Commands;

use App\Modules\Reports\Actions\RotateAuditLogsAction;
use Illuminate\Console\Command;

class RotateAuditLogsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'audit-logs:rotate
                            {--months=6 : Number of months of logs to retain}
                            {--days= : Explicit number of days to retain (overrides months)}
                            {--tenant= : Specific tenant ID to prune logs for}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rotate and prune audit logs older than the specified retention window (default: 6 months / 180 days)';

    /**
     * Execute the console command.
     */
    public function handle(RotateAuditLogsAction $action): int
    {
        $daysOption = $this->option('days');
        if ($daysOption !== null && is_numeric($daysOption)) {
            $days = (int) $daysOption;
        } else {
            $months = (int) ($this->option('months') ?? 6);
            $days = $months * 30; // Approx 180 days for 6 months
        }

        $tenantId = $this->option('tenant');

        $this->info("Starting Audit Log rotation for records older than {$days} days (~".round($days / 30, 1).' months)...');

        $results = $action->execute($days, $tenantId);

        $totalPruned = 0;
        foreach ($results as $tenantKey => $count) {
            if (is_numeric($count)) {
                $totalPruned += (int) $count;
                $this->line("Tenant [{$tenantKey}]: Pruned {$count} old audit logs.");
            } else {
                $this->error("Tenant [{$tenantKey}]: {$count}");
            }
        }

        $this->info("Audit log rotation completed successfully. Total pruned records: {$totalPruned}");

        return self::SUCCESS;
    }
}
