<?php

declare(strict_types=1);

namespace App\Modules\Banking\Repositories;

use App\Modules\Banking\Contracts\LoanRepositoryInterface;
use App\Modules\Banking\Models\Loan;
use App\Modules\Banking\Models\LoanInstallment;
use App\Modules\Banking\Models\LoanPayment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class LoanRepository implements LoanRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Loan::query()->with(['depositBank', 'warehouse', 'creator']);

        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($search) {
                $q->where('loan_number', 'like', $search)
                    ->orWhere('lender_name', 'like', $search);
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['lender_type'])) {
            $query->where('lender_type', $filters['lender_type']);
        }

        if (! empty($filters['start_date'])) {
            $query->whereDate('disbursed_date', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->whereDate('disbursed_date', '<=', $filters['end_date']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    public function findById(int $id): ?Loan
    {
        return Loan::query()->with([
            'installments',
            'payments.bank',
            'payments.warehouse',
            'payments.creator',
            'depositBank',
            'warehouse',
            'loanAccount',
            'interestAccount',
            'voucher',
            'creator',
        ])->find($id);
    }

    public function create(array $data): Loan
    {
        return Loan::create($data);
    }

    public function update(Loan $loan, array $data): Loan
    {
        $loan->update($data);

        return $loan->fresh();
    }

    public function delete(Loan $loan): bool
    {
        return (bool) $loan->delete();
    }

    public function createInstallment(array $data): LoanInstallment
    {
        return LoanInstallment::create($data);
    }

    public function createPayment(array $data): LoanPayment
    {
        return LoanPayment::create($data);
    }

    public function getKpiSummary(): array
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        $loans = Loan::query()->where('tenant_id', $tenantId)->get();

        $totalPrincipal = (float) $loans->sum('principal_amount');
        $totalPayable = (float) $loans->sum('total_payable');
        $totalPaid = (float) $loans->sum('total_paid');
        $totalOutstanding = (float) $loans->whereIn('status', [Loan::STATUS_ACTIVE, Loan::STATUS_PARTIALLY_PAID, Loan::STATUS_OVERDUE])->sum('outstanding_balance');
        $totalInterest = (float) $loans->sum('total_interest');
        $activeLoansCount = $loans->whereIn('status', [Loan::STATUS_ACTIVE, Loan::STATUS_PARTIALLY_PAID, Loan::STATUS_OVERDUE])->count();

        return [
            'total_principal' => $totalPrincipal,
            'total_payable' => $totalPayable,
            'total_paid' => $totalPaid,
            'total_outstanding' => $totalOutstanding,
            'total_interest' => $totalInterest,
            'active_loans_count' => $activeLoansCount,
        ];
    }
}
