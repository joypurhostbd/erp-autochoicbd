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
     * A batch could not say which variant it held, while its unique key was
     * (tenant, product, warehouse, batch_number). Receiving two variants of one product under
     * the same lot number therefore merged them into a single row: one quantity, one cost and
     * one selling price standing in for two genuinely different things.
     *
     * variant_id is nullable — simple products leave it null, and existing rows stay null so
     * they keep falling back to product/variant level pricing exactly as they do today.
     */
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            if (! Schema::hasColumn('batches', 'variant_id')) {
                $table->foreignId('variant_id')->nullable()->after('product_id')
                    ->constrained('product_variants')->nullOnDelete();
            }
        });

        // The old key has to go, otherwise two variants sharing a lot number still collide.
        // Laravel created it as a table constraint, which owns the index, so the constraint
        // must be dropped rather than the index — DROP INDEX errors with "dependent objects
        // still exist". Older databases may carry a bare index instead, so handle both.
        $old = 'batches_tenant_id_product_id_warehouse_id_batch_number_unique';
        if ($this->constraintExists('batches', $old)) {
            DB::statement("ALTER TABLE batches DROP CONSTRAINT {$old}");
        } elseif ($this->indexExists($old)) {
            DB::statement("DROP INDEX {$old}");
        }

        // Two partial indexes rather than one key including variant_id: Postgres treats NULLs
        // as distinct in a unique index, so a single combined key would silently stop
        // protecting simple products (every variant_id being NULL would count as unique).
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS batches_unique_simple
            ON batches (tenant_id, product_id, warehouse_id, batch_number)
            WHERE variant_id IS NULL');

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS batches_unique_variant
            ON batches (tenant_id, product_id, variant_id, warehouse_id, batch_number)
            WHERE variant_id IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS batches_unique_simple');
        DB::statement('DROP INDEX IF EXISTS batches_unique_variant');

        Schema::table('batches', function (Blueprint $table) {
            if (Schema::hasColumn('batches', 'variant_id')) {
                $table->dropForeign(['variant_id']);
                $table->dropColumn('variant_id');
            }
        });

        // Restoring the old key can fail if variant rows sharing a lot number now exist;
        // that is expected, and the data has to be reconciled before rolling back.
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS batches_tenant_id_product_id_warehouse_id_batch_number_unique
            ON batches (tenant_id, product_id, warehouse_id, batch_number)');
    }

    private function indexExists(string $name): bool
    {
        return DB::selectOne('SELECT 1 FROM pg_indexes WHERE indexname = ?', [$name]) !== null;
    }

    private function constraintExists(string $table, string $name): bool
    {
        return DB::selectOne(
            'SELECT 1 FROM pg_constraint c JOIN pg_class t ON t.oid = c.conrelid
             WHERE t.relname = ? AND c.conname = ?',
            [$table, $name]
        ) !== null;
    }
};
