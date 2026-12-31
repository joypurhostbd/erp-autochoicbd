<?php

declare(strict_types=1);

use App\Modules\Accounting\Actions\CreateExpenseAction;
use App\Modules\Accounting\Actions\CreateLedgerAccountAction;
use App\Modules\Accounting\Actions\DeleteExpenseAction;
use App\Modules\Accounting\Actions\DeleteLedgerAccountAction;
use App\Modules\Accounting\Actions\GetExpenseAction;
use App\Modules\Accounting\Actions\GetFinancialReportAction;
use App\Modules\Accounting\Actions\ListLedgerAccountsAction;
use App\Modules\Accounting\Actions\PostVoucherAction;
use App\Modules\Accounting\Actions\ReverseVoucherAction;
use App\Modules\Accounting\Actions\SearchExpensesAction;
use App\Modules\Accounting\Actions\UpdateExpenseAction;
use App\Modules\Accounting\Actions\UpdateLedgerAccountAction;
use App\Modules\Accounting\UI\WEB\Controllers\AccountingReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/accounting/report', GetFinancialReportAction::class);

    // Reporting routes
    Route::get('/accounting/reports/ledger-statement', [AccountingReportController::class, 'ledgerStatement']);
    Route::get('/accounting/reports/trial-balance', [AccountingReportController::class, 'trialBalance']);
    Route::get('/accounting/reports/income-statement', [AccountingReportController::class, 'incomeStatement']);
    Route::get('/accounting/reports/balance-sheet', [AccountingReportController::class, 'balanceSheet']);
    Route::get('/accounting/reports/cash-flow', [AccountingReportController::class, 'cashFlow']);
    Route::get('/accounting/reports/outstanding', [AccountingReportController::class, 'outstanding']);

    // Voucher routes
    Route::post('/accounting/vouchers', PostVoucherAction::class);
    Route::post('/accounting/vouchers/{voucher}/reverse', ReverseVoucherAction::class);

    Route::get('/accounting/expenses', SearchExpensesAction::class);
    Route::get('/accounting/expenses/{expense}', GetExpenseAction::class);
    Route::post('/accounting/expenses', CreateExpenseAction::class);
    Route::put('/accounting/expenses/{expense}', UpdateExpenseAction::class);
    Route::delete('/accounting/expenses/{expense}', DeleteExpenseAction::class);

    Route::get('/accounting/accounts', ListLedgerAccountsAction::class);
    Route::post('/accounting/accounts', CreateLedgerAccountAction::class);
    Route::put('/accounting/accounts/{account}', UpdateLedgerAccountAction::class);
    Route::delete('/accounting/accounts/{account}', DeleteLedgerAccountAction::class);
});
