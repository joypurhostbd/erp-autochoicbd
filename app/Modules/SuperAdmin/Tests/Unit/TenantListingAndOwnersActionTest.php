<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Actions\ListTenantOwnersAction;
use App\Modules\SuperAdmin\Actions\ListTenantsAction;
use App\Modules\SuperAdmin\Services\TenantUsageService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenantListingAndOwnersActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::connection('central')->hasTable('tenants')) {
            $this->artisan('migrate', ['--database' => 'central']);
        }
    }

    public function test_list_tenants_action_instantiation_and_structure(): void
    {
        $usageService = app(TenantUsageService::class);
        $action = new ListTenantsAction($usageService);
        $this->assertInstanceOf(ListTenantsAction::class, $action);
    }

    public function test_list_tenant_owners_action_instantiation(): void
    {
        $action = new ListTenantOwnersAction;
        $this->assertInstanceOf(ListTenantOwnersAction::class, $action);
    }

    public function test_list_tenants_action_supports_server_type_filters_and_dedicated_stats(): void
    {
        $usageService = app(TenantUsageService::class);
        $action = new ListTenantsAction($usageService);

        $result = $action->run(['server_type' => 'dedicated']);
        $this->assertIsArray($result);
        $this->assertArrayHasKey('tenants', $result);
        $this->assertArrayHasKey('summaryStats', $result);
        $this->assertArrayHasKey('dedicated', $result['summaryStats']);

        $clusterResult = $action->run(['server_type' => 'cluster']);
        $this->assertIsArray($clusterResult);
        $this->assertArrayHasKey('tenants', $clusterResult);
    }
}
