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
        Schema::create('backup_destinations', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., 'Primary Local Disk', 'JoypurColo Offsite Storage'
            $table->enum('driver', ['local', 'ftp', 'sftp'])->index();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_default')->default(false);

            // Connection Credentials
            $table->string('host')->nullable();
            $table->integer('port')->nullable();
            $table->string('username')->nullable();
            $table->text('password')->nullable(); // Encrypted via Crypt::encryptString
            $table->text('private_key')->nullable(); // Encrypted via Crypt::encryptString
            $table->text('passphrase')->nullable(); // Encrypted via Crypt::encryptString
            $table->string('root_path')->default('/');

            // Driver Specific Flags
            $table->boolean('passive')->default(true); // FTP passive mode
            $table->boolean('ssl')->default(false); // FTPS / SSL mode
            $table->integer('timeout')->default(30); // Seconds

            // Health Diagnostics
            $table->timestamp('last_tested_at')->nullable();
            $table->enum('last_test_status', ['success', 'failed'])->nullable();
            $table->text('last_test_message')->nullable();
            $table->integer('last_latency_ms')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backup_destinations');
    }
};
