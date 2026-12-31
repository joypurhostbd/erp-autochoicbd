<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->string('payment_type', 20)->default('full')->after('payment_method'); // full, partial, emi
            $table->foreignId('emi_plan_id')->nullable()->after('payment_type')->constrained('emi_plans')->nullOnDelete();
            $table->decimal('down_payment', 12, 2)->default(0)->after('emi_plan_id');
            $table->decimal('emi_monthly_amount', 12, 2)->nullable()->after('down_payment');
            $table->date('emi_next_due_date')->nullable()->after('emi_monthly_amount');
            $table->decimal('emi_remaining_balance', 12, 2)->nullable()->after('emi_next_due_date');
        });
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropForeign(['emi_plan_id']);
            $table->dropColumn([
                'payment_type',
                'emi_plan_id',
                'down_payment',
                'emi_monthly_amount',
                'emi_next_due_date',
                'emi_remaining_balance',
            ]);
        });
    }
};
