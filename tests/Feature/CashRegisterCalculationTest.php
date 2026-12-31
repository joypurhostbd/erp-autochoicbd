<?php

namespace Tests\Feature;

use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturnRefund;
use Tests\TestCase;

class CashRegisterCalculationTest extends TestCase
{
    public function test_cash_register_session_service_can_be_instantiated(): void
    {
        $service = app(CashRegisterSessionService::class);
        $this->assertInstanceOf(CashRegisterSessionService::class, $service);
    }

    public function test_expected_cash_arithmetic_formula(): void
    {
        $openingCash = 74838.00;
        $cashSalesNew = 19305.00;
        $cashOrderDues = 15760.00;
        $cashDirectDues = 4600.00;
        $totalDueCollected = $cashOrderDues + $cashDirectDues; // 20360.00
        $expenses = 2020.00;
        $cashPurchasePayments = 0.00;
        $cashSupplierRefunds = 0.00;
        $customerCashRefunds = 0.00;
        $cashDeposits = 0.00;
        $cashWithdrawals = 0.00;
        $addCash = 0.00;
        $removeCash = 0.00;

        $netCash = ($cashSalesNew + $totalDueCollected + $cashSupplierRefunds + $cashWithdrawals + $addCash)
            - ($cashPurchasePayments + $expenses + $customerCashRefunds + $cashDeposits + $removeCash);

        $expectedCash = $openingCash + $netCash;

        $this->assertEquals(20360.00, $totalDueCollected);
        $this->assertEquals(37645.00, $netCash);
        $this->assertEquals(112483.00, $expectedCash);
    }

    public function test_warehouse_resolve_default_warehouse_id_method_exists(): void
    {
        $this->assertTrue(method_exists(Warehouse::class, 'resolveDefaultWarehouseId'));
    }

    public function test_models_have_cash_register_session_relationship(): void
    {
        $this->assertTrue(method_exists(Payment::class, 'cashRegisterSession'));
        $this->assertTrue(method_exists(SalesOrder::class, 'cashRegisterSession'));
        $this->assertTrue(method_exists(Expense::class, 'cashRegisterSession'));
        $this->assertTrue(method_exists(CustomerDueTransaction::class, 'cashRegisterSession'));
        $this->assertTrue(method_exists(PurchaseOrderPayment::class, 'cashRegisterSession'));
        $this->assertTrue(method_exists(CashBankMovement::class, 'cashRegisterSession'));
        $this->assertTrue(method_exists(SalesReturnRefund::class, 'cashRegisterSession'));
    }

    public function test_cash_register_session_has_transaction_relationships(): void
    {
        $sessionClass = CashRegisterSession::class;
        $this->assertTrue(method_exists($sessionClass, 'payments'));
        $this->assertTrue(method_exists($sessionClass, 'salesOrders'));
        $this->assertTrue(method_exists($sessionClass, 'expenses'));
        $this->assertTrue(method_exists($sessionClass, 'customerDueTransactions'));
        $this->assertTrue(method_exists($sessionClass, 'purchaseOrderPayments'));
        $this->assertTrue(method_exists($sessionClass, 'cashBankMovements'));
        $this->assertTrue(method_exists($sessionClass, 'salesReturnRefunds'));
    }

    public function test_resolve_active_session_id_handles_missing_or_null_cleanly(): void
    {
        $resolved = CashRegisterSessionService::resolveActiveSessionId(null, null);
        $this->assertNull($resolved);

        $resolvedWithWarehouse = CashRegisterSessionService::resolveActiveSessionId(999999, null);
        $this->assertNull($resolvedWithWarehouse);
    }
}
