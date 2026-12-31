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
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'warranty')) {
                $table->string('warranty', 255)->nullable()->after('description');
            }
        });

        if (Schema::hasTable('product_serials')) {
            return;
        }

        Schema::create('product_serials', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->string('serial_number', 255); // Serial number or email per unit
            $table->string('status', 32)->default('available'); // available, sold, returned
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->onDelete('set null');
            $table->unsignedBigInteger('sales_order_item_id')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'product_id', 'serial_number']);
            $table->index(['tenant_id', 'product_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'warranty')) {
                $table->dropColumn('warranty');
            }
        });
        Schema::dropIfExists('product_serials');
    }
};
