<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Providers;

use App\Modules\Accounting\Actions\CreateExpenseAction;
use App\Modules\Accounting\Actions\CreateLedgerAccountAction;
use App\Modules\Accounting\Actions\DeleteExpenseAction;
use App\Modules\Accounting\Actions\DeleteLedgerAccountAction;
use App\Modules\Accounting\Actions\GetBalanceSheetAction;
use App\Modules\Accounting\Actions\GetCashFlowAction;
use App\Modules\Accounting\Actions\GetExpenseAction;
use App\Modules\Accounting\Actions\GetFinancialReportAction;
use App\Modules\Accounting\Actions\GetIncomeStatementAction;
use App\Modules\Accounting\Actions\GetLedgerStatementAction;
use App\Modules\Accounting\Actions\GetOutstandingReportAction;
use App\Modules\Accounting\Actions\GetTrialBalanceAction;
use App\Modules\Accounting\Actions\ListLedgerAccountsAction;
use App\Modules\Accounting\Actions\PostVoucherAction;
use App\Modules\Accounting\Actions\ReverseVoucherAction;
use App\Modules\Accounting\Actions\SearchExpensesAction;
use App\Modules\Accounting\Actions\UpdateExpenseAction;
use App\Modules\Accounting\Actions\UpdateLedgerAccountAction;
use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Policies\ExpensePolicy;
use App\Modules\Accounting\Policies\LedgerAccountPolicy;
use App\Modules\Accounting\Policies\VoucherPolicy;
use App\Modules\Accounting\Repositories\AccountingRepository;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AccountingServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    public function register(): void
    {
        $this->app->bind(AccountingRepositoryInterface::class, AccountingRepository::class);

        $this->app->singleton(CreateExpenseAction::class);
        $this->app->singleton(UpdateExpenseAction::class);
        $this->app->singleton(DeleteExpenseAction::class);
        $this->app->singleton(GetExpenseAction::class);
        $this->app->singleton(SearchExpensesAction::class);

        $this->app->singleton(CreateLedgerAccountAction::class);
        $this->app->singleton(UpdateLedgerAccountAction::class);
        $this->app->singleton(DeleteLedgerAccountAction::class);
        $this->app->singleton(ListLedgerAccountsAction::class);
        $this->app->singleton(GetFinancialReportAction::class);
        $this->app->singleton(GetLedgerStatementAction::class);
        $this->app->singleton(GetTrialBalanceAction::class);
        $this->app->singleton(GetIncomeStatementAction::class);
        $this->app->singleton(GetBalanceSheetAction::class);
        $this->app->singleton(GetCashFlowAction::class);
        $this->app->singleton(GetOutstandingReportAction::class);
        $this->app->singleton(PostVoucherAction::class);
        $this->app->singleton(ReverseVoucherAction::class);
    }

    public function boot(): void
    {
        Gate::policy(LedgerAccount::class, LedgerAccountPolicy::class);
        Gate::policy(Voucher::class, VoucherPolicy::class);
        Gate::policy(Expense::class, ExpensePolicy::class);

        $this->loadModularRoutes();
    }
}
