<?php

declare(strict_types=1);

namespace App\Modules\Settings\Tests\Unit;

use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Settings\Actions\GetManagerPinSettingsAction;
use App\Modules\Settings\Actions\ListManagerPinOverridesAction;
use App\Modules\Settings\Actions\LogManagerPinOverrideAction;
use App\Modules\Settings\Actions\UpdateManagerPinSettingsAction;
use App\Modules\Settings\Actions\VerifyManagerPinAction;
use App\Modules\Settings\Contracts\ManagerPinOverrideRepositoryInterface;
use App\Modules\Settings\Contracts\ManagerPinServiceInterface;
use App\Modules\Settings\Dtos\ManagerPinOverrideDto;
use App\Modules\Settings\Dtos\ManagerPinSettingsDto;
use App\Modules\Settings\Dtos\VerifyPinDto;
use App\Modules\Settings\Repositories\ManagerPinOverrideRepository;
use App\Modules\Settings\Requests\UpdateManagerPinSettingsRequest;
use App\Modules\Settings\Requests\VerifyManagerPinRequest;
use App\Modules\Settings\Services\ManagerPinService;
use Tests\TestCase;

class ManagerPinModularTest extends TestCase
{
    public function test_manager_pin_settings_dto_construction(): void
    {
        $dto = new ManagerPinSettingsDto(
            currentPin: '1234',
            newPin: '5678',
            confirmPin: '5678',
            lockTimeout: 30,
            restrictedActions: [ManagerPinOverride::ACTION_DISCOUNT]
        );

        $this->assertEquals('1234', $dto->currentPin);
        $this->assertEquals('5678', $dto->newPin);
        $this->assertEquals(30, $dto->lockTimeout);
        $this->assertContains(ManagerPinOverride::ACTION_DISCOUNT, $dto->restrictedActions);
    }

    public function test_manager_pin_override_dto_construction(): void
    {
        $dto = new ManagerPinOverrideDto(
            actionType: ManagerPinOverride::ACTION_REFUND,
            referenceType: 'sales_order',
            referenceId: 42,
            reason: 'Damaged item return'
        );

        $this->assertEquals(ManagerPinOverride::ACTION_REFUND, $dto->actionType);
        $this->assertEquals('sales_order', $dto->referenceType);
        $this->assertEquals(42, $dto->referenceId);
        $this->assertEquals('Damaged item return', $dto->reason);
    }

    public function test_verify_pin_dto_construction(): void
    {
        $dto = new VerifyPinDto(
            pin: ' 1234 ',
            actionType: ManagerPinOverride::ACTION_VIEW_DASHBOARD
        );

        $this->assertEquals(' 1234 ', $dto->pin);
        $this->assertEquals(ManagerPinOverride::ACTION_VIEW_DASHBOARD, $dto->actionType);
    }

    public function test_verify_manager_pin_request_rules(): void
    {
        $request = new VerifyManagerPinRequest;
        $rules = $request->rules();

        $this->assertArrayHasKey('pin', $rules);
        $this->assertContains('required', $rules['pin']);
        $this->assertContains('min:4', $rules['pin']);
        $this->assertContains('max:8', $rules['pin']);
    }

    public function test_update_manager_pin_settings_request_rules(): void
    {
        $request = new UpdateManagerPinSettingsRequest;
        $rules = $request->rules();

        $this->assertArrayHasKey('new_pin', $rules);
        $this->assertArrayHasKey('confirm_pin', $rules);
        $this->assertArrayHasKey('lock_timeout', $rules);
        $this->assertArrayHasKey('restricted_actions', $rules);
    }

    public function test_service_interface_binding_resolves_correctly(): void
    {
        $service = $this->app->make(ManagerPinServiceInterface::class);
        $this->assertInstanceOf(ManagerPinService::class, $service);
    }

    public function test_override_repository_binding_resolves_correctly(): void
    {
        $repo = $this->app->make(ManagerPinOverrideRepositoryInterface::class);
        $this->assertInstanceOf(ManagerPinOverrideRepository::class, $repo);
    }

    public function test_actions_resolve_via_service_container(): void
    {
        $this->assertInstanceOf(VerifyManagerPinAction::class, $this->app->make(VerifyManagerPinAction::class));
        $this->assertInstanceOf(UpdateManagerPinSettingsAction::class, $this->app->make(UpdateManagerPinSettingsAction::class));
        $this->assertInstanceOf(LogManagerPinOverrideAction::class, $this->app->make(LogManagerPinOverrideAction::class));
        $this->assertInstanceOf(GetManagerPinSettingsAction::class, $this->app->make(GetManagerPinSettingsAction::class));
        $this->assertInstanceOf(ListManagerPinOverridesAction::class, $this->app->make(ListManagerPinOverridesAction::class));
    }
}
