<?php

declare(strict_types=1);

namespace App\Ship\Services;

/**
 * Shared single-source-of-truth profit margin calculator used across Purchase,
 * Sales, and frontend configuration injection using exact bcmath decimal arithmetic.
 */
class ProfitMarginCalculator
{
    public const int PRICE_SCALE = 2;

    public const int MARGIN_SCALE = 2;

    public const int BADGE_SCALE = 1;

    protected const int WORK_SCALE = 8;

    protected const string PERCENT_DIVISOR = '100';

    public const float MIN_SELLING_PRICE = 0.0;

    public const float MIN_PROFIT_MARGIN = -100.0;

    public const float MAX_PROFIT_MARGIN = 999999.99;

    public const float MIN_DISCOUNT_RATE = 0.0;

    public const float MAX_DISCOUNT_RATE = 100.0;

    /**
     * Validation rule for optional profit_margin inputs across Web and API entrypoints.
     *
     * @return list<string>
     */
    public static function validationRule(): array
    {
        return [
            'nullable',
            'numeric',
            'min:'.self::MIN_PROFIT_MARGIN,
            'max:'.self::MAX_PROFIT_MARGIN,
        ];
    }

    /**
     * Configuration payload injected into the shared frontend JS engine so constants
     * stay synchronized from a single authoritative source.
     *
     * @return array{priceDecimals: int, marginDecimals: int, badgeDecimals: int, percentDivisor: int, minSellingPrice: float, minProfitMargin: float, maxProfitMargin: float, minDiscountRate: float, maxDiscountRate: float}
     */
    public static function frontendConfig(): array
    {
        return [
            'priceDecimals' => self::PRICE_SCALE,
            'marginDecimals' => self::MARGIN_SCALE,
            'badgeDecimals' => self::BADGE_SCALE,
            'percentDivisor' => (int) self::PERCENT_DIVISOR,
            'minSellingPrice' => self::MIN_SELLING_PRICE,
            'minProfitMargin' => self::MIN_PROFIT_MARGIN,
            'maxProfitMargin' => self::MAX_PROFIT_MARGIN,
            'minDiscountRate' => self::MIN_DISCOUNT_RATE,
            'maxDiscountRate' => self::MAX_DISCOUNT_RATE,
        ];
    }

    /**
     * Calculate selling price from unit cost and markup/profit margin percentage.
     * Returns null when unit cost is zero or negative.
     */
    public function calculateSellingPriceFromMargin(float|string $unitCost, float|string $profitMargin): ?float
    {
        $costStr = $this->formatNumericString($unitCost);
        if (! $this->isPositiveDecimal($costStr)) {
            return null;
        }

        $marginStr = $this->clampMarginString($this->formatNumericString($profitMargin));

        if ($this->hasBcmath()) {
            $ratio = bcdiv($marginStr, self::PERCENT_DIVISOR, self::WORK_SCALE);
            $multiplier = bcadd('1', $ratio, self::WORK_SCALE);
            $rawSelling = bcmul($costStr, $multiplier, self::WORK_SCALE);
            $selling = $this->roundDecimal($rawSelling, self::PRICE_SCALE);
        } else {
            $rawSelling = ((float) $costStr) * (1.0 + ((float) $marginStr / (float) self::PERCENT_DIVISOR));
            $selling = round($rawSelling, self::PRICE_SCALE);
        }

        return $this->normalizeZero(max(self::MIN_SELLING_PRICE, $selling));
    }

