<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Models\PartnerPackage;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPartnerPackagesAction extends Action
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function run(int $partnerId, int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = PartnerPackage::withoutGlobalScopes()
            ->where('partner_id', $partnerId)
            ->with(['modules', 'contract'])
            ->withCount(['tenants', 'modules']);

        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        if (! empty($filters['billing_period'])) {
            $query->where('billing_period', $filters['billing_period']);
        }

        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('slug', 'like', $search)
                    ->orWhere('description', 'like', $search);
            });
        }

        $sortBy = $filters['sort_by'] ?? 'sort_order';
        $sortDirection = $filters['sort_direction'] ?? 'asc';

        return $query->orderBy($sortBy, $sortDirection)->paginate($perPage);
    }
}
