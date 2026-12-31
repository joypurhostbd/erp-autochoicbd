<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Services\Backup\SystemBackupService;
use Illuminate\Console\Command;
use Throwable;

class CleanSystemBackupsCommand extends Command
{
    protected $signature = 'backup:clean 
                            {--days=30 : Delete backups older than specified days}
                            {--keep=10 : Minimum number of recent backups to preserve}
                            {--tenant= : Specific Tenant ID to prune}
                            {--temp-hours=24 : Max age in hours for orphaned temp folders}
                            {--clean-junk-only : Only purge temporary junk and orphaned artifacts without pruning retention backups}';

    protected $description = 'Prune expired backup archives honoring Parent-Protection Matrix & purge orphaned storage junk';

    public function handle(SystemBackupService $backupService): int
    {
        $days = (int) $this->option('days');
        $keep = (int) $this->option('keep');
        $tenantId = $this->option('tenant') ? (string) $this->option('tenant') : null;
        $tempHours = (int) ($this->option('temp-hours') ?: 24);
        $junkOnly = (bool) $this->option('clean-junk-only');

        $this->info('🧹 Running self-healing backup storage cleaner...');

        try {
            // 1. Clean Junk Artifacts (Orphaned Temp Dirs, Stray .part files, Stale Failed records)
            $junkStats = $backupService->cleanJunkArtifacts($tempHours);

            $this->line("  • Orphaned temp directories removed: {$junkStats['orphaned_temp_dirs_deleted']}");
            $this->line("  • Stray/partial files deleted: {$junkStats['stray_files_deleted']}");
            $this->line("  • Stale failed records purged: {$junkStats['failed_backups_purged']}");
            $this->line("  • Total disk space reclaimed: {$junkStats['freed_formatted']}");

            if ($junkOnly) {
                $this->info('✅ Junk storage cleanup completed successfully.');

                return self::SUCCESS;
            }

            // 2. Prune Expired Backups Honoring Parent-Protection Matrix
            $this->newLine();
            $this->info("Pruning expired backup archives (Keep: {$keep}, Max Days: {$days})...");

            $deletedIds = $backupService->pruneExpiredBackups($keep, $days, $tenantId);

            if (empty($deletedIds)) {
                $this->info('No expired backups eligible for pruning.');
            } else {
                $count = count($deletedIds);
                $this->info("✅ Successfully pruned {$count} expired backup(s).");
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Failed cleaning backups: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
