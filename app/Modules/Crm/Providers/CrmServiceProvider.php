<?php

declare(strict_types=1);

namespace App\Modules\Crm\Providers;

use App\Modules\Crm\Actions\AddStoreCreditAction;
use App\Modules\Crm\Actions\AdjustLoyaltyPointsAction;
use App\Modules\Crm\Actions\CreateCustomerAction;
use App\Modules\Crm\Actions\DeleteCustomerAction;
use App\Modules\Crm\Actions\GetCustomerAction;
use App\Modules\Crm\Actions\GetLoyaltyHistoryAction;
use App\Modules\Crm\Actions\PayCustomerDueAction;
use App\Modules\Crm\Actions\SearchCustomersAction;
use App\Modules\Crm\Actions\SendCustomerDueNotificationAction;
use App\Modules\Crm\Actions\UpdateCustomerAction;
use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Repositories\CrmRepository;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Support\ServiceProvider;

class CrmServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    public function register(): void
    {
        $this->app->bind(CrmRepositoryInterface::class, CrmRepository::class);

        $this->app->singleton(CreateCustomerAction::class);
        $this->app->singleton(UpdateCustomerAction::class);
        $this->app->singleton(DeleteCustomerAction::class);
        $this->app->singleton(GetCustomerAction::class);
        $this->app->singleton(SearchCustomersAction::class);
        $this->app->singleton(GetLoyaltyHistoryAction::class);
        $this->app->singleton(AdjustLoyaltyPointsAction::class);
        $this->app->singleton(AddStoreCreditAction::class);
        $this->app->singleton(PayCustomerDueAction::class);
        $this->app->singleton(SendCustomerDueNotificationAction::class);
    }

    public function boot(): void
    {
        $this->loadModularRoutes();
    }
}
