<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('central')->create('support_requests', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('tenant_name')->nullable();
            $table->string('tenant_contact_email')->nullable();
            $table->string('tenant_contact_phone')->nullable();
            $table->string('requester_name')->nullable();
            $table->string('requester_email')->nullable();
            $table->string('subject');
            $table->text('message');
            $table->string('status', 30)->default('open')->index();
            $table->text('admin_reply')->nullable();
            $table->unsignedBigInteger('replied_by')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'created_at'], 'support_requests_tenant_status_idx');
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('support_requests');
    }
};
