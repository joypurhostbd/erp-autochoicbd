<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds wholesale_selling_price to products and wholesale_price to product_variants.
     * Both columns are nullable and default to NULL, ensuring backward compatibility with existing rows.
     * When NULL, products fall back dynamically to regular selling_price.
     */
    public function up(): void
    {
        // 1. Add wholesale_selling_price to products table
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'wholesale_selling_price')) {
                $table->decimal('wholesale_selling_price', 10, 2)->nullable()->after('selling_price');
            }
        });

        // 2. Add wholesale_price to product_variants table
        Schema::table('product_variants', function (Blueprint $table) {
            if (! Schema::hasColumn('product_variants', 'wholesale_price')) {
                $table->decimal('wholesale_price', 10, 2)->nullable()->after('price');
            }
        });

        // 3. Add PostgreSQL CHECK constraints for data integrity (idempotent)
        if (DB::getDriverName() === 'pgsql') {
            $this->addCheck(
                'products',
                'ck_products_wholesale_selling_price_nonneg',
                'wholesale_selling_price IS NULL OR wholesale_selling_price >= 0'
            );

            $this->addCheck(
                'product_variants',
                'ck_product_variants_wholesale_price_nonneg',
                'wholesale_price IS NULL OR wholesale_price >= 0'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Drop CHECK constraints if on PostgreSQL
        if (DB::getDriverName() === 'pgsql') {
            $this->dropCheck('products', 'ck_products_wholesale_selling_price_nonneg');
            $this->dropCheck('product_variants', 'ck_product_variants_wholesale_price_nonneg');
        }

        // 2. Drop column from product_variants
        Schema::table('product_variants', function (Blueprint $table) {
            if (Schema::hasColumn('product_variants', 'wholesale_price')) {
                $table->dropColumn('wholesale_price');
            }
        });

        // 3. Drop column from products
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'wholesale_selling_price')) {
                $table->dropColumn('wholesale_selling_price');
            }
        });
    }

    /**
     * Add a CHECK constraint to a table (idempotent).
     */
    private function addCheck(string $table, string $constraintName, string $expression): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        DB::statement("
            DO \$\$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM pg_constraint
                    WHERE conname = '{$constraintName}'
                ) THEN
                    ALTER TABLE {$table}
                    ADD CONSTRAINT {$constraintName}
                    CHECK ({$expression});
                END IF;
            END \$\$;
        ");
    }

    /**
     * Drop a CHECK constraint from a table (idempotent).
     */
    private function dropCheck(string $table, string $constraintName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        DB::statement("
            DO \$\$
            BEGIN
                IF EXISTS (
                    SELECT 1 FROM pg_constraint
                    WHERE conname = '{$constraintName}'
                ) THEN
                    ALTER TABLE {$table}
                    DROP CONSTRAINT {$constraintName};
                END IF;
            END \$\$;
        ");
    }
};
