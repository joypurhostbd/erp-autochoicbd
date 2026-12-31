<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outbox_events', function (Blueprint $table) {
            $table->unsignedInteger('retry_count')->default(0)->after('error_message');
            $table->unsignedTinyInteger('max_retries')->default(5)->after('retry_count');
            $table->timestamp('next_retry_at')->nullable()->after('max_retries');

            $table->index(['status', 'next_retry_at'], 'outbox_status_retry_idx');
        });
    }

    public function down(): void
    {
        Schema::table('outbox_events', function (Blueprint $table) {
            $table->dropIndex('outbox_status_retry_idx');
            $table->dropColumn(['retry_count', 'max_retries', 'next_retry_at']);
        });
    }
};
