@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Sales Report & Analytics</h1>

    <form method="GET" class="mb-6 flex gap-2">
        <input type="date" name="start_date" value="{{ $start_date }}" class="border rounded p-2">
        <input type="date" name="end_date" value="{{ $end_date }}" class="border rounded p-2">
        <button type="submit" class="bg-orange-600 text-white px-4 py-2 rounded">Generate Report</button>
    </form>

    <div class="grid grid-cols-4 gap-4 mb-6">
        <div class="p-4 border rounded bg-green-50">
            <p class="text-sm text-gray-600">Total Sales Revenue</p>
            <p class="font-bold text-2xl text-green-700">${{ number_format($total_sales, 2) }}</p>
        </div>
        <div class="p-4 border rounded bg-blue-50">
            <p class="text-sm text-gray-600">Completed Orders</p>
            <p class="font-bold text-2xl text-blue-700">{{ $total_orders }}</p>
        </div>
        <div class="p-4 border rounded bg-yellow-50">
            <p class="text-sm text-gray-600">Total Tax Collected</p>
            <p class="font-bold text-2xl text-yellow-700">${{ number_format($total_tax, 2) }}</p>
        </div>
        <div class="p-4 border rounded bg-red-50">
            <p class="text-sm text-gray-600">Discounts Given</p>
            <p class="font-bold text-2xl text-red-700">${{ number_format($total_discount, 2) }}</p>
        </div>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Order #</th>
                <th class="p-2 text-left">Date</th>
                <th class="p-2 text-left">Customer</th>
                <th class="p-2 text-right">Amount</th>
                <th class="p-2 text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orders as $order)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $order->order_number }}</td>
                <td class="p-2">{{ $order->order_date ? $order->order_date->format('Y-m-d') : '-' }}</td>
                <td class="p-2">{{ $order->customer->name ?? '-' }}</td>
                <td class="p-2 text-right font-bold">${{ number_format($order->total_amount, 2) }}</td>
                <td class="p-2 text-center uppercase text-xs">{{ $order->status }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $orders->links() }}
</div>
@endsection
