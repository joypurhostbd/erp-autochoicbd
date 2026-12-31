@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Edit Product: {{ $product->name }}</h1>
    <form method="POST" action="{{ route('products.update', $product) }}">
        @csrf @method('PUT')
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Name *</label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">SKU</label>
                <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Barcode</label>
                <input type="text" name="barcode" value="{{ old('barcode', $product->barcode) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Category</label>
                <select name="category_id" class="w-full border rounded p-2">
                    <option value="">-- Select --</option>
                    @foreach(\App\Modules\Product\Models\Category::latest()->get() as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Cost Price</label>
                <input type="number" name="cost_price" step="0.01" value="{{ old('cost_price', $product->cost_price) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Selling Price *</label>
                <input type="number" name="selling_price" step="0.01" value="{{ old('selling_price', $product->selling_price) }}" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Stock Qty</label>
                <input type="number" name="stock_quantity" step="0.01" value="{{ old('stock_quantity', $product->stock_quantity) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Min Stock Level</label>
                <input type="number" name="min_stock_level" step="0.01" value="{{ old('min_stock_level', $product->min_stock_level) }}" class="w-full border rounded p-2">
            </div>
        </div>
        <div class="mt-4">
            <label class="block text-sm font-medium">Description</label>
            <textarea name="description" rows="3" class="w-full border rounded p-2">{{ old('description', $product->description) }}</textarea>
        </div>
        <div class="mt-4 flex items-center gap-4">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }}> Active
            </label>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="track_inventory" value="1" {{ old('track_inventory', $product->track_inventory) ? 'checked' : '' }}> Track Inventory
            </label>
        </div>
        <button type="submit" class="mt-4 bg-orange-600 text-white px-6 py-2 rounded">Update Product</button>
    </form>
</div>
@endsection
