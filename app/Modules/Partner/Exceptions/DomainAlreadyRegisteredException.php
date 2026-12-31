<?php

declare(strict_types=1);

namespace App\Modules\Partner\Exceptions;

use RuntimeException;

class DomainAlreadyRegisteredException extends RuntimeException
{
    public static function forDomain(string $domain): self
    {
        return new self(sprintf('The domain [%s] is already registered in the platform.', $domain));
    }
}
