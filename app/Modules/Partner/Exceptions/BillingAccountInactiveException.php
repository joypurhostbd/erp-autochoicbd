<?php

declare(strict_types=1);

namespace App\Modules\Partner\Exceptions;

use RuntimeException;

class BillingAccountInactiveException extends RuntimeException
{
    public static function forPartner(int $partnerId, string $status): self
    {
        return new self(sprintf(
            'Partner #%d billing account is not active (current status: %s). Financial operations are locked.',
            $partnerId,
            $status
        ));
    }
}
