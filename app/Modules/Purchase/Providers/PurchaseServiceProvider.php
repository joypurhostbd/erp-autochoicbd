<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Providers;

use App\Modules\Purchase\Actions\ApprovePurchaseOrderAction;
use App\Modules\Purchase\Actions\CreatePurchaseOrderAction;
use App\Modules\Purchase\Actions\CreateSupplierAction;
use App\Modules\Purchase\Actions\DeletePurchaseOrderAction;
use App\Modules\Purchase\Actions\DeleteSupplierAction;
use App\Modules\Purchase\Actions\GetPurchaseOrderAction;
use App\Modules\Purchase\Actions\ListSuppliersAction;
use App\Modules\Purchase\Actions\ProcessPurchaseReturnAction;
use App\Modules\Purchase\Actions\ReceivePurchaseOrderAction;
use App\Modules\Purchase\Actions\RecordPurchasePaymentAction;
use App\Modules\Purchase\Actions\RecordPurchaseRefundAction;
use App\Modules\Purchase\Actions\SearchPurchaseOrdersAction;
use App\Modules\Purchase\Actions\UpdatePurchaseOrderAction;
use App\Modules\Purchase\Actions\UpdateSupplierAction;
use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Repositories\PurchaseRepository;
use App\Modules\Purchase\Services\PurchasePricingCalculator;
use App\Modules\Purchase\Services\PurchaseReceiveService;
use App\Modules\Purchase\Services\PurchaseReturnService;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Support\ServiceProvider;

class PurchaseServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    public function register(): void
    {
        $this->app->bind(PurchaseRepositoryInterface::class, PurchaseRepository::class);

        $this->app->singleton(CreatePurchaseOrderAction::class);
        $this->app->singleton(UpdatePurchaseOrderAction::class);
        $this->app->singleton(DeletePurchaseOrderAction::class);
        $this->app->singleton(GetPurchaseOrderAction::class);
        $this->app->singleton(SearchPurchaseOrdersAction::class);
        $this->app->singleton(ReceivePurchaseOrderAction::class);
        $this->app->singleton(ApprovePurchaseOrderAction::class);
        $this->app->singleton(ProcessPurchaseReturnAction::class);
        $this->app->singleton(RecordPurchasePaymentAction::class);
        $this->app->singleton(RecordPurchaseRefundAction::class);

        $this->app->singleton(CreateSupplierAction::class);
        $this->app->singleton(UpdateSupplierAction::class);
        $this->app->singleton(DeleteSupplierAction::class);
        $this->app->singleton(ListSuppliersAction::class);

        $this->app->singleton(PurchasePricingCalculator::class);
        $this->app->singleton(PurchaseReturnService::class);
        $this->app->singleton(PurchaseReceiveService::class);
    }

    public function boot(): void
    {
        $this->loadModularRoutes();
    }
}
