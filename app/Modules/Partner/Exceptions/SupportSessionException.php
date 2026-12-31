<?php

declare(strict_types=1);

namespace App\Modules\Partner\Exceptions;

use RuntimeException;

class SupportSessionException extends RuntimeException
{
    public static function unauthorizedStaff(): self
    {
        return new self('You are not authorized to start support sessions for client stores.', 403);
    }

    public static function tenantNotOwned(string $tenantId): self
    {
        return new self("Tenant store [{$tenantId}] does not belong to your partner organization.", 403);
    }

    public static function sessionNotFound(string $sessionId): self
    {
        return new self("Support session [{$sessionId}] was not found.", 404);
    }

    public static function sessionExpired(): self
    {
        return new self('This support session has expired.', 410);
    }

    public static function sessionAlreadyRevoked(): self
    {
        return new self('This support session has already been revoked.', 400);
    }

    public static function tenantInactive(string $tenantId, string $status): self
    {
        return new self("Cannot initiate support session on inactive/suspended store [{$tenantId}]: {$status}.", 422);
    }
}
