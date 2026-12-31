<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->date('payment_due_date')->nullable()->after('expected_delivery_date');
            $table->boolean('is_recurring')->default(false)->after('payment_due_date');
            $table->date('next_renewal_date')->nullable()->after('is_recurring');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn(['payment_due_date', 'is_recurring', 'next_renewal_date']);
        });
    }
};
