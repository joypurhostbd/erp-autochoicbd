@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Purchase Analytics Report</h1>

    <form method="GET" class="mb-6 flex gap-2">
        <input type="date" name="start_date" value="{{ $start_date }}" class="border rounded p-2">
        <input type="date" name="end_date" value="{{ $end_date }}" class="border rounded p-2">
        <button type="submit" class="bg-orange-600 text-white px-4 py-2 rounded">Generate Report</button>
    </form>

    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="p-4 border rounded bg-blue-50">
            <p class="text-sm text-gray-600">Total Purchase Amount</p>
            <p class="font-bold text-2xl text-blue-700">${{ number_format($total_purchases, 2) }}</p>
        </div>
        <div class="p-4 border rounded bg-green-50">
            <p class="text-sm text-gray-600">Total Paid Amount</p>
            <p class="font-bold text-2xl text-green-700">${{ number_format($total_paid, 2) }}</p>
        </div>
        <div class="p-4 border rounded bg-red-50">
            <p class="text-sm text-gray-600">Total Due Amount</p>
            <p class="font-bold text-2xl text-red-700">${{ number_format($total_due, 2) }}</p>
        </div>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">PO #</th>
                <th class="p-2 text-left">Date</th>
                <th class="p-2 text-left">Supplier</th>
                <th class="p-2 text-right">Total Amount</th>
                <th class="p-2 text-right">Paid</th>
                <th class="p-2 text-right">Due</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orders as $po)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $po->po_number }}</td>
                <td class="p-2">{{ $po->order_date ? $po->order_date->format('Y-m-d') : '-' }}</td>
                <td class="p-2">{{ $po->supplier->name ?? '-' }}</td>
                <td class="p-2 text-right font-bold">${{ number_format($po->total_amount, 2) }}</td>
                <td class="p-2 text-right text-green-600">${{ number_format($po->paid_amount, 2) }}</td>
                <td class="p-2 text-right text-red-600 font-bold">${{ number_format($po->due_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $orders->links() }}
</div>
@endsection
