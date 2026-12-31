<?php

declare(strict_types=1);

namespace App\Ship\Deployment\Services;

use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Ship\Deployment\Exceptions\DeploymentLockException;
use App\Ship\Deployment\Models\DeploymentRun;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Single orchestration entrypoint for Git deployments, rollbacks, lock coordination,
 * and audit-grade history tracking (shared by SuperAdmin, Standalone Admin, and Webhooks).
 */
class DeploymentOrchestrator
{
    public function __construct(
        protected GitManagerService $gitManager,
        protected DeploymentLockManager $lockManager
    ) {}

    /**
     * Execute a locked Git pull & post-deployment pipeline while recording a DeploymentRun.
     *
     * @param  array<string, bool>  $pipelineOptions
     * @return array{success: bool, logs: array<int, string>, message: string, locked?: bool, deployment_run?: array<string, mixed>|null}
     */
    public function deploy(
        string $remote = 'origin',
        ?string $branch = null,
        array $pipelineOptions = [],
        string $trigger = DeploymentRun::TRIGGER_MANUAL,
        ?int $userId = null,
        ?string $userName = null,
        ?DeploymentRun $existingRun = null
    ): array {
        $owner = $userName ?: $trigger;
        $startedAt = now();
        $startedMs = (int) round(microtime(true) * 1000);
        $resolvedBranch = $branch ?: $this->gitManager->getCurrentBranch();
        $profile = $this->gitManager->getHostingProfile();
        $mergedOptions = array_merge($this->gitManager->getProfileDefaults($profile), $pipelineOptions);

        try {
            return $this->lockManager->runExclusive(function () use (
                $remote,
                $resolvedBranch,
                $mergedOptions,
                $trigger,
                $userId,
                $userName,
                $existingRun,
                $startedAt,
                $startedMs,
                $profile
            ): array {
                $fromCommit = $this->gitManager->getLatestCommit()['hash'] ?? null;
                $run = $this->initializeRun(
                    existingRun: $existingRun,
                    trigger: $trigger,
                    userId: $userId,
                    userName: $userName,
                    remote: $remote,
                    branch: $resolvedBranch,
                    fromCommit: $fromCommit,
                    profile: $profile,
                    options: $mergedOptions,
                    startedAt: $startedAt
                );

                try {
                    $result = $this->gitManager->pull($remote, $resolvedBranch, $mergedOptions);
                } catch (Throwable $e) {
                    $result = [
                        'success' => false,
                        'logs' => ['[ERROR] '.$e->getMessage()],
                        'message' => 'Deployment aborted: '.$e->getMessage(),
                    ];
                }

                $toCommit = $this->gitManager->getLatestCommit()['hash'] ?? $fromCommit;
                $durationMs = max(0, (int) round(microtime(true) * 1000) - $startedMs);

                if ($run !== null) {
                    $run->update([
                        'to_commit' => $toCommit,
                        'status' => $result['success'] ? DeploymentRun::STATUS_SUCCEEDED : DeploymentRun::STATUS_FAILED,
                        'step_logs' => $result['logs'],
                        'error_message' => $result['success'] ? null : $result['message'],
                        'finished_at' => now(),
                        'duration_ms' => $durationMs,
                    ]);
                }

                return [
                    'success' => (bool) $result['success'],
                    'logs' => $result['logs'],
                    'message' => $result['message'],
                    'locked' => false,
                    'deployment_run' => $run ? $this->serializeRun($run->fresh()) : null,
                ];
            }, owner: $owner);
        } catch (DeploymentLockException $e) {
            return [
                'success' => false,
                'logs' => ['[LOCKED] '.$e->getMessage()],
                'message' => $e->getMessage(),
                'locked' => true,
                'deployment_run' => null,
            ];
        }
    }

