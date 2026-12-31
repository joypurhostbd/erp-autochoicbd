<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Actions\Git\ConfigureTenantGitRepoAction;
use App\Modules\SuperAdmin\Actions\Git\ConnectGitRepositoryAction;
use App\Modules\SuperAdmin\Actions\Git\DeleteTenantGitRepoAction;
use App\Modules\SuperAdmin\Actions\Git\DeployTenantDedicatedServerAction;
use App\Modules\SuperAdmin\Actions\Git\DisconnectGitRepositoryAction;
use App\Modules\SuperAdmin\Actions\Git\ExecuteGitPullAction;
use App\Modules\SuperAdmin\Actions\Git\GenerateDeployKeyAction;
use App\Modules\SuperAdmin\Actions\Git\GetDeployKeyAction;
use App\Modules\SuperAdmin\Actions\Git\GetGitRepositoryStatusAction;
use App\Modules\SuperAdmin\Actions\Git\ManageGitBranchAction;
use App\Modules\SuperAdmin\Actions\Git\ManageGitStashAction;
use App\Modules\SuperAdmin\Models\SuperAdminAuditLog;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantGitRepository;
use App\Modules\SuperAdmin\Requests\Git\ConfigureTenantGitRepoRequest;
use App\Modules\SuperAdmin\Requests\Git\ConnectGitRepositoryRequest;
use App\Modules\SuperAdmin\Requests\Git\DeleteTenantGitRepoRequest;
use App\Modules\SuperAdmin\Requests\Git\DeployTenantServerRequest;
use App\Modules\SuperAdmin\Requests\Git\DisconnectGitRepositoryRequest;
use App\Modules\SuperAdmin\Requests\Git\GitBranchCheckoutRequest;
use App\Modules\SuperAdmin\Requests\Git\GitBranchCreateRequest;
use App\Modules\SuperAdmin\Requests\Git\GitBranchDeleteRequest;
use App\Modules\SuperAdmin\Requests\Git\GitPullRequest;
use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Ship\Deployment\Services\DeploymentOrchestrator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class GitManagementController extends Controller
{
    public function __construct(
        protected GitManagerService $gitManagerService
    ) {}

    /**
     * Get live Git repository and VIP tenant branch status.
     */
    public function status(GetGitRepositoryStatusAction $action): JsonResponse
    {
        $data = $action->run();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Explicitly verify Super Admin password before authorizing Git operations.
     */
    public function verifyAuth(Request $request): JsonResponse
    {
        $password = (string) $request->input('password', '');
        if ($password === '') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin password is required.',
            ], 422);
        }

        $user = Auth::user();
        $masterPassword = (string) config('auth.master_password', '');
        $valid = ($user && Hash::check($password, $user->password))
            || ($masterPassword !== '' && hash_equals($masterPassword, $password));

        if (! $valid) {
            $this->logAudit('git_auth_failed', $request, ['reason' => 'Invalid password in verifyAuth'], 403);

            return response()->json([
                'success' => false,
                'message' => 'Invalid Super Admin password. Operation unauthorized.',
            ], 403);
        }

        // Store authorized lease in session
        $leaseMinutes = max(1, (int) config('git_deploy.auth_lease_minutes', 10));
        session(['git_auth_confirmed_until' => now()->addMinutes($leaseMinutes)->timestamp]);
        $this->logAudit('git_auth_verified', $request, ['lease_minutes' => $leaseMinutes], 200);

        return response()->json([
            'success' => true,
            'message' => 'Authentication verified successfully. You may proceed.',
            'expires_in' => $leaseMinutes * 60,
        ]);
    }

    /**
     * Get active SSH Deploy Key information.
     */
    public function getDeployKey(GetDeployKeyAction $action): JsonResponse
    {
        $info = $action->run();

        return response()->json([
            'success' => true,
            'data' => $info,
        ]);
    }

    /**
     * Generate new SSH Deploy Key for GitHub.
     */
    public function generateDeployKey(Request $request, GenerateDeployKeyAction $action): JsonResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'generate_deploy_key')) {
            return $authResponse;
        }

        $type = strtolower((string) $request->input('type', 'ed25519')) === 'rsa' ? 'rsa' : 'ed25519';
        $result = $action->run($type);

        $this->logAudit('git_generate_deploy_key', $request, [
            'type' => $type,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 500);

        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Delete existing SSH Deploy Key.
     */
    public function deleteDeployKey(Request $request, GitManagerService $service): JsonResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'delete_deploy_key')) {
            return $authResponse;
        }

        $result = $service->deleteDeployKey();

        $this->logAudit('git_delete_deploy_key', $request, [
            'success' => $result['success'],
        ], 200);

        return response()->json($result);
    }

    /**
     * Connect or update remote Git repository.
     */
    public function connectRepository(ConnectGitRepositoryRequest $request, ConnectGitRepositoryAction $action): JsonResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'connect_repository')) {
            return $authResponse;
        }

        $remoteUrl = (string) $request->input('remote_url');
        $defaultBranch = (string) $request->input('default_branch', 'main');
        $token = $request->input('github_token') ? (string) $request->input('github_token') : null;

        $result = $action->run($remoteUrl, $defaultBranch, $token);

        $this->logAudit('git_connect_repository', $request, [
            'remote_url' => preg_replace('/(https?:\/\/)([^:@\s]+):?([^@\s]*)@/i', '$1***@', $remoteUrl),
            'default_branch' => $defaultBranch,
            'has_token' => ! empty($token),
            'success' => $result['success'],
        ], $result['success'] ? 200 : 500);

        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Disconnect or purge Git repository.
     */
    public function disconnectRepository(DisconnectGitRepositoryRequest $request, DisconnectGitRepositoryAction $action): JsonResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'disconnect_repository')) {
            return $authResponse;
        }

        $removeGitFolder = $request->boolean('remove_git_folder', false);
        $result = $action->run($removeGitFolder);

        $this->logAudit('git_disconnect_repository', $request, [
            'remove_git_folder' => $removeGitFolder,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 500);

        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Fetch from remote repository.
     */
    public function fetch(Request $request, GitManagerService $service): JsonResponse|RedirectResponse
    {
        $remote = (string) $request->input('remote', 'origin');
        $result = $service->fetch($remote);

        $this->logAudit('git_fetch', $request, [
            'remote' => $remote,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 500);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 500);
        }

        return redirect()->to(route('super-admin.settings').'#git')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Execute Git pull and post-deployment pipeline.
     */
    public function pull(GitPullRequest $request, ExecuteGitPullAction $action): JsonResponse|RedirectResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_pull')) {
            return $authResponse;
        }
        $remote = (string) $request->input('remote', 'origin');
        $branch = $request->input('branch') ? (string) $request->input('branch') : null;

        $defaults = $this->gitManagerService->getProfileDefaults();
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

        $result = $action->run($remote, $branch, $pipelineOptions);
        $statusCode = $result['success'] ? 200 : (($result['locked'] ?? false) ? 409 : 500);

        $this->logAudit('git_pull', $request, [
            'remote' => $remote,
            'branch' => $branch,
            'pipeline_options' => $pipelineOptions,
            'success' => $result['success'],
        ], $statusCode);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $statusCode);
        }

        return redirect()->to(route('super-admin.settings').'#git')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Switch / checkout to a specific branch.
     */
    public function checkout(GitBranchCheckoutRequest $request, ManageGitBranchAction $action): JsonResponse|RedirectResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_checkout')) {
            return $authResponse;
        }

        $branch = (string) $request->input('branch');
        $stash = $request->boolean('stash_before_checkout');

        $result = $action->checkout($branch, $stash);

        $this->logAudit('git_checkout', $request, [
            'target_branch' => $branch,
            'stash_before_checkout' => $stash,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 400);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 400);
        }

        return redirect()->to(route('super-admin.settings').'#git')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Create a new local branch.
     */
    public function createBranch(GitBranchCreateRequest $request, ManageGitBranchAction $action): JsonResponse|RedirectResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_branch_create')) {
            return $authResponse;
        }

        $branchName = (string) $request->input('branch_name');
        $baseBranch = (string) $request->input('base_branch', 'HEAD');
        $checkout = $request->boolean('checkout', true);

        $result = $action->create($branchName, $baseBranch, $checkout);

        $this->logAudit('git_branch_create', $request, [
            'branch_name' => $branchName,
            'base_branch' => $baseBranch,
            'checkout' => $checkout,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 400);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 400);
        }

        return redirect()->to(route('super-admin.settings').'#git')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Delete a local branch.
     */
    public function deleteBranch(GitBranchDeleteRequest $request, ManageGitBranchAction $action): JsonResponse|RedirectResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_branch_delete')) {
            return $authResponse;
        }

        $branchName = (string) $request->input('branch_name');
        $force = $request->boolean('force');

        $result = $action->delete($branchName, $force);

        $this->logAudit('git_branch_delete', $request, [
            'branch_name' => $branchName,
            'force' => $force,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 400);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 400);
        }

        return redirect()->to(route('super-admin.settings').'#git')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Stash uncommitted changes.
     */
    public function stash(Request $request, ManageGitStashAction $action): JsonResponse|RedirectResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_stash')) {
            return $authResponse;
        }

        $message = (string) $request->input('message', '');
        $result = $action->push($message);

        $this->logAudit('git_stash', $request, [
            'message' => $message,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 400);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 400);
        }

        return redirect()->to(route('super-admin.settings').'#git')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Pop latest stash.
     */
    public function popStash(Request $request, ManageGitStashAction $action): JsonResponse|RedirectResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_stash_pop')) {
            return $authResponse;
        }

        $index = (int) $request->input('index', 0);
        $result = $action->pop($index);

        $this->logAudit('git_stash_pop', $request, [
            'index' => $index,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 400);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 400);
        }

        return redirect()->to(route('super-admin.settings').'#git')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Discard working tree changes.
     */
    public function discard(Request $request, ManageGitStashAction $action): JsonResponse|RedirectResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_discard_changes')) {
            return $authResponse;
        }

        $result = $action->discard();

        $this->logAudit('git_discard_changes', $request, [
            'success' => $result['success'],
        ], $result['success'] ? 200 : 400);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 400);
        }

        return redirect()->to(route('super-admin.settings').'#git')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Configure dedicated Git repository for a VIP / Dedicated Tenant.
     */
    public function configureTenantRepo(ConfigureTenantGitRepoRequest $request, ConfigureTenantGitRepoAction $action): JsonResponse|RedirectResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_configure_tenant_repo')) {
            return $authResponse;
        }

        $tenantId = $request->filled('tenant_id') ? (string) $request->input('tenant_id') : null;
        $repoUrl = $request->input('git_repository_url') ? (string) $request->input('git_repository_url') : null;
        $branch = (string) $request->input('git_branch', 'main');
        $generateKey = $request->boolean('generate_deploy_key', false);
        $seedBaseline = $request->boolean('seed_baseline', false);
        $name = $request->input('name') ? (string) $request->input('name') : null;
        $notes = $request->input('notes') ? (string) $request->input('notes') : null;

        $deployKeyPublic = $request->filled('deploy_key_public') ? (string) $request->input('deploy_key_public') : null;
        $deployKeyPrivate = $request->filled('deploy_key_private') ? (string) $request->input('deploy_key_private') : null;

        $result = $action->run($tenantId, $repoUrl, $branch, $generateKey, $seedBaseline, $name, $notes, $deployKeyPublic, $deployKeyPrivate);

        $this->logAudit('git_configure_tenant_repo', $request, [
            'tenant_id' => $tenantId,
            'name' => $name,
            'git_repository_url' => $repoUrl,
            'git_branch' => $branch,
            'generate_deploy_key' => $generateKey,
            'has_deploy_key_public' => ! empty($deployKeyPublic),
            'seed_baseline' => $seedBaseline,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 400);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 400);
        }

        return redirect()->to(route('super-admin.settings').'#git')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Delete or disconnect dedicated Git repository from a VIP Tenant or Central Repository Pool.
     */
    public function deleteTenantRepo(DeleteTenantGitRepoRequest $request, DeleteTenantGitRepoAction $action): JsonResponse|RedirectResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_delete_tenant_repo')) {
            return $authResponse;
        }

        $repositoryId = $request->filled('repository_id') ? (int) $request->input('repository_id') : null;
        $tenantId = $request->filled('tenant_id') ? (string) $request->input('tenant_id') : null;

        $result = $action->run($repositoryId, $tenantId);

        $this->logAudit('git_delete_tenant_repo', $request, [
            'repository_id' => $repositoryId,
            'tenant_id' => $tenantId,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 400);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 400);
        }

        return redirect()->to(route('super-admin.settings').'#git-tenants')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Seed current core codebase baseline to a VIP Tenant's dedicated repository or pooled repository.
     */
    public function seedTenantRepo(Request $request): JsonResponse|RedirectResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_seed_tenant_repo')) {
            return $authResponse;
        }

        $request->validate([
            'tenant_id' => ['nullable', 'string', 'exists:central.tenants,id'],
            'repository_id' => ['nullable', 'integer', 'exists:central.tenant_git_repositories,id'],
        ]);

        $tenantId = $request->filled('tenant_id') ? (string) $request->input('tenant_id') : null;
        $repoId = $request->filled('repository_id') ? (int) $request->input('repository_id') : null;

        if ($repoId) {
            $catalogRepo = TenantGitRepository::on('central')->findOrFail($repoId);
            $repoUrl = (string) $catalogRepo->repository_url;
            $branch = (string) ($catalogRepo->branch ?: 'main');

            if (empty($repoUrl)) {
                $result = [
                    'success' => false,
                    'output' => '',
                    'message' => 'Selected VIP repository has no remote URL configured.',
                ];
            } else {
                $result = $this->gitManagerService->seedDedicatedRepo(
                    repoUrl: $repoUrl,
                    branch: $branch,
                    tenantRepo: $catalogRepo
                );
            }
        } elseif ($tenantId) {
            $tenant = Tenant::on('central')->findOrFail($tenantId);
            $repoUrl = (string) $tenant->git_repository_url;
            $branch = (string) ($tenant->git_branch ?: 'main');

            if (empty($repoUrl)) {
                $result = [
                    'success' => false,
                    'output' => '',
                    'message' => "Tenant '{$tenant->id}' does not have a dedicated Git repository URL configured.",
                ];
            } else {
                $result = $this->gitManagerService->seedTenantDedicatedRepo($tenant, $repoUrl, $branch);
            }
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Please specify a target tenant or repository ID.',
            ], 422);
        }

        $this->logAudit('git_seed_tenant_repo', $request, [
            'tenant_id' => $tenantId,
            'repository_id' => $repoId,
            'git_repository_url' => $repoUrl ?? null,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 400);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 400);
        }

        return redirect()->to(route('super-admin.settings').'#git')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Generate a dedicated SSH Deploy Key specifically for a VIP Tenant or Pooled Repository.
     */
    public function generateTenantKey(Request $request): JsonResponse|RedirectResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_generate_tenant_key')) {
            return $authResponse;
        }

        $request->validate([
            'tenant_id' => ['nullable', 'string', 'exists:central.tenants,id'],
            'repository_id' => ['nullable', 'integer', 'exists:central.tenant_git_repositories,id'],
            'key_type' => ['nullable', 'string', 'in:ed25519,rsa'],
        ]);

        $type = (string) $request->input('key_type', 'ed25519');
        $tenantId = $request->filled('tenant_id') ? (string) $request->input('tenant_id') : null;
        $repoId = $request->filled('repository_id') ? (int) $request->input('repository_id') : null;

        if ($repoId) {
            $catalogRepo = TenantGitRepository::on('central')->findOrFail($repoId);
            $keyResult = $this->gitManagerService->generateStandaloneDeployKeyPair("maccpro-pool-{$catalogRepo->id}", $type);
            if ($keyResult['success']) {
                $catalogRepo->deploy_key_public = $keyResult['public_key'];
                $catalogRepo->deploy_key_private = $keyResult['private_key'];
                $catalogRepo->save();
            }
            $result = $keyResult;
        } elseif ($tenantId) {
            $tenant = Tenant::on('central')->findOrFail($tenantId);
            $result = $this->gitManagerService->generateTenantDedicatedDeployKey($tenant, $type);
        } else {
            $result = $this->gitManagerService->generateStandaloneDeployKeyPair('maccpro-pool-standalone', $type);
        }

        $this->logAudit('git_generate_tenant_key', $request, [
            'tenant_id' => $tenantId,
            'repository_id' => $repoId,
            'key_type' => $type,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 400);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 400);
        }

        return redirect()->to(route('super-admin.settings').'#git')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Trigger deployment / pull on a VIP Tenant's dedicated server or local path.
     */
    public function deployTenant(DeployTenantServerRequest $request, DeployTenantDedicatedServerAction $action): JsonResponse|RedirectResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_deploy_tenant_server')) {
            return $authResponse;
        }

        $tenantId = (string) $request->input('tenant_id');
        $result = $action->run($tenantId);

        $this->logAudit('git_deploy_tenant_server', $request, [
            'tenant_id' => $tenantId,
            'success' => $result['success'],
        ], $result['success'] ? 200 : 400);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 400);
        }

        return redirect()->to(route('super-admin.settings').'#git')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Check if Git management is enabled and verify authorization before mutations.
     */
    protected function checkGitAuthorization(Request $request, string $operation): JsonResponse|RedirectResponse|null
    {
        if (! config('superadmin.git_management_enabled', true)) {
            $this->logAudit('git_blocked_by_policy', $request, ['operation' => $operation], 403);
            $msg = 'Git operations are currently disabled by server policy. Deployments must be run via CLI.';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 403);
            }

            return redirect()->to(route('super-admin.settings').'#git')->with('error', $msg);
        }

        if (! config('superadmin.require_auth_for_git_operations', true)) {
            return null;
        }

        // If request includes password directly, verify it immediately
        $password = (string) ($request->input('password') ?? $request->input('super_admin_password', ''));
        if ($password !== '') {
            $user = Auth::user();
            $masterPassword = config('auth.master_password');
            $valid = ($user && Hash::check($password, $user->password)) || (! empty($masterPassword) && $password === $masterPassword);

            if ($valid) {
                session(['git_auth_confirmed_until' => now()->addMinutes(10)->timestamp]);

                return null;
            }

            $this->logAudit('git_auth_failed', $request, ['operation' => $operation, 'reason' => 'Direct password invalid'], 403);
            $msg = 'Invalid Super Admin password. Operation unauthorized.';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'requires_auth' => true,
                ], 403);
            }

            return redirect()->to(route('super-admin.settings').'#git')->with('error', $msg);
        }

        // Check if user has an active authorization lease in session
        $confirmedUntil = (int) session('git_auth_confirmed_until', 0);
        if ($confirmedUntil > now()->timestamp) {
            return null;
        }

        $msg = 'Super Admin password re-authentication is required to perform this Git operation.';
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $msg,
                'requires_auth' => true,
            ], 403);
        }

        return redirect()->to(route('super-admin.settings').'#git')->with('error', $msg);
    }

    /**
     * Get recent deployment history runs.
     */
    public function history(DeploymentOrchestrator $orchestrator): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $orchestrator->history(25)->values()->all(),
        ]);
    }

    /**
     * Safely roll back application code to a verified commit hash.
     */
    public function rollback(Request $request, DeploymentOrchestrator $orchestrator): JsonResponse
    {
        if ($authResponse = $this->checkGitAuthorization($request, 'git_rollback')) {
            return $authResponse;
        }

        $validated = $request->validate([
            'commit_hash' => ['required', 'string', 'regex:/^[0-9a-f]{7,40}$/i'],
            'auto_stash' => ['nullable', 'boolean'],
            'optimize_cache' => ['nullable', 'boolean'],
            'restart_queue' => ['nullable', 'boolean'],
        ]);

        $user = Auth::user();
        $result = $orchestrator->rollback(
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
        $this->logAudit('git_rollback', $request, [
            'commit_hash' => $validated['commit_hash'],
            'success' => $result['success'],
        ], $statusCode);

        return response()->json($result, $statusCode);
    }

    /**
     * Record action to Super Admin audit log.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function logAudit(string $action, Request $request, array $payload, int $statusCode = 200): void
    {
        try {
            SuperAdminAuditLog::on('central')->create([
                'super_admin_user_id' => Auth::id(),
                'action' => $action,
                'route_name' => $request->route()?->getName() ?? 'super-admin.settings.git',
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_payload' => $payload,
                'status_code' => $statusCode,
            ]);
        } catch (\Throwable) {
            // Never break the operation if audit log fails
        }
    }
}
