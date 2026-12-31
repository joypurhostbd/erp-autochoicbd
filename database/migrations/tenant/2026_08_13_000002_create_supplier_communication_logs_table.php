<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_communication_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('supplier_id')->constrained('suppliers')->onDelete('cascade');
            $table->string('channel', 32);
            $table->string('subject', 500)->nullable();
            $table->text('body')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('status', 32)->default('sent');
            $table->string('recipient', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['supplier_id', 'created_at']);
            $table->index(['tenant_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_communication_logs');
    }
};
