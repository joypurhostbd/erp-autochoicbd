<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add optimistic locking version columns to high-contention tables.
 *
 * These tables are the most contention-prone in the ERP:
 *  - sales_orders   (POS concurrent edits, void, suspend)
 *  - purchase_orders (receive/approve workflow)
 *  - products        (stock quantity updates from multiple POS terminals)
 *  - payments        (duplicate payment prevention)
 *  - stock_ledgers   (concurrent stock movements)
 *
 * The `version` column defaults to 0 and is incremented by the application
 * layer (OptimisticLock trait) on every save. Concurrent writers will detect
 * a stale version and retry or fail gracefully.
 *
 * This is an ADDITIVE migration — no existing columns or data are modified.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'sales_orders',
            'purchase_orders',
            'products',
            'payments',
            'stock_ledgers',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'version')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->unsignedInteger('version')->default(0)->after('id');
                });
            }
        }
    }

    public function down(): void
    {
        $tables = [
            'stock_ledgers',
            'payments',
            'products',
            'purchase_orders',
            'sales_orders',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'version')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropColumn('version');
                });
            }
        }
    }
};
