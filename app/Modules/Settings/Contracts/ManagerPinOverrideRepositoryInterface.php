<?php

declare(strict_types=1);

namespace App\Modules\Settings\Contracts;

use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Settings\Dtos\ManagerPinOverrideDto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ManagerPinOverrideRepositoryInterface
{
    /**
     * Create and persist an override audit log.
     */
    public function create(ManagerPinOverrideDto $dto): ManagerPinOverride;

    /**
     * Get paginated override audit logs with optional filters.
     */
    public function getPaginated(array $filters = [], int $perPage = 20): LengthAwarePaginator;
}
