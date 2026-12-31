<?php

declare(strict_types=1);

namespace App\Modules\Hr\Tests\Unit;

use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Models\EmployeeCommission;
use App\Modules\Hr\Services\CommissionService;
use App\Modules\Hr\UI\WEB\Controllers\CommissionController;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class CommissionPayoutTest extends TestCase
{
    public function test_employee_commission_fillable_and_casts(): void
    {
        $commission = new EmployeeCommission([
            'tenant_id' => 'pos',
            'employee_id' => 1,
            'amount' => 500.00,
            'status' => EmployeeCommission::STATUS_PENDING,
            'payment_reference' => 'TRX-12345',
            'cancelled_at' => '2026-09-07 12:00:00',
            'cancelled_by' => 2,
            'cancellation_reason' => 'Customer refunded product',
        ]);

        $this->assertEquals('TRX-12345', $commission->payment_reference);
        $this->assertEquals(2, $commission->cancelled_by);
        $this->assertEquals('Customer refunded product', $commission->cancellation_reason);
        $this->assertInstanceOf(Carbon::class, $commission->cancelled_at);
        $this->assertEquals(500.00, (float) $commission->amount);
    }

    public function test_commission_holding_period_and_maturity(): void
    {
        // 1. Commission created today with 7 holding days => NOT matured, 7 days remaining
        $freshCommission = new EmployeeCommission([
            'type' => EmployeeCommission::TYPE_SALE,
        ]);
        $freshCommission->created_at = now();
        $this->assertFalse($freshCommission->isMatured(7));
        $this->assertEquals(7, $freshCommission->holdingDaysRemaining(7));
        $this->assertNotNull($freshCommission->maturesAt(7));

        // 2. Commission created 10 days ago with 7 holding days => MATURED, 0 days remaining
        $oldCommission = new EmployeeCommission([
            'type' => EmployeeCommission::TYPE_SALE,
        ]);
        $oldCommission->created_at = now()->subDays(10);
        $this->assertTrue($oldCommission->isMatured(7));
        $this->assertEquals(0, $oldCommission->holdingDaysRemaining(7));

        // 3. Customer acquisition bonus is always immediately matured regardless of holding days
        $referralCommission = new EmployeeCommission([
            'type' => EmployeeCommission::TYPE_CUSTOMER_ADDED,
        ]);
        $referralCommission->created_at = now();
        $this->assertTrue($referralCommission->isMatured(7));
        $this->assertEquals(0, $referralCommission->holdingDaysRemaining(7));

        // 4. When holding days is 0, everything is matured
        $this->assertTrue($freshCommission->isMatured(0));
        $this->assertEquals(0, $freshCommission->holdingDaysRemaining(0));
    }

    public function test_relationships_defined_on_commission_model(): void
    {
        $commission = new EmployeeCommission;

        $this->assertInstanceOf(BelongsTo::class, $commission->employee());
        $this->assertInstanceOf(BelongsTo::class, $commission->salesOrder());
        $this->assertInstanceOf(BelongsTo::class, $commission->customer());
        $this->assertInstanceOf(BelongsTo::class, $commission->paymentBank());
        $this->assertInstanceOf(BelongsTo::class, $commission->paidByUser());
        $this->assertInstanceOf(BelongsTo::class, $commission->cancelledByUser());
    }

    public function test_cancel_commission_throws_when_not_pending(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Only pending commissions can be cancelled.');

        $service = app(CommissionService::class);
        $commission = new EmployeeCommission([
            'status' => EmployeeCommission::STATUS_PAID,
        ]);

        $service->cancelCommission($commission, 'Disputed');
    }

    public function test_commission_controller_binding(): void
    {
        $controller = app(CommissionController::class);
        $this->assertInstanceOf(CommissionController::class, $controller);
    }

    public function test_commission_export_streams_csv(): void
    {
        $controller = app(CommissionController::class);
        $request = new Request;
        $response = $controller->export($request);

        $this->assertInstanceOf(StreamedResponse::class, $response);
        $this->assertEquals('text/csv; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename=commissions-report-', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_commission_routes_registered(): void
    {
        $routes = app('router')->getRoutes();

        $this->assertNotNull($routes->getByName('commissions.index'));
        $this->assertNotNull($routes->getByName('commissions.export'));
        $this->assertNotNull($routes->getByName('commissions.mark-paid'));
        $this->assertNotNull($routes->getByName('commissions.cancel'));
        $this->assertNotNull($routes->getByName('commissions.mark-paid-multiple'));
        $this->assertNotNull($routes->getByName('commissions.disburse-employee'));
    }

    public function test_calculate_staff_payroll_summary_aggregations(): void
    {
        Schema::dropIfExists('employee_commissions');
        Schema::dropIfExists('employees');

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->string('employee_id')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('designation')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('employee_commissions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('sales_order_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('type')->default('sale');
            $table->decimal('order_amount', 15, 2)->default(0);
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('status')->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('paid_by')->nullable();
            $table->string('payment_method')->nullable();
            $table->unsignedBigInteger('payment_bank_id')->nullable();
            $table->string('payment_reference')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('reverses_commission_id')->nullable();
            $table->timestamps();
        });

        // 1. Employee without any commissions
        Employee::create([
            'employee_id' => 'EMP-NO-COMM',
            'first_name' => 'Zero',
            'last_name' => 'Commission',
            'email' => 'zero@example.com',
        ]);

        // 2. Employee with commissions
        $empWithComm = Employee::create([
            'employee_id' => 'EMP-HAS-COMM',
            'first_name' => 'Active',
            'last_name' => 'Earner',
            'email' => 'earner@example.com',
        ]);

        EmployeeCommission::create([
            'employee_id' => $empWithComm->id,
            'amount' => 150.00,
            'status' => EmployeeCommission::STATUS_PENDING,
        ]);

        EmployeeCommission::create([
            'employee_id' => $empWithComm->id,
            'amount' => 350.00,
            'status' => EmployeeCommission::STATUS_PAID,
        ]);

        $controller = app(CommissionController::class);
        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('calculateStaffPayrollSummary');
        $method->setAccessible(true);

        $summary = $method->invoke($controller, 7);

        // Assert only employees with commissions are returned
        $this->assertCount(1, $summary);
        $first = $summary->first();
        $this->assertEquals($empWithComm->id, $first->id);
        $this->assertEquals(2, $first->total_commissions_count);
        $this->assertEquals(1, $first->pending_commissions_count);
        $this->assertEquals(1, $first->paid_commissions_count);
        $this->assertEquals(500.00, (float) $first->total_amount);
        $this->assertEquals(150.00, (float) $first->pending_amount);
        $this->assertEquals(350.00, (float) $first->paid_amount);
    }
}
