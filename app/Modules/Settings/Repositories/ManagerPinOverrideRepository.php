<?php

declare(strict_types=1);

namespace App\Modules\Settings\Repositories;

use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Settings\Contracts\ManagerPinOverrideRepositoryInterface;
use App\Modules\Settings\Dtos\ManagerPinOverrideDto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ManagerPinOverrideRepository implements ManagerPinOverrideRepositoryInterface
{
    public function create(ManagerPinOverrideDto $dto): ManagerPinOverride
    {
        return ManagerPinOverride::create([
            'tenant_id' => tenant('id'),
            'action_type' => $dto->actionType,
            'reference_type' => $dto->referenceType,
            'reference_id' => $dto->referenceId,
            'user_id' => $dto->userId ?? (auth()->check() ? auth()->id() : null),
            'manager_id' => $dto->managerId,
            'pin_used' => $dto->pinUsed ? '****' : null,
            'reason' => $dto->reason,
            'old_values' => $dto->oldValues,
            'new_values' => $dto->newValues,
            'ip_address' => $dto->ipAddress ?? request()->ip(),
            'user_agent' => $dto->userAgent ?? request()->userAgent(),
        ]);
    }

    public function getPaginated(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = ManagerPinOverride::with('user', 'manager');

        if (! empty($filters['action_type'])) {
            $query->where('action_type', $filters['action_type']);
        }

        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }
}
