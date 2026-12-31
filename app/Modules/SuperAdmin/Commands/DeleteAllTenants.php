<?php

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DeleteAllTenants extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenants:delete-all {--force : Force deletion without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete all tenants and their databases';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tenants = Tenant::with('domains')->get();

        if ($tenants->isEmpty()) {
            $this->info('No tenants found to delete.');

            return 0;
        }

        $this->info("Found {$tenants->count()} tenant(s) to delete:");
        foreach ($tenants as $tenant) {
            $primaryDomain = $tenant->domains->first();
            $dbName = $tenant->getDatabaseName();
            $this->line("  - {$tenant->id} (Domain: ".($primaryDomain ? $primaryDomain->domain : 'N/A').", DB: {$dbName})");
        }

        if (! $this->option('force')) {
            if (! $this->confirm('Are you sure you want to delete ALL tenants? This will also delete all their databases and data!', false)) {
                $this->info('Operation cancelled.');

                return 0;
            }
        }

        $deleted = 0;
        $failed = 0;
        $dbPrefix = config('tenancy.database.prefix');

        foreach ($tenants as $tenant) {
            try {
                $tenantId = $tenant->id;
                $dbName = $dbPrefix.$tenantId;

                $this->info("Deleting tenant: {$tenantId}...");

                // Terminate any active connections to the tenant database first
                try {
                    $centralConnection = DB::connection('central');
                    $centralConnection->statement("SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = '{$dbName}' AND pid <> pg_backend_pid()");
                } catch (\Exception $e) {
                    // Ignore connection termination errors
                }

                // Delete tenant (this will trigger database deletion via stancl/tenancy)
                $tenant->delete();

                $this->info("✓ Tenant '{$tenantId}' deleted successfully");
                $deleted++;
            } catch (\Exception $e) {
                $this->error("✗ Failed to delete tenant '{$tenant->id}': ".$e->getMessage());
                $failed++;
            }
        }

        $this->newLine();
        $this->info('Deletion complete!');
        $this->info("  Successfully deleted: {$deleted}");
        if ($failed > 0) {
            $this->warn("  Failed: {$failed}");
        }

        return 0;
    }
}
