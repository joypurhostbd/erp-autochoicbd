@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Products</h1>
        <a href="{{ route('products.create') }}" class="bg-orange-600 text-white px-4 py-2 rounded">Add Product</a>
    </div>

    <form method="GET" class="mb-4 flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, SKU, barcode..." class="border rounded p-2 w-64">
        <select name="category_id" class="border rounded p-2">
            <option value="">All Categories</option>
            @foreach(\App\Modules\Product\Models\Category::latest()->get() as $cat)
                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="bg-gray-200 px-4 py-2 rounded">Filter</button>
    </form>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-left">SKU</th>
                <th class="p-2 text-left">Category</th>
                <th class="p-2 text-right">Cost</th>
                <th class="p-2 text-right">Price</th>
                <th class="p-2 text-right">Stock</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $product)
            <tr class="border-t">
                <td class="p-2">{{ $product->name }}</td>
                <td class="p-2">{{ $product->sku ?? '-' }}</td>
                <td class="p-2">{{ $product->category->name ?? '-' }}</td>
                <td class="p-2 text-right">{{ number_format($product->cost_price, 2) }}</td>
                <td class="p-2 text-right">{{ number_format($product->selling_price, 2) }}</td>
                <td class="p-2 text-right">{{ number_format($product->stock_quantity, 2) }}</td>
                <td class="p-2">
                    <a href="{{ route('products.show', $product) }}" class="text-orange-600">View</a>
                    <a href="{{ route('products.edit', $product) }}" class="text-blue-600 ml-2">Edit</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $products->links() }}
</div>
@endsection
