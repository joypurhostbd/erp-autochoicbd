<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Tests\Unit;

use App\Modules\Purchase\Services\PurchasePricingCalculator;
use PHPUnit\Framework\TestCase;

class PurchasePricingCalculatorTest extends TestCase
{
    private PurchasePricingCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new PurchasePricingCalculator;
    }

    public function test_forward_calculation_matches_ten_percent_example(): void
    {
        $this->assertSame(11.0, $this->calculator->calculateSellingPriceFromMargin(10.0, 10.0));
    }

    public function test_reverse_calculation_matches_twenty_percent_example(): void
    {
        $this->assertSame(20.0, $this->calculator->calculateMarginFromSellingPrice(10.0, 12.0));
    }

    public function test_decimal_precision_and_half_up_rounding(): void
    {
        $this->assertSame(36.66, $this->calculator->calculateSellingPriceFromMargin(33.33, 10.0));
        $this->assertSame(22.99, $this->calculator->calculateSellingPriceFromMargin(19.99, 15.0));
        $this->assertSame(11.0, $this->calculator->calculateMarginFromSellingPrice(10.0, 11.10));
    }

    public function test_negative_margin_and_lower_bound_clamping(): void
    {
        $this->assertSame(-20.0, $this->calculator->calculateMarginFromSellingPrice(10.0, 8.0));
        $this->assertSame(8.0, $this->calculator->calculateSellingPriceFromMargin(10.0, -20.0));
        $this->assertSame(0.0, $this->calculator->calculateSellingPriceFromMargin(10.0, -150.0));
        $this->assertSame(-100.0, $this->calculator->calculateMarginFromSellingPrice(10.0, -5.0));
    }

    public function test_zero_or_negative_cost_returns_null(): void
    {
        $this->assertNull($this->calculator->calculateSellingPriceFromMargin(0.0, 20.0));
        $this->assertNull($this->calculator->calculateSellingPriceFromMargin(-5.0, 20.0));
        $this->assertNull($this->calculator->calculateMarginFromSellingPrice(0.0, 15.0));
        $this->assertNull($this->calculator->calculateMarginFromSellingPrice(10.0, null));
    }

    public function test_resolve_line_pricing_precedence(): void
    {
        // Explicit selling price overrides margin when cost > 0
        $resolved = $this->calculator->resolveLinePricing(10.0, 12.0, 10.0);
        $this->assertSame(12.0, $resolved['selling_price']);
        $this->assertSame(20.0, $resolved['profit_margin']);

        // Omitted selling price derives from margin
        $resolvedFromMargin = $this->calculator->resolveLinePricing(10.0, null, 10.0);
        $this->assertSame(11.0, $resolvedFromMargin['selling_price']);
        $this->assertSame(10.0, $resolvedFromMargin['profit_margin']);

        // Zero cost preserves explicit margin when provided
        $resolvedZeroCost = $this->calculator->resolveLinePricing(0.0, null, 25.0);
        $this->assertNull($resolvedZeroCost['selling_price']);
        $this->assertSame(25.0, $resolvedZeroCost['profit_margin']);

        // Both null returns null pair
        $resolvedEmpty = $this->calculator->resolveLinePricing(10.0, null, null);
        $this->assertNull($resolvedEmpty['selling_price']);
        $this->assertNull($resolvedEmpty['profit_margin']);
    }

    public function test_validation_rule_and_frontend_config_use_shared_constants(): void
    {
        $rules = PurchasePricingCalculator::validationRule();
        $this->assertContains('nullable', $rules);
        $this->assertContains('numeric', $rules);
        $this->assertContains('min:'.PurchasePricingCalculator::MIN_PROFIT_MARGIN, $rules);
        $this->assertContains('max:'.PurchasePricingCalculator::MAX_PROFIT_MARGIN, $rules);

        $config = PurchasePricingCalculator::frontendConfig();
        $this->assertSame(PurchasePricingCalculator::PRICE_SCALE, $config['priceDecimals']);
        $this->assertSame(PurchasePricingCalculator::MARGIN_SCALE, $config['marginDecimals']);
        $this->assertSame(PurchasePricingCalculator::MIN_PROFIT_MARGIN, $config['minProfitMargin']);
        $this->assertSame(PurchasePricingCalculator::MAX_PROFIT_MARGIN, $config['maxProfitMargin']);
    }
}
