<?php

declare(strict_types=1);

namespace App\Modules\Banking\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CreateBankDto extends Dto
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $code = null,
        public readonly ?string $branch_name = null,
        public readonly ?string $account_number = null,
        public readonly ?string $account_holder_name = null,
        public readonly ?float $opening_balance = 0.0,
        public readonly ?string $notes = null,
        public readonly ?bool $is_active = true,
    ) {}
}
