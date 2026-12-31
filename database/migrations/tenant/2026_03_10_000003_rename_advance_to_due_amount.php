<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('customers', 'advance_balance')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->renameColumn('advance_balance', 'due_balance');
            });
        }
        if (Schema::hasTable('customer_advance_payments')) {
            Schema::rename('customer_advance_payments', 'customer_due_transactions');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('customers', 'due_balance')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->renameColumn('due_balance', 'advance_balance');
            });
        }
        if (Schema::hasTable('customer_due_transactions')) {
            Schema::rename('customer_due_transactions', 'customer_advance_payments');
        }
    }
};
