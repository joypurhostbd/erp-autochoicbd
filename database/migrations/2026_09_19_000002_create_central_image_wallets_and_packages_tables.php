<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations on central database.
     */
    public function up(): void
    {
        $schema = Schema::connection('central');

        if (! $schema->hasTable('image_packages')) {
            $schema->create('image_packages', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->integer('credits');
                $table->decimal('price', 15, 2);
                $table->decimal('cost_per_image', 8, 4)->default(5.0000);
                $table->string('badge')->nullable();
                $table->json('features')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('tenant_image_wallets')) {
            $schema->create('tenant_image_wallets', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->unique();
                $table->integer('balance_credits')->default(0);
                $table->integer('total_credited')->default(0);
                $table->integer('total_used')->default(0);
                $table->decimal('cost_per_image', 8, 4)->default(5.0000);
                $table->integer('low_balance_threshold')->default(10);
                $table->boolean('is_auto_recharge')->default(false);
                $table->timestamps();
            });

            // Add non-negative constraint on balance_credits (supported in MySQL 8.0.16+, MariaDB 10.2.1+, SQLite, PostgreSQL)
            try {
                $driver = DB::connection('central')->getDriverName();
                if ($driver === 'sqlite') {
                    // SQLite check constraint is best placed in create or handled via application logic
                } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                    DB::connection('central')->statement('
                        ALTER TABLE tenant_image_wallets 
                        ADD CONSTRAINT check_image_balance_non_negative 
                        CHECK (balance_credits >= 0);
                    ');
                } elseif ($driver === 'pgsql') {
                    DB::connection('central')->statement('
                        ALTER TABLE tenant_image_wallets 
                        ADD CONSTRAINT check_image_balance_non_negative 
                        CHECK (balance_credits >= 0);
                    ');
                }
            } catch (Throwable $e) {
                // Ignore if check constraint not supported by database engine version
            }
        }

        if (! $schema->hasTable('tenant_image_transactions')) {
            $schema->create('tenant_image_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->string('type')->default('credit'); // credit, debit, refund, adjustment
                $table->integer('credits');
                $table->integer('balance_after')->default(0);
                $table->decimal('amount', 15, 2)->default(0.00);
                $table->string('payment_method')->nullable();
                $table->string('reference_id')->nullable();
                $table->text('description')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection('central');
        $schema->dropIfExists('tenant_image_transactions');
        $schema->dropIfExists('tenant_image_wallets');
        $schema->dropIfExists('image_packages');
    }
};
