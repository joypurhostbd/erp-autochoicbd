<?php

declare(strict_types=1);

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
        if (Schema::hasTable('sales_return_refunds')) {
            Schema::table('sales_return_refunds', function (Blueprint $table) {
                if (! Schema::hasColumn('sales_return_refunds', 'reversal_reason')) {
                    $table->string('reversal_reason', 500)->nullable()->after('status');
                }
                if (! Schema::hasColumn('sales_return_refunds', 'reversed_by')) {
                    $table->foreignId('reversed_by')
                        ->nullable()
                        ->after('reversal_reason')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('sales_return_refunds', 'reversed_at')) {
                    $table->timestamp('reversed_at')->nullable()->after('reversed_by');
                }
                if (! Schema::hasColumn('sales_return_refunds', 'reversal_voucher_id')) {
                    $table->foreignId('reversal_voucher_id')
                        ->nullable()
                        ->after('reversed_at')
                        ->constrained('vouchers')
                        ->nullOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('sales_return_refunds')) {
            Schema::table('sales_return_refunds', function (Blueprint $table) {
                if (Schema::hasColumn('sales_return_refunds', 'reversal_voucher_id')) {
                    $table->dropForeign(['reversal_voucher_id']);
                    $table->dropColumn('reversal_voucher_id');
                }
                if (Schema::hasColumn('sales_return_refunds', 'reversed_by')) {
                    $table->dropForeign(['reversed_by']);
                    $table->dropColumn('reversed_by');
                }
                if (Schema::hasColumn('sales_return_refunds', 'reversed_at')) {
                    $table->dropColumn('reversed_at');
                }
                if (Schema::hasColumn('sales_return_refunds', 'reversal_reason')) {
                    $table->dropColumn('reversal_reason');
                }
            });
        }
    }
};
