<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Tests\Unit;

use App\Modules\Inventory\Actions\TransferStockAction;
use App\Modules\Inventory\Dtos\TransferStockDto;
use App\Modules\Inventory\Dtos\TransferStockItemDto;
use InvalidArgumentException;
use Tests\TestCase;

class TransferStockActionTest extends TestCase
{
    public function test_dto_rejects_same_warehouse(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $dto = new TransferStockDto(
            from_warehouse_id: 5,
            to_warehouse_id: 5,
            items: [new TransferStockItemDto(product_id: 1, quantity: 10.0)],
        );

        TransferStockAction::make()->run($dto);
    }

    public function test_dto_rejects_empty_items(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $dto = new TransferStockDto(from_warehouse_id: 1, to_warehouse_id: 2, items: []);

        TransferStockAction::make()->run($dto);
    }

    public function test_validation_rules(): void
    {
        $action = TransferStockAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('from_warehouse_id', $rules);
        $this->assertArrayHasKey('to_warehouse_id', $rules);
        $this->assertArrayHasKey('items', $rules);
        $this->assertArrayHasKey('items.*.product_id', $rules);
        $this->assertArrayHasKey('items.*.quantity', $rules);
        $this->assertContains('different:from_warehouse_id', $rules['to_warehouse_id']);
    }

    public function test_dto_fields(): void
    {
        $dto = new TransferStockDto(
            from_warehouse_id: 1,
            to_warehouse_id: 2,
            items: [new TransferStockItemDto(product_id: 10, quantity: 25.0)],
            transfer_date: '2026-01-15',
            reference: 'TF-20260115-0001',
            reason: 'Replenish retail',
            notes: 'Urgent transfer',
        );

        $this->assertEquals(1, $dto->from_warehouse_id);
        $this->assertEquals(2, $dto->to_warehouse_id);
        $this->assertCount(1, $dto->items);
        $this->assertEquals('2026-01-15', $dto->transfer_date);
        $this->assertEquals('TF-20260115-0001', $dto->reference);
        $this->assertEquals('Replenish retail', $dto->reason);
        $this->assertEquals('Urgent transfer', $dto->notes);
    }

    public function test_item_dto_fields(): void
    {
        $item = new TransferStockItemDto(
            product_id: 5,
            quantity: 25.0,
            variant_id: 3,
            batch_id: 7,
            serial_numbers: ['SN-001', 'SN-002'],
            unit_cost: 12.5,
        );

        $this->assertEquals(5, $item->product_id);
        $this->assertEquals(25.0, $item->quantity);
        $this->assertEquals(3, $item->variant_id);
        $this->assertEquals(7, $item->batch_id);
        $this->assertEquals(['SN-001', 'SN-002'], $item->serial_numbers);
        $this->assertEquals(12.5, $item->unit_cost);
    }

    public function test_dto_normalizes_legacy_single_product_payload(): void
    {
        $dto = TransferStockDto::fromArray([
            'product_id' => 5,
            'from_warehouse_id' => 1,
            'to_warehouse_id' => 2,
            'quantity' => 10.0,
            'unit_cost' => 7.5,
        ]);

        $this->assertCount(1, $dto->items);
        $this->assertEquals(5, $dto->items[0]->product_id);
        $this->assertEquals(10.0, $dto->items[0]->quantity);
        $this->assertEquals(7.5, $dto->items[0]->unit_cost);
        $this->assertEquals(1, $dto->from_warehouse_id);
        $this->assertEquals(2, $dto->to_warehouse_id);
    }

    public function test_dto_parses_multi_item_payload(): void
    {
        $dto = TransferStockDto::fromArray([
            'from_warehouse_id' => 1,
            'to_warehouse_id' => 2,
            'items' => [
                ['product_id' => 1, 'quantity' => 5],
                ['product_id' => 2, 'quantity' => 3, 'batch_id' => 4, 'variant_id' => 8],
            ],
        ]);

        $this->assertCount(2, $dto->items);
        $this->assertEquals(1, $dto->items[0]->product_id);
        $this->assertEquals(2, $dto->items[1]->product_id);
        $this->assertEquals(4, $dto->items[1]->batch_id);
        $this->assertEquals(8, $dto->items[1]->variant_id);
    }
}
