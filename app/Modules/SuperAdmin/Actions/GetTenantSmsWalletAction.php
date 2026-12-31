<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\SmsPackage;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantSmsTransaction;
use App\Modules\SuperAdmin\Models\TenantSmsWallet;
use App\Ship\Abstracts\Actions\Action;

class GetTenantSmsWalletAction extends Action
{
    /**
     * Retrieve or auto-initialize central SMS wallet for a tenant.
     *
     * @return array<string, mixed>
     */
    public function run(?string $tenantId = null, bool $paginateTransactions = false, int $perPage = 20): array
    {
        $resolvedTenantId = $tenantId ?: (function_exists('tenant') && tenant() ? (string) tenant('id') : null);

        if (! $resolvedTenantId) {
            return [
                'wallet' => null,
                'packages' => collect(),
                'transactions' => collect(),
                'recent_usage_count' => 0,
            ];
        }

        $tenantModel = Tenant::on('central')->find($resolvedTenantId);
        $planModel = $tenantModel && ! empty($tenantModel->plan)
            ? Plan::on('central')->where('slug', $tenantModel->plan)->first()
            : null;
        $initialCredits = $planModel ? (int) ($planModel->default_sms_credits ?? 50) : 50;

        $packages = SmsPackage::on('central')->where('is_active', true)->orderBy('sort_order')->get();

        // If no packages exist in DB, seed standard defaults
        if ($packages->isEmpty()) {
            SmsPackage::on('central')->create([
                'name' => 'Starter Pack',
                'credits' => 500,
                'price' => 200.00,
                'cost_per_sms' => 0.40,
                'min_amount' => 10.00,
                'max_amount' => 499.00,
                'sort_order' => 1,
            ]);
            SmsPackage::on('central')->create([
                'name' => 'Growth Pack',
                'credits' => 2000,
                'price' => 700.00,
                'cost_per_sms' => 0.35,
                'min_amount' => 500.00,
                'max_amount' => 999.00,
                'sort_order' => 2,
            ]);
            SmsPackage::on('central')->create([
                'name' => 'Enterprise Pack',
                'credits' => 10000,
                'price' => 3000.00,
                'cost_per_sms' => 0.30,
                'min_amount' => 1000.00,
                'max_amount' => null,
                'sort_order' => 3,
            ]);
            $packages = SmsPackage::on('central')->where('is_active', true)->orderBy('sort_order')->get();
        }

        // Dynamically resolve standard SMS rate from linked plan package or active base package
        $defaultRate = $packages->isNotEmpty() && (float) $packages->first()->cost_per_sms > 0
            ? (float) $packages->first()->cost_per_sms
            : 1.00;

        if ($planModel && ! empty($planModel->sms_package_id)) {
            $linkedPackage = $packages->firstWhere('id', $planModel->sms_package_id)
                ?? SmsPackage::on('central')->find($planModel->sms_package_id);
            if ($linkedPackage && (float) $linkedPackage->cost_per_sms > 0) {
                $defaultRate = (float) $linkedPackage->cost_per_sms;
            }
        } elseif ($packages->isNotEmpty() && (float) $packages->first()->cost_per_sms > 0) {
            $defaultRate = (float) $packages->first()->cost_per_sms;
        }

        /** @var TenantSmsWallet $wallet */
        $wallet = TenantSmsWallet::on('central')->firstOrCreate(
            ['tenant_id' => $resolvedTenantId],
            [
                'balance_credits' => $initialCredits,
                'total_credited' => $initialCredits,
                'total_used' => 0,
                'cost_per_sms' => $defaultRate,
                'low_balance_threshold' => 50,
            ]
        );

        // Keep wallet rate in sync if tenant has not done a paid recharge or has a legacy/stale rate
        $hasActivePackageWithThisRate = $packages->contains(function ($pkg) use ($wallet) {
            return abs((float) $pkg->cost_per_sms - (float) $wallet->cost_per_sms) < 0.001;
        });

        $hasPaidRecharge = TenantSmsTransaction::on('central')
            ->where('tenant_id', $resolvedTenantId)
            ->where('type', 'credit')
            ->where('amount', '>', 0)
            ->exists();

        if (! $wallet->wasRecentlyCreated && (! $hasPaidRecharge || ! $hasActivePackageWithThisRate || (float) $wallet->cost_per_sms <= 0)) {
            $wallet->cost_per_sms = $defaultRate;
            $wallet->save();
        }

        $transactionsQuery = TenantSmsTransaction::on('central')
            ->where('tenant_id', $resolvedTenantId)
            ->orderByDesc('id');

        $transactions = $paginateTransactions
            ? $transactionsQuery->paginate($perPage)
            : $transactionsQuery->limit($perPage)->get();

        $recentUsageCount = TenantSmsTransaction::on('central')
            ->where('tenant_id', $resolvedTenantId)
            ->where('type', 'debit')
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('credits');

        return [
            'wallet' => $wallet,
            'packages' => $packages,
            'transactions' => $transactions,
            'recent_usage_count' => (int) $recentUsageCount,
            'tenant_plan' => $planModel,
        ];
    }
}
