<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\Accounting\Models\Invoice;
use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

class GetClientDashboardAction extends Action
{
    /**
     * Get fleet dashboard data for the authenticated tenant owner.
     *
     * @return array<string, mixed>
     */
    public function run(User $user): array
    {
        $isSuperAdmin = method_exists($user, 'isSuperAdmin') ? $user->isSuperAdmin() : (bool) ($user->is_super_admin ?? false);

        // Fetch tenants belonging to this user
        $tenantsQuery = Tenant::on('central')->with(['domains', 'subscriptions.plan']);

        if (! $isSuperAdmin) {
            $tenantsQuery->ownedBy($user);
        }

        /** @var Collection<int, Tenant> $tenants */
        $tenants = $tenantsQuery->orderByDesc('created_at')->get();
        $tenantIds = $tenants->pluck('id')->toArray();

        // Calculate KPI Metrics
        $totalStores = $tenants->count();
        $activeStores = $tenants->where('is_active', true)->where('is_suspended', false)->count();
        $trialStores = $tenants->filter(fn (Tenant $t) => $t->isOnTrial())->count();
        $suspendedStores = $tenants->where('is_suspended', true)->count();

        // Monthly Subscription Commitment
        $monthlyBillingTotal = 0.0;
        foreach ($tenants as $tenant) {
            $plan = null;
            if ($tenant->plan) {
                $plan = Plan::on('central')->where('slug', $tenant->plan)->first();
            }
            if ($plan) {
                $monthlyBillingTotal += (float) $plan->price;
            }
        }

        // Fetch Invoices for Owner's Tenants
        $invoicesQuery = Invoice::on('central')
            ->where(function ($q) use ($tenantIds, $user) {
                if (! empty($tenantIds)) {
                    $q->whereIn('tenant_id', $tenantIds);
                }
                $q->orWhere('billing_email', $user->email);
            });

        $recentInvoices = $invoicesQuery->orderByDesc('created_at')->limit(10)->get();
        $unpaidInvoicesCount = $invoicesQuery->where('status', '!=', Invoice::STATUS_PAID)->count();
        $unpaidInvoicesAmount = (float) $invoicesQuery->where('status', '!=', Invoice::STATUS_PAID)->sum('due_amount');

        // All available plans for upgrade selection
        $availablePlans = Plan::on('central')->where('is_active', true)->orderBy('price')->get();

        return [
            'user' => $user,
            'tenants' => $tenants,
            'total_stores' => $totalStores,
            'active_stores' => $activeStores,
            'trial_stores' => $trialStores,
            'suspended_stores' => $suspendedStores,
            'monthly_billing_total' => $monthlyBillingTotal,
            'recent_invoices' => $recentInvoices,
            'unpaid_invoices_count' => $unpaidInvoicesCount,
            'unpaid_invoices_amount' => $unpaidInvoicesAmount,
            'available_plans' => $availablePlans,
        ];
    }
}
