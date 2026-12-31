<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that require cash_register_session_id tracking.
     *
     * @var array<string>
     */
    protected array $targetTables = [
        'payments',
        'sales_orders',
        'expenses',
        'customer_due_transactions',
        'purchase_order_payments',
        'cash_bank_movements',
        'sales_return_refunds',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('cash_register_sessions')) {
            return;
        }

        foreach ($this->targetTables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'cash_register_session_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('cash_register_session_id')
                        ->nullable()
                        ->after('tenant_id')
                        ->constrained('cash_register_sessions')
                        ->nullOnDelete();

                    $table->index(['tenant_id', 'cash_register_session_id']);
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->targetTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'cash_register_session_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->dropIndex(["{$tableName}_tenant_id_cash_register_session_id_index"]);
                    $table->dropConstrainedForeignId('cash_register_session_id');
                });
            }
        }
    }
};
