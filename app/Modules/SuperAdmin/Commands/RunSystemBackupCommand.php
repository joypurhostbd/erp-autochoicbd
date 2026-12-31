<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Dtos\BackupRequestDTO;
use App\Modules\SuperAdmin\Jobs\ProcessSystemBackupJob;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\Backup\SystemBackupService;
use Illuminate\Console\Command;
use Throwable;

class RunSystemBackupCommand extends Command
{
    protected $signature = 'backup:system 
                            {--scope=system_wide : system_wide, central_only, single_tenant, batch_tenants}
                            {--tenant= : Specific Tenant ID for single_tenant scope}
                            {--tenants= : Comma separated tenant IDs for batch_tenants scope}
                            {--type=all : all, db, files}
                            {--mode=incremental : full, incremental}
                            {--destinations=all : Comma separated destination IDs or "all"}
                            {--sync : Run synchronously in CLI}';

    protected $description = 'Execute disaster recovery backup for full system or specific tenant';

    public function handle(SystemBackupService $backupService): int
    {
        $scope = (string) $this->option('scope');
        $tenantId = $this->option('tenant') ? (string) $this->option('tenant') : null;
        $type = (string) $this->option('type');
        $mode = (string) $this->option('mode');
        $destOption = (string) $this->option('destinations');
        $isSync = $this->option('sync') || ! $this->hasQueueSupport();

        $this->info('------------------------------------------------------------');
        $this->info('🚀 Maccpro Enterprise Backup Engine');
        $this->info('------------------------------------------------------------');
        $this->line("Scope:        <comment>{$scope}</comment>");
        if ($tenantId) {
            $this->line("Tenant:       <comment>{$tenantId}</comment>");
        }
        $this->line("Type:         <comment>{$type}</comment>");
        $this->line("Mode:         <comment>{$mode}</comment>");
        $this->line("Destinations: <comment>{$destOption}</comment>");

        $destinationIds = [];
        if ($destOption !== 'all') {
            $destinationIds = array_map('intval', explode(',', $destOption));
        }

        try {
            if ($scope === 'batch_tenants') {
                $tenantQuery = Tenant::where('is_active', true);
                $tenantsOption = (string) $this->option('tenants');
                if ($tenantsOption) {
                    $selectedIds = array_filter(array_map('trim', explode(',', $tenantsOption)));
                    if (! empty($selectedIds)) {
                        $tenantQuery->whereIn('id', $selectedIds);
                    }
                }
                $tenants = $tenantQuery->get();
                $this->info("Found {$tenants->count()} active tenants for batch execution.");

                $bar = $this->output->createProgressBar($tenants->count());
                $bar->start();

                foreach ($tenants as $t) {
                    $dto = new BackupRequestDTO(
                        scope: 'single_tenant',
                        tenantId: $t->id,
                        type: $type,
                        mode: $mode,
                        destinationIds: $destinationIds,
                        isAsync: false,
                    );

                    $backupService->createBackup($dto);
                    $bar->advance();
                }

                $bar->finish();
                $this->newLine(2);
                $this->info('✅ Batch backup completed successfully for all active tenants.');

                return self::SUCCESS;
            }

            $dto = new BackupRequestDTO(
                scope: $scope,
                tenantId: $tenantId,
                type: $type,
                mode: $mode,
                destinationIds: $destinationIds,
                isAsync: ! $isSync,
            );

            if ($dto->isAsync) {
                $backup = $backupService->initializeBackup($dto);
                ProcessSystemBackupJob::dispatch($backup->id, $dto);
                $this->info("✅ Backup '{$backup->name}' (ID: {$backup->id}) dispatched to queue worker.");

                return self::SUCCESS;
            }

            $this->info('⏳ Running backup pipeline...');
            $backup = $backupService->createBackup($dto, function ($pct, $step) {
                $this->line("  [{$pct}%] {$step}");
            });

            $this->newLine();
            $this->info("✅ Backup '{$backup->name}' created successfully!");
            $this->table(
                ['Property', 'Value'],
                [
                    ['UUID', $backup->uuid],
                    ['Scope', $backup->scope_label],
                    ['Mode', strtoupper($backup->mode)],
                    ['Compressed Size', $backup->formatted_size],
                    ['Compression Ratio', $backup->compression_ratio],
                    ['Duration', $backup->formatted_duration],
                    ['SHA-256 Checksum', substr($backup->checksum ?? '', 0, 32).'...'],
                ]
            );

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('❌ Backup failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    protected function hasQueueSupport(): bool
    {
        return config('queue.default') !== 'sync';
    }
}
