<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
        $connection = $this->getConnectionName();
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('partner_commercial_tiers')) {
            $schema->create('partner_commercial_tiers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('slug', 50)->unique();
                $table->text('description')->nullable();
                $table->unsignedInteger('default_max_tenants_quota')->default(10);
                $table->unsignedSmallInteger('min_wholesale_discount_percent')->default(0);
                $table->string('badge_color', 30)->default('slate');
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });

            // Seed initial baseline commercial tiers
            $now = now();
            DB::connection($connection)->table('partner_commercial_tiers')->insert([
                [
                    'name' => 'Standard Reseller',
                    'slug' => 'standard',
                    'description' => 'Baseline tier for newly onboarded reseller partners.',
                    'default_max_tenants_quota' => 10,
                    'min_wholesale_discount_percent' => 0,
                    'badge_color' => 'slate',
                    'sort_order' => 10,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Silver Partner',
                    'slug' => 'silver',
                    'description' => 'Growing reseller tier with moderate store volume.',
                    'default_max_tenants_quota' => 25,
                    'min_wholesale_discount_percent' => 10,
                    'badge_color' => 'blue',
                    'sort_order' => 20,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Gold Partner',
                    'slug' => 'gold',
                    'description' => 'High-volume enterprise reseller tier with strategic margins.',
                    'default_max_tenants_quota' => 50,
                    'min_wholesale_discount_percent' => 20,
                    'badge_color' => 'amber',
                    'sort_order' => 30,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Platinum Partner',
                    'slug' => 'platinum',
                    'description' => 'Premier flagship partner tier with maximum volume and priority support.',
                    'default_max_tenants_quota' => 100,
                    'min_wholesale_discount_percent' => 30,
                    'badge_color' => 'purple',
                    'sort_order' => 40,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnectionName());
        $schema->dropIfExists('partner_commercial_tiers');
    }
};
