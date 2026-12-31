<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\Warehouse;
use App\Ship\Abstracts\Actions\Action;

class DeleteWarehouseAction extends Action
{
    public function __construct(
        protected InventoryRepositoryInterface $inventoryRepository,
    ) {}

    public function run(Warehouse $warehouse): bool
    {
        return $this->transaction(function () use ($warehouse) {
            return $this->inventoryRepository->deleteWarehouse($warehouse);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('warehouses.index')
            ->with('success', 'Warehouse deleted successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Warehouse deleted successfully.']);
    }
}
