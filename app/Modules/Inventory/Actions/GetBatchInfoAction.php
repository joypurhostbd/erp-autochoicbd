<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Product\Models\Product;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Read-only Action that wraps the legacy BatchService for querying
 * batch information (expiring, expired, available batches for a product).
 */
class GetBatchInfoAction extends Action
{
    public function __construct(
        protected BatchService $batchService,
        protected InventoryRepositoryInterface $inventoryRepository,
    ) {}

    public function run(Request $request): array
    {
        $productId = $request->input('product_id');
        $warehouseId = $request->input('warehouse_id');
        $type = $request->input('type', 'available'); // available, expiring, expired

        $product = $this->inventoryRepository->findProductById($productId);
        if (! $product) {
            throw new RuntimeException('Product not found');
        }

        $warehouse = $warehouseId ? $this->inventoryRepository->findWarehouseById($warehouseId) : null;

        switch ($type) {
            case 'expiring':
                $days = (int) $request->input('days', 30);
                $batches = $this->batchService->getExpiringSoon($days, $warehouseId);
                break;

            case 'expired':
                $batches = $this->batchService->getExpired($warehouseId);
                break;

            case 'available':
            default:
                if ($warehouse) {
                    $batches = $this->batchService->getAvailableBatches($product, $warehouse, 0);
                } else {
                    $batches = $product->batches()->where('quantity', '>', 0)->get();
                }
                break;
        }

        return [
            'product' => $product,
            'batches' => $batches,
            'type' => $type,
        ];
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'type' => ['nullable', 'string', 'in:available,expiring,expired'],
            'days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ];
    }

    public function htmlResponse($data = null)
    {
        return view('inventory::batches.index', $data ?? []);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json([
            'data' => $data,
        ], $status);
    }
}
