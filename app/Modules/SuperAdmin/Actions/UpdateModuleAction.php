<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\ModuleRepositoryInterface;
use App\Modules\SuperAdmin\Dtos\UpdateModuleDto;
use App\Modules\SuperAdmin\Models\Module;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class UpdateModuleAction extends Action
{
    public function __construct(
        protected ModuleRepositoryInterface $moduleRepository,
    ) {}

    public function run(Module $module, UpdateModuleDto $dto): Module
    {
        return $this->transaction(function () use ($module, $dto) {
            $potentialParent = null;
            $newDepth = 0;

            if (! empty($dto->parent_id)) {
                $potentialParent = $this->moduleRepository->findById($dto->parent_id);
                if (! $potentialParent) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Selected parent module does not exist.',
                    ]);
                }

                if ($potentialParent->id === $module->id || $this->moduleRepository->isDescendantOf($potentialParent, (int) $module->id)) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Cannot set parent as it would create a circular reference.',
                    ]);
                }

                $newDepth = $potentialParent->getDepth() + 1;
                if ($newDepth > 2) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Only 3 levels are allowed: Module -> Sub-module -> Sub-sub-module.',
                    ]);
                }
            }

            $category = $dto->category;
            if ($potentialParent && empty($category)) {
                $category = $potentialParent->category;
            }

            $data = [
                'parent_id' => $dto->parent_id,
                'name' => $dto->name,
                'slug' => $dto->slug,
                'icon' => $dto->icon,
                'description' => $dto->description,
                'category' => $category,
                'is_core' => $dto->is_core,
                'is_active' => $dto->is_active,
                'sort_order' => $dto->sort_order,
            ];

            if ($this->hasActionsColumn()) {
                $data['actions'] = ($newDepth === 2 && ! empty($dto->actions_input))
                    ? $this->parseActions($dto->actions_input)
                    : null;
            }

            return $this->moduleRepository->update($module, $data);
        });
    }

    public function parseActions(string $actionsInput): array
    {
        $actions = preg_split('/[\r\n,]+/', $actionsInput) ?: [];
        $actions = array_map(static fn ($item) => trim(mb_strtolower($item)), $actions);
        $actions = array_filter($actions, static fn ($item) => $item !== '');

        return array_values(array_unique($actions));
    }

    protected function hasActionsColumn(): bool
    {
        return Schema::connection('central')->hasColumn('modules', 'actions');
    }
}
