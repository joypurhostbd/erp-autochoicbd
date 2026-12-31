<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('woocommerce_sync_configs')) {
            return;
        }

        Schema::create('woocommerce_sync_configs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('store_url');
            $table->text('consumer_key');
            $table->text('consumer_secret');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();

            $table->unique('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('woocommerce_sync_configs');
    }
};
