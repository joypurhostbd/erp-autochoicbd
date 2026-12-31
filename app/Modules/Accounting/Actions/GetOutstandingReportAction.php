<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\OutstandingReportQueryDto;
use App\Ship\Abstracts\Actions\Action;

class GetOutstandingReportAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(OutstandingReportQueryDto $dto): array
    {
        return $this->accountingRepository->getOutstandingReportData($dto);
    }
}
