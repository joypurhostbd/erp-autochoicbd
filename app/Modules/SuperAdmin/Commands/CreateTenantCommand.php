<?php

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Support\TenantDomain;
use Illuminate\Console\Command;

class CreateTenantCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:create {id?} {domain?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new tenant with a separate database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tenantId = $this->argument('id') ?? $this->ask('Enter tenant ID');

        if (Tenant::find($tenantId)) {
            $this->error("Tenant with ID '{$tenantId}' already exists!");

            return 1;
        }

        $domain = TenantDomain::normalizeForStorage(
            (string) ($this->argument('domain') ?? $this->ask('Enter domain (e.g., tenant1.localhost)'))
        );

        if (Domain::where('domain', $domain)->exists()) {
            $this->error("Domain '{$domain}' is already taken!");

            return 1;
        }

        $this->info("Creating tenant '{$tenantId}' with domain '{$domain}'...");

        try {
            // Create tenant
            $tenant = Tenant::create([
                'id' => $tenantId,
            ]);

            // Create domain for tenant
            $tenant->domains()->create([
                'domain' => $domain,
            ]);

            $this->info('✓ Tenant created successfully!');
            $this->info("✓ Domain '{$domain}' assigned to tenant");
            $this->info('✓ Separate database created and migrated');

            // Show database info
            $dbPrefix = config('tenancy.database.prefix');
            $dbName = $dbPrefix.$tenantId;
            $this->newLine();
            $this->line('Tenant Details:');
            $this->line("  ID: {$tenantId}");
            $this->line("  Domain: {$domain}");
            $this->line("  Database: {$dbName}");

            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to create tenant: '.$e->getMessage());

            return 1;
        }
    }
}
