<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Services\ExpenseAccountingService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Log;

class DeleteExpenseAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(Expense $expense): bool
    {
        return $this->transaction(function () use ($expense) {
            if (class_exists(ExpenseAccountingService::class)) {
                try {
                    app(ExpenseAccountingService::class)->reverseExpense($expense);
                } catch (\Throwable $e) {
                    Log::warning('Expense ledger reversal failed: '.$e->getMessage());
                }
            }

            return $this->accountingRepository->deleteExpense($expense);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('expenses.index')
            ->with('success', 'Expense deleted successfully!');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Expense deleted successfully.']);
    }
}
