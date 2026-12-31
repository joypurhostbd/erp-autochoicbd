<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('expenses') || ! Schema::hasTable('warehouses')) {
            return;
        }

        // Check if there are any expenses with NULL warehouse_id
        $nullExpenseCount = DB::table('expenses')->whereNull('warehouse_id')->count();
        if ($nullExpenseCount === 0) {
            return;
        }

        // Resolve default or primary warehouse for this tenant
        $defaultWarehouseId = DB::table('warehouses')
            ->where('is_active', true)
            ->where('is_default', true)
            ->value('id')
            ?? DB::table('warehouses')->where('is_active', true)->orderBy('id')->value('id')
            ?? DB::table('warehouses')->orderBy('id')->value('id');

        if ($defaultWarehouseId) {
            DB::table('expenses')
                ->whereNull('warehouse_id')
                ->update(['warehouse_id' => $defaultWarehouseId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Safe, non-destructive migration: no rollback required.
    }
};
