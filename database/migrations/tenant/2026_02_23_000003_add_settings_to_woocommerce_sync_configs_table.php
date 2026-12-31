<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('woocommerce_sync_configs')) {
            return;
        }

        Schema::table('woocommerce_sync_configs', function (Blueprint $table) {
            if (! Schema::hasColumn('woocommerce_sync_configs', 'sync_mode')) {
                $table->string('sync_mode', 20)->default('manual')->after('is_active');
            }
            if (! Schema::hasColumn('woocommerce_sync_configs', 'webhook_secret')) {
                $table->text('webhook_secret')->nullable()->after('sync_mode');
            }
            if (! Schema::hasColumn('woocommerce_sync_configs', 'last_connection_test_at')) {
                $table->timestamp('last_connection_test_at')->nullable()->after('last_sync_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('woocommerce_sync_configs')) {
            return;
        }

        Schema::table('woocommerce_sync_configs', function (Blueprint $table) {
            if (Schema::hasColumn('woocommerce_sync_configs', 'last_connection_test_at')) {
                $table->dropColumn('last_connection_test_at');
            }
            if (Schema::hasColumn('woocommerce_sync_configs', 'webhook_secret')) {
                $table->dropColumn('webhook_secret');
            }
            if (Schema::hasColumn('woocommerce_sync_configs', 'sync_mode')) {
                $table->dropColumn('sync_mode');
            }
        });
    }
};
