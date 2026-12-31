<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class ReserveWholesaleBalanceDto extends Dto
{
    public function __construct(
        public int $partner_id,
        public float $amount,
        public ?string $idempotency_key = null,
        public ?string $reference_type = null,
        public ?string $reference_id = null,
        public ?string $description = null,
        public ?array $metadata = null,
    ) {}
}
