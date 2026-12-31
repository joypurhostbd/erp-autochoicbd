<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Repositories;

use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Purchase\Models\PurchaseOrderRefund;
use App\Modules\Purchase\Models\PurchaseOrderReturn;
use App\Modules\Purchase\Models\PurchaseOrderReturnItem;
use App\Modules\Purchase\Models\Supplier;
use App\Services\QuerySearchService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PurchaseRepository implements PurchaseRepositoryInterface
{
    public function findById(int|string $id): ?PurchaseOrder
    {
        return PurchaseOrder::with(['supplier', 'warehouse', 'items.product', 'payments'])->find($id);
    }

    public function findByPoNumber(string $poNumber): ?PurchaseOrder
    {
        return PurchaseOrder::with(['supplier', 'warehouse', 'items.product', 'payments'])
            ->where('po_number', $poNumber)
            ->first();
    }

    public function lockOrderForReceive(int|string $id): ?PurchaseOrder
    {
        return PurchaseOrder::with(['supplier', 'warehouse', 'items.product'])
            ->whereKey($id)
            ->lockForUpdate()
            ->first();
    }

    public function incrementItemReceivedQuantity(PurchaseOrderItem $item, float $quantity): void
    {
        PurchaseOrderItem::whereKey($item->getKey())->increment('received_quantity', $quantity);
    }

    public function searchOrders(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = PurchaseOrder::query()->with(['supplier', 'warehouse']);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('po_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('order_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('order_date', '<=', $filters['date_to']);
        }

        return $query->orderBy('id', 'desc')->paginate($perPage);
    }

    public function generatePONumber(): string
    {
        return PurchaseOrder::generatePONumber();
    }

    public function createOrder(array $data): PurchaseOrder
    {
        return PurchaseOrder::create($data);
    }

    public function createOrderWithItems(array $orderData, array $itemsData): PurchaseOrder
    {
        $po = PurchaseOrder::create($orderData);

        foreach ($itemsData as $item) {
            $item['purchase_order_id'] = $po->id;
            PurchaseOrderItem::create($item);
        }

        return $po->fresh(['items', 'supplier', 'warehouse']);
    }

    public function updateOrder(PurchaseOrder $order, array $data): PurchaseOrder
    {
        $order->update($data);

        return $order->fresh();
    }

    public function updateOrderWithItems(PurchaseOrder $order, array $orderData, ?array $itemsData = null): PurchaseOrder
    {
        $order->update($orderData);

        if ($itemsData !== null) {
            $order->items()->delete();
            foreach ($itemsData as $item) {
                $item['purchase_order_id'] = $order->id;
                PurchaseOrderItem::create($item);
            }
        }

        return $order->fresh(['items.product', 'supplier', 'warehouse']);
    }

    public function updateOrderItem(Model $item, array $data): bool
    {
        return (bool) $item->update($data);
    }

    public function deleteOrder(PurchaseOrder $order): bool
    {
        return (bool) $order->delete();
    }

    public function createPayment(array $data): PurchaseOrderPayment
    {
        return PurchaseOrderPayment::create($data);
    }

    public function findSupplierById(int|string $id): ?Supplier
    {
        return Supplier::find($id);
    }

    public function listSuppliers(bool $activeOnly = true): Collection
    {
        $query = Supplier::query();
        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->orderBy('name')->get();
    }

    public function searchSuppliers(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Supplier::query();

        if (! empty($filters['search'])) {
            app(QuerySearchService::class)->applySupplierSearch($query, (string) $filters['search']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== null && $filters['is_active'] !== '') {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->orderBy('name')->paginate($perPage);
    }

    public function getSupplierBalances(array $supplierIds): \Illuminate\Support\Collection
    {
        if (empty($supplierIds)) {
            return collect();
        }

        $suppliers = Supplier::whereIn('id', $supplierIds)->get()->keyBy('id');
        $poBalances = PurchaseOrder::whereIn('supplier_id', $supplierIds)
            ->whereIn('status', [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])
            ->where('due_amount', '>', 0)
            ->selectRaw('supplier_id, COALESCE(SUM(due_amount), 0) as po_due')
            ->groupBy('supplier_id')
            ->get()
            ->keyBy('supplier_id');

        $result = collect();
        foreach ($supplierIds as $id) {
            $supplier = $suppliers->get($id);
            $poDue = $poBalances->get($id) ? (float) $poBalances->get($id)->po_due : 0.0;
            $openingBalance = $supplier ? (float) ($supplier->opening_balance ?? 0) : 0.0;
            $result->put($id, (object) ['balance_due' => round($openingBalance + $poDue, 2)]);
        }

        return $result;
    }

    public function getSupplierSummaryStats(): array
    {
        $poTotalDue = (float) (PurchaseOrder::whereIn('status', [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])
            ->where('due_amount', '>', 0)
            ->sum('due_amount') ?? 0);

        $hasOpeningBalance = Schema::hasColumn('suppliers', 'opening_balance');
        $initialTotalDue = $hasOpeningBalance
            ? (float) (Supplier::sum('opening_balance') ?? 0)
            : 0.0;

        return [
            'totalSuppliers' => Supplier::count(),
            'activeSuppliers' => Supplier::where('is_active', true)->count(),
            'totalCreditLimit' => (float) Supplier::sum('credit_limit'),
            'totalBalanceDue' => round($initialTotalDue + $poTotalDue, 2),
        ];
    }

    public function createSupplier(array $data): Supplier
    {
        return Supplier::create($data);
    }

    public function updateSupplier(Supplier $supplier, array $data): Supplier
    {
        $supplier->update($data);

        return $supplier->fresh();
    }

    public function deleteSupplier(Supplier $supplier): bool
    {
        return (bool) $supplier->delete();
    }

    public function createReturn(array $data): PurchaseOrderReturn
    {
        return PurchaseOrderReturn::create($data);
    }

    public function createReturnItem(array $data): PurchaseOrderReturnItem
    {
        return PurchaseOrderReturnItem::create($data);
    }

    public function updateReturn(PurchaseOrderReturn $return, array $data): PurchaseOrderReturn
    {
        $return->update($data);

        return $return->fresh();
    }

    public function findReturnById(int|string $id): ?PurchaseOrderReturn
    {
        return PurchaseOrderReturn::with(['items.product', 'purchaseOrder', 'refund.bank'])->find($id);
    }

    public function sumReturnedQuantityForItem(int|string $purchaseOrderItemId): float
    {
        return (float) PurchaseOrderReturnItem::where('purchase_order_item_id', $purchaseOrderItemId)
            ->sum('quantity');
    }

    public function totalReturnsForOrder(int|string $purchaseOrderId): float
    {
        return (float) PurchaseOrderReturn::where('purchase_order_id', $purchaseOrderId)
            ->sum('total_amount');
    }

    public function createRefund(array $data): PurchaseOrderRefund
    {
        return PurchaseOrderRefund::create($data);
    }

    public function findRefundById(int|string $id): ?PurchaseOrderRefund
    {
        return PurchaseOrderRefund::with(['purchaseOrder', 'purchaseOrderReturn', 'bank'])->find($id);
    }

    public function hasRefundForReturn(int|string $returnId): bool
    {
        return PurchaseOrderRefund::where('purchase_order_return_id', $returnId)->exists();
    }

    public function countReturnsInYear(string $year): int
    {
        return PurchaseOrderReturn::whereYear('return_date', $year)->count();
    }

    public function findReturnByToken(string $token): ?PurchaseOrderReturn
    {
        return PurchaseOrderReturn::where('idempotency_token', $token)->first();
    }

    public function getSupplierTotalDue(int|string $supplierId): float
    {
        $supplier = Supplier::find($supplierId);

        return $supplier ? $supplier->calculateTotalDue() : 0.0;
    }
}
