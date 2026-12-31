<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use Carbon\CarbonInterface;

final class SupportSessionTokenDto
{
    public function __construct(
        public readonly string $sessionId,
        public readonly int $partnerId,
        public readonly string $tenantId,
        public readonly string $token,
        public readonly string $launchUrl,
        public readonly string $roleScope,
        public readonly CarbonInterface $expiresAt,
        public readonly int $durationMinutes,
    ) {}

    public function toArray(): array
    {
        return [
            'session_id' => $this->sessionId,
            'partner_id' => $this->partnerId,
            'tenant_id' => $this->tenantId,
            'token' => $this->token,
            'launch_url' => $this->launchUrl,
            'role_scope' => $this->roleScope,
            'expires_at' => $this->expiresAt->toIso8601String(),
            'duration_minutes' => $this->durationMinutes,
        ];
    }
}
