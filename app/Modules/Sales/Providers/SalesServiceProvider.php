<?php

declare(strict_types=1);

namespace App\Modules\Sales\Providers;

use App\Modules\Sales\Actions\ApproveSalesReturnAction;
use App\Modules\Sales\Actions\CancelSalesOrderAction;
use App\Modules\Sales\Actions\CancelSalesReturnAction;
use App\Modules\Sales\Actions\CreateSalesOrderAction;
use App\Modules\Sales\Actions\DeleteSalesOrderAction;
use App\Modules\Sales\Actions\ExchangeSalesReturnAction;
use App\Modules\Sales\Actions\GetPosInitialDataAction;
use App\Modules\Sales\Actions\GetSalesOrderAction;
use App\Modules\Sales\Actions\PosCheckoutAction;
use App\Modules\Sales\Actions\ProcessSalesPaymentAction;
use App\Modules\Sales\Actions\ProcessSalesRefundAction;
use App\Modules\Sales\Actions\ProcessSalesReturnAction;
use App\Modules\Sales\Actions\QcSalesReturnAction;
use App\Modules\Sales\Actions\QuickCreatePosCustomerAction;
use App\Modules\Sales\Actions\ReceiveSalesReturnAction;
use App\Modules\Sales\Actions\RefreshPosStockAction;
use App\Modules\Sales\Actions\RefundSalesReturnAction;
use App\Modules\Sales\Actions\SearchSalesOrdersAction;
use App\Modules\Sales\Actions\UpdateSalesOrderAction;
use App\Modules\Sales\Actions\VoidSaleAction;
use App\Modules\Sales\Contracts\PosRepositoryInterface;
use App\Modules\Sales\Contracts\PosServiceInterface;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Events\PaymentReceivedEvent;
use App\Modules\Sales\Events\SaleCompletedEvent;
use App\Modules\Sales\Listeners\ArchiveInvoiceOnSaleCompletedListener;
use App\Modules\Sales\Listeners\SendPaymentNotificationListener;
use App\Modules\Sales\Listeners\SendSaleNotificationListener;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Policies\SalesReturnPolicy;
use App\Modules\Sales\Repositories\PosRepository;
use App\Modules\Sales\Repositories\SalesRepository;
use App\Modules\Sales\Services\PosService;
use App\Modules\Sales\Services\SalesReturnService;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class SalesServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    public function register(): void
    {
        $this->app->bind(SalesRepositoryInterface::class, SalesRepository::class);
        $this->app->bind(PosRepositoryInterface::class, PosRepository::class);

        $this->app->singleton(SalesReturnService::class);

        $this->app->singleton(CreateSalesOrderAction::class);
        $this->app->singleton(UpdateSalesOrderAction::class);
        $this->app->singleton(DeleteSalesOrderAction::class);
        $this->app->singleton(GetSalesOrderAction::class);
        $this->app->singleton(SearchSalesOrdersAction::class);
        $this->app->singleton(CancelSalesOrderAction::class);
        $this->app->singleton(ProcessSalesReturnAction::class);
        $this->app->singleton(ApproveSalesReturnAction::class);
        $this->app->singleton(ReceiveSalesReturnAction::class);
        $this->app->singleton(QcSalesReturnAction::class);
        $this->app->singleton(RefundSalesReturnAction::class);
        $this->app->singleton(CancelSalesReturnAction::class);
        $this->app->singleton(ExchangeSalesReturnAction::class);
        $this->app->singleton(VoidSaleAction::class);
        $this->app->singleton(ProcessSalesPaymentAction::class);
        $this->app->singleton(ProcessSalesRefundAction::class);

        // POS Modular Actions
        $this->app->singleton(GetPosInitialDataAction::class);
        $this->app->singleton(RefreshPosStockAction::class);
        $this->app->singleton(QuickCreatePosCustomerAction::class);
        $this->app->singleton(PosCheckoutAction::class);

        // POS Service binding
        $this->app->bind(PosServiceInterface::class, PosService::class);
        $this->app->singleton(PosService::class);
    }

    public function boot(): void
    {
        Gate::policy(SalesReturn::class, SalesReturnPolicy::class);

        Event::listen(
            SaleCompletedEvent::class,
            SendSaleNotificationListener::class,
        );

        Event::listen(
            SaleCompletedEvent::class,
            ArchiveInvoiceOnSaleCompletedListener::class,
        );

        Event::listen(
            PaymentReceivedEvent::class,
            SendPaymentNotificationListener::class,
        );

        $this->loadModularRoutes();
    }
}
