<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions\Git;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantGitRepository;
use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class ConfigureTenantGitRepoAction extends Action
{
    public function __construct(
        protected GitManagerService $gitManagerService
    ) {}

    /**
     * Configure dedicated Git repository for a VIP Tenant or Central VIP Repository Pool.
     *
     * @return array{success: bool, output: string, message: string, tenant: ?Tenant, repository: ?TenantGitRepository}
     */
    public function run(
        ?string $tenantId = null,
        ?string $repoUrl = null,
        string $branch = 'main',
        bool $generateDeployKey = false,
        bool $seedBaseline = false,
        ?string $name = null,
        ?string $notes = null,
        ?string $deployKeyPublic = null,
        ?string $deployKeyPrivate = null
    ): array {
        $repoUrl = ! empty($repoUrl) ? trim($repoUrl) : null;
        $branch = ! empty($branch) ? $this->gitManagerService->sanitizeRefName($branch) : 'main';

        if (! empty($repoUrl)) {
            if (! $this->gitManagerService->isValidRemoteUrl($repoUrl)) {
                return [
                    'success' => false,
                    'output' => '',
                    'message' => 'Invalid Git repository URL format. Please provide a valid SSH or HTTPS URL.',
                    'tenant' => null,
                    'repository' => null,
                ];
            }

            // Security Guard: Prevent circular pointing of tenant/pool repo to central SaaS platform repository
            $centralRemoteUrl = (string) $this->gitManagerService->getRemoteUrl();
            if (! empty($centralRemoteUrl) && $this->gitManagerService->normalizeGitUrl($repoUrl) === $this->gitManagerService->normalizeGitUrl($centralRemoteUrl)) {
                return [
                    'success' => false,
                    'output' => '',
                    'message' => 'Security violation: A VIP tenant or pool repository cannot use the central SaaS platform repository URL. Dedicated repositories must remain isolated from central core.',
                    'tenant' => null,
                    'repository' => null,
                ];
            }
        }

        $logs = [];

        // Case A: Unassigned Repository (Save to VIP Available Pool)
        if (empty($tenantId)) {
            $poolRepo = null;
            $publicKey = ! empty($deployKeyPublic) ? trim($deployKeyPublic) : null;
            $privateKey = ! empty($deployKeyPrivate) ? trim($deployKeyPrivate) : null;

            if ($generateDeployKey && empty($publicKey)) {
                $keyResult = $this->gitManagerService->generateStandaloneDeployKeyPair(
                    $name ? "maccpro-pool-{$name}" : 'maccpro-vip-pool-key'
                );
                if ($keyResult['success']) {
                    $publicKey = $keyResult['public_key'];
                    $privateKey = $keyResult['private_key'];
                    $logs[] = '[OK] Generated dedicated SSH Deploy Key for VIP repository pool.';
                } else {
                    $logs[] = '[WARNING] Could not generate SSH Deploy Key: '.($keyResult['message'] ?? '');
                }
            } elseif (! empty($publicKey)) {
                $logs[] = '[OK] Attached dedicated SSH Deploy Key to VIP repository pool.';
            }

            $effectiveUrl = $repoUrl ?: ('pending-vip-pool-'.time().'-'.bin2hex(random_bytes(3)));
            $displayName = $name ?: ($repoUrl ? basename($repoUrl, '.git') : 'VIP Dedicated Repo');

            if (! Schema::connection('central')->hasTable('tenant_git_repositories')) {
                return [
                    'success' => false,
                    'output' => implode("\n", $logs),
                    'message' => "Database table 'tenant_git_repositories' does not exist. Please run 'php artisan migrate' to initialize the repository pool.",
                    'tenant' => null,
                    'repository' => null,
                ];
            }

            $existing = $repoUrl ? TenantGitRepository::on('central')->where('repository_url', $repoUrl)->first() : null;

            if ($existing) {
                $poolRepo = $existing;
                $poolRepo->name = $displayName;
                $poolRepo->branch = $branch;
                if ($publicKey) {
                    $poolRepo->deploy_key_public = $publicKey;
                    $poolRepo->deploy_key_private = $privateKey;
                }
                if ($notes !== null) {
                    $poolRepo->notes = $notes;
                }
                $poolRepo->status = $poolRepo->tenant_id ? 'assigned' : 'available';
                $poolRepo->save();
            } else {
                $poolRepo = TenantGitRepository::on('central')->create([
                    'tenant_id' => null,
                    'name' => $displayName,
                    'repository_url' => $effectiveUrl,
                    'branch' => $branch,
                    'deploy_key_public' => $publicKey,
                    'deploy_key_private' => $privateKey,
                    'status' => 'available',
                    'notes' => $notes,
                ]);
            }

            $logs[] = "[OK] VIP repository '{$displayName}' added to Central VIP Available Repositories Pool.";

            if ($seedBaseline && ! empty($repoUrl) && $poolRepo) {
                $seedResult = $this->gitManagerService->seedDedicatedRepo(
                    repoUrl: $repoUrl,
                    branch: $branch,
                    tenantRepo: $poolRepo
                );
                $logs[] = $seedResult['message'];
                if (! empty($seedResult['output'])) {
                    $logs[] = $seedResult['output'];
                }
                if (! $seedResult['success']) {
                    return [
                        'success' => false,
                        'output' => implode("\n", $logs),
                        'message' => "Repository pooled, but baseline code seeding failed: {$seedResult['message']}",
                        'tenant' => null,
                        'repository' => $poolRepo,
                    ];
                }
            }

            return [
                'success' => true,
                'output' => implode("\n", $logs),
                'message' => "Dedicated Git repository '{$displayName}' saved to VIP Available Repositories Pool successfully.",
                'tenant' => null,
                'repository' => $poolRepo,
            ];
        }

        // Case B: Assigned to specific Tenant
        $tenant = Tenant::on('central')->findOrFail($tenantId);

        // 1. Attach or generate dedicated deploy key if requested
        if (! empty($deployKeyPublic)) {
            $tenant->git_deploy_key_type = 'ed25519';
            $tenant->git_deploy_key_public = trim($deployKeyPublic);
            if (! empty($deployKeyPrivate)) {
                $tenant->git_deploy_key_private = Crypt::encryptString(trim($deployKeyPrivate));
            }
            $tenant->save();
            $logs[] = '[OK] Attached dedicated SSH Deploy Key to tenant.';
        } elseif ($generateDeployKey) {
            $keyResult = $this->gitManagerService->generateTenantDedicatedDeployKey($tenant);
            if ($keyResult['success']) {
                $logs[] = '[OK] Generated dedicated SSH Deploy Key for tenant.';
            } else {
                $logs[] = '[WARNING] Could not generate dedicated SSH Deploy Key: '.($keyResult['message'] ?? '');
            }
        }

        // 2. Update tenant model
        $tenant->git_repository_url = $repoUrl;
        $tenant->git_branch = $branch;
        $tenant->save();
        $logs[] = "[OK] Updated tenant '{$tenant->id}' Git repository configuration.";

        // 3. Update or create catalog record
        $catalogRepo = null;
        if (Schema::connection('central')->hasTable('tenant_git_repositories')) {
            $catalogRepo = TenantGitRepository::on('central')->updateOrCreate(
                ['tenant_id' => $tenant->id],
                [
                    'name' => $name ?: "{$tenant->id} Dedicated Repo",
                    'repository_url' => $repoUrl ?: ("pending-repo-tenant-{$tenant->id}"),
                    'branch' => $branch,
                    'deploy_key_public' => $tenant->git_deploy_key_public,
                    'deploy_key_private' => $tenant->git_deploy_key_private ? Crypt::decryptString((string) $tenant->git_deploy_key_private) : null,
                    'status' => 'assigned',
                    'notes' => $notes,
                ]
            );
        }

        // 4. Seed baseline core codebase if requested
        if ($seedBaseline && ! empty($repoUrl)) {
            $seedResult = $this->gitManagerService->seedTenantDedicatedRepo($tenant, $repoUrl, $branch);
            $logs[] = $seedResult['message'];
            if (! empty($seedResult['output'])) {
                $logs[] = $seedResult['output'];
            }
            if (! $seedResult['success']) {
                return [
                    'success' => false,
                    'output' => implode("\n", $logs),
                    'message' => "Repository configured, but baseline code seeding failed: {$seedResult['message']}",
                    'tenant' => $tenant,
                    'repository' => $catalogRepo,
                ];
            }
        }

        return [
            'success' => true,
            'output' => implode("\n", $logs),
            'message' => "Dedicated Git repository configuration for tenant '{$tenant->id}' saved successfully.",
            'tenant' => $tenant,
            'repository' => $catalogRepo,
        ];
    }
}
