<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Warranty claim workflow: receive from customer → send to supplier → receive from supplier → notify customer → collected.
     */
    public function up(): void
    {
        Schema::table('product_warranties', function (Blueprint $table) {
            $table->string('claim_stage', 50)->nullable()->after('status')->index()
                ->comment('with_customer, received_from_customer, sent_to_supplier, at_supplier, returned_from_supplier, ready_for_pickup, collected');
            $table->foreignId('supplier_id')->nullable()->after('customer_id')->constrained('suppliers')->onDelete('set null');
            $table->timestamp('received_from_customer_at')->nullable();
            $table->text('received_from_customer_notes')->nullable();
            $table->timestamp('sent_to_supplier_at')->nullable();
            $table->text('sent_to_supplier_notes')->nullable();
            $table->timestamp('returned_from_supplier_at')->nullable();
            $table->text('returned_from_supplier_notes')->nullable();
            $table->timestamp('notified_customer_at')->nullable();
            $table->text('notified_customer_notes')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->text('collected_notes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_warranties', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropColumn([
                'claim_stage',
                'supplier_id',
                'received_from_customer_at',
                'received_from_customer_notes',
                'sent_to_supplier_at',
                'sent_to_supplier_notes',
                'returned_from_supplier_at',
                'returned_from_supplier_notes',
                'notified_customer_at',
                'notified_customer_notes',
                'collected_at',
                'collected_notes',
            ]);
        });
    }
};
