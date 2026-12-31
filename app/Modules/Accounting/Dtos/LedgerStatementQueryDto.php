<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Dtos;

class LedgerStatementQueryDto
{
    public function __construct(
        public readonly ?int $ledgerAccountId = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
    ) {}

    public function toArray(): array
    {
        return [
            'ledger_account_id' => $this->ledgerAccountId,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ];
    }
}
