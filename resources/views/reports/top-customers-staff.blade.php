@extends('layouts.app')

@section('title', 'Top Customers & Staff Performance')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-rose-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Top Customers & Staff</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-trophy text-rose-500 mr-3"></i>
                Top Customers & Sales Staff Performance
            </h1>
            <p class="text-sm text-gray-600 mt-1">Rankings by revenue, order frequency, and average ticket size.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('reports.top-customers-staff.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('reports.top-customers-staff.export-pdf', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-gray-700 hover:bg-gray-800 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-print mr-2"></i>Print
            </button>
        </div>
    </div>

    <!-- Executive KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <!-- Top Customer -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Top Customer (Spend)</p>
            <p class="text-xl font-extrabold truncate">{{ $summary['top_customer_name'] ?? 'N/A' }}</p>
            <p class="text-xs text-blue-100 mt-1 opacity-90">{{ number_format($summary['top_customer_spend'] ?? 0, 2) }} {{ $currency }} spend</p>
        </div>

        <!-- Top Sales Staff -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Top Sales Staff (Revenue)</p>
            <p class="text-xl font-extrabold truncate">{{ $summary['top_staff_name'] ?? 'N/A' }}</p>
            <p class="text-xs text-emerald-100 mt-1 opacity-90">{{ number_format($summary['top_staff_revenue'] ?? 0, 2) }} {{ $currency }} revenue</p>
        </div>

        <!-- Total Revenue -->
        <div class="bg-gradient-to-br from-purple-600 to-violet-700 rounded-2xl p-5 text-white shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-purple-100 mb-1">Total Client Revenue</p>
            <p class="text-2xl font-extrabold">{{ number_format($summary['total_customer_revenue'] ?? 0, 2) }} <span class="text-xs font-normal">{{ $currency }}</span></p>
            <p class="text-xs text-purple-100 mt-1 opacity-90">{{ number_format($summary['total_orders'] ?? 0) }} total orders</p>
        </div>

        <!-- Average Order Value -->
        <div class="bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl p-5 text-white shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-100 mb-1">Average Order Value (AOV)</p>
            <p class="text-2xl font-extrabold">{{ number_format($summary['avg_order_value'] ?? 0, 2) }} <span class="text-xs font-normal">{{ $currency }}</span></p>
            <p class="text-xs text-amber-100 mt-1 opacity-90">Per customer order</p>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('reports.top-customers-staff') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <!-- Period -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Time Period</label>
                    <select name="period" id="period" onchange="toggleCustomDates(this.value)" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                        <option value="daily" {{ $period === 'daily' ? 'selected' : '' }}>Daily (Today)</option>
                        <option value="weekly" {{ $period === 'weekly' ? 'selected' : '' }}>This Week</option>
                        <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>This Month</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                    </select>
                </div>

                <!-- Date From -->
                <div id="dateFromContainer" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">From Date</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                </div>

                <!-- Date To -->
                <div id="dateToContainer" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">To Date</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                </div>

                <!-- Search Customers -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Search Customer</label>
                    <input type="text" name="customer_search" value="{{ request('customer_search') }}" placeholder="Name, email, phone..."
                        class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                </div>
            </div>

            <!-- Submit -->
            <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                <div class="text-xs text-gray-500">
                    Period: <strong>{{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }}</strong> to <strong>{{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}</strong>
                </div>
                <div class="flex items-center space-x-2">
                    <a href="{{ route('reports.top-customers-staff') }}" class="px-4 py-2 border border-gray-300 rounded-xl text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">Reset</a>
                    <button type="submit" class="px-6 py-2 bg-rose-600 text-white rounded-xl hover:bg-rose-700 text-sm font-semibold shadow-sm">
                        <i class="fas fa-filter mr-1.5"></i>Apply Filters
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Dual Rankings Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Top Customers -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-slate-50 flex items-center justify-between">
                <h2 class="text-base font-bold text-gray-900 flex items-center">
                    <i class="fas fa-users text-blue-600 mr-2"></i> Top Customers Leaderboard
                </h2>
                <span class="text-xs font-semibold text-gray-500">{{ count($topCustomers) }} clients</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-slate-50/50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">#</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Customer</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase">Orders</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-blue-700 uppercase">Revenue ({{ $currency }})</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        @forelse($topCustomers as $rank => $c)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-extrabold {{ $rank === 0 ? 'bg-amber-100 text-amber-800' : ($rank === 1 ? 'bg-slate-200 text-slate-700' : ($rank === 2 ? 'bg-orange-100 text-orange-800' : 'text-gray-400')) }}">
                                    {{ $rank + 1 }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-gray-900">{{ $c->customer_name }}</div>
                                <div class="text-xs text-gray-500">{{ $c->phone ?: ($c->email ?: 'No contact') }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-right font-semibold text-gray-700">{{ number_format($c->total_orders) }}</td>
                            <td class="px-4 py-3.5 text-right font-extrabold text-blue-700">{{ number_format($c->total_revenue, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">No customer sales recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Sales Staff -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-slate-50 flex items-center justify-between">
                <h2 class="text-base font-bold text-gray-900 flex items-center">
                    <i class="fas fa-user-tie text-emerald-600 mr-2"></i> Sales Staff Leaderboard
                </h2>
                <span class="text-xs font-semibold text-gray-500">{{ count($staffPerformance) }} reps</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-slate-50/50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">#</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Staff Rep</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase">Orders</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-emerald-700 uppercase">Revenue ({{ $currency }})</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        @forelse($staffPerformance as $rank => $s)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-extrabold {{ $rank === 0 ? 'bg-amber-100 text-amber-800' : ($rank === 1 ? 'bg-slate-200 text-slate-700' : ($rank === 2 ? 'bg-orange-100 text-orange-800' : 'text-gray-400')) }}">
                                    {{ $rank + 1 }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-gray-900">{{ $s->staff_name }}</div>
                                <div class="text-xs text-gray-500">{{ $s->staff_email }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-right font-semibold text-gray-700">{{ number_format($s->total_orders) }}</td>
                            <td class="px-4 py-3.5 text-right font-extrabold text-emerald-700">{{ number_format($s->total_revenue, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">No staff sales attributed in period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function toggleCustomDates(val) {
    document.getElementById('dateFromContainer').style.display = val === 'custom' ? 'block' : 'none';
    document.getElementById('dateToContainer').style.display = val === 'custom' ? 'block' : 'none';
}
</script>
@endsection
