<?php

declare(strict_types=1);

namespace App\Modules\Partner\Exceptions;

use RuntimeException;

class UnauthorizedTenantAccessException extends RuntimeException
{
    public static function forTenant(int $partnerId, string $tenantId): self
    {
        return new self("Unauthorized: Store [{$tenantId}] does not belong to Partner [ID: {$partnerId}]. Access denied.");
    }
}
