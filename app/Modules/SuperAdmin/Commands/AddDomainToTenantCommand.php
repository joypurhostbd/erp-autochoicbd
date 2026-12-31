<?php

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Support\TenantDomain;
use Illuminate\Console\Command;
use Stancl\Tenancy\Database\Models\Domain;

class AddDomainToTenantCommand extends Command
{
    protected $signature = 'tenant:add-domain {tenant_id} {domain}';

    protected $description = 'Add a domain to an existing tenant';

    public function handle()
    {
        $tenantId = $this->argument('tenant_id');
        $domain = TenantDomain::normalizeForStorage((string) $this->argument('domain'));

        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            $this->error("Tenant '{$tenantId}' not found!");

            return 1;
        }

        if (Domain::where('domain', $domain)->exists()) {
            $this->error("Domain '{$domain}' is already taken!");

            return 1;
        }

        try {
            $tenant->domains()->create([
                'domain' => $domain,
            ]);

            $this->info("✓ Domain '{$domain}' added to tenant '{$tenantId}'");

            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to add domain: '.$e->getMessage());

            return 1;
        }
    }
}
