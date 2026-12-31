@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold">Purchase Order: {{ $po->po_number }}</h1>
            <p class="text-sm text-gray-500">Date: {{ $po->order_date ? $po->order_date->format('Y-m-d') : '-' }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('purchase.edit', $po) }}" class="bg-blue-600 text-white px-4 py-2 rounded">Edit</a>
            @if($po->status !== 'received')
            <form method="POST" action="{{ route('purchase.receive', $po) }}" onsubmit="return confirm('Receive items into warehouse stock?')">
                @csrf
                <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded">Receive Stock</button>
            </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-3 gap-6 mb-6">
        <div class="p-4 border rounded bg-gray-50">
            <p class="text-sm text-gray-500">Supplier</p>
            <p class="font-bold text-lg">{{ $po->supplier->name ?? '-' }}</p>
            <p class="text-sm">{{ $po->supplier->phone ?? '' }}</p>
        </div>
        <div class="p-4 border rounded bg-gray-50">
            <p class="text-sm text-gray-500">Status</p>
            <p class="font-bold text-lg uppercase">{{ $po->status }}</p>
            <p class="text-sm">Warehouse: {{ $po->warehouse->name ?? 'Default' }}</p>
        </div>
        <div class="p-4 border rounded bg-gray-50">
            <p class="text-sm text-gray-500">Total Payable</p>
            <p class="font-bold text-lg text-orange-600">{{ number_format($po->total_amount, 2) }}</p>
            <p class="text-sm">Due: {{ number_format($po->due_amount, 2) }}</p>
        </div>
    </div>

    <h2 class="font-bold text-lg mb-3">Line Items</h2>
    <table class="w-full border mb-6">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Product</th>
                <th class="p-2 text-right">Ordered Qty</th>
                <th class="p-2 text-right">Received Qty</th>
                <th class="p-2 text-right">Unit Cost</th>
                <th class="p-2 text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($po->items as $item)
            <tr class="border-t">
                <td class="p-2">{{ $item->product_name ?? $item->product->name ?? '-' }}</td>
                <td class="p-2 text-right">{{ number_format($item->quantity, 2) }}</td>
                <td class="p-2 text-right text-green-600 font-bold">{{ number_format($item->quantity_received, 2) }}</td>
                <td class="p-2 text-right">{{ number_format($item->unit_cost, 2) }}</td>
                <td class="p-2 text-right font-medium">{{ number_format($item->subtotal, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <a href="{{ route('purchase.index') }}" class="text-orange-600 inline-block">Back to Purchase Orders</a>
</div>
@endsection
