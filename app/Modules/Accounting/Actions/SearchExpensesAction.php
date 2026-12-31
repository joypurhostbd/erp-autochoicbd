<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchExpensesAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(Request $request): LengthAwarePaginator
    {
        return $this->accountingRepository->searchExpenses($request->all(), (int) $request->get('per_page', 20));
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'warehouse_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function htmlResponse($expenses = null)
    {
        $request = request();
        $data = $this->accountingRepository->getExpenseIndexData($request);
        $data['expenses'] = $expenses;

        return view('accounting.expenses.index', $data);
    }

    public function jsonResponse($expenses = null, $status = 200)
    {
        return response()->json($expenses);
    }
}
