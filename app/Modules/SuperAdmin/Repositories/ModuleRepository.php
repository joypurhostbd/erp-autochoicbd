<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Repositories;

use App\Modules\SuperAdmin\Contracts\ModuleRepositoryInterface;
use App\Modules\SuperAdmin\Models\Module;
use Illuminate\Database\Eloquent\Collection;

class ModuleRepository implements ModuleRepositoryInterface
{
    public function getHierarchyTree(): Collection
    {
        return Module::on('central')
            ->with([
                'children' => function ($query) {
                    $query->orderBy('sort_order');
                },
                'children.children' => function ($query) {
                    $query->orderBy('sort_order');
                },
                'children.plans',
                'children.children.plans',
                'plans',
            ])
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->get();
    }

    public function getActiveHierarchyTree(): Collection
    {
        return Module::on('central')
            ->whereNull('parent_id')
            ->with(['children' => function ($query) {
                $query->where('is_active', true)
                    ->with(['children' => function ($grandChildrenQuery) {
                        $grandChildrenQuery->where('is_active', true)->orderBy('sort_order');
                    }])
                    ->orderBy('sort_order');
            }])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function getModuleStats(): array
    {
        $totalModules = Module::on('central')->count();
        $totalParentModules = Module::on('central')->whereNull('parent_id')->count();

        $nonParentModules = Module::on('central')
            ->with('parent')
            ->whereNotNull('parent_id')
            ->get();

        $totalSubModules = $nonParentModules->filter(
            fn (Module $module) => $module->parent && $module->parent->parent_id === null
        )->count();

        $totalSubSubModules = $nonParentModules->filter(
            fn (Module $module) => $module->parent && $module->parent->parent_id !== null
        )->count();

        $activeModules = Module::on('central')->where('is_active', true)->count();
        $coreModules = Module::on('central')->where('is_core', true)->count();

        return compact(
            'totalModules',
            'totalParentModules',
            'totalSubModules',
            'totalSubSubModules',
            'activeModules',
            'coreModules'
        );
    }

    public function getParentOptions(?Module $editingModule = null): Collection
    {
        $all = Module::on('central')
            ->with('parent')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return $all->filter(function (Module $candidate) use ($editingModule) {
            // Parents can be depth 0 or 1 only (resulting child depth max 2)
            if ($candidate->getDepth() >= 2) {
                return false;
            }

            if (! $editingModule) {
                return true;
            }

            if ($candidate->id === $editingModule->id) {
                return false;
            }

            return ! $this->isDescendantOf($candidate, (int) $editingModule->id);
        })->values();
    }

    public function findById(int $id): ?Module
    {
        return Module::on('central')->with(['plans', 'children', 'parent'])->find($id);
    }

    public function findBySlug(string $slug): ?Module
    {
        return Module::on('central')->with(['plans', 'children', 'parent'])->where('slug', $slug)->first();
    }

    public function create(array $data): Module
    {
        return Module::on('central')->create($data);
    }

    public function update(Module $module, array $data): Module
    {
        $module->update($data);

        return $module->fresh();
    }

    public function delete(Module $module): bool
    {
        return (bool) $module->delete();
    }

    public function isDescendantOf(Module $candidate, int $ancestorId): bool
    {
        $cursor = $candidate;
        $guard = 0;
        while ($cursor && $cursor->parent_id !== null && $guard < 20) {
            if ((int) $cursor->parent_id === $ancestorId) {
                return true;
            }
            $cursor = $cursor->parent;
            $guard++;
        }

        return false;
    }
}
