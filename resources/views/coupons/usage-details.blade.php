@extends('layouts.app')

@section('title', 'Coupon Usage Details')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Coupon Usage: <span class="font-mono text-orange-600">{{ $coupon->code }}</span></h1>
            <p class="text-sm text-gray-500 mt-1">Detailed usage statistics and order history</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('coupons.show', $coupon->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-info-circle mr-2"></i> Coupon Details
            </a>
            <a href="{{ route('coupons.analytics') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-chart-line mr-2"></i> Analytics
            </a>
            <a href="{{ route('coupons.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <!-- Date Range Filter Card -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6 card-hover smooth-transition">
        <div class="flex items-center space-x-3 mb-4">
            <div class="w-8 h-8 bg-gradient-to-r from-blue-400 to-blue-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-filter text-white"></i>
            </div>
            <h2 class="text-lg font-semibold text-gray-900">Date Range Filter</h2>
        </div>
        <form method="GET" action="{{ route('coupons.usage-details', $coupon->id) }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="date_from" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-check mr-1 text-gray-400"></i>Date From
                    </label>
                    <input type="date" name="date_from" id="date_from" value="{{ $dateFrom }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>
                <div>
                    <label for="date_to" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-times mr-1 text-gray-400"></i>Date To
                    </label>
                    <input type="date" name="date_to" id="date_to" value="{{ $dateTo }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>
                <div class="flex items-end space-x-2">
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-orange-500 hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                        <i class="fas fa-filter mr-2"></i> Filter
                    </button>
                    <a href="{{ route('coupons.usage-details', $coupon->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                        <i class="fas fa-times-circle mr-2"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Summary Statistics Cards -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-5 mb-6">
        <div class="bg-gradient-to-r from-orange-50 to-orange-100 rounded-xl shadow-lg p-6 border border-orange-200 card-hover smooth-transition">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-gray-600 flex items-center">
                    <i class="fas fa-chart-line mr-2 text-orange-500"></i>Total Usage
                </div>
            </div>
            <div class="text-3xl font-bold text-orange-600">{{ $totalUsage }}</div>
        </div>
        <div class="bg-gradient-to-r from-red-50 to-red-100 rounded-xl shadow-lg p-6 border border-red-200 card-hover smooth-transition">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-gray-600 flex items-center">
                    <i class="fas fa-money-bill-wave mr-2 text-red-500"></i>Total Discount
                </div>
            </div>
            <div class="text-3xl font-bold text-red-600">{{ number_format($totalDiscount, 2) }} <span class="text-lg">{{ $storeCurrency ?? 'BDT' }}</span></div>
        </div>
        <div class="bg-gradient-to-r from-green-50 to-green-100 rounded-xl shadow-lg p-6 border border-green-200 card-hover smooth-transition">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-gray-600 flex items-center">
                    <i class="fas fa-dollar-sign mr-2 text-green-500"></i>Total Revenue
                </div>
            </div>
            <div class="text-3xl font-bold text-green-600">{{ number_format($totalRevenue, 2) }} <span class="text-lg">{{ $storeCurrency ?? 'BDT' }}</span></div>
        </div>
        <div class="bg-gradient-to-r from-blue-50 to-blue-100 rounded-xl shadow-lg p-6 border border-blue-200 card-hover smooth-transition">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-gray-600 flex items-center">
                    <i class="fas fa-percent mr-2 text-blue-500"></i>Avg Discount
                </div>
            </div>
            <div class="text-3xl font-bold text-blue-600">{{ number_format($averageDiscount, 2) }} <span class="text-lg">{{ $storeCurrency ?? 'BDT' }}</span></div>
        </div>
        <div class="bg-gradient-to-r from-purple-50 to-purple-100 rounded-xl shadow-lg p-6 border border-purple-200 card-hover smooth-transition">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-gray-600 flex items-center">
                    <i class="fas fa-shopping-cart mr-2 text-purple-500"></i>Avg Order Value
                </div>
            </div>
            <div class="text-3xl font-bold text-purple-600">{{ number_format($averageOrderValue, 2) }} <span class="text-lg">{{ $storeCurrency ?? 'BDT' }}</span></div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Top Customers Card -->
        @if($usageByCustomer->count() > 0)
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition sticky top-6">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-10 h-10 bg-gradient-to-r from-purple-400 to-purple-500 rounded-lg flex items-center justify-center">
                        <i class="fas fa-users text-white"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Top Customers</h2>
                        <p class="text-sm text-gray-500">Most frequent users</p>
                    </div>
                </div>
                <div class="space-y-4">
                    @foreach($usageByCustomer as $customerUsage)
                    <div class="border-b border-gray-200 pb-4 last:border-0 last:pb-0">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <div class="text-sm font-semibold text-gray-900">
                                    {{ $customerUsage->customer->name ?? 'Walk-in Customer' }}
                                </div>
                                <div class="text-xs text-gray-500 mt-1 flex items-center">
                                    <i class="fas fa-repeat mr-1"></i>Used {{ $customerUsage->usage_count }} time(s)
                                </div>
                            </div>
                            <div class="text-right ml-4">
                                <div class="text-sm font-bold text-orange-600">
                                    {{ number_format($customerUsage->total_discount, 2) }} <span class="text-xs">{{ $storeCurrency ?? 'BDT' }}</span>
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ number_format($customerUsage->total_spent, 2) }} spent
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        <!-- Order History Card -->
        <div class="{{ $usageByCustomer->count() > 0 ? 'lg:col-span-2' : 'lg:col-span-3' }}">
            <div class="bg-white rounded-xl shadow-lg overflow-hidden card-hover smooth-transition">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-r from-blue-400 to-blue-500 rounded-lg flex items-center justify-center">
                            <i class="fas fa-list-alt text-white"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">Order History</h2>
                            <p class="text-sm text-gray-500">Orders using this coupon</p>
                        </div>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <i class="fas fa-calendar mr-1"></i>Date
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <i class="fas fa-hashtag mr-1"></i>Order #
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <i class="fas fa-user mr-1"></i>Customer
                                </th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <i class="fas fa-dollar-sign mr-1"></i>Order Amount
                                </th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <i class="fas fa-tag mr-1"></i>Discount
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <i class="fas fa-info-circle mr-1"></i>Status
                                </th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <i class="fas fa-cog mr-1"></i>Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($orders as $order)
                            <tr class="hover:bg-gray-50 smooth-transition">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $order->order_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <a href="{{ route('sales-orders.show', $order->id) }}" class="text-orange-600 hover:text-orange-900 font-mono">
                                        {{ $order->order_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $order->customer->name ?? 'Walk-in' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right font-semibold">
                                    {{ number_format($order->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 text-right font-bold">
                                    -{{ number_format($order->coupon_discount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        @if($order->status === 'completed') bg-green-100 text-green-800
                                        @elseif($order->status === 'cancelled') bg-red-100 text-red-800
                                        @else bg-gray-100 text-gray-800
                                        @endif">
                                        <i class="fas {{ $order->status === 'completed' ? 'fa-check-circle' : ($order->status === 'cancelled' ? 'fa-times-circle' : 'fa-clock') }} mr-1"></i>
                                        {{ ucfirst($order->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a href="{{ route('sales-orders.show', $order->id) }}" class="text-orange-600 hover:text-orange-900" title="View Order">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center">
                                        <svg class="w-16 h-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                        <p class="text-lg font-medium text-gray-900">No orders found</p>
                                        <p class="text-sm text-gray-500 mt-1">No orders have used this coupon in the selected date range</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($orders->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $orders->appends(request()->query())->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<style>
.smooth-transition {
    transition: all 0.3s ease-in-out;
}
.card-hover:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.08);
}
</style>
@endsection
