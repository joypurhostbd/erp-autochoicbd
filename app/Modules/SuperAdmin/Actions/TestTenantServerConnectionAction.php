<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Services\SshKeyManagerService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\File;
use Throwable;

class TestTenantServerConnectionAction extends Action
{
    public function __construct(
        protected ?SshKeyManagerService $sshKeyService = null
    ) {
        $this->sshKeyService = $this->sshKeyService ?? app(SshKeyManagerService::class);
    }

    /**
     * Test server connectivity and audit environment for tenant deployment.
     *
     * @param  array<string, mixed>  $credentials
     * @return array<string, mixed>
     */
    public function run(array $credentials): array
    {
        $mode = (string) ($credentials['server_deployment_mode'] ?? 'remote_ssh');
        $remotePath = (string) ($credentials['remote_app_path'] ?? '');

        if ($mode === 'local_vhost') {
            return $this->testLocalEnvironment($remotePath);
        }

        return $this->testRemoteSshEnvironment($credentials);
    }

    /**
     * Test local VHost directory and environment permissions.
     */
    protected function testLocalEnvironment(string $remotePath): array
    {
        $targetDir = $remotePath !== '' ? $remotePath : base_path();
        $parentDir = dirname($targetDir);

        $isWritable = false;
        if (File::exists($targetDir)) {
            $isWritable = is_writable($targetDir);
        } elseif (File::exists($parentDir)) {
            $isWritable = is_writable($parentDir);
        }

        if (! $isWritable) {
            return [
                'success' => false,
                'mode' => 'local_vhost',
                'message' => "Target installation directory '{$targetDir}' is not writable. Please check folder permissions.",
                'server_info' => [
                    'os' => PHP_OS.' ('.php_uname('m').')',
                    'php_version' => PHP_VERSION,
                    'target_path' => $targetDir,
                    'path_exists' => File::exists($targetDir),
                    'writable' => false,
                    'composer_available' => true,
                    'git_available' => true,
                    'hosting_panel' => 'Local Environment',
                    'is_root' => false,
                    'has_sudo' => false,
                    'is_preconfigured' => true,
                    'privilege_type' => 'local_preconfigured',
                    'privilege_label' => 'Local VHost (Pre-Configured)',
                    'privilege_desc' => 'Local server environment is pre-configured for dedicated virtual host provisioning.',
                    'suggested_docroot' => $targetDir,
                ],
            ];
        }

        return [
            'success' => true,
            'mode' => 'local_vhost',
            'message' => 'Local server environment is ready for dedicated VHost provisioning.',
            'server_info' => [
                'os' => PHP_OS.' ('.php_uname('m').')',
                'php_version' => PHP_VERSION,
                'target_path' => $targetDir,
                'path_exists' => File::exists($targetDir),
                'writable' => true,
                'composer_available' => true,
                'git_available' => true,
                'hosting_panel' => 'Local Environment',
                'is_root' => false,
                'has_sudo' => false,
                'is_preconfigured' => true,
                'privilege_type' => 'local_preconfigured',
                'privilege_label' => 'Local VHost (Pre-Configured)',
                'privilege_desc' => 'Local server environment is pre-configured for dedicated virtual host provisioning.',
                'suggested_docroot' => $targetDir,
            ],
        ];
    }

