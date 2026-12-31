<?php

declare(strict_types=1);

use App\Modules\Accounting\Actions\CreateExpenseAction;
use App\Modules\Accounting\Actions\CreateLedgerAccountAction;
use App\Modules\Accounting\Actions\DeleteExpenseAction;
use App\Modules\Accounting\Actions\DeleteLedgerAccountAction;
use App\Modules\Accounting\Actions\GetExpenseAction;
use App\Modules\Accounting\Actions\GetFinancialReportAction;
use App\Modules\Accounting\Actions\ListLedgerAccountsAction;
use App\Modules\Accounting\Actions\SearchExpensesAction;
use App\Modules\Accounting\Actions\UpdateExpenseAction;
use App\Modules\Accounting\Actions\UpdateLedgerAccountAction;
use App\Modules\Accounting\UI\WEB\Controllers\AccountingReportController;
use App\Modules\Accounting\UI\WEB\Controllers\ExpenseController;
use App\Modules\Accounting\UI\WEB\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;

Route::name('accounting.')->group(function () {
    Route::get('/accounting/report', GetFinancialReportAction::class)
        ->name('report')
        ->middleware('permission:accounting.view');

    Route::prefix('accounting/reports')->name('reports.')->group(function () {
        Route::get('/', [AccountingReportController::class, 'index'])
            ->name('index')
            ->middleware('permission:accounting.view');
        Route::get('/ledger-statement', [AccountingReportController::class, 'ledgerStatement'])
            ->name('ledger-statement')
            ->middleware('permission:accounting.view');
        Route::get('/ledger-statement/pdf', [AccountingReportController::class, 'exportLedgerStatementPdf'])
            ->name('ledger-statement.pdf')
            ->middleware('permission:accounting.view');
        Route::get('/ledger-statement/csv', [AccountingReportController::class, 'exportLedgerStatementCsv'])
            ->name('ledger-statement.csv')
            ->middleware('permission:accounting.view');
        Route::get('/trial-balance', [AccountingReportController::class, 'trialBalance'])
            ->name('trial-balance')
            ->middleware('permission:accounting.view');
        Route::get('/trial-balance/pdf', [AccountingReportController::class, 'exportTrialBalancePdf'])
            ->name('trial-balance.pdf')
            ->middleware('permission:accounting.view');
        Route::get('/trial-balance/csv', [AccountingReportController::class, 'exportTrialBalanceCsv'])
            ->name('trial-balance.csv')
            ->middleware('permission:accounting.view');
        Route::get('/income-statement', [AccountingReportController::class, 'incomeStatement'])
            ->name('income-statement')
            ->middleware('permission:accounting.view');
        Route::get('/income-statement/pdf', [AccountingReportController::class, 'exportIncomeStatementPdf'])
            ->name('income-statement.pdf')
            ->middleware('permission:accounting.view');
        Route::get('/balance-sheet', [AccountingReportController::class, 'balanceSheet'])
            ->name('balance-sheet')
            ->middleware('permission:accounting.view');
        Route::get('/balance-sheet/pdf', [AccountingReportController::class, 'exportBalanceSheetPdf'])
            ->name('balance-sheet.pdf')
            ->middleware('permission:accounting.view');
        Route::get('/balance-sheet/csv', [AccountingReportController::class, 'exportBalanceSheetCsv'])
            ->name('balance-sheet.csv')
            ->middleware('permission:accounting.view');
        Route::get('/cash-flow', [AccountingReportController::class, 'cashFlow'])
            ->name('cash-flow')
            ->middleware('permission:accounting.view');
        Route::get('/cash-flow/pdf', [AccountingReportController::class, 'exportCashFlowPdf'])
            ->name('cash-flow.pdf')
            ->middleware('permission:accounting.view');
        Route::get('/cash-flow/csv', [AccountingReportController::class, 'exportCashFlowCsv'])
            ->name('cash-flow.csv')
            ->middleware('permission:accounting.view');
        Route::get('/outstanding', [AccountingReportController::class, 'outstanding'])
            ->name('outstanding')
            ->middleware('permission:accounting.view');
        Route::get('/outstanding/pdf', [AccountingReportController::class, 'exportOutstandingPdf'])
            ->name('outstanding.pdf')
            ->middleware('permission:accounting.view');
        Route::get('/outstanding/csv', [AccountingReportController::class, 'exportOutstandingCsv'])
            ->name('outstanding.csv')
            ->middleware('permission:accounting.view');
    });

    Route::name('vouchers.')->group(function () {
        Route::get('/accounting/vouchers', [VoucherController::class, 'index'])
            ->name('index')
            ->middleware('permission:accounting.view');

        Route::get('/accounting/vouchers/create', [VoucherController::class, 'create'])
            ->name('create')
            ->middleware('permission:accounting.create');

        Route::post('/accounting/vouchers', [VoucherController::class, 'store'])
            ->name('store')
            ->middleware('permission:accounting.post');

        Route::get('/accounting/vouchers/{voucher}', [VoucherController::class, 'show'])
            ->name('show')
            ->middleware('permission:accounting.view');

        Route::post('/accounting/vouchers/{voucher}/post', [VoucherController::class, 'post'])
            ->name('post')
            ->middleware('permission:accounting.post');

        Route::post('/accounting/vouchers/{voucher}/reverse', [VoucherController::class, 'reverse'])
            ->name('reverse')
            ->middleware('permission:accounting.post');

        Route::post('/accounting/vouchers/{voucher}/cancel', [VoucherController::class, 'cancel'])
            ->name('cancel')
            ->middleware('permission:accounting.post');
    });

    Route::name('expenses.')->group(function () {
        Route::get('/accounting/expenses', SearchExpensesAction::class)
            ->name('index')
            ->middleware('permission:accounting.view');

        Route::get('/accounting/expenses/create', [ExpenseController::class, 'create'])
            ->name('create')
            ->middleware('permission:accounting.expenses.create');

        Route::post('/accounting/expenses', CreateExpenseAction::class)
            ->name('store')
            ->middleware('permission:accounting.expenses.create');

        Route::get('/accounting/expenses/{expense}', GetExpenseAction::class)
            ->name('show')
            ->middleware('permission:accounting.view');

        Route::get('/accounting/expenses/{expense}/edit', [ExpenseController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:accounting.expenses.edit');

        Route::put('/accounting/expenses/{expense}', UpdateExpenseAction::class)
            ->name('update')
            ->middleware('permission:accounting.expenses.edit');

        Route::delete('/accounting/expenses/{expense}', DeleteExpenseAction::class)
            ->name('destroy')
            ->middleware('permission:accounting.expenses.delete');
    });

    Route::name('accounts.')->group(function () {
        Route::get('/accounting/accounts', ListLedgerAccountsAction::class)
            ->name('index')
            ->middleware('permission:accounting.accounts.view');

        Route::post('/accounting/accounts', CreateLedgerAccountAction::class)
            ->name('store')
            ->middleware('permission:accounting.accounts.create');

        Route::put('/accounting/accounts/{account}', UpdateLedgerAccountAction::class)
            ->name('update')
            ->middleware('permission:accounting.accounts.edit');

        Route::delete('/accounting/accounts/{account}', DeleteLedgerAccountAction::class)
            ->name('destroy')
            ->middleware('permission:accounting.accounts.delete');
    });
});
