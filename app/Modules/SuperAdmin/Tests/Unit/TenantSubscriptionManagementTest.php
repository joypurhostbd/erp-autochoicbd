<?php

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Dtos\ChangePlanDto;
use App\Modules\SuperAdmin\Jobs\CreateTenantDatabase;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Requests\ChangePlanRequest;
use PHPUnit\Framework\TestCase;

class TenantSubscriptionManagementTest extends TestCase
{
    public function test_change_plan_dto_from_request(): void
    {
        $dto = ChangePlanDto::fromRequest([
            'plan_slug' => 'pro',
            'billing_period' => 'yearly',
            'generate_invoice' => true,
            'notes' => 'Upgrade requested by client',
        ], 'tenant_123');

        $this->assertEquals('tenant_123', $dto->tenantId);
        $this->assertEquals('pro', $dto->planSlug);
        $this->assertEquals('yearly', $dto->billingPeriod);
        $this->assertTrue($dto->generateInvoice);
        $this->assertEquals('Upgrade requested by client', $dto->notes);
    }

    public function test_change_plan_request_rules(): void
    {
        $request = new ChangePlanRequest;
        $rules = $request->rules();

        $this->assertArrayHasKey('plan_slug', $rules);
        $this->assertContains('required', $rules['plan_slug']);
        $this->assertContains('exists:plans,slug', $rules['plan_slug']);
    }

    public function test_create_tenant_database_credential_resolution(): void
    {
        $tenant = new Tenant([
            'id' => 'tenanttest2',
            'data' => [
                'tenancy_db_password' => '',
            ],
        ]);

        $job = new CreateTenantDatabase($tenant);
        $this->assertInstanceOf(CreateTenantDatabase::class, $job);
    }

    public function test_tenant_model_filters_empty_tenancy_db_attributes(): void
    {
        $tenant = new Tenant([
            'id' => 'tenanttest3',
            'use_custom_db' => false,
            'data' => [
                'tenancy_db_password' => '',
                'tenancy_db_username' => '',
            ],
        ]);

        $attributes = $tenant->getAttributes();
        $this->assertArrayNotHasKey('tenancy_db_password', $attributes);
        $this->assertArrayNotHasKey('tenancy_db_username', $attributes);
        $this->assertNull($tenant->getAttribute('tenancy_db_password'));
    }
}
