<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Dtos\AdjustStockDto;
use App\Modules\Inventory\Events\StockAdjustedEvent;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Product;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class AdjustStockAction extends Action
{
    public function __construct(
        protected InventoryRepositoryInterface $inventoryRepository,
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(AdjustStockDto $dto): StockLedger
    {
        return $this->transaction(function () use ($dto) {
            $product = $this->productRepository->findById($dto->product_id);
            if (! $product) {
                throw new InvalidArgumentException("Product with ID {$dto->product_id} not found.");
            }

            $currentStock = (float) ($product->stock_quantity ?? 0);
            $newQuantity = $currentStock + (float) $dto->quantity;
            $unitCost = (float) ($dto->unit_cost ?? $product->cost_price ?? 0);

            // Create StockLedger entry via InventoryRepository
            $ledger = $this->inventoryRepository->recordStockMovement([
                'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                'product_id' => $dto->product_id,
                'batch_id' => $dto->batch_id,
                'warehouse_id' => $dto->warehouse_id,
                'transaction_type' => $dto->transaction_type ?? StockLedger::TYPE_ADJUSTMENT,
                'quantity' => (float) $dto->quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $unitCost * abs((float) $dto->quantity),
                'balance_quantity' => $newQuantity,
                'balance_cost' => $newQuantity * $unitCost,
                'transaction_date' => now(),
                'notes' => $dto->notes,
                'created_by' => Auth::id(),
            ]);

            // Update product stock_quantity via ProductRepository
            $this->productRepository->update($product, [
                'stock_quantity' => $newQuantity,
            ]);

            if ($dto->warehouse_id) {
                $warehouse = $this->inventoryRepository->findWarehouseById($dto->warehouse_id);
                if ($warehouse) {
                    event(new StockAdjustedEvent($product, $warehouse, (float) $dto->quantity, (string) ($dto->transaction_type ?? 'adjustment')));
                }
            }

            return $ledger;
        });
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'numeric'],
            'warehouse_id' => ['nullable', 'integer'],
            'batch_id' => ['nullable', 'integer'],
            'transaction_type' => ['nullable', 'string', 'in:in,out,adjustment'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function htmlResponse($ledger = null)
    {
        return redirect()
            ->route('inventory.ledger')
            ->with('success', 'Stock adjusted successfully.');
    }

    public function jsonResponse($ledger = null, $status = 201)
    {
        return response()->json([
            'message' => 'Stock adjusted successfully.',
            'data' => $ledger->loadMissing(['product', 'warehouse']),
        ], $status);
    }
}
