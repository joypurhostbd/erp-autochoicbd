<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TenantRepositoryInterface
{
    public function findById(string $id): ?Tenant;

    public function findAll(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function create(array $data): Tenant;

    public function update(Tenant $tenant, array $data): Tenant;

    public function delete(Tenant $tenant): bool;

    public function findWithDomains(string $id): ?Tenant;

    public function suspend(Tenant $tenant, string $reason): Tenant;

    public function activate(Tenant $tenant): Tenant;
}