    /**
     * Calculate profit margin percentage from unit cost and selling price.
     * Returns null when selling price is null or unit cost is zero or negative.
     */
    public function calculateMarginFromSellingPrice(float|string $unitCost, float|string|null $sellingPrice): ?float
    {
        if ($sellingPrice === null || $sellingPrice === '') {
            return null;
        }

        $costStr = $this->formatNumericString($unitCost);
        if (! $this->isPositiveDecimal($costStr)) {
            return null;
        }

        $sellingStr = $this->formatNumericString($sellingPrice);

        if ($this->hasBcmath()) {
            $diff = bcsub($sellingStr, $costStr, self::WORK_SCALE);
            $ratio = bcdiv($diff, $costStr, self::WORK_SCALE);
            $rawMargin = bcmul($ratio, self::PERCENT_DIVISOR, self::WORK_SCALE);
            $margin = $this->roundDecimal($rawMargin, self::MARGIN_SCALE);
        } else {
            $costFloat = (float) $costStr;
            $rawMargin = (((float) $sellingStr - $costFloat) / $costFloat) * (float) self::PERCENT_DIVISOR;
            $margin = round($rawMargin, self::MARGIN_SCALE);
        }

        return $this->normalizeZero($this->clampMargin($margin));
    }

    /**
     * Calculate effective net unit price after applying a percentage discount rate.
     */
    public function calculateNetUnitPrice(float|string $unitPrice, float|string $discountRate = 0.0): float
    {
        $priceStr = $this->formatNumericString($unitPrice);
        if (! $this->isPositiveDecimal($priceStr)) {
            return self::MIN_SELLING_PRICE;
        }

        $rateStr = $this->clampRateString($this->formatNumericString($discountRate));

        if ($this->hasBcmath()) {
            $discountRatio = bcdiv($rateStr, self::PERCENT_DIVISOR, self::WORK_SCALE);
            $multiplier = bcsub('1', $discountRatio, self::WORK_SCALE);
            $rawNet = bcmul($priceStr, $multiplier, self::WORK_SCALE);
            $net = $this->roundDecimal($rawNet, self::PRICE_SCALE);
        } else {
            $rawNet = ((float) $priceStr) * (1.0 - ((float) $rateStr / (float) self::PERCENT_DIVISOR));
            $net = round($rawNet, self::PRICE_SCALE);
        }

        return $this->normalizeZero(max(self::MIN_SELLING_PRICE, $net));
    }

    /**
     * Calculate profit margin percentage for a sales line after line discount.
     */
    public function calculateEffectiveLineMargin(float|string $unitCost, float|string $unitPrice, float|string $discountRate = 0.0): ?float
    {
        $netUnitPrice = $this->calculateNetUnitPrice($unitPrice, $discountRate);

        return $this->calculateMarginFromSellingPrice($unitCost, $netUnitPrice);
    }

    /**
     * Calculate overall order profit margin percentage from total cost and net revenue.
     */
    public function calculateOrderMargin(float|string $totalCost, float|string $netRevenue): ?float
    {
        return $this->calculateMarginFromSellingPrice($totalCost, $netRevenue);
    }

    /**
     * Authoritatively resolve selling_price and profit_margin for a pricing line item.
     *
     * Precedence:
     * 1. Explicit selling_price wins; margin is recalculated from cost when cost > 0
     *    (or preserved if cost = 0 and margin was supplied).
     * 2. Else explicit profit_margin derives selling_price when cost > 0.
     * 3. Else both are null.
     *
     * @return array{selling_price: ?float, profit_margin: ?float}
     */
    public function resolveLinePricing(float $unitCost, ?float $sellingPrice, ?float $profitMargin): array
    {
        if ($sellingPrice !== null) {
            $normalizedSelling = $this->normalizeZero(
                max(self::MIN_SELLING_PRICE, $this->roundDecimal($this->formatNumericString($sellingPrice), self::PRICE_SCALE))
            );
            $derivedMargin = $this->calculateMarginFromSellingPrice($unitCost, $normalizedSelling);
            $resolvedMargin = $derivedMargin;
            if ($resolvedMargin === null && $profitMargin !== null) {
                $resolvedMargin = $this->normalizeZero(
                    $this->clampMargin($this->roundDecimal($this->formatNumericString($profitMargin), self::MARGIN_SCALE))
                );
            }

            return [
                'selling_price' => $normalizedSelling,
                'profit_margin' => $resolvedMargin,
            ];
        }

        if ($profitMargin !== null) {
            $normalizedMargin = $this->normalizeZero(
                $this->clampMargin($this->roundDecimal($this->formatNumericString($profitMargin), self::MARGIN_SCALE))
            );
            $derivedSelling = $this->calculateSellingPriceFromMargin($unitCost, $normalizedMargin);

            return [
                'selling_price' => $derivedSelling,
                'profit_margin' => $normalizedMargin,
            ];
        }

        return [
            'selling_price' => null,
            'profit_margin' => null,
        ];
    }

