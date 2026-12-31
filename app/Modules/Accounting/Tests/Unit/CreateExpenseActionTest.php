<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Tests\Unit;

use App\Modules\Accounting\Actions\CreateExpenseAction;
use App\Modules\Accounting\Dtos\CreateExpenseDto;
use App\Modules\Accounting\Services\CashRegisterSessionService;
use Tests\TestCase;

class CreateExpenseActionTest extends TestCase
{
    public function test_dto_fields(): void
    {
        $dto = new CreateExpenseDto(
            expense_title: 'Office Supplies',
            amount: 1500.00,
            category: 'office',
            details: 'Monthly stationery',
        );

        $this->assertEquals('Office Supplies', $dto->expense_title);
        $this->assertEquals(1500.00, $dto->amount);
        $this->assertEquals('office', $dto->category);
    }

    public function test_default_category(): void
    {
        $dto = new CreateExpenseDto(
            expense_title: 'Misc',
            amount: 100.00,
        );

        $this->assertEquals('general', $dto->category);
    }

    public function test_validation_rules(): void
    {
        $action = CreateExpenseAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('expense_title', $rules);
        $this->assertArrayHasKey('amount', $rules);
        $this->assertContains('required', $rules['expense_title']);
    }

    public function test_expense_and_cash_movement_service_resolution(): void
    {
        $this->assertTrue(class_exists(CashRegisterSessionService::class));
        $resolved = CashRegisterSessionService::resolveActiveSessionId(null, null);
        $this->assertNull($resolved);
    }
}
