<?php

declare(strict_types=1);

namespace App\Modules\Partner\Exceptions;

use RuntimeException;

class InvalidWalletOperationException extends RuntimeException
{
    public static function invalidAmount(float $amount): self
    {
        return new self(sprintf('Transaction amount must be strictly greater than zero, given: %.2f.', $amount));
    }

    public static function reservationNotFound(string $transactionNumber): self
    {
        return new self(sprintf('Provisioning reservation transaction [%s] was not found.', $transactionNumber));
    }

    public static function reservationAlreadyReleased(string $transactionNumber): self
    {
        return new self(sprintf('Provisioning reservation [%s] has already been released.', $transactionNumber));
    }

    public static function notAReservation(string $transactionNumber): self
    {
        return new self(sprintf('Transaction [%s] is not a provisioning reservation.', $transactionNumber));
    }
}
