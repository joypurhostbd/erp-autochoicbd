<?php

declare(strict_types=1);

namespace App\Modules\Hr\Services;

use App\Modules\Crm\Models\Customer;
use App\Modules\Hr\Contracts\CommissionSettingsServiceInterface;
use App\Modules\Hr\Dtos\CommissionSettingsDto;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\Product;
use App\Modules\Reports\Models\AuditLog;
use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Collection;

class CommissionSettingsService implements CommissionSettingsServiceInterface
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function getSettingsForView(): array
    {
        $dto = $this->getSettingsDto();
        $fixedRows = $dto->getNormalizedFixedProducts();

        $selectedProductIds = collect($fixedRows)
            ->pluck('product_id')
            ->filter(fn ($id) => (int) $id > 0)
            ->unique()
            ->values()
            ->all();

        /** @var Collection $selectedProducts */
        $selectedProducts = ! empty($selectedProductIds)
            ? Product::query()
                ->whereIn('id', $selectedProductIds)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'selling_price', 'price'])
                ->keyBy('id')
            : collect();

        try {
            $categories = Category::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']);
        } catch (\Throwable) {
            $categories = collect();
        }

        try {
            $dbGroups = Customer::query()
                ->whereNotNull('customer_group')
                ->where('customer_group', '!=', '')
                ->distinct()
                ->pluck('customer_group')
                ->map(fn ($g) => strtolower(trim((string) $g)))
                ->filter()
                ->unique()
                ->values()
                ->all();
        } catch (\Throwable) {
            $dbGroups = [];
        }

        $customerGroups = array_values(array_unique(array_merge(['retail', 'wholesale', 'vip'], $dbGroups)));
        sort($customerGroups);

        $customerGroupRates = [];
        foreach ($customerGroups as $grp) {
            $customerGroupRates[$grp] = $dto->getCustomerGroupRate($grp);
        }

        $settings = [
            'is_enabled' => $dto->is_enabled,
            'employee_commission_rate' => $dto->employee_commission_rate,
            'employee_commission_customer_added_amount' => $dto->employee_commission_customer_added_amount,
            'employee_commission_min_order_amount' => $dto->employee_commission_min_order_amount,
            'employee_commission_max_per_order' => $dto->employee_commission_max_per_order,
            'employee_commission_calculation_base' => $dto->employee_commission_calculation_base,
            'employee_commission_recipient_mode' => $dto->employee_commission_recipient_mode,
            'employee_commission_holding_days' => $dto->employee_commission_holding_days,
            'employee_commission_rate_retail' => $dto->employee_commission_rate_retail,
            'employee_commission_rate_wholesale' => $dto->employee_commission_rate_wholesale,
            'employee_commission_rate_vip' => $dto->employee_commission_rate_vip,
            'employee_commission_fixed_products' => $fixedRows,
            'employee_commission_excluded_categories' => $dto->getNormalizedExcludedCategories(),
            'employee_commission_hybrid_cashier_share' => $dto->employee_commission_hybrid_cashier_share ?? 50.0,
            'employee_commission_payout_trigger' => $dto->employee_commission_payout_trigger ?? 'order_completed',
            'customer_group_rates' => $customerGroupRates,
        ];

        return [
            'settings' => $settings,
            'selectedProducts' => $selectedProducts,
            'categories' => $categories,
            'customerGroups' => $customerGroups,
        ];
    }

    public function getSettingsDto(): CommissionSettingsDto
    {
        $fixedRowsRaw = Setting::getValue('employee_commission_fixed_products', '[]');
        if (is_array($fixedRowsRaw)) {
            $fixedRows = $fixedRowsRaw;
        } elseif (is_string($fixedRowsRaw) && $fixedRowsRaw !== '') {
            $fixedRows = json_decode($fixedRowsRaw, true);
        } else {
            $fixedRows = [];
        }
        if (! is_array($fixedRows)) {
            $fixedRows = [];
        }

        $fixedRows = collect($fixedRows)
            ->map(function ($row) {
                return [
                    'product_id' => isset($row['product_id']) ? (int) $row['product_id'] : 0,
                    'amount' => isset($row['amount']) ? (float) $row['amount'] : 0.0,
                ];
            })
            ->filter(fn ($row) => $row['product_id'] > 0 && $row['amount'] >= 0)
            ->values()
            ->all();

        $excludedRaw = Setting::getValue('employee_commission_excluded_categories', '[]');
        if (is_array($excludedRaw)) {
            $excludedCategories = $excludedRaw;
        } elseif (is_string($excludedRaw) && $excludedRaw !== '') {
            $excludedCategories = json_decode($excludedRaw, true);
        } else {
            $excludedCategories = [];
        }
        if (! is_array($excludedCategories)) {
            $excludedCategories = [];
        }

        $retail = Setting::getValue('employee_commission_rate_retail', '');
        $wholesale = Setting::getValue('employee_commission_rate_wholesale', '');
        $vip = Setting::getValue('employee_commission_rate_vip', '');

        $customerGroupRates = [];
        try {
            $dbGroups = Customer::query()
                ->whereNotNull('customer_group')
                ->where('customer_group', '!=', '')
                ->distinct()
                ->pluck('customer_group')
                ->map(fn ($g) => strtolower(trim((string) $g)))
                ->filter()
                ->unique()
                ->values()
                ->all();
        } catch (\Throwable) {
            $dbGroups = [];
        }
        $allGroups = array_values(array_unique(array_merge(['retail', 'wholesale', 'vip'], $dbGroups)));

        foreach ($allGroups as $grp) {
            $val = Setting::getValue('employee_commission_rate_'.$grp, null);
            if ($val !== null && $val !== '') {
                $customerGroupRates[$grp] = (float) $val;
            }
        }

        return new CommissionSettingsDto(
            is_enabled: (bool) Setting::getValue('employee_commission_enabled', true),
            employee_commission_rate: (float) Setting::getValue('employee_commission_rate', CommissionService::DEFAULT_COMMISSION_RATE),
            employee_commission_customer_added_amount: (float) Setting::getValue('employee_commission_customer_added_amount', CommissionService::DEFAULT_CUSTOMER_ADDED_AMOUNT),
            employee_commission_min_order_amount: (float) Setting::getValue('employee_commission_min_order_amount', CommissionService::DEFAULT_MIN_ORDER_AMOUNT),
            employee_commission_max_per_order: (float) Setting::getValue('employee_commission_max_per_order', CommissionService::DEFAULT_MAX_COMMISSION_PER_ORDER),
            employee_commission_calculation_base: (string) Setting::getValue('employee_commission_calculation_base', 'order_total'),
            employee_commission_recipient_mode: (string) Setting::getValue('employee_commission_recipient_mode', 'assigned_customer_rep'),
            employee_commission_holding_days: (int) Setting::getValue('employee_commission_holding_days', 0),
            employee_commission_rate_retail: ($retail !== '' && $retail !== null) ? (float) $retail : null,
            employee_commission_rate_wholesale: ($wholesale !== '' && $wholesale !== null) ? (float) $wholesale : null,
            employee_commission_rate_vip: ($vip !== '' && $vip !== null) ? (float) $vip : null,
            fixed_products: $fixedRows,
            excluded_categories: $excludedCategories,
            employee_commission_hybrid_cashier_share: (float) Setting::getValue('employee_commission_hybrid_cashier_share', 50.0),
            employee_commission_payout_trigger: (string) Setting::getValue('employee_commission_payout_trigger', 'order_completed'),
            customer_group_rates: $customerGroupRates,
        );
    }

    public function updateSettings(CommissionSettingsDto $dto): void
    {
        Setting::setValue(
            'employee_commission_enabled',
            $dto->is_enabled ? '1' : '0',
            'boolean',
            'marketing',
            'Global master switch for employee commission calculations'
        );

        Setting::setValue(
            'employee_commission_rate',
            (string) $dto->employee_commission_rate,
            'float',
            'marketing',
            'Default sales commission % when assigned customer makes a purchase'
        );

        Setting::setValue(
            'employee_commission_customer_added_amount',
            (string) $dto->employee_commission_customer_added_amount,
            'float',
            'marketing',
            'One-time commission when employee adds/assigns a new customer'
        );

        Setting::setValue(
            'employee_commission_min_order_amount',
            (string) $dto->employee_commission_min_order_amount,
            'float',
            'marketing',
            'Minimum order amount for sales commission; orders below get no commission'
        );

        Setting::setValue(
            'employee_commission_max_per_order',
            (string) $dto->employee_commission_max_per_order,
            'float',
            'marketing',
            'Maximum commission cap per order; 0 = no cap'
        );

        Setting::setValue(
            'employee_commission_calculation_base',
            $dto->employee_commission_calculation_base,
            'string',
            'marketing',
            'Base for percentage commission: order_total, subtotal, or gross_profit'
        );

        Setting::setValue(
            'employee_commission_recipient_mode',
            $dto->employee_commission_recipient_mode,
            'string',
            'marketing',
            'Who earns commission: assigned_customer_rep, cashier_salesperson, or hybrid'
        );

        Setting::setValue(
            'employee_commission_holding_days',
            (string) $dto->employee_commission_holding_days,
            'integer',
            'marketing',
            'Number of return-window holding days before commission is eligible for payment'
        );

        Setting::setValue(
            'employee_commission_hybrid_cashier_share',
            (string) ($dto->employee_commission_hybrid_cashier_share ?? 50.0),
            'float',
            'marketing',
            'Cashier percentage share when hybrid recipient mode is active'
        );

        Setting::setValue(
            'employee_commission_payout_trigger',
            $dto->employee_commission_payout_trigger ?? 'order_completed',
            'string',
            'marketing',
            'Commission realization trigger: order_completed or payment_collected'
        );

        $groups = [
            'retail' => $dto->employee_commission_rate_retail,
            'wholesale' => $dto->employee_commission_rate_wholesale,
            'vip' => $dto->employee_commission_rate_vip,
        ];

        foreach ($dto->getNormalizedCustomerGroupRates() as $grp => $rateVal) {
            $groups[$grp] = $rateVal;
        }

        foreach ($groups as $group => $val) {
            $key = 'employee_commission_rate_'.$group;
            Setting::setValue(
                $key,
                $val !== null ? (string) $val : '',
                'float',
                'marketing',
                "Sales commission % for customer group: {$group} (empty = use default)"
            );
        }

        $fixedNormalized = $dto->getNormalizedFixedProducts();
        Setting::setValue(
            'employee_commission_fixed_products',
            json_encode($fixedNormalized),
            'json',
            'marketing',
            'Fixed commission amount per sold unit for selected products'
        );

        $excludedNormalized = $dto->getNormalizedExcludedCategories();
        Setting::setValue(
            'employee_commission_excluded_categories',
            json_encode($excludedNormalized),
            'json',
            'marketing',
            'Category IDs excluded from percentage commission calculation base'
        );

        // Audit Trail Logging
        try {
            AuditLog::log(
                AuditLog::ACTION_UPDATE,
                Setting::class,
                null,
                'Employee Commission Settings',
                null,
                [
                    'is_enabled' => $dto->is_enabled,
                    'employee_commission_rate' => $dto->employee_commission_rate,
                    'employee_commission_calculation_base' => $dto->employee_commission_calculation_base,
                    'employee_commission_recipient_mode' => $dto->employee_commission_recipient_mode,
                    'employee_commission_hybrid_cashier_share' => $dto->employee_commission_hybrid_cashier_share,
                    'employee_commission_payout_trigger' => $dto->employee_commission_payout_trigger,
                    'excluded_categories_count' => count($excludedNormalized),
                    'fixed_products_count' => count($fixedNormalized),
                ],
                'Employee commission settings updated by '.(auth()->user()?->name ?? 'User')
            );
        } catch (\Throwable) {
            // Non-blocking audit log fallback
        }
    }

    public function searchProducts(string $query, int $limit = 20): array
    {
        $q = trim($query);
        if (mb_strlen($q) < 1) {
            return [];
        }

        $products = Product::query()
            ->where('is_active', true)
            ->where(function ($qb) use ($q) {
                $qb->where('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('barcode', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'sku', 'barcode', 'selling_price', 'price']);

        return $products->map(function ($p) {
            $price = (float) ($p->selling_price ?? $p->price ?? 0.0);
            $skuText = $p->sku ? " ({$p->sku})" : '';

            return [
                'id' => (int) $p->id,
                'name' => (string) $p->name,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'price' => $price,
                'label' => trim($p->name.$skuText),
            ];
        })->values()->all();
    }
}
