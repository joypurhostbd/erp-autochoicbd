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
        if (Schema::hasTable('purchase_order_payments') && ! Schema::hasColumn('purchase_order_payments', 'bank_id')) {
            Schema::table('purchase_order_payments', function (Blueprint $table) {
                $table->foreignId('bank_id')
                    ->nullable()
                    ->after('payment_method')
                    ->constrained('banks')
                    ->nullOnDelete();

                $table->index(['tenant_id', 'bank_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('purchase_order_payments') && Schema::hasColumn('purchase_order_payments', 'bank_id')) {
            Schema::table('purchase_order_payments', function (Blueprint $table) {
                $table->dropForeign(['bank_id']);
                $table->dropIndex(['tenant_id', 'bank_id']);
                $table->dropColumn('bank_id');
            });
        }
    }
};
