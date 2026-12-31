<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations on central database.
     */
    public function up(): void
    {
        $schema = Schema::connection('central');

        if ($schema->hasTable('tenant_sms_wallets')) {
            // Update column default from legacy 0.40 to 0.00
            $schema->table('tenant_sms_wallets', function (Blueprint $table) {
                $table->decimal('cost_per_sms', 8, 4)->default(0.00)->change();
            });

            // Fetch active packages sorted by hierarchy
            $packages = DB::connection('central')->table('sms_packages')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();

            $baseRate = 1.00;
            if ($packages->isNotEmpty()) {
                $baseRate = (float) $packages->first()->cost_per_sms;
            }

            // Sync existing wallets that have legacy 0.40 or 0 rate
            $wallets = DB::connection('central')->table('tenant_sms_wallets')->get();

            foreach ($wallets as $wallet) {
                $tenant = DB::connection('central')->table('tenants')->where('id', $wallet->tenant_id)->first();
                $targetRate = $baseRate;

                if ($tenant && ! empty($tenant->plan)) {
                    $plan = DB::connection('central')->table('plans')->where('slug', $tenant->plan)->first();
                    if ($plan && ! empty($plan->sms_package_id)) {
                        $linkedPkg = $packages->firstWhere('id', $plan->sms_package_id);
                        if ($linkedPkg && (float) $linkedPkg->cost_per_sms > 0) {
                            $targetRate = (float) $linkedPkg->cost_per_sms;
                        }
                    }
                }

                // Check if tenant has any paid recharge transactions
                $hasPaidTransactions = DB::connection('central')->table('tenant_sms_transactions')
                    ->where('tenant_id', $wallet->tenant_id)
                    ->where('type', 'credit')
                    ->where('amount', '>', 0)
                    ->exists();

                // If no paid transactions or current rate is legacy 0.40, sync to target plan rate
                if (! $hasPaidTransactions || abs((float) $wallet->cost_per_sms - 0.40) < 0.001 || (float) $wallet->cost_per_sms <= 0) {
                    DB::connection('central')->table('tenant_sms_wallets')
                        ->where('id', $wallet->id)
                        ->update(['cost_per_sms' => $targetRate]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection('central');

        if ($schema->hasTable('tenant_sms_wallets')) {
            $schema->table('tenant_sms_wallets', function (Blueprint $table) {
                $table->decimal('cost_per_sms', 8, 4)->default(0.40)->change();
            });
        }
    }
};
