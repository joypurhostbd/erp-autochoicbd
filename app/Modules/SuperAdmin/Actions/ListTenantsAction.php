<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\Accounting\Models\Invoice;
use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\TenantUsageService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ListTenantsAction extends Action
{
    public function __construct(
        protected TenantUsageService $usageService,
    ) {}

    public function run(array $filters = [], int $perPage = 20): array
    {
        // Compute tenant counts per owner user
        $userStoreCounts = Tenant::query()
            ->whereNotNull('user_id')
            ->select('user_id', DB::raw('count(*) as total_stores'))
            ->groupBy('user_id')
            ->pluck('total_stores', 'user_id')
            ->toArray();

        // Get list of tenant owner users for filter dropdown
        $tenantOwners = User::on('central')
            ->whereHas('tenants')
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get()
            ->map(function ($ownerUser) use ($userStoreCounts) {
                $ownerUser->owned_stores_count = $userStoreCounts[$ownerUser->id] ?? 0;

                return $ownerUser;
            });

        $search = $filters['search'] ?? null;
        $userId = $filters['user_id'] ?? null;
        $multiStoreOnly = ! empty($filters['multi_store_only']);
        $plan = $filters['plan'] ?? null;
        $status = $filters['status'] ?? null;
        $serverType = $filters['server_type'] ?? null;
        $refreshStats = ! empty($filters['refresh_stats']);

        $query = Tenant::with(['domains', 'owner'])
            ->when($search, function ($q, $search) {
                return $q->where(function ($sub) use ($search) {
                    $sub->where('id', 'like', "%{$search}%")
                        ->orWhere('admin_name', 'like', "%{$search}%")
                        ->orWhere('admin_email', 'like', "%{$search}%")
                        ->orWhere('contact_email', 'like', "%{$search}%")
                        ->orWhereHas('domains', fn ($dq) => $dq->where('domain', 'like', "%{$search}%"))
                        ->orWhereHas('owner', fn ($uq) => $uq->where('email', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
                });
            })
            ->when($userId, fn ($q, $uid) => $q->where('user_id', $uid))
            ->when($multiStoreOnly, function ($q) {
                $multiStoreUserIds = Tenant::query()
                    ->whereNotNull('user_id')
                    ->groupBy('user_id')
                    ->havingRaw('count(*) > 1')
                    ->pluck('user_id');

                return $q->whereIn('user_id', $multiStoreUserIds);
            })
            ->when($plan, fn ($q, $p) => $q->where('plan', $p))
            ->when($serverType === 'dedicated', fn ($q) => $q->where('use_dedicated_server', true))
            ->when($serverType === 'cluster', fn ($q) => $q->where(fn ($sub) => $sub->where('use_dedicated_server', false)->orWhereNull('use_dedicated_server')))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true)->where('is_suspended', false))
            ->when($status === 'suspended', fn ($q) => $q->where('is_suspended', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($status === 'trial', fn ($q) => $q->whereNotNull('trial_ends_at')->where('trial_ends_at', '>', now()))
            ->when($status === 'expired', fn ($q) => $q->whereNotNull('subscription_ends_at')->where('subscription_ends_at', '<', now()));

        $tenants = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Load usage stats, owner store count and invoice info for each tenant
        $tenants->getCollection()->transform(function ($tenant) use ($refreshStats, $userStoreCounts) {
            $userId = $tenant->user_id;
            $tenant->owner_stores_count = $userId ? ($userStoreCounts[$userId] ?? 1) : 1;

            try {
                if (! $tenant->usage_stats || $refreshStats) {
                    $tenant->usage_stats = $this->usageService->getUsageStats($tenant);
                    $tenant->save();
                } else {
                    $tenant->usage_stats = $tenant->usage_stats ?? $this->usageService->getDefaultStats();
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to get stats for tenant '.$tenant->id.' in tenants list: '.$e->getMessage());
                $tenant->usage_stats = $this->usageService->getDefaultStats();
            }

            // Load invoice information
            try {
                $tenant->invoice_info = Invoice::on('central')
                    ->where('tenant_id', $tenant->id)
                    ->orderBy('created_at', 'desc')
                    ->first();
            } catch (\Throwable $e) {
                $tenant->invoice_info = null;
            }

            return $tenant;
        });

        $plans = [Tenant::PLAN_BASIC, Tenant::PLAN_PRO, Tenant::PLAN_ENTERPRISE];

        // Calculate summary statistics
        $summaryStats = [
            'total' => Tenant::count(),
            'active' => Tenant::query()->where('is_active', true)->where('is_suspended', false)->count(),
            'suspended' => Tenant::query()->where('is_suspended', true)->count(),
            'dedicated' => Tenant::query()->where('use_dedicated_server', true)->count(),
            'total_revenue' => 0,
            'total_users' => 0,
            'total_products' => 0,
            'total_orders' => 0,
        ];

        foreach ($tenants->getCollection() as $tenant) {
            $stats = $tenant->usage_stats ?? [];
            $summaryStats['total_revenue'] += $stats['total_revenue'] ?? 0;
            $summaryStats['total_users'] += $stats['users'] ?? 0;
            $summaryStats['total_products'] += $stats['products'] ?? 0;
            $summaryStats['total_orders'] += $stats['total_orders'] ?? 0;
        }

        $dbPrefix = config('tenancy.database.prefix', 'tenant');

        return [
            'tenants' => $tenants,
            'plans' => $plans,
            'summaryStats' => $summaryStats,
            'dbPrefix' => $dbPrefix,
            'tenantOwners' => $tenantOwners,
        ];
    }

    public function htmlResponse($data = null)
    {
        return view('super-admin.tenants', $data ?? []);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json($data, $status);
    }
}
