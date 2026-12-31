@extends('layouts.app')

@section('title', 'EMI Profit Report')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
        <a href="{{ route('emi.index') }}" class="hover:text-orange-600 transition-colors">EMI Collection</a>
        <i class="fas fa-chevron-right text-gray-400 text-xs"></i>
        <span class="text-gray-900 font-medium">EMI Profit</span>
    </nav>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-8 gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 flex items-center">
                <span class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-lg mr-4">
                    <i class="fas fa-coins text-xl"></i>
                </span>
                EMI Profit Report
            </h1>
            <p class="mt-2 text-sm text-gray-500 ml-16">EMI summary and interest (when plan has rate)</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('emi.index') }}" class="inline-flex items-center rounded-xl border-2 border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 transition-all duration-200">
                <i class="fas fa-wallet mr-2"></i>
                Back to EMI Collection
            </a>
            <a href="{{ route('emi.reports.active') }}" class="inline-flex items-center rounded-xl border-2 border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-all">Active</a>
            <a href="{{ route('emi.reports.overdue') }}" class="inline-flex items-center rounded-xl border-2 border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50 transition-all">Overdue</a>
            <a href="{{ route('emi.reports.completed') }}" class="inline-flex items-center rounded-xl border-2 border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-all">Completed</a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Total EMI principal</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($totalPrincipal, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                </div>
                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center">
                    <i class="fas fa-file-invoice-dollar text-slate-600 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Total collected</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($totalCollected, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                </div>
                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-emerald-100 to-emerald-200 flex items-center justify-center">
                    <i class="fas fa-hand-holding-usd text-emerald-600 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Interest (plans with rate)</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($totalInterest, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                </div>
                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-amber-100 to-orange-100 flex items-center justify-center">
                    <i class="fas fa-percent text-amber-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        @if($orders->isEmpty())
            <div class="p-16 text-center">
                <div class="w-20 h-20 mx-auto rounded-2xl bg-gradient-to-br from-amber-100 to-orange-100 flex items-center justify-center mb-6">
                    <i class="fas fa-coins text-4xl text-amber-400"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">No EMI orders</h3>
                <p class="text-gray-500 max-w-sm mx-auto mb-8">There are no completed EMI orders to show in this report.</p>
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
                            <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Order Total</th>
                            <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Principal</th>
                            <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-amber-700 uppercase tracking-wider">EMI Interest</th>
                            <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-emerald-700 uppercase tracking-wider">Total Paid</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @foreach($orders as $order)
                            <tr class="hover:bg-orange-50/50 transition-colors">
                                <td class="px-6 py-4">
                                    <a href="{{ route('sales-orders.show', $order->id) }}" class="font-semibold text-orange-600 hover:text-orange-700 hover:underline">{{ $order->order_number }}</a>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">{{ $order->customer->name ?? 'Walk-in' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-700">{{ $order->emiPlan->display_name ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-right text-gray-700">{{ number_format($order->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 text-sm text-right text-gray-700">{{ number_format(max(0, $order->total_amount - $order->down_payment), 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 text-sm text-right font-bold text-amber-700">+{{ number_format($order->calculated_interest ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 text-sm text-right font-semibold text-emerald-600">{{ number_format($order->paid_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
