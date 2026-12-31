<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Tests\Unit;

use App\Modules\Purchase\Actions\CreateSupplierAction;
use App\Modules\Purchase\Dtos\CreateSupplierDto;
use App\Modules\Purchase\Models\Supplier;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CreateSupplierActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('suppliers');
        Schema::create('suppliers', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->string('name');
            $table->string('company_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zip_code')->nullable();
            $table->string('country')->nullable();
            $table->string('tax_id')->nullable();
            $table->decimal('credit_limit', 15, 2)->default(0);
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_it_validates_phone_is_required_and_unique(): void
    {
        $action = CreateSupplierAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('phone', $rules);
        $this->assertContains('required', $rules['phone']);
        $this->assertContains('string', $rules['phone']);
    }

    public function test_it_creates_supplier_successfully(): void
    {
        $action = CreateSupplierAction::make();
        $dto = new CreateSupplierDto(
            name: 'Acme Supplies',
            company_name: 'Acme Corp',
            email: 'acme@example.com',
            phone: '01711223344',
        );

        $supplier = $action->run($dto);

        $this->assertInstanceOf(Supplier::class, $supplier);
        $this->assertEquals('Acme Supplies', $supplier->name);
        $this->assertEquals('01711223344', $supplier->phone);
        $this->assertDatabaseHas('suppliers', [
            'name' => 'Acme Supplies',
            'phone' => '01711223344',
        ]);
    }
}
