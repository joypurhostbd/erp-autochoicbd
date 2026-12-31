<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Tests\Unit;

use App\Modules\Purchase\Actions\ApprovePurchaseOrderAction;
use App\Modules\Purchase\Actions\CreatePurchaseOrderAction;
use App\Modules\Purchase\Dtos\ApprovePurchaseOrderDto;
use App\Modules\Purchase\Dtos\CreatePurchaseOrderDto;
use App\Modules\Purchase\Models\PurchaseOrder;
use Illuminate\Http\RedirectResponse;
use Tests\TestCase;

class CreatePurchaseOrderActionTest extends TestCase
{
    public function test_dto_financial_fields(): void
    {
        $dto = new CreatePurchaseOrderDto(
            supplier_id: 1,
            subtotal: 1000.00,
            total_amount: 1150.00,
            paid_amount: 500.00,
            discount_type: 'flat',
            discount_amount: 50.00,
            payment_due_date: '2026-09-01',
            is_recurring: true,
            next_renewal_date: '2026-10-01',
            items: [
                ['product_id' => 1, 'quantity' => 5, 'unit_cost' => 200.00],
            ],
        );

        $this->assertEquals(1000.00, $dto->subtotal);
        $this->assertEquals('flat', $dto->discount_type);
        $this->assertEquals(50.00, $dto->discount_amount);
        $this->assertEquals('2026-09-01', $dto->payment_due_date);
        $this->assertTrue($dto->is_recurring);
        $this->assertEquals('2026-10-01', $dto->next_renewal_date);
        $this->assertCount(1, $dto->items);
    }

    public function test_validation_requires_supplier(): void
    {
        $action = CreatePurchaseOrderAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('supplier_id', $rules);
        $this->assertContains('required', $rules['supplier_id']);
    }

    public function test_validation_requires_items(): void
    {
        $action = CreatePurchaseOrderAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('items', $rules);
        $this->assertContains('min:1', $rules['items']);
        $this->assertArrayHasKey('items.*.product_id', $rules);
        $this->assertArrayHasKey('items.*.profit_margin', $rules);
        $this->assertArrayHasKey('items.*.selling_price', $rules);
        $this->assertArrayHasKey('items.*.wholesale_selling_price', $rules);
    }

    public function test_html_response_redirects_to_purchase_orders_show(): void
    {
        $action = CreatePurchaseOrderAction::make();
        $mockPo = new PurchaseOrder;
        $mockPo->id = 99;

        $response = $action->htmlResponse($mockPo);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringContainsString('purchase-orders/99', $response->getTargetUrl());
    }

    public function test_approve_purchase_order_dto_and_rules(): void
    {
        $dto = ApprovePurchaseOrderDto::fromArray(['approval_notes' => 'Authorized']);
        $this->assertEquals('Authorized', $dto->approvalNotes);

        $action = ApprovePurchaseOrderAction::make();
        $rules = $action->rules();
        $this->assertArrayHasKey('approvalNotes', $rules);
        $this->assertArrayHasKey('approval_notes', $rules);

        $mockPo = new PurchaseOrder;
        $mockPo->id = 3;

        $response = $action->htmlResponse($mockPo);
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringContainsString('purchase-orders/3', $response->getTargetUrl());
    }
}
