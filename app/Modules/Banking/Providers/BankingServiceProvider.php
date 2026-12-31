<?php

declare(strict_types=1);

namespace App\Modules\Banking\Providers;

use App\Modules\Banking\Actions\CreateBankAction;
use App\Modules\Banking\Actions\DeleteBankAction;
use App\Modules\Banking\Actions\GetBankAction;
use App\Modules\Banking\Actions\ListBanksAction;
use App\Modules\Banking\Actions\ListBankTransfersAction;
use App\Modules\Banking\Actions\ListCashMovementsAction;
use App\Modules\Banking\Actions\RecordCashMovementAction;
use App\Modules\Banking\Actions\TransferFundsAction;
use App\Modules\Banking\Actions\UpdateBankAction;
use App\Modules\Banking\Commands\SyncBankingToGlCommand;
use App\Modules\Banking\Contracts\BankingRepositoryInterface;
use App\Modules\Banking\Contracts\LoanRepositoryInterface;
use App\Modules\Banking\Models\Bank;
use App\Modules\Banking\Policies\BankPolicy;
use App\Modules\Banking\Repositories\BankingRepository;
use App\Modules\Banking\Repositories\LoanRepository;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class BankingServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    public function register(): void
    {
        $this->app->bind(BankingRepositoryInterface::class, BankingRepository::class);
        $this->app->bind(LoanRepositoryInterface::class, LoanRepository::class);

        $this->app->singleton(CreateBankAction::class);
        $this->app->singleton(UpdateBankAction::class);
        $this->app->singleton(DeleteBankAction::class);
        $this->app->singleton(GetBankAction::class);
        $this->app->singleton(ListBanksAction::class);

        $this->app->singleton(TransferFundsAction::class);
        $this->app->singleton(ListBankTransfersAction::class);

        $this->app->singleton(RecordCashMovementAction::class);
        $this->app->singleton(ListCashMovementsAction::class);
    }

    public function boot(): void
    {
        Gate::policy(Bank::class, BankPolicy::class);

        $this->loadModularRoutes();

        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncBankingToGlCommand::class,
            ]);
        }
    }
}
