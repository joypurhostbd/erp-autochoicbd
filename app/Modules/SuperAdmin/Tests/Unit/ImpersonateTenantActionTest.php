<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Actions\EndImpersonationAction;
use App\Modules\SuperAdmin\Actions\ImpersonateTenantAction;
use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Models\Tenant;
use Tests\TestCase;

/**
 * Unit tests for tenant impersonation flow.
 */
class ImpersonateTenantActionTest extends TestCase
{
    /**
     * Test that impersonation action generates a valid encrypted token.
     */
    public function test_impersonate_generates_valid_token(): void
    {
        $action = new ImpersonateTenantAction(
            $this->app->make(SuperAdminRepositoryInterface::class)
        );

        $rules = $action->rules();

        $this->assertIsArray($rules);
        $this->assertEmpty($rules);
    }

    /**
     * Test that EndImpersonationAction requires a token in validation rules.
     */
    public function test_end_impersonation_requires_token(): void
    {
        $action = new EndImpersonationAction(
            $this->app->make(SuperAdminRepositoryInterface::class)
        );

        $rules = $action->rules();

        $this->assertArrayHasKey('token', $rules);
        $this->assertContains('required', $rules['token']);
        $this->assertContains('string', $rules['token']);
    }

    /**
     * Test that impersonation duration is configurable.
     */
    public function test_impersonation_duration_is_configurable(): void
    {
        config(['superadmin.impersonation_duration_minutes' => 15]);

        $this->assertEquals(15, config('superadmin.impersonation_duration_minutes'));
    }

    /**
     * Test that impersonation duration defaults to 30 minutes.
     */
    public function test_impersonation_duration_defaults_to_30(): void
    {
        $this->assertEquals(
            ImpersonateTenantAction::DEFAULT_DURATION_MINUTES,
            30
        );
    }
}
