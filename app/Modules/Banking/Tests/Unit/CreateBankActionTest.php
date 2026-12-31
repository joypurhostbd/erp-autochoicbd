<?php

declare(strict_types=1);

namespace App\Modules\Banking\Tests\Unit;

use App\Modules\Banking\Actions\CreateBankAction;
use App\Modules\Banking\Dtos\CreateBankDto;
use Tests\TestCase;

class CreateBankActionTest extends TestCase
{
    public function test_dto_fields(): void
    {
        $dto = new CreateBankDto(
            name: 'City Bank',
            account_number: '1234567890',
            branch_name: 'Gulshan',
            opening_balance: 50000.00,
        );

        $this->assertEquals('City Bank', $dto->name);
        $this->assertEquals('1234567890', $dto->account_number);
        $this->assertEquals(50000.00, $dto->opening_balance);
    }

    public function test_default_active(): void
    {
        $dto = new CreateBankDto(
            name: 'Test Bank',
            account_number: '000',
        );

        $this->assertTrue($dto->is_active);
    }

    public function test_validation_rules(): void
    {
        $action = CreateBankAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('name', $rules);
        $this->assertArrayHasKey('account_number', $rules);
        $this->assertContains('required', $rules['name']);
    }
}
