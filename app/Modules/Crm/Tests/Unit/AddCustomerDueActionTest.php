<?php

declare(strict_types=1);

namespace App\Modules\Crm\Tests\Unit;

use App\Modules\Crm\Actions\AddCustomerDueAction;
use App\Modules\Crm\Dtos\AddCustomerDueDto;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AddCustomerDueActionTest extends TestCase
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

        Schema::create('customer_due_transactions', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->decimal('amount', 15, 2);
            $table->string('type')->default('debit');
            $table->string('payment_method')->nullable();
            $table->unsignedBigInteger('payment_bank_id')->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function test_can_add_opening_due_to_customer(): void
    {
        $customer = Customer::create([
            'name' => 'John Customer',
            'phone' => '01700000001',
            'due_balance' => 0,
        ]);

        $dto = new AddCustomerDueDto(
            amount: 5000.00,
            due_type: 'opening_due',
            effective_date: '2026-08-01',
            reference_no: 'REF-MIGRATE-01',
            note: 'Previous ERP software migration'
        );

        $action = app(AddCustomerDueAction::class);
        $updated = $action->run($customer, $dto);

        $this->assertEquals(5000.00, (float) $updated->due_balance);

        $this->assertDatabaseHas('customer_due_transactions', [
            'customer_id' => $customer->id,
            'amount' => 5000.00,
            'type' => CustomerDueTransaction::TYPE_DEBIT,
        ]);

        $tx = CustomerDueTransaction::where('customer_id', $customer->id)->first();
        $this->assertStringContainsString('Opening Balance', $tx->note);
        $this->assertStringContainsString('REF-MIGRATE-01', $tx->note);
        $this->assertStringContainsString('2026-08-01', $tx->created_at->toDateString());
    }

    public function test_can_add_direct_due_adjustment(): void
    {
        $customer = Customer::create([
            'name' => 'Existing Customer',
            'phone' => '01700000002',
            'due_balance' => 1000.00,
        ]);

        $dto = new AddCustomerDueDto(
            amount: 2500.00,
            due_type: 'direct_adjustment',
            note: 'Manual adjustment agreed by manager'
        );

        $action = app(AddCustomerDueAction::class);
        $updated = $action->run($customer, $dto);

        $this->assertEquals(3500.00, (float) $updated->due_balance);
        $this->assertDatabaseCount('customer_due_transactions', 1);
    }
}
