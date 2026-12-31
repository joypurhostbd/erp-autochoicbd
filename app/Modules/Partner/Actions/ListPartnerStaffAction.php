<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Models\PartnerUser;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPartnerStaffAction extends Action
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function run(int $partnerId, int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = PartnerUser::where('partner_id', $partnerId);

        if (! empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('email', 'like', $search);
            });
        }

        return $query->latest()->paginate($perPage);
    }
}
