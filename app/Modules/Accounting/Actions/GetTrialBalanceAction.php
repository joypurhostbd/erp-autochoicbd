<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\TrialBalanceQueryDto;
use App\Ship\Abstracts\Actions\Action;

class GetTrialBalanceAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(TrialBalanceQueryDto $dto): array
    {
        return $this->accountingRepository->getTrialBalanceData($dto);
    }
}
