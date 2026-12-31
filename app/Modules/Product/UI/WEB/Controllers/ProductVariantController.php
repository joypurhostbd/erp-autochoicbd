<?php

namespace App\Modules\Product\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductAttribute;
use App\Modules\Product\Models\ProductVariant;
use Illuminate\Http\Request;

class ProductVariantController extends Controller
{
    public function index(Request $request, Product $product)
    {
        $variants = $product->variants()
            ->with(['warehouse', 'attributeValues.attribute'])
            ->orderBy('sort_order')
            ->get();

        return view('product-variants.index', compact('product', 'variants'));
    }

    public function create(Product $product)
    {
        $attributes = ProductAttribute::query()->with('values')->orderBy('sort_order')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->get();

        return view('product-variants.create', compact('product', 'attributes', 'warehouses'));
    }

    public function store(Request $request, Product $product)
    {
        $validated = $request->validate([
            'sku' => 'nullable|string|max:255|unique:product_variants,sku',
            'barcode' => 'nullable|string|max:255|unique:product_variants,barcode',
            'name' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'image' => 'nullable|image|max:2048',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'attribute_values' => 'nullable|array',
            'attribute_values.*' => 'nullable|exists:product_attribute_values,id',
        ]);

        if (empty($validated['sku'])) {
            $validated['sku'] = $this->generateVariantSku($product);
        }

        try {
            return app('db')->transaction(function () use ($request, $product, $validated) {
                $variant = $product->variants()->create([
                    'tenant_id' => tenant('id'),
                    'sku' => $validated['sku'],
                    'barcode' => $validated['barcode'] ?? null,
                    'name' => $validated['name'] ?? null,
                    'price' => $validated['price'],
                    'wholesale_price' => $validated['wholesale_price'] ?? null,
                    'cost' => $validated['cost'],
                    'stock_quantity' => $validated['stock_quantity'],
                    'warehouse_id' => $validated['warehouse_id'] ?? null,
                    'sort_order' => $validated['sort_order'] ?? 0,
                    'is_active' => $validated['is_active'] ?? true,
                ]);

                if ($request->hasFile('image')) {
                    $variant->image = $request->file('image')->store('products/variants', 'public');
                    $variant->save();
                }

                $attrIds = array_values(array_filter(array_map('intval', $request->input('attribute_values', []))));
                $variant->syncAttributeValuesFromIds($attrIds);

                return redirect()
                    ->route('products.variants.index', $product)
                    ->with('success', 'Variant created successfully.');
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to create variant: '.$e->getMessage())->withInput();
        }
    }

    public function show(Product $product, ProductVariant $variant)
    {
        $variant->load(['warehouse', 'attributeValues.attribute']);

        return view('product-variants.show', compact('product', 'variant'));
    }

    public function edit(Product $product, ProductVariant $variant)
    {
        $attributes = ProductAttribute::query()->with('values')->orderBy('sort_order')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->get();
        $variant->load('attributeValues');

        return view('product-variants.edit', compact('product', 'variant', 'attributes', 'warehouses'));
    }

    public function update(Request $request, Product $product, ProductVariant $variant)
    {
        $validated = $request->validate([
            'sku' => 'nullable|string|max:255|unique:product_variants,sku,'.$variant->id,
            'barcode' => 'nullable|string|max:255|unique:product_variants,barcode,'.$variant->id,
            'name' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'image' => 'nullable|image|max:2048',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'attribute_values' => 'nullable|array',
            'attribute_values.*' => 'nullable|exists:product_attribute_values,id',
        ]);

        if (empty($validated['sku'])) {
            $validated['sku'] = $this->generateVariantSku($product);
        }

        try {
            return app('db')->transaction(function () use ($request, $product, $variant, $validated) {
                $variant->update([
                    'sku' => $validated['sku'],
                    'barcode' => $validated['barcode'] ?? null,
                    'name' => $validated['name'] ?? null,
                    'price' => $validated['price'],
                    'wholesale_price' => $validated['wholesale_price'] ?? null,
                    'cost' => $validated['cost'],
                    'stock_quantity' => $validated['stock_quantity'],
                    'warehouse_id' => $validated['warehouse_id'] ?? null,
                    'sort_order' => $validated['sort_order'] ?? 0,
                    'is_active' => $validated['is_active'] ?? true,
                ]);

                if ($request->hasFile('image')) {
                    if ($variant->image) {
                        \Storage::disk('public')->delete($variant->image);
                    }
                    $variant->image = $request->file('image')->store('products/variants', 'public');
                    $variant->save();
                }

                if ($request->has('attribute_values')) {
                    $attrIds = array_values(array_filter(array_map('intval', $request->input('attribute_values', []))));
                    $variant->syncAttributeValuesFromIds($attrIds);
                } else {
                    $variant->attributeValues()->detach();
                }

                return redirect()
                    ->route('products.variants.index', $product)
                    ->with('success', 'Variant updated successfully.');
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update variant: '.$e->getMessage())->withInput();
        }
    }

    public function destroy(Product $product, ProductVariant $variant)
    {
        try {
            if ($variant->image) {
                \Storage::disk('public')->delete($variant->image);
            }
            $variant->delete();

            return redirect()
                ->route('products.variants.index', $product)
                ->with('success', 'Variant deleted successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete variant: '.$e->getMessage());
        }
    }

    protected function generateVariantSku(Product $product): string
    {
        $maxIndex = 0;
        $variants = ProductVariant::query()->where('product_id', $product->id)->get();

        foreach ($variants as $v) {
            if ($v->sku && preg_match('/-V(\d+)$/', $v->sku, $m)) {
                $maxIndex = max($maxIndex, (int) $m[1]);
            }
        }

        return $product->sku.'-V'.($maxIndex + 1);
    }
}
