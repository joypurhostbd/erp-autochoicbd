<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services\Git;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantGitRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

class GitManagerService
{
    /**
     * Protected branches that cannot be deleted or forced over.
     */
    protected const PROTECTED_BRANCHES = [
        'main',
        'master',
        'dev',
        'development',
        'staging',
        'production',
    ];

    /**
     * Working directory for git operations.
     */
    protected string $workingDir;

    public function __construct(?string $workingDir = null)
    {
        $this->workingDir = $workingDir ?: base_path();
    }

    /**
     * Get aggregated status of the current repository.
     *
     * @return array<string, mixed>
     */
    public function getStatus(): array
    {
        if (! $this->isGitRepository()) {
            return [
                'is_git' => false,
                'management_enabled' => $this->isManagementEnabled(),
                'auth_required' => $this->isAuthRequired(),
                'current_branch' => 'unknown',
                'remote_url' => null,
                'is_clean' => true,
                'dirty_files' => [],
                'ahead_count' => 0,
                'behind_count' => 0,
                'latest_commit' => null,
                'deploy_key' => $this->getDeployKeyInfo(),
                'error' => 'Not a valid Git repository.',
            ];
        }

        $currentBranch = $this->getCurrentBranch();
        $remoteUrl = $this->getRemoteUrl();
        $dirtyFiles = $this->getDirtyFiles();
        $trackingStatus = $this->getTrackingStatus($currentBranch);
        $latestCommit = $this->getLatestCommit();

        return [
            'is_git' => true,
            'management_enabled' => $this->isManagementEnabled(),
            'auth_required' => $this->isAuthRequired(),
            'current_branch' => $currentBranch,
            'remote_url' => $remoteUrl,
            'is_clean' => empty($dirtyFiles),
            'dirty_files' => $dirtyFiles,
            'dirty_count' => count($dirtyFiles),
            'ahead_count' => $trackingStatus['ahead'],
            'behind_count' => $trackingStatus['behind'],
            'has_upstream' => $trackingStatus['has_upstream'],
            'upstream_branch' => $trackingStatus['upstream'],
            'latest_commit' => $latestCommit,
            'deploy_key' => $this->getDeployKeyInfo(),
            'error' => null,
        ];
    }

    /**
     * Check if directory is a git repository.
     */
    public function isGitRepository(): bool
    {
        return File::isDirectory($this->workingDir.DIRECTORY_SEPARATOR.'.git');
    }

    /**
     * Get current checked-out branch name.
     */
    public function getCurrentBranch(): string
    {
        $process = $this->runCommand(['git', 'rev-parse', '--abbrev-ref', 'HEAD']);

        if (! $process->isSuccessful()) {
            return 'HEAD';
        }

        return trim($process->getOutput());
    }

    /**
     * Get configured remote URL (masked for credentials).
     */
    public function getRemoteUrl(string $remote = 'origin'): ?string
    {
        $process = $this->runCommand(['git', 'config', '--get', "remote.{$remote}.url"]);

        if (! $process->isSuccessful()) {
            return null;
        }

        $url = trim($process->getOutput());

        // Mask token or password in URL e.g. https://token@github.com/...
        return preg_replace('/(https?:\/\/)([^:@\s]+):?([^@\s]*)@/i', '$1***@', $url);
    }

    /**
     * Get list of modified, added, or untracked files.
     *
     * @return array<int, array{status: string, file: string}>
     */
    public function getDirtyFiles(): array
    {
        $process = $this->runCommand(['git', 'status', '--porcelain']);

        if (! $process->isSuccessful()) {
            return [];
        }

        $output = trim($process->getOutput());
        if ($output === '') {
            return [];
        }

        $lines = explode("\n", str_replace("\r", '', $output));
        $files = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $statusCode = substr($line, 0, 2);
            $filePath = trim(substr($line, 2));

            $files[] = [
                'status' => trim($statusCode),
                'file' => $filePath,
            ];
        }

