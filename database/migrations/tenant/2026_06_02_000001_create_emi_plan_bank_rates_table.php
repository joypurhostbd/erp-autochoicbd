<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emi_plan_bank_rates', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('emi_plan_id')->constrained('emi_plans')->cascadeOnDelete();
            $table->foreignId('bank_id')->constrained('banks')->cascadeOnDelete();
            $table->decimal('interest_rate', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['emi_plan_id', 'bank_id']);
            $table->index(['tenant_id', 'emi_plan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emi_plan_bank_rates');
    }
};
