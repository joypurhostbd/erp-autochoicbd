<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Contracts;

use App\Modules\SuperAdmin\Models\Module;
use Illuminate\Database\Eloquent\Collection;

interface ModuleRepositoryInterface
{
    /**
     * Get all parent modules with their nested children and associated plans.
     */
    public function getHierarchyTree(): Collection;

    /**
     * Get all active parent modules with active children up to level 3 for plans.
     */
    public function getActiveHierarchyTree(): Collection;

    /**
     * Get module statistics (counts of total, parent, sub, sub-sub, active, core).
     */
    public function getModuleStats(): array;

    /**
     * Get potential parent modules for creation or editing (depth < 2 and avoiding circular references).
     */
    public function getParentOptions(?Module $editingModule = null): Collection;

    /**
     * Find a module by its primary key.
     */
    public function findById(int $id): ?Module;

    /**
     * Find a module by its slug.
     */
    public function findBySlug(string $slug): ?Module;

    /**
     * Create a new module record.
     */
    public function create(array $data): Module;

    /**
     * Update an existing module record.
     */
    public function update(Module $module, array $data): Module;

    /**
     * Delete a module record.
     */
    public function delete(Module $module): bool;

    /**
     * Check if a module is a descendant of another module (cycle check).
     */
    public function isDescendantOf(Module $candidate, int $ancestorId): bool;
}
