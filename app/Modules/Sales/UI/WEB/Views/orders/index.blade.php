@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Sales Orders</h1>
        <a href="{{ route('sales.create') }}" class="bg-orange-600 text-white px-4 py-2 rounded">New Sale</a>
    </div>

    <form method="GET" class="mb-4 flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Order # or Customer..." class="border rounded p-2 w-64">
        <select name="status" class="border rounded p-2">
            <option value="">All Statuses</option>
            <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
        </select>
        <select name="payment_status" class="border rounded p-2">
            <option value="">All Payments</option>
            <option value="paid" {{ request('payment_status') == 'paid' ? 'selected' : '' }}>Paid</option>
            <option value="partial" {{ request('payment_status') == 'partial' ? 'selected' : '' }}>Partial</option>
            <option value="pending" {{ request('payment_status') == 'pending' ? 'selected' : '' }}>Pending</option>
        </select>
        <button type="submit" class="bg-gray-200 px-4 py-2 rounded">Filter</button>
    </form>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Order #</th>
                <th class="p-2 text-left">Date</th>
                <th class="p-2 text-left">Customer</th>
                <th class="p-2 text-right">Total</th>
                <th class="p-2 text-right">Paid</th>
                <th class="p-2 text-right">Due</th>
                <th class="p-2 text-center">Status</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orders as $order)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $order->order_number }}</td>
                <td class="p-2">{{ $order->order_date ? $order->order_date->format('Y-m-d') : '-' }}</td>
                <td class="p-2">{{ $order->customer->name ?? '-' }}</td>
                <td class="p-2 text-right">{{ number_format($order->total_amount, 2) }}</td>
                <td class="p-2 text-right">{{ number_format($order->paid_amount, 2) }}</td>
                <td class="p-2 text-right text-red-600 font-bold">{{ number_format($order->due_amount, 2) }}</td>
                <td class="p-2 text-center">
                    <span class="px-2 py-1 text-xs rounded bg-gray-100">{{ ucfirst($order->status) }}</span>
                </td>
                <td class="p-2">
                    <a href="{{ route('sales.show', $order) }}" class="text-orange-600">View</a>
                    <a href="{{ route('sales.edit', $order) }}" class="text-blue-600 ml-2">Edit</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $orders->links() }}
</div>
@endsection
