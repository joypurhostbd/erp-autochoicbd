<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_sync_records', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('provider', 50);
            $table->string('entity_type', 50); // sales_order, voucher, expense
            $table->unsignedBigInteger('entity_id');
            $table->string('external_id')->nullable();
            $table->timestamp('synced_at');
            $table->timestamps();

            $table->unique(['tenant_id', 'provider', 'entity_type', 'entity_id']);
            $table->index(['tenant_id', 'provider', 'entity_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_sync_records');
    }
};
