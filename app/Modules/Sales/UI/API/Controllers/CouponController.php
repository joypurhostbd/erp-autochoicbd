<?php

namespace App\Modules\Sales\UI\API\Controllers;

use App\Modules\Crm\Models\Customer;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\Coupon;
use App\Modules\Sales\Models\SalesOrder;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends BaseController
{
    /**
     * Display a listing of coupons.
     */
    public function index(Request $request)
    {
        $query = Coupon::query()->when($request->search, function ($q, $search) {
            return $q->where('code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%");
        })
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active))
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->orderBy('created_at', 'desc');

        if ($request->per_page) {
            $coupons = $query->paginate($request->per_page);

            return $this->sendPaginatedResponse($coupons, 'Coupons retrieved successfully');
        }

        $coupons = $query->get();

        return $this->sendResponse($coupons, 'Coupons retrieved successfully');
    }

    /**
     * Store a newly created coupon.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:coupons,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => ['required', Rule::in([Coupon::TYPE_PERCENTAGE, Coupon::TYPE_FIXED])],
            'discount_value' => 'required|numeric|min:0',
            'minimum_purchase' => 'nullable|numeric|min:0',
            'minimum_quantity' => 'nullable|integer|min:1',
            'maximum_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'usage_limit_per_customer' => 'nullable|integer|min:1',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date|after_or_equal:valid_from',
            'is_active' => 'boolean',
            'applicable_categories' => 'nullable|array',
            'applicable_products' => 'nullable|array',
            'excluded_categories' => 'nullable|array',
            'excluded_products' => 'nullable|array',
            'applicable_customer_groups' => 'nullable|array',
            'applicable_customer_groups.*' => 'nullable|string|in:retail,wholesale,vip',
            'first_order_only' => 'boolean',
            'loyalty_only' => 'boolean',
            'loyalty_level' => 'nullable|string',
        ]);

        // Set default values for nullable fields with NOT NULL database constraints
        $validated['minimum_purchase'] = $validated['minimum_purchase'] ?? 0;
        $validated['usage_limit_per_customer'] = $validated['usage_limit_per_customer'] ?? 1;

        $coupon = Coupon::query()->create($validated);

        return $this->sendResponse($coupon, 'Coupon created successfully', 201);
    }

    /**
     * Display the specified coupon.
     */
    public function show($id)
    {
        $coupon = Coupon::query()->findOrFail($id);

        return $this->sendResponse($coupon, 'Coupon retrieved successfully');
    }

    /**
     * Update the specified coupon.
     */
    public function update(Request $request, $id)
    {
        $coupon = Coupon::query()->findOrFail($id);

        $validated = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('coupons')->ignore($coupon->id)],
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'type' => ['sometimes', 'required', Rule::in([Coupon::TYPE_PERCENTAGE, Coupon::TYPE_FIXED])],
            'discount_value' => 'sometimes|required|numeric|min:0',
            'minimum_purchase' => 'nullable|numeric|min:0',
            'minimum_quantity' => 'nullable|integer|min:1',
            'maximum_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'usage_limit_per_customer' => 'nullable|integer|min:1',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date|after_or_equal:valid_from',
            'is_active' => 'boolean',
            'applicable_categories' => 'nullable|array',
            'applicable_products' => 'nullable|array',
            'excluded_categories' => 'nullable|array',
            'excluded_products' => 'nullable|array',
            'applicable_customer_groups' => 'nullable|array',
            'applicable_customer_groups.*' => 'nullable|string|in:retail,wholesale,vip',
            'first_order_only' => 'boolean',
            'loyalty_only' => 'boolean',
            'loyalty_level' => 'nullable|string',
        ]);

        // Set default values for nullable fields with NOT NULL database constraints
        if (array_key_exists('minimum_purchase', $validated) && $validated['minimum_purchase'] === null) {
            $validated['minimum_purchase'] = 0;
        }
        if (array_key_exists('usage_limit_per_customer', $validated) && $validated['usage_limit_per_customer'] === null) {
            $validated['usage_limit_per_customer'] = 1;
        }

        $coupon->update($validated);

        return $this->sendResponse($coupon, 'Coupon updated successfully');
    }

    /**
     * Remove the specified coupon.
     */
    public function destroy($id)
    {
        $coupon = Coupon::query()->findOrFail($id);
        $coupon->delete();

        return $this->sendResponse([], 'Coupon deleted successfully');
    }

    /**
     * Validate coupon code.
     * Accepts optional items for full validation (category, quantity restrictions).
     */
    public function validateCoupon(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string',
            'subtotal' => 'required|numeric|min:0',
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'nullable|array',
            'items.*.product_id' => 'required_with:items|exists:products,id',
            'items.*.category_id' => 'nullable',
            'items.*.quantity' => 'required_with:items|numeric|min:0',
            'items.*.unit_price' => 'required_with:items|numeric|min:0',
        ]);

        $coupon = Coupon::query()->where('code', $validated['code'])->first();

        if (! $coupon) {
            return $this->sendError('Coupon not found', [], 404);
        }

        $customer = $validated['customer_id'] ? Customer::query()->find($validated['customer_id']) : null;

        $tempOrder = new SalesOrder(['subtotal' => $validated['subtotal']]);
        $items = collect();
        if (! empty($validated['items'])) {
            foreach ($validated['items'] as $itemData) {
                $product = Product::query()->find($itemData['product_id']);
                if ($product) {
                    $items->push((object) [
                        'product_id' => $product->id,
                        'product' => $product,
                        'quantity' => $itemData['quantity'],
                        'unit_price' => $itemData['unit_price'],
                        'subtotal' => $itemData['quantity'] * $itemData['unit_price'],
                    ]);
                }
            }
        }
        $tempOrder->setRelation('items', $items);

        if (! empty($validated['items']) && $items->isEmpty()) {
            return $this->sendError('Unable to validate coupon for the items in cart.', [], 400);
        }

        $validation = $coupon->validateForOrder($tempOrder, $customer);

        if (! $validation['valid']) {
            return $this->sendError($validation['message'], [], 400);
        }

        $discount = round((float) $coupon->calculateDiscount($tempOrder), 2);
        $payableTotal = max(0, round((float) $validated['subtotal'] - $discount, 2));

        if ($discount <= 0 && (float) $coupon->discount_value > 0 && $payableTotal >= (float) $validated['subtotal']) {
            return $this->sendError('This coupon does not apply to the items in your cart.', [], 400);
        }

        return $this->sendResponse([
            'coupon' => $coupon,
            'discount' => $discount,
            'payable_total' => $payableTotal,
            'message' => $validation['message'],
        ], 'Coupon is valid');
    }
}
