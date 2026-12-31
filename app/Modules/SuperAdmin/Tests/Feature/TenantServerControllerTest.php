<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Feature;

use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Actions\Git\DeployTenantDedicatedServerAction;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Modules\SuperAdmin\Services\SshKeyManagerService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenantServerControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);

        config(['tenancy.bootstrappers' => []]);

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
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('admin_name')->nullable();
                $table->string('admin_email')->nullable();
                $table->string('admin_password')->nullable();
                $table->string('contact_email')->nullable();
                $table->string('contact_phone')->nullable();
                $table->string('plan')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_suspended')->default(false);
                $table->string('suspension_reason')->nullable();
                $table->timestamp('trial_ends_at')->nullable();
                $table->timestamp('subscription_ends_at')->nullable();
                $table->json('resource_limits')->nullable();
                $table->json('data')->nullable();
                $table->boolean('use_dedicated_server')->default(false);
                $table->string('server_deployment_mode')->default('local_vhost');
                $table->string('ssh_host')->nullable();
                $table->integer('ssh_port')->default(22);
                $table->string('ssh_username')->nullable();
                $table->string('ssh_auth_type')->default('key');
                $table->text('ssh_credential')->nullable();
                $table->string('remote_app_path')->nullable();
                $table->string('git_branch')->nullable();
                $table->string('git_base_ref')->default('main');
                $table->boolean('auto_configure_vhost')->default(false);
                $table->string('server_status')->default('not_configured');
                $table->timestamp('server_provisioned_at')->nullable();
                $table->timestamp('server_last_heartbeat_at')->nullable();
                $table->text('server_error_log')->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('server_ssh_keys')) {
            $schema->create('server_ssh_keys', function ($table) {
                $table->id();
                $table->string('username')->index();
                $table->string('name')->nullable();
                $table->text('public_key');
                $table->text('private_key');
                $table->string('fingerprint')->nullable()->index();
                $table->string('key_type', 32)->default('ed25519');
                $table->unsignedInteger('usage_count')->default(1);
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('domains')) {
            $schema->create('domains', function ($table) {
                $table->id();
                $table->string('domain')->unique();
                $table->string('tenant_id')->index();
                $table->timestamps();
            });
        }
    }

    public function test_unauthenticated_request_is_redirected(): void
    {
        $response = $this->post('/super-admin/tenants/test-server-connection', [
            'server_deployment_mode' => 'local_vhost',
        ]);

        $response->assertRedirect('/super-admin/login');
    }

    public function test_super_admin_can_test_local_server_environment(): void
    {
        $superAdmin = User::on('central')->create([
            'name' => 'Super Admin Test',
            'email' => 'superadmin_server_test_'.uniqid().'@test.local',
            'password' => bcrypt('password123'),
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($superAdmin)
            ->postJson(route('super-admin.tenants.test-server-connection'), [
                'server_deployment_mode' => 'local_vhost',
                'remote_app_path' => sys_get_temp_dir(),
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'mode' => 'local_vhost',
            ]);
    }

    public function test_validation_fails_for_remote_ssh_without_host(): void
    {
        $superAdmin = User::on('central')->create([
            'name' => 'Super Admin Test 2',
            'email' => 'superadmin_server_test2_'.uniqid().'@test.local',
            'password' => bcrypt('password123'),
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($superAdmin)
            ->postJson(route('super-admin.tenants.test-server-connection'), [
                'server_deployment_mode' => 'remote_ssh',
                'ssh_host' => '',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['ssh_host', 'ssh_username']);
    }

    public function test_can_retrieve_server_provision_status(): void
    {
        $superAdmin = User::on('central')->create([
            'name' => 'Super Admin Test 3',
            'email' => 'superadmin_server_test3_'.uniqid().'@test.local',
            'password' => bcrypt('password123'),
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        $tenantId = 'dedicated_status_test_'.uniqid();
        $tenant = Tenant::withoutEvents(fn () => Tenant::on('central')->create([
            'id' => $tenantId,
            'plan' => 'pro',
            'is_active' => true,
            'use_dedicated_server' => true,
            'server_deployment_mode' => 'remote_ssh',
            'server_status' => 'active',
            'server_provisioned_at' => now(),
        ]));

        $response = $this->actingAs($superAdmin)
            ->getJson(route('super-admin.tenants.server-provision-status', ['tenant' => $tenant->id]));

        $response->assertStatus(200)
            ->assertJson([
                'tenant_id' => $tenantId,
                'use_dedicated_server' => true,
                'server_status' => 'active',
            ]);
    }

    public function test_unauthenticated_request_to_generate_bootstrap_command_is_redirected(): void
    {
        $response = $this->post('/super-admin/tenants/generate-ssh-bootstrap-command', [
            'ssh_username' => 'root',
        ]);

        $response->assertRedirect('/super-admin/login');
    }

    public function test_super_admin_can_generate_ssh_bootstrap_command(): void
    {
        $superAdmin = User::on('central')->create([
            'name' => 'Super Admin Bootstrap Test',
            'email' => 'superadmin_bootstrap_'.uniqid().'@test.local',
            'password' => bcrypt('password123'),
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($superAdmin)
            ->postJson(route('super-admin.tenants.generate-ssh-bootstrap-command'), [
                'ssh_username' => 'root',
                'key_type' => 'ed25519',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'username' => 'root',
                'key_type' => 'ed25519',
            ])
            ->assertJsonStructure([
                'success',
                'username',
                'key_type',
                'public_key',
                'private_key',
                'fingerprint',
                'is_reused',
                'bootstrap_command',
            ]);

        $data = $response->json();
        $this->assertStringContainsString('SuperAdmin SSH Access Configured for root', $data['bootstrap_command']);
    }

    public function test_super_admin_can_generate_bootstrap_command_for_panel_user(): void
    {
        $superAdmin = User::on('central')->create([
            'name' => 'Super Admin Panel Test',
            'email' => 'superadmin_panel_'.uniqid().'@test.local',
            'password' => bcrypt('password123'),
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($superAdmin)
            ->postJson(route('super-admin.tenants.generate-ssh-bootstrap-command'), [
                'ssh_username' => 'customuser',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'username' => 'customuser',
            ]);

        $data = $response->json();
        $this->assertStringContainsString('TARGET_USER=', $data['bootstrap_command']);
        $this->assertStringContainsString('customuser', $data['bootstrap_command']);
        $this->assertStringContainsString('chown -R "$TARGET_USER:$TARGET_USER"', $data['bootstrap_command']);
    }

    public function test_super_admin_can_trigger_update_code_on_active_dedicated_tenant(): void
    {
        $superAdmin = User::on('central')->create([
            'name' => 'Super Admin Deploy Test',
            'email' => 'superadmin_deploy_'.uniqid().'@test.local',
            'password' => bcrypt('password123'),
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        $tenant = Tenant::withoutEvents(fn () => Tenant::on('central')->create([
            'id' => 'test_vip_tenant_'.uniqid(),
            'use_dedicated_server' => true,
            'server_deployment_mode' => 'local_vhost',
            'server_status' => 'active',
            'remote_app_path' => sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_vhost_'.uniqid(),
        ]));

        $mockAction = $this->createMock(DeployTenantDedicatedServerAction::class);
        $mockAction->expects($this->once())
            ->method('run')
            ->with($tenant->id, 'update')
            ->willReturn([
                'success' => true,
                'output' => 'Codebase update completed.',
                'message' => 'Updated successfully.',
            ]);

        $this->app->instance(DeployTenantDedicatedServerAction::class, $mockAction);

        $response = $this->actingAs($superAdmin)
            ->postJson(route('super-admin.tenants.server-deploy', $tenant->id), [
                'action_type' => 'update',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'output' => 'Codebase update completed.',
            ]);
    }

    public function test_super_admin_can_trigger_provision_on_dedicated_tenant(): void
    {
        $superAdmin = User::on('central')->create([
            'name' => 'Super Admin Provision Test',
            'email' => 'superadmin_prov_'.uniqid().'@test.local',
            'password' => bcrypt('password123'),
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        $tenant = Tenant::withoutEvents(fn () => Tenant::on('central')->create([
            'id' => 'test_vip_prov_'.uniqid(),
            'use_dedicated_server' => true,
            'server_deployment_mode' => 'local_vhost',
            'server_status' => 'pending',
            'remote_app_path' => sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_prov_'.uniqid(),
        ]));

        $mockAction = $this->createMock(DeployTenantDedicatedServerAction::class);
        $mockAction->expects($this->once())
            ->method('run')
            ->with($tenant->id, 'provision')
            ->willReturn([
                'success' => true,
                'output' => 'Provisioning completed.',
                'message' => 'Provisioned successfully.',
            ]);

        $this->app->instance(DeployTenantDedicatedServerAction::class, $mockAction);

        $response = $this->actingAs($superAdmin)
            ->postJson(route('super-admin.tenants.server-deploy', $tenant->id), [
                'action_type' => 'provision',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'output' => 'Provisioning completed.',
            ]);
    }

    public function test_deploy_endpoint_handles_exceptions_gracefully_without_unhandled_500(): void
    {
        $superAdmin = User::on('central')->create([
            'name' => 'Super Admin Crash Test',
            'email' => 'superadmin_crash_'.uniqid().'@test.local',
            'password' => bcrypt('password123'),
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        $tenant = Tenant::withoutEvents(fn () => Tenant::on('central')->create([
            'id' => 'test_vip_crash_'.uniqid(),
            'use_dedicated_server' => true,
            'server_deployment_mode' => 'local_vhost',
            'server_status' => 'active',
            'remote_app_path' => sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_crash_'.uniqid(),
        ]));

        $mockAction = $this->createMock(DeployTenantDedicatedServerAction::class);
        $mockAction->expects($this->once())
            ->method('run')
            ->willThrowException(new \RuntimeException('Connection dropped unexpectedly.'));

        $this->app->instance(DeployTenantDedicatedServerAction::class, $mockAction);

        $response = $this->actingAs($superAdmin)
            ->postJson(route('super-admin.tenants.server-deploy', $tenant->id), [
                'action_type' => 'update',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertStringContainsString('Connection dropped unexpectedly.', $response->json('output'));
    }

    public function test_deploy_action_pipeline_wipes_bootstrap_cache_and_runs_pre_clear_before_migrations(): void
    {
        $sshKeyManager = $this->createMock(SshKeyManagerService::class);
        $gitManager = $this->createMock(GitManagerService::class);

        $executedCommands = [];

        $sshKeyManager->method('executeRemoteCommand')
            ->willReturnCallback(function ($host, $port, $user, $auth, $cred, $cmd) use (&$executedCommands) {
                $executedCommands[] = $cmd;
                if (str_contains($cmd, 'APP_PRESENT')) {
                    return ['success' => true, 'output' => 'APP_PRESENT', 'exit_code' => 0];
                }

                return ['success' => true, 'output' => "UPDATE_SUCCESS\n", 'exit_code' => 0];
            });

        $sshKeyManager->method('uploadFile')
            ->willReturn(['success' => true]);

        $action = new DeployTenantDedicatedServerAction($sshKeyManager, $gitManager);

        $tenant = Tenant::withoutEvents(fn () => Tenant::on('central')->create([
            'id' => 'test_wipe_cache_'.uniqid(),
            'use_dedicated_server' => true,
            'server_deployment_mode' => 'remote_ssh',
            'server_status' => 'active',
            'ssh_host' => '127.0.0.1',
            'ssh_username' => 'root',
            'ssh_credential' => 'dummy_password',
            'remote_app_path' => '/var/www/test_tenant/public_html',
        ]));

        $result = $action->run($tenant->id, 'update');

        $this->assertTrue($result['success']);

        // Find the main execution bash script
        $mainScript = collect($executedCommands)->first(fn ($c) => str_contains((string) $c, 'artisan migrate'));
        $this->assertNotNull($mainScript, 'Expected remote migration script to be executed.');

        // Assert bootstrap cache wipe is present
        $this->assertStringContainsString('rm -f bootstrap/cache/*.php', $mainScript);

        // Assert optimize:clear runs before migrate
        $clearPos = strpos($mainScript, 'artisan optimize:clear');
        $migratePos = strpos($mainScript, 'artisan migrate');
        $this->assertNotFalse($clearPos);
        $this->assertNotFalse($migratePos);
        $this->assertLessThan($migratePos, $clearPos, 'artisan optimize:clear must be called BEFORE artisan migrate');

        // Assert ownership enforcement and web server reload
        $this->assertStringContainsString('Enforcing file ownership for application user', $mainScript);
        $this->assertStringContainsString('--no-same-owner', $mainScript);
        $this->assertStringContainsString('lswsctrl reload', $mainScript);
        $this->assertStringContainsString('pkill -9 -f lsphp', $mainScript);
    }
}
