<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\LedgerStatementQueryDto;
use App\Ship\Abstracts\Actions\Action;

class GetLedgerStatementAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(LedgerStatementQueryDto $dto): array
    {
        return $this->accountingRepository->getLedgerStatementData($dto);
    }
}
