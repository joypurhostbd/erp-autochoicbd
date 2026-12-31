@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Add Product</h1>
    <form method="POST" action="{{ route('products.store') }}">
        @csrf
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Name *</label>
                <input type="text" name="name" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">SKU</label>
                <input type="text" name="sku" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Barcode</label>
                <input type="text" name="barcode" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Category</label>
                <select name="category_id" class="w-full border rounded p-2">
                    <option value="">-- Select --</option>
                    @foreach(\App\Modules\Product\Models\Category::latest()->get() as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Cost Price</label>
                <input type="number" name="cost_price" step="0.01" value="0" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Selling Price *</label>
                <input type="number" name="selling_price" step="0.01" value="0" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Stock Qty</label>
                <input type="number" name="stock_quantity" step="0.01" value="0" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Min Stock Level</label>
                <input type="number" name="min_stock_level" step="0.01" value="0" class="w-full border rounded p-2">
            </div>
        </div>
        <div class="mt-4">
            <label class="block text-sm font-medium">Description</label>
            <textarea name="description" rows="3" class="w-full border rounded p-2"></textarea>
        </div>
        <div class="mt-4 flex items-center gap-4">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_active" value="1" checked> Active
            </label>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="track_inventory" value="1" checked> Track Inventory
            </label>
        </div>
        <button type="submit" class="mt-4 bg-orange-600 text-white px-6 py-2 rounded">Save Product</button>
    </form>
</div>
@endsection
