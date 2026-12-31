<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Banking\Contracts\LoanRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;

class ListLoansAction extends Action
{
    public function __construct(
        protected LoanRepositoryInterface $loanRepository,
    ) {}

    public function run(Request $request): array
    {
        $filters = [
            'search' => $request->query('search'),
            'status' => $request->query('status'),
            'lender_type' => $request->query('lender_type'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
        ];

        $loans = $this->loanRepository->paginate($filters, 15);
        $kpi = $this->loanRepository->getKpiSummary();

        return [
            'loans' => $loans,
            'kpi' => $kpi,
            'filters' => $filters,
        ];
    }
}
