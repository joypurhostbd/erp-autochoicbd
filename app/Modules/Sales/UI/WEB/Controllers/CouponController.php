<?php

namespace App\Modules\Sales\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index(Request $request)
    {
        $query = Coupon::query()->when($request->search, function ($q, $search) {
            return $q->where('code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%");
        })
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active))
            ->orderBy('created_at', 'desc');

        $coupons = $query->paginate(20);

        // Hide layout alerts since coupons page has custom alerts
        $hideLayoutAlerts = true;

        return view('coupons.index', compact('coupons', 'hideLayoutAlerts'));
    }

    public function searchProducts(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 1) {
            return response()->json(['data' => []]);
        }

        $products = Product::query()
            ->where('is_active', true)
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'sku']);

        return response()->json([
            'data' => $products->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'label' => trim($p->name.($p->sku ? " ({$p->sku})" : '')),
            ])->values(),
        ]);
    }

    public function create()
    {
        $hideLayoutAlerts = true;
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        $oldApplicable = old('applicable_products') ? Product::query()->whereIn('id', array_map('intval', (array) old('applicable_products')))->get(['id', 'name', 'sku']) : collect();
        $oldExcluded = old('excluded_products') ? Product::query()->whereIn('id', array_map('intval', (array) old('excluded_products')))->get(['id', 'name', 'sku']) : collect();

        return view('coupons.create', compact('hideLayoutAlerts', 'categories', 'oldApplicable', 'oldExcluded'));
    }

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
            'applicable_products.*' => 'nullable|integer',
            'excluded_categories' => 'nullable|array',
            'excluded_products' => 'nullable|array',
            'excluded_products.*' => 'nullable|integer',
            'applicable_customer_groups' => 'nullable|array',
            'applicable_customer_groups.*' => 'nullable|string|in:retail,wholesale,vip',
            'first_order_only' => 'boolean',
            'loyalty_only' => 'boolean',
            'loyalty_level' => 'nullable|string',
        ]);

        $validated['applicable_customer_groups'] = array_values(array_filter($validated['applicable_customer_groups'] ?? []));
        $validated['applicable_products'] = isset($validated['applicable_products']) ? array_values(array_filter(array_map('intval', (array) $validated['applicable_products']))) : [];
        $validated['excluded_products'] = isset($validated['excluded_products']) ? array_values(array_filter(array_map('intval', (array) $validated['excluded_products']))) : [];
        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : true;
        $validated['first_order_only'] = $request->has('first_order_only');
        $validated['loyalty_only'] = $request->has('loyalty_only');
        $validated['usage_count'] = 0;

        // Set default values for nullable fields with NOT NULL database constraints
        $validated['minimum_purchase'] = $validated['minimum_purchase'] ?? 0;
        $validated['usage_limit_per_customer'] = $validated['usage_limit_per_customer'] ?? 1;

        Coupon::query()->create($validated);

        return redirect()->route('coupons.index')->with('success', 'Coupon created successfully!');
    }

    public function show($id)
    {
        $coupon = Coupon::query()->findOrFail($id);

        // Hide layout alerts since coupons show page has custom alerts
        $hideLayoutAlerts = true;

        $applicableProducts = ! empty($coupon->applicable_products) ? Product::query()->whereIn('id', array_map('intval', (array) $coupon->applicable_products))->get(['id', 'name', 'sku']) : collect();
        $excludedProducts = ! empty($coupon->excluded_products) ? Product::query()->whereIn('id', array_map('intval', (array) $coupon->excluded_products))->get(['id', 'name', 'sku']) : collect();

        return view('coupons.show', compact('coupon', 'hideLayoutAlerts', 'applicableProducts', 'excludedProducts'));
    }

    public function edit($id)
    {
        $coupon = Coupon::query()->findOrFail($id);
        $hideLayoutAlerts = true;
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        $applicableIds = old('applicable_products', $coupon->applicable_products ?? []);
        $excludedIds = old('excluded_products', $coupon->excluded_products ?? []);

        $applicableProducts = ! empty($applicableIds) ? Product::query()->whereIn('id', array_map('intval', (array) $applicableIds))->get(['id', 'name', 'sku']) : collect();
        $excludedProducts = ! empty($excludedIds) ? Product::query()->whereIn('id', array_map('intval', (array) $excludedIds))->get(['id', 'name', 'sku']) : collect();

        return view('coupons.edit', compact('coupon', 'hideLayoutAlerts', 'categories', 'applicableProducts', 'excludedProducts'));
    }

    public function update(Request $request, $id)
    {
        $coupon = Coupon::query()->findOrFail($id);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('coupons')->ignore($coupon->id)],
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
            'applicable_products.*' => 'nullable|integer',
            'excluded_categories' => 'nullable|array',
            'excluded_products' => 'nullable|array',
            'excluded_products.*' => 'nullable|integer',
            'applicable_customer_groups' => 'nullable|array',
            'applicable_customer_groups.*' => 'nullable|string|in:retail,wholesale,vip',
            'first_order_only' => 'boolean',
            'loyalty_only' => 'boolean',
            'loyalty_level' => 'nullable|string',
        ]);

        $validated['applicable_customer_groups'] = array_values(array_filter($validated['applicable_customer_groups'] ?? []));
        $validated['applicable_products'] = isset($validated['applicable_products']) ? array_values(array_filter(array_map('intval', (array) $validated['applicable_products']))) : [];
        $validated['excluded_products'] = isset($validated['excluded_products']) ? array_values(array_filter(array_map('intval', (array) $validated['excluded_products']))) : [];
        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : false;
        $validated['first_order_only'] = $request->has('first_order_only');
        $validated['loyalty_only'] = $request->has('loyalty_only');

        // Set default values for nullable fields with NOT NULL database constraints
        $validated['minimum_purchase'] = $validated['minimum_purchase'] ?? 0;
        $validated['usage_limit_per_customer'] = $validated['usage_limit_per_customer'] ?? 1;

        $coupon->update($validated);

        return redirect()->route('coupons.index')->with('success', 'Coupon updated successfully!');
    }

    public function destroy($id)
    {
        $coupon = Coupon::query()->findOrFail($id);
        $coupon->delete();

        return redirect()->route('coupons.index')->with('success', 'Coupon deleted successfully!');
    }
}
