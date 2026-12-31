<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

final class CreateSupportSessionDto
{
    public function __construct(
        public readonly string $tenantId,
        public readonly ?string $purpose = null,
        public readonly ?string $supportTicketId = null,
        public readonly string $roleScope = 'support_restricted',
        public readonly int $durationMinutes = 30,
        public readonly ?array $permissionsSnapshot = null,
        public readonly ?string $ipAddress = null,
        public readonly ?string $userAgent = null,
        public readonly ?array $metadata = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            tenantId: (string) ($data['tenant_id'] ?? ''),
            purpose: isset($data['purpose']) ? (string) $data['purpose'] : null,
            supportTicketId: isset($data['support_ticket_id']) ? (string) $data['support_ticket_id'] : null,
            roleScope: (string) ($data['role_scope'] ?? 'support_restricted'),
            durationMinutes: max(5, min(120, (int) ($data['duration_minutes'] ?? 30))),
            permissionsSnapshot: isset($data['permissions_snapshot']) && is_array($data['permissions_snapshot'])
                ? $data['permissions_snapshot']
                : null,
            ipAddress: isset($data['ip_address']) ? (string) $data['ip_address'] : null,
            userAgent: isset($data['user_agent']) ? (string) $data['user_agent'] : null,
            metadata: isset($data['metadata']) && is_array($data['metadata']) ? $data['metadata'] : null,
        );
    }

    public function toArray(): array
    {
        return [
            'tenant_id' => $this->tenantId,
            'purpose' => $this->purpose,
            'support_ticket_id' => $this->supportTicketId,
            'role_scope' => $this->roleScope,
            'duration_minutes' => $this->durationMinutes,
            'permissions_snapshot' => $this->permissionsSnapshot,
            'ip_address' => $this->ipAddress,
            'user_agent' => $this->userAgent,
            'metadata' => $this->metadata,
        ];
    }
}
