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
        Schema::table('vouchers', function (Blueprint $table) {
            if (! Schema::hasColumn('vouchers', 'posted_by')) {
                $table->foreignId('posted_by')->nullable()->after('approved_at')->constrained('users')->onDelete('set null');
            }
            if (! Schema::hasColumn('vouchers', 'posted_at')) {
                $table->timestamp('posted_at')->nullable()->after('posted_by');
            }
            if (! Schema::hasColumn('vouchers', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('tenant_id')->constrained('users')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            if (Schema::hasColumn('vouchers', 'posted_by')) {
                $table->dropForeign(['posted_by']);
                $table->dropColumn('posted_by');
            }
            if (Schema::hasColumn('vouchers', 'posted_at')) {
                $table->dropColumn('posted_at');
            }
            if (Schema::hasColumn('vouchers', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }
        });
    }
};
