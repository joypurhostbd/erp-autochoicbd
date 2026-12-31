@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Low Stock Alerts</h1>

    @if($products->isEmpty())
        <p class="text-green-600">No low stock products.</p>
    @else
        <table class="w-full border">
            <thead class="bg-red-50">
                <tr>
                    <th class="p-2 text-left">Product</th>
                    <th class="p-2 text-left">Category</th>
                    <th class="p-2 text-right">Current Stock</th>
                    <th class="p-2 text-right">Min Level</th>
                    <th class="p-2 text-right">Shortage</th>
                </tr>
            </thead>
            <tbody>
                @foreach($products as $product)
                <tr class="border-t">
                    <td class="p-2">{{ $product->name }}</td>
                    <td class="p-2">{{ $product->category->name ?? '-' }}</td>
                    <td class="p-2 text-right text-red-600 font-bold">{{ number_format($product->stock_quantity, 2) }}</td>
                    <td class="p-2 text-right">{{ number_format($product->min_stock_level, 2) }}</td>
                    <td class="p-2 text-right">{{ number_format($product->min_stock_level - $product->stock_quantity, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
