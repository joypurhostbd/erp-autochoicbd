@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold">Sales Order: {{ $order->order_number }}</h1>
            <p class="text-sm text-gray-500">Date: {{ $order->order_date ? $order->order_date->format('Y-m-d H:i') : '-' }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('sales.edit', $order) }}" class="bg-blue-600 text-white px-4 py-2 rounded">Edit</a>
            @if($order->status !== 'cancelled' && $order->status !== 'voided')
            <form method="POST" action="{{ route('sales.cancel', $order) }}" onsubmit="return confirm('Cancel this order and restore stock?')">
                @csrf
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded">Cancel Order</button>
            </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-3 gap-6 mb-6">
        <div class="p-4 border rounded bg-gray-50">
            <p class="text-sm text-gray-500">Customer</p>
            <p class="font-bold text-lg">{{ $order->customer->name ?? 'Guest' }}</p>
            <p class="text-sm">{{ $order->customer->phone ?? '' }}</p>
        </div>
        <div class="p-4 border rounded bg-gray-50">
            <p class="text-sm text-gray-500">Payment Status</p>
            <p class="font-bold text-lg uppercase">{{ $order->payment_status }}</p>
            <p class="text-sm">Method: {{ ucfirst($order->payment_method ?? 'cash') }}</p>
        </div>
        <div class="p-4 border rounded bg-gray-50">
            <p class="text-sm text-gray-500">Total Payable</p>
            <p class="font-bold text-lg text-orange-600">{{ number_format($order->total_amount, 2) }}</p>
            <p class="text-sm">Due: {{ number_format($order->due_amount, 2) }}</p>
        </div>
    </div>

    <h2 class="font-bold text-lg mb-3">Order Items</h2>
    <table class="w-full border mb-6">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Product</th>
                <th class="p-2 text-right">Qty</th>
                <th class="p-2 text-right">Unit Price</th>
                <th class="p-2 text-right">Discount</th>
                <th class="p-2 text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
            <tr class="border-t">
                <td class="p-2">{{ $item->product_name ?? $item->product->name ?? '-' }}</td>
                <td class="p-2 text-right">{{ number_format($item->quantity, 2) }}</td>
                <td class="p-2 text-right">{{ number_format($item->unit_price, 2) }}</td>
                <td class="p-2 text-right">{{ number_format($item->discount_amount, 2) }}</td>
                <td class="p-2 text-right font-medium">{{ number_format($item->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <a href="{{ route('sales.index') }}" class="text-orange-600 inline-block">Back to Sales Orders</a>
</div>
@endsection