    /**
     * Test remote VPS connectivity via SSH.
     *
     * @param  array<string, mixed>  $credentials
     */
    protected function testRemoteSshEnvironment(array $credentials): array
    {
        $host = (string) ($credentials['ssh_host'] ?? '');
        $port = (int) ($credentials['ssh_port'] ?? 22);
        $username = (string) ($credentials['ssh_username'] ?? 'root');
        $authType = (string) ($credentials['ssh_auth_type'] ?? 'key');
        $credential = (string) ($credentials['ssh_credential'] ?? '');
        $remotePath = (string) ($credentials['remote_app_path'] ?? '');

        if ($host === '') {
            return [
                'success' => false,
                'message' => 'SSH host or IP address is required.',
            ];
        }

        // 1. Initial socket ping to check port availability
        $timeout = 4;
        $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
        if (! $socket) {
            return [
                'success' => false,
                'message' => "Could not reach {$host} on port {$port} (Error {$errno}: {$errstr}). Please verify the IP address and firewall settings.",
            ];
        }
        fclose($socket);

        // 2. If password authentication is provided, auto-inject or reuse SSH Key
        $keyInjectionMeta = null;
        if ($authType === 'password' && $credential !== '') {
            $keyData = $this->sshKeyService->getOrCreateKeyForUser($username);
            $injectionResult = $this->sshKeyService->injectPublicKeyToRemote(
                $host,
                $port,
                $username,
                $credential,
                $keyData['public_key']
            );

            if (! ($injectionResult['success'] ?? false)) {
                return [
                    'success' => false,
                    'message' => 'SSH password authentication or key injection failed: '.($injectionResult['message'] ?? 'Unknown error'),
                ];
            }

            $keyInjectionMeta = [
                'key_injected' => true,
                'is_reused' => $keyData['is_reused'],
                'key_fingerprint' => $keyData['fingerprint'],
                'key_type' => $keyData['key_type'],
                'upgraded_auth_type' => 'key',
                'upgraded_private_key' => $keyData['private_key'],
            ];

            // Upgrade session to key authentication for environment probe
            $credential = $keyData['private_key'];
            $authType = 'key';
        }

        // 3. Perform SSH Handshake and environment probe via pure-PHP SSH
        try {
            $probeScript = 'echo "===PROBE_START===" && uname -srm && php -v 2>&1 | head -n 1 && git --version 2>&1 && composer --version 2>&1 | head -n 1';
            if ($remotePath !== '') {
                $probeScript .= ' && (test -w "'.escapeshellcmd($remotePath).'" || test -w "$(dirname "'.escapeshellcmd($remotePath).'")" && echo "DIR_WRITABLE" || echo "DIR_NOT_WRITABLE")';
            }
            $probeScript .= ' && (if [ -d "/usr/local/cpanel" ]; then echo "HOSTING_PANEL:cPanel"; elif [ -d "/usr/local/webuzo" ]; then echo "HOSTING_PANEL:Webuzo"; elif [ -d "/home/clp" ] || command -v clpctl >/dev/null 2>&1; then echo "HOSTING_PANEL:CloudPanel"; elif [ -d "/usr/local/CyberCP" ]; then echo "HOSTING_PANEL:CyberPanel"; elif [ -d "/usr/local/directadmin" ]; then echo "HOSTING_PANEL:DirectAdmin"; elif [ -d "/www/server/panel" ]; then echo "HOSTING_PANEL:aaPanel"; elif [ -d "/usr/local/psa" ]; then echo "HOSTING_PANEL:Plesk"; else echo "HOSTING_PANEL:Standalone Linux"; fi)';
            $probeScript .= ' && (if [ "$(id -u)" -eq 0 ]; then echo "USER_PRIVILEGE:ROOT"; elif sudo -n true 2>/dev/null; then echo "USER_PRIVILEGE:SUDO"; else echo "USER_PRIVILEGE:NON_SUDO_PRECONFIGURED"; fi)';
            $probeScript .= ' && (if [ -d "$HOME/public_html" ]; then echo "SUGGESTED_DOCROOT:$HOME/public_html"; elif [ -d "$HOME/htdocs" ]; then echo "SUGGESTED_DOCROOT:$HOME/htdocs"; elif [ -d "/var/www/html" ]; then echo "SUGGESTED_DOCROOT:/var/www/html"; fi)';
            $probeScript .= ' && echo "===PROBE_END==="';

            $probeResult = $this->sshKeyService->executeRemoteCommand(
                $host,
                $port,
                $username,
                $authType,
                $credential,
                $probeScript,
                15
            );

            if (! $probeResult['success']) {
                return [
                    'success' => false,
                    'message' => $probeResult['error'] ?? 'SSH probe returned an error.',
                ];
            }

            $output = $probeResult['output'];
            $serverInfo = $this->parseProbeOutput($output, $host, $port, $username);

            $successMsg = "Successfully connected to {$username}@{$host}:{$port} via SSH!";
            if ($keyInjectionMeta !== null) {
                $reusedText = ($keyInjectionMeta['is_reused'] ?? false)
                    ? "Existing SSH key for '{$username}' reused from vault"
                    : "Fresh {$keyInjectionMeta['key_type']} key generated";
                $successMsg = "SSH authentication verified! {$reusedText} and safely injected into ~/.ssh/authorized_keys. Connection upgraded to Key authentication.";
            }

            $response = [
                'success' => true,
                'message' => $successMsg,
                'server_info' => $serverInfo,
            ];

            if ($keyInjectionMeta !== null) {
                $response = array_merge($response, $keyInjectionMeta);
            }

            return $response;
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => 'SSH probe exception: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Parse probe stdout into a structured metadata array.
     */
    protected function parseProbeOutput(string $output, string $host = '', int $port = 22, string $username = ''): array
    {
        $info = [
            'host' => $host,
            'port' => $port,
            'username' => $username,
            'os' => 'Linux (Remote)',
            'php_version' => 'Detected',
            'composer' => 'Detected',
            'git' => 'Detected',
            'writable' => true,
            'hosting_panel' => 'Standalone Linux',
            'is_root' => false,
            'has_sudo' => false,
            'is_preconfigured' => false,
            'privilege_type' => 'standard',
            'privilege_label' => 'Standard User',
            'privilege_desc' => '',
            'suggested_docroot' => null,
        ];

        $rawProbe = $output;
        if (preg_match('/===PROBE_START===\s*(.*?)\s*===PROBE_END===/s', $output, $matches)) {
            $rawProbe = $matches[1];
        }

        $lines = array_values(array_filter(array_map('trim', explode("\n", $rawProbe))));
        if (! empty($lines[0])) {
            $info['os'] = $lines[0];
        }
        if (! empty($lines[1])) {
            $info['php_version'] = $lines[1];
        }
        if (! empty($lines[2])) {
            $info['git'] = $lines[2];
        }
        if (! empty($lines[3])) {
            $info['composer'] = $lines[3];
        }
        $info['writable'] = str_contains($rawProbe, 'DIR_WRITABLE') || ! str_contains($rawProbe, 'DIR_NOT_WRITABLE');

        // 1. Detect hosting panel dynamically
        if (preg_match('/HOSTING_PANEL:\s*([^\r\n]+)/', $rawProbe, $panelMatch)) {
            $info['hosting_panel'] = trim($panelMatch[1]);
        }

        // 2. Audit user privileges (Root vs Sudo vs Pre-Configured Non-Sudo)
        if (preg_match('/USER_PRIVILEGE:\s*(ROOT|SUDO|NON_SUDO_PRECONFIGURED)/', $rawProbe, $privMatch)) {
            $priv = trim($privMatch[1]);
            $info['is_root'] = $priv === 'ROOT';
            $info['has_sudo'] = in_array($priv, ['ROOT', 'SUDO'], true);
            $info['is_preconfigured'] = $priv === 'NON_SUDO_PRECONFIGURED';
            $panelName = $info['hosting_panel'] ?? 'Control Panel';

            if ($priv === 'ROOT') {
                $info['privilege_type'] = 'root';
                $info['privilege_label'] = 'Root Administrator (Full VPS Privileges)';
                $info['privilege_desc'] = "Connected as root administrator. Full system privileges and daemon control available on {$panelName}.";
            } elseif ($priv === 'SUDO') {
                $info['privilege_type'] = 'sudo';
                $info['privilege_label'] = 'Sudo Privileged User';
                $info['privilege_desc'] = "Connected with passwordless sudo rights on {$panelName}.";
            } else {
                $info['privilege_type'] = 'non_sudo_preconfigured';
                $info['privilege_label'] = "Pre-Configured Hosting Environment (Non-Sudo: {$username})";
                $info['privilege_desc'] = "Connected as non-sudo user '{$username}'. Server web stack, PHP runtime, and permissions are pre-configured by {$panelName}. Tenant codebase will be deployed safely into user-space without privileged system commands.";
            }
        }

        // 3. Extract dynamically suggested docroot
        if (preg_match('/SUGGESTED_DOCROOT:\s*([^\r\n]+)/', $rawProbe, $docMatch)) {
            $info['suggested_docroot'] = trim($docMatch[1]);
        }

        return $info;
    }
}
