<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Tests\Unit;

use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Policies\StockPolicy;
use Tests\TestCase;

class StockAdjustmentPolicyTest extends TestCase
{
    protected StockPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new StockPolicy;
    }

    public function test_user_with_adjust_permission_can_adjust(): void
    {
        $user = new User;
        $user->id = 1;

        // Mock hasPermission to return true for inventory.adjust
        $mockUser = $this->createMock(User::class);
        $mockUser->method('hasPermission')->willReturnMap([
            ['inventory.adjust', true],
        ]);

        $this->assertTrue($this->policy->adjust($mockUser));
    }

    public function test_user_without_adjust_permission_cannot_adjust(): void
    {
        $mockUser = $this->createMock(User::class);
        $mockUser->method('hasPermission')->willReturnMap([
            ['inventory.adjust', false],
        ]);

        $this->assertFalse($this->policy->adjust($mockUser));
    }

    public function test_user_with_view_permission_can_view(): void
    {
        $mockUser = $this->createMock(User::class);
        $mockUser->method('hasPermission')->willReturnMap([
            ['inventory.view', true],
        ]);

        $this->assertTrue($this->policy->viewAny($mockUser));
    }

    public function test_user_without_view_permission_cannot_view(): void
    {
        $mockUser = $this->createMock(User::class);
        $mockUser->method('hasPermission')->willReturnMap([
            ['inventory.view', false],
        ]);

        $this->assertFalse($this->policy->viewAny($mockUser));
    }

    public function test_user_with_transfer_permission_can_transfer(): void
    {
        $mockUser = $this->createMock(User::class);
        $mockUser->method('hasPermission')->willReturnMap([
            ['inventory.transfer', true],
        ]);

        $this->assertTrue($this->policy->transfer($mockUser));
    }

    public function test_user_without_transfer_permission_cannot_transfer(): void
    {
        $mockUser = $this->createMock(User::class);
        $mockUser->method('hasPermission')->willReturnMap([
            ['inventory.transfer', false],
        ]);

        $this->assertFalse($this->policy->transfer($mockUser));
    }
}