    /**
     * Clamp a margin value to database-safe numeric bounds.
     */
    public function clampMargin(float $margin): float
    {
        return max(self::MIN_PROFIT_MARGIN, min(self::MAX_PROFIT_MARGIN, $margin));
    }

    /**
     * Parse an optional finite numeric value from request/model payloads.
     */
    public static function parseNullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $floatValue = (float) $value;

        return is_finite($floatValue) ? $floatValue : null;
    }

    /**
     * Clamp a decimal string margin to database-safe numeric bounds without float loss.
     */
    protected function clampMarginString(string $marginStr): string
    {
        return $this->clampDecimalString($marginStr, self::MIN_PROFIT_MARGIN, self::MAX_PROFIT_MARGIN);
    }

    /**
     * Clamp a decimal string discount rate to [MIN_DISCOUNT_RATE, MAX_DISCOUNT_RATE].
     */
    protected function clampRateString(string $rateStr): string
    {
        return $this->clampDecimalString($rateStr, self::MIN_DISCOUNT_RATE, self::MAX_DISCOUNT_RATE);
    }

    protected function clampDecimalString(string $valueStr, float $min, float $max): string
    {
        $minStr = $this->formatNumericString($min);
        $maxStr = $this->formatNumericString($max);

        if ($this->hasBcmath()) {
            if (bccomp($valueStr, $minStr, self::WORK_SCALE) < 0) {
                return $minStr;
            }
            if (bccomp($valueStr, $maxStr, self::WORK_SCALE) > 0) {
                return $maxStr;
            }

            return $valueStr;
        }

        return $this->formatNumericString(max($min, min($max, (float) $valueStr)));
    }

    protected function roundDecimal(string $value, int $scale): float
    {
        if (! $this->hasBcmath()) {
            return $this->normalizeZero(round((float) $value, $scale));
        }

        $isNegative = str_starts_with($value, '-');
        $absValue = $isNegative ? substr($value, 1) : $value;
        $increment = '0.'.str_repeat('0', $scale).'5';
        $roundedAbs = bcadd($absValue, $increment, $scale);

        return $this->normalizeZero((float) ($isNegative ? '-'.$roundedAbs : $roundedAbs));
    }

    protected function formatNumericString(float|string $value): string
    {
        if (is_string($value)) {
            $trimmed = ltrim(trim($value), '+');
            if ($trimmed !== '' && is_numeric($trimmed) && stripos($trimmed, 'e') === false) {
                return $trimmed;
            }
            $value = (float) $trimmed;
        }

        if (! is_finite($value)) {
            return '0';
        }

        $formatted = number_format($value, self::WORK_SCALE, '.', '');
        $trimmed = rtrim(rtrim($formatted, '0'), '.');

        return ($trimmed === '' || $trimmed === '-0') ? '0' : $trimmed;
    }

    protected function isPositiveDecimal(string $value): bool
    {
        if ($this->hasBcmath()) {
            return bccomp($value, '0', self::WORK_SCALE) > 0;
        }

        return (float) $value > 0.0;
    }

    protected function normalizeZero(float $value): float
    {
        return $value == 0.0 ? 0.0 : $value;
    }

    protected function hasBcmath(): bool
    {
        return function_exists('bcadd')
            && function_exists('bcsub')
            && function_exists('bcmul')
            && function_exists('bcdiv')
            && function_exists('bccomp');
    }
}
