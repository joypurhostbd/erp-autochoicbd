<?php

declare(strict_types=1);

namespace App\Modules\Banking\Contracts;

use App\Modules\Banking\Models\Loan;
use App\Modules\Banking\Models\LoanInstallment;
use App\Modules\Banking\Models\LoanPayment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface LoanRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findById(int $id): ?Loan;

    public function create(array $data): Loan;

    public function update(Loan $loan, array $data): Loan;

    public function delete(Loan $loan): bool;

    public function createInstallment(array $data): LoanInstallment;

    public function createPayment(array $data): LoanPayment;

    public function getKpiSummary(): array;
}
