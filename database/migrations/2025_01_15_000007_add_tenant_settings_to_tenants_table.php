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
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('plan')->nullable()->after('id'); // basic, pro, enterprise
            $table->boolean('is_active')->default(true)->after('plan');
            $table->boolean('is_suspended')->default(false)->after('is_active');
            $table->string('suspension_reason')->nullable()->after('is_suspended');
            $table->timestamp('trial_ends_at')->nullable()->after('suspension_reason');
            $table->timestamp('subscription_ends_at')->nullable()->after('trial_ends_at');
            $table->json('resource_limits')->nullable()->after('subscription_ends_at'); // user_limit, product_limit, etc.
            $table->json('usage_stats')->nullable()->after('resource_limits'); // Cached usage statistics
            $table->string('contact_email')->nullable()->after('usage_stats');
            $table->string('contact_phone')->nullable()->after('contact_email');
            $table->text('notes')->nullable()->after('contact_phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'plan',
                'is_active',
                'is_suspended',
                'suspension_reason',
                'trial_ends_at',
                'subscription_ends_at',
                'resource_limits',
                'usage_stats',
                'contact_email',
                'contact_phone',
                'notes',
            ]);
        });
    }
};
