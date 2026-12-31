<?php

declare(strict_types=1);

namespace App\Modules\Identity\Repositories;

use App\Modules\Identity\Contracts\UserRepositoryInterface;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class UserRepository implements UserRepositoryInterface
{
    public function findById(int|string $id): ?User
    {
        return User::with(['roles.permissions'])->find($id);
    }

    public function search(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = User::query()->with('roles');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['role'])) {
            $query->whereHas('roles', function ($q) use ($filters) {
                $q->where('slug', $filters['role']);
            });
        }

        if (isset($filters['is_super_admin'])) {
            $query->where('is_super_admin', (bool) $filters['is_super_admin']);
        }

        return $query->orderBy('id', 'desc')->paginate($perPage);
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user->fresh();
    }

    public function delete(User $user): bool
    {
        return (bool) $user->delete();
    }

    public function assignRole(User $user, int $roleId): void
    {
        $user->assignRole($roleId);
    }

    public function removeRole(User $user, int $roleId): void
    {
        $user->removeRole($roleId);
    }

    public function syncPermissions(User $user, array $roleIds): void
    {
        $user->syncRoles($roleIds);
    }

    public function getRoles(): Collection
    {
        return Role::where('is_active', true)->orderBy('name')->get();
    }

    public function getPermissions(): Collection
    {
        return Permission::orderBy('slug')->get();
    }
}
