<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('woocommerce_order_mappings')) {
            return;
        }

        Schema::create('woocommerce_order_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('sales_order_id')->nullable();
            $table->unsignedBigInteger('woo_order_id');
            $table->string('woo_order_number')->nullable();
            $table->string('woo_status', 30)->nullable();
            $table->string('pos_status', 30)->nullable();
            $table->decimal('woo_total', 20, 4)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'woo_order_id']);
            $table->unique(['tenant_id', 'sales_order_id']);
            $table->index(['tenant_id', 'woo_order_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('woocommerce_order_mappings');
    }
};
