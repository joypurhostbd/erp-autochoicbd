<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Tests\Feature;

use App\Modules\Inventory\Actions\ListWarehousesAction;
use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Repositories\InventoryRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ListWarehousesActionTest extends TestCase
{
    protected InventoryRepositoryInterface $inventoryRepository;

    protected ListWarehousesAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('warehouses')) {
            Schema::create('warehouses', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->string('code')->nullable();
                $table->text('address')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->string('zip_code')->nullable();
                $table->string('country')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->integer('version')->default(0);
                $table->integer('optimistic_lock_expected_version')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('stock_ledgers')) {
            Schema::create('stock_ledgers', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->foreignId('product_id')->nullable();
                $table->foreignId('warehouse_id')->nullable();
                $table->string('transaction_type')->default('ADJUSTMENT');
                $table->decimal('quantity', 15, 4)->default(0);
                $table->timestamps();
            });
        }

        Warehouse::query()->delete();

        $this->inventoryRepository = app(InventoryRepository::class);
        $this->action = new ListWarehousesAction($this->inventoryRepository);
    }

    public function test_list_warehouses_action_returns_paginated_result_and_stats(): void
    {
        Warehouse::create([
            'name' => 'Main Warehouse',
            'code' => 'WH-01',
            'is_active' => true,
            'is_default' => true,
        ]);

        Warehouse::create([
            'name' => 'Secondary Warehouse',
            'code' => 'WH-02',
            'is_active' => false,
            'is_default' => false,
        ]);

        $request = Request::create('/warehouses', 'GET');
        $result = $this->action->run($request);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('warehouses', $result);
        $this->assertInstanceOf(LengthAwarePaginator::class, $result['warehouses']);
        $this->assertEquals(2, $result['warehouses']->total());
        $this->assertEquals(2, $result['totalWarehouses']);
        $this->assertEquals(1, $result['activeWarehouses']);
        $this->assertNotNull($result['defaultWarehouse']);
        $this->assertEquals('Main Warehouse', $result['defaultWarehouse']->name);
    }

    public function test_list_warehouses_action_filters_by_search(): void
    {
        Warehouse::create(['name' => 'Dhaka Central Hub', 'code' => 'DHK-01', 'is_active' => true]);
        Warehouse::create(['name' => 'Chittagong Depot', 'code' => 'CTG-01', 'is_active' => true]);

        $request = Request::create('/warehouses', 'GET', ['search' => 'Dhaka']);
        $result = $this->action->run($request);

        $this->assertEquals(1, $result['warehouses']->total());
        $this->assertEquals('Dhaka Central Hub', $result['warehouses']->first()->name);
    }

    public function test_list_warehouses_action_filters_by_status(): void
    {
        Warehouse::create(['name' => 'Active WH', 'code' => 'A-01', 'is_active' => true]);
        Warehouse::create(['name' => 'Inactive WH', 'code' => 'I-01', 'is_active' => false]);

        $request = Request::create('/warehouses', 'GET', ['is_active' => '1']);
        $result = $this->action->run($request);

        $this->assertEquals(1, $result['warehouses']->total());
        $this->assertEquals('Active WH', $result['warehouses']->first()->name);
    }
}
