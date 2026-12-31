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
        if (Schema::hasTable('sales_returns')) {
            Schema::table('sales_returns', function (Blueprint $table) {
                if (! Schema::hasColumn('sales_returns', 'restock_voucher_id')) {
                    $table->foreignId('restock_voucher_id')
                        ->nullable()
                        ->after('replacement_sales_order_id')
                        ->constrained('vouchers')
                        ->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('sales_return_refunds')) {
            Schema::table('sales_return_refunds', function (Blueprint $table) {
                if (! Schema::hasColumn('sales_return_refunds', 'voucher_id')) {
                    $table->foreignId('voucher_id')
                        ->nullable()
                        ->after('bank_id')
                        ->constrained('vouchers')
                        ->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('customer_due_transactions')) {
            Schema::table('customer_due_transactions', function (Blueprint $table) {
                if (! Schema::hasColumn('customer_due_transactions', 'reference_type')) {
                    $table->string('reference_type', 128)->nullable()->after('payment_bank_id')->index();
                }
                if (! Schema::hasColumn('customer_due_transactions', 'reference_id')) {
                    $table->unsignedBigInteger('reference_id')->nullable()->after('reference_type')->index();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('customer_due_transactions')) {
            Schema::table('customer_due_transactions', function (Blueprint $table) {
                if (Schema::hasColumn('customer_due_transactions', 'reference_id')) {
                    $table->dropColumn('reference_id');
                }
                if (Schema::hasColumn('customer_due_transactions', 'reference_type')) {
                    $table->dropColumn('reference_type');
                }
            });
        }

        if (Schema::hasTable('sales_return_refunds')) {
            Schema::table('sales_return_refunds', function (Blueprint $table) {
                if (Schema::hasColumn('sales_return_refunds', 'voucher_id')) {
                    $table->dropForeign(['voucher_id']);
                    $table->dropColumn('voucher_id');
                }
            });
        }

        if (Schema::hasTable('sales_returns')) {
            Schema::table('sales_returns', function (Blueprint $table) {
                if (Schema::hasColumn('sales_returns', 'restock_voucher_id')) {
                    $table->dropForeign(['restock_voucher_id']);
                    $table->dropColumn('restock_voucher_id');
                }
            });
        }
    }
};
