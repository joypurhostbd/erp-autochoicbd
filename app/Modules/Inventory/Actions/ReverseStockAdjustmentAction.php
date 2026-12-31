<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class ReverseStockAdjustmentAction extends Action
{
    public function __construct(
        protected StockService $stockService,
        protected InventoryRepositoryInterface $inventoryRepository,
    ) {}

    public function run(int $id): StockLedger
    {
        return $this->transaction(function () use ($id) {
            $adjustment = $this->inventoryRepository->findAdjustmentById($id);
            if (! $adjustment) {
                throw new InvalidArgumentException("Adjustment with ID {$id} not found.");
            }

            $product = $adjustment->product;
            $warehouse = $adjustment->warehouse;

            $reversalQuantity = -$adjustment->quantity;

            $reversal = $this->stockService->recordTransaction(
                $product,
                $warehouse,
                StockLedger::TYPE_ADJUSTMENT,
                $reversalQuantity,
                (float) $adjustment->unit_cost,
                null,
                null,
                'Reversal of adjustment #'.$adjustment->id,
                Auth::id()
            );

            // Update product stock_quantity to match ledger.
            // Reload first: recordTransaction already bumped the row's optimistic
            // version, so the stale in-memory instance must not be updated.
            $currentStock = $this->stockService->getCurrentStock($product, $warehouse);
            $product = $product->fresh();
            $this->inventoryRepository->updateProductStock($product, $currentStock);

            // Delete the original adjustment
            $this->inventoryRepository->deleteStockLedger($adjustment);

            return $reversal;
        });
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer'],
        ];
    }

    public function htmlResponse($result = null)
    {
        return redirect()
            ->route('adjustments.index')
            ->with('success', 'Adjustment reversed successfully!');
    }

    public function jsonResponse($result = null, $status = 200)
    {
        return response()->json([
            'message' => 'Adjustment reversed successfully!',
            'data' => $result,
        ], $status);
    }
}
