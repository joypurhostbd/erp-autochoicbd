<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Add PostgreSQL CHECK constraints for data integrity on critical fields.
 *
 * This is an ADDITIVE migration — it does not modify existing applied migrations.
 * Adds CHECK constraints for:
 *  - Non-negative monetary amounts (>= 0)
 *  - Positive transaction amounts (> 0)
 *  - Valid percentage ranges (0–100)
 *  - Valid status/payment_status strings on sales_orders
 *  - Valid transaction_type and inventory_method on stock_ledgers
 *  - Valid settlement_type / condition / disposition on sales_return_items
 *  - Valid movement type on cash_bank_movements
 */
return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if ($driver !== 'pgsql') {
            return; // CHECK constraints are PostgreSQL-specific here (MySQL enum columns enforce their own)
        }

        // ──────────────────────────────────────────────
        // 1. sales_orders: payment_status is a free-form string — constrain it
        // ──────────────────────────────────────────────
        $this->addCheck('sales_orders', 'ck_sales_orders_payment_status',
            "payment_status IN ('pending', 'partial', 'paid', 'refunded')");

        // ──────────────────────────────────────────────
        // 2. sales_orders: non-negative monetary columns
        // ──────────────────────────────────────────────
        $this->addCheck('sales_orders', 'ck_sales_orders_subtotal_nonneg',
            'subtotal >= 0');
        $this->addCheck('sales_orders', 'ck_sales_orders_discount_amount_nonneg',
            'discount_amount >= 0');
        $this->addCheck('sales_orders', 'ck_sales_orders_tax_amount_nonneg',
            'tax_amount >= 0');
        $this->addCheck('sales_orders', 'ck_sales_orders_shipping_cost_nonneg',
            'shipping_cost >= 0');
        $this->addCheck('sales_orders', 'ck_sales_orders_total_amount_nonneg',
            'total_amount >= 0');
        $this->addCheck('sales_orders', 'ck_sales_orders_paid_amount_nonneg',
            'paid_amount >= 0');
        $this->addCheck('sales_orders', 'ck_sales_orders_due_amount_nonneg',
            'due_amount >= 0');
        $this->addCheck('sales_orders', 'ck_sales_orders_discount_rate_range',
            'discount_rate >= 0 AND discount_rate <= 100');
        $this->addCheck('sales_orders', 'ck_sales_orders_tax_rate_range',
            'tax_rate >= 0 AND tax_rate <= 100');

        // ──────────────────────────────────────────────
        // 3. sales_order_items: non-negative amounts
        // ──────────────────────────────────────────────
        $this->addCheck('sales_order_items', 'ck_soi_quantity_pos',
            'quantity > 0');
        $this->addCheck('sales_order_items', 'ck_soi_unit_price_nonneg',
            'unit_price >= 0');
        $this->addCheck('sales_order_items', 'ck_soi_unit_cost_nonneg',
            'unit_cost >= 0');
        $this->addCheck('sales_order_items', 'ck_soi_subtotal_nonneg',
            'subtotal >= 0');
        $this->addCheck('sales_order_items', 'ck_soi_total_amount_nonneg',
            'total_amount >= 0');

        // ──────────────────────────────────────────────
        // 4. purchase_orders: non-negative monetary columns
        // ──────────────────────────────────────────────
        $this->addCheck('purchase_orders', 'ck_po_subtotal_nonneg',
            'subtotal >= 0');
        $this->addCheck('purchase_orders', 'ck_po_tax_amount_nonneg',
            'tax_amount >= 0');
        $this->addCheck('purchase_orders', 'ck_po_discount_amount_nonneg',
            'discount_amount >= 0');
        $this->addCheck('purchase_orders', 'ck_po_shipping_cost_nonneg',
            'shipping_cost >= 0');
        $this->addCheck('purchase_orders', 'ck_po_total_amount_nonneg',
            'total_amount >= 0');
        $this->addCheck('purchase_orders', 'ck_po_paid_amount_nonneg',
            'paid_amount >= 0');
        $this->addCheck('purchase_orders', 'ck_po_due_amount_nonneg',
            'due_amount >= 0');
        $this->addCheck('purchase_orders', 'ck_po_discount_rate_range',
            'discount_rate >= 0 AND discount_rate <= 100');
        $this->addCheck('purchase_orders', 'ck_po_tax_rate_range',
            'tax_rate >= 0 AND tax_rate <= 100');

        // ──────────────────────────────────────────────
        // 5. purchase_order_items: non-negative amounts
        // ──────────────────────────────────────────────
        $this->addCheck('purchase_order_items', 'ck_poi_quantity_pos',
            'quantity > 0');
        $this->addCheck('purchase_order_items', 'ck_poi_received_quantity_nonneg',
            'received_quantity >= 0');
        $this->addCheck('purchase_order_items', 'ck_poi_unit_cost_nonneg',
            'unit_cost >= 0');
        $this->addCheck('purchase_order_items', 'ck_poi_subtotal_nonneg',
            'subtotal >= 0');
        $this->addCheck('purchase_order_items', 'ck_poi_total_amount_nonneg',
            'total_amount >= 0');

        // ──────────────────────────────────────────────
        // 6. payments: positive amount
        // ──────────────────────────────────────────────
        $this->addCheck('payments', 'ck_payments_amount_pos',
            'amount > 0');

        // ──────────────────────────────────────────────
        // 7. purchase_order_payments: positive amount
        // ──────────────────────────────────────────────
        $this->addCheck('purchase_order_payments', 'ck_pop_amount_pos',
            'amount > 0');

        // ──────────────────────────────────────────────
        // 8. stock_ledgers: non-negative costs & valid transaction_type
        // ──────────────────────────────────────────────
        $this->addCheck('stock_ledgers', 'ck_sl_unit_cost_nonneg',
            'unit_cost >= 0');
        $this->addCheck('stock_ledgers', 'ck_sl_total_cost_nonneg',
            'total_cost >= 0');
        $this->addCheck('stock_ledgers', 'ck_sl_transaction_type_valid',
            "transaction_type IN ('in', 'out', 'adjustment', 'transfer', 'return_in', 'return_out')");
        $this->addCheck('stock_ledgers', 'ck_sl_inventory_method_valid',
            "inventory_method IN ('fifo', 'lifo', 'average')");

        // ──────────────────────────────────────────────
        // 9. batches: non-negative quantity & costs
        // ──────────────────────────────────────────────
        $this->addCheck('batches', 'ck_batches_quantity_nonneg',
            'quantity >= 0');
        $this->addCheck('batches', 'ck_batches_unit_cost_nonneg',
            'unit_cost >= 0');
        $this->addCheck('batches', 'ck_batches_total_cost_nonneg',
            'total_cost >= 0');

        // ──────────────────────────────────────────────
        // 10. products: non-negative prices & stock
        // ──────────────────────────────────────────────
        $this->addCheck('products', 'ck_products_cost_price_nonneg',
            'cost_price >= 0');
        $this->addCheck('products', 'ck_products_selling_price_nonneg',
            'selling_price >= 0');
        $this->addCheck('products', 'ck_products_stock_quantity_nonneg',
            'stock_quantity >= 0');
        $this->addCheck('products', 'ck_products_min_stock_level_nonneg',
            'min_stock_level >= 0');

        // ──────────────────────────────────────────────
        // 11. vouchers: non-negative total_amount
        // ──────────────────────────────────────────────
        $this->addCheck('vouchers', 'ck_vouchers_total_amount_nonneg',
            'total_amount >= 0');

        // ──────────────────────────────────────────────
        // 12. voucher_entries: positive amount
        // ──────────────────────────────────────────────
        $this->addCheck('voucher_entries', 'ck_ve_amount_pos',
            'amount > 0');

        // ──────────────────────────────────────────────
        // 13. ledger_transactions: positive amount
        // ──────────────────────────────────────────────
        $this->addCheck('ledger_transactions', 'ck_lt_amount_pos',
            'amount > 0');

        // ──────────────────────────────────────────────
        // 14. expenses: positive amount
        // ──────────────────────────────────────────────
        $this->addCheck('expenses', 'ck_expenses_amount_pos',
            'amount > 0');

        // ──────────────────────────────────────────────
        // 15. incomes: positive amount
        // ──────────────────────────────────────────────
        $this->addCheck('incomes', 'ck_incomes_amount_pos',
            'amount > 0');

        // ──────────────────────────────────────────────
        // 16. capital_amounts: positive amount
        // ──────────────────────────────────────────────
        $this->addCheck('capital_amounts', 'ck_capital_amounts_amount_pos',
            'amount > 0');

        // ──────────────────────────────────────────────
        // 17. bank_transfers: positive amount
        // ──────────────────────────────────────────────
        $this->addCheck('bank_transfers', 'ck_bank_transfers_amount_pos',
            'amount > 0');

        // ──────────────────────────────────────────────
        // 18. cash_bank_movements: positive amount & valid type
        // ──────────────────────────────────────────────
        $this->addCheck('cash_bank_movements', 'ck_cbm_amount_pos',
            'amount > 0');
        $this->addCheck('cash_bank_movements', 'ck_cbm_type_valid',
            "type IN ('deposit', 'withdrawal', 'add_cash', 'remove_cash')");

        // ──────────────────────────────────────────────
        // 19. sales_returns: non-negative amounts
        // ──────────────────────────────────────────────
        $this->addCheck('sales_returns', 'ck_sr_subtotal_nonneg',
            'subtotal >= 0');
        $this->addCheck('sales_returns', 'ck_sr_net_return_amount_nonneg',
            'net_return_amount >= 0');
        $this->addCheck('sales_returns', 'ck_sr_restocking_fee_nonneg',
            'restocking_fee >= 0');

        // ──────────────────────────────────────────────
        // 20. sales_return_items: non-negative quantities & amounts
        // ──────────────────────────────────────────────
        $this->addCheck('sales_return_items', 'ck_sri_unit_price_nonneg',
            'unit_price >= 0');
        $this->addCheck('sales_return_items', 'ck_sri_unit_cost_nonneg',
            'unit_cost >= 0');
        $this->addCheck('sales_return_items', 'ck_sri_return_quantity_nonneg',
            'return_quantity >= 0');
        $this->addCheck('sales_return_items', 'ck_sri_received_quantity_nonneg',
            'received_quantity >= 0');
        $this->addCheck('sales_return_items', 'ck_sri_inspected_quantity_nonneg',
            'inspected_quantity >= 0');
        $this->addCheck('sales_return_items', 'ck_sri_line_total_nonneg',
            'line_total >= 0');
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if ($driver !== 'pgsql') {
            return;
        }

        $constraints = [
            // sales_orders
            ['sales_orders', 'ck_sales_orders_payment_status'],
            ['sales_orders', 'ck_sales_orders_subtotal_nonneg'],
            ['sales_orders', 'ck_sales_orders_discount_amount_nonneg'],
            ['sales_orders', 'ck_sales_orders_tax_amount_nonneg'],
            ['sales_orders', 'ck_sales_orders_shipping_cost_nonneg'],
            ['sales_orders', 'ck_sales_orders_total_amount_nonneg'],
            ['sales_orders', 'ck_sales_orders_paid_amount_nonneg'],
            ['sales_orders', 'ck_sales_orders_due_amount_nonneg'],
            ['sales_orders', 'ck_sales_orders_discount_rate_range'],
            ['sales_orders', 'ck_sales_orders_tax_rate_range'],
            // sales_order_items
            ['sales_order_items', 'ck_soi_quantity_pos'],
            ['sales_order_items', 'ck_soi_unit_price_nonneg'],
            ['sales_order_items', 'ck_soi_unit_cost_nonneg'],
            ['sales_order_items', 'ck_soi_subtotal_nonneg'],
            ['sales_order_items', 'ck_soi_total_amount_nonneg'],
            // purchase_orders
            ['purchase_orders', 'ck_po_subtotal_nonneg'],
            ['purchase_orders', 'ck_po_tax_amount_nonneg'],
            ['purchase_orders', 'ck_po_discount_amount_nonneg'],
            ['purchase_orders', 'ck_po_shipping_cost_nonneg'],
            ['purchase_orders', 'ck_po_total_amount_nonneg'],
            ['purchase_orders', 'ck_po_paid_amount_nonneg'],
            ['purchase_orders', 'ck_po_due_amount_nonneg'],
            ['purchase_orders', 'ck_po_discount_rate_range'],
            ['purchase_orders', 'ck_po_tax_rate_range'],
            // purchase_order_items
            ['purchase_order_items', 'ck_poi_quantity_pos'],
            ['purchase_order_items', 'ck_poi_received_quantity_nonneg'],
            ['purchase_order_items', 'ck_poi_unit_cost_nonneg'],
            ['purchase_order_items', 'ck_poi_subtotal_nonneg'],
            ['purchase_order_items', 'ck_poi_total_amount_nonneg'],
            // payments
            ['payments', 'ck_payments_amount_pos'],
            // purchase_order_payments
            ['purchase_order_payments', 'ck_pop_amount_pos'],
            // stock_ledgers
            ['stock_ledgers', 'ck_sl_unit_cost_nonneg'],
            ['stock_ledgers', 'ck_sl_total_cost_nonneg'],
            ['stock_ledgers', 'ck_sl_transaction_type_valid'],
            ['stock_ledgers', 'ck_sl_inventory_method_valid'],
            // batches
            ['batches', 'ck_batches_quantity_nonneg'],
            ['batches', 'ck_batches_unit_cost_nonneg'],
            ['batches', 'ck_batches_total_cost_nonneg'],
            // products
            ['products', 'ck_products_cost_price_nonneg'],
            ['products', 'ck_products_selling_price_nonneg'],
            ['products', 'ck_products_stock_quantity_nonneg'],
            ['products', 'ck_products_min_stock_level_nonneg'],
            // vouchers
            ['vouchers', 'ck_vouchers_total_amount_nonneg'],
            // voucher_entries
            ['voucher_entries', 'ck_ve_amount_pos'],
            // ledger_transactions
            ['ledger_transactions', 'ck_lt_amount_pos'],
            // expenses
            ['expenses', 'ck_expenses_amount_pos'],
            // incomes
            ['incomes', 'ck_incomes_amount_pos'],
            // capital_amounts
            ['capital_amounts', 'ck_capital_amounts_amount_pos'],
            // bank_transfers
            ['bank_transfers', 'ck_bank_transfers_amount_pos'],
            // cash_bank_movements
            ['cash_bank_movements', 'ck_cbm_amount_pos'],
            ['cash_bank_movements', 'ck_cbm_type_valid'],
            // sales_returns
            ['sales_returns', 'ck_sr_subtotal_nonneg'],
            ['sales_returns', 'ck_sr_net_return_amount_nonneg'],
            ['sales_returns', 'ck_sr_restocking_fee_nonneg'],
            // sales_return_items
            ['sales_return_items', 'ck_sri_unit_price_nonneg'],
            ['sales_return_items', 'ck_sri_unit_cost_nonneg'],
            ['sales_return_items', 'ck_sri_return_quantity_nonneg'],
            ['sales_return_items', 'ck_sri_received_quantity_nonneg'],
            ['sales_return_items', 'ck_sri_inspected_quantity_nonneg'],
            ['sales_return_items', 'ck_sri_line_total_nonneg'],
        ];

        foreach (array_reverse($constraints) as [$table, $name]) {
            $this->dropCheck($table, $name);
        }
    }

    /**
     * Add a CHECK constraint to a table (idempotent — skips if already exists).
     */
    private function addCheck(string $table, string $constraintName, string $expression): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        DB::statement("
            DO \$\$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM pg_constraint
                    WHERE conname = '{$constraintName}'
                ) THEN
                    ALTER TABLE {$table}
                    ADD CONSTRAINT {$constraintName}
                    CHECK ({$expression});
                END IF;
            END \$\$;
        ");
    }

    /**
     * Drop a CHECK constraint from a table (idempotent).
     */
    private function dropCheck(string $table, string $constraintName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        DB::statement("
            DO \$\$
            BEGIN
                IF EXISTS (
                    SELECT 1 FROM pg_constraint
                    WHERE conname = '{$constraintName}'
                ) THEN
                    ALTER TABLE {$table}
                    DROP CONSTRAINT {$constraintName};
                END IF;
            END \$\$;
        ");
    }
};
