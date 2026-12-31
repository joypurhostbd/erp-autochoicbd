<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Tests\Unit;

use App\Modules\Purchase\Actions\UpdatePurchaseOrderAction;
use App\Modules\Purchase\Dtos\UpdatePurchaseOrderDto;
use Tests\TestCase;

class UpdatePurchaseOrderActionTest extends TestCase
{
    public function test_dto_financial_and_items_fields(): void
    {
        $dto = new UpdatePurchaseOrderDto(
            supplier_id: 1,
            subtotal: 900.00,
            total_amount: 900.00,
            items: [
                ['product_id' => 1, 'quantity' => 3, 'unit_cost' => 300.00, 'selling_price' => 350.00],
            ],
        );

        $this->assertEquals(900.00, $dto->subtotal);
        $this->assertEquals(900.00, $dto->total_amount);
        $this->assertCount(1, $dto->items);
        $this->assertEquals(3, $dto->items[0]['quantity']);
    }

    public function test_validation_rules_contain_items(): void
    {
        $action = UpdatePurchaseOrderAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('items', $rules);
        $this->assertArrayHasKey('items.*.product_id', $rules);
        $this->assertArrayHasKey('items.*.quantity', $rules);
        $this->assertArrayHasKey('items.*.unit_cost', $rules);
        $this->assertArrayHasKey('items.*.profit_margin', $rules);
        $this->assertArrayHasKey('items.*.selling_price', $rules);
        $this->assertArrayHasKey('items.*.wholesale_selling_price', $rules);
    }
}
