<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Dtos;

class ManifestDTO
{
    /**
     * @param  string  $scope  system_wide, central_only, single_tenant
     * @param  string  $mode  full, incremental
     */
    public function __construct(
        public readonly string $backupUuid,
        public readonly string $timestamp,
        public readonly string $scope,
        public readonly ?string $tenantId,
        public readonly string $mode,
        public readonly ?string $parentUuid,
        public readonly string $chainId,
        public readonly int $chainSequence,
        public readonly array $databasesMetadata = [],
        public readonly array $filesIndex = [],
        public readonly array $deletedFiles = [],
        public readonly array $systemEnvironment = [],
    ) {}

    public function toArray(): array
    {
        return [
            'backup_uuid' => $this->backupUuid,
            'timestamp' => $this->timestamp,
            'scope' => $this->scope,
            'tenant_id' => $this->tenantId,
            'mode' => $this->mode,
            'parent_uuid' => $this->parentUuid,
            'chain_id' => $this->chainId,
            'chain_sequence' => $this->chainSequence,
            'databases_metadata' => $this->databasesMetadata,
            'files_index' => $this->filesIndex,
            'deleted_files' => $this->deletedFiles,
            'system_environment' => $this->systemEnvironment,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            backupUuid: (string) ($data['backup_uuid'] ?? ''),
            timestamp: (string) ($data['timestamp'] ?? now()->toIso8601String()),
            scope: (string) ($data['scope'] ?? 'system_wide'),
            tenantId: ! empty($data['tenant_id']) ? (string) $data['tenant_id'] : null,
            mode: (string) ($data['mode'] ?? 'full'),
            parentUuid: ! empty($data['parent_uuid']) ? (string) $data['parent_uuid'] : null,
            chainId: (string) ($data['chain_id'] ?? ''),
            chainSequence: (int) ($data['chain_sequence'] ?? 0),
            databasesMetadata: (array) ($data['databases_metadata'] ?? []),
            filesIndex: (array) ($data['files_index'] ?? []),
            deletedFiles: (array) ($data['deleted_files'] ?? []),
            systemEnvironment: (array) ($data['system_environment'] ?? []),
        );
    }
}
