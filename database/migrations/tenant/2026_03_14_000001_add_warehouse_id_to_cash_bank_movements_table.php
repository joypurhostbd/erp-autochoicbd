<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_bank_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable()->after('bank_id');
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->onDelete('set null');
            $table->index(['tenant_id', 'warehouse_id', 'transferred_at']);
        });
    }

    public function down(): void
    {
        Schema::table('cash_bank_movements', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropIndex(['tenant_id', 'warehouse_id', 'transferred_at']);
            $table->dropColumn('warehouse_id');
        });
    }
};
