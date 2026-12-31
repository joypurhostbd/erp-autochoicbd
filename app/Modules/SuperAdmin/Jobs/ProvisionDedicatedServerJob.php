<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Jobs;

use App\Modules\SuperAdmin\Actions\Git\DeployTenantDedicatedServerAction;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProvisionDedicatedServerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 600; // 10 minutes timeout for remote build/composer

    public function __construct(
        public readonly string $tenantId
    ) {}

    /**
     * Execute the provisioning job.
     */
    public function handle(DeployTenantDedicatedServerAction $deployAction): void
    {
        $tenant = Tenant::on('central')->find($this->tenantId);
        if (! $tenant || ! $tenant->use_dedicated_server) {
            return;
        }

        Log::info("Starting dedicated server provisioning for tenant [{$this->tenantId}]");

        try {
            $result = $deployAction->run($this->tenantId);

            if (! $result['success']) {
                throw new \RuntimeException($result['message'].': '.$result['output']);
            }

            Log::info("Dedicated server provisioning completed successfully for tenant [{$this->tenantId}]");
        } catch (Throwable $e) {
            Log::error("Dedicated server provisioning failed for tenant [{$this->tenantId}]: {$e->getMessage()}", [
                'trace' => $e->getTraceAsString(),
            ]);

            $tenant->update([
                'server_status' => 'failed',
                'server_error_log' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
