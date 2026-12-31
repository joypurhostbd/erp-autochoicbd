<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Tests\Unit;

use App\Modules\Inventory\Commands\ReconcileInventoryCommand;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ReconcileInventoryCommandTest extends TestCase
{
    public function test_command_has_tenants_inventory_reconcile_alias(): void
    {
        $command = app(ReconcileInventoryCommand::class);
        $aliases = $command->getAliases();

        $this->assertContains('tenants:inventory:reconcile', $aliases);
    }

    public function test_tenants_inventory_reconcile_command_is_registered_in_artisan(): void
    {
        $allCommands = Artisan::all();

        $this->assertArrayHasKey('inventory:reconcile', $allCommands);
        $this->assertArrayHasKey('tenants:inventory:reconcile', $allCommands);
    }
}
