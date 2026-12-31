<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdateExpenseDto extends Dto
{
    public function __construct(
        public readonly ?string $expense_title = null,
        public readonly ?float $amount = null,
        public readonly ?string $category = null,
        public readonly ?int $warehouse_id = null,
        public readonly ?int $user_id = null,
        public readonly ?string $expense_date = null,
        public readonly ?string $details = null,
        public readonly ?string $payment_method = null,
        public readonly ?int $bank_id = null,
        public readonly ?int $payment_account_id = null,
        public readonly ?string $payment_reference = null,
        public readonly ?string $payment_status = null,
        public readonly ?string $attachment = null,
    ) {}

    public function onlyChanged(): array
    {
        return array_filter($this->toArray(), fn ($value) => $value !== null);
    }
}
