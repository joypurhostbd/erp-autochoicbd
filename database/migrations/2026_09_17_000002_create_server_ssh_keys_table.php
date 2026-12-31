<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The database schema connection.
     */
    protected $connection = 'central';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection($this->connection)->create('server_ssh_keys', function (Blueprint $table) {
            $table->id();
            $table->string('username')->index();
            $table->string('name')->nullable();
            $table->text('public_key');
            $table->text('private_key'); // AES-256 encrypted via Crypt::encryptString
            $table->string('fingerprint')->nullable()->index();
            $table->string('key_type', 32)->default('ed25519');
            $table->unsignedInteger('usage_count')->default(1);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('server_ssh_keys');
    }
};
