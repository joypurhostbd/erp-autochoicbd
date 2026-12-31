<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Requests\StoreTenantRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreTenantRequestValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);

        $schema = Schema::connection('central');

        if (! $schema->hasTable('tenants')) {
            $schema->create('tenants', function ($table) {
                $table->string('id')->primary();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('domains')) {
            $schema->create('domains', function ($table) {
                $table->id();
                $table->string('domain')->unique();
                $table->string('tenant_id');
                $table->timestamps();
            });
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function validateRequest(array $data, ?StoreTenantRequest &$requestInstance = null): \Illuminate\Validation\Validator
    {
        $request = new StoreTenantRequest;
        $request->replace($data);

        // Run prepareForValidation via reflection
        $method = new \ReflectionMethod($request, 'prepareForValidation');
        $method->invoke($request);

        $requestInstance = $request;

        return Validator::make($request->all(), $request->rules(), $request->messages());
    }

    public function test_standard_tenant_creation_does_not_require_ssh_host(): void
    {
        // When user does not check use_dedicated_server, but browser submits default server_deployment_mode='remote_ssh'
        $data = [
            'account_type' => 'new',
            'id' => 'standard-store',
            'domain' => 'standard.test',
            'admin_name' => 'Store Owner',
            'admin_email' => 'owner@standard.test',
            'admin_password' => 'secret12345',
            'admin_password_confirmation' => 'secret12345',
            'use_dedicated_server' => '0',
            'server_deployment_mode' => 'remote_ssh',
            'ssh_host' => null,
            'ssh_username' => null,
        ];

        $validator = $this->validateRequest($data);

        $this->assertFalse($validator->errors()->has('ssh_host'), 'ssh_host should not be required when use_dedicated_server is false');
        $this->assertFalse($validator->errors()->has('ssh_username'), 'ssh_username should not be required when use_dedicated_server is false');
    }

    public function test_omitted_use_dedicated_server_does_not_require_ssh_host(): void
    {
        // When use_dedicated_server is completely omitted from the payload
        $data = [
            'account_type' => 'new',
            'id' => 'omitted-store',
            'domain' => 'omitted.test',
            'admin_name' => 'Store Owner',
            'admin_email' => 'owner@omitted.test',
            'admin_password' => 'secret12345',
            'admin_password_confirmation' => 'secret12345',
            'server_deployment_mode' => 'remote_ssh',
        ];

        $validator = $this->validateRequest($data);

        $this->assertFalse($validator->errors()->has('ssh_host'));
        $this->assertFalse($validator->errors()->has('ssh_username'));
    }

    public function test_remote_ssh_dedicated_server_requires_ssh_host_when_enabled(): void
    {
        $data = [
            'account_type' => 'new',
            'id' => 'vip-store',
            'domain' => 'vip.test',
            'admin_name' => 'VIP Owner',
            'admin_email' => 'vip@test.local',
            'admin_password' => 'secret12345',
            'admin_password_confirmation' => 'secret12345',
            'use_dedicated_server' => '1',
            'server_deployment_mode' => 'remote_ssh',
            'ssh_host' => '',
            'ssh_username' => '',
        ];

        $validator = $this->validateRequest($data);

        $this->assertTrue($validator->errors()->has('ssh_host'), 'ssh_host must be required when use_dedicated_server=1 and mode=remote_ssh');
        $this->assertTrue($validator->errors()->has('ssh_username'), 'ssh_username must be required when use_dedicated_server=1 and mode=remote_ssh');
        $this->assertEquals('SSH Host is required when using a remote dedicated server.', $validator->errors()->first('ssh_host'));
    }

    public function test_local_vhost_dedicated_server_does_not_require_ssh_host(): void
    {
        $data = [
            'account_type' => 'new',
            'id' => 'local-vip',
            'domain' => 'localvip.test',
            'admin_name' => 'Local VIP',
            'admin_email' => 'localvip@test.local',
            'admin_password' => 'secret12345',
            'admin_password_confirmation' => 'secret12345',
            'use_dedicated_server' => '1',
            'server_deployment_mode' => 'local_vhost',
            'ssh_host' => null,
            'ssh_username' => null,
        ];

        $validator = $this->validateRequest($data);

        $this->assertFalse($validator->errors()->has('ssh_host'));
        $this->assertFalse($validator->errors()->has('ssh_username'));
    }

    public function test_bundled_dedicated_db_syncs_credentials_and_enables_custom_db(): void
    {
        $data = [
            'account_type' => 'new',
            'id' => 'bundled-store',
            'domain' => 'bundled.test',
            'admin_name' => 'Bundled Owner',
            'admin_email' => 'bundled@test.local',
            'admin_password' => 'secret12345',
            'admin_password_confirmation' => 'secret12345',
            'use_dedicated_server' => '1',
            'bundle_with_dedicated_db' => '1',
            'server_deployment_mode' => 'remote_ssh',
            'ssh_host' => '192.168.1.100',
            'ssh_username' => 'root',
        ];

        $request = null;
        $validator = $this->validateRequest($data, $request);

        $this->assertFalse($validator->fails(), 'Bundled server and db should pass validation');
        $this->assertInstanceOf(StoreTenantRequest::class, $request);
        $this->assertTrue($request->boolean('use_custom_db'));
        $this->assertEquals('192.168.1.100', $request->input('db_host'));
        $this->assertEquals(5432, $request->input('db_port'));
        $this->assertEquals('tenant_bundled-store', $request->input('db_name'));
        $this->assertEquals('postgres', $request->input('db_username'));
    }

    public function test_disabled_custom_db_purges_db_credentials(): void
    {
        $data = [
            'account_type' => 'new',
            'id' => 'purged-store',
            'domain' => 'purged.test',
            'admin_name' => 'Purged Owner',
            'admin_email' => 'purged@test.local',
            'admin_password' => 'secret12345',
            'admin_password_confirmation' => 'secret12345',
            'use_custom_db' => '0',
            'db_host' => '10.0.0.5',
            'db_port' => '5432',
            'db_name' => 'tenant_test',
            'db_username' => 'postgres',
            'db_password' => 'secret',
        ];

        $request = null;
        $validator = $this->validateRequest($data, $request);

        $this->assertFalse($validator->fails());
        $this->assertInstanceOf(StoreTenantRequest::class, $request);
        $this->assertFalse($request->boolean('use_custom_db'));
        $this->assertNull($request->input('db_host'));
        $this->assertNull($request->input('db_port'));
        $this->assertNull($request->input('db_name'));
        $this->assertNull($request->input('db_username'));
        $this->assertNull($request->input('db_password'));
    }

    public function test_custom_db_requires_database_credentials_when_enabled(): void
    {
        $data = [
            'account_type' => 'new',
            'id' => 'custom-db-store',
            'domain' => 'customdb.test',
            'admin_name' => 'DB Owner',
            'admin_email' => 'db@test.local',
            'admin_password' => 'secret12345',
            'admin_password_confirmation' => 'secret12345',
            'use_custom_db' => '1',
            'db_host' => '',
            'db_port' => '',
            'db_name' => '',
            'db_username' => '',
        ];

        $validator = $this->validateRequest($data);

        $this->assertTrue($validator->errors()->has('db_host'));
        $this->assertTrue($validator->errors()->has('db_port'));
        $this->assertTrue($validator->errors()->has('db_name'));
        $this->assertTrue($validator->errors()->has('db_username'));
        $this->assertEquals('Database host is required when using a dedicated database.', $validator->errors()->first('db_host'));
    }
}