    /**
     * Safely roll back code to a validated commit under the exclusive deployment lock.
     *
     * @param  array<string, bool>  $pipelineOptions
     * @return array{success: bool, logs: array<int, string>, message: string, locked?: bool, deployment_run?: array<string, mixed>|null}
     */
    public function rollback(
        string $targetCommit,
        array $pipelineOptions = [],
        ?int $userId = null,
        ?string $userName = null
    ): array {
        if (! $this->gitManager->isValidCommitHash($targetCommit)) {
            return [
                'success' => false,
                'logs' => ['[ERROR] Invalid or unknown commit hash provided.'],
                'message' => 'Invalid or unknown commit hash. Rollback aborted.',
                'locked' => false,
                'deployment_run' => null,
            ];
        }

        $startedAt = now();
        $startedMs = (int) round(microtime(true) * 1000);
        $profile = $this->gitManager->getHostingProfile();
        $branch = $this->gitManager->getCurrentBranch();
        $remote = (string) config('git_deploy.webhook_remote', 'origin');
        $mergedOptions = array_merge($this->gitManager->getProfileDefaults($profile), $pipelineOptions);

        try {
            return $this->lockManager->runExclusive(function () use (
                $targetCommit,
                $mergedOptions,
                $userId,
                $userName,
                $startedAt,
                $startedMs,
                $profile,
                $branch,
                $remote
            ): array {
                $fromCommit = $this->gitManager->getLatestCommit()['hash'] ?? null;
                $run = $this->initializeRun(
                    existingRun: null,
                    trigger: DeploymentRun::TRIGGER_ROLLBACK,
                    userId: $userId,
                    userName: $userName,
                    remote: $remote,
                    branch: $branch,
                    fromCommit: $fromCommit,
                    profile: $profile,
                    options: $mergedOptions,
                    startedAt: $startedAt
                );

                $result = $this->gitManager->rollbackToCommit($targetCommit, $mergedOptions);
                $durationMs = max(0, (int) round(microtime(true) * 1000) - $startedMs);

                if ($run !== null) {
                    $run->update([
                        'to_commit' => $result['to_commit'] ?? $fromCommit,
                        'status' => $result['success'] ? DeploymentRun::STATUS_SUCCEEDED : DeploymentRun::STATUS_FAILED,
                        'step_logs' => $result['logs'],
                        'error_message' => $result['success'] ? null : $result['message'],
                        'finished_at' => now(),
                        'duration_ms' => $durationMs,
                    ]);

                    if ($result['success'] && ! empty($fromCommit) && $this->hasRunsTable()) {
                        $rollbackQuery = DeploymentRun::withoutGlobalScopes()
                            ->where('status', DeploymentRun::STATUS_SUCCEEDED)
                            ->where('to_commit', $fromCommit)
                            ->where('id', '!=', $run->id);

                        if ($run->tenant_id !== null) {
                            $rollbackQuery->where('tenant_id', $run->tenant_id);
                        }

                        $rollbackQuery->update(['status' => DeploymentRun::STATUS_ROLLED_BACK]);
                    }
                }

                return [
                    'success' => (bool) $result['success'],
                    'logs' => $result['logs'],
                    'message' => $result['message'],
                    'locked' => false,
                    'deployment_run' => $run ? $this->serializeRun($run->fresh()) : null,
                ];
            }, owner: $userName ?: DeploymentRun::TRIGGER_ROLLBACK);
        } catch (DeploymentLockException $e) {
            return [
                'success' => false,
                'logs' => ['[LOCKED] '.$e->getMessage()],
                'message' => $e->getMessage(),
                'locked' => true,
                'deployment_run' => null,
            ];
        }
    }

    /**
     * Fetch recent deployment runs safely.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function history(int $limit = 20): Collection
    {
        if (! $this->hasRunsTable()) {
            return collect([]);
        }

        try {
            return DeploymentRun::query()
                ->latest('id')
                ->limit(max(1, min(100, $limit)))
                ->get()
                ->map(fn (DeploymentRun $run): array => $this->serializeRun($run));
        } catch (Throwable) {
            return collect([]);
        }
    }

    /**
     * Return full status payload shared by Standalone and SuperAdmin UIs.
     *
     * @return array<string, mixed>
     */
    public function statusPayload(): array
    {
        return [
            'status' => $this->gitManager->getStatus(),
            'branches' => $this->gitManager->getBranches(),
            'recent_commits' => $this->gitManager->getCommitHistory(15),
            'environment' => $this->gitManager->getEnvironmentProfileInfo(),
            'lock' => $this->lockManager->lockInfo(),
            'history' => $this->history(15)->values()->all(),
        ];
    }

    /**
     * Persist or transition a DeploymentRun record cleanly.
     *
     * @param  array<string, bool>  $options
     */
    protected function initializeRun(
        ?DeploymentRun $existingRun,
        string $trigger,
        ?int $userId,
        ?string $userName,
        string $remote,
        ?string $branch,
        ?string $fromCommit,
        string $profile,
        array $options,
        $startedAt
    ): ?DeploymentRun {
        if (! $this->hasRunsTable()) {
            return null;
        }

        try {
            if ($existingRun !== null) {
                $existingRun->update([
                    'from_commit' => $fromCommit,
                    'status' => DeploymentRun::STATUS_RUNNING,
                    'started_at' => $startedAt,
                    'hosting_profile' => $profile,
                    'pipeline_options' => $options,
                ]);

                return $existingRun;
            }

            return DeploymentRun::query()->create([
                'trigger' => $trigger,
                'triggered_by_user_id' => $userId,
                'triggered_by_name' => $userName,
                'remote' => $remote,
                'branch' => $branch,
                'from_commit' => $fromCommit,
                'status' => DeploymentRun::STATUS_RUNNING,
                'hosting_profile' => $profile,
                'pipeline_options' => $options,
                'started_at' => $startedAt,
            ]);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Check whether the deployment_runs table exists on the active connection.
     */
    protected function hasRunsTable(): bool
    {
        try {
            return Schema::hasTable('deployment_runs');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Serialize a DeploymentRun into a safe UI/API payload.
     *
     * @return array<string, mixed>
     */
    public function serializeRun(DeploymentRun $run): array
    {
        return [
            'id' => $run->id,
            'trigger' => $run->trigger,
            'triggered_by_name' => $run->triggered_by_name ?: 'System',
            'remote' => $run->remote,
            'branch' => $run->branch,
            'from_commit' => $run->from_commit,
            'short_from_commit' => $run->shortFromCommit(),
            'to_commit' => $run->to_commit,
            'short_to_commit' => $run->shortToCommit(),
            'status' => $run->status,
            'hosting_profile' => $run->hosting_profile,
            'error_message' => $run->error_message,
            'step_logs' => is_array($run->step_logs) ? $run->step_logs : [],
            'can_rollback' => $run->canRollback(),
            'duration_ms' => $run->duration_ms,
            'started_at' => $run->started_at?->toIso8601String(),
            'finished_at' => $run->finished_at?->toIso8601String(),
            'created_at_human' => $run->created_at?->diffForHumans(),
        ];
    }
}
