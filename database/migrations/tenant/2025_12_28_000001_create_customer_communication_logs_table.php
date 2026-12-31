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
        Schema::create('customer_communication_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->string('channel', 32); // sms, email
            $table->string('subject', 500)->nullable();
            $table->text('body')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('status', 32)->default('sent'); // sent, failed, draft
            $table->string('recipient', 255)->nullable(); // phone or email used
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['customer_id', 'created_at']);
            $table->index(['tenant_id', 'channel']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_communication_logs');
    }
};
