<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;

class GetFinancialReportAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(): array
    {
        return $this->accountingRepository->getFinancialReportData();
    }

    public function htmlResponse($report = null)
    {
        return view('accounting::report', compact('report'));
    }

    public function jsonResponse($report = null, $status = 200)
    {
        return response()->json(['data' => $report]);
    }
}
