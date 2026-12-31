<?php

declare(strict_types=1);

namespace App\Modules\Partner\Exceptions;

use RuntimeException;

class PackageInUseException extends RuntimeException
{
    public static function activeTenants(int $packageId, int $count): self
    {
        return new self("Cannot delete package [ID: {$packageId}] because it is currently assigned to {$count} active customer store(s). Deactivate the package instead.");
    }
}
