<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Actions\CreateTenantAction;
use App\Modules\SuperAdmin\Actions\SuspendTenantAction;
use Tests\TestCase;

class CreateTenantActionTest extends TestCase
{
    public function test_action_rules_contain_essential_keys(): void
    {
        $action = CreateTenantAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('id', $rules);
        $this->assertArrayHasKey('domain', $rules);
        $this->assertArrayHasKey('plan', $rules);
    }
}

class SuspendTenantActionTest extends TestCase
{
    public function test_has_no_validation_rules(): void
    {
        $action = SuspendTenantAction::make();
        $rules = $action->rules();

        $this->assertEmpty($rules);
    }
}
