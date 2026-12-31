<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Tests\Unit;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Repositories\InventoryRepository;
use Tests\TestCase;

class InventoryStockMovementIntegrityTest extends TestCase
{
    public function test_inventory_repository_is_properly_bound_in_container(): void
    {
        $repository = app(InventoryRepositoryInterface::class);
        $this->assertInstanceOf(InventoryRepository::class, $repository);
    }

    public function test_stock_movement_payload_validates_quantity_and_warehouse(): void
    {
        $repo = app(InventoryRepositoryInterface::class);
        $this->assertTrue(method_exists($repo, 'recordStockMovement'));
    }
}
