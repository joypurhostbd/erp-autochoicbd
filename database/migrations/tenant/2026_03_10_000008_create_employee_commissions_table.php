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
        if (Schema::hasTable('employees') && ! Schema::hasTable('employee_commissions')) {
            Schema::create('employee_commissions', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->unsignedBigInteger('employee_id')->index();
                $table->unsignedBigInteger('sales_order_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->decimal('order_amount', 15, 2)->default(0);
                $table->decimal('commission_rate', 5, 2)->default(0)->comment('Percentage, e.g. 5.00 for 5%');
                $table->decimal('amount', 15, 2)->default(0);
                $table->string('status', 20)->default('pending')->index(); // pending, paid, cancelled, reversed
                $table->timestamp('paid_at')->nullable();
                $table->unsignedBigInteger('paid_by')->nullable();
                $table->string('notes', 500)->nullable();
                $table->unsignedBigInteger('reverses_commission_id')->nullable()->comment('When set, this record reverses another');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_commissions');
    }
};
