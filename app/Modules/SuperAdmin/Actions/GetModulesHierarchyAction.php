<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\ModuleRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;

class GetModulesHierarchyAction extends Action
{
    public function __construct(
        protected ModuleRepositoryInterface $moduleRepository,
    ) {}

    public function run(): array
    {
        $parentModules = $this->moduleRepository->getHierarchyTree();
        $stats = $this->moduleRepository->getModuleStats();

        return array_merge([
            'parentModules' => $parentModules,
        ], $stats);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json([
            'message' => 'Modules hierarchy retrieved successfully.',
            'data' => $data,
        ], $status);
    }
}
