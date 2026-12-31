<?php

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;

class GetAdminCredentials extends Command
{
    protected $signature = 'admin:credentials {--tenant= : Tenant ID}';

    protected $description = 'Get admin user credentials for tenant(s)';

    public function handle()
    {
        $tenantId = $this->option('tenant');

        if ($tenantId) {
            $this->showTenantCredentials($tenantId);
        } else {
            $this->showAllTenants();
        }

        return 0;
    }

    protected function showTenantCredentials($tenantId)
    {
        $tenant = Tenant::find($tenantId);
        if (! $tenant) {
            $this->error("Tenant '{$tenantId}' not found.");

            return;
        }

        $this->info("=== Admin Credentials for Tenant: {$tenantId} ===");
        $this->newLine();

        // Get admin data from tenant
        $adminData = $tenant->data ?? [];
        $adminEmail = $adminData['admin_email'] ?? null;
        $adminName = $adminData['admin_name'] ?? 'Admin';

        $this->line("Admin Name: {$adminName}");
        $this->line("Email: {$adminEmail}");
        $this->line('Password: [SECURE - Encrypted in Tenant Database]');
        $this->newLine();

        // Get domain
        $domain = $tenant->domains()->first();
        if ($domain) {
            $this->line("Login URL: http://{$domain->domain}/login");
        }

        $this->newLine();
    }

    protected function showAllTenants()
    {
        $tenants = Tenant::with('domains')->get();

        if ($tenants->isEmpty()) {
            $this->warn('No tenants found.');

            return;
        }

        $this->info('=== Admin Accounts for All Tenants ===');
        $this->newLine();

        foreach ($tenants as $tenant) {
            $adminData = $tenant->data ?? [];
            $adminEmail = $adminData['admin_email'] ?? 'Not set';
            $adminName = $adminData['admin_name'] ?? 'Admin';

            $domain = $tenant->domains()->first();
            $loginUrl = $domain ? "http://{$domain->domain}/login" : 'No domain';

            $this->line("Tenant: {$tenant->id}");
            $this->line("  Admin Name: {$adminName}");
            $this->line("  Email: {$adminEmail}");
            $this->line('  Password: [SECURE - Hashed]');
            $this->line("  Login URL: {$loginUrl}");
            $this->newLine();
        }
    }
}
