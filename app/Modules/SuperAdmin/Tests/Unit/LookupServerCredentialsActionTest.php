<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Actions\LookupServerCredentialsAction;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Requests\LookupServerCredentialsRequest;
use App\Modules\SuperAdmin\Services\SshKeyManagerService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LookupServerCredentialsActionTest extends TestCase
{
    protected LookupServerCredentialsAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake();

        config(['tenancy.bootstrappers' => []]);

        $schema = Schema::connection('central');

        if (! $schema->hasTable('tenants')) {
            $schema->create('tenants', function ($table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable();
                $table->boolean('use_dedicated_server')->default(false);
                $table->string('server_deployment_mode')->nullable();
                $table->string('ssh_host')->nullable();
                $table->unsignedInteger('ssh_port')->default(22);
                $table->string('ssh_username')->nullable();
                $table->string('ssh_auth_type')->default('key');
                $table->text('ssh_credential')->nullable();
                $table->string('remote_app_path')->nullable();
                $table->timestamps();
            });
        }

        $this->action = new LookupServerCredentialsAction(new SshKeyManagerService);
    }

    public function test_requires_host_and_username(): void
    {
        $result = $this->action->run([
            'ssh_host' => '',
            'ssh_username' => 'root',
        ]);

        $this->assertFalse($result['found']);
        $this->assertStringContainsString('required', $result['message']);

        $result2 = $this->action->run([
            'ssh_host' => '103.1.2.3',
            'ssh_username' => '',
        ]);

        $this->assertFalse($result2['found']);
        $this->assertStringContainsString('required', $result2['message']);
    }

    public function test_returns_not_found_when_no_matching_tenant(): void
    {
        $result = $this->action->run([
            'ssh_host' => '192.0.2.100',
            'ssh_username' => 'nonexistent_user',
        ]);

        $this->assertFalse($result['found']);
        $this->assertStringContainsString('No previous credentials found', $result['message']);
    }

    public function test_returns_credentials_when_matching_tenant_exists(): void
    {
        $uniqueId = 'tenant_lookup_test_'.time();
        $sampleKey = "-----BEGIN OPENSSH PRIVATE KEY-----\ntestkey\n-----END OPENSSH PRIVATE KEY-----";

        Tenant::on('central')->create([
            'id' => $uniqueId,
            'use_dedicated_server' => true,
            'server_deployment_mode' => 'remote_ssh',
            'ssh_host' => '103.200.10.99',
            'ssh_port' => 2222,
            'ssh_username' => 'deployer',
            'ssh_auth_type' => 'key',
            'ssh_credential' => Crypt::encryptString($sampleKey),
        ]);

        $result = $this->action->run([
            'ssh_host' => '103.200.10.99',
            'ssh_username' => 'deployer',
        ]);

        $this->assertTrue($result['found']);
        $this->assertSame('tenant', $result['source']);
        $this->assertSame($uniqueId, $result['tenant_id']);
        $this->assertSame('key', $result['ssh_auth_type']);
        $this->assertSame($sampleKey, $result['ssh_credential']);
        $this->assertSame(2222, $result['ssh_port']);
        $this->assertStringContainsString($uniqueId, $result['message']);

        // Clean up
        Tenant::on('central')->where('id', $uniqueId)->delete();
    }

    public function test_lookup_request_rules(): void
    {
        $request = new LookupServerCredentialsRequest;
        $rules = $request->rules();

        $this->assertArrayHasKey('ssh_host', $rules);
        $this->assertArrayHasKey('ssh_username', $rules);
        $this->assertTrue($request->authorize());
    }
}
