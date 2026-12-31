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
        if (Schema::hasTable('employee_commissions')) {
            Schema::table('employee_commissions', function (Blueprint $table) {
                if (! Schema::hasColumn('employee_commissions', 'payment_reference')) {
                    $table->string('payment_reference', 100)->nullable()->after('payment_bank_id');
                }
                if (! Schema::hasColumn('employee_commissions', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('payment_reference');
                }
                if (! Schema::hasColumn('employee_commissions', 'cancelled_by')) {
                    $table->unsignedBigInteger('cancelled_by')->nullable()->after('cancelled_at');
                }
                if (! Schema::hasColumn('employee_commissions', 'cancellation_reason')) {
                    $table->string('cancellation_reason', 500)->nullable()->after('cancelled_by');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('employee_commissions')) {
            Schema::table('employee_commissions', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('employee_commissions', 'payment_reference')) {
                    $columns[] = 'payment_reference';
                }
                if (Schema::hasColumn('employee_commissions', 'cancelled_at')) {
                    $columns[] = 'cancelled_at';
                }
                if (Schema::hasColumn('employee_commissions', 'cancelled_by')) {
                    $columns[] = 'cancelled_by';
                }
                if (Schema::hasColumn('employee_commissions', 'cancellation_reason')) {
                    $columns[] = 'cancellation_reason';
                }
                if (! empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
