<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_bank_movements', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('type', 32); // deposit (cash→bank), withdrawal (bank→cash), add_cash, remove_cash
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->dateTime('transferred_at');
            $table->string('reference_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            // Foreign key is added in a later migration after the banks table exists.
            $table->index(['tenant_id', 'type', 'transferred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_bank_movements');
    }
};
