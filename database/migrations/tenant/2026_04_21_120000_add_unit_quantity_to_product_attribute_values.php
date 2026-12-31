<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_attribute_values', function (Blueprint $table) {
            if (! Schema::hasColumn('product_attribute_values', 'unit_quantity')) {
                $table->decimal('unit_quantity', 12, 4)->default(1)->after('display_value');
            }
        });

        DB::table('product_attribute_values')
            ->whereNull('unit_quantity')
            ->update(['unit_quantity' => 1]);
    }

    public function down(): void
    {
        Schema::table('product_attribute_values', function (Blueprint $table) {
            if (Schema::hasColumn('product_attribute_values', 'unit_quantity')) {
                $table->dropColumn('unit_quantity');
            }
        });
    }
};
