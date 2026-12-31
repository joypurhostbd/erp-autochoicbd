<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Actions\Git\DeployTenantDedicatedServerAction;
use App\Modules\SuperAdmin\Jobs\ProvisionDedicatedServerJob;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;

class ProvisionDedicatedTenantCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenants:provision-dedicated {tenant_id : The identifier of the tenant} {--async : Queue the provisioning job instead of running synchronously}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Provision and deploy application codebase to a dedicated server tenant';

    /**
     * Execute the console command.
     */
    public function handle(DeployTenantDedicatedServerAction $deployAction): int
    {
        $tenantId = (string) $this->argument('tenant_id');
        $tenant = Tenant::on('central')->find($tenantId);

        if (! $tenant) {
            $this->error("Tenant '{$tenantId}' not found.");

            return 1;
        }

        if (! $tenant->use_dedicated_server) {
            $this->error("Tenant '{$tenantId}' is not configured with a dedicated server (use_dedicated_server is false).");

            return 1;
        }

        $this->info("Dedicated Server Provisioning for Tenant [{$tenantId}]");
        $this->table(
            ['Key', 'Value'],
            [
                ['Tenant ID', $tenant->id],
                ['Deployment Mode', $tenant->server_deployment_mode ?? 'remote_ssh'],
                ['SSH Host', $tenant->ssh_host ?? 'N/A'],
                ['SSH Port', (string) ($tenant->ssh_port ?? 22)],
                ['SSH User', $tenant->ssh_username ?? 'root'],
                ['Web Path', $tenant->remote_app_path ?? 'Default'],
                ['Git Branch', $tenant->git_branch ?? 'Default'],
                ['Current Status', $tenant->server_status ?? 'pending'],
            ]
        );

        if ($this->option('async')) {
            ProvisionDedicatedServerJob::dispatch($tenantId);
            $this->info("Provisioning job dispatched to queue for tenant '{$tenantId}'.");

            return 0;
        }

        $this->info('Starting synchronous deployment...');
        $result = $deployAction->run($tenantId);

        $this->line($result['output']);

        if ($result['success']) {
            $this->info("Provisioning completed successfully: {$result['message']}");

            return 0;
        }

        $this->error("Provisioning failed: {$result['message']}");

        return 1;
    }
}
