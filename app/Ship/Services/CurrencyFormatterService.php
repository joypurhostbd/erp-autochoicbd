<?php

declare(strict_types=1);

namespace App\Ship\Services;

class CurrencyFormatterService
{
    /**
     * Format numerical amount to currency string.
     * Example: 1500.5 -> "৳1,500.50" or "$1,500.50"
     */
    public function format(
        string|int $amount,
        string $currencySymbol = '৳',
        int $decimals = 2,
        string $decimalSeparator = '.',
        string $thousandSeparator = ',',
        bool $symbolFirst = true
    ): string {
        $formattedAmount = number_format($amount, $decimals, $decimalSeparator, $thousandSeparator);

        if (empty($currencySymbol)) {
            return $formattedAmount;
        }

        if ($symbolFirst) {
            return $currencySymbol.$formattedAmount;
        }

        return $formattedAmount.' '.$currencySymbol;
    }
}