        return $files;
    }

    /**
     * Get ahead and behind commit counts relative to upstream tracking branch.
     *
     * @return array{ahead: int, behind: int, has_upstream: bool, upstream: ?string}
     */
    public function getTrackingStatus(string $branch): array
    {
        $process = $this->runCommand(['git', 'status', '-sb']);

        if (! $process->isSuccessful()) {
            return ['ahead' => 0, 'behind' => 0, 'has_upstream' => false, 'upstream' => null];
        }

        $firstLine = strtok(trim($process->getOutput()), "\n");
        if ($firstLine === false) {
            return ['ahead' => 0, 'behind' => 0, 'has_upstream' => false, 'upstream' => null];
        }

        $ahead = 0;
        $behind = 0;
        $hasUpstream = false;
        $upstream = null;

        // Pattern matching: ## main...origin/main [ahead 1, behind 2]
        if (preg_match('/^##\s+([\w\.\-\/]+)\.\.\.([\w\.\-\/]+)(?:\s+\[(.*)\])?/i', $firstLine, $matches)) {
            $hasUpstream = true;
            $upstream = $matches[2];

            if (isset($matches[3])) {
                $statusPart = $matches[3];
                if (preg_match('/ahead\s+(\d+)/i', $statusPart, $aheadMatch)) {
                    $ahead = (int) $aheadMatch[1];
                }
                if (preg_match('/behind\s+(\d+)/i', $statusPart, $behindMatch)) {
                    $behind = (int) $behindMatch[1];
                }
            }
        }

        return [
            'ahead' => $ahead,
            'behind' => $behind,
            'has_upstream' => $hasUpstream,
            'upstream' => $upstream,
        ];
    }

    /**
     * Get metadata of the latest commit on active branch.
     *
     * @return array<string, string>|null
     */
    public function getLatestCommit(): ?array
    {
        $process = $this->runCommand(['git', 'log', '-1', '--format=%H|%h|%an|%ae|%ar|%s']);

        if (! $process->isSuccessful()) {
            return null;
        }

        $output = trim($process->getOutput());
        if ($output === '') {
            return null;
        }

        $parts = explode('|', $output, 6);
        if (count($parts) < 6) {
            return null;
        }

        return [
            'hash' => $parts[0],
            'short_hash' => $parts[1],
            'author_name' => $parts[2],
            'author_email' => $parts[3],
            'relative_date' => $parts[4],
            'message' => $parts[5],
        ];
    }

    /**
     * Get all local and remote branches.
     *
     * @return array{local: array<int, array<string, mixed>>, remote: array<int, array<string, mixed>>}
     */
    public function getBranches(): array
    {
        $local = [];
        $remote = [];

        // Local branches
        $localProcess = $this->runCommand([
            'git', 'branch', '--format=%(refname:short)|%(HEAD)|%(upstream:short)|%(objectname:short)|%(subject)',
        ]);

        if ($localProcess->isSuccessful()) {
            $lines = explode("\n", str_replace("\r", '', trim($localProcess->getOutput())));
            foreach ($lines as $line) {
                if (trim($line) === '') {
                    continue;
                }
                $parts = explode('|', $line, 5);
                $name = $parts[0] ?? '';
                if ($name === '') {
                    continue;
                }
                $isCurrent = ($parts[1] ?? '') === '*';
                $upstream = $parts[2] ?? '';
                $commitHash = $parts[3] ?? '';
                $subject = $parts[4] ?? '';

                $local[] = [
                    'name' => $name,
                    'is_current' => $isCurrent,
                    'is_protected' => $this->isProtectedBranch($name),
                    'upstream' => $upstream ?: null,
                    'commit_hash' => $commitHash,
                    'subject' => $subject,
                ];
            }
        }

        // Remote branches
        $remoteProcess = $this->runCommand([
            'git', 'branch', '-r', '--format=%(refname:short)|%(objectname:short)|%(subject)',
        ]);

        if ($remoteProcess->isSuccessful()) {
            $lines = explode("\n", str_replace("\r", '', trim($remoteProcess->getOutput())));
            foreach ($lines as $line) {
                if (trim($line) === '') {
                    continue;
                }
                $parts = explode('|', $line, 3);
                $name = $parts[0] ?? '';
                if ($name === '' || str_contains($name, '->')) {
                    continue;
                }

                $remote[] = [
                    'name' => $name,
                    'commit_hash' => $parts[1] ?? '',
                    'subject' => $parts[2] ?? '',
                ];
            }
        }

        return compact('local', 'remote');
    }

    /**
     * Get recent commit history on the active branch.
     *
     * @return array<int, array<string, string>>
     */
    public function getCommitHistory(int $limit = 20): array
    {
        $limit = max(1, min($limit, 100));
        $process = $this->runCommand([
            'git', 'log', "-{$limit}", '--format=%H|%h|%an|%ae|%ar|%s',
        ]);

        if (! $process->isSuccessful()) {
            return [];
        }

        $lines = explode("\n", str_replace("\r", '', trim($process->getOutput())));
        $commits = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = explode('|', $line, 6);
            if (count($parts) < 6) {
                continue;
            }

            $commits[] = [
                'hash' => $parts[0],
                'short_hash' => $parts[1],
                'author_name' => $parts[2],
                'author_email' => $parts[3],
                'relative_date' => $parts[4],
                'message' => $parts[5],
            ];
        }

        return $commits;
    }

    /**
     * Fetch from remote repository to refresh branches and tracking counts.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function fetch(string $remote = 'origin'): array
    {
        $remote = $this->sanitizeRefName($remote) ?: 'origin';
        $process = $this->runCommand(['git', 'fetch', $remote, '--prune'], 120);

        $success = $process->isSuccessful();
        $output = trim($process->getOutput().' '.$process->getErrorOutput());

        return [
            'success' => $success,
            'output' => $output,
            'message' => $success ? "Successfully fetched from remote '{$remote}'." : "Failed to fetch from remote '{$remote}'.",
        ];
    }

    /**
     * Switch / checkout to a specific branch.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function checkout(string $branch, bool $stashBeforeCheckout = false): array
    {
        $branch = $this->sanitizeRefName($branch);
        if (empty($branch)) {
            return [
                'success' => false,
                'output' => '',
                'message' => 'Invalid branch name specified.',
            ];
        }

        $dirtyFiles = $this->getDirtyFiles();
        if (! empty($dirtyFiles) && ! $stashBeforeCheckout) {
            return [
                'success' => false,
                'output' => '',
                'message' => 'Cannot switch branch because working directory has uncommitted changes. Please stash or commit changes first.',
            ];
        }

        if (! empty($dirtyFiles) && $stashBeforeCheckout) {
            $stashResult = $this->stash('Auto-stashed before switching to '.$branch);
            if (! $stashResult['success']) {
                return [
                    'success' => false,
                    'output' => $stashResult['output'],
                    'message' => 'Failed to auto-stash changes before branch checkout: '.$stashResult['message'],
                ];
            }
        }

        $process = $this->runCommand(['git', 'checkout', $branch]);
        $success = $process->isSuccessful();
        $output = trim($process->getOutput().' '.$process->getErrorOutput());

        return [
            'success' => $success,
            'output' => $output,
            'message' => $success ? "Switched to branch '{$branch}'." : "Failed to switch to branch '{$branch}': {$output}",
        ];
    }

    /**
     * Create a new local branch.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function createBranch(string $branchName, string $baseBranch = 'HEAD', bool $checkout = true): array
    {
        $branchName = $this->sanitizeRefName($branchName);
        $baseBranch = $this->sanitizeRefName($baseBranch) ?: 'HEAD';

        if (empty($branchName)) {
            return [
                'success' => false,
                'output' => '',
                'message' => 'Invalid branch name.',
            ];
        }

        $command = $checkout
            ? ['git', 'checkout', '-b', $branchName, $baseBranch]
            : ['git', 'branch', $branchName, $baseBranch];

        $process = $this->runCommand($command);
        $success = $process->isSuccessful();
        $output = trim($process->getOutput().' '.$process->getErrorOutput());

        return [
            'success' => $success,
            'output' => $output,
            'message' => $success ? "Branch '{$branchName}' created successfully from '{$baseBranch}'." : "Failed to create branch '{$branchName}': {$output}",
        ];
    }

    /**
     * Delete a local branch.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function deleteBranch(string $branchName, bool $force = false): array
    {
        $branchName = $this->sanitizeRefName($branchName);

        if (empty($branchName)) {
            return [
                'success' => false,
                'output' => '',
                'message' => 'Invalid branch name.',
            ];
        }

        if ($this->isProtectedBranch($branchName)) {
            return [
                'success' => false,
                'output' => '',
                'message' => "Branch '{$branchName}' is protected and cannot be deleted.",
            ];
        }

        $currentBranch = $this->getCurrentBranch();
        if ($currentBranch === $branchName) {
            return [
                'success' => false,
                'output' => '',
                'message' => "Cannot delete the currently active branch '{$branchName}'. Please checkout another branch first.",
            ];
        }

        $flag = $force ? '-D' : '-d';
        $process = $this->runCommand(['git', 'branch', $flag, $branchName]);
        $success = $process->isSuccessful();
        $output = trim($process->getOutput().' '.$process->getErrorOutput());

        return [
            'success' => $success,
            'output' => $output,
            'message' => $success ? "Branch '{$branchName}' deleted successfully." : "Failed to delete branch '{$branchName}': {$output}",
        ];
    }

    /**
     * Execute Git Pull and run automated post-deployment pipeline hooks.
     *
     * @param  array<string, bool>  $pipelineOptions
     * @return array{success: bool, logs: array<int, string>, message: string}
     */
    public function pull(string $remote = 'origin', ?string $branch = null, array $pipelineOptions = []): array
    {
        $remote = $this->sanitizeRefName($remote) ?: 'origin';

        // Security Guard: Hard block pulling if the target remote points to an isolated tenant repository
        $currentRemoteUrl = (string) $this->getRemoteUrl($remote);
        if (! empty($currentRemoteUrl) && $this->isTenantRepositoryUrl($currentRemoteUrl)) {
            $msg = 'Security violation: Central repository remote URL matches an isolated VIP tenant repository. Pull aborted to prevent core codebase contamination.';
            Log::critical($msg, ['remote' => $remote, 'remote_url' => $this->maskSecrets($currentRemoteUrl)]);
            throw new \RuntimeException($msg);
        }

        $branch = $branch ? $this->sanitizeRefName($branch) : $this->getCurrentBranch();
        if (in_array($branch, ['HEAD', 'unknown'], true)) {
            $branch = $this->sanitizeRefName((string) config('git_deploy.webhook_branch', 'main')) ?: 'main';
        }
        if ($branch === '') {
            return [
                'success' => false,
                'logs' => ['[ERROR] Invalid target branch specified.'],
                'message' => 'Invalid target branch specified.',
            ];
        }
        $hostingProfile = $this->getHostingProfile();
        $profileDefaults = $this->getProfileDefaults($hostingProfile);
        $options = array_merge($profileDefaults, $pipelineOptions);

        $logs = [];
        $logs[] = "=== Starting Git Pull Pipeline [{$hostingProfile}] on branch [{$branch}] from remote [{$remote}] ===";

        $autoStash = (bool) ($options['auto_stash'] ?? false);
        $maintenanceMode = (bool) ($options['maintenance_mode'] ?? false);
        $runComposer = (bool) ($options['run_composer'] ?? false);
        $runMigrations = (bool) ($options['run_migrations'] ?? true);
        $runTenantMigrations = (bool) ($options['run_tenant_migrations'] ?? true);
        $buildAssets = (bool) ($options['build_assets'] ?? true);
        $optimizeCache = (bool) ($options['optimize_cache'] ?? true);
        $restartQueue = (bool) ($options['restart_queue'] ?? true);

        $maintenanceActive = false;
        $criticalFailures = [];
        $result = null;

        try {
            // 1. Stash uncommitted changes if dirty and requested
            $dirtyFiles = $this->getDirtyFiles();
            if (! empty($dirtyFiles)) {
                if ($autoStash) {
                    $logs[] = '>> Stashing local uncommitted changes...';
                    $stashResult = $this->stash('Auto-stashed before git pull at '.date('Y-m-d H:i:s'));
                    if ($stashResult['success']) {
                        $logs[] = '[OK] Changes stashed successfully.';
                    } else {
                        $logs[] = '[WARN] Could not stash changes: '.$this->maskSecrets($stashResult['message']);
                    }
                } else {
                    $logs[] = '[WARN] Uncommitted files detected in working tree; pull may fail if conflicting files are modified.';
                }
            }

            // 2. Put application into maintenance mode if requested (dynamic secret, never hardcoded)
            if ($maintenanceMode) {
                $configuredSecret = trim((string) config('git_deploy.maintenance_secret', ''));
                $maintenanceSecret = $configuredSecret !== '' ? $configuredSecret : bin2hex(random_bytes(16));
                $logs[] = '>> Enabling maintenance mode (php artisan down)...';
                Artisan::call('down', [
                    '--render' => 'errors::503',
                    '--secret' => $maintenanceSecret,
                ]);
                $maintenanceActive = true;
                $logs[] = '[OK] Maintenance mode enabled.';
            }

            // 3. Execute git pull
            $logs[] = ">> Executing: git pull {$remote} {$branch}";
            $pullProcess = $this->runCommand(['git', 'pull', '--', $remote, $branch], 180);
            $pullOutput = $this->maskSecrets(trim($pullProcess->getOutput().' '.$pullProcess->getErrorOutput()));
            if ($pullOutput !== '') {
                $logs[] = $pullOutput;
            }

            if (! $pullProcess->isSuccessful()) {
                throw new \RuntimeException("Git pull failed: {$pullOutput}");
            }
            $logs[] = '[OK] Git pull completed successfully.';

            // 3b. Optional Composer install (configurable per hosting profile)
            if ($runComposer) {
                $composerBin = $this->resolveBinary('composer', (string) config('git_deploy.binaries.composer', ''));
                if ($composerBin === null) {
                    $logs[] = '[WARN] Composer binary not found in PATH; skipping composer install.';
                } else {
                    $logs[] = '>> Installing PHP dependencies (composer install --no-dev)...';
                    $composerProcess = new Process(
                        [$composerBin, 'install', '--no-dev', '--prefer-dist', '--optimize-autoloader', '--no-interaction'],
                        $this->workingDir
                    );
                    $composerProcess->setTimeout(600);
                    $composerProcess->run();
                    $composerOut = $this->maskSecrets(trim($composerProcess->getOutput().' '.$composerProcess->getErrorOutput()));
                    if ($composerOut !== '') {
                        $logs[] = $composerOut;
                    }
                    if ($composerProcess->isSuccessful()) {
                        $logs[] = '[OK] Composer dependencies installed.';
                    } else {
                        $criticalFailures[] = 'composer install exited with status '.$composerProcess->getExitCode();
                        $logs[] = '[ERROR] Composer install exited with status '.$composerProcess->getExitCode().'.';
                    }
                }
            }

            // 4. Central Migrations (auto-skipped in dedicated standalone mode)
            if ($runMigrations) {
                if ((bool) config('tenancy.standalone_mode', false)) {
                    $logs[] = '[INFO] Dedicated standalone mode active; skipping separate central migration.';
                } else {
                    $centralConn = (string) (config('tenancy.database.central_connection', 'central') ?: 'central');
                    $logs[] = ">> Running Central Database Migrations (php artisan migrate --force --database={$centralConn})...";
                    $migrateExit = Artisan::call('migrate', [
                        '--force' => true,
                        '--database' => $centralConn,
                    ]);
                    $logs[] = $this->maskSecrets(trim(Artisan::output()));
                    if ($migrateExit !== 0) {
                        $criticalFailures[] = "central migrate exited with code {$migrateExit}";
                        $logs[] = "[ERROR] Central migrations finished with non-zero exit code ({$migrateExit}).";
                    } else {
                        $logs[] = '[OK] Central migrations completed.';
                    }
                }
            }

            // 5. Tenant Migrations
            if ($runTenantMigrations) {
                $logs[] = '>> Running Tenant Database Migrations (php artisan tenants:migrate --force)...';
                try {
                    $tenantMigrateExit = Artisan::call('tenants:migrate', [
                        '--force' => true,
                    ]);
                    $logs[] = $this->maskSecrets(trim(Artisan::output()));
                    if ($tenantMigrateExit === 0) {
                        $logs[] = '[OK] Tenant migrations completed.';
                    } else {
                        $criticalFailures[] = "tenants:migrate exited with code {$tenantMigrateExit}";
                        $logs[] = "[ERROR] Tenant migrations exited with code ({$tenantMigrateExit}).";
                    }
                } catch (\Throwable $e) {
                    $criticalFailures[] = 'tenants:migrate threw exception';
                    $logs[] = '[ERROR] Tenant migrations threw error: '.$this->maskSecrets($e->getMessage());
                }
            }

            // 6. Build Frontend Assets
            if ($buildAssets) {
                $npmBin = $this->resolveBinary('npm', (string) config('git_deploy.binaries.npm', ''));
                if ($npmBin === null) {
                    $logs[] = '[WARN] npm binary not found in PATH; skipping frontend asset build.';
                } else {
                    $logs[] = '>> Compiling Frontend Assets (npm run build)...';
                    try {
                        $buildProcess = new Process([$npmBin, 'run', 'build'], $this->workingDir);
                        $buildProcess->setTimeout(300);
                        $buildProcess->run();
                        $buildOutput = $this->maskSecrets(trim($buildProcess->getOutput().' '.$buildProcess->getErrorOutput()));
                        if ($buildOutput !== '') {
                            $logs[] = $buildOutput;
                        }
                        if ($buildProcess->isSuccessful()) {
                            $logs[] = '[OK] Frontend assets compiled successfully.';
                        } else {
                            $logs[] = '[WARN] Frontend build exited with non-zero status: '.$buildProcess->getExitCode();
                        }
                    } catch (\Throwable $e) {
                        $logs[] = '[WARN] Frontend build skipped or encountered error: '.$this->maskSecrets($e->getMessage());
                    }
                }
            }

            // 7. Cache optimization
            if ($optimizeCache) {
                $logs[] = '>> Optimizing application caches (optimize:clear && optimize)...';
                $clearExit = Artisan::call('optimize:clear');
                $optExit = Artisan::call('optimize');
                $logs[] = $this->maskSecrets(trim(Artisan::output()));
                if ($clearExit === 0 && $optExit === 0) {
                    $logs[] = '[OK] Application caches cleared and optimized.';
                } else {
                    $criticalFailures[] = 'cache optimization returned non-zero exit code';
                    $logs[] = '[ERROR] Cache optimization encountered an error.';
                }
            }

            // 8. Restart Queue
            if ($restartQueue) {
                $logs[] = '>> Restarting background queue workers (php artisan queue:restart)...';
                Artisan::call('queue:restart');
                $logs[] = '[OK] Queue workers signaled to restart.';
            }

            if (empty($criticalFailures)) {
                $logs[] = '=== Git Pull & Deployment Pipeline Completed Successfully ===';
                $result = [
                    'success' => true,
                    'logs' => $logs,
                    'message' => "Git pull and post-deployment pipeline on '{$branch}' completed successfully.",
                ];
            } else {
                $summary = implode('; ', $criticalFailures);
                $logs[] = "=== Pipeline Completed With Errors: {$summary} ===";
                $result = [
                    'success' => false,
                    'logs' => $logs,
                    'message' => "Git pull finished, but critical post-deploy step(s) failed: {$summary}",
                ];
            }
        } catch (\Throwable $e) {
            $safeError = $this->maskSecrets($e->getMessage());
            Log::error('Git pull pipeline failed: '.$safeError);
            $logs[] = '[ERROR] Pipeline failed: '.$safeError;

            $result = [
                'success' => false,
                'logs' => $logs,
                'message' => 'Git pull pipeline failed: '.$safeError,
            ];
        } finally {
            // Safety guard: Always bring application back up AND preserve the log entry in the returned array.
            if ($maintenanceActive) {
                try {
                    Artisan::call('up');
                    $logs[] = '[OK] Application brought back online (php artisan up).';
                } catch (\Throwable $e) {
                    $logs[] = '[CRITICAL] Failed to bring application out of maintenance: '.$this->maskSecrets($e->getMessage());
                }
            }
            if (is_array($result)) {
                $result['logs'] = $logs;
            }
        }

        return $result;
    }

    /**
     * Validate that a string is a valid Git commit SHA present in this repository.
     */
    public function isValidCommitHash(string $hash): bool
    {
        $trimmed = trim($hash);
        if (preg_match('/^[0-9a-f]{7,40}$/i', $trimmed) !== 1) {
            return false;
        }

        if (! $this->isGitRepository()) {
            return false;
        }

        $process = $this->runCommand(['git', 'cat-file', '-t', $trimmed], 15);

        return $process->isSuccessful() && trim($process->getOutput()) === 'commit';
    }

    /**
     * Roll back application code safely to a verified previous commit hash.
     * NOTE: Intentionally never runs destructive database migrate:rollback automatically.
     *
     * @param  array<string, bool>  $pipelineOptions
     * @return array{success: bool, logs: array<int, string>, message: string, from_commit: ?string, to_commit: ?string}
     */
    public function rollbackToCommit(string $commitHash, array $pipelineOptions = []): array
    {
        $targetHash = trim($commitHash);
        $fromCommit = $this->getLatestCommit()['hash'] ?? null;

        if (! $this->isValidCommitHash($targetHash)) {
            return [
                'success' => false,
                'logs' => ['[ERROR] Invalid or unknown commit hash provided for rollback.'],
                'message' => 'Invalid or unknown commit hash. Rollback aborted.',
                'from_commit' => $fromCommit,
                'to_commit' => $fromCommit,
            ];
        }

        $profileDefaults = $this->getProfileDefaults($this->getHostingProfile());
        $options = array_merge($profileDefaults, $pipelineOptions);
        $logs = [];
        $logs[] = "=== Starting Safe Code Rollback to [{$targetHash}] ===";

        try {
            $dirtyFiles = $this->getDirtyFiles();
            if (! empty($dirtyFiles) && ($options['auto_stash'] ?? true)) {
                $logs[] = '>> Stashing uncommitted changes before rollback...';
                $stashRes = $this->stash('Auto-stashed before rollback to '.substr($targetHash, 0, 7));
                if (! $stashRes['success']) {
                    throw new \RuntimeException('Auto-stash failed; aborting rollback to avoid losing uncommitted changes: '.$this->maskSecrets($stashRes['message']));
                }
                $logs[] = '[OK] Changes stashed.';
            }

            $logs[] = ">> Executing: git reset --hard {$targetHash}";
            $resetProcess = $this->runCommand(['git', 'reset', '--hard', $targetHash], 120);
            $resetOut = $this->maskSecrets(trim($resetProcess->getOutput().' '.$resetProcess->getErrorOutput()));
            if ($resetOut !== '') {
                $logs[] = $resetOut;
            }

            if (! $resetProcess->isSuccessful()) {
                throw new \RuntimeException("Git rollback failed: {$resetOut}");
            }

            if ($options['optimize_cache'] ?? true) {
                $logs[] = '>> Clearing and rebuilding application caches...';
                Artisan::call('optimize:clear');
                Artisan::call('optimize');
                $logs[] = '[OK] Caches refreshed.';
            }

            if ($options['restart_queue'] ?? false) {
                $logs[] = '>> Signaling queue workers to restart...';
                Artisan::call('queue:restart');
                $logs[] = '[OK] Queue restart signaled.';
            }

            $logs[] = '[NOTICE] Database migrations were NOT rolled back automatically to protect production data.';
            $logs[] = '=== Rollback Completed Successfully ===';

            $toCommit = $this->getLatestCommit()['hash'] ?? $targetHash;

            return [
                'success' => true,
                'logs' => $logs,
                'message' => 'Code rolled back to '.substr($targetHash, 0, 7).' successfully. Database schema was left intact.',
                'from_commit' => $fromCommit,
                'to_commit' => $toCommit,
            ];
        } catch (\Throwable $e) {
            $safeError = $this->maskSecrets($e->getMessage());
            Log::error('Git rollback failed: '.$safeError);
            $logs[] = '[ERROR] Rollback failed: '.$safeError;

            return [
                'success' => false,
                'logs' => $logs,
                'message' => 'Rollback failed: '.$safeError,
                'from_commit' => $fromCommit,
                'to_commit' => $this->getLatestCommit()['hash'] ?? $fromCommit,
            ];
        }
    }

    /**
     * Resolve active hosting profile ('shared_hosting' or 'vps').
     */
    public function getHostingProfile(): string
    {
        $profile = (string) config('git_deploy.hosting_profile', 'shared_hosting');

        return array_key_exists($profile, (array) config('git_deploy.profiles', []))
            ? $profile
            : 'shared_hosting';
    }

    /**
     * Resolve default pipeline options for a hosting profile.
     *
     * @return array<string, bool>
     */
    public function getProfileDefaults(?string $profile = null): array
    {
        $resolved = $profile ?? $this->getHostingProfile();
        $defaults = (array) config("git_deploy.profiles.{$resolved}", []);

        return [
            'auto_stash' => (bool) ($defaults['auto_stash'] ?? true),
            'maintenance_mode' => (bool) ($defaults['maintenance_mode'] ?? false),
            'run_composer' => (bool) ($defaults['run_composer'] ?? false),
            'run_migrations' => (bool) ($defaults['run_migrations'] ?? false),
            'run_tenant_migrations' => (bool) ($defaults['run_tenant_migrations'] ?? true),
            'build_assets' => (bool) ($defaults['build_assets'] ?? false),
            'optimize_cache' => (bool) ($defaults['optimize_cache'] ?? true),
            'restart_queue' => (bool) ($defaults['restart_queue'] ?? false),
        ];
    }

    /**
     * Inspect server binary availability and environment profile (never leaks secrets).
     *
     * @return array<string, mixed>
     */
    public function getEnvironmentProfileInfo(): array
    {
        $profile = $this->getHostingProfile();

        return [
            'hosting_profile' => $profile,
            'hosting_profile_label' => $profile === 'vps' ? 'Dedicated Linux VPS' : 'Shared Hosting / Webuzo',
            'standalone_mode' => (bool) config('tenancy.standalone_mode', false),
            'webhook_enabled' => (bool) config('git_deploy.webhook_enabled', false),
            'webhook_configured' => (bool) config('git_deploy.webhook_enabled', false)
                && trim((string) config('git_deploy.webhook_secret', '')) !== '',
            'webhook_branch' => (string) config('git_deploy.webhook_branch', 'main'),
            'profile_defaults' => $this->getProfileDefaults($profile),
            'binaries' => [
                'git' => $this->resolveBinary('git') !== null,
                'php' => $this->resolveBinary('php', (string) config('git_deploy.binaries.php', '')) !== null,
                'composer' => $this->resolveBinary('composer', (string) config('git_deploy.binaries.composer', '')) !== null,
                'npm' => $this->resolveBinary('npm', (string) config('git_deploy.binaries.npm', '')) !== null,
            ],
        ];
    }

    /**
     * Resolve an executable binary dynamically from config or PATH.
     * Safe when proc_open is disabled on restricted shared hosting.
     */
    protected function resolveBinary(string $name, ?string $configured = null): ?string
    {
        $trimmed = trim((string) $configured);
        if ($trimmed !== '' && is_file($trimmed) && (PHP_OS_FAMILY === 'Windows' || is_executable($trimmed))) {
            return $trimmed;
        }

        if (! function_exists('proc_open')) {
            return null;
        }

        try {
            $lookup = PHP_OS_FAMILY === 'Windows' ? ['where', $name] : ['which', $name];
            $probe = new Process($lookup);
            $probe->setTimeout(5);
            $probe->run();

            if (! $probe->isSuccessful()) {
                return null;
            }

            $firstLine = strtok(trim($probe->getOutput()), "\r\n");

            return ($firstLine !== false && trim($firstLine) !== '') ? trim($firstLine) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Mask credentials, webhook secrets, maintenance secrets, and GitHub tokens from logs.
     */
    protected function maskSecrets(string $text): string
    {
        $masked = (string) preg_replace('/(https?:\/\/)([^:@\s]+):?([^@\s]*)@/i', '$1***@', $text);
        $masked = (string) preg_replace('/\b(gh[pousr]_[A-Za-z0-9_]{10,}|github_pat_[A-Za-z0-9_]{10,})\b/', '***', $masked);

        foreach ([
            (string) config('services.github.token', ''),
            (string) config('git_deploy.webhook_secret', ''),
            (string) config('git_deploy.maintenance_secret', ''),
        ] as $secret) {
            $trimmed = trim($secret);
            if ($trimmed !== '' && strlen($trimmed) >= 6) {
                $masked = str_replace($trimmed, '***', $masked);
            }
        }

        return $masked;
    }

    /**
     * Stash uncommitted changes.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function stash(string $message = ''): array
    {
        $command = ['git', 'stash', 'push'];
        if ($message !== '') {
            $command[] = '-m';
            $command[] = $message;
        }

        $process = $this->runCommand($command);
        $success = $process->isSuccessful();
        $output = trim($process->getOutput().' '.$process->getErrorOutput());

        return [
            'success' => $success,
            'output' => $output,
            'message' => $success ? 'Changes stashed successfully.' : "Failed to stash changes: {$output}",
        ];
    }

    /**
     * Pop / re-apply latest stash.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function popStash(int $index = 0): array
    {
        $process = $this->runCommand(['git', 'stash', 'pop', "stash@{{$index}}"]);
        $success = $process->isSuccessful();
        $output = trim($process->getOutput().' '.$process->getErrorOutput());

        return [
            'success' => $success,
            'output' => $output,
            'message' => $success ? 'Stash applied and dropped successfully.' : "Failed to apply stash: {$output}",
        ];
    }

    /**
     * Discard working tree changes (checkout . and clean -fd).
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function discardChanges(): array
    {
        $checkoutProcess = $this->runCommand(['git', 'checkout', '--', '.']);
        $cleanProcess = $this->runCommand(['git', 'clean', '-fd']);

        $success = $checkoutProcess->isSuccessful() && $cleanProcess->isSuccessful();
        $output = trim($checkoutProcess->getOutput().' '.$cleanProcess->getOutput());

        return [
            'success' => $success,
            'output' => $output,
            'message' => $success ? 'Working directory changes discarded.' : 'Failed to completely discard changes.',
        ];
    }

    /**
     * Get VIP / Dedicated Tenant Git repository statuses and deployment tracking.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getTenantRepositoriesStatus(): Collection
    {
        $items = collect([]);
        $handledRepoIds = [];
        $handledTenantIds = [];

        try {
            $hasCatalogTable = Schema::connection('central')->hasTable('tenant_git_repositories');
            $hasTenantsTable = Schema::connection('central')->hasTable('tenants');
            $hasDomainsTable = Schema::connection('central')->hasTable('domains');

            if ($hasCatalogTable) {
                $catalogQuery = TenantGitRepository::on('central');
                if ($hasTenantsTable) {
                    $catalogQuery->with($hasDomainsTable ? 'tenant.domains' : 'tenant');
                }
                $catalogRepos = $catalogQuery->orderByDesc('id')->get();

                foreach ($catalogRepos as $repo) {
                    $tenant = $repo->tenant;
                    $isPool = empty($repo->tenant_id) || ! $tenant;
                    $domain = $isPool
                        ? 'Available in Pool'
                        : (string) ($tenant->relationLoaded('domains') ? ($tenant->domains->first()?->domain ?? $tenant->id) : $tenant->id);

                    if ($repo->tenant_id) {
                        $handledTenantIds[] = $repo->tenant_id;
                    }
                    $handledRepoIds[] = $repo->id;

                    $items->push([
                        'id' => $repo->id,
                        'tenant_id' => $isPool ? null : $tenant->id,
                        'name' => $repo->name,
                        'is_pool' => $isPool,
                        'status' => $repo->status,
                        'domain' => $domain,
                        'git_repository_url' => (string) $repo->repository_url,
                        'git_branch' => (string) ($repo->branch ?: 'main'),
                        'has_deploy_key' => ! empty($repo->deploy_key_public),
                        'git_deploy_key_public' => $repo->deploy_key_public,
                        'git_last_sync_at' => $repo->last_sync_at?->diffForHumans() ?? ($tenant?->git_last_sync_at?->diffForHumans() ?? null),
                        'git_last_deployed_commit' => $repo->last_deployed_commit ?? $tenant?->git_last_deployed_commit,
                        'deployment_mode' => $tenant?->server_deployment_mode ?? ($isPool ? 'pool' : 'remote_ssh'),
                        'ssh_host' => $tenant?->ssh_host ?? null,
                        'server_status' => $tenant?->server_status ?? 'ready',
                        'updated_at' => $repo->updated_at?->diffForHumans() ?? 'N/A',
                    ]);
                }
            }

            if ($hasTenantsTable) {
                $query = Tenant::on('central');
                if ($hasDomainsTable) {
                    $query->with('domains');
                }

                $legacyTenants = $query
                    ->where(function ($query) {
                        $query->where('use_dedicated_server', true)
                            ->orWhere(function ($q) {
                                $q->whereNotNull('git_repository_url')
                                    ->where('git_repository_url', '!=', '');
                            });
                    })
                    ->get();

                foreach ($legacyTenants as $tenant) {
                    if (in_array($tenant->id, $handledTenantIds, true)) {
                        continue;
                    }

                    $domain = (string) ($tenant->relationLoaded('domains') ? ($tenant->domains->first()?->domain ?? $tenant->id) : $tenant->id);
                    $repoUrl = (string) ($tenant->git_repository_url ?? '');
                    $branch = (string) ($tenant->git_branch ?: 'main');
                    $hasDeployKey = ! empty($tenant->git_deploy_key_public);

                    $items->push([
                        'id' => null,
                        'tenant_id' => $tenant->id,
                        'name' => null,
                        'is_pool' => false,
                        'status' => 'assigned',
                        'domain' => $domain,
                        'git_repository_url' => $repoUrl,
                        'git_branch' => $branch,
                        'has_deploy_key' => $hasDeployKey,
                        'git_deploy_key_public' => $tenant->git_deploy_key_public,
                        'git_last_sync_at' => $tenant->git_last_sync_at?->diffForHumans() ?? null,
                        'git_last_deployed_commit' => $tenant->git_last_deployed_commit,
                        'deployment_mode' => $tenant->server_deployment_mode ?? 'remote_ssh',
                        'ssh_host' => $tenant->ssh_host,
                        'server_status' => $tenant->server_status ?? 'ready',
                        'updated_at' => $tenant->updated_at?->diffForHumans() ?? 'N/A',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Error building tenant repositories status: {$e->getMessage()}");
        }

        return $items;
    }

    /**
     * Get unassigned VIP Git repositories available in the central pool.
     *
     * @return Collection<int, TenantGitRepository>
     */
    public function getAvailableGitRepositories(): Collection
    {
        try {
            if (! Schema::connection('central')->hasTable('tenant_git_repositories')) {
                return collect([]);
            }

            return TenantGitRepository::on('central')
                ->available()
                ->orderByDesc('id')
                ->get();
        } catch (\Throwable) {
            return collect([]);
        }
    }

    /**
     * Get all active tenants available for dedicated Git repository assignment and management.
     *
     * @return Collection<int, array{id: string, domain: string, admin_name: ?string, has_repo: bool, git_repository_url: ?string, git_branch: string, has_deploy_key: bool, git_deploy_key_public: ?string}>
     */
    public function getAllTenantsForGitManagement(): Collection
    {
        try {
            if (! Schema::connection('central')->hasTable('tenants')) {
                return collect([]);
            }

            $hasDomainsTable = Schema::connection('central')->hasTable('domains');
            $query = Tenant::on('central');
            if ($hasDomainsTable) {
                $query->with('domains');
            }
            if (Schema::connection('central')->hasColumn('tenants', 'is_active')) {
                $query->where('is_active', true);
            }

            return $query->orderBy('id')
                ->get()
                ->map(function (Tenant $tenant) {
                    $domain = (string) ($tenant->relationLoaded('domains') ? ($tenant->domains->first()?->domain ?? $tenant->id) : $tenant->id);
                    $hasRepo = ! empty($tenant->git_repository_url);
                    $hasDeployKey = ! empty($tenant->git_deploy_key_public);

                    return [
                        'id' => $tenant->id,
                        'domain' => $domain,
                        'admin_name' => $tenant->admin_name ?: null,
                        'has_repo' => $hasRepo,
                        'git_repository_url' => $tenant->git_repository_url ? (string) $tenant->git_repository_url : null,
                        'git_branch' => (string) ($tenant->git_branch ?: 'main'),
                        'has_deploy_key' => $hasDeployKey,
                        'git_deploy_key_public' => $tenant->git_deploy_key_public ? (string) $tenant->git_deploy_key_public : null,
                    ];
                });
        } catch (\Throwable) {
            return collect([]);
        }
    }

    /**
     * Check if a given repository URL belongs to any tenant or pool dedicated repository.
     * Used for critical cross-contamination prevention guards.
     */
    public function isTenantRepositoryUrl(string $url): bool
    {
        $normalized = $this->normalizeGitUrl($url);
        if (empty($normalized)) {
            return false;
        }

        try {
            if (Schema::connection('central')->hasTable('tenants')) {
                $tenantUrls = Tenant::on('central')
                    ->whereNotNull('git_repository_url')
                    ->where('git_repository_url', '!=', '')
                    ->pluck('git_repository_url');

                foreach ($tenantUrls as $tUrl) {
                    if ($this->normalizeGitUrl((string) $tUrl) === $normalized) {
                        return true;
                    }
                }
            }

            if (Schema::connection('central')->hasTable('tenant_git_repositories')) {
                $catalogUrls = TenantGitRepository::on('central')
                    ->whereNotNull('repository_url')
                    ->where('repository_url', '!=', '')
                    ->pluck('repository_url');

                foreach ($catalogUrls as $cUrl) {
                    if ($this->normalizeGitUrl((string) $cUrl) === $normalized) {
                        return true;
                    }
                }
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }

    /**
     * Normalize git URL for comparison.
     */
    public function normalizeGitUrl(string $url): string
    {
        $url = trim($url);
        $url = preg_replace('/(\.git)+$/i', '', $url);
        $url = preg_replace('#^https?://([^@]+@)?#i', '', $url);
        $url = preg_replace('#^ssh://([^@]+@)?#i', '', $url);
        $url = preg_replace('#^git@([^:]+):#i', '$1/', $url);

        return strtolower(trim((string) $url, '/'));
    }

    /**
     * Backward-compatible alias for getTenantRepositoriesStatus.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getTenantBranchesStatus(): Collection
    {
        return $this->getTenantRepositoriesStatus();
    }

    /**
     * Push the current stable core codebase baseline to a dedicated remote Git repository.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function seedDedicatedRepo(
        string $repoUrl,
        string $branch = 'main',
        ?string $privateKey = null,
        ?Tenant $tenant = null,
        ?TenantGitRepository $tenantRepo = null
    ): array {
        $repoUrl = trim($repoUrl);
        if (! $this->isValidRemoteUrl($repoUrl)) {
            return [
                'success' => false,
                'output' => '',
                'message' => 'Invalid Git repository URL format. Please provide a valid SSH or HTTPS URL.',
            ];
        }

        $branch = $this->sanitizeRefName($branch) ?: 'main';
        $currentBranch = $this->getCurrentBranch() ?: 'main';

        $extraEnv = [];
        $tempKeyFile = null;

        if (empty($privateKey) && $tenant && ! empty($tenant->git_deploy_key_private)) {
            try {
                $privateKey = Crypt::decryptString((string) $tenant->git_deploy_key_private);
            } catch (\Throwable $e) {
                Log::warning("Could not decrypt tenant deploy key: {$e->getMessage()}");
            }
        }

        if (empty($privateKey) && $tenantRepo && ! empty($tenantRepo->deploy_key_private)) {
            $privateKey = $tenantRepo->decrypted_private_key;
        }

        if (! empty($privateKey)) {
            try {
                $privateKeyDir = storage_path('app/git/tmp');
                if (! File::isDirectory($privateKeyDir)) {
                    File::makeDirectory($privateKeyDir, 0700, true, true);
                }
                $created = tempnam($privateKeyDir, 'dk_');
                if ($created !== false) {
                    $tempKeyFile = $created;
                    @chmod($tempKeyFile, 0600);
                    file_put_contents($tempKeyFile, $privateKey, LOCK_EX);
                    $normalizedKey = str_replace('\\', '/', $tempKeyFile);
                    $extraEnv['GIT_SSH_COMMAND'] = 'ssh -i "'.$normalizedKey.'" -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new';
                }
            } catch (\Throwable $e) {
                Log::warning("Could not setup temp deploy key file: {$e->getMessage()}");
            }
        }

        try {
            $process = $this->runCommand(
                ['git', 'push', '--force', '--', $repoUrl, "{$currentBranch}:{$branch}"],
                180,
                $extraEnv
            );

            $output = trim($process->getOutput().' '.$process->getErrorOutput());
            $success = $process->isSuccessful();

            if ($success) {
                $latestHash = $this->getLatestCommit()['hash'] ?? null;
                if ($tenant) {
                    $tenant->update([
                        'git_last_sync_at' => now(),
                        'git_last_deployed_commit' => $latestHash,
                    ]);
                }
                if ($tenantRepo) {
                    $tenantRepo->update([
                        'last_sync_at' => now(),
                        'last_deployed_commit' => $latestHash,
                    ]);
                }
            }

            $targetLabel = $tenant ? "tenant '{$tenant->id}'" : ($tenantRepo ? "VIP repository '{$tenantRepo->name}'" : 'remote repository');

            return [
                'success' => $success,
                'output' => $output,
                'message' => $success
                    ? "Successfully pushed core baseline to {$targetLabel} ({$branch})."
                    : "Failed to push core baseline to {$targetLabel}: {$output}",
            ];
        } finally {
            if ($tempKeyFile && file_exists($tempKeyFile)) {
                @unlink($tempKeyFile);
            }
        }
    }

    /**
     * Push the current stable core codebase baseline to a tenant's dedicated remote Git repository.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function seedTenantDedicatedRepo(Tenant $tenant, string $repoUrl, string $branch = 'main'): array
    {
        return $this->seedDedicatedRepo($repoUrl, $branch, null, $tenant);
    }

    /**
     * Generate an isolated SSH Deploy Key pair (Ed25519 or RSA).
     *
     * @return array{success: bool, message: string, public_key: ?string, private_key: ?string, key_type: string}
     */
    public function generateStandaloneDeployKeyPair(?string $comment = null, string $type = 'ed25519'): array
    {
        $comment = $comment ?: 'maccpro-vip-repo-deploy-key-'.time();
        $tempDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'git_keys_'.bin2hex(random_bytes(6)).'_'.time();
        if (! File::isDirectory($tempDir)) {
            File::makeDirectory($tempDir, 0700, true, true);
        }

        $keyName = strtolower($type) === 'rsa' ? 'id_rsa' : 'id_ed25519';
        $keyPath = $tempDir.DIRECTORY_SEPARATOR.$keyName;
        $pubPath = $keyPath.'.pub';

        $command = ['ssh-keygen', '-t', $type, '-C', $comment, '-f', $keyPath, '-N', ''];
        if (strtolower($type) === 'rsa') {
            $command = ['ssh-keygen', '-t', 'rsa', '-b', '4096', '-C', $comment, '-f', $keyPath, '-N', ''];
        }

        $process = new Process($command);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful() && strtolower($type) !== 'rsa') {
            $keyName = 'id_rsa';
            $keyPath = $tempDir.DIRECTORY_SEPARATOR.$keyName;
            $pubPath = $keyPath.'.pub';
            $command = ['ssh-keygen', '-t', 'rsa', '-b', '4096', '-C', $comment, '-f', $keyPath, '-N', ''];
            $process = new Process($command);
            $process->setTimeout(30);
            $process->run();
        }

        if (! $process->isSuccessful() || ! file_exists($keyPath) || ! file_exists($pubPath)) {
            File::deleteDirectory($tempDir);

            return [
                'success' => false,
                'message' => 'Failed to generate SSH deploy key: '.trim($process->getErrorOutput() ?: $process->getOutput()),
                'public_key' => null,
                'private_key' => null,
                'key_type' => $type,
            ];
        }

        $publicKey = trim((string) file_get_contents($pubPath));
        $privateKey = (string) file_get_contents($keyPath);

        File::deleteDirectory($tempDir);

        return [
            'success' => true,
            'message' => 'Dedicated SSH Deploy Key generated successfully.',
            'public_key' => $publicKey,
            'private_key' => $privateKey,
            'key_type' => str_contains($keyName, 'ed25519') ? 'Ed25519' : 'RSA',
        ];
    }

    /**
     * Generate a dedicated SSH Deploy Key specifically for a VIP Tenant.
     *
     * @return array{success: bool, message: string, public_key: ?string, key_type: string}
     */
    public function generateTenantDedicatedDeployKey(Tenant $tenant, string $type = 'ed25519'): array
    {
        $comment = "maccpro-tenant-{$tenant->id}-deploy-key";
        $keyResult = $this->generateStandaloneDeployKeyPair($comment, $type);

        if (! $keyResult['success']) {
            return [
                'success' => false,
                'message' => "Failed to generate tenant SSH deploy key: {$keyResult['message']}",
                'public_key' => null,
                'key_type' => $keyResult['key_type'],
            ];
        }

        $tenant->git_deploy_key_public = $keyResult['public_key'];
        $tenant->git_deploy_key_private = Crypt::encryptString((string) $keyResult['private_key']);
        $tenant->save();

        try {
            if (Schema::connection('central')->hasTable('tenant_git_repositories')) {
                TenantGitRepository::on('central')->updateOrCreate(
                    ['tenant_id' => $tenant->id],
                    [
                        'deploy_key_public' => $keyResult['public_key'],
                        'deploy_key_private' => $keyResult['private_key'],
                        'status' => 'assigned',
                        'branch' => $tenant->git_branch ?: 'main',
                        'repository_url' => $tenant->git_repository_url ?: ("pending-repo-tenant-{$tenant->id}"),
                    ]
                );
            }
        } catch (\Throwable $e) {
            Log::warning("Could not sync TenantGitRepository for tenant {$tenant->id}: {$e->getMessage()}");
        }

        return [
            'success' => true,
            'message' => "Dedicated SSH Deploy Key for tenant '{$tenant->id}' generated successfully.",
            'public_key' => $keyResult['public_key'],
            'key_type' => $keyResult['key_type'],
        ];
    }

    /**
     * Calculate commit divergence between two branches (Read-only compare).
     *
     * @return array{ahead: int, behind: int, error: ?string}
     */
    public function getBranchDivergence(string $branch, string $baseBranch = 'main'): array
    {
        $branch = $this->sanitizeRefName($branch);
        $baseBranch = $this->sanitizeRefName($baseBranch) ?: 'main';

        $process = $this->runCommand([
            'git', 'rev-list', '--left-right', '--count', "{$branch}...{$baseBranch}",
        ]);

        if (! $process->isSuccessful()) {
            return ['ahead' => 0, 'behind' => 0, 'error' => 'Unable to compare refs.'];
        }

        $output = trim($process->getOutput());
        $parts = preg_split('/\s+/', $output);

        return [
            'ahead' => isset($parts[0]) ? (int) $parts[0] : 0,
            'behind' => isset($parts[1]) ? (int) $parts[1] : 0,
            'error' => null,
        ];
    }

    /**
     * Sanitize and validate branch or ref name to prevent command/flag injection.
     */
    public function sanitizeRefName(string $name): string
    {
        $name = trim($name);

        // Disallow leading hyphen (prevents flag injection)
        $name = ltrim($name, '-');

        // Allow only alphanumeric, underscore, dot, hyphen, and slash
        if (! preg_match('/^[a-zA-Z0-9_\.\-\/]+$/', $name)) {
            return '';
        }

        // Disallow dangerous git sequences
        if (str_contains($name, '..') || str_contains($name, '~') || str_contains($name, '^') || str_contains($name, ':')) {
            return '';
        }

        return $name;
    }

    /**
     * Check if a branch name is in the protected list.
     */
    public function isProtectedBranch(string $branchName): bool
    {
        $clean = strtolower(trim($branchName));

        return in_array($clean, self::PROTECTED_BRANCHES, true);
    }

    /**
     * Check if a branch exists locally or on remote.
     */
    public function branchExists(string $branch): bool
    {
        $branch = $this->sanitizeRefName($branch);
        if (empty($branch)) {
            return false;
        }

        $localCheck = $this->runCommand(['git', 'rev-parse', '--verify', "refs/heads/{$branch}"]);
        if ($localCheck->isSuccessful()) {
            return true;
        }

        $remoteCheck = $this->runCommand(['git', 'rev-parse', '--verify', "refs/remotes/origin/{$branch}"]);

        return $remoteCheck->isSuccessful();
    }

    /**
     * Create a tar.gz archive of a given git ref/branch.
     */
    public function archiveRef(string $ref, string $outputPath): bool
    {
        $ref = $this->sanitizeRefName($ref) ?: 'HEAD';
        $process = $this->runCommand(['git', 'archive', '--format=tar.gz', '-o', $outputPath, $ref], 180);

        return $process->isSuccessful();
    }

    /**
     * Check if Git management is enabled via configuration.
     */
    public function isManagementEnabled(): bool
    {
        return (bool) config('superadmin.git_management_enabled', true);
    }

    /**
     * Check if authentication is strictly required for Git operations.
     */
    public function isAuthRequired(): bool
    {
        return (bool) config('superadmin.require_auth_for_git_operations', true);
    }

    /**
     * Get directory path for storing deploy keys.
     */
    public function getDeployKeyDirectory(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'git');
    }

    /**
     * Get path to active deploy private key if it exists.
     */
    public function getDeployKeyPrivatePath(): ?string
    {
        $dir = $this->getDeployKeyDirectory();
        if (file_exists($dir.DIRECTORY_SEPARATOR.'id_ed25519')) {
            return $dir.DIRECTORY_SEPARATOR.'id_ed25519';
        }
        if (file_exists($dir.DIRECTORY_SEPARATOR.'id_rsa')) {
            return $dir.DIRECTORY_SEPARATOR.'id_rsa';
        }

        return null;
    }

    /**
     * Get information about active deploy key.
     *
     * @return array{has_key: bool, public_key: ?string, key_type: ?string, created_at: ?string}
     */
    public function getDeployKeyInfo(): array
    {
        $privatePath = $this->getDeployKeyPrivatePath();
        if (! $privatePath) {
            return [
                'has_key' => false,
                'public_key' => null,
                'key_type' => null,
                'created_at' => null,
            ];
        }

        $publicPath = $privatePath.'.pub';
        $publicKey = file_exists($publicPath) ? trim((string) file_get_contents($publicPath)) : null;
        $type = str_contains($privatePath, 'ed25519') ? 'Ed25519' : 'RSA';

        return [
            'has_key' => true,
            'public_key' => $publicKey,
            'key_type' => $type,
            'created_at' => date('Y-m-d H:i:s', (int) filemtime($privatePath)),
        ];
    }

    /**
     * Generate a new SSH Deploy Key.
     *
     * @return array{success: bool, message: string, public_key: ?string, key_type?: string}
     */
    public function generateDeployKey(string $type = 'ed25519', string $comment = 'maccpro-erp-deploy-key'): array
    {
        $dir = $this->getDeployKeyDirectory();
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0700, true, true);
        }

        $keyName = strtolower($type) === 'rsa' ? 'id_rsa' : 'id_ed25519';
        $keyPath = $dir.DIRECTORY_SEPARATOR.$keyName;
        $pubPath = $keyPath.'.pub';

        // Remove old key files if existing
        if (file_exists($keyPath)) {
            @unlink($keyPath);
        }
        if (file_exists($pubPath)) {
            @unlink($pubPath);
        }

        $command = ['ssh-keygen', '-t', $type, '-C', $comment, '-f', $keyPath, '-N', ''];
        if (strtolower($type) === 'rsa') {
            $command = ['ssh-keygen', '-t', 'rsa', '-b', '4096', '-C', $comment, '-f', $keyPath, '-N', ''];
        }

        $process = new Process($command);
        $process->setTimeout(30);
        $process->run();

        // Fallback to RSA if Ed25519 failed
        if (! $process->isSuccessful() && strtolower($type) !== 'rsa') {
            $keyName = 'id_rsa';
            $keyPath = $dir.DIRECTORY_SEPARATOR.$keyName;
            $pubPath = $keyPath.'.pub';
            $command = ['ssh-keygen', '-t', 'rsa', '-b', '4096', '-C', $comment, '-f', $keyPath, '-N', ''];
            $process = new Process($command);
            $process->setTimeout(30);
            $process->run();
        }

        if (! $process->isSuccessful() || ! file_exists($keyPath) || ! file_exists($pubPath)) {
            return [
                'success' => false,
                'message' => 'Failed to generate SSH deploy key: '.trim($process->getErrorOutput() ?: $process->getOutput()),
                'public_key' => null,
            ];
        }

        @chmod($keyPath, 0600);
        @chmod($pubPath, 0644);

        $publicKey = trim((string) file_get_contents($pubPath));

        return [
            'success' => true,
            'message' => 'SSH Deploy Key generated successfully.',
            'public_key' => $publicKey,
            'key_type' => str_contains($keyName, 'ed25519') ? 'Ed25519' : 'RSA',
        ];
    }

    /**
     * Delete existing deploy keys.
     *
     * @return array{success: bool, message: string}
     */
    public function deleteDeployKey(): array
    {
        $dir = $this->getDeployKeyDirectory();
        $files = ['id_ed25519', 'id_ed25519.pub', 'id_rsa', 'id_rsa.pub'];
        foreach ($files as $file) {
            $path = $dir.DIRECTORY_SEPARATOR.$file;
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        return [
            'success' => true,
            'message' => 'SSH Deploy Key removed successfully.',
        ];
    }

    /**
     * Check if a specific remote is registered.
     */
    public function hasRemote(string $remote = 'origin'): bool
    {
        $process = $this->runCommand(['git', 'remote']);
        if (! $process->isSuccessful()) {
            return false;
        }

        $remotes = array_map('trim', explode("\n", trim($process->getOutput())));

        return in_array($remote, $remotes, true);
    }

    /**
     * Check if given string is a valid HTTPS or SSH Git remote URL.
     */
    public function isValidRemoteUrl(string $url): bool
    {
        $pattern = '/^(https?:\/\/[a-zA-Z0-9_\-\.]+(:[0-9]+)?\/[a-zA-Z0-9_\-\.\/]+(\.git)?|git@[a-zA-Z0-9_\-\.]+:([a-zA-Z0-9_\-\.\/]+)(\.git)?)$/';

        return (bool) preg_match($pattern, trim($url));
    }

    /**
     * Connect or update remote Git repository.
     *
     * @return array{success: bool, message: string, logs: array<int, string>}
     */
    public function connectRepository(string $url, string $defaultBranch = 'main', ?string $token = null): array
    {
        $url = trim($url);
        if (! $this->isValidRemoteUrl($url)) {
            return [
                'success' => false,
                'message' => 'Invalid repository URL format. Please provide a valid HTTPS or SSH Git URL.',
                'logs' => ['[ERROR] Invalid Git URL: '.$url],
            ];
        }

        // Security Guard: Prevent connecting any VIP tenant repository as the central SaaS repository
        if ($this->isTenantRepositoryUrl($url)) {
            return [
                'success' => false,
                'message' => 'Security violation: This repository URL is registered as an isolated VIP tenant repository. It cannot be connected as the central platform repository.',
                'logs' => ['[SECURITY REJECT] Attempted to link VIP tenant repository as central platform origin.'],
            ];
        }

        $logs = [];
        $defaultBranch = $this->sanitizeRefName($defaultBranch) ?: 'main';

        // 1. Configure safe.directory
        $safeDir = str_replace('\\', '/', $this->workingDir);
        $this->runCommand(['git', 'config', '--global', '--add', 'safe.directory', $safeDir]);
        $logs[] = ">> Configured git safe.directory: {$safeDir}";

        // 2. Initialize repository if .git directory does not exist
        if (! $this->isGitRepository()) {
            $logs[] = ">> Initializing new Git repository with branch: {$defaultBranch}...";
            $initProcess = $this->runCommand(['git', 'init', '-b', $defaultBranch]);
            if (! $initProcess->isSuccessful()) {
                $this->runCommand(['git', 'init']);
                $this->runCommand(['git', 'checkout', '-b', $defaultBranch]);
            }
            $logs[] = '[OK] Git repository initialized.';
        }

        // 3. Set or update remote origin (using -- to prevent option injection)
        if ($this->hasRemote('origin')) {
            $logs[] = ">> Updating remote origin to {$url}...";
            $remProcess = $this->runCommand(['git', 'remote', 'set-url', 'origin', '--', $url]);
        } else {
            $logs[] = ">> Adding remote origin {$url}...";
            $remProcess = $this->runCommand(['git', 'remote', 'add', 'origin', '--', $url]);
        }

        if (! $remProcess->isSuccessful()) {
            $err = trim($remProcess->getErrorOutput() ?: $remProcess->getOutput());

            return [
                'success' => false,
                'message' => 'Failed to configure remote origin: '.$err,
                'logs' => array_merge($logs, ['[ERROR] '.$err]),
            ];
        }
        $logs[] = '[OK] Remote origin configured successfully.';

        // 4. Save GITHUB_TOKEN to .env if provided
        if (! empty($token)) {
            $this->persistEnvKey('GITHUB_TOKEN', trim($token));
            $logs[] = '[OK] GITHUB_TOKEN saved to environment configuration.';
        }

        // 5. Attempt remote fetch
        $logs[] = ">> Fetching remote references from origin/{$defaultBranch}...";
        $fetchProcess = $this->runCommand(['git', 'fetch', 'origin', $defaultBranch], 60);
        $fetchOut = trim($fetchProcess->getOutput().' '.$fetchProcess->getErrorOutput());
        if ($fetchOut !== '') {
            $logs[] = $fetchOut;
        }

        if ($fetchProcess->isSuccessful()) {
            $logs[] = '[OK] Remote origin fetched successfully.';
            $this->runCommand(['git', 'branch', '--set-upstream-to=origin/'.$defaultBranch, $defaultBranch]);
        } else {
            $logs[] = '[NOTICE] Remote configured. Initial fetch had a notice or repository is empty: '.$fetchOut;
        }

        return [
            'success' => true,
            'message' => 'Repository successfully connected and linked to origin.',
            'logs' => $logs,
        ];
    }

    /**
     * Disconnect or purge Git repository.
     *
     * @return array{success: bool, message: string}
     */
    public function disconnectRepository(bool $removeGitFolder = false): array
    {
        if (! $this->isGitRepository()) {
            return [
                'success' => false,
                'message' => 'No Git repository detected in this project directory.',
            ];
        }

        if ($removeGitFolder) {
            $gitDir = $this->workingDir.DIRECTORY_SEPARATOR.'.git';
            if (File::isDirectory($gitDir)) {
                File::deleteDirectory($gitDir);
            }

            return [
                'success' => true,
                'message' => 'Git repository successfully purged. All project files, storage, and databases remain intact.',
            ];
        }

        if ($this->hasRemote('origin')) {
            $process = $this->runCommand(['git', 'remote', 'remove', 'origin']);
            if (! $process->isSuccessful()) {
                return [
                    'success' => false,
                    'message' => 'Failed to remove remote origin: '.trim($process->getErrorOutput()),
                ];
            }
        }

        return [
            'success' => true,
            'message' => 'Remote origin disconnected successfully. Local Git history preserved.',
        ];
    }

    /**
     * Persist key-value to .env file safely (rejects newline/control-char injection and regex backreferences).
     */
    protected function persistEnvKey(string $key, string $value): void
    {
        if (preg_match('/^[A-Z0-9_]+$/', $key) !== 1) {
            throw new \InvalidArgumentException('Invalid environment variable key.');
        }

        if (preg_match('/[\r\n\0]/', $value) === 1) {
            throw new \InvalidArgumentException('Environment variable value cannot contain newlines or null bytes.');
        }

        $envPath = $this->workingDir.DIRECTORY_SEPARATOR.'.env';
        if (! file_exists($envPath)) {
            return;
        }

        $content = (string) file_get_contents($envPath);
        if (preg_match("/^{$key}=/m", $content)) {
            $content = (string) preg_replace_callback(
                "/^{$key}=.*/m",
                static fn (): string => "{$key}={$value}",
                $content
            );
        } else {
            $content = rtrim($content)."\n{$key}={$value}\n";
        }

        file_put_contents($envPath, $content, LOCK_EX);
    }

    /**
     * Run a safe process in the working directory.
     *
     * @param  array<int, string>  $command
     * @param  array<string, string>  $extraEnv
     */
    protected function runCommand(array $command, int $timeout = 60, array $extraEnv = []): Process
    {
        $defaultEnv = [
            'GIT_TERMINAL_PROMPT' => '0',
        ];

        $token = trim((string) config('services.github.token', ''));
        if ($token !== '') {
            $defaultEnv['GITHUB_TOKEN'] = $token;
        }

        $deployKeyPath = $this->getDeployKeyPrivatePath();
        if ($deployKeyPath && file_exists($deployKeyPath)) {
            if (DIRECTORY_SEPARATOR !== '\\') {
                clearstatcache(true, $deployKeyPath);
                $perms = @fileperms($deployKeyPath);
                if ($perms !== false && ($perms & 0777) !== 0600) {
                    @chmod(dirname($deployKeyPath), 0700);
                    @chmod($deployKeyPath, 0600);
                }
            }
            $normalizedKeyPath = str_replace('\\', '/', $deployKeyPath);
            $defaultEnv['GIT_SSH_COMMAND'] = 'ssh -i "'.$normalizedKeyPath.'" -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new';
        }

        $env = array_merge($defaultEnv, $extraEnv);

        $process = new Process($command, $this->workingDir, $env);
        $process->setTimeout($timeout);
        $process->run();

        return $process;
    }
}
