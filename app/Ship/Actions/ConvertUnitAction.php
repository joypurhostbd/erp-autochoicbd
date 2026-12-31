<?php

declare(strict_types=1);

namespace App\Ship\Actions;

use App\Ship\Abstracts\Actions\Action;
use App\Ship\Dtos\UnitConversionResultDto;
use App\Ship\Services\UnitConverterService;

class ConvertUnitAction extends Action
{
    public function __construct(
        protected UnitConverterService $unitConverter
    ) {}

    /**
     * Execute unit conversion.
     */
    public function run(
        float $quantity,
        float $multiplier,
        string $baseUnitName = '',
        string $targetUnitName = '',
        bool $isReverse = false,
        int $precision = 4
    ): UnitConversionResultDto {
        if ($isReverse) {
            return $this->unitConverter->reverse($quantity, $multiplier, $baseUnitName, $targetUnitName, $precision);
        }

        return $this->unitConverter->convert($quantity, $multiplier, $baseUnitName, $targetUnitName, $precision);
    }
}
