<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\ModuleRepositoryInterface;
use App\Modules\SuperAdmin\Models\Module;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Validation\ValidationException;

class DeleteModuleAction extends Action
{
    public function __construct(
        protected ModuleRepositoryInterface $moduleRepository,
    ) {}

    public function run(Module $module): bool
    {
        return $this->transaction(function () use ($module) {
            // Prevent deletion of core modules
            if ($module->is_core) {
                throw ValidationException::withMessages([
                    'error' => "Cannot delete core module '{$module->name}'.",
                ]);
            }

            // Check if module is assigned to any plans
            $planCount = $module->plans()->count();
            if ($planCount > 0) {
                throw ValidationException::withMessages([
                    'error' => "Cannot delete module '{$module->name}' because it is assigned to {$planCount} plan(s).",
                ]);
            }

            // Check if this is a parent module with children
            $childrenCount = $module->children()->count();
            if ($childrenCount > 0) {
                throw ValidationException::withMessages([
                    'error' => "Cannot delete module '{$module->name}' because it has {$childrenCount} sub-module(s). Please delete or reassign the sub-modules first.",
                ]);
            }

            return $this->moduleRepository->delete($module);
        });
    }
}
