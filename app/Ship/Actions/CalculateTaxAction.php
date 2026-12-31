<?php

declare(strict_types=1);

namespace App\Ship\Actions;

use App\Ship\Abstracts\Actions\Action;
use App\Ship\Dtos\TaxBreakdownDto;
use App\Ship\Services\TaxCalculatorService;

class CalculateTaxAction extends Action
{
    public function __construct(
        protected TaxCalculatorService $taxCalculator
    ) {}

    /**
     * Execute tax calculation.
     */
    public function run(
        string|int $amount,
        string|int $taxRate,
        bool $isInclusive = false,
        int $precision = 2
    ): TaxBreakdownDto {
        return $this->taxCalculator->calculate($amount, $taxRate, $isInclusive, $precision);
    }
}
