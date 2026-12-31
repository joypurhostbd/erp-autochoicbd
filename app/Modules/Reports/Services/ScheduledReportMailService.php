<?php

namespace App\Modules\Reports\Services;

use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Reports\Models\ScheduledReport;
use App\Modules\Sales\Models\SalesOrder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ScheduledReportMailService
{
    public function buildReportHtml(ScheduledReport $schedule): string
    {
        [$dateFrom, $dateTo] = $this->getDateRangeForSchedule($schedule);
        $title = ScheduledReport::reportTypes()[$schedule->report_type] ?? $schedule->report_type;
        $periodLabel = $dateFrom === $dateTo
            ? $dateFrom
            : $dateFrom.' to '.$dateTo;

        // Inline styles for email client compatibility (Gmail, Outlook often strip <style>)
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="font-family:Arial,sans-serif;margin:20px;color:#333;">';
        $html .= '<div style="margin-bottom:20px;"><h1 style="font-size:20px;margin:0 0 8px 0;">'.htmlspecialchars($title).'</h1>';
        $html .= '<p style="color:#666;font-size:14px;margin:0;">Period: '.htmlspecialchars($periodLabel).'</p></div>';

        switch ($schedule->report_type) {
            case ScheduledReport::TYPE_SALES:
                $html .= $this->buildSalesReportHtml($dateFrom, $dateTo);
                break;
            case ScheduledReport::TYPE_PURCHASE:
                $html .= $this->buildPurchaseReportHtml($dateFrom, $dateTo);
                break;
            case ScheduledReport::TYPE_WAREHOUSE_STOCK:
                $html .= $this->buildWarehouseStockReportHtml();
                break;
            case ScheduledReport::TYPE_PRODUCT_PERFORMANCE:
                $html .= $this->buildProductPerformanceReportHtml($dateFrom, $dateTo);
                break;
            case ScheduledReport::TYPE_STOCK_AGEING:
                $html .= $this->buildStockAgeingReportHtml();
                break;
            case ScheduledReport::TYPE_TOP_CUSTOMERS_STAFF:
                $html .= $this->buildTopCustomersStaffReportHtml($dateFrom, $dateTo);
                break;
            case ScheduledReport::TYPE_PURCHASE_VS_SALE:
                $html .= $this->buildPurchaseVsSaleReportHtml($dateFrom, $dateTo);
                break;
            default:
                $html .= '<p>Report type not available.</p>';
        }

        $html .= '<p style="color:#999;font-size:12px;margin-top:24px;">Sent by '.config('app.name').' at '.now()->format('Y-m-d H:i:s').'.</p>';
        $html .= '</body></html>';

        return $html;
    }

    public function buildReportText(ScheduledReport $schedule): string
    {
        [$dateFrom, $dateTo] = $this->getDateRangeForSchedule($schedule);
        $title = ScheduledReport::reportTypes()[$schedule->report_type] ?? $schedule->report_type;
        $periodLabel = $dateFrom === $dateTo ? $dateFrom : $dateFrom.' to '.$dateTo;

        $text = $title."\n".str_repeat('=', strlen($title))."\nPeriod: {$periodLabel}\n\n";

        switch ($schedule->report_type) {
            case ScheduledReport::TYPE_SALES:
                $text .= $this->buildSalesReportText($dateFrom, $dateTo);
                break;
            case ScheduledReport::TYPE_PURCHASE:
                $text .= $this->buildPurchaseReportText($dateFrom, $dateTo);
                break;
            case ScheduledReport::TYPE_WAREHOUSE_STOCK:
                $text .= $this->buildWarehouseStockReportText();
                break;
            case ScheduledReport::TYPE_PRODUCT_PERFORMANCE:
                $text .= $this->buildProductPerformanceReportText($dateFrom, $dateTo);
                break;
            case ScheduledReport::TYPE_STOCK_AGEING:
                $text .= $this->buildStockAgeingReportText();
                break;
            case ScheduledReport::TYPE_TOP_CUSTOMERS_STAFF:
                $text .= $this->buildTopCustomersStaffReportText($dateFrom, $dateTo);
                break;
            case ScheduledReport::TYPE_PURCHASE_VS_SALE:
                $text .= $this->buildPurchaseVsSaleReportText($dateFrom, $dateTo);
                break;
            default:
                $text .= "Report type not available.\n";
        }
        $text .= "\n---\nSent by ".config('app.name').' at '.now()->format('Y-m-d H:i:s');

        return $text;
    }

    private function buildStockAgeingReportHtml(): string
    {
        $rows = DB::table('batches')
            ->join('products', 'batches.product_id', '=', 'products.id')
            ->where('batches.tenant_id', tenant('id'))
            ->where('batches.quantity', '>', 0)
            ->select(
                'products.name as product_name',
                'products.sku',
                'batches.batch_number',
                'batches.quantity',
                'batches.created_at'
            )
            ->orderBy('batches.created_at')
            ->limit(50)
            ->get();

        $html = '<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:12px;margin-bottom:16px;"><strong>Stock ageing (top 50 batches with quantity)</strong></div>';
        if ($rows->isEmpty()) {
            return $html.'<p style="color:#666;">No batches with quantity found.</p>';
        }
        $html .= $this->tableOpen(['Product', 'SKU', 'Batch', 'Qty', 'Age']);
        foreach ($rows as $r) {
            $age = $r->created_at ? Carbon::parse($r->created_at)->diffForHumans() : '-';
            $html .= $this->tableRow([$r->product_name, $r->sku ?? '', $r->batch_number ?? '', (float) $r->quantity, $age]);
        }
        $html .= $this->tableClose();

        return $html;
    }

    private function tableOpen(array $headers): string
    {
        $html = '<table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;width:100%;max-width:700px;font-size:14px;">';
        $html .= '<thead><tr>';
        foreach ($headers as $h) {
            $html .= '<th style="background:#f3f4f6;text-align:left;font-weight:600;">'.htmlspecialchars($h).'</th>';
        }
        $html .= '</tr></thead><tbody>';

        return $html;
    }

    private function tableRow(array $cells): string
    {
        $html = '<tr>';
        foreach ($cells as $c) {
            $html .= '<td>'.htmlspecialchars((string) $c).'</td>';
        }

        return $html.'</tr>';
    }

    private function tableClose(): string
    {
        return '</tbody></table>';
    }

    private function buildPurchaseVsSaleReportHtml(string $dateFrom, string $dateTo): string
    {
        $purchases = DB::table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->join('products', 'purchase_order_items.product_id', '=', 'products.id')
            ->where('purchase_orders.status', PurchaseOrder::STATUS_RECEIVED)
            ->whereNotNull('purchase_orders.received_date')
            ->whereBetween('purchase_orders.received_date', [$dateFrom, $dateTo])
            ->where('purchase_order_items.tenant_id', tenant('id'))
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                DB::raw('SUM(purchase_order_items.quantity) as qty_purchased'),
                DB::raw('SUM(purchase_order_items.total_amount) as amount_purchased')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->get()
            ->keyBy('product_id');

        $sales = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_order_items.tenant_id', tenant('id'))
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                DB::raw('SUM(sales_order_items.quantity) as qty_sold'),
                DB::raw('SUM(sales_order_items.total_amount) as amount_sold')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->get()
            ->keyBy('product_id');

        $productIds = $purchases->keys()->merge($sales->keys())->unique();
        $rows = collect();
        foreach ($productIds as $pid) {
            $p = $purchases->get($pid);
            $s = $sales->get($pid);
            $rows->push((object) [
                'product_name' => $p->product_name ?? $s->product_name,
                'sku' => $p->sku ?? $s->sku,
                'qty_purchased' => $p ? (float) $p->qty_purchased : 0,
                'qty_sold' => $s ? (float) $s->qty_sold : 0,
                'qty_variance' => ($p ? (float) $p->qty_purchased : 0) - ($s ? (float) $s->qty_sold : 0),
                'amount_purchased' => $p ? (float) $p->amount_purchased : 0,
                'amount_sold' => $s ? (float) $s->amount_sold : 0,
            ]);
        }
        $rows = $rows->sortByDesc('amount_sold')->take(20)->values();

        $html = '<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:12px;margin-bottom:16px;"><strong>Purchase vs Sale – '.htmlspecialchars($dateFrom.' to '.$dateTo).'</strong></div>';
        if ($rows->isEmpty()) {
            return $html.'<p style="color:#666;">No purchase or sale data for this period.</p>';
        }
        $html .= $this->tableOpen(['Product', 'SKU', 'Qty Purch', 'Qty Sold', 'Variance', 'Amt Purch', 'Amt Sold']);
        foreach ($rows as $r) {
            $html .= '<tr><td>'.htmlspecialchars($r->product_name).'</td><td>'.htmlspecialchars($r->sku ?? '').'</td>';
            $html .= '<td>'.number_format($r->qty_purchased, 2).'</td><td>'.number_format($r->qty_sold, 2).'</td><td>'.number_format($r->qty_variance, 2).'</td>';
            $html .= '<td>'.number_format($r->amount_purchased, 2).'</td><td>'.number_format($r->amount_sold, 2).'</td></tr>';
        }
        $html .= $this->tableClose();

        return $html;
    }

    private function getDateRangeForSchedule(ScheduledReport $schedule): array
    {
        $now = now();
        switch ($schedule->frequency) {
            case ScheduledReport::FREQUENCY_DAILY:
                $dateFrom = $now->copy()->subDay()->format('Y-m-d');
                $dateTo = $dateFrom;
                break;
            case ScheduledReport::FREQUENCY_WEEKLY:
                $dateFrom = $now->copy()->subWeek()->startOfWeek()->format('Y-m-d');
                $dateTo = $now->copy()->subWeek()->endOfWeek()->format('Y-m-d');
                break;
            case ScheduledReport::FREQUENCY_MONTHLY:
                $dateFrom = $now->copy()->subMonth()->startOfMonth()->format('Y-m-d');
                $dateTo = $now->copy()->subMonth()->endOfMonth()->format('Y-m-d');
                break;
            default:
                $dateFrom = $now->copy()->subMonth()->format('Y-m-d');
                $dateTo = $now->format('Y-m-d');
        }

        return [$dateFrom, $dateTo];
    }

    private function buildSalesReportHtml(string $dateFrom, string $dateTo): string
    {
        $row = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_order_items.tenant_id', tenant('id'))
            ->select(
                DB::raw('SUM(sales_order_items.quantity) as total_quantity_sold'),
                DB::raw('SUM(sales_order_items.total_amount) as total_revenue'),
                DB::raw('SUM(sales_order_items.unit_cost * sales_order_items.quantity) as total_cogs'),
                DB::raw('COUNT(DISTINCT sales_orders.id) as total_orders')
            )
            ->first();

        $revenue = (float) ($row->total_revenue ?? 0);
        $cogs = (float) ($row->total_cogs ?? 0);
        $profit = $revenue - $cogs;
        $margin = $revenue > 0 ? round(($profit / $revenue) * 100, 1) : 0;
        $orders = (int) ($row->total_orders ?? 0);
        $qtySold = (float) ($row->total_quantity_sold ?? 0);

        $html = '<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:12px;margin-bottom:16px;">';
        $html .= '<strong>Summary</strong><br>Orders: '.$orders.' | Qty sold: '.number_format($qtySold, 2).'<br>';
        $html .= 'Revenue: '.number_format($revenue, 2).' | COGS: '.number_format($cogs, 2).' | Profit: '.number_format($profit, 2).' ('.$margin.'% margin)';
        $html .= '</div>';

        return $html;
    }

    private function buildPurchaseReportHtml(string $dateFrom, string $dateTo): string
    {
        $row = DB::table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->where('purchase_orders.status', PurchaseOrder::STATUS_RECEIVED)
            ->whereNotNull('purchase_orders.received_date')
            ->whereBetween('purchase_orders.received_date', [$dateFrom, $dateTo])
            ->where('purchase_order_items.tenant_id', tenant('id'))
            ->select(
                DB::raw('SUM(purchase_order_items.quantity) as total_quantity_purchased'),
                DB::raw('SUM(purchase_order_items.total_amount) as total_cost'),
                DB::raw('COUNT(DISTINCT purchase_orders.id) as total_orders')
            )
            ->first();

        $orders = (int) ($row->total_orders ?? 0);
        $qtyPurchased = (float) ($row->total_quantity_purchased ?? 0);
        $totalCost = (float) ($row->total_cost ?? 0);

        $html = '<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:12px;margin-bottom:16px;">';
        $html .= '<strong>Summary</strong><br>POs received: '.$orders.' | Qty purchased: '.number_format($qtyPurchased, 2).'<br>Total cost: '.number_format($totalCost, 2);
        $html .= '</div>';

        return $html;
    }

    private function buildWarehouseStockReportHtml(): string
    {
        // quantity is signed: positive for in, negative for out/adjustment/transfer
        $rows = DB::table('stock_ledgers')
            ->join('products', 'stock_ledgers.product_id', '=', 'products.id')
            ->join('warehouses', 'stock_ledgers.warehouse_id', '=', 'warehouses.id')
            ->where('stock_ledgers.tenant_id', tenant('id'))
            ->select(
                'products.name as product_name',
                'products.sku',
                'warehouses.name as warehouse_name',
                DB::raw('SUM(stock_ledgers.quantity) as balance')
            )
            ->groupBy('products.id', 'products.name', 'products.sku', 'warehouses.id', 'warehouses.name')
            ->havingRaw('SUM(stock_ledgers.quantity) > 0')
            ->orderBy('warehouses.name')
            ->orderBy('products.name')
            ->limit(100)
            ->get();

        $totalQty = $rows->sum('balance');
        $html = '<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:12px;margin-bottom:16px;"><strong>Summary</strong><br>Lines: '.$rows->count().' | Total quantity: '.number_format($totalQty, 2).'</div>';
        if ($rows->isEmpty()) {
            return $html.'<p style="color:#666;">No stock on hand.</p>';
        }
        $html .= $this->tableOpen(['Product', 'SKU', 'Warehouse', 'Quantity']);
        foreach ($rows as $r) {
            $html .= $this->tableRow([$r->product_name, $r->sku ?? '', $r->warehouse_name, number_format((float) $r->balance, 2)]);
        }
        $html .= $this->tableClose();

        return $html;
    }

    private function buildProductPerformanceReportHtml(string $dateFrom, string $dateTo): string
    {
        $rows = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_order_items.tenant_id', tenant('id'))
            ->select(
                'products.name as product_name',
                'products.sku',
                DB::raw('SUM(sales_order_items.quantity) as total_quantity_sold'),
                DB::raw('SUM(sales_order_items.total_amount) as total_revenue'),
                DB::raw('SUM(sales_order_items.total_amount - (sales_order_items.unit_cost * sales_order_items.quantity)) as total_profit')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderByDesc('total_revenue')
            ->limit(20)
            ->get();

        $html = '<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:12px;margin-bottom:16px;"><strong>Top 20 by revenue</strong></div>';
        if ($rows->isEmpty()) {
            return $html.'<p style="color:#666;">No sales data for this period.</p>';
        }
        $html .= $this->tableOpen(['Product', 'SKU', 'Qty sold', 'Revenue', 'Profit']);
        foreach ($rows as $r) {
            $html .= '<tr><td>'.htmlspecialchars($r->product_name).'</td><td>'.htmlspecialchars($r->sku ?? '').'</td><td>'.(float) $r->total_quantity_sold.'</td><td>'.number_format((float) $r->total_revenue, 2).'</td><td>'.number_format((float) $r->total_profit, 2).'</td></tr>';
        }
        $html .= $this->tableClose();

        return $html;
    }

    private function buildTopCustomersStaffReportHtml(string $dateFrom, string $dateTo): string
    {
        $customers = DB::table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->whereNotNull('sales_orders.customer_id')
            ->select('customers.name', DB::raw('SUM(sales_orders.grand_total) as revenue'), DB::raw('COUNT(*) as orders'))
            ->groupBy('customers.id', 'customers.name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        $staff = DB::table('sales_orders')
            ->leftJoin('users', 'sales_orders.salesperson_id', '=', 'users.id')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->select(DB::raw('COALESCE(users.name, \'Unassigned\') as name'), DB::raw('SUM(sales_orders.grand_total) as revenue'), DB::raw('COUNT(*) as orders'))
            ->groupBy('sales_orders.salesperson_id', 'users.name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        $html = '<p style="margin:0 0 8px 0;"><strong>Top 10 customers</strong></p>';
        if ($customers->isEmpty()) {
            $html .= '<p style="color:#666;">No customer data for this period.</p>';
        } else {
            $html .= $this->tableOpen(['Customer', 'Orders', 'Revenue']);
            foreach ($customers as $c) {
                $html .= $this->tableRow([$c->name, (int) $c->orders, number_format((float) $c->revenue, 2)]);
            }
            $html .= $this->tableClose();
        }
        $html .= '<p style="margin:20px 0 8px 0;"><strong>Top 10 staff</strong></p>';
        if ($staff->isEmpty()) {
            $html .= '<p style="color:#666;">No staff data for this period.</p>';
        } else {
            $html .= $this->tableOpen(['Staff', 'Orders', 'Revenue']);
            foreach ($staff as $s) {
                $html .= $this->tableRow([$s->name, (int) $s->orders, number_format((float) $s->revenue, 2)]);
            }
            $html .= $this->tableClose();
        }

        return $html;
    }

    private function buildSalesReportText(string $dateFrom, string $dateTo): string
    {
        $row = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_order_items.tenant_id', tenant('id'))
            ->select(
                DB::raw('SUM(sales_order_items.quantity) as total_quantity_sold'),
                DB::raw('SUM(sales_order_items.total_amount) as total_revenue'),
                DB::raw('SUM(sales_order_items.unit_cost * sales_order_items.quantity) as total_cogs'),
                DB::raw('COUNT(DISTINCT sales_orders.id) as total_orders')
            )
            ->first();

        $revenue = (float) ($row->total_revenue ?? 0);
        $cogs = (float) ($row->total_cogs ?? 0);
        $profit = $revenue - $cogs;
        $margin = $revenue > 0 ? round(($profit / $revenue) * 100, 1) : 0;

        return 'Orders: '.(int) ($row->total_orders ?? 0)."\nQty sold: ".($row->total_quantity_sold ?? 0)."\nRevenue: ".number_format($revenue, 2)."\nCOGS: ".number_format($cogs, 2)."\nProfit: ".number_format($profit, 2)." ({$margin}% margin)\n";
    }

    private function buildPurchaseReportText(string $dateFrom, string $dateTo): string
    {
        $row = DB::table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->where('purchase_orders.status', PurchaseOrder::STATUS_RECEIVED)
            ->whereNotNull('purchase_orders.received_date')
            ->whereBetween('purchase_orders.received_date', [$dateFrom, $dateTo])
            ->where('purchase_order_items.tenant_id', tenant('id'))
            ->select(
                DB::raw('SUM(purchase_order_items.quantity) as total_quantity_purchased'),
                DB::raw('SUM(purchase_order_items.total_amount) as total_cost'),
                DB::raw('COUNT(DISTINCT purchase_orders.id) as total_orders')
            )
            ->first();

        return 'POs received: '.(int) ($row->total_orders ?? 0)."\nQty purchased: ".($row->total_quantity_purchased ?? 0)."\nTotal cost: ".number_format((float) ($row->total_cost ?? 0), 2)."\n";
    }

    private function buildWarehouseStockReportText(): string
    {
        $rows = DB::table('stock_ledgers')
            ->join('products', 'stock_ledgers.product_id', '=', 'products.id')
            ->join('warehouses', 'stock_ledgers.warehouse_id', '=', 'warehouses.id')
            ->where('stock_ledgers.tenant_id', tenant('id'))
            ->select(
                'products.name as product_name',
                'products.sku',
                'warehouses.name as warehouse_name',
                DB::raw('SUM(stock_ledgers.quantity) as balance')
            )
            ->groupBy('products.id', 'products.name', 'products.sku', 'warehouses.id', 'warehouses.name')
            ->havingRaw('SUM(stock_ledgers.quantity) > 0')
            ->orderBy('warehouses.name')
            ->orderBy('products.name')
            ->limit(100)
            ->get();

        if ($rows->isEmpty()) {
            return "No stock on hand.\n";
        }
        $t = "Product\tSKU\tWarehouse\tQty\n";
        foreach ($rows as $r) {
            $t .= ($r->product_name ?? '')."\t".($r->sku ?? '')."\t".($r->warehouse_name ?? '')."\t".number_format((float) $r->balance, 2)."\n";
        }

        return $t;
    }

    private function buildProductPerformanceReportText(string $dateFrom, string $dateTo): string
    {
        $rows = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_order_items.tenant_id', tenant('id'))
            ->select(
                'products.name as product_name',
                DB::raw('SUM(sales_order_items.quantity) as total_quantity_sold'),
                DB::raw('SUM(sales_order_items.total_amount) as total_revenue'),
                DB::raw('SUM(sales_order_items.total_amount - (sales_order_items.unit_cost * sales_order_items.quantity)) as total_profit')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderByDesc('total_revenue')
            ->limit(20)
            ->get();

        if ($rows->isEmpty()) {
            return "No sales data for this period.\n";
        }
        $t = "Product\tQty\tRevenue\tProfit\n";
        foreach ($rows as $r) {
            $t .= ($r->product_name ?? '')."\t".(float) $r->total_quantity_sold."\t".number_format((float) $r->total_revenue, 2)."\t".number_format((float) $r->total_profit, 2)."\n";
        }

        return $t;
    }

    private function buildStockAgeingReportText(): string
    {
        $rows = DB::table('batches')
            ->join('products', 'batches.product_id', '=', 'products.id')
            ->where('batches.tenant_id', tenant('id'))
            ->where('batches.quantity', '>', 0)
            ->select('products.name as product_name', 'products.sku', 'batches.batch_number', 'batches.quantity', 'batches.created_at')
            ->orderBy('batches.created_at')
            ->limit(50)
            ->get();

        if ($rows->isEmpty()) {
            return "No batches with quantity.\n";
        }
        $t = "Product\tSKU\tBatch\tQty\tAge\n";
        foreach ($rows as $r) {
            $age = $r->created_at ? Carbon::parse($r->created_at)->diffForHumans() : '-';
            $t .= ($r->product_name ?? '')."\t".($r->sku ?? '')."\t".($r->batch_number ?? '')."\t".(float) $r->quantity."\t".$age."\n";
        }

        return $t;
    }

    private function buildTopCustomersStaffReportText(string $dateFrom, string $dateTo): string
    {
        $customers = DB::table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->whereNotNull('sales_orders.customer_id')
            ->select('customers.name', DB::raw('SUM(sales_orders.grand_total) as revenue'), DB::raw('COUNT(*) as orders'))
            ->groupBy('customers.id', 'customers.name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        $staff = DB::table('sales_orders')
            ->leftJoin('users', 'sales_orders.salesperson_id', '=', 'users.id')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->select(DB::raw('COALESCE(users.name, \'Unassigned\') as name'), DB::raw('SUM(sales_orders.grand_total) as revenue'), DB::raw('COUNT(*) as orders'))
            ->groupBy('sales_orders.salesperson_id', 'users.name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        $t = "Top customers:\n";
        foreach ($customers as $c) {
            $t .= '  '.($c->name ?? '').' - '.(int) $c->orders.' orders, '.number_format((float) $c->revenue, 2)."\n";
        }
        $t .= "\nTop staff:\n";
        foreach ($staff as $s) {
            $t .= '  '.($s->name ?? '').' - '.(int) $s->orders.' orders, '.number_format((float) $s->revenue, 2)."\n";
        }

        return $t;
    }

    private function buildPurchaseVsSaleReportText(string $dateFrom, string $dateTo): string
    {
        $purchases = DB::table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->join('products', 'purchase_order_items.product_id', '=', 'products.id')
            ->where('purchase_orders.status', PurchaseOrder::STATUS_RECEIVED)
            ->whereNotNull('purchase_orders.received_date')
            ->whereBetween('purchase_orders.received_date', [$dateFrom, $dateTo])
            ->where('purchase_order_items.tenant_id', tenant('id'))
            ->select('products.id as product_id', 'products.name as product_name', DB::raw('SUM(purchase_order_items.quantity) as qty_purchased'), DB::raw('SUM(purchase_order_items.total_amount) as amount_purchased'))
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->get()
            ->keyBy('product_id');

        $sales = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_order_items.tenant_id', tenant('id'))
            ->select('products.id as product_id', 'products.name as product_name', DB::raw('SUM(sales_order_items.quantity) as qty_sold'), DB::raw('SUM(sales_order_items.total_amount) as amount_sold'))
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->get()
            ->keyBy('product_id');

        $productIds = $purchases->keys()->merge($sales->keys())->unique();
        $rows = collect();
        foreach ($productIds as $pid) {
            $p = $purchases->get($pid);
            $s = $sales->get($pid);
            $rows->push((object) [
                'product_name' => $p->product_name ?? $s->product_name,
                'qty_purchased' => $p ? (float) $p->qty_purchased : 0,
                'qty_sold' => $s ? (float) $s->qty_sold : 0,
                'amount_purchased' => $p ? (float) $p->amount_purchased : 0,
                'amount_sold' => $s ? (float) $s->amount_sold : 0,
            ]);
        }
        $rows = $rows->sortByDesc('amount_sold')->take(20)->values();

        if ($rows->isEmpty()) {
            return "No purchase or sale data for this period.\n";
        }
        $t = "Product\tQty Purchased\tQty Sold\tAmount Purchased\tAmount Sold\n";
        foreach ($rows as $r) {
            $t .= ($r->product_name ?? '')."\t".number_format($r->qty_purchased, 2)."\t".number_format($r->qty_sold, 2)."\t".number_format($r->amount_purchased, 2)."\t".number_format($r->amount_sold, 2)."\n";
        }

        return $t;
    }
}
