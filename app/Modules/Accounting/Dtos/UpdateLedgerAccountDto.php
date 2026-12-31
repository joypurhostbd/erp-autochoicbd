<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdateLedgerAccountDto extends Dto
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $code = null,
        public readonly ?string $type = null,
        public readonly ?string $balance_type = null,
        public readonly ?int $account_group_id = null,
        public readonly ?float $opening_balance = null,
        public readonly ?string $description = null,
        public readonly ?bool $is_active = null,
    ) {}

    public function onlyChanged(): array
    {
        return array_filter($this->toArray(), fn ($value) => $value !== null);
    }
}
