<?php

declare(strict_types=1);

namespace App\Modules\Partner\Exceptions;

use RuntimeException;

class DomainVerificationFailedException extends RuntimeException
{
    public static function tokenMismatch(string $domain, string $expectedToken): self
    {
        return new self(sprintf(
            'DNS verification failed for domain [%s]. Expected TXT or CNAME record containing [%s].',
            $domain,
            $expectedToken
        ));
    }

    public static function dnsLookupFailed(string $domain, string $reason): self
    {
        return new self(sprintf('DNS lookup failed for domain [%s]: %s', $domain, $reason));
    }
}
