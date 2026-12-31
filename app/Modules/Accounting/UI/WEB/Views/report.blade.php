@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Financial Overview & Profit / Loss</h1>

    <div class="grid grid-cols-3 gap-6 mb-6">
        <div class="p-6 border rounded bg-green-50">
            <p class="text-sm text-gray-600">Total Sales Income</p>
            <p class="font-bold text-2xl text-green-700">${{ number_format($report['total_sales'], 2) }}</p>
        </div>
        <div class="p-6 border rounded bg-red-50">
            <p class="text-sm text-gray-600">Total Expenses</p>
            <p class="font-bold text-2xl text-red-700">${{ number_format($report['total_expenses'], 2) }}</p>
        </div>
        <div class="p-6 border rounded bg-blue-50">
            <p class="text-sm text-gray-600">Net Profit / (Loss)</p>
            <p class="font-bold text-2xl text-blue-700">${{ number_format($report['net_income'], 2) }}</p>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-6">
        <div class="p-4 border rounded bg-gray-50">
            <p class="text-sm text-gray-500">Total Assets</p>
            <p class="font-bold text-xl">${{ number_format($report['total_assets'], 2) }}</p>
        </div>
        <div class="p-4 border rounded bg-gray-50">
            <p class="text-sm text-gray-500">Total Liabilities</p>
            <p class="font-bold text-xl">${{ number_format($report['total_liabilities'], 2) }}</p>
        </div>
        <div class="p-4 border rounded bg-gray-50">
            <p class="text-sm text-gray-500">Total Equity</p>
            <p class="font-bold text-xl">${{ number_format($report['total_equity'], 2) }}</p>
        </div>
    </div>
</div>
@endsection
