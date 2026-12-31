<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Inventory\Services\StockService;
use App\Modules\Sales\Contracts\PosRepositoryInterface;
use App\Modules\Sales\Dtos\RefreshPosStockDto;
use App\Ship\Abstracts\Actions\Action;

class RefreshPosStockAction extends Action
{
    public function __construct(
        protected StockService $stockService,
        protected PosRepositoryInterface $posRepository,
    ) {}

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function run(RefreshPosStockDto $dto): array
    {
        $lookups = $this->posRepository->getPosProductsForWarehouse($dto->warehouseId);
        $warehouse = $lookups['warehouse'];
        $products = $lookups['products'];

        if (! $warehouse) {
            return [
                'success' => false,
                'message' => 'No active warehouse found',
                'status_code' => 400,
            ];
        }

        $productStocks = $products->map(function ($product) use ($warehouse) {
            $stockQuantity = 0;
            if ($product->isVariable()) {
                foreach ($product->variants as $variant) {
                    $stockQuantity += $this->stockService->getVariantQuantityAvailableAtWarehouse($variant, $warehouse);
                }
            } elseif ($product->isComposite() || $product->track_inventory) {
                $stockQuantity = $this->stockService->getAvailableQuantityForSale($product, $warehouse);
            } else {
                $stockQuantity = $product->stock_quantity ?? 0;
            }

            return [
                'id' => $product->id,
                'stock_quantity' => (float) $stockQuantity,
            ];
        });

        return [
            'success' => true,
            'data' => $productStocks->values()->all(),
            'warehouse_id' => $warehouse->id,
            'warehouse_name' => $warehouse->name,
            'status_code' => 200,
        ];
    }
}
