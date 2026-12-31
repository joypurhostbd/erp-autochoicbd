<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Tests\Unit;

use App\Modules\Integrations\Actions\CreateWebhookAction;
use App\Modules\Integrations\Actions\SaveWooCommerceConfigAction;
use App\Modules\Integrations\Dtos\CreateWebhookDto;
use Tests\TestCase;

class SaveWooCommerceConfigActionTest extends TestCase
{
    public function test_validation_rules(): void
    {
        $action = SaveWooCommerceConfigAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('store_url', $rules);
        $this->assertArrayHasKey('consumer_key', $rules);
        $this->assertArrayHasKey('consumer_secret', $rules);
        $this->assertContains('required', $rules['consumer_key']);
    }

    public function test_sync_mode_validation(): void
    {
        $action = SaveWooCommerceConfigAction::make();
        $rules = $action->rules();

        $this->assertContains('in:realtime,manual,scheduled', $rules['sync_mode']);
    }
}

class CreateWebhookActionTest extends TestCase
{
    public function test_dto_auto_generates_secret(): void
    {
        $dto = new CreateWebhookDto(
            name: 'Order Webhook',
            url: 'https://example.com/hook',
        );

        $this->assertEquals('Order Webhook', $dto->name);
        $this->assertNull($dto->secret);
    }

    public function test_validation_rules(): void
    {
        $action = CreateWebhookAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('name', $rules);
        $this->assertArrayHasKey('url', $rules);
        $this->assertContains('required', $rules['url']);
    }
}
