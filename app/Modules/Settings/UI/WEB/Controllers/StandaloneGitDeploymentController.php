<?php

declare(strict_types=1);

namespace App\Modules\Settings\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Requests\Git\ConnectGitRepositoryRequest;
use App\Modules\SuperAdmin\Requests\Git\GitPullRequest;
use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Ship\Deployment\Models\DeploymentRun;
use App\Ship\Deployment\Services\DeploymentOrchestrator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Dedicated Standalone Git Deployment Console.
 * Strictly blocked on multi-tenant SaaS installations.
 */
class StandaloneGitDeploymentController extends Controller
{
    private const string AUTH_SESSION_KEY = 'standalone_git_auth_confirmed_until';

    public function __construct(
        protected GitManagerService $gitManager,
        protected DeploymentOrchestrator $orchestrator
    ) {}

    /**
     * Display the Standalone Git Deployment & Updates dashboard.
     */
    public function index(): View
    {
        $this->ensureStandaloneAllowed();

        $gitPayload = $this->orchestrator->statusPayload();
        $webhookUrl = route('api.webhooks.git-deploy');
        $profileDefaults = $this->gitManager->getProfileDefaults();

        return view('settings.git-deploy', compact('gitPayload', 'webhookUrl', 'profileDefaults'));
    }

    /**
     * Return live repository, environment, lock, and history status as JSON.
     */
    public function status(): JsonResponse
    {
        $this->ensureStandaloneAllowed();

        return response()->json([
            'success' => true,
            'data' => $this->orchestrator->statusPayload(),
        ]);
    }

    /**
     * Return recent deployment run history as JSON.
     */
    public function history(): JsonResponse
    {
        $this->ensureStandaloneAllowed();

        return response()->json([
            'success' => true,
            'data' => $this->orchestrator->history(25)->values()->all(),
        ]);
    }

    /**
     * Re-verify authenticated administrator password before sensitive Git actions.
     */
    public function verifyAuth(Request $request): JsonResponse
    {
        $this->ensureStandaloneAllowed();

        $password = (string) $request->input('password', '');
        if ($password === '') {
            return response()->json([
                'success' => false,
                'message' => 'Your account password is required.',
            ], 422);
        }

        $user = Auth::user();
        if (! $user || ! Hash::check($password, (string) $user->password)) {
            Log::warning('Standalone Git auth verification failed.', ['user_id' => $user?->id, 'ip' => $request->ip()]);

            return response()->json([
                'success' => false,
                'message' => 'Invalid password. Operation unauthorized.',
            ], 403);
        }

        $leaseMinutes = max(1, (int) config('git_deploy.auth_lease_minutes', 10));
        session([self::AUTH_SESSION_KEY => now()->addMinutes($leaseMinutes)->timestamp]);

        return response()->json([
            'success' => true,
            'message' => 'Authentication verified. You may proceed.',
            'expires_in' => $leaseMinutes * 60,
        ]);
    }

