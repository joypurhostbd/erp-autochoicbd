<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->alterDecimalColumns('purchase_order_items', [
            'quantity' => 'DECIMAL(18,4)',
            'received_quantity' => 'DECIMAL(18,4)',
            'subtotal' => 'DECIMAL(18,2)',
            'total_amount' => 'DECIMAL(18,2)',
            'discount_amount' => 'DECIMAL(18,2)',
            'tax_amount' => 'DECIMAL(18,2)',
        ]);

        $this->alterDecimalColumns('purchase_orders', [
            'subtotal' => 'DECIMAL(18,2)',
            'tax_amount' => 'DECIMAL(18,2)',
            'discount_amount' => 'DECIMAL(18,2)',
            'shipping_cost' => 'DECIMAL(18,2)',
            'total_amount' => 'DECIMAL(18,2)',
            'paid_amount' => 'DECIMAL(18,2)',
            'due_amount' => 'DECIMAL(18,2)',
        ]);

        $this->alterDecimalColumns('sales_order_items', [
            'quantity' => 'DECIMAL(18,4)',
            'subtotal' => 'DECIMAL(18,2)',
            'total_amount' => 'DECIMAL(18,2)',
            'discount_amount' => 'DECIMAL(18,2)',
            'tax_amount' => 'DECIMAL(18,2)',
        ]);

        $this->alterDecimalColumns('sales_orders', [
            'subtotal' => 'DECIMAL(18,2)',
            'tax_amount' => 'DECIMAL(18,2)',
            'discount_amount' => 'DECIMAL(18,2)',
            'shipping_cost' => 'DECIMAL(18,2)',
            'total_amount' => 'DECIMAL(18,2)',
            'paid_amount' => 'DECIMAL(18,2)',
            'due_amount' => 'DECIMAL(18,2)',
            'loyalty_points_used' => 'DECIMAL(18,2)',
            'loyalty_points_earned' => 'DECIMAL(18,2)',
            'coupon_discount' => 'DECIMAL(18,2)',
        ]);

        $this->alterDecimalColumns('stock_ledgers', [
            'quantity' => 'DECIMAL(18,4)',
            'balance_quantity' => 'DECIMAL(18,4)',
            'total_cost' => 'DECIMAL(18,2)',
            'balance_cost' => 'DECIMAL(18,2)',
        ]);

        $this->alterDecimalColumns('products', [
            'stock_quantity' => 'DECIMAL(18,4)',
            'min_stock_level' => 'DECIMAL(18,4)',
        ]);

        $this->alterDecimalColumns('batches', [
            'quantity' => 'DECIMAL(18,4)',
        ]);

        $this->alterDecimalColumns('purchase_order_return_items', [
            'quantity' => 'DECIMAL(18,4)',
        ]);
    }

    public function down(): void
    {
        $this->alterDecimalColumns('purchase_order_items', [
            'quantity' => 'DECIMAL(10,2)',
            'received_quantity' => 'DECIMAL(10,2)',
            'subtotal' => 'DECIMAL(10,2)',
            'total_amount' => 'DECIMAL(10,2)',
            'discount_amount' => 'DECIMAL(10,2)',
            'tax_amount' => 'DECIMAL(10,2)',
        ]);

        $this->alterDecimalColumns('purchase_orders', [
            'subtotal' => 'DECIMAL(10,2)',
            'tax_amount' => 'DECIMAL(10,2)',
            'discount_amount' => 'DECIMAL(10,2)',
            'shipping_cost' => 'DECIMAL(10,2)',
            'total_amount' => 'DECIMAL(10,2)',
            'paid_amount' => 'DECIMAL(10,2)',
            'due_amount' => 'DECIMAL(10,2)',
        ]);

        $this->alterDecimalColumns('sales_order_items', [
            'quantity' => 'DECIMAL(10,2)',
            'subtotal' => 'DECIMAL(10,2)',
            'total_amount' => 'DECIMAL(10,2)',
            'discount_amount' => 'DECIMAL(10,2)',
            'tax_amount' => 'DECIMAL(10,2)',
        ]);

        $this->alterDecimalColumns('sales_orders', [
            'subtotal' => 'DECIMAL(10,2)',
            'tax_amount' => 'DECIMAL(10,2)',
            'discount_amount' => 'DECIMAL(10,2)',
            'shipping_cost' => 'DECIMAL(10,2)',
            'total_amount' => 'DECIMAL(10,2)',
            'paid_amount' => 'DECIMAL(10,2)',
            'due_amount' => 'DECIMAL(10,2)',
            'loyalty_points_used' => 'DECIMAL(10,2)',
            'loyalty_points_earned' => 'DECIMAL(10,2)',
            'coupon_discount' => 'DECIMAL(10,2)',
        ]);

        $this->alterDecimalColumns('stock_ledgers', [
            'quantity' => 'DECIMAL(10,2)',
            'balance_quantity' => 'DECIMAL(10,2)',
            'total_cost' => 'DECIMAL(10,2)',
            'balance_cost' => 'DECIMAL(10,2)',
        ]);

        $this->alterDecimalColumns('products', [
            'stock_quantity' => 'DECIMAL(10,2)',
            'min_stock_level' => 'DECIMAL(10,2)',
        ]);

        $this->alterDecimalColumns('batches', [
            'quantity' => 'DECIMAL(10,2)',
        ]);

        $this->alterDecimalColumns('purchase_order_return_items', [
            'quantity' => 'DECIMAL(10,2)',
        ]);
    }

    /**
     * @param  array<string, string>  $columns
     */
    protected function alterDecimalColumns(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $column => $type) {
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }

            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE {$type} USING {$column}::numeric");
        }
    }
};
