<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\UpdateExpenseDto;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Services\ExpenseAccountingService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Log;

class UpdateExpenseAction extends Action
{
    public function __construct(protected AccountingRepositoryInterface $accountingRepository) {}

    public function run(Expense $expense, UpdateExpenseDto $dto): Expense
    {
        return $this->transaction(function () use ($expense, $dto) {
            $data = $dto->onlyChanged();

            if (request()->hasFile('attachment')) {
                $data['attachment'] = request()->file('attachment')->store('expenses', 'public');
            }

            if (isset($data['payment_status'])) {
                $amount = (float) ($data['amount'] ?? $expense->amount);
                if ($data['payment_status'] === 'due') {
                    $data['paid_amount'] = 0.00;
                    $data['due_amount'] = $amount;
                } else {
                    $data['paid_amount'] = $amount;
                    $data['due_amount'] = 0.00;
                }
            } elseif (isset($data['amount'])) {
                if ($expense->payment_status === 'due') {
                    $data['due_amount'] = (float) $data['amount'];
                } else {
                    $data['paid_amount'] = (float) $data['amount'];
                }
            }

            $expense = $this->accountingRepository->updateExpense($expense, $data);

            if (class_exists(ExpenseAccountingService::class)) {
                try {
                    $service = app(ExpenseAccountingService::class);
                    // Reverse the old voucher
                    $service->reverseExpense($expense);
                    // Post the updated voucher if not due
                    if ($expense->payment_status !== 'due') {
                        $service->postExpense($expense);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Expense ledger update failed: '.$e->getMessage());
                }
            }

            return $expense;
        });
    }

    public function rules(): array
    {
        return [
            'expense_title' => ['sometimes', 'string', 'max:255'],
            'amount' => ['nullable', 'numeric', 'gt:0'],
            'category' => ['nullable', 'string', 'max:100'],
            'warehouse_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'expense_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'bank_id' => ['nullable', 'integer'],
            'payment_account_id' => ['nullable', 'integer'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'payment_status' => ['nullable', 'string', 'in:paid,due'],
            'details' => ['nullable', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    public function htmlResponse($expense = null)
    {
        return redirect()
            ->route('expenses.show', $expense->id)
            ->with('success', 'Expense updated successfully!');
    }

    public function jsonResponse($expense = null, $status = 200)
    {
        return response()->json([
            'message' => 'Expense updated successfully.',
            'data' => $expense->loadMissing(['warehouse', 'user']),
        ]);
    }
}
