@extends('layouts.app')

@section('title', 'Coupon Analytics')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Coupon Analytics</h1>
            <p class="text-sm text-gray-500 mt-1">Usage statistics and performance metrics for all coupons</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('coupons.performance') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-chart-bar mr-2"></i> Performance Report
            </a>
            <a href="{{ route('coupons.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to Coupons
            </a>
        </div>
    </div>

    <!-- Date Range Filter Card -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6 card-hover smooth-transition">
        <div class="flex items-center space-x-3 mb-4">
            <div class="w-8 h-8 bg-gradient-to-r from-blue-400 to-blue-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-filter text-white"></i>
            </div>
            <h2 class="text-lg font-semibold text-gray-900">Filters</h2>
        </div>
        <form method="GET" action="{{ route('coupons.analytics') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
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
                <div>
                    <label for="coupon_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-ticket-alt mr-1 text-gray-400"></i>Coupon
                    </label>
                    <select name="coupon_id" id="coupon_id" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="">All Coupons</option>
                        @foreach($coupons as $coupon)
                            <option value="{{ $coupon->id }}" {{ $couponId == $coupon->id ? 'selected' : '' }}>
                                {{ $coupon->code }} - {{ $coupon->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end space-x-2">
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-orange-500 hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                        <i class="fas fa-filter mr-2"></i> Filter
                    </button>
                    <a href="{{ route('coupons.analytics') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                        <i class="fas fa-times-circle mr-2"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Summary Statistics Cards -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-4 mb-6">
        <div class="bg-gradient-to-r from-blue-50 to-blue-100 rounded-xl shadow-lg p-6 border border-blue-200 card-hover smooth-transition">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-gray-600 flex items-center">
                    <i class="fas fa-ticket-alt mr-2 text-blue-500"></i>Total Coupons
                </div>
            </div>
            <div class="text-3xl font-bold text-blue-600">{{ $totalCoupons }}</div>
        </div>
        <div class="bg-gradient-to-r from-green-50 to-green-100 rounded-xl shadow-lg p-6 border border-green-200 card-hover smooth-transition">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-gray-600 flex items-center">
                    <i class="fas fa-check-circle mr-2 text-green-500"></i>Active Coupons
                </div>
            </div>
            <div class="text-3xl font-bold text-green-600">{{ $activeCoupons }}</div>
        </div>
        <div class="bg-gradient-to-r from-red-50 to-red-100 rounded-xl shadow-lg p-6 border border-red-200 card-hover smooth-transition">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-gray-600 flex items-center">
                    <i class="fas fa-times-circle mr-2 text-red-500"></i>Expired Coupons
                </div>
            </div>
            <div class="text-3xl font-bold text-red-600">{{ $expiredCoupons }}</div>
        </div>
        <div class="bg-gradient-to-r from-orange-50 to-orange-100 rounded-xl shadow-lg p-6 border border-orange-200 card-hover smooth-transition">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-gray-600 flex items-center">
                    <i class="fas fa-money-bill-wave mr-2 text-orange-500"></i>Total Discount Given
                </div>
            </div>
            <div class="text-3xl font-bold text-orange-600">{{ number_format($totalDiscountGiven, 0) }} <span class="text-lg">{{ $storeCurrency ?? 'BDT' }}</span></div>
        </div>
    </div>

    <!-- Additional Statistics Cards -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 mb-6">
        <div class="bg-gradient-to-r from-purple-50 to-purple-100 rounded-xl shadow-lg p-6 border border-purple-200 card-hover smooth-transition">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-gray-600 flex items-center">
                    <i class="fas fa-users mr-2 text-purple-500"></i>Unique Customers Used
                </div>
            </div>
            <div class="text-3xl font-bold text-purple-600">{{ $uniqueCustomers }}</div>
        </div>
        <div class="bg-gradient-to-r from-indigo-50 to-indigo-100 rounded-xl shadow-lg p-6 border border-indigo-200 card-hover smooth-transition">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-gray-600 flex items-center">
                    <i class="fas fa-shopping-cart mr-2 text-indigo-500"></i>Total Orders with Coupons
                </div>
            </div>
            <div class="text-3xl font-bold text-indigo-600">{{ $usageByDate->sum('count') }}</div>
        </div>
    </div>

    <!-- Top Performing Coupons Card -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden card-hover smooth-transition">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-gradient-to-r from-yellow-400 to-yellow-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-trophy text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Top Performing Coupons</h2>
                    <p class="text-sm text-gray-500">Best performing coupons by usage count</p>
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-medal mr-1"></i>Rank
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-barcode mr-1"></i>Coupon Code
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-chart-line mr-1"></i>Usage Count
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-money-bill-wave mr-1"></i>Total Discount
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-dollar-sign mr-1"></i>Total Revenue
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-percent mr-1"></i>Avg Discount
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-cog mr-1"></i>Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($topCoupons as $index => $topCoupon)
                    @php
                        $coupon = $topCoupon->coupon_id ? \App\Modules\Sales\Models\Coupon::find($topCoupon->coupon_id) : null;
                    @endphp
                    <tr class="hover:bg-gray-50 smooth-transition">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center justify-center w-10 h-10 rounded-full text-sm font-bold
                                @if($index === 0) bg-gradient-to-r from-yellow-400 to-yellow-500 text-white shadow-lg
                                @elseif($index === 1) bg-gradient-to-r from-gray-300 to-gray-400 text-white shadow-md
                                @elseif($index === 2) bg-gradient-to-r from-orange-400 to-orange-500 text-white shadow-md
                                @else bg-blue-100 text-blue-800
                                @endif">
                                @if($index === 0)
                                    <i class="fas fa-trophy"></i>
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900 font-mono">{{ $topCoupon->coupon_code }}</div>
                            @if($coupon)
                                <div class="text-xs text-gray-500 mt-1">{{ $coupon->name }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-semibold text-gray-900">{{ number_format($topCoupon->usage_count) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-bold text-red-600">{{ number_format($topCoupon->total_discount, 2) }} <span class="text-xs">{{ $storeCurrency ?? 'BDT' }}</span></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-semibold text-gray-900">{{ number_format($topCoupon->total_revenue, 2) }} <span class="text-xs">{{ $storeCurrency ?? 'BDT' }}</span></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-600">{{ number_format($topCoupon->total_discount / ($topCoupon->usage_count ?: 1), 2) }} <span class="text-xs">{{ $storeCurrency ?? 'BDT' }}</span></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            @if($topCoupon->coupon_id)
                                <a href="{{ route('coupons.usage-details', $topCoupon->coupon_id) }}" class="text-orange-600 hover:text-orange-900" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <svg class="w-16 h-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                                <p class="text-lg font-medium text-gray-900">No coupon usage found</p>
                                <p class="text-sm text-gray-500 mt-1">No coupons have been used in the selected date range</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Usage Chart Data -->
    @if($usageByDate->count() > 0)
    <div class="mt-6 bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
        <div class="flex items-center space-x-3 mb-6">
            <div class="w-10 h-10 bg-gradient-to-r from-green-400 to-green-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-chart-line text-white"></i>
            </div>
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Daily Usage Trend</h2>
                <p class="text-sm text-gray-500">Coupon usage over time</p>
            </div>
        </div>
        <div class="text-sm text-gray-500">
            <p class="mb-4">Chart visualization available - Data prepared for React chart implementation</p>
            <div class="bg-gray-50 rounded-lg p-4 max-h-64 overflow-y-auto">
                <pre class="text-xs text-gray-700">{{ json_encode($usageByDate->map(fn($item) => ['date' => $item->date, 'count' => $item->count, 'discount' => $item->discount]), JSON_PRETTY_PRINT) }}</pre>
            </div>
        </div>
    </div>
    @endif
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
