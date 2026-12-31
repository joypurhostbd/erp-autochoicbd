<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Jobs;

use App\Modules\SuperAdmin\Actions\CreateTenantAction;
use App\Modules\SuperAdmin\Actions\Git\DeployTenantDedicatedServerAction;
use App\Modules\SuperAdmin\Dtos\CreateTenantDto;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\TenantProvisioningTracker;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProvisionTenantPipelineJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 600; // 10 minutes timeout for migrations and VPS builds

    /**
     * @param  array<string, mixed>  $pendingData
     */
    public function __construct(
        public readonly array $pendingData,
        public readonly int|string $invoiceId,
        public readonly string $tenantId
    ) {}

    /**
     * Dispatch job with self-healing background worker trigger.
     *
     * @param  array<string, mixed>  $pendingData
     */
    public static function dispatchWithSelfHealing(array $pendingData, int|string $invoiceId, string $tenantId): void
    {
        self::dispatch($pendingData, $invoiceId, $tenantId);

        if (! app()->environment('testing')) {
            try {
                $artisanPath = base_path('artisan');
                if (DIRECTORY_SEPARATOR === '\\') {
                    // Windows detached process
                    @pclose(@popen("start /B php {$artisanPath} queue:work --queue=default --once --timeout=600 > NUL 2>&1", 'r'));
                } else {
                    // Linux detached background worker
                    @exec("nohup php {$artisanPath} queue:work --queue=default --once --timeout=600 > /dev/null 2>&1 &");
                }
            } catch (Throwable $e) {
                Log::warning("ProvisionTenantPipelineJob: Could not spawn self-healing worker: {$e->getMessage()}");
            }
        }
    }

    /**
     * Execute the provisioning job.
     */
    public function handle(
        CreateTenantAction $createTenantAction,
        TenantProvisioningTracker $tracker
    ): void {
        Log::info("ProvisionTenantPipelineJob: Started for tenant [{$this->tenantId}] and invoice [{$this->invoiceId}]");

        try {
            $tracker->update(
                $this->invoiceId,
                1,
                15,
                'Validating plan and credentials...',
                "Beginning provisioning pipeline for tenant '{$this->tenantId}'."
            );

            $dto = CreateTenantDto::fromValidated($this->pendingData);

            $tracker->update(
                $this->invoiceId,
                2,
                35,
                'Connecting to database and running schema migrations...',
                'Establishing database connection and executing table migrations.'
            );

            // Run core tenant creation (database, migrations, central user, domain, subscription, invoice link)
            $result = $createTenantAction->run($dto);

            $tracker->update(
                $this->invoiceId,
                3,
                65,
                'Configuring administrator account and permissions...',
                'Master database tables migrated and admin credentials initialized.'
            );

            // If dedicated server is enabled, execute remote VPS package deployment
            if ($dto->useDedicatedServer) {
                $tracker->update(
                    $this->invoiceId,
                    4,
                    80,
                    'Packaging codebase and deploying to remote VPS...',
                    "Connecting via SSH to remote host '{$dto->sshHost}' and deploying application."
                );

                /** @var Tenant|null $tenant */
                $tenant = Tenant::on('central')->find($this->tenantId);

                if ($tenant) {
                    /** @var DeployTenantDedicatedServerAction $deployAction */
                    $deployAction = app(DeployTenantDedicatedServerAction::class);
                    $deployResult = $deployAction->run((string) $tenant->id);

                    if ($deployResult['success']) {
                        $tracker->update(
                            $this->invoiceId,
                            4,
                            95,
                            'Remote VPS deployment completed successfully.',
                            'Remote web server, environment and dependencies configured.'
                        );
                    } else {
                        Log::warning("ProvisionTenantPipelineJob: VPS deployment completed with warnings: {$deployResult['message']}");
                        $tracker->update(
                            $this->invoiceId,
                            4,
                            90,
                            'Remote server deployment completed with warnings.',
                            "[WARNING] {$deployResult['message']}"
                        );
                    }
                }
            }

            $tracker->complete(
                $this->invoiceId,
                $this->tenantId,
                ['domain' => $dto->domain]
            );

            Log::info("ProvisionTenantPipelineJob: Completed successfully for tenant [{$this->tenantId}]");
        } catch (Throwable $e) {
            Log::error("ProvisionTenantPipelineJob: Failed for tenant [{$this->tenantId}]: {$e->getMessage()}", [
                'trace' => $e->getTraceAsString(),
            ]);

            $tracker->fail($this->invoiceId, $e->getMessage());

            throw $e;
        }
    }
}
