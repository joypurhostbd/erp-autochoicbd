<?php

declare(strict_types=1);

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
        Schema::create('document_retention_policies', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 50)->unique();
            $table->unsignedInteger('retention_period_days')->default(2555); // Default 7 years (2555 days)
            $table->string('retention_basis', 50)->default('creation_date'); // creation_date, fiscal_year_end
            $table->boolean('legal_hold')->default(false);
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_until')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_retention_policies');
    }
};
