<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A batch number identified a batch, so receiving the same product twice under one batch
     * number merged both receipts into a single row: their costs were averaged together and
     * the newer selling price overwrote the older one. Units bought to sell at 120 then sold
     * at 125 — the very problem per-batch pricing exists to prevent.
     *
     * Adding the receiving document to the key makes each receipt its own row. Two purchase
     * orders may now share a batch number and still keep their own cost and price, while
     * partially receiving one purchase order still adds to the row it already created.
     *
     * COALESCE is needed because Postgres treats NULLs as distinct in a unique index, so
     * batches created outside a purchase order (manual entry, adjustments) would otherwise
     * lose their duplicate protection entirely.
     */
    public function up(): void
    {
        DB::statement('DROP INDEX IF EXISTS batches_unique_simple');
        DB::statement('DROP INDEX IF EXISTS batches_unique_variant');

        DB::statement("CREATE UNIQUE INDEX batches_unique_simple
            ON batches (tenant_id, product_id, warehouse_id, batch_number,
                        COALESCE(reference_type, ''), COALESCE(reference_id, 0))
            WHERE variant_id IS NULL");

        DB::statement("CREATE UNIQUE INDEX batches_unique_variant
            ON batches (tenant_id, product_id, variant_id, warehouse_id, batch_number,
                        COALESCE(reference_type, ''), COALESCE(reference_id, 0))
            WHERE variant_id IS NOT NULL");
    }

    /**
     * Reverse the migrations.
     *
     * Rolling back can fail where two receipts already share a batch number, which is
     * expected: those rows have to be reconciled before the narrower key can apply again.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS batches_unique_simple');
        DB::statement('DROP INDEX IF EXISTS batches_unique_variant');

        DB::statement('CREATE UNIQUE INDEX batches_unique_simple
            ON batches (tenant_id, product_id, warehouse_id, batch_number)
            WHERE variant_id IS NULL');

        DB::statement('CREATE UNIQUE INDEX batches_unique_variant
            ON batches (tenant_id, product_id, variant_id, warehouse_id, batch_number)
            WHERE variant_id IS NOT NULL');
    }
};
