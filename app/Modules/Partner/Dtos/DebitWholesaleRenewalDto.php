<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class DebitWholesaleRenewalDto extends Dto
{
    public function __construct(
        public int $partner_id,
        public string $tenant_id,
        public float $amount,
        public ?string $idempotency_key = null,
        public ?string $description = null,
        public ?array $metadata = null,
    ) {}
}
