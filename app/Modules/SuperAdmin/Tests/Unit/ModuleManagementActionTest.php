<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Actions\CreateModuleAction;
use App\Modules\SuperAdmin\Actions\DeleteModuleAction;
use App\Modules\SuperAdmin\Contracts\ModuleRepositoryInterface;
use App\Modules\SuperAdmin\Dtos\CreateModuleDto;
use App\Modules\SuperAdmin\Dtos\UpdateModuleDto;
use App\Modules\SuperAdmin\Models\Module;
use App\Modules\SuperAdmin\Policies\ModulePolicy;
use App\Modules\SuperAdmin\Repositories\ModuleRepository;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ModuleManagementActionTest extends TestCase
{
    public function test_create_module_action_parses_actions_string(): void
    {
        $action = $this->app->make(CreateModuleAction::class);
        $parsed = $action->parseActions("VIEW, create\nedit,DELETE,  ");

        $this->assertEquals(['view', 'create', 'edit', 'delete'], $parsed);
    }

    public function test_create_module_dto_generates_slug_automatically(): void
    {
        $dto = CreateModuleDto::fromValidated([
            'name' => 'Advanced Analytics Report',
        ]);

        $this->assertEquals('advanced-analytics-report', $dto->slug);
        $this->assertTrue($dto->is_active);
        $this->assertFalse($dto->is_core);
    }

    public function test_update_module_dto_mapping(): void
    {
        $dto = UpdateModuleDto::fromValidated([
            'name' => 'Custom Module',
            'slug' => 'custom-module-v2',
            'is_core' => true,
            'is_active' => false,
            'sort_order' => 5,
        ]);

        $this->assertEquals('custom-module-v2', $dto->slug);
        $this->assertTrue($dto->is_core);
        $this->assertFalse($dto->is_active);
        $this->assertEquals(5, $dto->sort_order);
    }

    public function test_module_repository_interface_is_bound(): void
    {
        $repository = $this->app->make(ModuleRepositoryInterface::class);

        $this->assertInstanceOf(ModuleRepository::class, $repository);
    }

    public function test_module_policy_instantiation(): void
    {
        $policy = new ModulePolicy;
        $this->assertNotNull($policy);
    }

    public function test_delete_module_action_blocks_core_module(): void
    {
        $action = $this->app->make(DeleteModuleAction::class);

        $module = new Module;
        $module->name = 'Core System';
        $module->is_core = true;

        $this->expectException(ValidationException::class);
        $action->run($module);
    }
}
