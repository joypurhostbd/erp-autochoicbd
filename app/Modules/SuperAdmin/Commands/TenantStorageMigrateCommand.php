<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Storage\Services\StorageMigrationService;
use Illuminate\Console\Command;

class TenantStorageMigrateCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'tenant:storage-migrate
                            {tenant_id : The unique ID of the tenant}
                            {--to=remote : Target storage driver (remote|local|custom)}
                            {--verify-only : Verify existing target files without migrating}
                            {--delete-source : Delete files from source storage after verified migration}
                            {--dry-run : Simulate migration without writing or modifying records}
                            {--force : Force migration even if tenant already appears on target driver}';

    /**
     * The console command description.
     */
    protected $description = 'Bi-directionally migrate tenant files between Local NVMe and Remote Cloud (R2/S3) with SHA-256 verification';

    /**
     * Execute the console command.
     */
    public function handle(StorageMigrationService $migrationService): int
    {
        $tenantId = (string) $this->argument('tenant_id');
        $targetDriver = (string) $this->option('to');
        $isVerifyOnly = (bool) $this->option('verify-only');
        $isDeleteSource = (bool) $this->option('delete-source');
        $isDryRun = (bool) $this->option('dry-run');
        $isForce = (bool) $this->option('force');

        $tenant = Tenant::find($tenantId);
        if (! $tenant) {
            $this->error("Tenant with ID [{$tenantId}] was not found.");

            return Command::FAILURE;
        }

        $this->info('=================================================');
        $this->info(' MACCPRO 1-CLICK TENANT STORAGE MIGRATION ENGINE ');
        $this->info('=================================================');
        $this->line("Tenant ID      : <comment>{$tenant->id}</comment>");
        $this->line('Current Driver : <info>'.($tenant->storage_driver ?: 'local').'</info>');
        $this->line("Target Driver  : <info>{$targetDriver}</info>");
        $this->line('Verify Only    : '.($isVerifyOnly ? '<comment>YES</comment>' : 'NO'));
        $this->line('Delete Source  : '.($isDeleteSource ? '<fg=red>YES</>' : 'NO'));
        $this->line('Dry Run        : '.($isDryRun ? '<comment>YES (Simulation)</comment>' : 'NO'));
        $this->line('-------------------------------------------------');

        if ($isDeleteSource && ! $isDryRun && ! $this->confirm('WARNING: --delete-source will permanently remove files from the source storage after verification. Proceed?')) {
            $this->warn('Migration aborted by user.');

            return Command::SUCCESS;
        }

        $this->output->write('<comment>Running migration pipeline...</comment>');

        $result = $migrationService->migrate($tenant, $targetDriver, [
            'verify_only' => $isVerifyOnly,
            'delete_source' => $isDeleteSource,
            'dry_run' => $isDryRun,
            'force' => $isForce,
        ]);

        $this->newLine();

        if ($result['status'] === 'already_current') {
            $this->info("Notice: {$result['message']}");

            return Command::SUCCESS;
        }

        $this->line("Total Files       : <comment>{$result['files_total']}</comment>");
        $this->line("Files Transferred : <info>{$result['files_transferred']}</info>");
        $this->line("Files Skipped     : {$result['files_skipped']}");
        $this->line('Files Failed      : '.($result['files_failed'] > 0 ? "<fg=red>{$result['files_failed']}</>" : '0'));
        $this->line('Total Bytes       : '.number_format($result['bytes_total'] / 1024, 2).' KB');
        $this->line("Duration          : {$result['duration_seconds']}s");

        if (! empty($result['failed_files'])) {
            $this->newLine();
            $this->error('Failed files summary:');
            foreach ($result['failed_files'] as $failed) {
                $this->line(" - {$failed['file']}: {$failed['reason']}");
            }
        }

        if ($result['success']) {
            $this->newLine();
            $this->info(' SUCCESS: Tenant storage migration completed successfully!');
            $this->info(" Active Driver for tenant [{$tenant->id}] is now: [{$result['target_driver']}].");

            return Command::SUCCESS;
        }

        $this->newLine();
        $this->error(' ERROR: Migration completed with failures. Driver was NOT switched.');

        return Command::FAILURE;
    }
}
