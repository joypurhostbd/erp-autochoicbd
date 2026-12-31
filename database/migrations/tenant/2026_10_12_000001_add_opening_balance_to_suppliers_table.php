<?php

declare(strict_types=1);

use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\Supplier;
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
        if (Schema::hasTable('suppliers') && ! Schema::hasColumn('suppliers', 'opening_balance')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->decimal('opening_balance', 15, 2)->default(0)->after('credit_limit');
            });
        }

        // Data repair for existing tenant suppliers:
        // Set opening_balance to 0.00 (legacy creation defaulted to 0) and recalculate live balance_due from received POs.
        if (Schema::hasTable('suppliers') && Schema::hasTable('purchase_orders')) {
            $suppliers = Supplier::query()->get();
            foreach ($suppliers as $supplier) {
                $poDue = (float) (PurchaseOrder::query()
                    ->where('supplier_id', $supplier->id)
                    ->where('status', 'received')
                    ->where('due_amount', '>', 0)
                    ->sum('due_amount') ?? 0);

                $supplier->timestamps = false;
                $supplier->update([
                    'opening_balance' => 0.00,
                    'balance_due' => round($poDue, 2),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('suppliers') && Schema::hasColumn('suppliers', 'opening_balance')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->dropColumn(['opening_balance']);
            });
        }
    }
};
