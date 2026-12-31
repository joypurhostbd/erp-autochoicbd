<?php

declare(strict_types=1);

namespace App\Ship\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UnitConversionResultDto extends Dto
{
    public function __construct(
        public readonly float $originalQuantity,
        public readonly float $convertedQuantity,
        public readonly float $multiplier,
        public readonly string $baseUnitName,
        public readonly string $targetUnitName
    ) {}
}
