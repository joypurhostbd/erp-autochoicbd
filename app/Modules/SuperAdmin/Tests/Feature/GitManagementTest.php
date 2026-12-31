<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Feature;

use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Actions\Git\ConfigureTenantGitRepoAction;
use App\Modules\SuperAdmin\Actions\Git\ConnectGitRepositoryAction;
use App\Modules\SuperAdmin\Actions\Git\DeployTenantDedicatedServerAction;
use App\Modules\SuperAdmin\Actions\Git\DisconnectGitRepositoryAction;
use App\Modules\SuperAdmin\Actions\Git\ExecuteGitPullAction;
use App\Modules\SuperAdmin\Actions\Git\GenerateDeployKeyAction;
use App\Modules\SuperAdmin\Actions\Git\GetDeployKeyAction;
use App\Modules\SuperAdmin\Actions\Git\GetGitRepositoryStatusAction;
use App\Modules\SuperAdmin\Actions\Git\ManageGitBranchAction;
use App\Modules\SuperAdmin\Actions\Git\ManageGitStashAction;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantGitRepository;
use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Modules\SuperAdmin\UI\WEB\Controllers\GitManagementController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GitManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $schema = Schema::connection('central');
        if (! $schema->hasTable('users')) {
            $schema->create('users', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->boolean('is_super_admin')->default(false);
                $table->timestamp('email_verified_at')->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('tenants')) {
            $schema->create('tenants', function ($table) {
                $table->string('id')->primary();
                $table->string('name')->nullable();
                $table->string('deployment_target')->default('shared');
                $table->string('git_repository_url')->nullable();
                $table->string('git_branch')->nullable();
                $table->text('git_deploy_key_public')->nullable();
                $table->text('git_deploy_key_private')->nullable();
                $table->timestamp('git_last_sync_at')->nullable();
                $table->string('git_last_deployed_commit', 40)->nullable();
                $table->boolean('is_active')->default(true);
                $table->json('data')->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('domains')) {
            $schema->create('domains', function ($table) {
                $table->id();
                $table->string('domain', 255)->unique();
                $table->string('tenant_id');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('tenant_git_repositories')) {
            $schema->create('tenant_git_repositories', function ($table) {
                $table->id();
                $table->string('tenant_id')->nullable()->index();
                $table->string('name')->nullable();
                $table->string('repository_url', 500)->unique();
                $table->string('branch', 100)->default('main');
                $table->text('deploy_key_public')->nullable();
                $table->text('deploy_key_private')->nullable();
                $table->string('status', 30)->default('available');
                $table->timestamp('last_sync_at')->nullable();
                $table->string('last_deployed_commit', 50)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    protected function tearDown(): void
    {
        try {
            DB::connection('central')->table('tenant_git_repositories')->delete();
            DB::connection('central')->table('tenants')
                ->where('id', 'like', '%test%')
                ->orWhere('id', 'like', '%del_repo%')
                ->orWhere('id', 'like', '%vip%')
                ->orWhere('id', 'like', '%client_isolated%')
                ->orWhere('id', 'like', '%restricted%')
                ->delete();
        } catch (\Throwable) {
            // Ignore if tables do not exist
        }

        parent::tearDown();
    }

    public function test_git_manager_service_returns_valid_status_structure(): void
    {
        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);
        $status = $service->getStatus();

        $this->assertIsArray($status);
        $this->assertArrayHasKey('is_git', $status);
        $this->assertArrayHasKey('current_branch', $status);
        $this->assertArrayHasKey('is_clean', $status);
        $this->assertArrayHasKey('ahead_count', $status);
        $this->assertArrayHasKey('behind_count', $status);
        $this->assertArrayHasKey('latest_commit', $status);
    }

    public function test_git_manager_service_identifies_protected_branches(): void
    {
        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);

        $this->assertTrue($service->isProtectedBranch('main'));
        $this->assertTrue($service->isProtectedBranch('master'));
        $this->assertTrue($service->isProtectedBranch('dev'));
        $this->assertTrue($service->isProtectedBranch('staging'));
        $this->assertTrue($service->isProtectedBranch('production'));

        $this->assertFalse($service->isProtectedBranch('feature/custom-module'));
        $this->assertFalse($service->isProtectedBranch('enterprise/test-client'));
    }

    public function test_git_manager_service_prevents_deleting_protected_branch(): void
    {
        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);
        $result = $service->deleteBranch('main');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('protected', $result['message']);
    }

    public function test_git_manager_service_sanitizes_ref_names(): void
    {
        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);

        // Leading hyphen disallowed
        $this->assertSame('my-branch', $service->sanitizeRefName('-my-branch'));

        // Illegal shell chars stripped or invalid
        $this->assertSame('', $service->sanitizeRefName('branch;rm -rf /'));
        $this->assertSame('', $service->sanitizeRefName('branch$(whoami)'));
        $this->assertSame('', $service->sanitizeRefName('branch..other'));
        $this->assertSame('', $service->sanitizeRefName('branch~1'));
        $this->assertSame('', $service->sanitizeRefName('branch^2'));

        // Valid branch names
        $this->assertSame('feature/custom-pos-1.0', $service->sanitizeRefName('feature/custom-pos-1.0'));
        $this->assertSame('enterprise/megastore_v2', $service->sanitizeRefName('enterprise/megastore_v2'));
    }

    public function test_git_actions_are_resolvable_from_container(): void
    {
        $this->assertInstanceOf(GetGitRepositoryStatusAction::class, $this->app->make(GetGitRepositoryStatusAction::class));
        $this->assertInstanceOf(ExecuteGitPullAction::class, $this->app->make(ExecuteGitPullAction::class));
        $this->assertInstanceOf(ManageGitBranchAction::class, $this->app->make(ManageGitBranchAction::class));
        $this->assertInstanceOf(ConfigureTenantGitRepoAction::class, $this->app->make(ConfigureTenantGitRepoAction::class));
        $this->assertInstanceOf(ManageGitStashAction::class, $this->app->make(ManageGitStashAction::class));
        $this->assertInstanceOf(DeployTenantDedicatedServerAction::class, $this->app->make(DeployTenantDedicatedServerAction::class));
    }

    public function test_git_management_controller_is_resolvable(): void
    {
        $this->assertInstanceOf(GitManagementController::class, $this->app->make(GitManagementController::class));
    }

    public function test_get_git_repository_status_action_aggregates_complete_payload(): void
    {
        /** @var GetGitRepositoryStatusAction $action */
        $action = $this->app->make(GetGitRepositoryStatusAction::class);
        $payload = $action->run();

        $this->assertIsArray($payload);
        $this->assertArrayHasKey('status', $payload);
        $this->assertArrayHasKey('branches', $payload);
        $this->assertArrayHasKey('recent_commits', $payload);
        $this->assertArrayHasKey('tenant_repositories', $payload);
        $this->assertArrayHasKey('tenant_branches', $payload);
    }

    public function test_git_manager_service_can_archive_ref(): void
    {
        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);
        $tempPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_archive_'.time().'.tar.gz';

        $result = $service->archiveRef('HEAD', $tempPath);
        $this->assertTrue($result);
        $this->assertFileExists($tempPath);

        @unlink($tempPath);
    }

    public function test_git_manager_service_reports_management_and_auth_config(): void
    {
        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);
        $status = $service->getStatus();

        $this->assertArrayHasKey('management_enabled', $status);
        $this->assertArrayHasKey('auth_required', $status);
        $this->assertTrue($service->isManagementEnabled());
        $this->assertTrue($service->isAuthRequired());
    }

    public function test_unauthenticated_requests_to_git_routes_return_unauthorized_json(): void
    {
        $response = $this->postJson('/super-admin/settings/git/verify-auth', ['password' => 'secret']);
        $response->assertStatus(401);
    }

    public function test_superadmin_can_verify_auth_with_correct_password(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        $response = $this->actingAs($superAdmin)->postJson('/super-admin/settings/git/verify-auth', [
            'password' => 'WrongPassword',
        ]);
        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
            ]);

        $response = $this->actingAs($superAdmin)->postJson('/super-admin/settings/git/verify-auth', [
            'password' => 'SuperSecret123!',
        ]);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertTrue(session()->has('git_auth_confirmed_until'));
    }

    public function test_mutating_git_actions_require_superadmin_authorization(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        // Without auth confirmed in session or request
        $response = $this->actingAs($superAdmin)->postJson('/super-admin/settings/git/pull', [
            'branch' => 'main',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'requires_auth' => true,
            ]);
    }

    public function test_git_manager_service_can_validate_remote_urls(): void
    {
        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);

        // Valid URLs
        $this->assertTrue($service->isValidRemoteUrl('https://github.com/maccpro/erp.git'));
        $this->assertTrue($service->isValidRemoteUrl('https://gitlab.com/org/project.git'));
        $this->assertTrue($service->isValidRemoteUrl('git@github.com:maccpro/erp.git'));
        $this->assertTrue($service->isValidRemoteUrl('git@gitlab.com:org/sub-group/project.git'));

        // Invalid / Malicious URLs
        $this->assertFalse($service->isValidRemoteUrl(''));
        $this->assertFalse($service->isValidRemoteUrl('ftp://example.com/repo.git'));
        $this->assertFalse($service->isValidRemoteUrl('https://github.com/maccpro/erp.git; rm -rf /'));
        $this->assertFalse($service->isValidRemoteUrl('--upload-pack=exploit'));
        $this->assertFalse($service->isValidRemoteUrl('git@github.com:$(whoami)/repo.git'));
    }

    public function test_new_git_actions_resolvable_from_container(): void
    {
        $this->assertInstanceOf(ConnectGitRepositoryAction::class, $this->app->make(ConnectGitRepositoryAction::class));
        $this->assertInstanceOf(DisconnectGitRepositoryAction::class, $this->app->make(DisconnectGitRepositoryAction::class));
        $this->assertInstanceOf(GenerateDeployKeyAction::class, $this->app->make(GenerateDeployKeyAction::class));
        $this->assertInstanceOf(GetDeployKeyAction::class, $this->app->make(GetDeployKeyAction::class));
    }

    public function test_deploy_key_generation_and_retrieval(): void
    {
        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);

        $result = $service->generateDeployKey('ed25519', 'test-deploy-key');
        $this->assertTrue($result['success']);
        $this->assertNotNull($result['public_key']);
        $this->assertStringContainsString('test-deploy-key', (string) $result['public_key']);

        $info = $service->getDeployKeyInfo();
        $this->assertTrue($info['has_key']);
        $this->assertNotNull($info['public_key']);

        $deleteResult = $service->deleteDeployKey();
        $this->assertTrue($deleteResult['success']);

        $infoAfter = $service->getDeployKeyInfo();
        $this->assertFalse($infoAfter['has_key']);
    }

    public function test_connect_repository_endpoint_enforces_validation_and_auth(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        // Rejects invalid URL
        $response = $this->actingAs($superAdmin)->postJson('/super-admin/settings/git/repository/connect', [
            'remote_url' => 'not-a-valid-url',
        ]);
        $response->assertStatus(422);

        // Requires auth lease or password
        $response = $this->actingAs($superAdmin)->postJson('/super-admin/settings/git/repository/connect', [
            'remote_url' => 'https://github.com/maccpro/erp.git',
        ]);
        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'requires_auth' => true,
            ]);
    }

    public function test_configure_tenant_git_repo_action_and_deploy_key_generation(): void
    {
        /** @var Tenant $tenant */
        $tenant = Tenant::on('central')->create([
            'id' => 'vip-tenant-'.uniqid(),
            'name' => 'VIP Dedicated Test Tenant',
        ]);

        /** @var ConfigureTenantGitRepoAction $action */
        $action = $this->app->make(ConfigureTenantGitRepoAction::class);

        // Configure dedicated repo with deploy key generation
        $result = $action->run(
            tenantId: $tenant->id,
            repoUrl: 'git@github.com:vip-clients/custom-erp.git',
            branch: 'main',
            generateDeployKey: true,
            seedBaseline: false
        );

        $this->assertTrue($result['success']);
        $tenant->refresh();

        $this->assertSame('git@github.com:vip-clients/custom-erp.git', $tenant->git_repository_url);
        $this->assertSame('main', $tenant->git_branch);
        $this->assertTrue($tenant->isDedicatedGitRepo());
        $this->assertNotNull($tenant->git_deploy_key_public);
        $this->assertNotNull($tenant->git_deploy_key_private);
        $this->assertStringContainsString('ssh-', $tenant->getGitDeployKeyPublic() ?? '');

        // Cleanup
        $tenant->delete();
    }

    public function test_superadmin_can_generate_tenant_deploy_key_via_endpoint(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        /** @var Tenant $tenant */
        $tenant = Tenant::on('central')->create([
            'id' => 'vip-key-'.uniqid(),
            'name' => 'VIP Key Test Tenant',
        ]);

        $response = $this->actingAs($superAdmin)->postJson('/super-admin/settings/git/tenants/generate-key', [
            'tenant_id' => $tenant->id,
            'super_admin_password' => 'SuperSecret123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $tenant->refresh();
        $this->assertNotNull($tenant->git_deploy_key_public);

        // Cleanup
        $tenant->delete();
    }

    public function test_git_discard_endpoint_enforces_auth_and_resolves_properly(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        // 1. Direct call without auth returns 403 requiring auth
        $response = $this->actingAs($superAdmin)->postJson(route('super-admin.settings.git.discard'));
        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'requires_auth' => true,
            ]);

        // 2. Mock ManageGitStashAction so the test does not run 'git checkout -- .' on actual working tree
        $this->mock(ManageGitStashAction::class, function ($mock) {
            $mock->shouldReceive('discard')
                ->once()
                ->andReturn([
                    'success' => true,
                    'output' => 'Cleaned working tree',
                    'message' => 'Working directory changes discarded.',
                ]);
        });

        // 3. Direct call with super admin password passes auth lease check
        $responseWithAuth = $this->actingAs($superAdmin)->postJson(route('super-admin.settings.git.discard'), [
            'password' => 'SuperSecret123!',
        ]);

        $responseWithAuth->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Working directory changes discarded.',
            ]);
    }

    public function test_git_manager_service_returns_all_tenants_for_git_management(): void
    {
        Tenant::on('central')->create([
            'id' => 'vip_tenant_test_'.uniqid(),
            'name' => 'VIP Corp',
            'deployment_target' => 'dedicated',
            'git_repository_url' => 'git@github.com:vipcorp/custom-erp.git',
            'git_branch' => 'main',
            'git_deploy_key_public' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAI...',
        ]);

        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);
        $allTenants = $service->getAllTenantsForGitManagement();

        $this->assertGreaterThan(0, $allTenants->count());
        $first = $allTenants->first();
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('domain', $first);
        $this->assertArrayHasKey('has_repo', $first);
        $this->assertArrayHasKey('git_repository_url', $first);
        $this->assertArrayHasKey('git_branch', $first);
        $this->assertArrayHasKey('has_deploy_key', $first);
    }

    public function test_get_git_repository_status_action_includes_all_tenants(): void
    {
        /** @var GetGitRepositoryStatusAction $action */
        $action = $this->app->make(GetGitRepositoryStatusAction::class);
        $status = $action->run();

        $this->assertArrayHasKey('all_tenants', $status);
        $this->assertInstanceOf(Collection::class, $status['all_tenants']);
    }

    public function test_central_pull_prevents_pulling_from_vip_tenant_dedicated_repository(): void
    {
        $tenantRepoUrl = 'git@github.com:client-isolated/bespoke-erp.git';

        Tenant::on('central')->create([
            'id' => 'client_isolated_'.uniqid(),
            'name' => 'Isolated Client',
            'git_repository_url' => $tenantRepoUrl,
        ]);

        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);

        // Assert service identifies tenant repo URL
        $this->assertTrue($service->isTenantRepositoryUrl($tenantRepoUrl));
        $this->assertTrue($service->isTenantRepositoryUrl('https://github.com/client-isolated/bespoke-erp.git'));
        $this->assertTrue($service->isTenantRepositoryUrl('https://github.com/client-isolated/bespoke-erp'));

        // Mock getRemoteUrl to return this tenant repo URL to simulate an unauthorized attempt to pull tenant code
        $mockService = \Mockery::mock(GitManagerService::class, [base_path()])->makePartial();
        $mockService->shouldReceive('getRemoteUrl')->andReturn($tenantRepoUrl);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Security violation: Central repository remote URL matches an isolated VIP tenant repository.');

        $mockService->pull();
    }

    public function test_central_connect_repository_rejects_vip_tenant_repository_url(): void
    {
        $tenantRepoUrl = 'git@github.com:restricted-client/erp-custom.git';

        Tenant::on('central')->create([
            'id' => 'restricted_'.uniqid(),
            'name' => 'Restricted Client',
            'git_repository_url' => $tenantRepoUrl,
        ]);

        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);

        $result = $service->connectRepository($tenantRepoUrl);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Security violation', $result['message']);
        $this->assertStringContainsString('isolated VIP tenant repository', $result['message']);
    }

    public function test_configure_tenant_git_repo_action_rejects_central_saas_repository_url(): void
    {
        $tenantId = 'vip_guard_'.uniqid();
        Tenant::on('central')->create([
            'id' => $tenantId,
            'name' => 'Guard Tenant',
        ]);

        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);
        $centralUrl = (string) $service->getRemoteUrl();

        if (empty($centralUrl)) {
            $centralUrl = 'git@github.com:maccpro/erp.git';
        }

        /** @var ConfigureTenantGitRepoAction $action */
        $action = $this->app->make(ConfigureTenantGitRepoAction::class);

        $result = $action->run(
            tenantId: $tenantId,
            repoUrl: $centralUrl,
            branch: 'main'
        );

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Security violation', $result['message']);
        $this->assertStringContainsString('cannot use the central SaaS platform repository URL', $result['message']);
    }

    public function test_configure_tenant_git_repo_action_links_new_tenant_successfully(): void
    {
        $tenantId = 'vip_success_'.uniqid();
        $tenant = Tenant::on('central')->create([
            'id' => $tenantId,
            'name' => 'Success Tenant',
        ]);

        /** @var ConfigureTenantGitRepoAction $action */
        $action = $this->app->make(ConfigureTenantGitRepoAction::class);

        $result = $action->run(
            tenantId: $tenantId,
            repoUrl: 'git@github.com:bespoke-corp/client-app.git',
            branch: 'custom-main',
            generateDeployKey: true,
            seedBaseline: false
        );

        $this->assertTrue($result['success']);
        $tenant->refresh();
        $this->assertEquals('git@github.com:bespoke-corp/client-app.git', $tenant->git_repository_url);
        $this->assertEquals('custom-main', $tenant->git_branch);
        $this->assertNotEmpty($tenant->git_deploy_key_public);
    }

    public function test_can_configure_unassigned_vip_repository_in_pool(): void
    {
        /** @var ConfigureTenantGitRepoAction $action */
        $action = $this->app->make(ConfigureTenantGitRepoAction::class);

        $repoUrl = 'git@github.com:bespoke-pool/pooled-app-'.uniqid().'.git';
        $result = $action->run(
            tenantId: null,
            repoUrl: $repoUrl,
            branch: 'production',
            generateDeployKey: true,
            seedBaseline: false,
            name: 'Megastore Bespoke Pool'
        );

        $this->assertTrue($result['success']);
        $this->assertNull($result['tenant']);
        $this->assertNotNull($result['repository']);

        $repo = TenantGitRepository::on('central')->where('repository_url', $repoUrl)->first();
        $this->assertNotNull($repo);
        $this->assertNull($repo->tenant_id);
        $this->assertEquals('available', $repo->status);
        $this->assertEquals('Megastore Bespoke Pool', $repo->name);
        $this->assertEquals('production', $repo->branch);
        $this->assertNotEmpty($repo->deploy_key_public);
    }

    public function test_get_available_git_repositories_returns_only_unassigned_available_records(): void
    {
        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);

        $availUrl = 'git@github.com:pool/avail-'.uniqid().'.git';
        $assignedUrl = 'git@github.com:pool/assigned-'.uniqid().'.git';

        TenantGitRepository::on('central')->create([
            'tenant_id' => null,
            'name' => 'Available Item',
            'repository_url' => $availUrl,
            'status' => 'available',
        ]);

        TenantGitRepository::on('central')->create([
            'tenant_id' => 'assigned_tenant_1',
            'name' => 'Assigned Item',
            'repository_url' => $assignedUrl,
            'status' => 'assigned',
        ]);

        $available = $service->getAvailableGitRepositories();

        $this->assertTrue($available->contains('repository_url', $availUrl));
        $this->assertFalse($available->contains('repository_url', $assignedUrl));
    }

    public function test_get_tenant_repositories_status_includes_both_pool_and_assigned_repos(): void
    {
        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);

        $poolUrl = 'git@github.com:pool/status-check-'.uniqid().'.git';
        TenantGitRepository::on('central')->create([
            'tenant_id' => null,
            'name' => 'Status Pool Item',
            'repository_url' => $poolUrl,
            'status' => 'available',
        ]);

        $statuses = $service->getTenantRepositoriesStatus();
        $poolItem = $statuses->firstWhere('git_repository_url', $poolUrl);

        $this->assertNotNull($poolItem);
        $this->assertTrue($poolItem['is_pool']);
        $this->assertNull($poolItem['tenant_id']);
        $this->assertEquals('Available in Pool', $poolItem['domain']);
    }

    public function test_pooled_repository_is_blocked_by_central_pull_anti_contamination_guard(): void
    {
        /** @var GitManagerService $service */
        $service = $this->app->make(GitManagerService::class);

        $baseUrl = 'git@github.com:pool/anti-contam-'.uniqid();
        $poolUrl = $baseUrl.'.git';
        TenantGitRepository::on('central')->create([
            'tenant_id' => null,
            'name' => 'Guard Check Pool Item',
            'repository_url' => $poolUrl,
            'status' => 'available',
        ]);

        $this->assertTrue($service->isTenantRepositoryUrl($poolUrl));
        $this->assertTrue($service->isTenantRepositoryUrl($baseUrl));
    }

    public function test_can_configure_vip_repository_with_pregenerated_deploy_key(): void
    {
        /** @var ConfigureTenantGitRepoAction $action */
        $action = $this->app->make(ConfigureTenantGitRepoAction::class);

        $poolUrl = 'git@github.com:pool/pregenerated-'.uniqid().'.git';
        $dummyPub = 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIPreGeneratedKeyTest';
        $dummyPriv = '-----BEGIN OPENSSH PRIVATE KEY-----test-----END OPENSSH PRIVATE KEY-----';

        $result = $action->run(
            tenantId: null,
            repoUrl: $poolUrl,
            branch: 'main',
            generateDeployKey: false,
            seedBaseline: false,
            name: 'Pre-generated Key Repo',
            notes: 'Test note',
            deployKeyPublic: $dummyPub,
            deployKeyPrivate: $dummyPriv
        );

        $this->assertTrue($result['success']);
        $this->assertNotNull($result['repository']);
        $this->assertEquals($dummyPub, $result['repository']->deploy_key_public);
        $this->assertEquals($dummyPriv, Crypt::decryptString((string) $result['repository']->deploy_key_private));
    }

    public function test_can_delete_pooled_git_repository(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        $poolRepo = TenantGitRepository::on('central')->create([
            'tenant_id' => null,
            'name' => 'To Be Deleted Pool Item',
            'repository_url' => 'git@github.com:pool/delete-me-'.uniqid().'.git',
            'status' => 'available',
        ]);

        $response = $this->actingAs($superAdmin)
            ->withSession(['git_auth_confirmed_until' => now()->addMinutes(10)->timestamp])
            ->postJson('/super-admin/settings/git/tenants/delete-repo', [
                'repository_id' => $poolRepo->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertNull(TenantGitRepository::on('central')->find($poolRepo->id));
    }

    public function test_can_disconnect_and_delete_tenant_assigned_git_repository(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        $tenant = Tenant::on('central')->create([
            'id' => 'del_repo_tenant_'.uniqid(),
            'git_repository_url' => 'git@github.com:client/repo-'.uniqid().'.git',
            'git_branch' => 'main',
            'git_deploy_key_public' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAITestDelKey',
        ]);

        $catalogRepo = TenantGitRepository::on('central')->create([
            'tenant_id' => $tenant->id,
            'name' => 'Tenant Assigned Repo',
            'repository_url' => $tenant->git_repository_url,
            'status' => 'assigned',
        ]);

        $response = $this->actingAs($superAdmin)
            ->withSession(['git_auth_confirmed_until' => now()->addMinutes(10)->timestamp])
            ->postJson('/super-admin/settings/git/tenants/delete-repo', [
                'repository_id' => $catalogRepo->id,
                'tenant_id' => $tenant->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertNull(TenantGitRepository::on('central')->find($catalogRepo->id));

        $freshTenant = Tenant::on('central')->find($tenant->id);
        $this->assertNotNull($freshTenant);
        $this->assertNull($freshTenant->git_repository_url);
        $this->assertNull($freshTenant->git_branch);
        $this->assertNull($freshTenant->git_deploy_key_public);
    }

    public function test_delete_tenant_git_repo_requires_super_admin_authorization(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        $poolRepo = TenantGitRepository::on('central')->create([
            'tenant_id' => null,
            'name' => 'Protected Pool Item',
            'repository_url' => 'git@github.com:pool/protected-'.uniqid().'.git',
            'status' => 'available',
        ]);

        $response = $this->actingAs($superAdmin)
            ->postJson('/super-admin/settings/git/tenants/delete-repo', [
                'repository_id' => $poolRepo->id,
            ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'requires_auth' => true,
            ]);
    }

    public function test_pull_endpoint_validates_and_accepts_build_assets_flag(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $superAdmin = $this->createSuperAdminUser();
        $this->withSession(['git_auth_confirmed_until' => now()->addMinutes(10)->timestamp]);

        $mockAction = $this->mock(ExecuteGitPullAction::class);
        $mockAction->shouldReceive('run')
            ->once()
            ->with('origin', 'main', \Mockery::on(function ($options) {
                return isset($options['build_assets']) && $options['build_assets'] === true
                    && isset($options['run_migrations']) && $options['run_migrations'] === true
                    && isset($options['run_tenant_migrations']) && $options['run_tenant_migrations'] === true;
            }))
            ->andReturn([
                'success' => true,
                'logs' => ['[OK] Pipeline completed.'],
                'message' => 'Pulled successfully',
            ]);

        $response = $this->actingAs($superAdmin)
            ->postJson('/super-admin/settings/git/pull', [
                'remote' => 'origin',
                'branch' => 'main',
                'build_assets' => true,
                'run_migrations' => true,
                'run_tenant_migrations' => true,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Pulled successfully',
            ]);
    }

    protected function createSuperAdminUser(): User
    {
        return User::on('central')->create([
            'name' => 'Super Administrator',
            'email' => 'admin-'.uniqid().'@platform.test',
            'password' => bcrypt('SuperSecret123!'),
            'is_super_admin' => true,
        ]);
    }
}
