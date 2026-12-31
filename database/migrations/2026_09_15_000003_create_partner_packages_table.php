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

        if (! $schema->hasTable('partner_packages')) {
            $schema->create('partner_packages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('partner_id')->constrained('partners')->onDelete('cascade');
                $table->foreignId('partner_contract_id')->constrained('partner_contracts')->onDelete('restrict');
                $table->foreignId('platform_plan_id')->constrained('plans')->onDelete('restrict');
                $table->string('name');
                $table->string('slug');
                $table->text('description')->nullable();
                $table->decimal('retail_price', 12, 2);
                $table->decimal('yearly_price', 12, 2)->nullable();
                $table->string('billing_period', 30)->default('monthly');
                $table->unsignedInteger('trial_days')->default(0);
                $table->unsignedInteger('max_users')->nullable();
                $table->unsignedInteger('max_products')->nullable();
                $table->unsignedInteger('max_warehouses')->nullable();
                $table->unsignedInteger('max_orders_per_month')->nullable();
                $table->unsignedInteger('storage_limit_mb')->nullable();
                $table->unsignedInteger('default_sms_credits')->default(0);
                $table->json('features')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->integer('sort_order')->default(0);
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['partner_id', 'slug']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnectionName());
        $schema->dropIfExists('partner_packages');
    }
};
