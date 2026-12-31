@extends('layouts.app')

@section('title', 'EMI Active Report')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
        <a href="{{ route('emi.index') }}" class="hover:text-orange-600 transition-colors">EMI Collection</a>
        <i class="fas fa-chevron-right text-gray-400 text-xs"></i>
        <span class="text-gray-900 font-medium">Active Report</span>
    </nav>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-8 gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 flex items-center">
                <span class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-500 text-white shadow-lg mr-4">
                    <i class="fas fa-chart-line text-xl"></i>
                </span>
                EMI Active Report
            </h1>
            <p class="mt-2 text-sm text-gray-500 ml-16">Orders with remaining EMI balance</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('emi.index') }}" class="inline-flex items-center rounded-xl border-2 border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 transition-all duration-200">
                <i class="fas fa-wallet mr-2"></i>
                Back to EMI Collection
            </a>
            <a href="{{ route('emi.reports.overdue') }}" class="inline-flex items-center rounded-xl border-2 border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50 transition-all">Overdue</a>
            <a href="{{ route('emi.reports.completed') }}" class="inline-flex items-center rounded-xl border-2 border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-all">Completed</a>
            <a href="{{ route('emi.reports.profit') }}" class="inline-flex items-center rounded-xl border-2 border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-all">EMI Profit</a>
        </div>
    </div>

    @php
        $totalRemaining = $totalRemaining ?? $orders->sum('emi_remaining_balance');
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
        <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Active EMI orders</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $orders->total() }}</p>
                </div>
                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-emerald-100 to-teal-100 flex items-center justify-center">
                    <i class="fas fa-wallet text-emerald-600 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Total remaining ({{ $storeCurrency ?? 'BDT' }})</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($totalRemaining, 0) }}</p>
                </div>
                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-amber-100 to-orange-100 flex items-center justify-center">
                    <i class="fas fa-coins text-amber-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        @if($orders->isEmpty())
            <div class="p-16 text-center">
                <div class="w-20 h-20 mx-auto rounded-2xl bg-gradient-to-br from-emerald-100 to-teal-100 flex items-center justify-center mb-6">
                    <i class="fas fa-chart-line text-4xl text-emerald-400"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">No active EMI orders</h3>
                <p class="text-gray-500 max-w-sm mx-auto mb-8">There are no orders with remaining EMI balance.</p>
                <a href="{{ route('emi.index') }}" class="inline-flex items-center rounded-xl bg-gradient-to-r from-orange-500 to-orange-600 px-6 py-3 text-sm font-semibold text-white shadow-lg hover:from-orange-600 hover:to-orange-700 transition-all">
                    <i class="fas fa-wallet mr-2"></i>
                    EMI Collection
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead>
                        <tr class="bg-gradient-to-r from-gray-50 to-slate-50">
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Order</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Customer</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Plan</th>
                            <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Total</th>
                            <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Remaining</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Next due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @foreach($orders as $order)
                            <tr class="hover:bg-orange-50/50 transition-colors">
                                <td class="px-6 py-4">
                                    <a href="{{ route('sales-orders.show', $order->id) }}" class="font-semibold text-orange-600 hover:text-orange-700 hover:underline">{{ $order->order_number }}</a>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">{{ $order->customer->name ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-700">{{ $order->emiPlan->display_name ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-right text-gray-700">{{ number_format($order->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 text-sm text-right font-semibold text-amber-700">{{ number_format($order->emi_remaining_balance, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 text-sm">
                                    @if($order->emi_next_due_date)
                                        <span class="{{ $order->emi_next_due_date->isPast() ? 'text-red-600 font-medium' : 'text-gray-700' }}">{{ $order->emi_next_due_date->format('M d, Y') }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100">{{ $orders->links() }}</div>
        @endif
    </div>
</div>
@endsection
