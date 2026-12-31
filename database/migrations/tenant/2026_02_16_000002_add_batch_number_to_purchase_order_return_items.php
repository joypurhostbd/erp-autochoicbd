<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_order_return_items', function (Blueprint $table) {
            $table->string('batch_number', 500)->nullable()->after('serial_imei');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_order_return_items', function (Blueprint $table) {
            $table->dropColumn('batch_number');
        });
    }
};
