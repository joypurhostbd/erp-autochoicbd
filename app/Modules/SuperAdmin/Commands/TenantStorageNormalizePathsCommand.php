<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Storage\Services\StorageMigrationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class TenantStorageNormalizePathsCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'tenant:storage-normalize-paths
                            {tenant_id? : Optional specific tenant ID to normalize}
                            {--dry-run : Preview changes without copying or deleting files}
                            {--prune-legacy : Remove old legacy files after copying to normalized path}';

    /**
     * The console command description.
     */
    protected $description = 'Normalize legacy nested file paths in tenant storage (local and remote R2/S3)';

    /**
     * Execute the console command.
     */
    public function handle(StorageMigrationService $migrationService): int
    {
        $tenantId = $this->argument('tenant_id');
        $dryRun = (bool) $this->option('dry-run');
        $pruneLegacy = (bool) $this->option('prune-legacy');

        if (! Schema::hasTable('tenants')) {
            $this->warn('The tenants table does not exist in the current database connection.');

            return Command::SUCCESS;
        }

        $query = Tenant::query();
        if ($tenantId) {
            $query->where('id', $tenantId);
        }

        $tenants = $query->get();

        if ($tenants->isEmpty()) {
            $this->warn('No matching tenants found to normalize.');

            return Command::SUCCESS;
        }

        $this->info('====================================================');
        $this->info(' TENANT STORAGE PATH NORMALIZATION ENGINE ');
        $this->info('====================================================');
        $this->line('Tenants in scope : <comment>'.$tenants->count().'</comment>');
        $this->line('Dry Run          : '.($dryRun ? '<comment>YES (Preview Only)</comment>' : '<info>NO (Applying Changes)</info>'));
        $this->line('Prune Legacy     : '.($pruneLegacy ? '<fg=red>YES</>' : 'NO'));
        $this->line('----------------------------------------------------');

        $totalChecked = 0;
        $totalNormalized = 0;
        $totalPruned = 0;

        foreach ($tenants as $tenant) {
            $this->line("Processing tenant: <info>{$tenant->id}</info> (driver: <comment>".($tenant->storage_driver ?: 'local').'</comment>)');

            try {
                $result = $migrationService->normalizeLegacyTenantPaths($tenant, [
                    'dry_run' => $dryRun,
                    'prune_legacy' => $pruneLegacy,
                ]);

                $totalChecked += $result['files_checked'];
                $totalNormalized += $result['normalized_count'];
                $totalPruned += $result['pruned_count'];

                if (! empty($result['actions'])) {
                    foreach ($result['actions'] as $act) {
                        $this->line("  -> Normalized: <comment>{$act['legacy_path']}</comment> => <info>{$act['normalized_path']}</info>");
                    }
                } else {
                    $this->line('  -> All '.$result['files_checked'].' file(s) are already cleanly normalized.');
                }
            } catch (\Throwable $e) {
                $this->error("  -> Failed to normalize tenant {$tenant->id}: {$e->getMessage()}");
            }

            $this->line('----------------------------------------------------');
        }

        $this->info('Normalization completed!');
        $this->table(
            ['Total Files Checked', 'Normalized / Copied', 'Pruned (Deleted Old)'],
            [[$totalChecked, $totalNormalized, $totalPruned]]
        );

        return Command::SUCCESS;
    }
}
