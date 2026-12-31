@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Inventory Valuation & Stock Report</h1>

    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="p-4 border rounded bg-green-50">
            <p class="text-sm text-gray-600">Total Stock Valuation</p>
            <p class="font-bold text-2xl text-green-700">${{ number_format($total_valuation, 2) }}</p>
        </div>
        <div class="p-4 border rounded bg-blue-50">
            <p class="text-sm text-gray-600">Total Units in Stock</p>
            <p class="font-bold text-2xl text-blue-700">{{ number_format($total_items, 0) }}</p>
        </div>
        <div class="p-4 border rounded bg-red-50">
            <p class="text-sm text-gray-600">Low Stock Alert Items</p>
            <p class="font-bold text-2xl text-red-700">{{ $low_stock_count }}</p>
        </div>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">SKU</th>
                <th class="p-2 text-left">Product Name</th>
                <th class="p-2 text-right">Cost Price</th>
                <th class="p-2 text-right">Stock Qty</th>
                <th class="p-2 text-right">Stock Valuation</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $p)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $p->sku }}</td>
                <td class="p-2 font-medium">{{ $p->name }}</td>
                <td class="p-2 text-right">${{ number_format($p->cost_price, 2) }}</td>
                <td class="p-2 text-right font-bold">{{ number_format($p->stock_quantity, 2) }}</td>
                <td class="p-2 text-right font-bold text-green-700">${{ number_format($p->stock_quantity * $p->cost_price, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $products->links() }}
</div>
@endsection
