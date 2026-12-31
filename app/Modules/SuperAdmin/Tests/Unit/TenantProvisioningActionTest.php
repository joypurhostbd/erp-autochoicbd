<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Actions\Git\DeployTenantDedicatedServerAction;
use App\Modules\SuperAdmin\Dtos\CreateTenantDto;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Policies\TenantPolicy;
use App\Modules\SuperAdmin\Requests\StoreTenantRequest;
use App\Modules\SuperAdmin\Requests\TestTenantDbRequest;
use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Modules\SuperAdmin\Services\SshKeyManagerService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenantProvisioningActionTest extends TestCase
{
    public function test_create_tenant_dto_from_validated(): void
    {
        $dto = CreateTenantDto::fromValidated([
            'id' => 'acme-corp',
            'domain' => 'acme.maccpro.test',
            'account_type' => 'new',
            'admin_name' => 'Acme Admin',
            'admin_email' => 'admin@acme.com',
            'admin_password' => 'secret12345',
            'plan' => 'pro-monthly',
            'contact_email' => 'contact@acme.com',
            'contact_phone' => '+8801700000000',
            'is_active' => '1',
            'use_custom_db' => '1',
            'db_host' => '127.0.0.1',
            'db_port' => '5432',
            'db_name' => 'tenant_acme_corp',
            'db_username' => 'postgres',
            'db_password' => 'pgsecret',
            'storage_destination_id' => '3',
        ]);

        $this->assertEquals('acme-corp', $dto->id);
        $this->assertEquals('acme.maccpro.test', $dto->domain);
        $this->assertEquals('Acme Admin', $dto->adminName);
        $this->assertEquals('admin@acme.com', $dto->adminEmail);
        $this->assertTrue($dto->isActive);
        $this->assertTrue($dto->useCustomDb);
        $this->assertEquals('127.0.0.1', $dto->dbHost);
        $this->assertEquals(5432, $dto->dbPort);
        $this->assertEquals('tenant_acme_corp', $dto->dbName);
        $this->assertEquals(3, $dto->storageDestinationId);
    }

    public function test_store_tenant_request_has_proper_validation_rules(): void
    {
        $request = new StoreTenantRequest;
        $rules = $request->rules();

        $this->assertArrayHasKey('id', $rules);
        $this->assertArrayHasKey('domain', $rules);
        $this->assertArrayHasKey('account_type', $rules);
        $this->assertArrayHasKey('admin_name', $rules);
        $this->assertArrayHasKey('admin_email', $rules);
        $this->assertArrayHasKey('admin_password', $rules);
        $this->assertArrayHasKey('plan', $rules);
        $this->assertArrayHasKey('use_custom_db', $rules);
        $this->assertArrayHasKey('db_host', $rules);
        $this->assertArrayHasKey('storage_destination_id', $rules);
    }

    public function test_test_tenant_db_request_has_proper_validation_rules(): void
    {
        $request = new TestTenantDbRequest;
        $rules = $request->rules();

        $this->assertArrayHasKey('db_host', $rules);
        $this->assertArrayHasKey('db_port', $rules);
        $this->assertArrayHasKey('db_name', $rules);
        $this->assertArrayHasKey('db_username', $rules);
    }

    public function test_tenant_policy_instantiation(): void
    {
        $policy = new TenantPolicy;
        $this->assertNotNull($policy);
    }

    public function test_tenant_resolves_custom_database_name(): void
    {
        $tenant = new Tenant([
            'id' => 'demo',
            'use_custom_db' => true,
            'data' => [
                'use_custom_db' => true,
                'tenancy_db_name' => 'erp_macc1_demo',
                'tenancy_db_host' => '15.235.167.110',
                'tenancy_db_port' => 5432,
                'tenancy_db_username' => 'erp_macc1_udemo',
                'tenancy_db_password' => 'secret',
            ],
        ]);

        $this->assertEquals('erp_macc1_demo', $tenant->getDatabaseName());
        $this->assertEquals('15.235.167.110', $tenant->getAttribute('tenancy_db_host'));
        $this->assertEquals(5432, $tenant->getAttribute('tenancy_db_port'));
        $this->assertEquals('erp_macc1_udemo', $tenant->getAttribute('tenancy_db_username'));
    }

    public function test_create_tenant_dto_from_session_camel_case_array(): void
    {
        $sessionData = [
            'id' => 'demo',
            'domain' => 'demo.maccpro.com',
            'accountType' => 'new',
            'adminName' => 'demo',
            'adminEmail' => 'demo@maccpro.com',
            'adminPassword' => 'password123',
            'plan' => 'pro',
            'useCustomDb' => true,
            'dbHost' => '15.235.167.110',
            'dbPort' => 5432,
            'dbName' => 'erp_macc1_demo',
            'dbUsername' => 'erp_macc1_udemo',
            'dbPassword' => 'secret',
            'invoiceId' => 5,
        ];

        $dto = CreateTenantDto::fromValidated($sessionData);

        $this->assertEquals('demo', $dto->id);
        $this->assertEquals('demo.maccpro.com', $dto->domain);
        $this->assertTrue($dto->useCustomDb);
        $this->assertEquals('15.235.167.110', $dto->dbHost);
        $this->assertEquals('erp_macc1_demo', $dto->dbName);
        $this->assertEquals('erp_macc1_udemo', $dto->dbUsername);
        $this->assertEquals(5, $dto->invoiceId);
    }

    public function test_tenant_database_connection_config_resolution(): void
    {
        $tenant = new Tenant([
            'id' => 'demo',
            'use_custom_db' => true,
            'data' => [
                'use_custom_db' => true,
                'tenancy_db_name' => 'erp_macc1_demo',
                'tenancy_db_host' => '15.235.167.110',
                'tenancy_db_port' => 5432,
                'tenancy_db_username' => 'erp_macc1_udemo',
                'tenancy_db_password' => 'secret',
            ],
        ]);

        $connectionConfig = $tenant->database()->connection();
        $this->assertEquals('erp_macc1_demo', $connectionConfig['database']);
        $this->assertEquals('15.235.167.110', $connectionConfig['host']);
        $this->assertEquals(5432, $connectionConfig['port']);
        $this->assertEquals('erp_macc1_udemo', $connectionConfig['username']);
        $this->assertEquals('secret', $connectionConfig['password']);
    }

    public function test_create_tenant_dto_defaults_storage_destination_to_null(): void
    {
        $dto = CreateTenantDto::fromValidated([
            'id' => 'basic-tenant',
            'domain' => 'basic.maccpro.test',
        ]);

        $this->assertEquals('basic-tenant', $dto->id);
        $this->assertNull($dto->storageDestinationId);
    }

    public function test_dedicated_server_deployment_script_uses_compatible_php_and_safe_ordering(): void
    {
        $sshMock = $this->createMock(SshKeyManagerService::class);
        $gitMock = $this->createMock(GitManagerService::class);

        $gitMock->method('archiveRef')->willReturn(true);
        $sshMock->method('uploadFile')->willReturn(['success' => true]);
        $sshMock->method('uploadContent')->willReturn(['success' => true]);

        $capturedScript = '';
        $sshMock->method('executeRemoteCommand')->willReturnCallback(function (...$args) use (&$capturedScript) {
            $cmd = $args[5] ?? '';
            if (str_contains($cmd, '>> Using PHP CLI:')) {
                $capturedScript = $cmd;

                return ['success' => true, 'output' => 'DEPLOY_SUCCESS'];
            }
            if (str_contains($cmd, 'APP_PRESENT')) {
                return ['success' => true, 'output' => 'APP_PRESENT'];
            }

            return ['success' => true, 'output' => ''];
        });

        $tenantId = 'test-vip-'.uniqid();
        $tenant = new Tenant([
            'id' => $tenantId,
            'use_dedicated_server' => true,
            'server_deployment_mode' => 'remote_ssh',
            'ssh_host' => '127.0.0.1',
            'ssh_port' => 22,
            'ssh_username' => 'root',
            'ssh_auth_type' => 'password',
            'ssh_credential' => 'dummy',
            'remote_app_path' => '/www/wwwroot/test',
        ]);

        $action = new class($sshMock, $gitMock) extends DeployTenantDedicatedServerAction
        {
            public function test_deploy_remote(Tenant $tenant): array
            {
                return $this->deployRemoteSsh($tenant, 'main', (string) $tenant->remote_app_path);
            }
        };

        try {
            $result = $action->test_deploy_remote($tenant);

            $this->assertNotEmpty($capturedScript, 'Remote bash deployment script was not executed.');
            $this->assertStringContainsString('PHP_VERSION_ID', $capturedScript);
            $this->assertStringContainsString('80300', $capturedScript);
            $this->assertStringContainsString('"$PHP_BIN" "$COMPOSER_BIN" install', $capturedScript);
            $this->assertStringContainsString('COMPOSER_ALLOW_SUPERUSER=1', $capturedScript);

            $composerPos = strpos($capturedScript, 'composer install');
            $storageLinkPos = strpos($capturedScript, 'artisan storage:link');
            $this->assertNotFalse($composerPos);
            $this->assertNotFalse($storageLinkPos);
            $this->assertGreaterThan($composerPos, $storageLinkPos, 'storage:link must be executed AFTER composer install');
        } finally {
            if (Schema::connection('central')->hasTable('tenants')) {
                Tenant::on('central')->where('id', $tenantId)->delete();
            }
        }
    }
}
