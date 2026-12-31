<?php

declare(strict_types=1);

namespace App\Modules\Crm\Tests\Unit;

use App\Modules\Crm\Actions\SendBulkCustomerDueNotificationAction;
use App\Modules\Crm\Models\Customer;
use App\Modules\Integrations\Services\CustomerNotificationService;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SendBulkCustomerDueNotificationActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('customers', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->string('name');
            $table->string('business_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zip_code')->nullable();
            $table->string('country')->nullable();
            $table->decimal('loyalty_points', 15, 2)->default(0);
            $table->string('loyalty_level')->default('bronze');
            $table->string('customer_group')->default('retail');
            $table->unsignedBigInteger('assigned_user_id')->nullable();
            $table->unsignedBigInteger('assigned_employee_id')->nullable();
            $table->decimal('store_credit_balance', 15, 2)->default(0);
            $table->decimal('due_balance', 15, 2)->default(0);
            $table->decimal('credit_limit', 15, 2)->nullable();
            $table->string('payment_terms')->nullable();
            $table->string('tax_id')->nullable();
            $table->decimal('total_spent', 15, 2)->default(0);
            $table->integer('total_orders')->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales_orders', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('warehouse_id')->default(1);
            $table->string('order_number')->nullable();
            $table->date('order_date')->default(now());
            $table->string('status')->default('completed');
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
            $table->string('payment_status')->default('partial');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customer_communication_logs', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->string('channel')->default('sms');
            $table->string('subject')->nullable();
            $table->text('body')->nullable();
            $table->string('recipient')->nullable();
            $table->string('status')->default('sent');
            $table->timestamp('sent_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function test_bulk_due_notification_dispatches_to_due_customers(): void
    {
        // Customer 1: Has opening due
        Customer::create([
            'name' => 'Kibria',
            'phone' => '01711111111',
            'due_balance' => 500.00,
        ]);

        // Customer 2: Has sales order due
        $cust2 = Customer::create([
            'name' => 'Rahim',
            'phone' => '01822222222',
            'due_balance' => 0.00,
        ]);

        SalesOrder::create([
            'customer_id' => $cust2->id,
            'order_number' => 'SO-1001',
            'order_date' => now(),
            'status' => 'completed',
            'total_amount' => 1000.00,
            'paid_amount' => 200.00,
            'due_amount' => 800.00,
            'payment_status' => 'partial',
        ]);

        // Customer 3: No due
        Customer::create([
            'name' => 'Karim No Due',
            'phone' => '01933333333',
            'due_balance' => 0.00,
        ]);

        $mockNotificationService = $this->createMock(CustomerNotificationService::class);
        $mockNotificationService->expects($this->exactly(2))
            ->method('sendDueReminderNotification')
            ->willReturn([
                'sms' => true,
                'email' => false,
                'whatsapp' => false,
                'messages' => ['SMS: Sent'],
            ]);

        $action = new SendBulkCustomerDueNotificationAction($mockNotificationService);
        $result = $action->run([
            'channels' => ['sms'],
            'target' => 'all',
        ]);

        $this->assertEquals(2, $result['total_targeted']);
        $this->assertEquals(2, $result['processed_count']);
        $this->assertEquals(2, $result['success_count']);
        $this->assertEquals(0, $result['failed_count']);
        $this->assertEquals(2, $result['channel_stats']['sms']);
    }

    public function test_bulk_due_notification_respects_direct_due_target(): void
    {
        Customer::create([
            'name' => 'Direct Due Cust',
            'phone' => '01711111111',
            'due_balance' => 300.00,
        ]);

        $cust2 = Customer::create([
            'name' => 'Order Due Only',
            'phone' => '01822222222',
            'due_balance' => 0.00,
        ]);

        SalesOrder::create([
            'customer_id' => $cust2->id,
            'order_number' => 'SO-1002',
            'status' => 'completed',
            'due_amount' => 400.00,
        ]);

        $mockNotificationService = $this->createMock(CustomerNotificationService::class);
        $mockNotificationService->expects($this->once())
            ->method('sendDueReminderNotification')
            ->willReturn([
                'sms' => true,
                'email' => false,
                'whatsapp' => false,
                'messages' => ['SMS: Sent'],
            ]);

        $action = new SendBulkCustomerDueNotificationAction($mockNotificationService);
        $result = $action->run([
            'channels' => ['sms'],
            'target' => 'direct_due',
        ]);

        $this->assertEquals(1, $result['total_targeted']);
        $this->assertEquals(1, $result['success_count']);
    }
}
