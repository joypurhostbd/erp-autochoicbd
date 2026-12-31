<?php

namespace App\Modules\Inventory\UI\API\Controllers;

use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StockLedgerController extends BaseController
{
    protected $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

    /**
     * Display a listing of stock ledger entries.
     */
    public function index(Request $request)
    {
        $query = StockLedger::with(['product', 'warehouse'])
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->transaction_type, fn ($q, $type) => $q->where('transaction_type', $type))
            ->when($request->date_from, fn ($q, $date) => $q->where('transaction_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->where('transaction_date', '<=', $date))
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->per_page) {
            $ledgers = $query->paginate($request->per_page);

            return $this->sendPaginatedResponse($ledgers, 'Stock ledger entries retrieved successfully');
        }

        $ledgers = $query->limit(100)->get();

        return $this->sendResponse($ledgers, 'Stock ledger entries retrieved successfully');
    }

    /**
     * Get current stock for a product in a warehouse.
     */
    public function getCurrentStock(Request $request)
    {
        try {
            $validated = $request->validate([
                'product_id' => 'required|exists:products,id',
                'warehouse_id' => 'required|exists:warehouses,id',
            ]);

            $product = Product::findOrFail($validated['product_id']);
            $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

            $currentStock = $this->stockService->getCurrentStock($product, $warehouse);

            return $this->sendResponse([
                'current_stock' => $currentStock,
            ], 'Current stock retrieved successfully');
        } catch (ValidationException $e) {
            return $this->sendError('Validation failed', $e->errors(), 422);
        } catch (\Exception $e) {
            return $this->sendError('Failed to retrieve current stock: '.$e->getMessage(), [], 500);
        }
    }

    /**
     * Get stock report for a product in a warehouse.
     */
    public function stockReport(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'required|exists:warehouses,id',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

        $currentStock = $this->stockService->getCurrentStock($product, $warehouse);
        $averageCost = $this->stockService->getUnitCostForQuantity($product, $warehouse, 1);

        // Get recent transactions
        $transactions = StockLedger::where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(20)
            ->get();

        return $this->sendResponse([
            'product' => $product,
            'warehouse' => $warehouse,
            'current_stock' => $currentStock,
            'average_cost' => $averageCost,
            'recent_transactions' => $transactions,
        ], 'Stock report retrieved successfully');
    }

    /**
     * Create stock adjustment.
     */
    public function adjust(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'quantity' => 'required|numeric',
            'unit_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

        // Calculate unit cost if not provided (respect product's inventory method)
        if (empty($validated['unit_cost']) || (float) $validated['unit_cost'] <= 0) {
            $qty = abs((float) $validated['quantity']);
            $validated['unit_cost'] = $this->stockService->getUnitCostForQuantity($product, $warehouse, $qty > 0 ? $qty : 1);
        }

        // Create adjustment transaction through authoritative stock service
        $stockLedger = $this->stockService->recordTransaction(
            $product,
            $warehouse,
            StockLedger::TYPE_ADJUSTMENT,
            $validated['quantity'],
            $validated['unit_cost'],
            null,
            null,
            $validated['notes'] ?? 'Stock adjustment',
            auth()->id()
        );

        return $this->sendResponse(
            $stockLedger->load(['product', 'warehouse']),
            'Stock adjustment recorded successfully',
            201
        );
    }
}
