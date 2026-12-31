<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface
{
    public function findById(int|string $id): ?User;

    public function search(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function create(array $data): User;

    public function update(User $user, array $data): User;

    public function delete(User $user): bool;

    public function assignRole(User $user, int $roleId): void;

    public function removeRole(User $user, int $roleId): void;

    public function syncPermissions(User $user, array $roleIds): void;

    public function getRoles(): Collection;

    public function getPermissions(): Collection;
}
