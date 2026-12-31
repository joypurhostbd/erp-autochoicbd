<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Tests\Feature;

use App\Events\OutboxEventDispatched;
use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Actions\CreateWebhookAction;
use App\Modules\Integrations\Actions\DeleteWebhookAction;
use App\Modules\Integrations\Actions\RotateWebhookSecretAction;
use App\Modules\Integrations\Actions\UpdateWebhookAction;
use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Dtos\CreateWebhookDto;
use App\Modules\Integrations\Dtos\UpdateWebhookDto;
use App\Modules\Integrations\Jobs\DeliverOutgoingWebhookJob;
use App\Modules\Integrations\Listeners\DispatchOutgoingWebhookListener;
use App\Modules\Integrations\Models\Webhook;
use App\Modules\Integrations\Requests\CreateWebhookRequest;
use App\Modules\Integrations\Requests\RotateWebhookSecretRequest;
use App\Modules\Integrations\Requests\UpdateWebhookRequest;
use App\Modules\Integrations\Services\OutgoingWebhookDispatchService;
use App\Modules\Integrations\UI\API\Controllers\WebhookController as ApiWebhookController;
use App\Modules\Integrations\UI\WEB\Controllers\WebhookController as WebWebhookController;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Services\SsrfProtectionService;
use App\Ship\Services\WebhookSignatureService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class WebhookWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);
        Event::forget(JobProcessing::class);
        Event::forget(JobProcessed::class);

        Schema::connection('central')->dropIfExists('tenants');
        Schema::connection('central')->create('tenants', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->json('data')->nullable();
            $t->string('plan')->nullable();
            $t->boolean('is_active')->default(true);
            $t->boolean('is_suspended')->default(false);
            $t->timestamps();
        });

        $create = function (string $name, \Closure $fn): void {
            if (Schema::hasTable($name)) {
                Schema::drop($name);
            }
            Schema::create($name, $fn);
        };

        $create('users', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->boolean('is_super_admin')->default(false);
            $t->timestamps();
        });

        $create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('slug');
            $t->timestamps();
        });

        $create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('slug');
            $t->timestamps();
        });

        $create('user_role', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('role_id');
            $t->timestamps();
        });

        $create('role_permission', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('role_id');
            $t->unsignedBigInteger('permission_id');
            $t->timestamps();
        });

        $create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('user_id')->nullable();
            $t->string('user_type')->nullable();
            $t->string('action')->nullable();
            $t->string('model_type')->nullable();
            $t->string('model_id')->nullable();
            $t->string('model_name')->nullable();
            $t->text('old_values')->nullable();
            $t->text('new_values')->nullable();
            $t->text('changes')->nullable();
            $t->text('description')->nullable();
            $t->string('ip_address')->nullable();
            $t->string('user_agent')->nullable();
            $t->string('route')->nullable();
            $t->string('method')->nullable();
            $t->text('request_data')->nullable();
            $t->string('status')->nullable();
            $t->text('error_message')->nullable();
            $t->timestamps();
        });

        $create('webhooks', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->index();
            $t->string('name')->nullable();
            $t->string('url', 2048);
            $t->json('events');
            $t->string('secret')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_triggered_at')->nullable();
            $t->unsignedSmallInteger('last_status_code')->nullable();
            $t->timestamps();
        });

        $create('api_keys', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->index();
            $t->string('name');
            $t->string('key_hash');
            $t->string('key_prefix', 8);
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });

        $create('outbox_events', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('event_id');
            $t->string('event_type');
            $t->string('aggregate_type')->nullable();
            $t->string('aggregate_id')->nullable();
            $t->text('payload')->nullable();
            $t->string('status')->default('pending');
            $t->integer('retry_count')->default(0);
            $t->integer('max_retries')->default(5);
            $t->timestamp('next_retry_at')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->string('error_message')->nullable();
            $t->timestamps();
        });
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        parent::tearDown();
    }

    protected function initTenant(string $id): Tenant
    {
        $tenant = Tenant::firstOrCreate(['id' => $id], ['id' => $id]);
        tenancy()->initialize($tenant);

        return $tenant;
    }

    protected function actingUser(string $tenantId, bool $superAdmin = true): User
    {
        $user = User::create([
            'tenant_id' => $tenantId,
            'name' => 'User '.$tenantId,
            'email' => 'user-'.$tenantId.'-'.uniqid().'@example.test',
            'password' => bcrypt('secret'),
            'is_super_admin' => $superAdmin,
        ]);
        $this->actingAs($user);

        return $user;
    }

    public function test_create_webhook_via_action(): void
    {
        $this->initTenant('tenant_wh_1');

        $action = app(CreateWebhookAction::class);
        $dto = new CreateWebhookDto(
            name: 'Production Webhook',
            url: 'https://example.com/api/webhook',
            events: ['sale.created', 'payment.received'],
            is_active: true,
        );

        $webhook = $action->run($dto);

        $this->assertNotNull($webhook->id);
        $this->assertEquals('tenant_wh_1', $webhook->tenant_id);
        $this->assertEquals('Production Webhook', $webhook->name);
        $this->assertEquals('https://example.com/api/webhook', $webhook->url);
        $this->assertEquals(['sale.created', 'payment.received'], $webhook->events);
        $this->assertTrue($webhook->is_active);
        $this->assertNotEmpty($webhook->secret);
        $this->assertEquals(32, strlen($webhook->secret));
    }

    public function test_update_webhook_via_action(): void
    {
        $this->initTenant('tenant_wh_1');

        $webhook = Webhook::create([
            'tenant_id' => 'tenant_wh_1',
            'name' => 'Initial Name',
            'url' => 'https://example.com/old-url',
            'events' => ['sale.created'],
            'secret' => 'original-secret-1234567890123456',
            'is_active' => true,
        ]);

        $action = app(UpdateWebhookAction::class);
        $dto = new UpdateWebhookDto(
            name: 'Updated Name',
            url: 'https://example.com/new-url',
            events: ['sale.created', 'product.low_stock'],
            is_active: false,
        );

        $updated = $action->run($webhook, $dto);

        $this->assertEquals('Updated Name', $updated->name);
        $this->assertEquals('https://example.com/new-url', $updated->url);
        $this->assertEquals(['sale.created', 'product.low_stock'], $updated->events);
        $this->assertFalse($updated->is_active);
        $this->assertEquals('original-secret-1234567890123456', $updated->secret);
    }

    public function test_rotate_webhook_secret(): void
    {
        $this->initTenant('tenant_wh_1');

        $webhook = Webhook::create([
            'tenant_id' => 'tenant_wh_1',
            'name' => 'Secret Webhook',
            'url' => 'https://example.com/webhook',
            'events' => ['sale.created'],
            'secret' => 'old_secret_1234567890123456789012',
            'is_active' => true,
        ]);

        $action = app(RotateWebhookSecretAction::class);
        $newSecret = $action->run($webhook);

        $this->assertNotEmpty($newSecret);
        $this->assertNotEquals('old_secret_1234567890123456789012', $newSecret);
        $this->assertEquals($newSecret, $webhook->fresh()->secret);
    }

    public function test_delete_webhook_via_action(): void
    {
        $this->initTenant('tenant_wh_1');

        $webhook = Webhook::create([
            'tenant_id' => 'tenant_wh_1',
            'name' => 'To Delete',
            'url' => 'https://example.com/webhook',
            'events' => ['sale.created'],
            'secret' => 'secret123',
            'is_active' => true,
        ]);

        $action = app(DeleteWebhookAction::class);
        $deleted = $action->run($webhook);

        $this->assertTrue($deleted);
        $this->assertDatabaseMissing('webhooks', ['id' => $webhook->id]);
    }

    public function test_web_controller_lifecycle(): void
    {
        $this->initTenant('tenant_wh_web');
        $user = $this->actingUser('tenant_wh_web', true);

        $repo = app(IntegrationsRepositoryInterface::class);
        $controller = new WebWebhookController($repo);

        // 1. Index View
        $indexView = $controller->index();
        $this->assertEquals('settings.webhooks-api-keys', $indexView->name());

        // 2. Store Webhook
        $rawRequest = Request::create('/settings/webhooks-api-keys/webhooks', 'POST', [
            'name' => 'Web Route Hook',
            'url' => 'https://api.external-system.com/webhook',
            'events' => ['sale.created', 'payment.received'],
        ]);
        $rawRequest->setUserResolver(fn () => $user);

        $formRequest = CreateWebhookRequest::createFrom($rawRequest);
        $formRequest->setUserResolver(fn () => $user);
        $formRequest->setContainer($this->app);
        $formRequest->validateResolved();

        $storeResponse = $controller->store($formRequest, app(CreateWebhookAction::class));
        $this->assertTrue($storeResponse->isRedirection());

        $webhook = Webhook::where('name', 'Web Route Hook')->first();
        $this->assertNotNull($webhook);
        $this->assertEquals(['sale.created', 'payment.received'], $webhook->events);

        // 3. Edit Webhook view
        $editView = $controller->edit($webhook);
        $this->assertEquals('settings.webhooks-edit', $editView->name());

        // 4. Update Webhook
        $updateReq = Request::create("/settings/webhooks-api-keys/webhooks/{$webhook->id}", 'PUT', [
            'name' => 'Updated Web Route Hook',
            'url' => 'https://api.external-system.com/webhook-v2',
            'events' => ['sale.completed'],
            'is_active' => 1,
        ]);
        $updateReq->setUserResolver(fn () => $user);

        $updateForm = UpdateWebhookRequest::createFrom($updateReq);
        $updateForm->setUserResolver(fn () => $user);
        $updateForm->setContainer($this->app);
        $updateForm->validateResolved();

        $updateResponse = $controller->update($updateForm, $webhook, app(UpdateWebhookAction::class));
        $this->assertTrue($updateResponse->isRedirection());
        $this->assertEquals('Updated Web Route Hook', $webhook->fresh()->name);

        // 5. Rotate Secret
        $rotReq = Request::create("/settings/webhooks-api-keys/webhooks/{$webhook->id}/rotate-secret", 'POST');
        $rotReq->setUserResolver(fn () => $user);
        $rotForm = RotateWebhookSecretRequest::createFrom($rotReq);
        $rotForm->setUserResolver(fn () => $user);
        $rotForm->setContainer($this->app);

        $rotateResponse = $controller->rotateSecret($rotForm, $webhook, app(RotateWebhookSecretAction::class));
        $this->assertTrue($rotateResponse->isRedirection());

        // 6. Delete Webhook
        $deleteResponse = $controller->destroy($webhook, app(DeleteWebhookAction::class));
        $this->assertTrue($deleteResponse->isRedirection());
        $this->assertDatabaseMissing('webhooks', ['id' => $webhook->id]);
    }

    public function test_tenant_isolation_prevents_access_to_other_tenant_webhook(): void
    {
        $this->initTenant('tenant_A');
        $webhookA = Webhook::create([
            'tenant_id' => 'tenant_A',
            'name' => 'Tenant A Hook',
            'url' => 'https://example.com/tenant-a',
            'events' => ['sale.created'],
            'secret' => 'secret-a',
            'is_active' => true,
        ]);

        // Switch to Tenant B
        $this->initTenant('tenant_B');
        $userB = $this->actingUser('tenant_B', false);

        $repo = app(IntegrationsRepositoryInterface::class);
        $controller = new WebWebhookController($repo);

        // Accessing Tenant A's webhook should fail authorization
        $this->expectException(AuthorizationException::class);
        $controller->edit($webhookA);
    }

    public function test_ssrf_protection_blocks_private_networks(): void
    {
        $ssrf = new SsrfProtectionService;

        // Safe public URL
        $this->assertTrue($ssrf->isSafeUrl('https://example.com/webhook'));

        // Loopback rejected
        $this->expectException(InvalidArgumentException::class);
        $ssrf->isSafeUrl('http://127.0.0.1:8000/webhook');
    }

    public function test_ssrf_protection_blocks_cloud_metadata(): void
    {
        $ssrf = new SsrfProtectionService;

        $this->expectException(InvalidArgumentException::class);
        $ssrf->isSafeUrl('http://169.254.169.254/latest/meta-data/');
    }

    public function test_outgoing_webhook_dispatch_service_queues_jobs_for_subscribed_events(): void
    {
        Queue::fake();

        $this->initTenant('tenant_dispatch');

        $activeHook = Webhook::create([
            'tenant_id' => 'tenant_dispatch',
            'name' => 'Active Hook',
            'url' => 'https://example.com/active',
            'events' => ['sale.created', 'sale.completed'],
            'secret' => 'secret123',
            'is_active' => true,
        ]);

        $inactiveHook = Webhook::create([
            'tenant_id' => 'tenant_dispatch',
            'name' => 'Inactive Hook',
            'url' => 'https://example.com/inactive',
            'events' => ['sale.created'],
            'secret' => 'secret123',
            'is_active' => false,
        ]);

        $unsubscribedHook = Webhook::create([
            'tenant_id' => 'tenant_dispatch',
            'name' => 'Unsubscribed Hook',
            'url' => 'https://example.com/unsubscribed',
            'events' => ['product.low_stock'],
            'secret' => 'secret123',
            'is_active' => true,
        ]);

        $service = app(OutgoingWebhookDispatchService::class);
        $result = $service->dispatch('sale.created', ['order_id' => 101, 'amount' => 500.00]);

        $this->assertEquals(1, $result['dispatched']);

        Queue::assertPushed(DeliverOutgoingWebhookJob::class, function ($job) use ($activeHook) {
            return $job->webhookId === $activeHook->id &&
                   $job->tenantId === 'tenant_dispatch' &&
                   $job->eventType === 'sale.created' &&
                   $job->payload['order_id'] === 101;
        });

        Queue::assertNotPushed(DeliverOutgoingWebhookJob::class, function ($job) use ($inactiveHook) {
            return $job->webhookId === $inactiveHook->id;
        });

        Queue::assertNotPushed(DeliverOutgoingWebhookJob::class, function ($job) use ($unsubscribedHook) {
            return $job->webhookId === $unsubscribedHook->id;
        });
    }

    public function test_outbox_event_dispatched_listener_triggers_webhook_dispatch(): void
    {
        Queue::fake();

        $this->initTenant('tenant_outbox_wh');

        $hook = Webhook::create([
            'tenant_id' => 'tenant_outbox_wh',
            'name' => 'Outbox Hook',
            'url' => 'https://example.com/outbox-hook',
            'events' => ['sale.created'],
            'secret' => 'secret-outbox',
            'is_active' => true,
        ]);

        $outboxEvent = new OutboxEventDispatched(
            eventId: 'evt_test_123',
            eventType: 'sale.created',
            aggregateType: 'Sale',
            aggregateId: '100',
            payload: ['order_number' => 'SO-100', 'total' => 250],
            tenantId: 'tenant_outbox_wh',
        );

        $listener = app(DispatchOutgoingWebhookListener::class);
        $listener->handle($outboxEvent);

        Queue::assertPushed(DeliverOutgoingWebhookJob::class, function ($job) use ($hook) {
            return $job->webhookId === $hook->id &&
                   $job->eventType === 'sale.created' &&
                   $job->payload['order_number'] === 'SO-100';
        });
    }

    public function test_successful_http_delivery_records_status_and_timestamp(): void
    {
        Http::fake([
            'https://external-service.test/webhook' => Http::response(['received' => true], 200),
        ]);

        $this->initTenant('tenant_delivery');

        $webhook = Webhook::create([
            'tenant_id' => 'tenant_delivery',
            'name' => 'Delivery Hook',
            'url' => 'https://external-service.test/webhook',
            'events' => ['sale.completed'],
            'secret' => 'shared-secret-xyz',
            'is_active' => true,
        ]);

        $job = new DeliverOutgoingWebhookJob(
            webhookId: $webhook->id,
            tenantId: 'tenant_delivery',
            eventType: 'sale.completed',
            payload: ['sale_id' => 99, 'total' => 150.00],
            deliveryId: 'wh_test_123',
            timestamp: now()->toIso8601String(),
        );

        $job->handle(
            app(IntegrationsRepositoryInterface::class),
            app(WebhookSignatureService::class),
            app(SsrfProtectionService::class),
        );

        $fresh = $webhook->fresh();
        $this->assertEquals(200, $fresh->last_status_code);
        $this->assertNotNull($fresh->last_triggered_at);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://external-service.test/webhook' &&
                   $request->hasHeader('X-MaccPro-Signature') &&
                   $request->hasHeader('X-MaccPro-Event', 'sale.completed') &&
                   $request->hasHeader('X-MaccPro-Delivery-Id', 'wh_test_123') &&
                   isset($request->data()['data']['sale_id']) &&
                   $request->data()['data']['sale_id'] === 99;
        });
    }

    public function test_delivery_handles_4xx_client_error_as_terminal_non_retryable(): void
    {
        Http::fake([
            'https://external-service.test/webhook-404' => Http::response(['error' => 'Not Found'], 404),
        ]);

        $this->initTenant('tenant_4xx');

        $webhook = Webhook::create([
            'tenant_id' => 'tenant_4xx',
            'name' => '404 Hook',
            'url' => 'https://external-service.test/webhook-404',
            'events' => ['sale.created'],
            'secret' => 'secret404',
            'is_active' => true,
        ]);

        $job = new DeliverOutgoingWebhookJob(
            webhookId: $webhook->id,
            tenantId: 'tenant_4xx',
            eventType: 'sale.created',
            payload: ['item' => 'ABC'],
            deliveryId: 'wh_404',
            timestamp: now()->toIso8601String(),
        );

        // Should complete without throwing an exception (terminal 4xx)
        $job->handle(
            app(IntegrationsRepositoryInterface::class),
            app(WebhookSignatureService::class),
            app(SsrfProtectionService::class),
        );

        $this->assertEquals(404, $webhook->fresh()->last_status_code);
    }

    public function test_delivery_handles_5xx_server_error_and_rethrows_for_bounded_retry(): void
    {
        Http::fake([
            'https://external-service.test/webhook-500' => Http::response(['error' => 'Internal Server Error'], 500),
        ]);

        $this->initTenant('tenant_5xx');

        $webhook = Webhook::create([
            'tenant_id' => 'tenant_5xx',
            'name' => '500 Hook',
            'url' => 'https://external-service.test/webhook-500',
            'events' => ['sale.created'],
            'secret' => 'secret500',
            'is_active' => true,
        ]);

        $job = new DeliverOutgoingWebhookJob(
            webhookId: $webhook->id,
            tenantId: 'tenant_5xx',
            eventType: 'sale.created',
            payload: ['item' => 'ABC'],
            deliveryId: 'wh_500',
            timestamp: now()->toIso8601String(),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Webhook endpoint returned HTTP 500');

        try {
            $job->handle(
                app(IntegrationsRepositoryInterface::class),
                app(WebhookSignatureService::class),
                app(SsrfProtectionService::class),
            );
        } finally {
            $this->assertEquals(500, $webhook->fresh()->last_status_code);
        }
    }

    public function test_hmac_signature_generation_and_verification(): void
    {
        $signatureService = app(WebhookSignatureService::class);
        $payload = json_encode(['event' => 'sale.created', 'amount' => 100]);
        $secret = 'test-secret-key-32-chars-long-12';

        $signature = $signatureService->sign($payload, $secret);

        $this->assertStringStartsWith('sha256=', $signature);
        $this->assertTrue($signatureService->verify($payload, $signature, $secret));

        // Tampered payload fails verification
        $tampered = json_encode(['event' => 'sale.created', 'amount' => 999]);
        $this->assertFalse($signatureService->verify($tampered, $signature, $secret));

        // Wrong secret fails verification
        $this->assertFalse($signatureService->verify($payload, $signature, 'wrong-secret'));
    }

    public function test_api_controller_endpoints_for_webhooks(): void
    {
        $this->initTenant('tenant_api_wh');
        $user = $this->actingUser('tenant_api_wh', true);

        $repo = app(IntegrationsRepositoryInterface::class);
        $apiController = new ApiWebhookController($repo);

        // 1. POST /api/integrations/webhooks
        $rawRequest = Request::create('/api/integrations/webhooks', 'POST', [
            'name' => 'API Webhook',
            'url' => 'https://api.subscriber.com/webhook',
            'events' => ['sale.created', 'payment.received'],
        ]);
        $rawRequest->setUserResolver(fn () => $user);

        $formRequest = CreateWebhookRequest::createFrom($rawRequest);
        $formRequest->setUserResolver(fn () => $user);
        $formRequest->setContainer($this->app);
        $formRequest->validateResolved();

        $createResponse = $apiController->store($formRequest, app(CreateWebhookAction::class));
        $this->assertSame(201, $createResponse->getStatusCode());
        $data = $createResponse->getData(true);
        $this->assertSame('API Webhook', $data['data']['name']);
        $webhookId = $data['data']['id'];

        // 2. GET /api/integrations/webhooks
        $listResponse = $apiController->index();
        $this->assertSame(200, $listResponse->getStatusCode());
        $listData = $listResponse->getData(true);
        $this->assertTrue($listData['success']);

        // 3. PUT /api/integrations/webhooks/{id}
        $webhook = Webhook::find($webhookId);
        $updateReq = Request::create("/api/integrations/webhooks/{$webhookId}", 'PUT', [
            'name' => 'Updated API Webhook',
            'url' => 'https://api.subscriber.com/webhook-updated',
            'events' => ['sale.completed'],
            'is_active' => false,
        ]);
        $updateReq->setUserResolver(fn () => $user);

        $updateForm = UpdateWebhookRequest::createFrom($updateReq);
        $updateForm->setUserResolver(fn () => $user);
        $updateForm->setContainer($this->app);
        $updateForm->validateResolved();

        $updateResponse = $apiController->update($updateForm, $webhook, app(UpdateWebhookAction::class));
        $this->assertSame(200, $updateResponse->getStatusCode());

        // 4. POST /api/integrations/webhooks/{id}/rotate-secret
        $rotReq = Request::create("/api/integrations/webhooks/{$webhookId}/rotate-secret", 'POST');
        $rotReq->setUserResolver(fn () => $user);
        $rotForm = RotateWebhookSecretRequest::createFrom($rotReq);
        $rotForm->setUserResolver(fn () => $user);
        $rotForm->setContainer($this->app);

        $rotateResponse = $apiController->rotateSecret($rotForm, $webhook, app(RotateWebhookSecretAction::class));
        $this->assertSame(200, $rotateResponse->getStatusCode());

        // 5. DELETE /api/integrations/webhooks/{id}
        $deleteResponse = $apiController->destroy($webhook, app(DeleteWebhookAction::class));
        $this->assertSame(200, $deleteResponse->getStatusCode());
        $this->assertDatabaseMissing('webhooks', ['id' => $webhookId]);
    }
}
