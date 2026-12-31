<?php

namespace App\Modules\Sales\Services;

use App\Modules\Sales\Models\SalesOrder;

/**
 * Sales revenue and profit rules:
 * - Gross revenue: completed order total_amount (includes cash and credit/due sales).
 * - Gross profit: full line revenue minus COGS for completed orders (cash + due).
 * - Realized profit: only collected payments count; COGS is proportional to amount paid.
 */
class SalesRevenueService
{
    public const ORDER_TABLE = 'sales_orders';

    /**
     * SQL ratio of payment collected to order total (0..1).
     */
    public static function paymentRatioSql(string $orderTable = self::ORDER_TABLE): string
    {
        return "CASE
            WHEN {$orderTable}.status = 'completed'
                AND {$orderTable}.total_amount > 0
                AND {$orderTable}.paid_amount > 0
            THEN LEAST({$orderTable}.paid_amount, {$orderTable}.total_amount) / {$orderTable}.total_amount
            ELSE 0
        END";
    }

    /**
     * SQL aggregate: gross sales revenue (order total, including unpaid credit/due).
     */
    public static function grossSalesRevenueSumSql(string $orderTable = self::ORDER_TABLE): string
    {
        return "SUM(CASE
            WHEN {$orderTable}.status = 'completed'
            THEN {$orderTable}.total_amount
            ELSE 0
        END)";
    }

    /**
     * SQL aggregate: gross line revenue (no payment scaling).
     */
    public static function grossLineRevenueSumSql(
        string $orderTable = self::ORDER_TABLE,
        string $lineRevenueExpr = 'sales_order_items.total_amount'
    ): string {
        return "SUM(CASE
            WHEN {$orderTable}.status = 'completed'
            THEN ({$lineRevenueExpr})
            ELSE 0
        END)";
    }

    /**
     * SQL aggregate: collected revenue from sales (paid portion only).
     */
    public static function realizedRevenueSumSql(string $orderTable = self::ORDER_TABLE): string
    {
        return "SUM(CASE
            WHEN {$orderTable}.status = 'completed'
                AND {$orderTable}.paid_amount > 0
            THEN LEAST({$orderTable}.paid_amount, {$orderTable}.total_amount)
            ELSE 0
        END)";
    }

    /** @alias realizedRevenueSumSql */
    public static function collectedRevenueSumSql(string $orderTable = self::ORDER_TABLE): string
    {
        return self::realizedRevenueSumSql($orderTable);
    }

    /**
     * SQL aggregate: realized line revenue scaled by payment collected.
     */
    public static function realizedLineRevenueSumSql(
        string $orderTable = self::ORDER_TABLE,
        string $lineRevenueExpr = 'sales_order_items.total_amount'
    ): string {
        $ratio = self::paymentRatioSql($orderTable);

        return "SUM(({$lineRevenueExpr}) * ({$ratio}))";
    }

    /**
     * SQL aggregate: realized COGS scaled by payment collected.
     */
    public static function realizedCogsSumSql(
        string $orderTable = self::ORDER_TABLE,
        string $lineCogsExpr = 'sales_order_items.unit_cost * sales_order_items.quantity'
    ): string {
        $ratio = self::paymentRatioSql($orderTable);

        return "SUM(({$lineCogsExpr}) * ({$ratio}))";
    }

    /**
     * SQL aggregate: realized line profit (revenue - COGS) scaled by payment collected.
     */
    public static function realizedLineProfitSumSql(
        string $orderTable = self::ORDER_TABLE,
        string $lineRevenueExpr = 'sales_order_items.total_amount',
        string $lineCogsExpr = 'sales_order_items.unit_cost * sales_order_items.quantity'
    ): string {
        $ratio = self::paymentRatioSql($orderTable);

        return "SUM((({$lineRevenueExpr}) - ({$lineCogsExpr})) * ({$ratio}))";
    }

    /**
     * SQL aggregate: gross line profit (revenue - COGS) for completed orders.
     * Includes cash and due/credit sales at full order value.
     */
    public static function grossLineProfitSumSql(
        string $orderTable = self::ORDER_TABLE,
        string $lineRevenueExpr = 'sales_order_items.total_amount',
        string $lineCogsExpr = 'sales_order_items.unit_cost * sales_order_items.quantity'
    ): string {
        return "SUM(CASE
            WHEN {$orderTable}.status = 'completed'
            THEN (({$lineRevenueExpr}) - ({$lineCogsExpr}))
            ELSE 0
        END)";
    }

    /**
     * Per-order gross revenue, collected revenue, COGS, profit, and margin.
     *
     * @return array{gross_revenue: float, collected_revenue: float, revenue: float, cogs: float, profit: float, margin: float}
     */
    public static function realizedAmountsForOrder(SalesOrder $order): array
    {
        $order->loadMissing('items');

        $totalCogs = (float) $order->items->sum(
            fn ($item) => (float) $item->unit_cost * (float) $item->quantity
        );
        $paid = (float) $order->paid_amount;
        $total = (float) $order->total_amount;
        $ratio = self::paymentCollectionRatio($order);
        $collectedRevenue = $ratio > 0 ? min($paid, $total) : 0.0;
        $cogs = $totalCogs * $ratio;
        $profit = $collectedRevenue - $cogs;
        $margin = $collectedRevenue > 0 ? ($profit / $collectedRevenue) * 100 : 0.0;

        return [
            'gross_revenue' => round($total, 2),
            'collected_revenue' => round($collectedRevenue, 2),
            'revenue' => round($total, 2),
            'cogs' => round($cogs, 2),
            'profit' => round($profit, 2),
            'margin' => round($margin, 2),
        ];
    }

    public static function paymentCollectionRatio(SalesOrder $order): float
    {
        if ($order->status !== SalesOrder::STATUS_COMPLETED) {
            return 0.0;
        }

        $paid = (float) $order->paid_amount;
        $total = (float) $order->total_amount;

        if ($total <= 0 || $paid <= 0) {
            return 0.0;
        }

        return min($paid, $total) / $total;
    }
}
