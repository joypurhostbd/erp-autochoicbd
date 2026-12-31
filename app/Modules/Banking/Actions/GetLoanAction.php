<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Banking\Contracts\LoanRepositoryInterface;
use App\Modules\Banking\Models\Loan;
use App\Ship\Abstracts\Actions\Action;

class GetLoanAction extends Action
{
    public function __construct(
        protected LoanRepositoryInterface $loanRepository,
    ) {}

    public function run(int $id): ?Loan
    {
        return $this->loanRepository->findById($id);
    }
}
