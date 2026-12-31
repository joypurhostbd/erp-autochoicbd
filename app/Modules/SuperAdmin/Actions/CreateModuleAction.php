<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\ModuleRepositoryInterface;
use App\Modules\SuperAdmin\Dtos\CreateModuleDto;
use App\Modules\SuperAdmin\Models\Module;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CreateModuleAction extends Action
{
    public function __construct(
        protected ModuleRepositoryInterface $moduleRepository,
    ) {}

    public function run(CreateModuleDto $dto): Module
    {
        return $this->transaction(function () use ($dto) {
            $newDepth = 0;
            $parentCategory = null;

            if (! empty($dto->parent_id)) {
                $parentModule = $this->moduleRepository->findById($dto->parent_id);
                if (! $parentModule) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Selected parent module does not exist.',
                    ]);
                }

                $newDepth = $parentModule->getDepth() + 1;
                if ($newDepth > 2) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Only 3 levels are allowed: Module -> Sub-module -> Sub-sub-module.',
                    ]);
                }

                $parentCategory = $parentModule->category;
            }

            $category = ! empty($dto->category) ? $dto->category : $parentCategory;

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

            return $this->moduleRepository->create($data);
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
