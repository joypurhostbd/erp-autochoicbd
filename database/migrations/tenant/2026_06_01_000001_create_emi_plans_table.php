<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emi_plans', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name'); // e.g. "6 Months", "12 Months"
            $table->unsignedSmallInteger('months'); // 3, 6, 12, 24, etc.
            $table->decimal('interest_rate', 5, 2)->default(0); // optional, for profit report
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emi_plans');
    }
};
