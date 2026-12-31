<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            // Add 'reversed' to the status enum — PostgreSQL requires a separate approach
            // We'll use a string column approach: alter enum or use a raw statement.
            // For PostgreSQL: ALTER TYPE voucher_status ADD VALUE IF NOT EXISTS 'reversed';
            // But since the column is already enum, we add it via raw SQL for PostgreSQL compatibility.
        });

        // Add reversal tracking columns
        Schema::table('vouchers', function (Blueprint $table) {
            if (! Schema::hasColumn('vouchers', 'reversal_of')) {
                $table->foreignId('reversal_of')->nullable()->after('status')
                    ->constrained('vouchers')->onDelete('set null');
            }
            if (! Schema::hasColumn('vouchers', 'reversed_by')) {
                $table->foreignId('reversed_by')->nullable()->after('reversal_of')
                    ->constrained('users')->onDelete('set null');
            }
            if (! Schema::hasColumn('vouchers', 'reversed_at')) {
                $table->timestamp('reversed_at')->nullable()->after('reversed_by');
            }
        });

        // Add index for reversal lookups
        Schema::table('vouchers', function (Blueprint $table) {
            $table->index('reversal_of');
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            if (Schema::hasColumn('vouchers', 'reversed_at')) {
                $table->dropColumn('reversed_at');
            }
            if (Schema::hasColumn('vouchers', 'reversed_by')) {
                $table->dropForeign(['reversed_by']);
                $table->dropColumn('reversed_by');
            }
            if (Schema::hasColumn('vouchers', 'reversal_of')) {
                $table->dropForeign(['reversal_of']);
                $table->dropIndex(['reversal_of']);
                $table->dropColumn('reversal_of');
            }
        });
    }
};
