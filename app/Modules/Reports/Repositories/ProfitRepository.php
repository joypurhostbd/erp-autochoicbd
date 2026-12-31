<?php

namespace App\Modules\Reports\Repositories;

use App\Modules\Reports\Contracts\ProfitRepositoryInterface;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Models\SalesOrderRefund;
use App\Modules\Sales\Models\SalesReturn;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProfitRepository implements ProfitRepositoryInterface
{
    /**
     * Get completed sales orders matching filter parameters.
     */
    public function getCompletedOrders(array $filters): Collection
    {
        $query = SalesOrder::query()
            ->select(
                'sales_orders.id',
                'sales_orders.subtotal',
                'sales_orders.total_amount',
                'sales_orders.discount_amount',
                'sales_orders.coupon_discount',
                'sales_orders.round_off_amount',
                'sales_orders.tax_amount',
                'sales_orders.shipping_cost'
            )
            ->where('tenant_id', tenant('id'))
            ->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_REFUNDED]);

        $this->applyOrderFilters($query, $filters);

        return $query->get();
    }

    /**
     * Get base query for sales order items matching filters.
     */
    public function getSalesOrderItemsQuery(array $filters)
    {
        $tenantId = tenant('id');

        $query = SalesOrderItem::query()
            ->withoutGlobalScope('tenant')
            ->select('sales_order_items.*')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->when($tenantId, function ($q) use ($tenantId) {
                $q->where('sales_order_items.tenant_id', $tenantId)
                    ->where('sales_orders.tenant_id', $tenantId);
            })
            ->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_REFUNDED]);

        $this->applyItemAndOrderFilters($query, $filters);

        return $query;
    }

    /**
     * Get paginated sales order items for detailed profit table.
     */
    public function getPaginatedProfitItems(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->getSalesOrderItemsQuery($filters)
            ->with([
                'salesOrder' => function ($q) {
                    $q->select('id', 'order_number', 'order_date', 'subtotal', 'discount_amount', 'coupon_discount', 'round_off_amount', 'total_amount', 'customer_id', 'salesperson_id', 'payment_method', 'warehouse_id')
                        ->with(['customer:id,name', 'salesperson:id,name', 'warehouse:id,name']);
                },
                'product:id,name,sku,category_id',
                'product.category:id,name',
            ]);

        $sortField = $filters['sort_by'] ?? 'created_at';
        $sortDir = strtolower($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        if ($sortField === 'order_number') {
            $query->orderBy('sales_orders.order_number', $sortDir);
        } elseif ($sortField === 'order_date') {
            $query->orderBy('sales_orders.order_date', $sortDir);
        } elseif ($sortField === 'quantity') {
            $query->orderBy('sales_order_items.quantity', $sortDir);
        } else {
            $query->orderBy('sales_order_items.id', $sortDir);
        }

        return $query->paginate($perPage);
    }

    /**
     * Get sales returns/refunds matching date/filter range.
     */
    public function getSalesReturns(array $filters): Collection
    {
        $results = collect();
        $dateFrom = $filters['date_from'] ?? now()->format('Y-m-d');
        $dateTo = $filters['date_to'] ?? now()->format('Y-m-d');
        $tenantId = tenant('id');

        if (Schema::hasTable('sales_order_refunds')) {
            $refundQuery = SalesOrderRefund::query()
                ->where('tenant_id', $tenantId)
                ->whereBetween(DB::raw('DATE(created_at)'), [$dateFrom, $dateTo]);

            if (! empty($filters['warehouse_id'])) {
                $refundQuery->whereHas('salesOrder', fn ($q) => $q->where('warehouse_id', $filters['warehouse_id']));
            }

            foreach ($refundQuery->get() as $r) {
                $results->push($r);
            }
        }

        if (Schema::hasTable('sales_returns')) {
            $returnQuery = SalesReturn::with(['items.product', 'items.salesOrderItem', 'salesOrder'])
                ->where('tenant_id', $tenantId)
                ->whereIn('status', ['completed', 'refunded', 'inspected', 'received', 'approved'])
                ->whereBetween(DB::raw('DATE(created_at)'), [$dateFrom, $dateTo]);

            $this->applyReturnFilters($returnQuery, $filters);

            foreach ($returnQuery->get() as $sr) {
                $details = [];
                foreach ($sr->items as $item) {
                    if (! empty($filters['product_id']) && (int) $item->product_id !== (int) $filters['product_id']) {
                        continue;
                    }
                    if (! empty($filters['category_id']) && (! $item->product || (int) $item->product->category_id !== (int) $filters['category_id'])) {
                        continue;
                    }

                    $unitCost = (float) ($item->unit_cost > 0
                        ? $item->unit_cost
                        : ($item->salesOrderItem?->unit_cost ?? $item->product?->cost_price ?? 0.0));

                    $details[] = [
                        'item_id' => $item->sales_order_item_id,
                        'product_id' => $item->product_id,
                        'quantity' => (float) $item->return_quantity,
                        'unit_price' => (float) $item->unit_price,
                        'unit_cost' => $unitCost,
                    ];
                }

                $obj = (object) [
                    'id' => 'sr_'.$sr->id,
                    'amount' => (float) $sr->net_return_amount,
                    'details' => $details,
                    'created_at' => $sr->created_at,
                ];
                $results->push($obj);
            }
        }

        return $results;
    }

    /**
     * Get detailed sales returns with relations matching filters.
     */
    public function getDetailedSalesReturns(array $filters): Collection
    {
        $tenantId = tenant('id');
        $dateFrom = $filters['date_from'] ?? now()->format('Y-m-d');
        $dateTo = $filters['date_to'] ?? now()->format('Y-m-d');

        if (! Schema::hasTable('sales_returns')) {
            return collect();
        }

        $query = SalesReturn::query()
            ->with([
                'salesOrder:id,order_number,order_date,salesperson_id,created_by,payment_method',
                'customer:id,name,phone',
                'warehouse:id,name',
                'items.product:id,name,sku,category_id,cost_price',
                'items.salesOrderItem:id,unit_cost,unit_price,quantity',
                'refunds.bank:id,name',
            ])
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['completed', 'refunded', 'inspected', 'received', 'approved'])
            ->whereBetween(DB::raw('DATE(created_at)'), [$dateFrom, $dateTo]);

        $this->applyReturnFilters($query, $filters);

        return $query->orderBy('id', 'desc')->get();
    }

    /**
     * Apply filter conditions to SalesReturn query.
     */
    protected function applyReturnFilters($query, array $filters): void
    {
        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (! empty($filters['salesperson_id'])) {
            $spId = $filters['salesperson_id'];
            $query->where(function ($q) use ($spId) {
                $q->whereHas('salesOrder', function ($sq) use ($spId) {
                    $sq->where('salesperson_id', $spId)->orWhere('created_by', $spId);
                })->orWhere('created_by', $spId);
            });
        }

        if (! empty($filters['payment_method'])) {
            $pm = $filters['payment_method'];
            $query->where(function ($q) use ($pm) {
                $q->whereHas('salesOrder', fn ($sq) => $sq->where('payment_method', $pm))
                    ->orWhereHas('refunds', fn ($rq) => $rq->where('payment_method', $pm));
            });
        }

        if (! empty($filters['product_id'])) {
            $query->whereHas('items', fn ($iq) => $iq->where('product_id', $filters['product_id']));
        }

        if (! empty($filters['category_id'])) {
            $query->whereHas('items.product', fn ($pq) => $pq->where('category_id', $filters['category_id']));
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('sales_returns.return_number', 'like', "%{$search}%")
                    ->orWhereHas('salesOrder', fn ($sq) => $sq->where('order_number', 'like', "%{$search}%"))
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                    ->orWhereHas('items.product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
            });
        }
    }

    /**
     * Apply filter conditions to SalesOrder query.
     */
    protected function applyOrderFilters($query, array $filters): void
    {
        if (! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $query->whereDate('sales_orders.order_date', '>=', $filters['date_from'])
                ->whereDate('sales_orders.order_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['warehouse_id'])) {
            $query->where('sales_orders.warehouse_id', $filters['warehouse_id']);
        }

        if (! empty($filters['salesperson_id'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('sales_orders.salesperson_id', $filters['salesperson_id'])
                    ->orWhere('sales_orders.created_by', $filters['salesperson_id']);
            });
        }

        if (! empty($filters['customer_id'])) {
            $query->where('sales_orders.customer_id', $filters['customer_id']);
        }

        if (! empty($filters['payment_method'])) {
            $query->where('sales_orders.payment_method', $filters['payment_method']);
        }
    }

    /**
     * Apply filter conditions to SalesOrderItem query.
     */
    protected function applyItemAndOrderFilters($query, array $filters): void
    {
        $this->applyOrderFilters($query, $filters);

        if (! empty($filters['product_id'])) {
            $query->where('sales_order_items.product_id', $filters['product_id']);
        }

        if (! empty($filters['category_id'])) {
            $query->whereHas('product', fn ($q) => $q->where('category_id', $filters['category_id']));
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('sales_orders.order_number', 'like', "%{$search}%")
                    ->orWhere('sales_order_items.product_name', 'like', "%{$search}%")
                    ->orWhere('sales_order_items.product_sku', 'like', "%{$search}%");
            });
        }
    }
}
