<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Tests\Feature;

use App\Modules\Identity\Models\ApiKey;
use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Actions\GenerateApiKeyAction;
use App\Modules\Integrations\Actions\RevokeApiKeyAction;
use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Dtos\CreateApiKeyDto;
use App\Modules\Integrations\Requests\CreateApiKeyRequest;
use App\Modules\Integrations\Requests\RevokeApiKeyRequest;
use App\Modules\Integrations\UI\API\Controllers\ApiKeyController as ApiApiKeyController;
use App\Modules\Integrations\UI\WEB\Controllers\ApiKeyController as WebApiKeyController;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class ApiKeyWorkflowTest extends TestCase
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

    public function test_create_and_verify_api_key(): void
    {
        $this->initTenant('tenant_apikey_1');

        $action = app(GenerateApiKeyAction::class);
        $result = $action->run(new CreateApiKeyDto(name: 'POS Terminal'));

        $this->assertNotEmpty($result['plainKey']);
        $this->assertEquals('POS Terminal', $result['name']);

        // Verify key authentication
        $verified = ApiKey::verify($result['plainKey']);
        $this->assertNotNull($verified);
        $this->assertEquals('POS Terminal', $verified->name);
        $this->assertNotNull($verified->fresh()->last_used_at);

        // Masked key format
        $this->assertStringContainsString('********', $verified->getMaskedKey());
    }

    public function test_invalid_api_key_fails_verification(): void
    {
        $this->initTenant('tenant_apikey_1');

        $this->assertNull(ApiKey::verify('invalid_token_too_short'));
        $this->assertNull(ApiKey::verify('pos_invalidtokenthisdoesnotexist1234567890123456'));
    }

    public function test_revoke_api_key(): void
    {
        $this->initTenant('tenant_apikey_1');

        $action = app(GenerateApiKeyAction::class);
        $result = $action->run(new CreateApiKeyDto(name: 'Key To Revoke'));
        $apiKey = $result['apiKey'];

        $revokeAction = app(RevokeApiKeyAction::class);
        $revoked = $revokeAction->run($apiKey);

        $this->assertTrue($revoked);
        $this->assertDatabaseMissing('api_keys', ['id' => $apiKey->id]);
        $this->assertNull(ApiKey::verify($result['plainKey']));
    }

    public function test_web_controller_for_api_keys(): void
    {
        $this->initTenant('tenant_apikey_web');
        $user = $this->actingUser('tenant_apikey_web', true);

        $repo = app(IntegrationsRepositoryInterface::class);
        $webController = new WebApiKeyController($repo);

        // Store
        $rawRequest = Request::create('/settings/webhooks-api-keys/api-keys', 'POST', [
            'name' => 'Web App Key',
        ]);
        $rawRequest->setUserResolver(fn () => $user);

        $formRequest = CreateApiKeyRequest::createFrom($rawRequest);
        $formRequest->setUserResolver(fn () => $user);
        $formRequest->setContainer($this->app);
        $formRequest->validateResolved();

        $response = $webController->store($formRequest, app(GenerateApiKeyAction::class));
        $this->assertTrue($response->isRedirection());

        $apiKey = ApiKey::where('name', 'Web App Key')->first();
        $this->assertNotNull($apiKey);

        // Destroy
        $destReq = Request::create("/settings/webhooks-api-keys/api-keys/{$apiKey->id}", 'DELETE');
        $destReq->setUserResolver(fn () => $user);
        $destForm = RevokeApiKeyRequest::createFrom($destReq);
        $destForm->setUserResolver(fn () => $user);
        $destForm->setContainer($this->app);

        $destroyResponse = $webController->destroy($destForm, $apiKey, app(RevokeApiKeyAction::class));
        $this->assertTrue($destroyResponse->isRedirection());
        $this->assertDatabaseMissing('api_keys', ['id' => $apiKey->id]);
    }

    public function test_api_controller_for_api_keys(): void
    {
        $this->initTenant('tenant_apikey_api');
        $user = $this->actingUser('tenant_apikey_api', true);

        $repo = app(IntegrationsRepositoryInterface::class);
        $apiController = new ApiApiKeyController($repo);

        // Generate
        $rawRequest = Request::create('/api/integrations/apikeys/generate', 'POST', [
            'name' => 'API Gateway Key',
        ]);
        $rawRequest->setUserResolver(fn () => $user);

        $formRequest = CreateApiKeyRequest::createFrom($rawRequest);
        $formRequest->setUserResolver(fn () => $user);
        $formRequest->setContainer($this->app);
        $formRequest->validateResolved();

        $response = $apiController->store($formRequest, app(GenerateApiKeyAction::class));
        $this->assertSame(201, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertSame('API Gateway Key', $data['data']['name']);
        $apiKeyId = $data['data']['id'];

        // List
        $listResponse = $apiController->index();
        $this->assertSame(200, $listResponse->getStatusCode());
        $this->assertTrue($listResponse->getData(true)['success']);

        // Revoke
        $apiKey = ApiKey::find($apiKeyId);
        $destReq = Request::create("/api/integrations/apikeys/{$apiKeyId}", 'DELETE');
        $destReq->setUserResolver(fn () => $user);
        $destForm = RevokeApiKeyRequest::createFrom($destReq);
        $destForm->setUserResolver(fn () => $user);
        $destForm->setContainer($this->app);

        $deleteResponse = $apiController->destroy($destForm, $apiKey, app(RevokeApiKeyAction::class));
        $this->assertSame(200, $deleteResponse->getStatusCode());
        $this->assertDatabaseMissing('api_keys', ['id' => $apiKeyId]);
    }
}
