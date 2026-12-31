@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Profit & Loss Executive Summary</h1>

    <form method="GET" class="mb-6 flex gap-2">
        <input type="date" name="start_date" value="{{ $start_date }}" class="border rounded p-2">
        <input type="date" name="end_date" value="{{ $end_date }}" class="border rounded p-2">
        <button type="submit" class="bg-orange-600 text-white px-4 py-2 rounded">Calculate P&L</button>
    </form>

    <div class="grid grid-cols-4 gap-4 mb-6">
        <div class="p-4 border rounded bg-green-50">
            <p class="text-sm text-gray-600">Total Sales Revenue</p>
            <p class="font-bold text-2xl text-green-700">${{ number_format($total_sales, 2) }}</p>
        </div>
        <div class="p-4 border rounded bg-red-50">
            <p class="text-sm text-gray-600">Total Expenses</p>
            <p class="font-bold text-2xl text-red-700">${{ number_format($total_expenses, 2) }}</p>
        </div>
        <div class="p-4 border rounded bg-yellow-50">
            <p class="text-sm text-gray-600">Gross Profit</p>
            <p class="font-bold text-2xl text-yellow-700">${{ number_format($gross_profit, 2) }}</p>
        </div>
        <div class="p-4 border rounded bg-blue-50">
            <p class="text-sm text-gray-600">Net Profit / (Loss)</p>
            <p class="font-bold text-2xl text-blue-700">${{ number_format($net_profit, 2) }}</p>
        </div>
    </div>
</div>
@endsection
