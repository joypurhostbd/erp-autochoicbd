<?php

declare(strict_types=1);

namespace App\Ship\Services;

use App\Ship\Dtos\TaxBreakdownDto;

class TaxCalculatorService
{
    /**
     * Calculate tax amount and total breakdown.
     *
     * @param  string|int  $amount  The base amount or total amount (if inclusive)
     * @param  string|int  $taxRate  The tax percentage rate (e.g. 15 for 15%)
     * @param  bool  $isInclusive  Whether the tax is already included in the amount
     * @param  int  $precision  Number of decimal places for rounding (default 2)
     */
    public function calculate(
        string|int $amount,
        string|int $taxRate,
        bool $isInclusive = false,
        int $precision = 2
    ): TaxBreakdownDto {
        if ($taxRate <= 0 || $amount <= 0) {
            return new TaxBreakdownDto(
                subtotal: round($amount, $precision),
                taxAmount: 0.0,
                totalAmount: round($amount, $precision),
                taxRate: max(0.0, $taxRate),
                isInclusive: $isInclusive
            );
        }

        if ($isInclusive) {
            // Price includes tax: Tax = Amount - (Amount / (1 + Rate / 100))
            $subtotal = round($amount / (1 + ($taxRate / 100)), $precision);
            $taxAmount = round($amount - $subtotal, $precision);
            $totalAmount = round($amount, $precision);
        } else {
            // Price excludes tax: Tax = Amount * (Rate / 100)
            $subtotal = round($amount, $precision);
            $taxAmount = round($amount * ($taxRate / 100), $precision);
            $totalAmount = round($subtotal + $taxAmount, $precision);
        }

        return new TaxBreakdownDto(
            subtotal: $subtotal,
            taxAmount: $taxAmount,
            totalAmount: $totalAmount,
            taxRate: $taxRate,
            isInclusive: $isInclusive
        );
    }
}
