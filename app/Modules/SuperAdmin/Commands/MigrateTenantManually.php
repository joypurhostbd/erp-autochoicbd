<?php

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class MigrateTenantManually extends Command
{
    protected $signature = 'tenant:migrate-manual {tenant_id} {--fresh : Drop all tables and re-run migrations}';

    protected $description = 'Manually run migrations on a specific tenant database';

    public function handle()
    {
        $tenantId = $this->argument('tenant_id');
        $fresh = $this->option('fresh');

        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            $this->error("Tenant '{$tenantId}' not found!");

            return 1;
        }

        $this->info("Migrating tenant: {$tenantId}");

        try {
            $tenant->run(function () use ($fresh) {
                if ($fresh) {
                    $this->info('Running fresh migrations (dropping all tables)...');
                    Artisan::call('migrate:fresh', [
                        '--path' => 'database/migrations/tenant',
                        '--force' => true,
                    ]);
                } else {
                    $this->info('Running migrations...');
                    Artisan::call('migrate', [
                        '--path' => 'database/migrations/tenant',
                        '--force' => true,
                    ]);
                }

                $output = Artisan::output();
                if (! empty(trim($output))) {
                    $this->line($output);
                }
            });

            $this->info("✓ Migrations completed successfully for tenant '{$tenantId}'");

            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to migrate tenant: '.$e->getMessage());
            $this->error($e->getTraceAsString());

            return 1;
        }
    }
}
