<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Repositories;

use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\SuperAdminAuditLog;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SuperAdminRepository implements SuperAdminRepositoryInterface
{
    /* ── Tenants ─────────────────────────────────────────── */

    public function listTenants(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Tenant::with('domains');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                    ->orWhereHas('domains', function ($dq) use ($search) {
                        $dq->where('domain', 'like', "%{$search}%");
                    });
            });
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        if (isset($filters['is_suspended'])) {
            $query->where('is_suspended', (bool) $filters['is_suspended']);
        }

        return $query->with('domains')->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function findTenantById(string $id): ?Tenant
    {
        return Tenant::with('domains')->find($id);
    }

    public function createTenant(array $data): Tenant
    {
        return Tenant::create($data);
    }

    public function updateTenant(Tenant $tenant, array $data): Tenant
    {
        $tenant->update($data);

        return $tenant->fresh();
    }

    public function deleteTenant(Tenant $tenant): bool
    {
        return (bool) $tenant->delete();
    }

    /* ── Plans ───────────────────────────────────────────── */

    public function listPlans(bool $activeOnly = false): Collection
    {
        $query = Plan::with('modules');
        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->orderBy('sort_order')->get();
    }

    public function findPlanById(int|string $id): ?Plan
    {
        return Plan::with('modules')->find($id);
    }

    public function findPlanBySlug(string $slug): ?Plan
    {
        return Plan::with('modules')->where('slug', $slug)->first();
    }

    public function createPlan(array $data): Plan
    {
        return Plan::create($data);
    }

    public function updatePlan(Plan $plan, array $data): Plan
    {
        $plan->update($data);

        return $plan->fresh();
    }

    public function deletePlan(Plan $plan): bool
    {
        return (bool) $plan->delete();
    }

    /* ── Subscriptions ───────────────────────────────────── */

    public function findActiveSubscriptionByTenant(string $tenantId): ?Subscription
    {
        return Subscription::where('tenant_id', $tenantId)
            ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_TRIAL])
            ->latest('starts_at')
            ->first();
    }

    public function listSubscriptionsForTenant(string $tenantId): Collection
    {
        return Subscription::where('tenant_id', $tenantId)
            ->with('plan')
            ->orderByDesc('created_at')
            ->get();
    }

    public function createSubscription(array $data): Subscription
    {
        return Subscription::create($data);
    }

    public function updateSubscription(Subscription $subscription, array $data): Subscription
    {
        $subscription->update($data);

        return $subscription->fresh();
    }

    public function getDashboardStats(): array
    {
        $totalTenants = Tenant::count();
        $activeTenants = Tenant::where('is_active', true)->where('is_suspended', false)->count();
        $suspendedTenants = Tenant::where('is_suspended', true)->count();
        $trialTenants = Tenant::where('trial_ends_at', '>', now())
            ->whereNull('subscription_ends_at')
            ->count();

        return compact('totalTenants', 'activeTenants', 'suspendedTenants', 'trialTenants');
    }

    public function recordAuditLog(array $data): void
    {
        try {
            if (! Schema::connection('central')->hasTable('super_admin_audit_logs')) {
                return;
            }

            SuperAdminAuditLog::create($data);
        } catch (\Throwable $e) {
            Log::warning('Failed to write superadmin audit log', [
                'message' => $e->getMessage(),
            ]);
        }
    }
}
