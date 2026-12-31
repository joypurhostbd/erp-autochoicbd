@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Purchase Orders</h1>
        <a href="{{ route('purchase.create') }}" class="bg-orange-600 text-white px-4 py-2 rounded">New Purchase Order</a>
    </div>

    <form method="GET" class="mb-4 flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="PO # or Supplier..." class="border rounded p-2 w-64">
        <select name="status" class="border rounded p-2">
            <option value="">All Statuses</option>
            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
            <option value="received" {{ request('status') == 'received' ? 'selected' : '' }}>Received</option>
            <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
        </select>
        <button type="submit" class="bg-gray-200 px-4 py-2 rounded">Filter</button>
    </form>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">PO #</th>
                <th class="p-2 text-left">Date</th>
                <th class="p-2 text-left">Supplier</th>
                <th class="p-2 text-right">Total Amount</th>
                <th class="p-2 text-right">Paid</th>
                <th class="p-2 text-right">Due</th>
                <th class="p-2 text-center">Status</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orders as $po)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $po->po_number }}</td>
                <td class="p-2">{{ $po->order_date ? $po->order_date->format('Y-m-d') : '-' }}</td>
                <td class="p-2">{{ $po->supplier->name ?? '-' }}</td>
                <td class="p-2 text-right">{{ number_format($po->total_amount, 2) }}</td>
                <td class="p-2 text-right">{{ number_format($po->paid_amount, 2) }}</td>
                <td class="p-2 text-right text-red-600 font-bold">{{ number_format($po->due_amount, 2) }}</td>
                <td class="p-2 text-center">
                    <span class="px-2 py-1 text-xs rounded bg-gray-100">{{ ucfirst($po->status) }}</span>
                </td>
                <td class="p-2">
                    <a href="{{ route('purchase.show', $po) }}" class="text-orange-600">View</a>
                    <a href="{{ route('purchase.edit', $po) }}" class="text-blue-600 ml-2">Edit</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $orders->links() }}
</div>
@endsection
