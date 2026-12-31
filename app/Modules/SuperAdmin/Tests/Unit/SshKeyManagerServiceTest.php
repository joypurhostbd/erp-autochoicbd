<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Models\ServerSshKey;
use App\Modules\SuperAdmin\Services\SshKeyManagerService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SshKeyManagerServiceTest extends TestCase
{
    protected SshKeyManagerService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);

        $schema = Schema::connection('central');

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

        $this->service = new SshKeyManagerService;
    }

    public function test_can_generate_valid_ssh_key_pair(): void
    {
        [$pub, $priv, $fingerprint] = $this->service->generateKeyPair('root', 'ed25519');

        $this->assertNotEmpty($pub);
        $this->assertNotEmpty($priv);
        $this->assertNotEmpty($fingerprint);
        $this->assertStringStartsWith('SHA256:', $fingerprint);
        $this->assertTrue(str_contains($pub, 'ssh-ed25519') || str_contains($pub, 'ssh-rsa'));
    }

    public function test_get_or_create_key_generates_new_key_first_time(): void
    {
        $result = $this->service->getOrCreateKeyForUser('testuser1');

        $this->assertFalse($result['is_reused']);
        $this->assertInstanceOf(ServerSshKey::class, $result['key']);
        $this->assertEquals('testuser1', $result['key']->username);
        $this->assertNotEmpty($result['public_key']);
        $this->assertNotEmpty($result['private_key']);
        $this->assertEquals(1, $result['key']->usage_count);

        // Verify private key is encrypted in database
        $rawRecord = ServerSshKey::on('central')->where('username', 'testuser1')->first();
        $this->assertNotNull($rawRecord);
        $this->assertNotEquals($result['private_key'], $rawRecord->getAttributes()['private_key']);
        $this->assertEquals($result['private_key'], Crypt::decryptString($rawRecord->getAttributes()['private_key']));
    }

    public function test_get_or_create_key_reuses_existing_key_for_same_user(): void
    {
        // First creation
        $first = $this->service->getOrCreateKeyForUser('root');
        $this->assertFalse($first['is_reused']);

        // Second retrieval for the same user
        $second = $this->service->getOrCreateKeyForUser('root');
        $this->assertTrue($second['is_reused']);
        $this->assertEquals($first['public_key'], $second['public_key']);
        $this->assertEquals($first['private_key'], $second['private_key']);
        $this->assertEquals($first['fingerprint'], $second['fingerprint']);

        // Usage count incremented
        $this->assertEquals(2, $second['key']->fresh()->usage_count);

        // Total records for user 'root' must be exactly 1
        $count = ServerSshKey::on('central')->where('username', 'root')->count();
        $this->assertEquals(1, $count);
    }

    public function test_different_users_get_distinct_keys(): void
    {
        $keyUserA = $this->service->getOrCreateKeyForUser('usera');
        $keyUserB = $this->service->getOrCreateKeyForUser('userb');

        $this->assertNotEquals($keyUserA['public_key'], $keyUserB['public_key']);
        $this->assertNotEquals($keyUserA['fingerprint'], $keyUserB['fingerprint']);
    }

    public function test_execute_remote_command_fails_cleanly_on_unreachable_host(): void
    {
        $result = $this->service->executeRemoteCommand(
            '192.0.2.1',
            2222,
            'testuser',
            'password',
            'secret',
            'echo test',
            1
        );

        $this->assertFalse($result['success']);
        $this->assertNotNull($result['error']);
    }

    public function test_can_generate_bootstrap_command_for_root_user(): void
    {
        $result = $this->service->generateBootstrapCommand('root', 'ed25519');

        $this->assertSame('root', $result['username']);
        $this->assertSame('ed25519', $result['key_type']);
        $this->assertNotEmpty($result['public_key']);
        $this->assertNotEmpty($result['private_key']);
        $this->assertNotEmpty($result['fingerprint']);
        $this->assertIsBool($result['is_reused']);
        $this->assertNotEmpty($result['bootstrap_command']);

        // Check command structure for root
        $cmd = $result['bootstrap_command'];
        $this->assertStringContainsString('~/.ssh/authorized_keys', $cmd);
        $this->assertStringContainsString('chmod 700 ~/.ssh', $cmd);
        $this->assertStringContainsString('chmod 600 ~/.ssh/authorized_keys', $cmd);
        $this->assertStringContainsString('SuperAdmin SSH Access Configured for root', $cmd);
    }

    public function test_can_generate_bootstrap_command_for_non_root_user(): void
    {
        $result = $this->service->generateBootstrapCommand('deployer', 'ed25519');

        $this->assertSame('deployer', $result['username']);
        $this->assertNotEmpty($result['bootstrap_command']);

        // Check command structure for non-root: dynamic home resolution and ownership fixing
        $cmd = $result['bootstrap_command'];
        $this->assertStringContainsString('TARGET_USER=', $cmd);
        $this->assertStringContainsString('deployer', $cmd);
        $this->assertStringContainsString('TARGET_HOME=', $cmd);
        $this->assertStringContainsString('chown -R "$TARGET_USER:$TARGET_USER"', $cmd);
        $this->assertStringContainsString('SuperAdmin SSH Access Configured for $TARGET_USER', $cmd);
    }
}
