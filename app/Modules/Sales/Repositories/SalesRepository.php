<?php

declare(strict_types=1);

namespace App\Modules\Sales\Repositories;

use App\Modules\Accounting\Models\Voucher;
use App\Modules\Banking\Models\Bank;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Reports\Models\AuditLog;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Models\SalesOrderRefund;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnItem;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Models\StoreCreditTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SalesRepository implements SalesRepositoryInterface
{
    public function findById(int|string $id): ?SalesOrder
    {
        return SalesOrder::with(['items', 'payments', 'customer', 'warehouse'])->find($id);
    }

    public function findByOrderNumber(string $orderNumber): ?SalesOrder
    {
        return SalesOrder::with(['items', 'payments', 'customer', 'warehouse'])
            ->where('order_number', $orderNumber)
            ->first();
    }

    public function findReturnById(int|string $id): ?SalesReturn
    {
        return SalesReturn::with(['salesOrder', 'items', 'refunds', 'customer', 'warehouse'])->find($id);
    }

    public function findReturnByNumber(string $returnNumber): ?SalesReturn
    {
        return SalesReturn::with(['salesOrder', 'items', 'refunds', 'customer', 'warehouse'])
            ->where('return_number', $returnNumber)
            ->first();
    }

    public function searchOrders(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = SalesOrder::query()->with(['customer', 'warehouse']);

        if (auth()->check() && method_exists(auth()->user(), 'canViewOwnSalesOrdersOnly') && auth()->user()->canViewOwnSalesOrdersOnly()) {
            $query->where('created_by', auth()->id());
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('order_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('order_date', '<=', $filters['date_to']);
        }

        return $query->orderBy('id', 'desc')->paginate($perPage);
    }

    public function searchReturns(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = SalesReturn::query()->with(['salesOrder', 'customer', 'warehouse', 'createdByUser']);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('return_number', 'like', "%{$search}%")
                    ->orWhereHas('salesOrder', function ($sq) use ($search) {
                        $sq->where('order_number', 'like', "%{$search}%");
                    })
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->orderBy('id', 'desc')->paginate($perPage);
    }

    public function generateOrderNumber(string $type = 'pos'): string
    {
        return SalesOrder::generateOrderNumber($type);
    }

    public function createOrder(array $data): SalesOrder
    {
        return SalesOrder::create($data);
    }

    public function createOrderWithItems(array $orderData, array $itemsData): SalesOrder
    {
        $order = SalesOrder::create($orderData);

        foreach ($itemsData as $item) {
            $item['sales_order_id'] = $order->id;
            SalesOrderItem::create($item);
        }

        return $order->fresh(['items', 'customer', 'warehouse']);
    }

    public function updateOrder(SalesOrder $order, array $data): SalesOrder
    {
        $order->update($data);

        return $order->fresh();
    }

    public function updateOrderWithItems(SalesOrder $order, array $orderData, ?array $itemsData = null): SalesOrder
    {
        $order->update($orderData);

        if ($itemsData !== null) {
            $oldItemIds = $order->items()->pluck('id')->all();
            if (! empty($oldItemIds)) {
                ProductSerial::query()
                    ->whereIn('sales_order_item_id', $oldItemIds)
                    ->update([
                        'sales_order_item_id' => null,
                        'status' => ProductSerial::STATUS_AVAILABLE,
                    ]);
            }

            $order->items()->delete();

            foreach ($itemsData as $item) {
                $item['sales_order_id'] = $order->id;
                SalesOrderItem::create($item);
            }
        }

        return $order->fresh(['items.product', 'customer', 'warehouse']);
    }

    public function createReturn(array $data): SalesReturn
    {
        return SalesReturn::create($data);
    }

    public function updateReturn(SalesReturn $salesReturn, array $data): SalesReturn
    {
        $salesReturn->update($data);

        return $salesReturn->fresh();
    }

    public function deleteOrder(SalesOrder $order): bool
    {
        return (bool) $order->delete();
    }

    // ---------------------------------------------------------------
    // Payment — persistence only (no business rules)
    // ---------------------------------------------------------------

    public function lockOrderForPayment(int|string $id): ?SalesOrder
    {
        return SalesOrder::with('customer')->lockForUpdate()->find($id);
    }

    public function createPayment(array $data): Payment
    {
        return Payment::create($data);
    }

    public function updatePayment(Payment $payment, array $data): Payment
    {
        $payment->update($data);

        return $payment->fresh();
    }

    public function createOrderRefund(array $data): SalesOrderRefund
    {
        return SalesOrderRefund::create($data);
    }

    // ---------------------------------------------------------------
    // Sales Return — persistence only (no business rules)
    // ---------------------------------------------------------------

    public function lockOrderForReturn(int|string $id): ?SalesOrder
    {
        return SalesOrder::with(['items.product', 'items.variant', 'customer', 'warehouse', 'payments', 'returns.items'])
            ->where('id', $id)
            ->lockForUpdate()
            ->first();
    }

    public function searchCompletedOrderForReturn(string $searchQuery): ?SalesOrder
    {
        $searchQuery = trim($searchQuery);
        if ($searchQuery === '') {
            return null;
        }

        $soiItemIds = [];
        $productSerialOrderIds = [];

        if (Schema::hasTable('product_serials')) {
            $soiItemIds = ProductSerial::where('serial_number', 'like', '%'.$searchQuery.'%')
                ->whereNotNull('sales_order_item_id')
                ->pluck('sales_order_item_id')
                ->filter()
                ->toArray();

            $productSerialOrderIds = SalesOrderItem::whereIn('id', $soiItemIds)
                ->pluck('sales_order_id')
                ->filter()
                ->toArray();
        }

        $itemOrderIds = SalesOrderItem::where('serial_imei', 'like', '%'.$searchQuery.'%')
            ->pluck('sales_order_id')
            ->filter()
            ->toArray();

        $matchingOrderIds = array_values(array_unique(array_merge($productSerialOrderIds, $itemOrderIds)));

        $query = SalesOrder::whereIn('status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_REFUNDED]);

        $query->where(function ($q) use ($matchingOrderIds, $searchQuery) {
            if (! empty($matchingOrderIds)) {
                $q->whereIn('id', $matchingOrderIds);
            }

            if (is_numeric($searchQuery)) {
                $q->orWhere('id', (int) $searchQuery);
            }

            $q->orWhere('order_number', $searchQuery)
                ->orWhere('order_number', 'like', '%'.$searchQuery.'%')
                ->orWhereHas('customer', function ($cq) use ($searchQuery) {
                    $cq->where('phone', 'like', '%'.$searchQuery.'%')
                        ->orWhere('name', 'like', '%'.$searchQuery.'%');
                })
                ->orWhereHas('items', function ($iq) use ($searchQuery) {
                    $iq->where('serial_imei', 'like', '%'.$searchQuery.'%');
                });
        });

        /** @var SalesOrder|null $order */
        $order = $query->with([
            'customer',
            'warehouse',
            'items.product',
            'items.variant',
            'payments',
            'returns.items',
        ])->lockForUpdate()->first();

        return $order;
    }

    public function findReturnForUpdate(int|string $id): ?SalesReturn
    {
        return SalesReturn::with(['items', 'salesOrder', 'customer', 'warehouse', 'refunds'])
            ->where('id', $id)
            ->lockForUpdate()
            ->first();
    }

    public function findReturnByToken(string $token): ?SalesReturn
    {
        return SalesReturn::where('idempotency_token', $token)->first();
    }

    public function createReturnItem(array $data): SalesReturnItem
    {
        return SalesReturnItem::create($data);
    }

    public function updateReturnItem(SalesReturnItem $item, array $data): SalesReturnItem
    {
        $item->update($data);

        return $item->fresh();
    }

    public function findReturnItemById(int|string $id): ?SalesReturnItem
    {
        return SalesReturnItem::find($id);
    }

    public function createReturnRefund(array $data): SalesReturnRefund
    {
        return SalesReturnRefund::create($data);
    }

    public function countReturnsInYear(string $year): int
    {
        return SalesReturn::whereYear('created_at', $year)->withTrashed()->count();
    }

    public function countOrdersInYear(string $year): int
    {
        return SalesOrder::whereYear('created_at', $year)->withTrashed()->count();
    }

    public function sumReturnedQuantityForItem(int|string $salesOrderItemId): float
    {
        return (float) SalesReturnItem::where('sales_order_item_id', $salesOrderItemId)
            ->whereHas('salesReturn', function ($q) {
                $q->whereNotIn('status', [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REJECTED]);
            })
            ->sum('return_quantity');
    }

    public function sumCompletedRefundAmount(int|string $salesReturnId): float
    {
        return (float) SalesReturnRefund::where('sales_return_id', $salesReturnId)
            ->where('status', SalesReturnRefund::STATUS_COMPLETED)
            ->sum('amount');
    }

    public function sumCashBankRefundsForOrder(int|string $salesOrderId): float
    {
        return (float) SalesReturnRefund::whereHas('salesReturn', function ($q) use ($salesOrderId) {
            $q->where('sales_order_id', $salesOrderId);
        })
            ->whereIn('payment_method', [
                SalesReturnRefund::METHOD_CASH,
                SalesReturnRefund::METHOD_BANK,
                SalesReturnRefund::METHOD_MOBILE_WALLET,
            ])
            ->where('status', SalesReturnRefund::STATUS_COMPLETED)
            ->sum('amount');
    }

    public function sumOrderRefunds(int|string $salesOrderId): float
    {
        return (float) SalesOrderRefund::where('sales_order_id', $salesOrderId)->sum('amount');
    }

    // ---------------------------------------------------------------
    // Sales Return — read models (query layer only)
    // ---------------------------------------------------------------

    public function getReturnIndexData(array $filters = []): array
    {
        $query = SalesReturn::query()->with(['salesOrder', 'customer', 'warehouse', 'createdByUser', 'refunds']);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('return_number', 'like', "%{$search}%")
                    ->orWhereHas('salesOrder', function ($sq) use ($search) {
                        $sq->where('order_number', 'like', "%{$search}%");
                    })
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['warehouse_id']) && $filters['warehouse_id'] !== 'all') {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        if (! empty($filters['return_mode']) && $filters['return_mode'] !== 'all') {
            $query->where('return_mode', $filters['return_mode']);
        }

        if (isset($filters['is_stock_posted']) && $filters['is_stock_posted'] !== '' && $filters['is_stock_posted'] !== 'all') {
            $query->where('is_stock_posted', (bool) $filters['is_stock_posted']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $returns = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        $stats = [
            'total_returns' => SalesReturn::query()->count(),
            'pending_approval' => SalesReturn::query()->where('status', SalesReturn::STATUS_PENDING_APPROVAL)->count(),
            'pending_qc' => SalesReturn::query()->whereIn('status', [SalesReturn::STATUS_APPROVED, SalesReturn::STATUS_RECEIVED])->count(),
            'total_return_amount' => (float) SalesReturn::query()->whereNotIn('status', [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REJECTED])->sum('net_return_amount'),
            'total_refunded_amount' => (float) SalesReturnRefund::query()->where('status', SalesReturnRefund::STATUS_COMPLETED)->sum('amount'),
            'total_due_adjusted' => (float) SalesReturnRefund::query()->where('payment_method', SalesReturnRefund::METHOD_ADJUST_DUE)->where('status', SalesReturnRefund::STATUS_COMPLETED)->sum('amount'),
            'unsettled_amount' => (function () {
                $unsettledSum = (float) SalesReturn::query()->whereIn('status', [
                    SalesReturn::STATUS_APPROVED,
                    SalesReturn::STATUS_RECEIVED,
                    SalesReturn::STATUS_INSPECTED,
                ])->sum('net_return_amount');
                $refundedSum = (float) SalesReturnRefund::query()->where('status', SalesReturnRefund::STATUS_COMPLETED)
                    ->whereHas('salesReturn', fn ($q) => $q->whereIn('status', [
                        SalesReturn::STATUS_APPROVED,
                        SalesReturn::STATUS_RECEIVED,
                        SalesReturn::STATUS_INSPECTED,
                    ]))->sum('amount');

                return max(0.0, round($unsettledSum - $refundedSum, 2));
            })(),
            'items_restored' => (float) SalesReturnItem::query()->where('disposition', SalesReturnItem::DISPOSITION_RESTORE_TO_STOCK)->sum('stock_posted_quantity'),
            'items_damaged' => (float) SalesReturnItem::query()->where('disposition', SalesReturnItem::DISPOSITION_DAMAGED_INVENTORY)->sum('inspected_quantity'),
            'restocked_valuation_bdt' => (float) SalesReturnItem::query()
                ->where('disposition', SalesReturnItem::DISPOSITION_RESTORE_TO_STOCK)
                ->where('stock_posted_quantity', '>', 0)
                ->sum(DB::raw('stock_posted_quantity * unit_cost')),
        ];

        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return compact('returns', 'stats', 'warehouses');
    }

    public function getReturnCreationOptions(): array
    {
        return [
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
            'banks' => Bank::orderBy('name')->get(),
        ];
    }

    public function getReturnDetail(int|string $id): ?SalesReturn
    {
        $salesReturn = SalesReturn::with([
            'salesOrder.customer',
            'salesOrder.warehouse',
            'replacementSalesOrder',
            'customer',
            'warehouse',
            'items.product',
            'items.salesOrderItem',
            'refunds.bank',
            'refunds.processedByUser',
            'refunds.voucher.entries.ledgerAccount',
            'restockVoucher.entries.ledgerAccount',
            'createdByUser',
            'approvedByUser',
            'receivedByUser',
            'inspectedByUser',
            'refundedByUser',
            'cancelledByUser',
            'stockPostedByUser',
        ])->find($id);

        if (! $salesReturn) {
            return null;
        }

        // Fallback for restock voucher if not linked by ID (for historical records)
        if (! $salesReturn->restock_voucher_id) {
            $restockVoucher = Voucher::with('entries.ledgerAccount')
                ->where('reference_number', $salesReturn->return_number.'-RESTOCK')
                ->first();
            if ($restockVoucher) {
                $salesReturn->setRelation('restockVoucher', $restockVoucher);
            }
        }

        // Fallback for refund vouchers if not linked by ID
        foreach ($salesReturn->refunds as $refund) {
            if (! $refund->voucher_id) {
                $refVoucher = Voucher::with('entries.ledgerAccount')
                    ->where(function ($q) use ($salesReturn, $refund) {
                        $q->where('reference_number', $salesReturn->return_number.'-REFUND-'.$refund->id)
                            ->orWhere('reference_number', $salesReturn->return_number);
                    })
                    ->first();
                if ($refVoucher) {
                    $refund->setRelation('voucher', $refVoucher);
                }
            }
        }

        // Load associated StockLedger movements
        $stockMovements = StockLedger::where('reference_type', SalesReturn::class)
            ->where('reference_id', $salesReturn->id)
            ->with(['product', 'warehouse'])
            ->orderBy('id', 'asc')
            ->get();
        $salesReturn->setRelation('stockMovements', $stockMovements);

        // Load associated CustomerDueTransaction entries
        $dueTransactions = CustomerDueTransaction::where(function ($q) use ($salesReturn) {
            $q->where(function ($sq) use ($salesReturn) {
                $sq->where('reference_type', SalesReturn::class)
                    ->where('reference_id', $salesReturn->id);
            })->orWhere('note', 'like', "%{$salesReturn->return_number}%");
        })->with('creator')->orderBy('id', 'asc')->get();
        $salesReturn->setRelation('dueTransactions', $dueTransactions);

        // Load associated StoreCreditTransaction entries
        $storeCreditTransactions = StoreCreditTransaction::where(function ($q) use ($salesReturn) {
            $q->where(function ($sq) use ($salesReturn) {
                $sq->where('reference_type', SalesReturn::class)
                    ->where('reference_id', $salesReturn->id);
            })->orWhere('notes', 'like', "%{$salesReturn->return_number}%");
        })->orderBy('id', 'asc')->get();
        $salesReturn->setRelation('storeCreditTransactions', $storeCreditTransactions);

        // Load associated AuditLog entries
        if (class_exists(AuditLog::class)) {
            $auditLogs = AuditLog::where('model_type', SalesReturn::class)
                ->where('model_id', $salesReturn->id)
                ->with('user')
                ->orderBy('id', 'asc')
                ->get();
            $salesReturn->setRelation('auditLogs', $auditLogs);
        }

        return $salesReturn;
    }

    public function getOrderForReturnForm(string $search): ?array
    {
        $order = $this->searchCompletedOrderForReturn($search);
        if (! $order) {
            return null;
        }

        $itemIds = $order->items->pluck('id')->all();
        $allReturnItems = empty($itemIds)
            ? collect()
            : SalesReturnItem::whereIn('sales_order_item_id', $itemIds)
                ->whereHas('salesReturn', function ($q) {
                    $q->whereNotIn('status', [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REJECTED]);
                })
                ->get()
                ->groupBy('sales_order_item_id');

        $items = $order->items->map(function ($item) use ($allReturnItems) {
            $returnItems = $allReturnItems->get($item->id, collect());

            $alreadyReturned = (float) $returnItems->sum('return_quantity');
            $returnableQty = max(0, (float) $item->quantity - $alreadyReturned);

            $returnedSerials = [];
            foreach ($returnItems as $rItem) {
                $rStr = trim((string) ($rItem->serial_imei ?? ''));
                if ($rStr !== '') {
                    $parts = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $rStr))));
                    foreach ($parts as $p) {
                        $returnedSerials[] = $p;
                    }
                }
            }
            $returnedSerials = array_values(array_unique(array_filter($returnedSerials)));

            $origStr = trim((string) ($item->serial_imei ?? ''));
            $origSerials = [];
            if ($origStr !== '') {
                $origSerials = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $origStr))));
            }

            if (Schema::hasTable('product_serials')) {
                $dbSerials = ProductSerial::where('sales_order_item_id', $item->id)
                    ->pluck('serial_number')
                    ->filter()
                    ->toArray();
                $origSerials = array_values(array_unique(array_merge($origSerials, $dbSerials)));
            }

            $remainingSerials = ! empty($returnedSerials)
                ? array_values(array_diff($origSerials, $returnedSerials))
                : $origSerials;

            $itemDiscountAmount = (float) ($item->discount_amount ?? 0.0);
            $itemDiscountRate = (float) ($item->discount_rate ?? 0.0);
            $netUnitPrice = (float) $item->quantity > 0
                ? round((float) $item->unit_price - ($itemDiscountAmount / (float) $item->quantity), 2)
                : (float) $item->unit_price;

            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product ? $item->product->name : 'N/A',
                'product_sku' => $item->product ? ($item->product->sku ?? '') : '',
                'unit_price' => (float) $item->unit_price,
                'discount_amount' => $itemDiscountAmount,
                'discount_rate' => $itemDiscountRate,
                'tax_rate' => (float) ($item->tax_rate ?? 0.0),
                'tax_amount' => (float) ($item->tax_amount ?? 0.0),
                'net_unit_price' => $netUnitPrice,
                'quantity' => (float) $item->quantity,
                'already_returned_quantity' => $alreadyReturned,
                'returnable_quantity' => $returnableQty,
                'serial_imei' => ! empty($remainingSerials) ? implode(', ', $remainingSerials) : null,
                'available_serials' => $remainingSerials,
                'returned_serials' => ! empty($returnedSerials) ? implode(', ', $returnedSerials) : null,
                'returned_serials_list' => $returnedSerials,
                'is_serialized' => ! empty($origSerials),
            ];
        });

        $orderSubtotal = (float) ($order->subtotal > 0 ? $order->subtotal : $order->items->sum(fn ($i) => $i->quantity * $i->unit_price));

        $customerDueBalance = ($order->customer && isset($order->customer->due_balance))
            ? (float) $order->customer->due_balance
            : 0.0;

        $customerStoreCreditBalance = ($order->customer && isset($order->customer->store_credit_balance))
            ? (float) $order->customer->store_credit_balance
            : 0.0;

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'order_date' => $order->created_at ? $order->created_at->format('d M Y, h:i A') : '',
            'customer_name' => $order->customer ? $order->customer->name : 'Walk-in Customer',
            'customer_phone' => $order->customer ? ($order->customer->phone ?? '') : '',
            'customer_due_balance' => $customerDueBalance,
            'customer_store_credit_balance' => $customerStoreCreditBalance,
            'warehouse_id' => $order->warehouse_id,
            'warehouse_name' => $order->warehouse ? $order->warehouse->name : 'Default Warehouse',
            'subtotal' => $orderSubtotal,
            'discount_amount' => (float) ($order->discount_amount ?? 0.0),
            'coupon_discount' => (float) ($order->coupon_discount ?? 0.0),
            'tax_amount' => (float) ($order->tax_amount ?? 0.0),
            'tax_rate' => (float) ($order->tax_rate ?? 0.0),
            'total_amount' => (float) $order->total_amount,
            'paid_amount' => (float) $order->paid_amount,
            'due_amount' => max(0.0, (float) ($order->due_amount ?? round((float) $order->total_amount - (float) $order->paid_amount, 2))),
            'payment_status' => (string) ($order->payment_status ?? 'pending'),
            'items' => $items,
        ];
    }
}
