<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

class GetLowStockAlertsAction extends Action
{
    public function __construct(
        protected InventoryRepositoryInterface $inventoryRepository,
    ) {}

    public function run(): Collection
    {
        return $this->inventoryRepository->getLowStockProducts();
    }

    public function htmlResponse($products = null)
    {
        return view('batches.expiring', compact('products'));
    }

    public function jsonResponse($products = null, $status = 200)
    {
        return response()->json([
            'count' => $products->count(),
            'data' => $products,
        ]);
    }
}
