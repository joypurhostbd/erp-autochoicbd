<?php

namespace App\Modules\Purchase\UI\API\Controllers;

use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Services\PurchasePricingCalculator;
use App\Modules\Settings\Models\Setting;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PurchaseOrderController extends BaseController
{
    /**
     * Display a listing of purchase orders.
     */
    public function index(Request $request)
    {
        $query = PurchaseOrder::with(['supplier', 'warehouse', 'items.product'])
            ->when($request->search, function ($q, $search) {
                return $q->where('po_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->date_from, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->orderBy('order_date', 'desc');

        if ($request->per_page) {
            $orders = $query->paginate($request->per_page);

            return $this->sendPaginatedResponse($orders, 'Purchase orders retrieved successfully');
        }

        $orders = $query->get();

        return $this->sendResponse($orders, 'Purchase orders retrieved successfully');
    }

    /**
     * Store a newly created purchase order.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'po_number' => 'nullable|string|unique:purchase_orders,po_number',
            'order_date' => 'required|date',
            'expected_delivery_date' => 'nullable|date',
            'payment_due_date' => 'nullable|date',
            'is_recurring' => 'nullable|boolean',
            'next_renewal_date' => 'nullable|date',
            'status' => ['nullable', Rule::in([
                PurchaseOrder::STATUS_DRAFT,
                PurchaseOrder::STATUS_PENDING,
            ])],
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'discount_rate' => 'nullable|numeric|min:0|max:100',
            'shipping_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'terms' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.variant_id' => 'nullable|integer',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'items.*.profit_margin' => PurchasePricingCalculator::validationRule(),
            'items.*.selling_price' => 'nullable|numeric|min:0',
            'items.*.wholesale_selling_price' => 'nullable|numeric|min:0',
            'items.*.discount_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.notes' => 'nullable|string',
        ]);

        return app('db')->transaction(function () use ($validated) {
            $items = $validated['items'];
            unset($validated['items']);

            $validated['status'] = $validated['status'] ?? PurchaseOrder::STATUS_DRAFT;
            $validated['created_by'] = auth()->id();
            if (! isset($validated['tax_rate'])) {
                $validated['tax_rate'] = (float) Setting::getValue('default_tax_rate', 0);
            }

            $purchaseOrder = PurchaseOrder::query()->create($validated);
            $pricingCalculator = app(PurchasePricingCalculator::class);
            $hasMarginColumn = PurchasePricingCalculator::tableHasProfitMarginColumn('purchase_order_items');

            // Create PO items
            foreach ($items as $item) {
                $unitCost = (float) ($item['unit_cost'] ?? 0);
                $rawSelling = PurchasePricingCalculator::parseNullableFloat($item['selling_price'] ?? null);
                $rawMargin = PurchasePricingCalculator::parseNullableFloat($item['profit_margin'] ?? null);
                $resolved = $pricingCalculator->resolveLinePricing($unitCost, $rawSelling, $rawMargin);

                $item['selling_price'] = $resolved['selling_price'];
                if ($hasMarginColumn) {
                    $item['profit_margin'] = $resolved['profit_margin'];
                } else {
                    unset($item['profit_margin']);
                }

                $purchaseOrder->items()->create($item);
            }

            // Calculate totals
            $purchaseOrder->calculateTotals();

            return $this->sendResponse(
                $purchaseOrder->load(['supplier', 'warehouse', 'items.product']),
                'Purchase order created successfully',
                201
            );
        });
    }

    /**
     * Display the specified purchase order.
     */
    public function show($id)
    {
        $order = PurchaseOrder::with(['supplier', 'warehouse', 'items.product'])->findOrFail($id);

        return $this->sendResponse($order, 'Purchase order retrieved successfully');
    }

    /**
     * Update the specified purchase order.
     */
    public function update(Request $request, $id)
    {
        $purchaseOrder = PurchaseOrder::findOrFail($id);

        // Only allow updates if status is draft or pending
        if (! in_array($purchaseOrder->status, [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_PENDING])) {
            return $this->sendError('Cannot update purchase order with status: '.$purchaseOrder->status, [], 403);
        }

        $validated = $request->validate([
            'supplier_id' => 'sometimes|required|exists:suppliers,id',
            'warehouse_id' => 'sometimes|required|exists:warehouses,id',
            'order_date' => 'sometimes|required|date',
            'expected_delivery_date' => 'nullable|date',
            'payment_due_date' => 'nullable|date',
            'is_recurring' => 'nullable|boolean',
            'next_renewal_date' => 'nullable|date',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'discount_rate' => 'nullable|numeric|min:0|max:100',
            'shipping_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'terms' => 'nullable|string',
        ]);

        $purchaseOrder->update($validated);
        $purchaseOrder->calculateTotals();

        return $this->sendResponse(
            $purchaseOrder->load(['supplier', 'warehouse', 'items.product']),
            'Purchase order updated successfully'
        );
    }

    /**
     * Approve purchase order.
     */
    public function approve($id)
    {
        $purchaseOrder = PurchaseOrder::findOrFail($id);

        if ($purchaseOrder->status !== PurchaseOrder::STATUS_PENDING) {
            return $this->sendError('Only pending purchase orders can be approved', [], 403);
        }

        $purchaseOrder->update([
            'status' => PurchaseOrder::STATUS_APPROVED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return $this->sendResponse(
            $purchaseOrder->load(['supplier', 'warehouse', 'items.product']),
            'Purchase order approved successfully'
        );
    }

    /**
     * Cancel purchase order.
     */
    public function cancel($id)
    {
        $purchaseOrder = PurchaseOrder::findOrFail($id);

        if (in_array($purchaseOrder->status, [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_CANCELLED])) {
            return $this->sendError('Cannot cancel purchase order with status: '.$purchaseOrder->status, [], 403);
        }

        $purchaseOrder->update([
            'status' => PurchaseOrder::STATUS_CANCELLED,
        ]);

        return $this->sendResponse($purchaseOrder, 'Purchase order cancelled successfully');
    }

    /**
     * Remove the specified purchase order.
     */
    public function destroy($id)
    {
        $purchaseOrder = PurchaseOrder::findOrFail($id);

        if ($purchaseOrder->status !== PurchaseOrder::STATUS_DRAFT) {
            return $this->sendError('Only draft purchase orders can be deleted', [], 403);
        }

        $purchaseOrder->delete();

        return $this->sendResponse([], 'Purchase order deleted successfully');
    }
}
