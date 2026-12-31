<?php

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

    /**
     * Reverse the migrations.
     */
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
