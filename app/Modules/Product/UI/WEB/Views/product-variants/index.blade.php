@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Variants</h1>
        <button onclick="document.getElementById('variantForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded-lg">Add Variant</button>
    </div>

    <div id="variantForm" class="hidden mb-6 p-4 border rounded-lg bg-gray-50">
        <form method="POST" action="{{ route('product-variants.store', request()->route('product')) }}">
            @csrf
            <div class="grid grid-cols-3 gap-3">
                <input type="text" name="name" placeholder="Name" required class="border rounded p-2">
                <input type="text" name="sku" placeholder="SKU" class="border rounded p-2">
                <input type="text" name="barcode" placeholder="Barcode" class="border rounded p-2">
                <input type="number" name="price" placeholder="Price" step="0.01" class="border rounded p-2">
                <input type="number" name="cost_price" placeholder="Cost" step="0.01" class="border rounded p-2">
                <input type="number" name="stock_quantity" placeholder="Stock" step="0.01" class="border rounded p-2">
            </div>
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Save</button>
        </form>
    </div>

    <table class="w-full border rounded-lg">
        <thead class="bg-gray-100"><tr>
            <th class="p-2 text-left">Name</th><th class="p-2">SKU</th><th class="p-2 text-right">Price</th><th class="p-2 text-right">Stock</th><th class="p-2">Actions</th>
        </tr></thead>
        <tbody>
            @foreach($variants as $variant)
            <tr class="border-t">
                <td class="p-2">{{ $variant->name }}</td>
                <td class="p-2">{{ $variant->sku ?? '-' }}</td>
                <td class="p-2 text-right">{{ number_format($variant->price, 2) }}</td>
                <td class="p-2 text-right">{{ number_format($variant->stock_quantity, 2) }}</td>
                <td class="p-2"><form method="POST" action="{{ route('product-variants.destroy', [request()->route('product'), $variant]) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-red-600">Delete</button></form></td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
