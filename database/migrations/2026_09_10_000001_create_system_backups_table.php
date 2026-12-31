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
        Schema::create('system_backups', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('tenant_id')->nullable()->index(); // NULL = System-wide/Central; string = Specific Tenant ID
            $table->string('name'); // e.g., backup_tenant_pos_inc_2026-09-10_061500
            $table->enum('scope', ['system_wide', 'central_only', 'single_tenant'])->default('system_wide')->index();
            $table->enum('type', ['all', 'db', 'files'])->default('all');
            $table->enum('mode', ['full', 'incremental'])->default('full')->index();

            // Incremental Family Tree / Chain
            $table->foreignId('parent_id')->nullable()->constrained('system_backups')->nullOnDelete();
            $table->uuid('chain_id')->index(); // All backups in a single full->inc chain share this UUID
            $table->integer('chain_sequence')->default(0); // 0 for full base, 1 for inc1, 2 for inc2...

            // Storage Details
            $table->string('disk')->default('local'); // local, ftp, sftp, multi
            $table->string('file_path')->nullable(); // Relative path on local storage if stored locally
            $table->bigInteger('file_size')->default(0); // In bytes
            $table->bigInteger('compressed_size')->default(0); // In bytes
            $table->string('checksum', 64)->nullable(); // SHA-256

            // Metrics & Manifest
            $table->integer('databases_count')->default(0);
            $table->integer('files_count')->default(0);
            $table->integer('files_added_count')->default(0);
            $table->integer('files_modified_count')->default(0);
            $table->integer('files_deleted_count')->default(0);
            $table->json('destinations')->nullable(); // Target destinations with upload status, latencies, and remote paths
            $table->json('manifest')->nullable(); // Merkle/Manifest tree: file hashes, table row counts, DB schema signatures

            // Lifecycle & Execution
            $table->enum('status', ['pending', 'running', 'completed', 'failed'])->default('pending')->index();
            $table->integer('progress_percentage')->default(0);
            $table->string('current_step')->nullable();
            $table->text('error_message')->nullable();
            $table->decimal('duration_seconds', 8, 2)->nullable();

            // Auditability
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
            $table->index(['chain_id', 'chain_sequence']);
            $table->index(['status', 'mode']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_backups');
    }
};
