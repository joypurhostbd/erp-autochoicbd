@extends('layouts.app')

@section('title', 'Coupon Performance Report')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Coupon Performance Report</h1>
            <p class="text-sm text-gray-500 mt-1">Performance metrics and usage statistics for all coupons</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('coupons.analytics') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-chart-line mr-2"></i> Analytics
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
        <form method="GET" action="{{ route('coupons.performance') }}" class="space-y-4">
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
                        @foreach($allCoupons as $coupon)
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
                    <a href="{{ route('coupons.performance') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                        <i class="fas fa-times-circle mr-2"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Performance Table Card -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden card-hover smooth-transition">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-gradient-to-r from-green-400 to-green-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-chart-bar text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Coupon Performance</h2>
                    <p class="text-sm text-gray-500">Sorted by usage count (highest first)</p>
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-barcode mr-1"></i>Coupon
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-tag mr-1"></i>Type
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-chart-line mr-1"></i>Usage
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-users mr-1"></i>Usage Limit
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-percent mr-1"></i>Usage %
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-money-bill-wave mr-1"></i>Total Discount
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-dollar-sign mr-1"></i>Total Revenue
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-toggle-on mr-1"></i>Status
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-cog mr-1"></i>Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($coupons as $coupon)
                    @php
                        $usagePercentage = $coupon->usage_limit ? ($coupon->successful_usage / $coupon->usage_limit) * 100 : 0;
                        $totalDiscount = $coupon->total_discount_given ?? 0;
                        $totalRevenue = $coupon->total_revenue ?? 0;
                    @endphp
                    <tr class="hover:bg-gray-50 smooth-transition">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-mono font-semibold text-orange-600 bg-orange-50 px-2 py-1 rounded border border-orange-200 inline-block">
                                {{ $coupon->code }}
                            </div>
                            <div class="text-xs text-gray-500 mt-1">{{ $coupon->name }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                {{ $coupon->type === 'percentage' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                                <i class="fas {{ $coupon->type === 'percentage' ? 'fa-percent' : 'fa-money-bill' }} mr-1"></i>
                                {{ ucfirst($coupon->type) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-semibold text-gray-900">{{ number_format($coupon->successful_usage ?? 0) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-600">
                                {{ $coupon->usage_limit ? number_format($coupon->usage_limit) : 'Unlimited' }}
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            @if($coupon->usage_limit)
                                <div class="flex items-center justify-end">
                                    <div class="w-24 bg-gray-200 rounded-full h-2.5 mr-3 overflow-hidden">
                                        <div class="bg-gradient-to-r {{ $usagePercentage >= 100 ? 'from-red-500 to-red-600' : ($usagePercentage >= 80 ? 'from-orange-500 to-orange-600' : ($usagePercentage >= 50 ? 'from-yellow-500 to-yellow-600' : 'from-green-500 to-green-600')) }} h-2.5 rounded-full transition-all duration-300" 
                                             style="width: {{ min($usagePercentage, 100) }}%"></div>
                                    </div>
                                    <span class="text-xs font-semibold text-gray-700 min-w-[3rem] text-right">
                                        {{ number_format($usagePercentage, 1) }}%
                                    </span>
                                </div>
                                @if($usagePercentage >= 100)
                                    <div class="text-xs text-red-600 mt-1 text-right font-medium">
                                        <i class="fas fa-exclamation-triangle mr-1"></i>Limit Reached
                                    </div>
                                @elseif($usagePercentage >= 80)
                                    <div class="text-xs text-orange-600 mt-1 text-right">
                                        <i class="fas fa-exclamation-circle mr-1"></i>Near Limit
                                    </div>
                                @endif
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-bold text-red-600">{{ number_format($totalDiscount, 2) }} <span class="text-xs">{{ $storeCurrency ?? 'BDT' }}</span></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-semibold text-gray-900">{{ number_format($totalRevenue, 2) }} <span class="text-xs">{{ $storeCurrency ?? 'BDT' }}</span></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                {{ $coupon->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                <i class="fas {{ $coupon->is_active ? 'fa-check-circle' : 'fa-times-circle' }} mr-1"></i>
                                {{ $coupon->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex items-center justify-end space-x-2">
                                <a href="{{ route('coupons.show', $coupon->id) }}" class="text-blue-600 hover:text-blue-900" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('coupons.usage-details', $coupon->id) }}" class="text-orange-600 hover:text-orange-900" title="Usage Details">
                                    <i class="fas fa-chart-bar"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <svg class="w-16 h-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                                <p class="text-lg font-medium text-gray-900">No coupons found</p>
                                <p class="text-sm text-gray-500 mt-1">No coupons match the selected filters</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    @if($coupons->hasPages())
    <div class="mt-6">
        {{ $coupons->appends(request()->query())->links() }}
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
