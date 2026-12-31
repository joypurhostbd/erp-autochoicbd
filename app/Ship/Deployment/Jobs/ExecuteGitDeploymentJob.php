<?php

declare(strict_types=1);

namespace App\Ship\Deployment\Jobs;

use App\Ship\Deployment\Models\DeploymentRun;
use App\Ship\Deployment\Services\DeploymentOrchestrator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class ExecuteGitDeploymentJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1100;

    public int $tries = 1;

    public int $uniqueFor = 1200;

    /**
     * @param  array<string, bool>  $pipelineOptions
     */
    public function __construct(
        public int $deploymentRunId,
        public string $remote,
        public string $branch,
        public array $pipelineOptions = []
    ) {}

    /**
     * Unique lock identifier for queued webhook deployments.
     */
    public function uniqueId(): string
    {
        return "git-deploy:{$this->remote}:{$this->branch}";
    }

    /**
     * Execute the queued deployment run.
     */
    public function handle(DeploymentOrchestrator $orchestrator): void
    {
        $run = DeploymentRun::withoutGlobalScopes()->find($this->deploymentRunId);

        $orchestrator->deploy(
            remote: $this->remote,
            branch: $this->branch,
            pipelineOptions: $this->pipelineOptions,
            trigger: DeploymentRun::TRIGGER_WEBHOOK,
            userId: null,
            userName: $run?->triggered_by_name ?: 'github-webhook',
            existingRun: $run
        );
    }

    /**
     * Mark run failed and ensure application exits maintenance mode on fatal timeout/crash.
     */
    public function failed(Throwable $exception): void
    {
        try {
            Artisan::call('up');
        } catch (Throwable) {
            // Best-effort recovery.
        }

        if ($this->deploymentRunId > 0) {
            $run = DeploymentRun::withoutGlobalScopes()->find($this->deploymentRunId);
            if ($run && in_array($run->status, [DeploymentRun::STATUS_PENDING, DeploymentRun::STATUS_RUNNING], true)) {
                $run->update([
                    'status' => DeploymentRun::STATUS_FAILED,
                    'error_message' => 'Queued deployment job failed: '.$exception->getMessage(),
                    'finished_at' => now(),
                ]);
            }
        }
    }
}
