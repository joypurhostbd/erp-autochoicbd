@extends('layouts.app')

@section('title', 'Edit Variant - ' . $product->name)

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex items-center space-x-2 mb-6">
        <a href="{{ route('products.variants.index', $product) }}" class="text-orange-600 hover:text-orange-700">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h1 class="text-3xl font-bold text-gray-900">Edit Variant</h1>
    </div>

    <form action="{{ route('products.variants.update', [$product, $variant]) }}" method="POST" enctype="multipart/form-data" class="bg-white shadow-lg rounded-lg p-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Basic Information -->
            <div class="md:col-span-2">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Basic Information</h2>
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Variant Name</label>
                <input type="text" name="name" id="name" value="{{ old('name', $variant->name) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="sku" class="block text-sm font-medium text-gray-700">SKU</label>
                <input type="text" name="sku" id="sku" value="{{ old('sku', $variant->sku) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                @error('sku')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="barcode" class="block text-sm font-medium text-gray-700">Barcode</label>
                <input type="text" name="barcode" id="barcode" value="{{ old('barcode', $variant->barcode) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                @error('barcode')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="warehouse_id" class="block text-sm font-medium text-gray-700">Warehouse</label>
                <select name="warehouse_id" id="warehouse_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                    <option value="">Select Warehouse</option>
                    @foreach($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" {{ old('warehouse_id', $variant->warehouse_id) == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                    @endforeach
                </select>
                @error('warehouse_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Pricing -->
            <div class="md:col-span-2">
                <h2 class="text-lg font-semibold text-gray-900 mb-4 mt-6">Pricing & Stock</h2>
            </div>

            <div>
                <label for="price" class="block text-sm font-medium text-gray-700">Price *</label>
                <input type="number" step="0.01" name="price" id="price" value="{{ old('price', $variant->price) }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                @error('price')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            @php
                $wholesalePricingEnabled = (bool) \App\Modules\Settings\Models\Setting::getValue('enable_wholesale_pricing', false);
            @endphp
            @if($wholesalePricingEnabled)
            <div>
                <label for="wholesale_price" class="block text-sm font-medium text-gray-700">Wholesale Price</label>
                <input type="number" step="0.01" min="0" name="wholesale_price" id="wholesale_price" value="{{ old('wholesale_price', $variant->wholesale_price) }}" placeholder="0.00" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                <p class="mt-1 text-xs text-gray-500">Leave blank to fallback to variant price or product wholesale price.</p>
                @error('wholesale_price')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            @endif

            <div>
                <label for="cost" class="block text-sm font-medium text-gray-700">Cost *</label>
                <input type="number" step="0.01" name="cost" id="cost" value="{{ old('cost', $variant->cost) }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                @error('cost')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="stock_quantity" class="block text-sm font-medium text-gray-700">Stock Quantity *</label>
                <input type="number" name="stock_quantity" id="stock_quantity" value="{{ old('stock_quantity', $variant->stock_quantity) }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                @error('stock_quantity')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="sort_order" class="block text-sm font-medium text-gray-700">Sort Order</label>
                <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', $variant->sort_order) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                @error('sort_order')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Image -->
            <div class="md:col-span-2">
                <h2 class="text-lg font-semibold text-gray-900 mb-4 mt-6">Image</h2>
            </div>

            <div class="md:col-span-2">
                @if($variant->image)
                    <div class="mb-4">
                        <img src="{{ Storage::url($variant->image) }}" alt="{{ $variant->name }}" class="h-32 w-32 object-cover rounded">
                    </div>
                @endif
                <label for="image" class="block text-sm font-medium text-gray-700">Variant Image</label>
                <input type="file" name="image" id="image" accept="image/*" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100">
                @error('image')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Attributes -->
            @if($attributes->count() > 0)
            <div class="md:col-span-2">
                <h2 class="text-lg font-semibold text-gray-900 mb-4 mt-6">Attributes</h2>
                <p class="text-sm text-gray-500 mb-3">One value per attribute (e.g. size). Manage options under <a href="{{ route('product-attributes.index') }}" class="text-orange-600 hover:underline">Product Attributes</a>.</p>
                <div class="space-y-4">
                    @foreach($attributes as $attribute)
                    @if($attribute->values->isNotEmpty())
                    @php
                        $oldAttr = old('attribute_values');
                        $fromOld = is_array($oldAttr) && array_key_exists($loop->index, $oldAttr) ? (int) $oldAttr[$loop->index] : null;
                        $fromVariant = (int) ($variant->attributeValues->firstWhere('attribute_id', $attribute->id)?->id ?? 0);
                        $selId = $fromOld !== null && $fromOld > 0 ? $fromOld : ($fromVariant > 0 ? $fromVariant : 0);
                    @endphp
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ $attribute->name }}</label>
                        <select name="attribute_values[]" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                            <option value="">— Not set —</option>
                            @foreach($attribute->values as $value)
                                <option value="{{ $value->id }}" {{ $selId === (int) $value->id ? 'selected' : '' }}>{{ $value->display_value ?: $value->value }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Status -->
            <div class="md:col-span-2">
                <div class="flex items-center">
                    <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $variant->is_active) ? 'checked' : '' }} class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded">
                    <label for="is_active" class="ml-2 block text-sm text-gray-900">Active</label>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end space-x-3">
            <a href="{{ route('products.variants.index', $product) }}" class="px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                Cancel
            </a>
            <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-orange-600 hover:bg-orange-700">
                Update Variant
            </button>
        </div>
    </form>
</div>
@endsection









