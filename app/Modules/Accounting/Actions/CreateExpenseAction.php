<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\CreateExpenseDto;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Services\ExpenseAccountingService;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CreateExpenseAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(CreateExpenseDto $dto): Expense
    {
        if (class_exists(ResourceLimitService::class)) {
            $limitError = ResourceLimitService::getLimitError('expenses');
            if ($limitError) {
                throw new RuntimeException($limitError);
            }
        }

        return $this->transaction(function () use ($dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;
            $expenseNumber = $this->accountingRepository->generateExpenseNumber();

            $attachmentPath = $dto->attachment;
            if (request()->hasFile('attachment')) {
                $attachmentPath = request()->file('attachment')->store('expenses', 'public');
            }

            $paymentMethod = $dto->payment_method ?: 'cash';
            $paymentStatus = $dto->payment_status ?: 'paid';
            $amount = (float) $dto->amount;

            $warehouseId = $dto->warehouse_id
                ?: (class_exists(Warehouse::class) ? Warehouse::resolveDefaultWarehouseId(Auth::id()) : null);

            $data = [
                'tenant_id' => $tenantId,
                'expense_number' => $expenseNumber,
                'expense_title' => $dto->expense_title,
                'expense_date' => $dto->expense_date ?? now(),
                'warehouse_id' => $warehouseId,
                'category' => $dto->category ?? 'general',
                'user_id' => $dto->user_id ?? Auth::id(),
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'bank_id' => $dto->bank_id,
                'payment_account_id' => $dto->payment_account_id,
                'payment_reference' => $dto->payment_reference,
                'payment_status' => $paymentStatus,
                'paid_amount' => $paymentStatus === 'due' ? 0.00 : $amount,
                'due_amount' => $paymentStatus === 'due' ? $amount : 0.00,
                'details' => $dto->details,
                'attachment' => $attachmentPath,
                'created_by' => Auth::id(),
            ];

            $expense = $this->accountingRepository->createExpense($data);

            if (class_exists(ExpenseAccountingService::class) && $paymentStatus !== 'due') {
                try {
                    app(ExpenseAccountingService::class)->postExpense($expense);
                } catch (\Throwable $e) {
                    Log::warning('Expense ledger posting failed: '.$e->getMessage());
                }
            }

            return $expense;
        });
    }

    public function rules(): array
    {
        return [
            'expense_title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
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
            ->with('success', 'Expense created successfully!');
    }

    public function jsonResponse($expense = null, $status = 201)
    {
        return response()->json([
            'message' => 'Expense created successfully.',
            'data' => $expense->loadMissing(['warehouse', 'user']),
        ], $status);
    }
}
