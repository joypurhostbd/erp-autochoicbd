<?php

declare(strict_types=1);

namespace App\Modules\Partner\Exceptions;

use RuntimeException;

class InsufficientWalletBalanceException extends RuntimeException
{
    public static function forWholesaleDebit(
        int $partnerId,
        float $requiredAmount,
        float $availableBalance,
        string $currency = 'BDT'
    ): self {
        return new self(sprintf(
            'Partner #%d has insufficient wholesale wallet balance. Required: %s %.2f, Available: %s %.2f.',
            $partnerId,
            $currency,
            $requiredAmount,
            $currency,
            $availableBalance
        ));
    }
}
