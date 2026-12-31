<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions\Git;

use App\Ship\Abstracts\Actions\Action;
use App\Ship\Deployment\Models\DeploymentRun;
use App\Ship\Deployment\Services\DeploymentOrchestrator;
use Illuminate\Support\Facades\Auth;

class ExecuteGitPullAction extends Action
{
    public function __construct(
        protected DeploymentOrchestrator $orchestrator
    ) {}

    /**
     * Execute a locked Git pull & post-deployment pipeline with history tracking.
     *
     * @param  array<string, bool>  $pipelineOptions
     * @return array{success: bool, logs: array<int, string>, message: string, locked?: bool, deployment_run?: array<string, mixed>|null}
     */
    public function run(string $remote = 'origin', ?string $branch = null, array $pipelineOptions = []): array
    {
        $user = Auth::user();

        return $this->orchestrator->deploy(
            remote: $remote,
            branch: $branch,
            pipelineOptions: $pipelineOptions,
            trigger: DeploymentRun::TRIGGER_MANUAL,
            userId: $user?->id ? (int) $user->id : null,
            userName: $user?->name ? (string) $user->name : null
        );
    }
}
