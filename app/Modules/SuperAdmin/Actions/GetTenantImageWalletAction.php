<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\ImagePackage;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantImageTransaction;
use App\Modules\SuperAdmin\Models\TenantImageWallet;
use App\Ship\Abstracts\Actions\Action;

class GetTenantImageWalletAction extends Action
{
    /**
     * Retrieve or auto-initialize central image wallet for a tenant.
     *
     * @return array<string, mixed>
     */
    public function run(?string $tenantId = null, bool $paginateTransactions = false, int $perPage = 20): array
    {
        $resolvedTenantId = $tenantId ?: (function_exists('tenant') && tenant() ? (string) tenant('id') : null);

        $currencySymbol = (string) (env('CURRENCY_SYMBOL') ?: '৳');

        if (! $resolvedTenantId) {
            return [
                'wallet' => null,
                'balance_credits' => 0,
                'cost_per_image' => 5.00,
                'currency_symbol' => $currencySymbol,
                'packages' => collect(),
                'transactions' => collect(),
                'recent_usage_count' => 0,
            ];
        }

        $packages = ImagePackage::on('central')->where('is_active', true)->orderBy('sort_order')->get();

        /** @var TenantImageWallet $wallet */
        $wallet = TenantImageWallet::on('central')->firstOrCreate(
            ['tenant_id' => $resolvedTenantId],
            [
                'balance_credits' => 10, // Give 10 free trial credits on new wallet
                'total_credited' => 10,
                'total_used' => 0,
                'cost_per_image' => 5.0000,
                'low_balance_threshold' => 10,
            ]
        );

        // Record trial transaction if first created
        if ($wallet->wasRecentlyCreated && $wallet->balance_credits > 0) {
            TenantImageTransaction::on('central')->create([
                'tenant_id' => $resolvedTenantId,
                'type' => 'credit',
                'credits' => $wallet->balance_credits,
                'balance_after' => $wallet->balance_credits,
                'amount' => 0.00,
                'payment_method' => 'trial_bonus',
                'reference_id' => 'WELCOME_BONUS',
                'description' => 'Initial welcome bonus credits for AI Image Optimizer',
            ]);
        }

        $query = TenantImageTransaction::on('central')
            ->where('tenant_id', $resolvedTenantId)
            ->orderByDesc('id');

        $transactions = $paginateTransactions
            ? $query->paginate($perPage)
            : $query->limit($perPage)->get();

        $recentUsageCount = (int) TenantImageTransaction::on('central')
            ->where('tenant_id', $resolvedTenantId)
            ->where('type', 'debit')
            ->where('created_at', '>=', now()->subDays(30))
            ->sum('credits');

        return [
            'wallet' => $wallet,
            'balance_credits' => (int) $wallet->balance_credits,
            'cost_per_image' => (float) $wallet->cost_per_image,
            'currency_symbol' => $currencySymbol,
            'packages' => $packages,
            'transactions' => $transactions,
            'recent_usage_count' => $recentUsageCount,
        ];
    }
}
