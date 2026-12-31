<?php

namespace App\Modules\Product\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Product\Models\ProductAttribute;
use App\Modules\Product\Models\ProductAttributeValue;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductAttributeController extends Controller
{
    public function index()
    {
        $attributes = ProductAttribute::query()->with('values')
            ->orderBy('sort_order')
            ->get();

        return view('product-attributes.index', compact('attributes'));
    }

    public function create()
    {
        return view('product-attributes.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:product_attributes,slug',
            'type' => 'required|in:select,text,number,color,image',
            'is_required' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'values' => 'nullable|array|min:1',
            'values.*.value' => 'required|string|max:255',
            'values.*.display_value' => 'nullable|string|max:255',
            'values.*.unit_quantity' => 'nullable|numeric|min:0.0001',
            'values.*.color_code' => 'nullable|string|max:7',
            'values.*.image' => 'nullable|image|max:2048',
        ]);

        try {
            return app('db')->transaction(function () use ($validated) {
                $attribute = ProductAttribute::query()->create([
                    'tenant_id' => tenant('id'),
                    'name' => $validated['name'],
                    'slug' => $validated['slug'] ?? Str::slug($validated['name']),
                    'type' => $validated['type'],
                    'is_required' => $validated['is_required'] ?? false,
                    'sort_order' => $validated['sort_order'] ?? 0,
                ]);

                if (isset($validated['values'])) {
                    foreach ($validated['values'] as $index => $valueData) {
                        $value = ProductAttributeValue::query()->create([
                            'tenant_id' => tenant('id'),
                            'attribute_id' => $attribute->id,
                            'value' => $valueData['value'],
                            'display_value' => $valueData['display_value'] ?? null,
                            'unit_quantity' => isset($valueData['unit_quantity']) ? (float) $valueData['unit_quantity'] : 1,
                            'color_code' => $valueData['color_code'] ?? null,
                            'sort_order' => $index,
                        ]);

                        if (isset($valueData['image']) && $valueData['image']->isValid()) {
                            $value->image = $valueData['image']->store('attributes/values', 'public');
                            $value->save();
                        }
                    }
                }

                return redirect()
                    ->route('product-attributes.index')
                    ->with('success', 'Attribute created successfully.');
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to create attribute: '.$e->getMessage())->withInput();
        }
    }

    public function show(ProductAttribute $productAttribute)
    {
        $productAttribute->load('values');

        return view('product-attributes.show', compact('productAttribute'));
    }

    public function edit(ProductAttribute $productAttribute)
    {
        $productAttribute->load('values');

        return view('product-attributes.edit', compact('productAttribute'));
    }

    public function update(Request $request, ProductAttribute $productAttribute)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:product_attributes,slug,'.$productAttribute->id,
            'type' => 'required|in:select,text,number,color,image',
            'is_required' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'values' => 'nullable|array|min:1',
            'values.*.id' => 'nullable|exists:product_attribute_values,id',
            'values.*.value' => 'required|string|max:255',
            'values.*.display_value' => 'nullable|string|max:255',
            'values.*.unit_quantity' => 'nullable|numeric|min:0.0001',
            'values.*.color_code' => 'nullable|string|max:7',
            'values.*.image' => 'nullable|image|max:2048',
        ]);

        try {
            return app('db')->transaction(function () use ($productAttribute, $validated) {
                $productAttribute->update([
                    'name' => $validated['name'],
                    'slug' => $validated['slug'] ?? $productAttribute->slug,
                    'type' => $validated['type'],
                    'is_required' => $validated['is_required'] ?? false,
                    'sort_order' => $validated['sort_order'] ?? 0,
                ]);

                if (isset($validated['values'])) {
                    $existingIds = [];
                    foreach ($validated['values'] as $index => $valueData) {
                        if (isset($valueData['id'])) {
                            $value = ProductAttributeValue::query()->find($valueData['id']);
                            if ($value) {
                                $value->update([
                                    'value' => $valueData['value'],
                                    'display_value' => $valueData['display_value'] ?? null,
                                    'unit_quantity' => isset($valueData['unit_quantity']) ? (float) $valueData['unit_quantity'] : 1,
                                    'color_code' => $valueData['color_code'] ?? null,
                                    'sort_order' => $index,
                                ]);

                                if (isset($valueData['image']) && $valueData['image']->isValid()) {
                                    if ($value->image) {
                                        \Storage::disk('public')->delete($value->image);
                                    }
                                    $value->image = $valueData['image']->store('attributes/values', 'public');
                                    $value->save();
                                }

                                $existingIds[] = $value->id;
                            }
                        } else {
                            $value = ProductAttributeValue::query()->create([
                                'tenant_id' => tenant('id'),
                                'attribute_id' => $productAttribute->id,
                                'value' => $valueData['value'],
                                'display_value' => $valueData['display_value'] ?? null,
                                'unit_quantity' => isset($valueData['unit_quantity']) ? (float) $valueData['unit_quantity'] : 1,
                                'color_code' => $valueData['color_code'] ?? null,
                                'sort_order' => $index,
                            ]);

                            if (isset($valueData['image']) && $valueData['image']->isValid()) {
                                $value->image = $valueData['image']->store('attributes/values', 'public');
                                $value->save();
                            }

                            $existingIds[] = $value->id;
                        }
                    }

                    // Delete removed values
                    ProductAttributeValue::query()->where('attribute_id', $productAttribute->id)
                        ->whereNotIn('id', $existingIds)
                        ->delete();
                }

                return redirect()
                    ->route('product-attributes.index')
                    ->with('success', 'Attribute updated successfully.');
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update attribute: '.$e->getMessage())->withInput();
        }
    }

    public function destroy(ProductAttribute $productAttribute)
    {
        try {
            // Delete associated values
            foreach ($productAttribute->values as $value) {
                if ($value->image) {
                    \Storage::disk('public')->delete($value->image);
                }
            }
            $productAttribute->delete();

            return redirect()
                ->route('product-attributes.index')
                ->with('success', 'Attribute deleted successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete attribute: '.$e->getMessage());
        }
    }
}
