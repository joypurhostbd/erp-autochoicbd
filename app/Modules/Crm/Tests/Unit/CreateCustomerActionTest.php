<?php

declare(strict_types=1);

namespace App\Modules\Crm\Tests\Unit;

use App\Modules\Crm\Actions\CreateCustomerAction;
use App\Modules\Crm\Dtos\CreateCustomerDto;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Services\CustomerService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CreateCustomerActionTest extends TestCase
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

        Schema::create('customer_store_credit_transactions', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->string('type');
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_before', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->date('expires_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_due_transactions', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->decimal('amount', 15, 2);
            $table->string('type');
            $table->text('note')->nullable();
            $table->string('payment_method')->nullable();
            $table->unsignedBigInteger('payment_bank_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function test_it_creates_a_customer(): void
    {
        $dto = new CreateCustomerDto(
            name: 'Test Customer',
            email: 'test@example.com',
            phone: '01700000000',
            address: 'Dhaka',
            city: 'Dhaka',
        );

        $customer = CreateCustomerAction::make()->run($dto);

        $this->assertInstanceOf(Customer::class, $customer);
        $this->assertEquals('Test Customer', $customer->name);
        $this->assertEquals('test@example.com', $customer->email);
        $this->assertTrue($customer->is_active);
    }

    public function test_it_creates_customer_with_initial_credit_and_due(): void
    {
        $dto = new CreateCustomerDto(
            name: 'Financial Customer',
            store_credit_balance: 500.00,
            initial_due_balance: 200.00,
            initial_due_note: 'Opening software migration balance',
        );

        $customer = CreateCustomerAction::make()->run($dto);

        $this->assertEquals(500.00, (float) $customer->store_credit_balance);
        $this->assertEquals(200.00, (float) $customer->due_balance);

        $this->assertDatabaseHas('customer_store_credit_transactions', [
            'customer_id' => $customer->id,
            'type' => 'credit',
            'amount' => 500.00,
        ]);

        $this->assertDatabaseHas('customer_due_transactions', [
            'customer_id' => $customer->id,
            'type' => 'debit',
            'amount' => 200.00,
            'note' => 'Opening software migration balance',
        ]);
    }

    public function test_it_validates_required_name(): void
    {
        $action = CreateCustomerAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('name', $rules);
        $this->assertContains('required', $rules['name']);
    }

    public function test_dto_has_all_fields(): void
    {
        $dto = new CreateCustomerDto(name: 'Test');

        $this->assertEquals('Test', $dto->name);
        $this->assertNull($dto->email);
        $this->assertEquals('bronze', $dto->loyalty_level);
        $this->assertEquals('retail', $dto->customer_group);
        $this->assertTrue($dto->is_active);
    }

    public function test_it_validates_phone_rules(): void
    {
        $action = CreateCustomerAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('phone', $rules);
        $this->assertContains('required', $rules['phone']);
        $this->assertContains('string', $rules['phone']);
    }

    public function test_customer_service_calculate_points_earned_with_various_types(): void
    {
        $service = new CustomerService;

        // Default rate is 0 without setting, should return 0.0 without errors for float, int, or string
        $this->assertEquals(0.0, $service->calculatePointsEarned(150.50));
        $this->assertEquals(0.0, $service->calculatePointsEarned('150.50'));
        $this->assertEquals(0.0, $service->calculatePointsEarned(200));

        $this->assertEquals(0.0, $service->calculateAmountFromPoints(50.0));
        $this->assertEquals(0.0, $service->calculateAmountFromPoints('50.00'));
    }
}
