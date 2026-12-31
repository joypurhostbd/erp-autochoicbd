<?php

declare(strict_types=1);

namespace App\Modules\Settings\Commands;

use App\Modules\Settings\Actions\RotateLogsAction;
use Illuminate\Console\Command;

/**
 * Console command to rotate and prune application log files.
 * Scheduled in routes/console.php to run daily.
 */
class RotateLogsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'logs:rotate
                            {--days=30 : Number of days of logs to retain (default: 30)}
                            {--max-size=10 : Maximum size in MB before active log files are rotated (default: 10MB)}
                            {--dry-run : Simulate the rotation without modifying or deleting files}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rotate and prune application log files older than the specified retention window (default: 30 days)';

    /**
     * Execute the console command.
     */
    public function handle(RotateLogsAction $action): int
    {
        $days = max(1, (int) $this->option('days'));
        $maxSizeMb = max(1, (int) $this->option('max-size'));
        $maxSizeBytes = $maxSizeMb * 1024 * 1024;
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->warn('[DRY-RUN MODE] Simulating log rotation without modifying files...');
        }

        $this->info("Scanning logs for files older than {$days} days and active logs larger than {$maxSizeMb} MB...");

        $report = $action->execute($days, $maxSizeBytes, $dryRun);

        $this->line("Scanned files: {$report['scanned_files_count']}");

        if (! empty($report['rotated_files'])) {
            $this->info(sprintf('%s active log file(s):', $dryRun ? 'Would rotate' : 'Rotated'));
            foreach ($report['rotated_files'] as $rotated) {
                $this->line(" - {$rotated['original']} -> {$rotated['target']}");
            }
        } else {
            $this->line('No active log files required size-based rotation.');
        }

        if (! empty($report['pruned_files'])) {
            $this->info(sprintf('%s %d expired log file(s):', $dryRun ? 'Would prune' : 'Pruned', count($report['pruned_files'])));
            foreach ($report['pruned_files'] as $pruned) {
                $sizeKb = round($pruned['size_bytes'] / 1024, 2);
                $this->line(" - {$pruned['path']} ({$sizeKb} KB, modified {$pruned['last_modified']})");
            }
        } else {
            $this->line("No log files older than {$days} days found.");
        }

        $freedMb = round($report['freed_bytes'] / (1024 * 1024), 2);
        $this->info("Total disk space freed: {$freedMb} MB");

        if (! empty($report['errors'])) {
            $this->error('Errors encountered during log rotation:');
            foreach ($report['errors'] as $error) {
                $this->error(" - {$error}");
            }

            return self::FAILURE;
        }

        $this->info('Log rotation completed successfully.');

        return self::SUCCESS;
    }
}
