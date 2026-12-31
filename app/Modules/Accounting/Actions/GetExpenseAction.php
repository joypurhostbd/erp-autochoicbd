<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Models\Expense;
use App\Ship\Abstracts\Actions\Action;

class GetExpenseAction extends Action
{
    public function run(Expense $expense): Expense
    {
        return $expense->loadMissing([
            'warehouse',
            'user',
            'creator',
            'bank',
            'paymentAccount',
            'categoryModel.ledgerAccount',
            'voucher.entries.ledgerAccount',
        ]);
    }

    public function htmlResponse($expense = null)
    {
        return view('accounting.expenses.show', compact('expense'));
    }

    public function jsonResponse($expense = null, $status = 200)
    {
        return response()->json(['data' => $expense]);
    }
}
