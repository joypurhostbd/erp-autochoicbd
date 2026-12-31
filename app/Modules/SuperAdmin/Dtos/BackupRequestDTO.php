<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Dtos;

class BackupRequestDTO
{
    /**
     * @param  string  $scope  system_wide, central_only, single_tenant, batch_tenants
     * @param  string|null  $tenantId  Required if scope is single_tenant
     * @param  string  $type  all, db, files
     * @param  string  $mode  full, incremental
     * @param  array  $destinationIds  IDs of BackupDestination models to upload to (empty = default destinations)
     * @param  int|null  $createdBy  User ID of the super admin initiating backup
     * @param  bool  $isAsync  Whether to process via queue worker
     * @param  string|null  $archivePassword  Optional AES-256 archive encryption password
     */
    public function __construct(
        public readonly string $scope = 'system_wide',
        public readonly ?string $tenantId = null,
        public readonly string $type = 'all',
        public readonly string $mode = 'full',
        public readonly array $destinationIds = [],
        public readonly ?int $createdBy = null,
        public readonly bool $isAsync = false,
        public readonly ?string $archivePassword = null,
    ) {}

    public static function fromArray(array $data, ?int $userId = null): self
    {
        return new self(
            scope: (string) ($data['scope'] ?? 'system_wide'),
            tenantId: ! empty($data['tenant_id']) ? (string) $data['tenant_id'] : null,
            type: (string) ($data['type'] ?? 'all'),
            mode: (string) ($data['mode'] ?? 'full'),
            destinationIds: isset($data['destination_ids']) && is_array($data['destination_ids'])
                ? array_map('intval', $data['destination_ids'])
                : [],
            createdBy: $userId,
            isAsync: filter_var($data['is_async'] ?? false, FILTER_VALIDATE_BOOLEAN),
            archivePassword: ! empty($data['archive_password']) ? (string) $data['archive_password'] : null,
        );
    }
}
