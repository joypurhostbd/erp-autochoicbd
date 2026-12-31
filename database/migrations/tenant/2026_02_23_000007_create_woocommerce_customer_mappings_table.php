<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('woocommerce_customer_mappings')) {
            return;
        }

        Schema::create('woocommerce_customer_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('woo_customer_id');
            $table->string('woo_email')->nullable();
            $table->string('woo_phone')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'woo_customer_id']);
            $table->unique(['tenant_id', 'customer_id']);
            $table->index(['tenant_id', 'woo_email']);
            $table->index(['tenant_id', 'woo_phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('woocommerce_customer_mappings');
    }
};
