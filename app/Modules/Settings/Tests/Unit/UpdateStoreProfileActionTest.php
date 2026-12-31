<?php

declare(strict_types=1);

namespace App\Modules\Settings\Tests\Unit;

use App\Modules\Settings\Actions\ToggleMaintenanceModeAction;
use App\Modules\Settings\Actions\UpdateStoreProfileAction;
use Tests\TestCase;

class UpdateStoreProfileActionTest extends TestCase
{
    public function test_validation_allows_optional_fields(): void
    {
        $action = UpdateStoreProfileAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('store_name', $rules);
        $this->assertContains('nullable', $rules['store_name']);
        $this->assertArrayHasKey('store_logo', $rules);
        $this->assertContains('image', $rules['store_logo']);
        $this->assertArrayHasKey('store_watermark', $rules);
        $this->assertContains('image', $rules['store_watermark']);
    }
}

class ToggleMaintenanceModeActionTest extends TestCase
{
    public function test_requires_enable_field(): void
    {
        $action = ToggleMaintenanceModeAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('enable', $rules);
        $this->assertContains('required', $rules['enable']);
        $this->assertContains('boolean', $rules['enable']);
    }
}
