<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;

class ListTenantOwnersAction extends Action
{
    public function run(array $filters = [], int $perPage = 15): array
    {
        $search = $filters['search'] ?? null;
        $multiStoreOnly = ! empty($filters['multi_store_only']);

        $query = User::on('central')
            ->whereHas('tenants')
            ->withCount('tenants')
            ->with(['tenants' => function ($tQuery) {
                $tQuery->with('domains')->orderBy('created_at', 'desc');
            }])
            ->when($search, function ($q, $search) {
                return $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('tenants', function ($tSub) use ($search) {
                            $tSub->where('id', 'like', "%{$search}%")
                                ->orWhere('admin_email', 'like', "%{$search}%")
                                ->orWhere('contact_email', 'like', "%{$search}%")
                                ->orWhereHas('domains', fn ($dq) => $dq->where('domain', 'like', "%{$search}%"));
                        });
                });
            })
            ->when($multiStoreOnly, function ($q) {
                return $q->has('tenants', '>', 1);
            });

        $owners = $query->orderBy('name', 'asc')->paginate($perPage);

        // Aggregate statistics for summary cards
        $totalOwnersCount = User::on('central')->whereHas('tenants')->count();
        $multiStoreOwnersCount = User::on('central')->has('tenants', '>', 1)->count();
        $totalSubscribedStores = Tenant::count();
        $activeSubscribedStores = Tenant::where('is_active', true)->where('is_suspended', false)->count();

        $summaryStats = [
            'total_owners' => $totalOwnersCount,
            'multi_store_owners' => $multiStoreOwnersCount,
            'total_stores' => $totalSubscribedStores,
            'active_stores' => $activeSubscribedStores,
        ];

        return [
            'owners' => $owners,
            'summaryStats' => $summaryStats,
        ];
    }

    public function htmlResponse($data = null)
    {
        return view('super-admin.tenant-owners', $data ?? []);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json($data, $status);
    }
}
