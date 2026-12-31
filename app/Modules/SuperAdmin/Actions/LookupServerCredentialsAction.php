<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\SshKeyManagerService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class LookupServerCredentialsAction extends Action
{
    public function __construct(
        protected SshKeyManagerService $sshKeyService
    ) {}

    /**
     * Look up previously used SSH credentials for a given host and username.
     *
     * @param  array{ssh_host: string, ssh_username: string}  $data
     * @return array<string, mixed>
     */
    public function run(array $data): array
    {
        $host = trim((string) ($data['ssh_host'] ?? ''));
        $username = trim((string) ($data['ssh_username'] ?? ''));

        if ($host === '' || $username === '') {
            return [
                'found' => false,
                'message' => 'Both SSH Host and SSH Username are required.',
            ];
        }

        /** @var Tenant|null $matchingTenant */
        $matchingTenant = Tenant::on('central')
            ->where('use_dedicated_server', true)
            ->where('ssh_host', $host)
            ->where('ssh_username', $username)
            ->whereNotNull('ssh_credential')
            ->where('ssh_credential', '!=', '')
            ->latest()
            ->first();

        if ($matchingTenant !== null) {
            $decryptedCredential = '';
            try {
                $decryptedCredential = Crypt::decryptString((string) $matchingTenant->ssh_credential);
            } catch (Throwable) {
                $decryptedCredential = (string) $matchingTenant->ssh_credential;
            }

            if ($decryptedCredential !== '') {
                $fingerprint = '';
                if (! empty($matchingTenant->git_deploy_key_public)) {
                    $fingerprint = $this->sshKeyService->calculateFingerprint((string) $matchingTenant->git_deploy_key_public);
                }

                return [
                    'found' => true,
                    'source' => 'tenant',
                    'tenant_id' => $matchingTenant->id,
                    'ssh_auth_type' => $matchingTenant->ssh_auth_type ?: 'key',
                    'ssh_credential' => $decryptedCredential,
                    'ssh_port' => (int) ($matchingTenant->ssh_port ?: 22),
                    'fingerprint' => $fingerprint,
                    'message' => "Found saved credentials from tenant '{$matchingTenant->id}' for {$username}@{$host}.",
                ];
            }
        }

        return [
            'found' => false,
            'message' => "No previous credentials found for {$username}@{$host}.",
        ];
    }
}
