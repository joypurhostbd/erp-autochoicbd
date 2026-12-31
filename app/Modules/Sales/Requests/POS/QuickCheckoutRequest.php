<?php

namespace App\Modules\Sales\Requests\POS;

use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\CompositeStockService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Services\SerialImeiValidationService;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuickCheckoutRequest extends FormRequest
{
    protected $resourceLimitService;

    public function __construct(ResourceLimitService $resourceLimitService)
    {
        parent::__construct();
        $this->resourceLimitService = $resourceLimitService;
    }

    public function authorize(): bool
    {
        return $this->user()->hasPermission('pos.access');
    }

    /**
     * Summary of withValidator
     * Check stock availability (unless override is allowed)
     *
     * @param  mixed  $validator
     * @return void
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {

            $limitError = $this->resourceLimitService->getLimitError('orders');

            if ($limitError) {
                $validator->errors()->add('limit', $limitError);

                return;
            }

            $warehouse = Warehouse::find($this->warehouse_id);

            if (! $warehouse) {
                return;
            }

            // A Serial/IMEI must be a real, available unit in this warehouse — a stock override
            // does not license selling a serial that does not exist.
            $serialErrors = app(SerialImeiValidationService::class)->validateItems(
                (array) $this->items,
                (int) $warehouse->id,
                [],
                'items',
                false
            );

            foreach ($serialErrors as $key => $message) {
                $validator->errors()->add($key, $message);
            }

            if ($this->boolean('allow_stock_override')) {
                return;
            }

            foreach ($this->items as $item) {
                $product = Product::find($item['product_id']);

                if (! $product) {
                    continue;
                }

                if ($product->isComposite() || $product->track_inventory) {

                    $variantId = ! empty($item['variant_id'])
                        ? (int) $item['variant_id']
                        : null;

                    $currentStock = app(StockService::class)
                        ->getAvailableQuantityForSale($product, $warehouse, $variantId);

                    if ($currentStock < $item['quantity']) {

                        $label = $variantId
                            ? 'this variant'
                            : app(CompositeStockService::class)
                                ->bundleDisplayName($product);

                        $validator->errors()->add(
                            'items',
                            "Insufficient stock for {$label}. Available: {$currentStock}, Required: {$item['quantity']}"
                        );
                    }
                }
            }
        });
    }

    public function rules(): array
    {
        return [
            'warehouse_id' => 'required|exists:warehouses,id',
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.serial_imei' => 'nullable|string',
            'items.*.is_free_item' => 'nullable|boolean', // Flag for free items
            'items.*.notes' => 'nullable|string', // Notes/reason for free items
            'discount_rate' => 'nullable|numeric|min:0|max:100',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'payment_type' => ['nullable', 'string', Rule::in(['full', 'partial', 'emi'])],
            'emi_plan_id' => 'required_if:payment_type,emi|nullable|exists:emi_plans,id',
            'down_payment' => 'required_if:payment_type,emi|nullable|numeric|min:0',
            'payment_method' => [
                'required',
                'string',
                Rule::in([
                    'cash',
                    'card',
                    'bkash',
                    'nagad',
                    'rocket',
                    'sslcommerz',
                    'credit',
                    'due',
                    'store_credit',
                    'mixed',
                    'emi',
                ]),
            ],
            'payment_amount' => 'nullable|numeric|min:0', // Allow 0 for due sales
            'is_due_sale' => 'nullable|boolean', // Explicit flag for due sales
            'payments' => 'nullable|array', // Multiple payment methods with amounts
            'payments.*.method' => 'required|string',
            'payments.*.amount' => 'required|numeric|min:0',
            'payments.*.reference' => 'nullable|string',
            'payments.*.bank_id' => 'nullable|integer|exists:banks,id',
            'store_credit_used' => 'nullable|numeric|min:0', // Amount of store credit to use
            'change_to_wallet' => 'nullable|numeric|min:0', // Change amount to add to wallet instead of refunding cash
            'loyalty_points_used' => 'nullable|numeric|min:0',
            'coupon_code' => 'nullable|string',
            'round_off_amount' => 'nullable|numeric',
            // salesperson_id is always set to logged-in user, no need to validate
            'allow_stock_override' => 'nullable|boolean', // Allow selling even with insufficient stock
            'notes' => 'nullable|string',
        ];
    }
}
