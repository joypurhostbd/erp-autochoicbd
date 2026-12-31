<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Actions\TestTenantServerConnectionAction;
use Tests\TestCase;

class TestTenantServerConnectionActionTest extends TestCase
{
    public function test_local_environment_check_succeeds(): void
    {
        $action = new TestTenantServerConnectionAction;
        $result = $action->run([
            'server_deployment_mode' => 'local_vhost',
            'remote_app_path' => sys_get_temp_dir(),
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame('local_vhost', $result['mode']);
        $this->assertArrayHasKey('server_info', $result);
        $this->assertNotEmpty($result['server_info']['php_version']);
    }

    public function test_remote_ssh_fails_gracefully_when_host_unreachable(): void
    {
        $action = new TestTenantServerConnectionAction;
        $result = $action->run([
            'server_deployment_mode' => 'remote_ssh',
            'ssh_host' => '192.0.2.1', // RFC 5737 TEST-NET-1 (non-routable IP)
            'ssh_port' => 2222,
            'ssh_username' => 'testuser',
            'ssh_auth_type' => 'password',
            'ssh_credential' => 'secret',
        ]);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Could not reach', $result['message']);
    }

    public function test_remote_ssh_requires_host(): void
    {
        $action = new TestTenantServerConnectionAction;
        $result = $action->run([
            'server_deployment_mode' => 'remote_ssh',
            'ssh_host' => '',
        ]);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('SSH host or IP address is required', $result['message']);
    }

    public function test_parse_probe_output_for_root_user(): void
    {
        $action = new TestTenantServerConnectionAction;
        $ref = new \ReflectionMethod($action, 'parseProbeOutput');
        $ref->setAccessible(true);

        $rawOutput = "===PROBE_START===\nLinux\nPHP 8.3.1 (cli)\ngit version 2.39.5\nComposer version 2.7.1\nDIR_WRITABLE\nUSER_PRIVILEGE:ROOT\nHOSTING_PANEL:Standalone Linux\nSUGGESTED_DOCROOT:/var/www/html\n===PROBE_END===";

        $parsed = $ref->invoke($action, $rawOutput);

        $this->assertSame('Linux', $parsed['os']);
        $this->assertSame('PHP 8.3.1 (cli)', $parsed['php_version']);
        $this->assertSame('Composer version 2.7.1', $parsed['composer']);
        $this->assertTrue($parsed['writable']);
        $this->assertTrue($parsed['is_root']);
        $this->assertTrue($parsed['has_sudo']);
        $this->assertFalse($parsed['is_preconfigured']);
        $this->assertSame('root', $parsed['privilege_type']);
        $this->assertSame('Standalone Linux', $parsed['hosting_panel']);
        $this->assertSame('/var/www/html', $parsed['suggested_docroot']);
    }

    public function test_parse_probe_output_for_preconfigured_panel_user(): void
    {
        $action = new TestTenantServerConnectionAction;
        $ref = new \ReflectionMethod($action, 'parseProbeOutput');
        $ref->setAccessible(true);

        $rawOutput = "===PROBE_START===\nLinux\nPHP 8.2.14 (cli)\ngit version 2.34.1\nComposer version 2.6.5\nDIR_WRITABLE\nUSER_PRIVILEGE:NON_SUDO_PRECONFIGURED\nHOSTING_PANEL:cPanel\nSUGGESTED_DOCROOT:/home/client1/public_html\n===PROBE_END===";

        $parsed = $ref->invoke($action, $rawOutput);

        $this->assertFalse($parsed['is_root']);
        $this->assertFalse($parsed['has_sudo']);
        $this->assertTrue($parsed['is_preconfigured']);
        $this->assertSame('non_sudo_preconfigured', $parsed['privilege_type']);
        $this->assertSame('cPanel', $parsed['hosting_panel']);
        $this->assertSame('/home/client1/public_html', $parsed['suggested_docroot']);
        $this->assertStringContainsString('cPanel', $parsed['privilege_desc']);
    }
}
