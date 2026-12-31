<?php

declare(strict_types=1);

namespace App\Modules\Partner\Exceptions;

use RuntimeException;

class ImmutableLedgerException extends RuntimeException
{
    public static function cannotModify(): self
    {
        return new self('Wallet transaction records are immutable and cannot be updated.');
    }

    public static function cannotDelete(): self
    {
        return new self('Wallet transaction records are immutable and cannot be deleted.');
    }
}
