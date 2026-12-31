<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('woocommerce_product_mappings')) {
            return;
        }

        Schema::create('woocommerce_product_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('woo_product_id');
            $table->string('woo_sku')->nullable();
            $table->string('sync_direction', 20)->default('two_way'); // pos_to_woo, woo_to_pos, two_way
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'product_id']);
            $table->unique(['tenant_id', 'woo_product_id']);
            $table->index(['tenant_id', 'woo_sku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('woocommerce_product_mappings');
    }
};
