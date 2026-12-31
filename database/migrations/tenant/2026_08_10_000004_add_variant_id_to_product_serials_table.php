<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A serial knew its product and its batch but not its variant, so scanning a unit of a
     * variable product could not say which variant it actually was. That makes it impossible
     * to price or cost the unit correctly, and lets a cashier scan one variant's serial and
     * ring it up as another.
     *
     * Nullable: simple products leave it null, and serials created before this stay null.
     */
    public function up(): void
    {
        Schema::table('product_serials', function (Blueprint $table) {
            if (! Schema::hasColumn('product_serials', 'variant_id')) {
                $table->foreignId('variant_id')->nullable()->after('product_id')
                    ->constrained('product_variants')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_serials', function (Blueprint $table) {
            if (Schema::hasColumn('product_serials', 'variant_id')) {
                $table->dropForeign(['variant_id']);
                $table->dropColumn('variant_id');
            }
        });
    }
};
