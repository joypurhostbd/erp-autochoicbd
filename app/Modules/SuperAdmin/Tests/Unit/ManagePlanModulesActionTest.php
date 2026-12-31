<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Actions\ManagePlanModulesAction;
use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use Tests\TestCase;

/**
 * Unit tests for plan module management.
 */
class ManagePlanModulesActionTest extends TestCase
{
    public function test_action_has_validation_rules(): void
    {
        $action = new ManagePlanModulesAction(
            $this->app->make(SuperAdminRepositoryInterface::class)
        );

        $rules = $action->rules();

        $this->assertArrayHasKey('module_ids', $rules);
        $this->assertArrayHasKey('module_ids.*', $rules);
        $this->assertContains('required', $rules['module_ids']);
        $this->assertContains('array', $rules['module_ids']);
        $this->assertContains('integer', $rules['module_ids.*']);
        $this->assertContains('exists:modules,id', $rules['module_ids.*']);
    }
}
