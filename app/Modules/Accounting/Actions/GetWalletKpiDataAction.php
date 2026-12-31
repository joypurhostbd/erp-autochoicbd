<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;

class GetWalletKpiDataAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(): array
    {
        return $this->accountingRepository->getWalletKpiData();
    }
}
