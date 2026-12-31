<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            UPDATE product_variants
            SET sku = CONCAT(p.sku, '-V', product_variants.id)
            FROM products p
            WHERE product_variants.product_id = p.id
              AND product_variants.sku IS NULL
        ");

        Schema::table('product_variants', function (Blueprint $table) {
            $table->unique('sku');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('sku')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('sku')->nullable()->change();
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropUnique(['sku']);
        });
    }
};
