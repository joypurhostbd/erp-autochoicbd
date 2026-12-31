<?php

namespace App\Modules\Product\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductPriceTier;
use Illuminate\Http\Request;

class ProductPriceTierController extends Controller
{
    /**
     * Show overview of all price tiers across all products.
     */
    public function overview(Request $request)
    {
        $query = ProductPriceTier::query()->with('product')
            ->orderBy('created_at', 'desc');

        // Apply filters
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('tier_type')) {
            $query->where('tier_type', $request->tier_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('tier_name', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active === '1');
        }

        $priceTiers = $query->paginate(20);
        $products = Product::query()->where('is_active', true)->orderBy('name')->get();

        return view('product-price-tiers.overview', compact('priceTiers', 'products'));
    }

    /**
     * Show price tiers for a product.
     */
    public function index(Product $product)
    {
        $customerGroupTiers = $product->priceTiers()
            ->where('tier_type', ProductPriceTier::TYPE_CUSTOMER_GROUP)
            ->orderBy('sort_order')
            ->get();

        $quantityTiers = $product->priceTiers()
            ->where('tier_type', ProductPriceTier::TYPE_QUANTITY)
            ->orderBy('min_quantity')
            ->get();

        return view('product-price-tiers.index', compact('product', 'customerGroupTiers', 'quantityTiers'));
    }

    /**
     * Show form to create a price tier.
     */
    public function create(Product $product)
    {
        $tierType = request('type', 'customer_group');

        return view('product-price-tiers.create', compact('product', 'tierType'));
    }

    /**
     * Store a new price tier.
     */
    public function store(Request $request, Product $product)
    {
        $validated = $request->validate([
            'tier_type' => 'required|in:customer_group,quantity',
            'tier_name' => 'required|string|max:255',
            'tier_key' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'min_quantity' => 'nullable|numeric|min:0|required_if:tier_type,quantity',
            'max_quantity' => 'nullable|numeric|min:0|gt:min_quantity',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        // For customer group, set tier_key from tier_name if not provided
        if ($validated['tier_type'] === 'customer_group' && empty($validated['tier_key'])) {
            $validated['tier_key'] = strtolower($validated['tier_name']);
        }

        // Check for duplicate customer group tier_key
        if ($validated['tier_type'] === 'customer_group') {
            $existing = ProductPriceTier::query()->where('product_id', $product->id)
                ->where('tier_type', ProductPriceTier::TYPE_CUSTOMER_GROUP)
                ->where('tier_key', $validated['tier_key'])
                ->first();

            if ($existing) {
                return back()->with('error', 'A price tier for this customer group already exists.')->withInput();
            }
        }

        $tier = ProductPriceTier::query()->create([
            'tenant_id' => tenant('id'),
            'product_id' => $product->id,
            'tier_type' => $validated['tier_type'],
            'tier_name' => $validated['tier_name'],
            'tier_key' => $validated['tier_key'] ?? null,
            'price' => $validated['price'],
            'min_quantity' => $validated['min_quantity'] ?? null,
            'max_quantity' => $validated['max_quantity'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()
            ->route('product-price-tiers.index', $product)
            ->with('success', 'Price tier created successfully.');
    }

    /**
     * Show form to edit a price tier.
     */
    public function edit(Product $product, ProductPriceTier $priceTier)
    {
        if ($priceTier->product_id !== $product->id) {
            abort(404);
        }

        return view('product-price-tiers.edit', compact('product', 'priceTier'));
    }

    /**
     * Update a price tier.
     */
    public function update(Request $request, Product $product, ProductPriceTier $priceTier)
    {
        if ($priceTier->product_id !== $product->id) {
            abort(404);
        }

        $validated = $request->validate([
            'tier_name' => 'required|string|max:255',
            'tier_key' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'min_quantity' => 'nullable|numeric|min:0|required_if:tier_type,quantity',
            'max_quantity' => 'nullable|numeric|min:0|gt:min_quantity',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        // Check for duplicate customer group tier_key (excluding current)
        if ($priceTier->tier_type === ProductPriceTier::TYPE_CUSTOMER_GROUP) {
            $existing = ProductPriceTier::query()->where('product_id', $product->id)
                ->where('tier_type', ProductPriceTier::TYPE_CUSTOMER_GROUP)
                ->where('tier_key', $validated['tier_key'])
                ->where('id', '!=', $priceTier->id)
                ->first();

            if ($existing) {
                return back()->with('error', 'A price tier for this customer group already exists.')->withInput();
            }
        }

        $priceTier->update($validated);

        return redirect()
            ->route('product-price-tiers.index', $product)
            ->with('success', 'Price tier updated successfully.');
    }

    /**
     * Delete a price tier.
     */
    public function destroy(Product $product, ProductPriceTier $priceTier)
    {
        if ($priceTier->product_id !== $product->id) {
            abort(404);
        }

        $priceTier->delete();

        return redirect()
            ->route('product-price-tiers.index', $product)
            ->with('success', 'Price tier deleted successfully.');
    }
}
