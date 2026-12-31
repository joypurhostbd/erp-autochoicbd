<?php

declare(strict_types=1);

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
        Schema::create('archived_documents', function (Blueprint $table) {
            $table->id();
            $table->morphs('documentable');
            $table->string('document_type', 50)->index();
            $table->string('document_number', 100)->index();
            $table->string('storage_driver', 50)->default('local');
            $table->string('storage_path');
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->string('mime_type', 100)->default('application/pdf');
            $table->string('sha256_hash', 64)->index();
            $table->json('metadata')->nullable();
            $table->boolean('is_locked')->default(true)->index();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();

            $table->index(['document_type', 'document_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('archived_documents');
    }
};
