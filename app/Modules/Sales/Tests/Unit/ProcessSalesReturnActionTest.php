<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Unit;

use App\Modules\Sales\Dtos\ReturnSaleDto;
use App\Modules\Sales\Requests\ReturnSaleRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ProcessSalesReturnActionTest extends TestCase
{
    public function test_return_sale_dto_instantiation_and_serialization(): void
    {
        $dto = new ReturnSaleDto(
            sales_order_id: 101,
            restocking_fee: 25.50,
            reason_summary: 'Defective packaging',
            customer_note: 'Customer noticed damage upon unboxing',
            staff_note: 'Verified by counter staff',
            items: [
                [
                    'sales_order_item_id' => 1,
                    'return_quantity' => 1,
                    'settlement_type' => 'refund',
                    'condition' => 'damaged',
                    'disposition' => 'damaged_inventory',
                    'serial_imei' => 'SN123456789',
                    'return_reason' => 'Defective',
                ],
            ]
        );

        $this->assertEquals(101, $dto->sales_order_id);
        $this->assertEquals(25.50, $dto->restocking_fee);
        $this->assertEquals('Defective packaging', $dto->reason_summary);
        $this->assertCount(1, $dto->items);

        $array = $dto->toArray();
        $this->assertArrayHasKey('sales_order_id', $array);
        $this->assertArrayHasKey('items', $array);
        $this->assertEquals(101, $array['sales_order_id']);
    }

    public function test_return_sale_dto_from_array_maps_validated_fields(): void
    {
        $dto = ReturnSaleDto::fromArray([
            'sales_order_id' => 7,
            'restocking_fee' => 10,
            'items' => [
                ['sales_order_item_id' => 3, 'return_quantity' => 2, 'settlement_type' => 'refund'],
            ],
        ]);

        $this->assertEquals(7, $dto->sales_order_id);
        $this->assertEquals(10.0, $dto->restocking_fee);
        $this->assertEquals(2, $dto->items[0]['return_quantity']);
    }

    public function test_return_sale_request_contains_required_validation_fields(): void
    {
        $rules = (new ReturnSaleRequest)->rules();

        $this->assertArrayHasKey('sales_order_id', $rules);
        $this->assertArrayHasKey('items', $rules);
        $this->assertArrayHasKey('items.*.sales_order_item_id', $rules);
        $this->assertArrayHasKey('items.*.return_quantity', $rules);
        $this->assertArrayHasKey('items.*.settlement_type', $rules);
    }

    public function test_return_sale_request_allows_zero_qty_if_at_least_one_item_positive(): void
    {
        $request = new ReturnSaleRequest;
        $validator = Validator::make([
            'sales_order_id' => 1,
            'items' => [
                ['sales_order_item_id' => 1, 'return_quantity' => 0, 'settlement_type' => 'refund'],
                ['sales_order_item_id' => 2, 'return_quantity' => 2, 'settlement_type' => 'refund'],
            ],
        ], [
            'sales_order_id' => 'required',
            'items' => 'required|array|min:1',
            'items.*.sales_order_item_id' => 'required',
            'items.*.return_quantity' => 'nullable|numeric|min:0',
            'items.*.settlement_type' => 'nullable|string|in:refund,exchange,store_credit',
        ]);

        $request->merge([
            'sales_order_id' => 1,
            'items' => [
                ['sales_order_item_id' => 1, 'return_quantity' => 0, 'settlement_type' => 'refund'],
                ['sales_order_item_id' => 2, 'return_quantity' => 2, 'settlement_type' => 'refund'],
            ],
        ]);
        $request->withValidator($validator);

        $this->assertFalse($validator->fails());
    }

    public function test_return_sale_request_fails_if_all_items_zero_quantity(): void
    {
        $request = new ReturnSaleRequest;
        $validator = Validator::make([
            'sales_order_id' => 1,
            'items' => [
                ['sales_order_item_id' => 1, 'return_quantity' => 0, 'settlement_type' => 'refund'],
            ],
        ], [
            'sales_order_id' => 'required',
            'items' => 'required|array|min:1',
            'items.*.sales_order_item_id' => 'required',
            'items.*.return_quantity' => 'nullable|numeric|min:0',
            'items.*.settlement_type' => 'nullable|string|in:refund,exchange,store_credit',
        ]);

        $request->merge([
            'sales_order_id' => 1,
            'items' => [
                ['sales_order_item_id' => 1, 'return_quantity' => 0, 'settlement_type' => 'refund'],
            ],
        ]);
        $request->withValidator($validator);

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('items'));
    }

    public function test_return_sale_supports_bulk_serial_imei_payload(): void
    {
        $bulkSerials = implode(', ', array_map(fn ($i) => '260824'.str_pad((string) $i, 8, '0', STR_PAD_LEFT), range(1, 400)));
        $this->assertGreaterThan(3000, strlen($bulkSerials));

        $dto = ReturnSaleDto::fromArray([
            'sales_order_id' => 101,
            'items' => [
                [
                    'sales_order_item_id' => 574,
                    'return_quantity' => 400,
                    'settlement_type' => 'adjust_due',
                    'serial_imei' => $bulkSerials,
                ],
            ],
        ]);

        $this->assertEquals(101, $dto->sales_order_id);
        $this->assertEquals(400, $dto->items[0]['return_quantity']);
        $this->assertEquals($bulkSerials, $dto->items[0]['serial_imei']);
    }
}
