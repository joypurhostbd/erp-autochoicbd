<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Tests\Feature;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Jobs\ProcessWebhookJob;
use App\Modules\Integrations\Models\WooCommerceSyncConfig;
use App\Modules\Integrations\Models\WooCommerceWebhookEvent;
use App\Modules\Integrations\Services\WebhookSignatureService;
use App\Modules\Integrations\UI\WEB\Controllers\WooCommerceWebhookController;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class InboundWooCommerceWebhookTest extends TestCase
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

        $create('woocommerce_sync_configs', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->index();
            $t->string('store_url')->nullable();
            $t->string('consumer_key')->nullable();
            $t->text('consumer_secret')->nullable();
            $t->string('webhook_secret')->nullable();
            $t->boolean('is_active')->default(true);
            $t->string('sync_mode')->default('manual');
            $t->timestamps();
        });

        $create('woocommerce_webhook_events', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->index();
            $t->string('event_id')->nullable();
            $t->string('event_type');
            $t->string('resource_id')->nullable();
            $t->string('status')->default('received');
            $t->integer('attempts')->default(0);
            $t->text('error_message')->nullable();
            $t->json('payload')->nullable();
            $t->timestamps();

            $t->unique(['tenant_id', 'event_id']);
        });

        $create('processed_events', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('event_id');
            $t->string('event_type');
            $t->string('aggregate_type')->nullable();
            $t->string('aggregate_id')->nullable();
            $t->timestamp('processed_at')->nullable();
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

    public function test_inbound_webhook_rejects_when_not_configured(): void
    {
        $this->initTenant('tenant_wc_1');

        $controller = new WooCommerceWebhookController(
            app(IntegrationsRepositoryInterface::class),
            app(WebhookSignatureService::class),
        );

        $request = Request::create('/webhooks/woocommerce', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WC_WEBHOOK_SIGNATURE' => 'invalid',
            'HTTP_X_WC_WEBHOOK_TOPIC' => 'order.created',
            'HTTP_X_WC_WEBHOOK_DELIVERY_ID' => 'del_1',
        ], json_encode(['test' => 'data']));

        $response = $controller($request);

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('WooCommerce webhook endpoint is not configured for this tenant.', $response->getData(true)['message']);
    }

    public function test_inbound_webhook_rejects_invalid_signature(): void
    {
        $this->initTenant('tenant_wc_2');

        WooCommerceSyncConfig::create([
            'tenant_id' => 'tenant_wc_2',
            'webhook_secret' => 'valid_secret_1234567890123456',
            'is_active' => true,
        ]);

        $payload = json_encode(['id' => 42, 'status' => 'processing']);

        $controller = new WooCommerceWebhookController(
            app(IntegrationsRepositoryInterface::class),
            app(WebhookSignatureService::class),
        );

        $request = Request::create('/webhooks/woocommerce', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WC_WEBHOOK_SIGNATURE' => base64_encode(hash_hmac('sha256', $payload, 'wrong_secret', true)),
            'HTTP_X_WC_WEBHOOK_TOPIC' => 'order.created',
            'HTTP_X_WC_WEBHOOK_DELIVERY_ID' => 'del_wc_2',
        ], $payload);

        $response = $controller($request);

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('Invalid webhook signature.', $response->getData(true)['message']);
    }

    public function test_inbound_webhook_accepts_valid_signature_and_queues_processing(): void
    {
        Queue::fake();

        $this->initTenant('tenant_wc_3');

        $secret = 'super_secret_wc_key_123456789';
        WooCommerceSyncConfig::create([
            'tenant_id' => 'tenant_wc_3',
            'webhook_secret' => $secret,
            'is_active' => true,
        ]);

        $payload = json_encode(['id' => 500, 'total' => '250.00', 'currency' => 'BDT']);
        $signature = base64_encode(hash_hmac('sha256', $payload, $secret, true));

        $controller = new WooCommerceWebhookController(
            app(IntegrationsRepositoryInterface::class),
            app(WebhookSignatureService::class),
        );

        $request = Request::create('/webhooks/woocommerce', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WC_WEBHOOK_SIGNATURE' => $signature,
            'HTTP_X_WC_WEBHOOK_TOPIC' => 'order.created',
            'HTTP_X_WC_WEBHOOK_DELIVERY_ID' => 'del_wc_500',
        ], $payload);

        $response = $controller($request);

        $this->assertSame(202, $response->getStatusCode());
        $this->assertTrue($response->getData(true)['success']);

        $event = WooCommerceWebhookEvent::where('event_id', 'del_wc_500')->first();
        $this->assertNotNull($event);
        $this->assertEquals('tenant_wc_3', $event->tenant_id);
        $this->assertEquals('order.created', $event->event_type);
        $this->assertEquals('500', $event->resource_id);

        Queue::assertPushed(ProcessWebhookJob::class, function ($job) use ($event) {
            return $job->tenantId === 'tenant_wc_3' && $job->eventId === $event->id;
        });
    }

    public function test_inbound_webhook_deduplicates_repeated_delivery(): void
    {
        Queue::fake();

        $this->initTenant('tenant_wc_4');

        $secret = 'secret_wc_dedup_1234567890';
        WooCommerceSyncConfig::create([
            'tenant_id' => 'tenant_wc_4',
            'webhook_secret' => $secret,
            'is_active' => true,
        ]);

        $payload = json_encode(['id' => 999, 'total' => '100.00']);
        $signature = base64_encode(hash_hmac('sha256', $payload, $secret, true));

        $controller = new WooCommerceWebhookController(
            app(IntegrationsRepositoryInterface::class),
            app(WebhookSignatureService::class),
        );

        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WC_WEBHOOK_SIGNATURE' => $signature,
            'HTTP_X_WC_WEBHOOK_TOPIC' => 'order.updated',
            'HTTP_X_WC_WEBHOOK_DELIVERY_ID' => 'del_dedup_999',
        ];

        // First delivery -> 202
        $request1 = Request::create('/webhooks/woocommerce', 'POST', [], [], [], $headers, $payload);
        $response1 = $controller($request1);
        $this->assertSame(202, $response1->getStatusCode());

        // Second delivery with same delivery ID -> 200 (already received)
        $request2 = Request::create('/webhooks/woocommerce', 'POST', [], [], [], $headers, $payload);
        $response2 = $controller($request2);
        $this->assertSame(200, $response2->getStatusCode());
        $this->assertSame('Webhook already received.', $response2->getData(true)['message']);

        // Only 1 record in database
        $this->assertEquals(1, WooCommerceWebhookEvent::where('event_id', 'del_dedup_999')->count());
    }
}
