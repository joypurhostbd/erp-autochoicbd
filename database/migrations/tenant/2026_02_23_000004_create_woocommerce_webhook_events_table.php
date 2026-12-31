<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('woocommerce_webhook_events')) {
            return;
        }

        Schema::create('woocommerce_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('event_type', 100)->nullable();
            $table->string('event_id', 120)->nullable();
            $table->string('resource_id', 120)->nullable();
            $table->string('status', 20)->default('received');
            $table->unsignedInteger('attempts')->default(0);
            $table->text('error_message')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
            $table->index(['tenant_id', 'event_type']);
            $table->unique(['tenant_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('woocommerce_webhook_events');
    }
};
