<?php

declare(strict_types=1);

namespace App\Ship\Services;

use App\Ship\Dtos\UnitConversionResultDto;
use InvalidArgumentException;

class UnitConverterService
{
    /**
     * Convert quantity from base unit to sub unit using multiplier.
     * Example: 2 Box * 12 (multiplier) = 24 Pieces.
     */
    public function convert(
        float $quantity,
        float $multiplier,
        string $baseUnitName = '',
        string $targetUnitName = '',
        int $precision = 4
    ): UnitConversionResultDto {
        if ($multiplier <= 0) {
            throw new InvalidArgumentException('Conversion multiplier must be greater than zero.');
        }

        $convertedQuantity = round($quantity * $multiplier, $precision);

        return new UnitConversionResultDto(
            originalQuantity: $quantity,
            convertedQuantity: $convertedQuantity,
            multiplier: $multiplier,
            baseUnitName: $baseUnitName,
            targetUnitName: $targetUnitName
        );
    }

    /**
     * Reverse convert quantity from sub unit back to base unit using multiplier.
     * Example: 24 Pieces / 12 (multiplier) = 2 Box.
     */
    public function reverse(
        float $quantity,
        float $multiplier,
        string $baseUnitName = '',
        string $targetUnitName = '',
        int $precision = 4
    ): UnitConversionResultDto {
        if ($multiplier <= 0) {
            throw new InvalidArgumentException('Conversion multiplier must be greater than zero.');
        }

        $convertedQuantity = round($quantity / $multiplier, $precision);

        return new UnitConversionResultDto(
            originalQuantity: $quantity,
            convertedQuantity: $convertedQuantity,
            multiplier: $multiplier,
            baseUnitName: $baseUnitName,
            targetUnitName: $targetUnitName
        );
    }
}
