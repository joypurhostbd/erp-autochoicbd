<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Providers;

use App\Modules\Inventory\Actions\AdjustStockAction;
use App\Modules\Inventory\Actions\CreateWarehouseAction;
use App\Modules\Inventory\Actions\DeleteWarehouseAction;
use App\Modules\Inventory\Actions\GetBatchInfoAction;
use App\Modules\Inventory\Actions\GetCompositeStockAction;
use App\Modules\Inventory\Actions\GetLowStockAlertsAction;
use App\Modules\Inventory\Actions\GetStockLedgerAction;
use App\Modules\Inventory\Actions\ListWarehousesAction;
use App\Modules\Inventory\Actions\ProcessStockAdjustmentAction;
use App\Modules\Inventory\Actions\ReverseStockAdjustmentAction;
use App\Modules\Inventory\Actions\TransferStockAction;
use App\Modules\Inventory\Actions\UpdateWarehouseAction;
use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Policies\StockPolicy;
use App\Modules\Inventory\Policies\WarehousePolicy;
use App\Modules\Inventory\Repositories\InventoryRepository;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class InventoryServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    public function register(): void
    {
        $this->app->bind(InventoryRepositoryInterface::class, InventoryRepository::class);

        $this->app->singleton(AdjustStockAction::class);
        $this->app->singleton(ProcessStockAdjustmentAction::class);
        $this->app->singleton(ReverseStockAdjustmentAction::class);
        $this->app->singleton(TransferStockAction::class);
        $this->app->singleton(GetStockLedgerAction::class);
        $this->app->singleton(GetLowStockAlertsAction::class);
        $this->app->singleton(GetBatchInfoAction::class);
        $this->app->singleton(GetCompositeStockAction::class);

        $this->app->singleton(CreateWarehouseAction::class);
        $this->app->singleton(UpdateWarehouseAction::class);
        $this->app->singleton(DeleteWarehouseAction::class);
        $this->app->singleton(ListWarehousesAction::class);
    }

    public function boot(): void
    {
        Gate::policy(Warehouse::class, WarehousePolicy::class);
        Gate::policy(StockLedger::class, StockPolicy::class);

        $this->loadModularRoutes();
    }
}
