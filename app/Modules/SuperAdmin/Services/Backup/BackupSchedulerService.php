<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services\Backup;

use App\Modules\SuperAdmin\Models\SystemBackupSchedule;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;
use Throwable;

class BackupSchedulerService
{
    /**
     * Dynamically register configured backup tasks to the Artisan Scheduler.
     */
    public static function scheduleTasks(): void
    {
        try {
            if (! Schema::connection('central')->hasTable('system_backup_schedules')) {
                return;
            }

            $config = SystemBackupSchedule::first();
            if (! $config) {
                return;
            }

            // 1. Primary Automated Backup Schedule
            if ($config->is_active) {
                $command = sprintf(
                    'backup:system --scope=%s --type=%s --mode=%s --destinations=%s',
                    $config->scope,
                    $config->type,
                    $config->mode,
                    $config->destinations ?: 'all'
                );

                $event = Schedule::command($command);

                switch ($config->frequency) {
                    case 'hourly':
                        $event->hourly();
                        break;
                    case 'weekly':
                        $event->weeklyOn((int) $config->day_of_week, $config->time ?: '03:15');
                        break;
                    case 'monthly':
                        $event->monthlyOn((int) $config->day_of_month, $config->time ?: '03:15');
                        break;
                    case 'daily':
                    default:
                        $event->dailyAt($config->time ?: '03:15');
                        break;
                }

                $event->withoutOverlapping(180)
                    ->appendOutputTo(storage_path('logs/backup-system-inc.log'));
            }

            // 2. Periodic Full Base Snapshot (JetBackup GFS: companion full base to seal incremental chains)
            $isIncrementalWithFull = ($config->strategy === 'incremental_with_full' || (! $config->strategy && $config->mode === 'incremental')) && $config->full_backup_enabled;
            if ($config->is_active && $isIncrementalWithFull) {
                $fullCommand = sprintf(
                    'backup:system --scope=%s --type=%s --mode=full --destinations=%s',
                    $config->scope,
                    $config->type,
                    $config->destinations ?: 'all'
                );

                $fullEvent = Schedule::command($fullCommand);

                if ($config->full_backup_frequency === 'monthly') {
                    $fullEvent->monthlyOn((int) $config->full_backup_day_of_month, $config->full_backup_time ?: '01:00');
                } else {
                    $fullEvent->weeklyOn((int) $config->full_backup_day_of_week, $config->full_backup_time ?: '01:00');
                }

                $fullEvent->withoutOverlapping(240)
                    ->appendOutputTo(storage_path('logs/backup-system-full.log'));
            }

            // 3. Automated Retention Policy Pruner
            if ($config->retention_enabled) {
                $cleanCommand = sprintf(
                    'backup:clean --days=%d --keep=%d',
                    $config->retention_days ?: 30,
                    $config->keep_minimum_count ?: 14
                );

                Schedule::command($cleanCommand)
                    ->dailyAt($config->prune_time ?: '04:30')
                    ->withoutOverlapping(60)
                    ->appendOutputTo(storage_path('logs/backup-clean.log'));
            }
        } catch (Throwable $e) {
            // Silently swallow in console schedule bootstrap so scheduler never crashes
        }
    }
}
