<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use App\Support\TenantDomain;
use Illuminate\Http\Request;

/**
 * DTO for creating a new tenant with multi-database provisioning support.
 */
class CreateTenantDto extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly string $domain,
        public readonly string $accountType = 'new',
        public readonly ?int $existingUserId = null,
        public readonly ?string $adminName = null,
        public readonly ?string $adminEmail = null,
        public readonly ?string $adminPassword = null,
        public readonly ?string $plan = null,
        public readonly ?string $contactEmail = null,
        public readonly ?string $contactPhone = null,
        public readonly ?string $trialEndsAt = null,
        public readonly ?string $subscriptionEndsAt = null,
        public readonly bool $isActive = true,
        public readonly bool $isSuspended = false,
        public readonly ?string $suspensionReason = null,
        public readonly ?string $notes = null,
        public readonly ?array $resourceLimits = null,
        public readonly ?int $invoiceId = null,
        public readonly bool $useCustomDb = false,
        public readonly ?string $dbHost = null,
        public readonly ?int $dbPort = null,
        public readonly ?string $dbName = null,
        public readonly ?string $dbUsername = null,
        public readonly ?string $dbPassword = null,
        public readonly ?int $storageDestinationId = null,
        public readonly ?int $partnerId = null,
        public readonly ?int $partnerPackageId = null,
        public readonly ?array $entitlementSnapshot = null,
        public readonly bool $useDedicatedServer = false,
        public readonly ?string $serverDeploymentMode = 'remote_ssh',
        public readonly ?string $sshHost = null,
        public readonly ?int $sshPort = 22,
        public readonly ?string $sshUsername = 'root',
        public readonly ?string $sshAuthType = 'key',
        public readonly ?string $sshCredential = null,
        public readonly ?string $remoteAppPath = null,
        public readonly ?int $gitRepositoryId = null,
        public readonly ?string $gitRepositoryUrl = null,
        public readonly ?string $gitBranch = 'main',
        public readonly bool $autoConfigureVhost = true,
        public readonly bool $deployImmediately = true,
    ) {}

    public static function fromValidated(array $data): static
    {
        $domain = ! empty($data['domain']) ? TenantDomain::normalizeForStorage((string) $data['domain']) : '';
        $useCustomDb = filter_var($data['use_custom_db'] ?? $data['useCustomDb'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $useDedicatedServer = filter_var($data['use_dedicated_server'] ?? $data['useDedicatedServer'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $dbHost = $useCustomDb && ! empty($data['db_host'] ?? $data['dbHost'] ?? null) ? (string) ($data['db_host'] ?? $data['dbHost']) : null;
        $dbPort = $useCustomDb && ! empty($data['db_port'] ?? $data['dbPort'] ?? null) ? (int) ($data['db_port'] ?? $data['dbPort']) : null;
        $dbName = $useCustomDb && ! empty($data['db_name'] ?? $data['dbName'] ?? null) ? (string) ($data['db_name'] ?? $data['dbName']) : null;
        $dbUsername = $useCustomDb && ! empty($data['db_username'] ?? $data['dbUsername'] ?? null) ? (string) ($data['db_username'] ?? $data['dbUsername']) : null;
        $dbPassword = $useCustomDb && ! empty($data['db_password'] ?? $data['dbPassword'] ?? null) ? (string) ($data['db_password'] ?? $data['dbPassword']) : null;

        $sshHost = $useDedicatedServer && ! empty($data['ssh_host'] ?? $data['sshHost'] ?? null) ? (string) ($data['ssh_host'] ?? $data['sshHost']) : null;
        $sshPort = $useDedicatedServer && ! empty($data['ssh_port'] ?? $data['sshPort'] ?? null) ? (int) ($data['ssh_port'] ?? $data['sshPort']) : 22;
        $sshUsername = $useDedicatedServer && ! empty($data['ssh_username'] ?? $data['sshUsername'] ?? null) ? (string) ($data['ssh_username'] ?? $data['sshUsername']) : 'root';
        $sshAuthType = $useDedicatedServer && ! empty($data['ssh_auth_type'] ?? $data['sshAuthType'] ?? null) ? (string) ($data['ssh_auth_type'] ?? $data['sshAuthType']) : 'key';
        $sshCredential = $useDedicatedServer && ! empty($data['ssh_credential'] ?? $data['sshCredential'] ?? null) ? (string) ($data['ssh_credential'] ?? $data['sshCredential']) : null;
        $remoteAppPath = $useDedicatedServer && ! empty($data['remote_app_path'] ?? $data['remoteAppPath'] ?? null) ? (string) ($data['remote_app_path'] ?? $data['remoteAppPath']) : null;
        $gitRepositoryId = $useDedicatedServer && ! empty($data['git_repository_id'] ?? $data['gitRepositoryId'] ?? null) ? (int) ($data['git_repository_id'] ?? $data['gitRepositoryId']) : null;
        $gitRepositoryUrl = $useDedicatedServer && ! empty($data['git_repository_url'] ?? $data['gitRepositoryUrl'] ?? null) ? (string) ($data['git_repository_url'] ?? $data['gitRepositoryUrl']) : null;
        $gitBranch = $useDedicatedServer && ! empty($data['git_branch'] ?? $data['gitBranch'] ?? null) ? (string) ($data['git_branch'] ?? $data['gitBranch']) : 'main';
        $autoConfigureVhost = filter_var($data['auto_configure_vhost'] ?? $data['autoConfigureVhost'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $deployImmediately = $useDedicatedServer && filter_var($data['deploy_immediately'] ?? $data['deployImmediately'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $storageDestinationId = ! empty($data['storage_destination_id'] ?? $data['storageDestinationId'] ?? null)
            ? (int) ($data['storage_destination_id'] ?? $data['storageDestinationId'])
            : null;
        $partnerId = ! empty($data['partner_id'] ?? $data['partnerId'] ?? null)
            ? (int) ($data['partner_id'] ?? $data['partnerId'])
            : null;
        $partnerPackageId = ! empty($data['partner_package_id'] ?? $data['partnerPackageId'] ?? null)
            ? (int) ($data['partner_package_id'] ?? $data['partnerPackageId'])
            : null;
        $entitlementSnapshot = is_array($data['entitlement_snapshot'] ?? $data['entitlementSnapshot'] ?? null)
            ? ($data['entitlement_snapshot'] ?? $data['entitlementSnapshot'])
            : null;

        return new static(
            id: (string) ($data['id'] ?? ''),
            domain: $domain,
            accountType: (string) ($data['account_type'] ?? $data['accountType'] ?? 'new'),
            existingUserId: ! empty($data['existing_user_id'] ?? $data['existingUserId'] ?? null) ? (int) ($data['existing_user_id'] ?? $data['existingUserId']) : null,
            adminName: ! empty($data['admin_name'] ?? $data['adminName'] ?? null) ? (string) ($data['admin_name'] ?? $data['adminName']) : null,
            adminEmail: ! empty($data['admin_email'] ?? $data['adminEmail'] ?? null) ? (string) ($data['admin_email'] ?? $data['adminEmail']) : null,
            adminPassword: ! empty($data['admin_password'] ?? $data['adminPassword'] ?? null) ? (string) ($data['admin_password'] ?? $data['adminPassword']) : null,
            plan: ! empty($data['plan'] ?? null) ? (string) $data['plan'] : null,
            contactEmail: ! empty($data['contact_email'] ?? $data['contactEmail'] ?? null) ? (string) ($data['contact_email'] ?? $data['contactEmail']) : null,
            contactPhone: ! empty($data['contact_phone'] ?? $data['contactPhone'] ?? null) ? (string) ($data['contact_phone'] ?? $data['contactPhone']) : null,
            trialEndsAt: ! empty($data['trial_ends_at'] ?? $data['trialEndsAt'] ?? null) ? (string) ($data['trial_ends_at'] ?? $data['trialEndsAt']) : null,
            subscriptionEndsAt: ! empty($data['subscription_ends_at'] ?? $data['subscriptionEndsAt'] ?? null) ? (string) ($data['subscription_ends_at'] ?? $data['subscriptionEndsAt']) : null,
            isActive: isset($data['is_active']) ? (bool) $data['is_active'] : (isset($data['isActive']) ? (bool) $data['isActive'] : true),
            isSuspended: isset($data['is_suspended']) ? (bool) $data['is_suspended'] : (isset($data['isSuspended']) ? (bool) $data['isSuspended'] : false),
            suspensionReason: ! empty($data['suspension_reason'] ?? $data['suspensionReason'] ?? null) ? (string) ($data['suspension_reason'] ?? $data['suspensionReason']) : null,
            notes: ! empty($data['notes'] ?? null) ? (string) $data['notes'] : null,
            resourceLimits: is_array($data['resource_limits'] ?? $data['resourceLimits'] ?? null) ? ($data['resource_limits'] ?? $data['resourceLimits']) : null,
            invoiceId: ! empty($data['invoice_id'] ?? $data['invoiceId'] ?? null) ? (int) ($data['invoice_id'] ?? $data['invoiceId']) : null,
            useCustomDb: $useCustomDb,
            dbHost: $dbHost,
            dbPort: $dbPort,
            dbName: $dbName,
            dbUsername: $dbUsername,
            dbPassword: $dbPassword,
            storageDestinationId: $storageDestinationId,
            partnerId: $partnerId,
            partnerPackageId: $partnerPackageId,
            entitlementSnapshot: $entitlementSnapshot,
            useDedicatedServer: $useDedicatedServer,
            serverDeploymentMode: (string) ($data['server_deployment_mode'] ?? $data['serverDeploymentMode'] ?? 'remote_ssh'),
            sshHost: $sshHost,
            sshPort: $sshPort,
            sshUsername: $sshUsername,
            sshAuthType: $sshAuthType,
            sshCredential: $sshCredential,
            remoteAppPath: $remoteAppPath,
            gitRepositoryId: $gitRepositoryId,
            gitRepositoryUrl: $gitRepositoryUrl,
            gitBranch: $gitBranch,
            autoConfigureVhost: $autoConfigureVhost,
            deployImmediately: $deployImmediately,
        );
    }

    public static function fromRequest(Request $request): static
    {
        $validated = method_exists($request, 'validated') ? $request->validated() : $request->all();

        return static::fromValidated($validated);
    }
}
