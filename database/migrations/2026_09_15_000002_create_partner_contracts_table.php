<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Get the database connection for this migration.
     */
    protected function getConnectionName(): string
    {
        return config('tenancy.database.central_connection') ?? 'central';
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $schema = Schema::connection($this->getConnectionName());

        if (! $schema->hasTable('partner_contracts')) {
            $schema->create('partner_contracts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('partner_id')->constrained('partners')->onDelete('cascade');
                $table->foreignId('platform_plan_id')->constrained('plans')->onDelete('restrict');
                $table->string('contract_number', 64)->unique();
                $table->decimal('wholesale_price', 12, 2);
                $table->decimal('minimum_retail_price', 12, 2)->default(0.00);
                $table->unsignedSmallInteger('maximum_retail_discount_percent')->default(0);
                $table->unsignedInteger('max_tenants')->default(10);
                $table->json('allowed_modules')->nullable();
                $table->json('resource_ceilings')->nullable();
                $table->string('billing_frequency', 30)->default('monthly');
                $table->string('status', 30)->default('active')->index();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->string('terms_version', 50)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnectionName());
        $schema->dropIfExists('partner_contracts');
    }
};
