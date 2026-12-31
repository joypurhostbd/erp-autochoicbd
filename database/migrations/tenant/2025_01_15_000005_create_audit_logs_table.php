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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index(); // Multi-tenant support
            $table->string('user_id')->nullable()->index(); // User who performed the action
            $table->string('user_type')->nullable(); // User type (admin, staff, etc.)
            $table->string('action'); // create, update, delete, view, login, logout, etc.
            $table->string('model_type')->nullable(); // Model class name (Product, Customer, etc.)
            $table->unsignedBigInteger('model_id')->nullable(); // Model ID
            $table->string('model_name')->nullable(); // Human-readable model name
            $table->json('old_values')->nullable(); // Old values before change
            $table->json('new_values')->nullable(); // New values after change
            $table->json('changes')->nullable(); // Diff of changes
            $table->text('description')->nullable(); // Human-readable description
            $table->string('ip_address', 45)->nullable(); // IP address
            $table->text('user_agent')->nullable(); // User agent
            $table->string('route')->nullable(); // Route name/URL
            $table->string('method')->nullable(); // HTTP method (GET, POST, etc.)
            $table->json('request_data')->nullable(); // Request data (for POST/PUT)
            $table->string('status')->default('success'); // success, error, warning
            $table->text('error_message')->nullable(); // Error message if status is error
            $table->timestamps();

            // Indexes
            $table->index(['tenant_id', 'user_id']);
            $table->index(['tenant_id', 'action']);
            $table->index(['tenant_id', 'model_type', 'model_id']);
            $table->index(['tenant_id', 'created_at']);
            $table->index(['tenant_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
