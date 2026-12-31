<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index(); // Multi-tenant support
            $table->string('key')->unique(); // Setting key (e.g., 'manager_pin', 'points_per_sale', etc.)
            $table->text('value')->nullable(); // Setting value (JSON or plain text)
            $table->string('type')->default('string'); // string, integer, boolean, json, etc.
            $table->text('description')->nullable();
            $table->string('group')->default('general'); // general, security, loyalty, etc.
            $table->timestamps();

            // Indexes
            $table->index(['tenant_id', 'key']);
            $table->index(['tenant_id', 'group']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
