<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CreateLedgerAccountDto extends Dto
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $code = null,
        public readonly ?string $type = 'asset',
        public readonly ?string $balance_type = 'debit',
        public readonly ?int $account_group_id = null,
        public readonly ?float $opening_balance = 0.0,
        public readonly ?string $description = null,
        public readonly ?bool $is_active = true,
    ) {}
}
