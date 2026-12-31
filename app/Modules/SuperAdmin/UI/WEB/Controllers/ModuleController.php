<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Actions\CreateModuleAction;
use App\Modules\SuperAdmin\Actions\DeleteModuleAction;
use App\Modules\SuperAdmin\Actions\GetModulesHierarchyAction;
use App\Modules\SuperAdmin\Actions\SeedModulesAction;
use App\Modules\SuperAdmin\Actions\UpdateModuleAction;
use App\Modules\SuperAdmin\Contracts\ModuleRepositoryInterface;
use App\Modules\SuperAdmin\Dtos\CreateModuleDto;
use App\Modules\SuperAdmin\Dtos\UpdateModuleDto;
use App\Modules\SuperAdmin\Models\Module;
use App\Modules\SuperAdmin\Requests\StoreModuleRequest;
use App\Modules\SuperAdmin\Requests\UpdateModuleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function __construct(
        protected ModuleRepositoryInterface $moduleRepository,
    ) {}

    /**
     * Run the module seeder to populate all default modules.
     * Existing plan-module links are restored by module slug after reseed.
     */
    public function seed(Request $request, SeedModulesAction $action): RedirectResponse
    {
        $this->authorize('seed', Module::class);

        $result = $action->run();

        if ($result['success']) {
            return redirect()
                ->route('super-admin.modules.index')
                ->with('success', $result['message']);
        }

        return redirect()
            ->route('super-admin.modules.index')
            ->with('error', $result['message']);
    }

    /**
     * Display a listing of the modules hierarchy and statistics.
     */
    public function index(GetModulesHierarchyAction $action): View
    {
        $this->authorize('viewAny', Module::class);

        $data = $action->run();

        return view('super-admin.modules.index', $data);
    }

    /**
     * Show the form for creating a new module.
     */
    public function create(): View
    {
        $this->authorize('create', Module::class);

        $categories = ['inventory', 'sales', 'reports', 'settings', 'marketing', 'analytics', 'integrations', 'advanced', 'other'];
        $parentModules = $this->moduleRepository->getParentOptions();

        return view('super-admin.modules.create', compact('categories', 'parentModules'));
    }

    /**
     * Store a newly created module in storage.
     */
    public function store(StoreModuleRequest $request, CreateModuleAction $action): RedirectResponse
    {
        $this->authorize('create', Module::class);

        $dto = CreateModuleDto::fromValidated($request->validated());

        try {
            $module = $action->run($dto);

            $moduleType = match ($module->getDepth()) {
                0 => 'Module',
                1 => 'Sub-module',
                default => 'Sub-sub-module',
            };

            return redirect()
                ->route('super-admin.modules.index')
                ->with('success', "{$moduleType} '{$module->name}' created successfully!");
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }
    }

    /**
     * Display the specified module details.
     */
    public function show(Module $module): View
    {
        $this->authorize('view', $module);

        $module->load(['plans', 'children', 'parent']);

        return view('super-admin.modules.show', compact('module'));
    }

    /**
     * Show the form for editing the specified module.
     */
    public function edit(Module $module): View
    {
        $this->authorize('update', $module);

        $categories = ['inventory', 'sales', 'reports', 'settings', 'marketing', 'analytics', 'integrations', 'advanced', 'other'];
        $parentModules = $this->moduleRepository->getParentOptions($module);

        return view('super-admin.modules.edit', compact('module', 'categories', 'parentModules'));
    }

    /**
     * Update the specified module in storage.
     */
    public function update(UpdateModuleRequest $request, Module $module, UpdateModuleAction $action): RedirectResponse
    {
        $this->authorize('update', $module);

        $dto = UpdateModuleDto::fromValidated($request->validated());

        try {
            $updatedModule = $action->run($module, $dto);

            $moduleType = match ($updatedModule->getDepth()) {
                0 => 'Module',
                1 => 'Sub-module',
                default => 'Sub-sub-module',
            };

            return redirect()
                ->route('super-admin.modules.index')
                ->with('success', "{$moduleType} '{$updatedModule->name}' updated successfully!");
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }
    }

    /**
     * Remove the specified module from storage.
     */
    public function destroy(Module $module, DeleteModuleAction $action): RedirectResponse
    {
        $this->authorize('delete', $module);

        try {
            $moduleName = $module->name;
            $action->run($module);

            return redirect()
                ->route('super-admin.modules.index')
                ->with('success', "Module '{$moduleName}' deleted successfully!");
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }
}
