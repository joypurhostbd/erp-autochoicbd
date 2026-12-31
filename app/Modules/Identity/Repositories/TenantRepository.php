<?php

declare(strict_types=1);

namespace App\Modules\Identity\Repositories;

use App\Modules\Identity\Contracts\TenantRepositoryInterface;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TenantRepository implements TenantRepositoryInterface
{
    public function findById(string $id): ?Tenant
    {
        return Tenant::find($id);
    }

    public function findAll(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Tenant::query()->with('domains');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                    ->orWhere('contact_email', 'like', "%{$search}%")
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

        if (! empty($filters['plan'])) {
            $query->where('plan', $filters['plan']);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function create(array $data): Tenant
    {
        return Tenant::create($data);
    }

    public function update(Tenant $tenant, array $data): Tenant
    {
        $tenant->update($data);

        return $tenant->fresh();
    }

    public function delete(Tenant $tenant): bool
    {
        return (bool) $tenant->delete();
    }

    public function findWithDomains(string $id): ?Tenant
    {
        return Tenant::with('domains')->find($id);
    }

    public function suspend(Tenant $tenant, string $reason): Tenant
    {
        $tenant->update([
            'is_suspended' => true,
            'suspension_reason' => $reason,
        ]);

        return $tenant->fresh();
    }

    public function activate(Tenant $tenant): Tenant
    {
        $tenant->update([
            'is_suspended' => false,
            'suspension_reason' => null,
            'is_active' => true,
        ]);

        return $tenant->fresh();
    }
}
