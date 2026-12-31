<?php

declare(strict_types=1);

namespace App\Modules\Hr\Actions;

use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Services\ExpenseAccountingService;
use App\Modules\Hr\Models\Employee;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Route;

class DisburseSalaryAction extends Action
{
    public function __construct(
        protected ExpenseAccountingService $expenseAccountingService
    ) {}

    public function run(Employee $employee, float $amount, string $monthYear, string $paymentMethod = 'cash', ?int $bankId = null, ?string $notes = null): ?Voucher
    {
        return $this->transaction(function () use ($employee, $amount, $monthYear, $paymentMethod, $bankId, $notes) {
            return $this->expenseAccountingService->postHrSalaryPayment(
                $employee,
                $amount,
                $monthYear,
                $paymentMethod,
                $bankId,
                $notes
            );
        });
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'month_year' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
            'payment_method' => ['required', 'string', 'in:cash,bank,bkash,nagad,rocket,petty_cash'],
            'bank_id' => ['nullable', 'required_if:payment_method,bank', 'exists:banks,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function htmlResponse($result = null)
    {
        $redirect = request()->get('return_to')
            ? redirect()->to(request()->get('return_to'))
            : (Route::has('employees.index') ? redirect()->route('employees.index') : redirect()->back());

        return $redirect->with('success', 'Salary disbursed and accounting payment voucher posted successfully.');
    }

    public function jsonResponse($result = null, $status = 200)
    {
        return response()->json([
            'message' => 'Salary disbursed successfully.',
            'voucher' => $result,
        ], $status);
    }
}
