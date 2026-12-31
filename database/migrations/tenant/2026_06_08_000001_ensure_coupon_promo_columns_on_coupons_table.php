<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The original add_multi_condition_promo migration (2025_02_16) runs before
     * create_coupons_table (2025_11_21) and exits early when the table does not exist.
     */
    public function up(): void
    {
        if (! Schema::hasTable('coupons')) {
            return;
        }

        Schema::table('coupons', function (Blueprint $table) {
            if (! Schema::hasColumn('coupons', 'minimum_quantity')) {
                $table->unsignedInteger('minimum_quantity')->nullable()->after('minimum_purchase');
            }
            if (! Schema::hasColumn('coupons', 'applicable_customer_groups')) {
                $table->json('applicable_customer_groups')->nullable()->after('loyalty_level');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('coupons')) {
            return;
        }

        Schema::table('coupons', function (Blueprint $table) {
            $drop = [];
            if (Schema::hasColumn('coupons', 'minimum_quantity')) {
                $drop[] = 'minimum_quantity';
            }
            if (Schema::hasColumn('coupons', 'applicable_customer_groups')) {
                $drop[] = 'applicable_customer_groups';
            }
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
