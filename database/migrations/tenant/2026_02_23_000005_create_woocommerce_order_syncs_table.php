<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('woocommerce_order_syncs')) {
            return;
        }

        Schema::create('woocommerce_order_syncs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('woo_order_id', 100);
            $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->string('woo_status', 40)->nullable();
            $table->string('sync_status', 20)->default('synced');
            $table->text('last_error')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'woo_order_id']);
            $table->index(['tenant_id', 'sync_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('woocommerce_order_syncs');
    }
};
