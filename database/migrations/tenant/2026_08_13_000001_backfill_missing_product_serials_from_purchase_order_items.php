<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Backfill missing product_serials from purchase_order_items.
 *
 * When a PO is received, serial/IMEI numbers from the PO item's serial_imei
 * field should be created in product_serials. Some older receives skipped
 * this step, leaving cost lookups unable to find the batch-specific cost.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Only run inside a tenant database that has the required tables.
        if (! $this->hasTable('product_serials') || ! $this->hasTable('purchase_order_items')) {
            return;
        }

        $items = DB::table('purchase_order_items')
            ->whereNotNull('serial_imei')
            ->where('serial_imei', '!=', '')
            ->get(['id', 'product_id', 'variant_id', 'serial_imei']);

        foreach ($items as $item) {
            $serials = array_filter(array_map('trim', preg_split('/[\s,]+/', $item->serial_imei)));

            foreach ($serials as $serialNumber) {
                if ($serialNumber === '') {
                    continue;
                }

                $exists = DB::table('product_serials')
                    ->where('serial_number', $serialNumber)
                    ->exists();

                if ($exists) {
                    continue;
                }

                // Find the batch that was created for this PO item.
                $batchId = DB::table('batches')
                    ->where('product_id', $item->product_id)
                    ->where('reference_type', 'App\\Modules\\Purchase\\Models\\PurchaseOrder')
                    ->whereRaw('reference_id = (SELECT purchase_order_id FROM purchase_order_items WHERE id = ?)', [$item->id])
                    ->value('id');

                // Resolve tenant_id from the product.
                $tenantId = DB::table('products')
                    ->where('id', $item->product_id)
                    ->value('tenant_id');

                // Resolve warehouse_id from the batch or the PO.
                $warehouseId = null;
                if ($batchId) {
                    $warehouseId = DB::table('batches')->where('id', $batchId)->value('warehouse_id');
                }
                if (! $warehouseId) {
                    $warehouseId = DB::table('purchase_orders')
                        ->where('id', function ($q) use ($item) {
                            $q->select('purchase_order_id')
                                ->from('purchase_order_items')
                                ->where('id', $item->id)
                                ->limit(1);
                        })
                        ->value('warehouse_id');
                }

                DB::table('product_serials')->insert([
                    'tenant_id' => $tenantId,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'serial_number' => $serialNumber,
                    'status' => 'available',
                    'warehouse_id' => $warehouseId,
                    'batch_id' => $batchId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // This is a data backfill migration; down is a no-op.
    }

    protected function hasTable(string $table): bool
    {
        try {
            return DB::getSchemaBuilder()->hasTable($table);
        } catch (Throwable) {
            return false;
        }
    }
};
