<?php

declare(strict_types=1);

namespace App\Ship\Actions;

use App\Ship\Abstracts\Actions\Action;
use App\Ship\Services\CurrencyFormatterService;

class FormatCurrencyAction extends Action
{
    public function __construct(
        protected CurrencyFormatterService $currencyFormatter
    ) {}

    /**
     * Execute currency formatting.
     */
    public function run(
        string|int $amount,
        string $currencySymbol = '৳',
        int $decimals = 2,
        string $decimalSeparator = '.',
        string $thousandSeparator = ',',
        bool $symbolFirst = true
    ): string {
        return $this->currencyFormatter->format(
            $amount,
            $currencySymbol,
            $decimals,
            $decimalSeparator,
            $thousandSeparator,
            $symbolFirst
        );
    }
}
