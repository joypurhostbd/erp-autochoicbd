<?php

declare(strict_types=1);

namespace App\Modules\Hr\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CommissionSettingsDto extends Dto
{
    /**
     * @param  array<int, array{product_id: int, amount: float}>  $fixed_products
     */
    public function __construct(
        public bool $is_enabled = true,
        public float $employee_commission_rate = 0.0,
        public float $employee_commission_customer_added_amount = 0.0,
        public float $employee_commission_min_order_amount = 0.0,
        public float $employee_commission_max_per_order = 0.0,
        public string $employee_commission_calculation_base = 'order_total',
        public string $employee_commission_recipient_mode = 'assigned_customer_rep',
        public int $employee_commission_holding_days = 0,
        public ?float $employee_commission_rate_retail = null,
        public ?float $employee_commission_rate_wholesale = null,
        public ?float $employee_commission_rate_vip = null,
        public array $fixed_products = [],
        public array $excluded_categories = [],
        public ?float $employee_commission_hybrid_cashier_share = 50.0,
        public string $employee_commission_payout_trigger = 'order_completed',
        public array $customer_group_rates = [],
    ) {}

    /**
     * Normalize fixed products to a clean array of unique product_id and non-negative amounts.
     *
     * @return array<int, array{product_id: int, amount: float}>
     */
    public function getNormalizedFixedProducts(): array
    {
        return collect($this->fixed_products)
            ->filter(function ($row) {
                $pid = isset($row['product_id']) ? (int) $row['product_id'] : 0;
                $amt = isset($row['amount']) ? (float) $row['amount'] : -1.0;

                return $pid > 0 && $amt >= 0;
            })
            ->map(function ($row) {
                return [
                    'product_id' => (int) $row['product_id'],
                    'amount' => round((float) $row['amount'], 2),
                ];
            })
            ->unique('product_id')
            ->values()
            ->all();
    }

    /**
     * @return array<int, int>
     */
    public function getNormalizedExcludedCategories(): array
    {
        return collect($this->excluded_categories)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<string, float>
     */
    public function getNormalizedCustomerGroupRates(): array
    {
        $rates = [];
        foreach ($this->customer_group_rates as $group => $rate) {
            $cleanedGroup = strtolower(trim((string) $group));
            if ($cleanedGroup !== '' && $rate !== null && $rate !== '') {
                $rates[$cleanedGroup] = max(0.0, min(100.0, (float) $rate));
            }
        }

        return $rates;
    }

    public function getCustomerGroupRate(string $group): ?float
    {
        $cleaned = strtolower(trim($group));
        if ($cleaned === 'retail' && $this->employee_commission_rate_retail !== null) {
            return $this->employee_commission_rate_retail;
        }
        if ($cleaned === 'wholesale' && $this->employee_commission_rate_wholesale !== null) {
            return $this->employee_commission_rate_wholesale;
        }
        if ($cleaned === 'vip' && $this->employee_commission_rate_vip !== null) {
            return $this->employee_commission_rate_vip;
        }

        $all = $this->getNormalizedCustomerGroupRates();

        return $all[$cleaned] ?? null;
    }
}
