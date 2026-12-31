<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPartnerTenantsAction extends Action
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function run(int $partnerId, int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Tenant::on('central')
            ->where('partner_id', $partnerId)
            ->with(['domains']);

        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        if (isset($filters['is_suspended'])) {
            $query->where('is_suspended', (bool) $filters['is_suspended']);
        }

        if (! empty($filters['partner_package_id'])) {
            $query->where('partner_package_id', (int) $filters['partner_package_id']);
        }

        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', $search)
                    ->orWhere('admin_name', 'like', $search)
                    ->orWhere('admin_email', 'like', $search)
                    ->orWhereHas('domains', function ($dq) use ($search) {
                        $dq->where('domain', 'like', $search);
                    });
            });
        }

        return $query->latest()->paginate($perPage);
    }
}
