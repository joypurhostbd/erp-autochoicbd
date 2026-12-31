<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Unit;

use App\Modules\Crm\Models\Customer;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesOrderPaymentValidationService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SalesOrderPaymentValidationServiceTest extends TestCase
{
    protected SalesOrderPaymentValidationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SalesOrderPaymentValidationService;
    }

    public function test_walk_in_customer_with_zero_due_and_full_payment_passes(): void
    {
        $this->expectNotToPerformAssertions();
        $this->service->validateWalkInPayment(
            customerId: null,
            dueAmount: 0.00,
            paymentType: 'full',
            paymentMethod: 'cash'
        );
    }

    public function test_walk_in_customer_rejects_partial_payment_type(): void
    {
        $this->expectException(ValidationException::class);

        try {
            $this->service->validateWalkInPayment(
                customerId: null,
                dueAmount: 0.00,
                paymentType: 'partial',
                paymentMethod: 'cash'
            );
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment_type', $e->errors());
            $this->assertStringContainsString('Due/partial selling is not allowed for Walk-in Customer', $e->errors()['payment_type'][0]);
            throw $e;
        }
    }

    public function test_walk_in_customer_rejects_emi_payment_type(): void
    {
        $this->expectException(ValidationException::class);

        try {
            $this->service->validateWalkInPayment(
                customerId: null,
                dueAmount: 0.00,
                paymentType: 'emi',
                paymentMethod: 'cash'
            );
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment_type', $e->errors());
            $this->assertStringContainsString('EMI / installment plan is not allowed for Walk-in Customer', $e->errors()['payment_type'][0]);
            throw $e;
        }
    }

    public function test_walk_in_customer_rejects_credit_payment_method(): void
    {
        $this->expectException(ValidationException::class);

        try {
            $this->service->validateWalkInPayment(
                customerId: null,
                dueAmount: 0.00,
                paymentType: 'full',
                paymentMethod: 'credit'
            );
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment_method', $e->errors());
            $this->assertStringContainsString('Credit payment is not allowed for Walk-in Customer', $e->errors()['payment_method'][0]);
            throw $e;
        }
    }

    public function test_walk_in_customer_rejects_due_payment_method(): void
    {
        $this->expectException(ValidationException::class);

        try {
            $this->service->validateWalkInPayment(
                customerId: null,
                dueAmount: 0.00,
                paymentType: 'full',
                paymentMethod: 'due'
            );
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment_method', $e->errors());
            $this->assertStringContainsString('Credit payment is not allowed for Walk-in Customer', $e->errors()['payment_method'][0]);
            throw $e;
        }
    }

    public function test_walk_in_customer_rejects_positive_due_amount(): void
    {
        $this->expectException(ValidationException::class);

        try {
            $this->service->validateWalkInPayment(
                customerId: null,
                dueAmount: 150.00,
                paymentType: 'full',
                paymentMethod: 'cash'
            );
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('paid_amount', $e->errors());
            $this->assertStringContainsString('Walk-in Customer cannot have an unpaid or due balance', $e->errors()['paid_amount'][0]);
            throw $e;
        }
    }

    public function test_customer_model_is_walk_in_customer_id_helper(): void
    {
        $this->assertTrue(Customer::isWalkInCustomerId(null));
        $this->assertTrue(Customer::isWalkInCustomerId(0));
    }

    public function test_customer_instance_is_walk_in_helper(): void
    {
        $walkInCustomer = new Customer(['name' => 'Walk-in Customer']);
        $this->assertTrue($walkInCustomer->isWalkIn());

        $regularCustomer = new Customer(['name' => 'John Doe']);
        $this->assertFalse($regularCustomer->isWalkIn());
    }

    public function test_sales_order_is_walk_in_helper(): void
    {
        $order = new SalesOrder(['customer_id' => null]);
        $this->assertTrue($order->isWalkIn());
    }
}
