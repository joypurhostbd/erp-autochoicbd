<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Services\CompositeStockService;
use App\Modules\Product\Models\Product;
use App\Ship\Abstracts\Actions\Action;

/**
 * Read-only Action that wraps the legacy CompositeStockService for querying
 * available bundle quantities for composite products.
 */
class GetCompositeStockAction extends Action
{
    public function __construct(
        protected CompositeStockService $compositeStockService,
        protected InventoryRepositoryInterface $inventoryRepository,
    ) {}

    public function run(Product $product, ?int $warehouse_id = null): array
    {
        if (! $product->isComposite()) {
            return [
                'product' => $product,
                'is_composite' => false,
                'available_bundles' => 0,
            ];
        }

        $warehouse = $warehouse_id ? $this->inventoryRepository->findWarehouseById($warehouse_id) : null;
        $availableBundles = 0;

        if ($warehouse) {
            $availableBundles = $this->compositeStockService->getAvailableBundleQuantity($product, $warehouse);
        }

        return [
            'product' => $product,
            'is_composite' => true,
            'warehouse_id' => $warehouse_id,
            'available_bundles' => $availableBundles,
            'display_name' => $this->compositeStockService->bundleDisplayName($product),
        ];
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
        ];
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json([
            'data' => $data,
        ], $status);
    }
}
