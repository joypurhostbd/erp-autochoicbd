<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_order_returns', function (Blueprint $table) {
            $table->string('return_number', 100)->nullable()->after('purchase_order_id');
            $table->string('idempotency_token', 100)->nullable()->after('created_by');
            $table->index('return_number');
            $table->unique('idempotency_token');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_order_returns', function (Blueprint $table) {
            $table->dropIndex(['idempotency_token']);
            $table->dropColumn(['return_number', 'idempotency_token']);
        });
    }
};
