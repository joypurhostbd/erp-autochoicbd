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
        Schema::create('sales_returns', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('return_number', 64)->index();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->onDelete('restrict');
            $table->foreignId('replacement_sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('restrict');
            $table->string('status', 32)->default('draft')->index(); // draft, pending_approval, approved, received, partially_received, inspected, partially_inspected, refunded, partially_refunded, completed, rejected, cancelled
            $table->string('return_mode', 32)->default('refund'); // refund, exchange, store_credit, mixed
            $table->string('reason_summary', 255)->nullable();
            $table->text('customer_note')->nullable();
            $table->text('staff_note')->nullable();
            $table->text('qc_note')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_deduction', 12, 2)->default(0);
            $table->decimal('tax_adjustment', 12, 2)->default(0);
            $table->decimal('restocking_fee', 12, 2)->default(0);
            $table->decimal('net_return_amount', 12, 2)->default(0);
            $table->boolean('is_stock_posted')->default(false);
            $table->timestamp('stock_posted_at')->nullable();
            $table->unsignedBigInteger('stock_posted_by')->nullable();
            $table->string('idempotency_token', 128)->nullable()->index();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->unsignedBigInteger('received_by')->nullable();
            $table->unsignedBigInteger('inspected_by')->nullable();
            $table->unsignedBigInteger('refunded_by')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->unsignedBigInteger('rejected_by')->nullable();

            $table->timestamp('approved_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('inspected_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('rejected_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'sales_order_id']);
            $table->index(['tenant_id', 'customer_id']);
            $table->index(['tenant_id', 'status']);
            $table->unique(['tenant_id', 'return_number']);
        });

        Schema::create('sales_return_items', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('sales_return_id')->constrained('sales_returns')->onDelete('cascade');
            $table->foreignId('sales_order_item_id')->constrained('sales_order_items')->onDelete('restrict');
            $table->foreignId('product_id')->constrained('products')->onDelete('restrict');
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('batches')->nullOnDelete();
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->decimal('return_quantity', 12, 2)->default(0);
            $table->decimal('received_quantity', 12, 2)->default(0);
            $table->decimal('inspected_quantity', 12, 2)->default(0);
            $table->decimal('stock_posted_quantity', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2)->default(0);
            $table->string('settlement_type', 32)->default('refund'); // refund, exchange, store_credit
            $table->string('condition', 32)->nullable(); // sellable, open_box, refurbishable, damaged, defective, scrap
            $table->string('disposition', 32)->nullable(); // restore_to_stock, damaged_inventory, qc_quarantine, scrap
            $table->string('serial_imei', 255)->nullable();
            $table->string('return_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'sales_return_id']);
            $table->index(['tenant_id', 'product_id']);
            $table->index(['tenant_id', 'serial_imei']);
        });

        Schema::create('sales_return_refunds', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('sales_return_id')->constrained('sales_returns')->onDelete('cascade');
            $table->foreignId('original_payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->string('payment_method', 32)->default('cash'); // cash, bank, mobile_wallet, store_credit
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('reference_no', 128)->nullable();
            $table->string('status', 32)->default('completed'); // pending, processing, completed, failed, cancelled, reversed
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'sales_return_id']);
            $table->index(['tenant_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_return_refunds');
        Schema::dropIfExists('sales_return_items');
        Schema::dropIfExists('sales_returns');
    }
};
