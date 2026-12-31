<?php

namespace App\Modules\Sales\Services;

use App\Modules\Accounting\Models\Expense;
use App\Modules\Hr\Models\EmployeeCommission;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Reports\Contracts\ProfitRepositoryInterface;
use App\Modules\Reports\Dtos\ProfitItemDTO;
use App\Modules\Reports\Dtos\ProfitReportDTO;
use App\Modules\Reports\Dtos\ProfitReturnItemDTO;
use App\Modules\Reports\Dtos\ProfitSummaryDTO;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProfitCalculationService
{
    public function __construct(
        protected ProfitRepositoryInterface $profitRepository
    ) {}

    protected array $preloadedSerials = [];

    protected array $preloadedBatchesById = [];

    protected array $preloadedBatchesByNumber = [];

    protected array $preloadedPurchaseOrders = [];

    protected array $preloadedPoItemsByProduct = [];

    protected array $preloadedPoItemsByPoAndProduct = [];

    protected array $purchaseDiscountCache = [];

    /**
     * Resolve date range based on period option.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public function resolveDateRange(array $filters): array
    {
        $period = $filters['period'] ?? 'daily';
        if ($period === 'today') {
            $period = 'daily';
        }

        switch ($period) {
            case 'yesterday':
                $dateFrom = now()->subDay()->format('Y-m-d');
                $dateTo = now()->subDay()->format('Y-m-d');
                break;
            case 'weekly':
            case 'this_week':
                $dateFrom = now()->startOfWeek()->format('Y-m-d');
                $dateTo = now()->endOfWeek()->format('Y-m-d');
                $period = 'weekly';
                break;
            case 'monthly':
            case 'this_month':
                $dateFrom = now()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->endOfMonth()->format('Y-m-d');
                $period = 'monthly';
                break;
            case 'custom':
                $dateFrom = ! empty($filters['date_from']) ? $filters['date_from'] : now()->format('Y-m-d');
                $dateTo = ! empty($filters['date_to']) ? $filters['date_to'] : now()->format('Y-m-d');
                break;
            case 'daily':
            default:
                $dateFrom = ! empty($filters['date_from']) ? $filters['date_from'] : now()->format('Y-m-d');
                $dateTo = ! empty($filters['date_to']) ? $filters['date_to'] : now()->format('Y-m-d');
                $period = 'daily';
                break;
        }

        return [$dateFrom, $dateTo, $period];
    }

    /**
     * Bulk preload purchase orders and items for a collection of sales order items to eliminate N+1 queries.
     */
    public function bulkPreloadPurchaseDiscounts(iterable $orderItems): void
    {
        if (! Schema::hasTable('purchase_order_items') || ! Schema::hasTable('batches')) {
            return;
        }

        $serials = [];
        $batchNumbers = [];
        $productIds = [];

        foreach ($orderItems as $item) {
            if (! empty($item->product_id)) {
                $productIds[] = (int) $item->product_id;
            }

            $serialsStr = trim((string) ($item->serial_imei ?? ''));
            if ($serialsStr !== '') {
                $serialsArr = preg_split('/\r\n|\r|\n|,/', $serialsStr);
                $firstSerial = trim($serialsArr[0] ?? '');
                if ($firstSerial !== '') {
                    $serials[] = $firstSerial;
                }
            }

            if (! empty($item->batch_numbers)) {
                $bNums = is_array($item->batch_numbers) ? $item->batch_numbers : json_decode($item->batch_numbers, true);
                if (! empty($bNums) && is_array($bNums) && ! empty($bNums[0])) {
                    $batchNumbers[] = (string) $bNums[0];
                }
            }
        }

        $productIds = array_unique(array_filter($productIds));
        $serials = array_unique(array_filter($serials));
        $batchNumbers = array_unique(array_filter($batchNumbers));

        // 1. Bulk load ProductSerials
        if (! empty($serials)) {
            $tenantId = tenant('id');
            $foundSerials = ProductSerial::when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->whereIn('serial_number', $serials)
                ->get();
            foreach ($foundSerials as $ps) {
                $this->preloadedSerials[$ps->serial_number] = $ps;
            }
        }

        // Extract batch IDs from serials
        $batchIds = [];
        foreach ($this->preloadedSerials as $ps) {
            if ($ps->batch_id) {
                $batchIds[] = (int) $ps->batch_id;
            }
        }
        $batchIds = array_unique(array_filter($batchIds));

        // 2. Bulk load Batches
        $batchQuery = Batch::query();
        if (! empty($batchIds) && ! empty($batchNumbers)) {
            $batchQuery->where(function ($q) use ($batchIds, $batchNumbers) {
                $q->whereIn('id', $batchIds)->orWhereIn('batch_number', $batchNumbers);
            });
        } elseif (! empty($batchIds)) {
            $batchQuery->whereIn('id', $batchIds);
        } elseif (! empty($batchNumbers)) {
            $batchQuery->whereIn('batch_number', $batchNumbers);
        }

        if (! empty($batchIds) || ! empty($batchNumbers)) {
            $batches = $batchQuery->get();
            foreach ($batches as $b) {
                $this->preloadedBatchesById[$b->id] = $b;
                if ($b->batch_number) {
                    $this->preloadedBatchesByNumber[$b->batch_number] = $b;
                }
            }
        }

        // Extract PurchaseOrder IDs from batches
        $poIds = [];
        foreach ($this->preloadedBatchesById as $b) {
            if ($b->reference_type === PurchaseOrder::class && $b->reference_id) {
                $poIds[] = (int) $b->reference_id;
            }
        }

        // 3. Bulk load latest PurchaseOrderItems by product_id
        if (! empty($productIds)) {
            $maxPoItemsToFetch = max(50, count($productIds) * 5);
            $poItems = PurchaseOrderItem::with('purchaseOrder')
                ->whereIn('product_id', $productIds)
                ->orderBy('id', 'desc')
                ->limit($maxPoItemsToFetch)
                ->get();

            foreach ($poItems as $poi) {
                $key = $poi->product_id.'_'.($poi->variant_id ?? '0');
                if (! isset($this->preloadedPoItemsByProduct[$key])) {
                    $this->preloadedPoItemsByProduct[$key] = $poi;
                }

                if ($poi->purchase_order_id) {
                    $poKey = $poi->purchase_order_id.'_'.$poi->product_id.'_'.($poi->variant_id ?? '0');
                    if (! isset($this->preloadedPoItemsByPoAndProduct[$poKey])) {
                        $this->preloadedPoItemsByPoAndProduct[$poKey] = $poi;
                    }
                    $poIds[] = (int) $poi->purchase_order_id;
                }
            }
        }

        $poIds = array_unique(array_filter($poIds));

        // 4. Bulk load PurchaseOrders
        if (! empty($poIds)) {
            $purchaseOrders = PurchaseOrder::with('items')->whereIn('id', $poIds)->get();
            foreach ($purchaseOrders as $po) {
                $this->preloadedPurchaseOrders[$po->id] = $po;
            }
        }
    }

    /**
     * Build full ProfitReportDTO with summary, paginated items, and return items.
     */
    public function generateProfitReport(array $filters, int $perPage = 10, int $returnPerPage = 10, int $returnPage = 1): ProfitReportDTO
    {
        [$dateFrom, $dateTo, $period] = $this->resolveDateRange($filters);
        $filters['date_from'] = $dateFrom;
        $filters['date_to'] = $dateTo;
        $filters['period'] = $period;

        $summaryDTO = $this->calculateSummary($filters);
        $paginatedItems = $this->profitRepository->getPaginatedProfitItems($filters, $perPage);

        $this->bulkPreloadPurchaseDiscounts($paginatedItems->items());

        $itemDTOs = [];
        foreach ($paginatedItems->items() as $item) {
            $itemDTOs[] = $this->transformItemToDTO($item);
        }

        [$returnItemDTOs, $returnPaginationMeta] = $this->getProfitReturnItems($filters, $returnPerPage, $returnPage);

        $paginationMeta = [
            'total' => $paginatedItems->total(),
            'per_page' => $paginatedItems->perPage(),
            'current_page' => $paginatedItems->currentPage(),
            'last_page' => $paginatedItems->lastPage(),
            'from' => $paginatedItems->firstItem() ?: 0,
            'to' => $paginatedItems->lastItem() ?: 0,
        ];

        return new ProfitReportDTO(
            summary: $summaryDTO,
            items: $itemDTOs,
            filters: $filters,
            pagination: $paginationMeta,
            returnItems: $returnItemDTOs,
            returnPagination: $returnPaginationMeta
        );
    }

    /**
     * Build detailed ProfitReturnItemDTO list for Return & Refund Breakdown table.
     *
     * @return array{0: ProfitReturnItemDTO[], 1: array}
     */
    public function getProfitReturnItems(array $filters, int $perPage = 10, int $page = 1): array
    {
        $detailedReturns = $this->profitRepository->getDetailedSalesReturns($filters);
        $returnItemDTOs = [];

        foreach ($detailedReturns as $sr) {
            $refundMethods = [];
            if ($sr->refunds && $sr->refunds->count() > 0) {
                foreach ($sr->refunds as $rf) {
                    if ($rf->status === 'completed') {
                        $m = ucfirst(str_replace('_', ' ', (string) $rf->payment_method));
                        if ($rf->bank && $rf->bank->name) {
                            $m .= " ({$rf->bank->name})";
                        }
                        $refundMethods[] = $m;
                    }
                }
            }
            $refundMethods = array_values(array_unique(array_filter($refundMethods)));

            $settlementText = 'Pending Settlement';
            if (! empty($refundMethods)) {
                $settlementText = 'Refund ('.implode(', ', $refundMethods).')';
            } elseif ($sr->replacement_sales_order_id) {
                $settlementText = 'Exchange (Replacement SO)';
            } elseif ($sr->return_mode === 'store_credit') {
                $settlementText = 'Store Credit';
            } elseif ($sr->return_mode === 'adjust_due') {
                $settlementText = 'Due Adjustment';
            }

            foreach ($sr->items as $item) {
                if (! empty($filters['product_id']) && (int) $item->product_id !== (int) $filters['product_id']) {
                    continue;
                }
                if (! empty($filters['category_id']) && (! $item->product || (int) $item->product->category_id !== (int) $filters['category_id'])) {
                    continue;
                }

                $retQty = (float) $item->return_quantity;
                $unitPrice = (float) $item->unit_price;
                $itemDiscount = (float) ($item->discount_amount ?? 0);
                $netReturnLine = (float) ($item->line_total > 0 ? $item->line_total : max(0, ($retQty * $unitPrice) - $itemDiscount));

                $unitCost = (float) ($item->unit_cost > 0
                    ? $item->unit_cost
                    : ($item->salesOrderItem?->unit_cost ?? $item->product?->cost_price ?? 0.0));

                $cogsReversedLine = round($retQty * $unitCost, 2);
                $profitImpactLine = round(-$netReturnLine + $cogsReversedLine, 2);

                $returnItemDTOs[] = new ProfitReturnItemDTO(
                    returnId: $sr->id,
                    returnNumber: $sr->return_number,
                    orderId: $sr->sales_order_id,
                    orderNumber: $sr->salesOrder ? $sr->salesOrder->order_number : 'N/A',
                    customerName: $sr->customer ? $sr->customer->name : 'Walk-in Customer',
                    productName: $item->product ? $item->product->name : 'N/A',
                    sku: $item->product ? ($item->product->sku ?? '—') : '—',
                    returnQuantity: $retQty,
                    unitPrice: $unitPrice,
                    itemDiscount: $itemDiscount,
                    netReturn: $netReturnLine,
                    cogsReversed: $cogsReversedLine,
                    profitImpact: $profitImpactLine,
                    settlementMethod: $settlementText,
                    status: ucfirst(str_replace('_', ' ', (string) $sr->status)),
                    returnDate: $sr->created_at ? $sr->created_at->format('Y-m-d H:i') : 'N/A',
                    warehouseName: $sr->warehouse ? $sr->warehouse->name : 'Default Warehouse'
                );
            }
        }

        $total = count($returnItemDTOs);
        $offset = ($page - 1) * $perPage;
        $pagedItems = array_slice($returnItemDTOs, $offset, $perPage);
        $lastPage = (int) ceil($total / max(1, $perPage));

        $returnPaginationMeta = [
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => $lastPage,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => min($offset + $perPage, $total),
        ];

        return [$pagedItems, $returnPaginationMeta];
    }

    /**
     * Calculate summary KPI numbers.
     */
    public function calculateSummary(array $filters): ProfitSummaryDTO
    {
        [$dateFrom, $dateTo] = $this->resolveDateRange($filters);
        $filters['date_from'] = $dateFrom;
        $filters['date_to'] = $dateTo;

        $completedOrders = $this->profitRepository->getCompletedOrders($filters);
        $orderItems = $this->profitRepository->getSalesOrderItemsQuery($filters)->get();
        $detailedReturns = $this->profitRepository->getDetailedSalesReturns($filters);

        $this->bulkPreloadPurchaseDiscounts($orderItems);

        $isProductFiltered = ! empty($filters['product_id']) || ! empty($filters['category_id']);

        $totalOrdersCount = $completedOrders->count();
        $couponDiscount = $isProductFiltered ? 0.0 : (float) $completedOrders->sum('coupon_discount');
        $roundOff = $isProductFiltered ? 0.0 : (float) $completedOrders->sum('round_off_amount');
        $totalOrderDiscounts = $isProductFiltered ? 0.0 : (float) $completedOrders->sum('discount_amount');

        $grossItemSales = 0.0;
        $totalItemDiscount = 0.0;
        $proRatedOrderDiscountsSum = 0.0;
        $grossCost = 0.0;
        $grossSoldQuantity = 0.0;

        foreach ($orderItems as $item) {
            $qty = (float) $item->quantity;
            $unitCost = (float) ($item->unit_cost ?? 0);
            $unitPrice = (float) ($item->unit_price ?? 0);
            $itemDiscount = (float) ($item->discount_amount ?? 0);

            [$baseUnitCost, $purItemDiscount, $purOrderDiscount] = $this->resolvePurchaseDiscounts($item, $qty, $unitCost);
            $effectiveCost = max(0, ($qty * $baseUnitCost) - $purItemDiscount - $purOrderDiscount);

            if ($isProductFiltered) {
                $order = $item->salesOrder;
                $orderSubtotal = (float) ($order->subtotal ?? 0);
                $orderLevelDiscount = (float) ($order->discount_amount ?? 0) + (float) ($order->coupon_discount ?? 0);
                if ($orderSubtotal > 0 && $orderLevelDiscount > 0) {
                    $ratio = min(1.0, max(0.0, ($qty * $unitPrice) / $orderSubtotal));
                    $proRatedOrderDiscountsSum += round($orderLevelDiscount * $ratio, 2);
                }
            }

            $grossSoldQuantity += $qty;
            $grossItemSales += ($qty * $unitPrice);
            $totalItemDiscount += $itemDiscount;
            $grossCost += $effectiveCost;
        }

        if ($isProductFiltered) {
            $totalOrderDiscounts = $proRatedOrderDiscountsSum;
        }

        $grossSales = $grossItemSales > 0 ? $grossItemSales : (float) $completedOrders->sum('total_amount');
        $totalDiscount = $totalItemDiscount + $totalOrderDiscounts + $couponDiscount;
        $invoicedSales = max(0, $grossSales - $totalDiscount);

        // Detailed Return Metrics Calculation
        $salesReturnsAmount = 0.0;
        $returnedQuantity = 0.0;
        $cogsReversed = 0.0;
        $refundedPaid = 0.0;
        $storeCredit = 0.0;
        $adjustDue = 0.0;

        foreach ($detailedReturns as $sr) {
            foreach ($sr->items as $item) {
                if (! empty($filters['product_id']) && (string) $item->product_id !== (string) $filters['product_id']) {
                    continue;
                }
                if (! empty($filters['category_id']) && (string) ($item->product?->category_id ?? '') !== (string) $filters['category_id']) {
                    continue;
                }

                $retQty = (float) $item->return_quantity;
                $returnedQuantity += $retQty;

                $uCost = (float) ($item->unit_cost ?? 0);
                if ($uCost <= 0) {
                    $uCost = (float) ($item->salesOrderItem?->unit_cost ?? $item->product?->cost_price ?? 0.0);
                }
                $cogsReversed += ($retQty * $uCost);

                if ($isProductFiltered) {
                    $itemUnitPrice = (float) ($item->unit_price ?? $item->salesOrderItem?->unit_price ?? 0);
                    $salesReturnsAmount += ($retQty * $itemUnitPrice);
                }
            }

            if (! $isProductFiltered) {
                $salesReturnsAmount += (float) $sr->net_return_amount;
            }

            // Settlement & Refund Tracking
            if ($sr->settlement_type === 'adjust_due') {
                $adjustDue += (float) ($sr->net_return_amount ?? 0);
            }

            if ($sr->refunds) {
                foreach ($sr->refunds as $refund) {
                    if ($refund->status === 'completed') {
                        $amt = (float) $refund->amount;
                        if (in_array($refund->payment_method, ['store_credit', 'exchange'], true)) {
                            $storeCredit += $amt;
                        } elseif (in_array($refund->payment_method, ['adjust_due', 'due_adjustment', 'credit'], true)) {
                            $adjustDue += $amt;
                        } else {
                            $refundedPaid += $amt;
                        }
                    }
                }
            }
        }

        $netSales = max(0, $invoicedSales - $salesReturnsAmount);
        $netCost = max(0, $grossCost - $cogsReversed);
        $netQuantity = max(0, $grossSoldQuantity - $returnedQuantity);

        $returnProfitImpact = round(-$salesReturnsAmount + $cogsReversed, 2);
        $grossProfit = round($netSales - $netCost, 2);

        if (! empty($filters['only_gross_profit'])) {
            return ProfitSummaryDTO::fromArray([
                'gross_sales' => $grossSales,
                'sales_returns' => $salesReturnsAmount,
                'invoiced_sales' => $invoicedSales,
                'net_sales' => $netSales,
                'gross_cost' => $grossCost,
                'cogs_reversed' => $cogsReversed,
                'net_cost' => $netCost,
                'gross_profit' => $grossProfit,
                'total_orders' => $totalOrdersCount,
                'sold_quantity' => $netQuantity,
                'returned_quantity' => $returnedQuantity,
                'return_profit_impact' => $returnProfitImpact,
                'total_discount' => $totalDiscount,
                'coupon_discount' => $couponDiscount,
                'round_off' => $roundOff,
                'net_profit' => $grossProfit,
                'total_sales' => $netSales,
                'total_cost' => $netCost,
            ]);
        }

        // Query Payment Differences (Settlement shortfalls recorded on completed payments)
        $paymentDifferences = 0.0;
        if (Schema::hasTable('payments')) {
            $paymentDiffQuery = Payment::query()
                ->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))
                ->where('status', 'completed')
                ->where('settlement_adjustment', '>', 0)
                ->whereBetween(DB::raw('DATE(COALESCE(paid_at, created_at))'), [$dateFrom, $dateTo]);

            if (! empty($filters['warehouse_id'])) {
                $paymentDiffQuery->whereHas('salesOrder', fn ($q) => $q->where('warehouse_id', $filters['warehouse_id']));
            }
            if (! empty($filters['salesperson_id'])) {
                $paymentDiffQuery->whereHas('salesOrder', fn ($q) => $q->where('salesperson_id', $filters['salesperson_id']));
            }
            if (! empty($filters['payment_method'])) {
                $paymentDiffQuery->where('payment_method', $filters['payment_method']);
            }
            $paymentDifferences = (float) $paymentDiffQuery->sum('settlement_adjustment');
        }

        // 1. Calculate Commissions Expenses (Direct Variable Selling Expense)
        $commissionsExpenses = 0.0;
        if (! empty($filters['salesperson_id'])) {
            // Attribute salesperson's commissions based on their sales orders in this period
            if (Schema::hasTable('employee_commissions') && Schema::hasTable('sales_orders')) {
                $orderIds = SalesOrder::query()
                    ->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))
                    ->where('salesperson_id', $filters['salesperson_id'])
                    ->whereBetween(DB::raw('DATE(order_date)'), [$dateFrom, $dateTo])
                    ->pluck('id');

                $commissionsExpenses = (float) EmployeeCommission::query()
                    ->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))
                    ->whereIn('sales_order_id', $orderIds)
                    ->where('status', EmployeeCommission::STATUS_PAID)
                    ->sum('amount');
            }
        } else {
            if (Schema::hasTable('expenses')) {
                $commQuery = Expense::query()
                    ->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))
                    ->where('payment_status', '!=', 'cancelled')
                    ->where('category', 'Staff Commissions')
                    ->whereBetween(DB::raw('DATE(expense_date)'), [$dateFrom, $dateTo]);

                if (! empty($filters['warehouse_id'])) {
                    $commQuery->where('warehouse_id', $filters['warehouse_id']);
                }
                if (! empty($filters['payment_method'])) {
                    $commQuery->where('payment_method', $filters['payment_method']);
                }
                $commissionsExpenses = (float) $commQuery->sum('amount');
            }

            // Fallback to employee_commissions table if expense sync was not active during older payouts
            if ($commissionsExpenses <= 0 && Schema::hasTable('employee_commissions')) {
                $directCommQuery = EmployeeCommission::query()
                    ->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))
                    ->where('status', EmployeeCommission::STATUS_PAID)
                    ->whereBetween(DB::raw('DATE(COALESCE(paid_at, created_at))'), [$dateFrom, $dateTo]);

                if (! empty($filters['warehouse_id']) && Schema::hasTable('sales_orders')) {
                    $directCommQuery->whereHas('salesOrder', fn ($q) => $q->where('warehouse_id', $filters['warehouse_id']));
                }
                if (! empty($filters['payment_method'])) {
                    $directCommQuery->where('payment_method', $filters['payment_method']);
                }
                $commissionsExpenses = (float) $directCommQuery->sum('amount');
            }
        }

        // 2. Calculate Staff Salaries & Wages Expenses (Fixed Period Overhead)
        $salariesExpenses = 0.0;
        if (empty($filters['salesperson_id']) && Schema::hasTable('expenses')) {
            $salQuery = Expense::query()
                ->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))
                ->where('payment_status', '!=', 'cancelled')
                ->where('category', 'Salaries & Wages')
                ->whereBetween(DB::raw('DATE(expense_date)'), [$dateFrom, $dateTo]);

            if (! empty($filters['warehouse_id'])) {
                $salQuery->where('warehouse_id', $filters['warehouse_id']);
            }
            if (! empty($filters['payment_method'])) {
                $salQuery->where('payment_method', $filters['payment_method']);
            }
            $salariesExpenses = (float) $salQuery->sum('amount');
        }

        // 3. Calculate General Store Overhead Expenses (Rent, Utilities, Supplies)
        $overheadExpenses = 0.0;
        if (empty($filters['salesperson_id']) && Schema::hasTable('expenses')) {
            $overheadQuery = Expense::query()
                ->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))
                ->where('payment_status', '!=', 'cancelled')
                ->whereNotIn('category', ['Salaries & Wages', 'Staff Commissions'])
                ->whereBetween(DB::raw('DATE(expense_date)'), [$dateFrom, $dateTo]);

            if (! empty($filters['warehouse_id'])) {
                $overheadQuery->where('warehouse_id', $filters['warehouse_id']);
            }
            if (! empty($filters['payment_method'])) {
                $overheadQuery->where('payment_method', $filters['payment_method']);
            }
            $overheadExpenses = (float) $overheadQuery->sum('amount');
        }

        // Determine timeframe and whether fixed salaries should be deducted from displayed net profit
        $period = $filters['period'] ?? 'daily';
        $daysDiff = Carbon::parse($dateFrom)->diffInDays(Carbon::parse($dateTo)) + 1;

        $salariesIncluded = false;
        if (! empty($filters['salesperson_id'])) {
            // General store overhead and other staff salaries are strictly excluded from an individual rep's margin
            $salariesIncluded = false;
            $overheadExpenses = 0.0;
            $salariesExpenses = 0.0;
        } elseif ($period === 'monthly') {
            // In "This Month", salaries belong to the monthly operational period
            $salariesIncluded = true;
        } elseif ($period === 'custom') {
            if (isset($filters['include_salaries'])) {
                $salariesIncluded = filter_var($filters['include_salaries'], FILTER_VALIDATE_BOOLEAN);
            } else {
                $salariesIncluded = ($daysDiff >= 14);
            }
        } elseif ($period === 'weekly') {
            $salariesIncluded = isset($filters['include_salaries']) ? filter_var($filters['include_salaries'], FILTER_VALIDATE_BOOLEAN) : false;
        } else {
            // 'daily', 'yesterday'
            $salariesIncluded = false;
        }

        // Tier 1: Sales Contribution Margin (Trading Profit)
        $salesMargin = round($grossProfit - $paymentDifferences - $commissionsExpenses, 2);

        // Tier 2: Store Operating Net Profit (Full bottom line)
        $operatingNetProfit = round($salesMargin - $overheadExpenses - $salariesExpenses, 2);

        // Operating Expenses total for accounting purposes
        $operatingExpenses = $overheadExpenses + ($salariesIncluded ? $salariesExpenses : 0.0);

        // Displayed Net Profit
        $netProfit = $salariesIncluded ? $operatingNetProfit : round($salesMargin - $overheadExpenses, 2);

        return ProfitSummaryDTO::fromArray([
            'gross_sales' => $grossSales,
            'sales_returns' => $salesReturnsAmount,
            'invoiced_sales' => $invoicedSales,
            'net_sales' => $netSales,
            'gross_cost' => $grossCost,
            'cogs_reversed' => $cogsReversed,
            'net_cost' => $netCost,
            'gross_profit' => $grossProfit,
            'payment_differences' => $paymentDifferences,
            'operating_expenses' => $operatingExpenses,
            'sales_margin' => $salesMargin,
            'commissions_expenses' => $commissionsExpenses,
            'overhead_expenses' => $overheadExpenses,
            'salaries_expenses' => $salariesExpenses,
            'operating_net_profit' => $operatingNetProfit,
            'salaries_included' => $salariesIncluded,
            'total_discount' => $totalDiscount,
            'coupon_discount' => $couponDiscount,
            'round_off' => $roundOff,
            'net_profit' => $netProfit,
            'total_orders' => $totalOrdersCount,
            'sold_quantity' => $netQuantity,
            'returned_quantity' => $returnedQuantity,
            'return_quantity' => $returnedQuantity,
            'refunded_paid' => $refundedPaid,
            'store_credit' => $storeCredit,
            'adjust_due' => $adjustDue,
            'return_profit_impact' => $returnProfitImpact,
            'total_sales' => $netSales,
            'total_cost' => $netCost,
        ]);
    }

    /**
     * Transform a single SalesOrderItem into a ProfitItemDTO with accurate pro-rated order discount allocation and purchase discounts.
     */
    public function transformItemToDTO(SalesOrderItem $item): ProfitItemDTO
    {
        $order = $item->salesOrder;
        $qty = (float) $item->quantity;
        $unitPrice = (float) $item->unit_price;
        $unitCost = (float) ($item->unit_cost ?? 0);
        $itemDiscount = (float) ($item->discount_amount ?? 0);

        $lineGross = ($qty * $unitPrice) - $itemDiscount;

        // Pro-rate order-level discount and coupon discount to item level
        $orderSubtotal = (float) ($order->subtotal ?? 0);
        $orderLevelDiscount = (float) ($order->discount_amount ?? 0) + (float) ($order->coupon_discount ?? 0);

        $proRatedOrderDiscount = 0.0;
        if ($orderSubtotal > 0 && $orderLevelDiscount > 0) {
            $ratio = min(1.0, max(0.0, ($qty * $unitPrice) / $orderSubtotal));
            $proRatedOrderDiscount = round($orderLevelDiscount * $ratio, 2);
        }

        // Resolve purchase item discount, purchase order discount, and before-discount base unit cost
        [$baseUnitCost, $purItemDiscount, $purOrderDiscount] = $this->resolvePurchaseDiscounts($item, $qty, $unitCost);

        $netSales = max(0, round($lineGross - $proRatedOrderDiscount, 2));
        $effectiveTotalCost = max(0, round(($qty * $baseUnitCost) - $purItemDiscount - $purOrderDiscount, 2));
        $profit = round($netSales - $effectiveTotalCost, 2);
        $margin = $netSales > 0 ? round(($profit / $netSales) * 100, 2) : 0.0;

        return new ProfitItemDTO(
            orderId: $order->id,
            orderNumber: $order->order_number ?? 'N/A',
            orderDate: $order->order_date ? Carbon::parse($order->order_date)->format('Y-m-d H:i') : 'N/A',
            productName: $item->product_name ?? ($item->product->name ?? 'Unknown'),
            sku: $item->product_sku ?? ($item->product->sku ?? '—'),
            quantity: $qty,
            unitCost: $baseUnitCost,
            unitPrice: $unitPrice,
            itemDiscount: $itemDiscount,
            orderDiscount: $proRatedOrderDiscount,
            purItemDiscount: $purItemDiscount,
            purOrderDiscount: $purOrderDiscount,
            netSales: $netSales,
            totalCost: $effectiveTotalCost,
            profit: $profit,
            profitMargin: $margin,
            customerName: $order->customer->name ?? 'Guest',
            salespersonName: is_object($order->salesperson) ? ($order->salesperson->name ?? 'System') : (is_string($order->salesperson) && trim($order->salesperson) !== '' ? $order->salesperson : 'System'),
            paymentMethod: ucfirst((string) ($order->payment_method ?? 'Cash')),
            warehouseName: $order->warehouse->name ?? 'Default Warehouse'
        );
    }

    /**
     * Helper to resolve purchase item level and order level discounts for a sold item.
     *
     * @return array{0: float, 1: float, 2: float} [baseUnitCost, purItemDiscount, purOrderDiscount]
     */
    protected function resolvePurchaseDiscounts(SalesOrderItem $item, float $qty, float $unitCost): array
    {
        if (! Schema::hasTable('purchase_order_items') || ! Schema::hasTable('batches')) {
            return [$unitCost, 0.0, 0.0];
        }

        $batchStr = is_array($item->batch_numbers) ? implode(',', $item->batch_numbers) : (string) ($item->batch_numbers ?? '');
        $cacheKey = $item->product_id.'_'.($item->variant_id ?? '0').'_'.trim((string) ($item->serial_imei ?? '')).'_'.$batchStr.'_'.number_format($unitCost, 4, '.', '');

        if (isset($this->purchaseDiscountCache[$cacheKey])) {
            [$cachedBaseCost, $unitItemDisc, $unitOrdDisc] = $this->purchaseDiscountCache[$cacheKey];

            return [$cachedBaseCost, round($unitItemDisc * $qty, 2), round($unitOrdDisc * $qty, 2)];
        }

        $purItemDiscount = 0.0;
        $purOrderDiscount = 0.0;
        $baseUnitCost = $unitCost;
        $po = null;
        $poItem = null;

        // 1. Resolve via Serial / IMEI if present
        $serialsStr = trim((string) ($item->serial_imei ?? ''));
        if ($serialsStr !== '') {
            $serialsArr = preg_split('/\r\n|\r|\n|,/', $serialsStr);
            $firstSerial = trim($serialsArr[0] ?? '');
            if ($firstSerial !== '') {
                $ps = $this->preloadedSerials[$firstSerial] ?? ProductSerial::query()->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))->where('serial_number', $firstSerial)->first();
                if ($ps && $ps->batch_id) {
                    $batch = $this->preloadedBatchesById[$ps->batch_id] ?? Batch::query()->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))->find($ps->batch_id);
                    if ($batch && $batch->reference_type === PurchaseOrder::class && $batch->reference_id) {
                        $po = $this->preloadedPurchaseOrders[$batch->reference_id] ?? PurchaseOrder::query()->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))->find($batch->reference_id);
                    }
                }
            }
        }

        // 2. Resolve via Batch numbers if PO not resolved yet
        if (! $po && ! empty($item->batch_numbers)) {
            $batchNums = is_array($item->batch_numbers) ? $item->batch_numbers : json_decode($item->batch_numbers, true);
            if (! empty($batchNums) && is_array($batchNums) && ! empty($batchNums[0])) {
                $bNum = (string) $batchNums[0];
                $batch = $this->preloadedBatchesByNumber[$bNum] ?? Batch::query()->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))->where('batch_number', $bNum)->first();
                if ($batch && $batch->reference_type === PurchaseOrder::class && $batch->reference_id) {
                    $po = $this->preloadedPurchaseOrders[$batch->reference_id] ?? PurchaseOrder::query()->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))->find($batch->reference_id);
                }
            }
        }

        // 3. Fallback: Lookup latest PurchaseOrderItem for product
        $prodKey = $item->product_id.'_'.($item->variant_id ?? '0');
        if (! $po) {
            if (isset($this->preloadedPoItemsByProduct[$prodKey])) {
                $poItem = $this->preloadedPoItemsByProduct[$prodKey];
                $po = $poItem->purchaseOrder ?? ($this->preloadedPurchaseOrders[$poItem->purchase_order_id] ?? null);
            } else {
                $poItem = PurchaseOrderItem::query()
                    ->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))
                    ->where('product_id', $item->product_id)
                    ->when($item->variant_id, fn ($q) => $q->where('variant_id', $item->variant_id))
                    ->orderBy('id', 'desc')
                    ->first();
                if ($poItem) {
                    $po = $poItem->purchaseOrder;
                }
            }
        } else {
            $poProdKey = $po->id.'_'.$prodKey;
            if (isset($this->preloadedPoItemsByPoAndProduct[$poProdKey])) {
                $poItem = $this->preloadedPoItemsByPoAndProduct[$poProdKey];
            } else {
                $poItem = PurchaseOrderItem::query()
                    ->when(function_exists('tenant') && tenant('id'), fn ($q) => $q->where('tenant_id', tenant('id')))
                    ->where('purchase_order_id', $po->id)
                    ->where('product_id', $item->product_id)
                    ->when($item->variant_id, fn ($q) => $q->where('variant_id', $item->variant_id))
                    ->first();
            }
        }

        if ($po) {
            // Determine original purchase base unit cost (before discount)
            if ($poItem && (float) $poItem->unit_cost > 0) {
                $baseUnitCost = (float) $poItem->unit_cost;
            }

            // Calculate Item-level Purchase Discount
            if ($poItem) {
                if ((float) $poItem->discount_amount > 0) {
                    $unitItemDisc = (float) $poItem->discount_amount / (float) ($poItem->quantity ?: 1);
                    $purItemDiscount = round($unitItemDisc * $qty, 2);
                } elseif ((float) $poItem->discount_rate > 0) {
                    $purItemDiscount = round(($baseUnitCost * (float) $poItem->discount_rate / 100) * $qty, 2);
                }
            }

            // Calculate Order-level Purchase Discount
            $poSubtotal = (float) ($po->subtotal ?? 0);
            $poDiscountRate = (float) ($po->discount_rate ?? 0);
            $poDiscountAmount = (float) ($po->discount_amount ?? 0);

            if ($poDiscountRate > 0 || $poDiscountAmount > 0) {
                if ($po->discount_type === 'percentage' || $poDiscountRate > 0) {
                    $rate = $poDiscountRate > 0 ? $poDiscountRate : $poDiscountAmount;
                    $itemCostBasis = ($baseUnitCost * $qty) - $purItemDiscount;
                    $purOrderDiscount = round($itemCostBasis * ($rate / 100), 2);
                } elseif (($po->discount_type ?? 'flat') === 'flat' && $poDiscountAmount > 0) {
                    $items = $po->relationLoaded('items') ? $po->items : $po->items()->get();
                    $totalPoQty = (float) $items->sum('quantity');
                    if ($totalPoQty > 0) {
                        $purOrderDiscount = round(($poDiscountAmount / $totalPoQty) * $qty, 2);
                    } else {
                        $purOrderDiscount = round($poDiscountAmount, 2);
                    }
                }
            }
        }

        if (($purItemDiscount > 0 || $purOrderDiscount > 0) && $baseUnitCost <= 0) {
            $baseUnitCost = $unitCost + (($purItemDiscount + $purOrderDiscount) / max(1, $qty));
        }

        // Cache per-unit discounts for identical item properties
        if ($qty > 0) {
            $this->purchaseDiscountCache[$cacheKey] = [$baseUnitCost, $purItemDiscount / $qty, $purOrderDiscount / $qty];
        }

        return [$baseUnitCost, $purItemDiscount, $purOrderDiscount];
    }
}