    /**
     * Generate an SSH Deploy Key pair for GitHub.
     */
    public function generateDeployKey(Request $request): JsonResponse
    {
        $this->ensureStandaloneAllowed();

        if ($denied = $this->checkAuthLease()) {
            return $denied;
        }

        $type = strtolower((string) $request->input('type', 'ed25519')) === 'rsa' ? 'rsa' : 'ed25519';
        $result = $this->gitManager->generateDeployKey($type);
        Log::info('Standalone Git deploy key generated.', ['user_id' => Auth::id(), 'type' => $type, 'success' => $result['success']]);

        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Connect or update remote Git repository origin.
     */
    public function connectRepository(ConnectGitRepositoryRequest $request): JsonResponse
    {
        $this->ensureStandaloneAllowed();

        if ($denied = $this->checkAuthLease()) {
            return $denied;
        }

        $result = $this->gitManager->connectRepository(
            url: (string) $request->input('remote_url'),
            defaultBranch: (string) $request->input('default_branch', 'main'),
            token: $request->input('github_token') ? (string) $request->input('github_token') : null
        );
        Log::info('Standalone Git repository connection updated.', ['user_id' => Auth::id(), 'success' => $result['success']]);

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * Fetch updates from remote repository (read-only working tree).
     */
    public function fetch(Request $request): JsonResponse
    {
        $this->ensureStandaloneAllowed();

        $remote = (string) $request->input('remote', config('git_deploy.webhook_remote', 'origin'));
        $result = $this->gitManager->fetch($remote);

        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Pull latest code and execute the configured deployment pipeline.
     */
    public function pull(GitPullRequest $request): JsonResponse
    {
        $this->ensureStandaloneAllowed();

        if ($denied = $this->checkAuthLease()) {
            return $denied;
        }

        $defaults = $this->gitManager->getProfileDefaults();
        $pipelineOptions = [
            'auto_stash' => $request->has('auto_stash') ? $request->boolean('auto_stash') : $defaults['auto_stash'],
            'maintenance_mode' => $request->has('maintenance_mode') ? $request->boolean('maintenance_mode') : $defaults['maintenance_mode'],
            'run_composer' => $request->has('run_composer') ? $request->boolean('run_composer') : $defaults['run_composer'],
            'run_migrations' => $request->has('run_migrations') ? $request->boolean('run_migrations') : $defaults['run_migrations'],
            'run_tenant_migrations' => $request->has('run_tenant_migrations') ? $request->boolean('run_tenant_migrations') : $defaults['run_tenant_migrations'],
            'build_assets' => $request->has('build_assets') ? $request->boolean('build_assets') : $defaults['build_assets'],
            'optimize_cache' => $request->has('optimize_cache') ? $request->boolean('optimize_cache') : $defaults['optimize_cache'],
            'restart_queue' => $request->has('restart_queue') ? $request->boolean('restart_queue') : $defaults['restart_queue'],
        ];

        $user = Auth::user();
        $result = $this->orchestrator->deploy(
            remote: (string) $request->input('remote', config('git_deploy.webhook_remote', 'origin')),
            branch: $request->input('branch') ? (string) $request->input('branch') : null,
            pipelineOptions: $pipelineOptions,
            trigger: DeploymentRun::TRIGGER_MANUAL,
            userId: $user?->id ? (int) $user->id : null,
            userName: $user?->name ? (string) $user->name : null
        );

        $statusCode = $result['success'] ? 200 : (($result['locked'] ?? false) ? 409 : 500);

        return response()->json($result, $statusCode);
    }

    /**
     * Roll back application code safely to a verified previous commit.
     */
    public function rollback(Request $request): JsonResponse
    {
        $this->ensureStandaloneAllowed();

        if ($denied = $this->checkAuthLease()) {
            return $denied;
        }

        $validated = $request->validate([
            'commit_hash' => ['required', 'string', 'regex:/^[0-9a-f]{7,40}$/i'],
            'auto_stash' => ['nullable', 'boolean'],
            'optimize_cache' => ['nullable', 'boolean'],
            'restart_queue' => ['nullable', 'boolean'],
        ]);

        $user = Auth::user();
        $result = $this->orchestrator->rollback(
            targetCommit: (string) $validated['commit_hash'],
            pipelineOptions: [
                'auto_stash' => $request->boolean('auto_stash', true),
                'optimize_cache' => $request->boolean('optimize_cache', true),
                'restart_queue' => $request->boolean('restart_queue', false),
            ],
            userId: $user?->id ? (int) $user->id : null,
            userName: $user?->name ? (string) $user->name : null
        );

        $statusCode = $result['success'] ? 200 : (($result['locked'] ?? false) ? 409 : 422);

        return response()->json($result, $statusCode);
    }

    /**
     * Hard-block standalone Git UI on multi-tenant SaaS installations or when disabled.
     */
    protected function ensureStandaloneAllowed(): void
    {
        if (! (bool) config('tenancy.standalone_mode', false) || ! (bool) config('git_deploy.enabled', false)) {
            abort(403, 'Git deployment console is only available on enabled dedicated standalone installations.');
        }
    }

    /**
     * Verify password re-authentication lease when required by policy.
     */
    protected function checkAuthLease(): ?JsonResponse
    {
        if (! (bool) config('git_deploy.require_auth', true)) {
            return null;
        }

        $confirmedUntil = (int) session(self::AUTH_SESSION_KEY, 0);
        if ($confirmedUntil > now()->timestamp) {
            return null;
        }

        return response()->json([
            'success' => false,
            'requires_auth' => true,
            'message' => 'Password confirmation is required before running this deployment action.',
        ], 403);
    }
}
