<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\SuperAdmin\Jobs\ProvisionTenantPipelineJob;
use App\Modules\SuperAdmin\Services\TenantProvisioningTracker;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TenantProvisioningPipelineTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_tenant_provisioning_tracker_lifecycle(): void
    {
        $tracker = new TenantProvisioningTracker;
        $invoiceId = 999;
        $tenantId = 'test_tenant_demo';

        // 1. Init
        $state = $tracker->init($invoiceId, $tenantId, 'demo.maccpro.com');
        $this->assertEquals('queued', $state['status']);
        $this->assertEquals(1, $state['step']);
        $this->assertEquals(5, $state['progress']);
        $this->assertFalse($state['is_completed']);
        $this->assertFalse($state['has_failed']);

        // 2. Step update
        $updated = $tracker->update($invoiceId, 3, 65, 'Deploying tenant application to dedicated server...', 'SSH command executed successfully.');
        $this->assertEquals(3, $updated['step']);
        $this->assertEquals(65, $updated['progress']);
        $this->assertEquals('Deploying tenant application to dedicated server...', $updated['step_title']);
        $this->assertStringContainsString('SSH command executed successfully.', end($updated['logs']));

        // 3. Complete
        $completed = $tracker->complete($invoiceId, $tenantId, ['domain' => 'demo.maccpro.com']);
        $this->assertTrue($completed['is_completed']);
        $this->assertEquals('completed', $completed['status']);
        $this->assertEquals(100, $completed['progress']);
        $this->assertEquals(5, $completed['step']);
        $this->assertEquals('https://demo.maccpro.com', $completed['tenant_url']);

        // 4. Query via get()
        $retrieved = $tracker->get($invoiceId);
        $this->assertNotNull($retrieved);
        $this->assertTrue($retrieved['is_completed']);
    }

    public function test_tenant_provisioning_tracker_failure(): void
    {
        $tracker = new TenantProvisioningTracker;
        $invoiceId = 998;
        $tenantId = 'failed_tenant_demo';

        $tracker->init($invoiceId, $tenantId);
        $failed = $tracker->fail($invoiceId, 'Database connection timeout');

        $this->assertTrue($failed['has_failed']);
        $this->assertEquals('failed', $failed['status']);
        $this->assertEquals('Database connection timeout', $failed['error']);
    }

    public function test_provision_tenant_pipeline_job_can_be_queued(): void
    {
        Queue::fake();

        $payload = [
            'id' => 'autochoice',
            'company_name' => 'Auto Choice',
            'plan_id' => 1,
        ];

        ProvisionTenantPipelineJob::dispatch($payload, 999, 'autochoice');

        Queue::assertPushed(ProvisionTenantPipelineJob::class, function ($job) {
            return $job->invoiceId === 999 && $job->tenantId === 'autochoice';
        });
    }
}
