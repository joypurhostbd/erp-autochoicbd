<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Unit;

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Purchase\Services\PurchasePricingCalculator;
use App\Modules\Settings\Models\Setting;
use App\Ship\Services\ProfitMarginCalculator;
use PHPUnit\Framework\TestCase;

class SalesProfitMarginVisibilityTest extends TestCase
{
    public function test_shared_profit_margin_calculator_computes_net_and_order_margins(): void
    {
        $calc = new ProfitMarginCalculator;

        $this->assertSame(12.0, $calc->calculateNetUnitPrice(12.0, 0.0));
        $this->assertSame(10.8, $calc->calculateNetUnitPrice(12.0, 10.0));
        $this->assertSame(0.0, $calc->calculateNetUnitPrice(12.0, 150.0));

        $this->assertSame(20.0, $calc->calculateEffectiveLineMargin(10.0, 12.0, 0.0));
        $this->assertSame(8.0, $calc->calculateEffectiveLineMargin(10.0, 12.0, 10.0));
        $this->assertSame(-10.0, $calc->calculateEffectiveLineMargin(10.0, 12.0, 25.0));
        $this->assertNull($calc->calculateEffectiveLineMargin(0.0, 12.0, 0.0));

        $this->assertSame(15.0, $calc->calculateOrderMargin(100.0, 115.0));
        $this->assertSame(-20.0, $calc->calculateOrderMargin(100.0, 80.0));
        $this->assertNull($calc->calculateOrderMargin(0.0, 100.0));
    }

    public function test_purchase_pricing_calculator_remains_backward_compatible(): void
    {
        $purchaseCalc = new PurchasePricingCalculator;
        $this->assertInstanceOf(ProfitMarginCalculator::class, $purchaseCalc);
        $this->assertSame(11.0, $purchaseCalc->calculateSellingPriceFromMargin(10.0, 10.0));
        $this->assertSame(20.0, $purchaseCalc->calculateMarginFromSellingPrice(10.0, 12.0));
    }

    public function test_setting_key_and_role_slug_constants_are_defined(): void
    {
        $this->assertSame('sales_order_show_profit_margin', Setting::KEY_SALES_ORDER_SHOW_PROFIT_MARGIN);
        $this->assertSame(['admin', 'manager'], Role::MANAGEMENT_SLUGS);
    }

    public function test_can_view_sales_profit_margin_allows_only_super_admin_admin_and_manager(): void
    {
        $superAdmin = $this->makeUserWithRoles([], true);
        $admin = $this->makeUserWithRoles([Role::SLUG_ADMIN]);
        $manager = $this->makeUserWithRoles([Role::SLUG_MANAGER]);
        $cashier = $this->makeUserWithRoles(['cashier']);
        $plain = $this->makeUserWithRoles([]);

        $this->assertTrue($superAdmin->canViewSalesProfitMargin());
        $this->assertTrue($admin->canViewSalesProfitMargin());
        $this->assertTrue($manager->canViewSalesProfitMargin());
        $this->assertFalse($cashier->canViewSalesProfitMargin());
        $this->assertFalse($plain->canViewSalesProfitMargin());
    }

    /**
     * @param  list<string>  $roleSlugs
     */
    private function makeUserWithRoles(array $roleSlugs, bool $isSuperAdmin = false): User
    {
        return new class($roleSlugs, $isSuperAdmin) extends User
        {
            /** @param list<string> $mockRoles */
            public function __construct(private array $mockRoles = [], private bool $mockSuperAdmin = false)
            {
                parent::__construct();
            }

            public function isSuperAdmin(): bool
            {
                return $this->mockSuperAdmin;
            }

            public function getCachedRoleSlugs(): array
            {
                return $this->mockRoles;
            }
        };
    }
}
