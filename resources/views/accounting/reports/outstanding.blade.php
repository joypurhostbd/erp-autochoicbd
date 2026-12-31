@extends('layouts.app')

@section('title', 'Outstanding ' . ucfirst($type) . ' Ledger')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('accounting.reports.index') }}" class="hover:text-blue-600 font-medium">Accounting Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Outstanding {{ ucfirst($type) }}</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-file-invoice-dollar {{ $type === 'receivable' ? 'text-emerald-600' : 'text-rose-600' }} mr-3"></i>
                Outstanding {{ $type === 'receivable' ? 'Receivables (Customer Dues)' : 'Payables (Supplier Dues)' }}
            </h1>
            <p class="text-sm text-gray-600 mt-1">Detailed aging analysis and balances due as of {{ \Carbon\Carbon::parse($date)->format('F d, Y') }}.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = ['type' => $type, 'date' => $date];
            @endphp
            <a href="{{ route('accounting.reports.outstanding.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('accounting.reports.outstanding.export-pdf', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-gray-700 hover:bg-gray-800 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-print mr-2"></i>Print
            </button>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="mb-6 bg-white rounded-2xl shadow-sm border border-gray-100 p-2 flex flex-wrap gap-2">
        <a href="{{ route('accounting.reports.outstanding', ['type' => 'receivable', 'date' => $date]) }}"
           class="flex-1 min-w-[150px] py-2.5 px-4 rounded-xl text-center font-bold text-sm {{ $type === 'receivable' ? 'bg-gradient-to-r from-emerald-500 to-emerald-600 text-white shadow-md' : 'text-gray-600 hover:bg-gray-50' }} transition-all">
            <i class="fas fa-user-tag mr-2"></i> Customer Receivables
        </a>
        <a href="{{ route('accounting.reports.outstanding', ['type' => 'payable', 'date' => $date]) }}"
           class="flex-1 min-w-[150px] py-2.5 px-4 rounded-xl text-center font-bold text-sm {{ $type === 'payable' ? 'bg-gradient-to-r from-rose-500 to-rose-600 text-white shadow-md' : 'text-gray-600 hover:bg-gray-50' }} transition-all">
            <i class="fas fa-truck mr-2"></i> Supplier Payables
        </a>
    </div>

    <!-- Filter Form -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('accounting.reports.outstanding') }}" class="flex flex-wrap items-center justify-between gap-4">
            <input type="hidden" name="type" value="{{ $type }}">
            <div class="flex items-center space-x-3">
                <label class="text-xs font-bold text-gray-700 uppercase tracking-wider">As of Date:</label>
                <input type="date" name="date" value="{{ $date }}" class="rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-semibold shadow-sm transition-all">
                    <i class="fas fa-filter mr-1.5"></i>Update
                </button>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 text-xs text-gray-600">
                <span class="font-bold uppercase tracking-wider text-gray-400 mr-1">Quick Dates:</span>
                <a href="{{ route('accounting.reports.outstanding', ['type' => $type, 'date' => now()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">Today</a>
                <a href="{{ route('accounting.reports.outstanding', ['type' => $type, 'date' => now()->subMonth()->endOfMonth()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">Last Month End</a>
            </div>
        </form>
    </div>

    <!-- Executive KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <!-- Total Outstanding -->
        <div class="bg-gradient-to-br {{ $type === 'receivable' ? 'from-emerald-600 to-teal-700' : 'from-rose-600 to-red-700' }} rounded-2xl p-5 text-white shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-white/80 mb-1">Total Outstanding {{ ucfirst($type) }}</p>
            <p class="text-2xl font-extrabold">{{ number_format($summary['total_outstanding'] ?? 0, 2) }} <span class="text-xs font-normal">{{ $currency ?? 'BDT' }}</span></p>
            <p class="text-xs text-white/80 mt-1 opacity-90">Across {{ $summary['total_entities'] ?? 0 }} accounts</p>
        </div>

        <!-- Current (0-30 Days) -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Current (0 - 30 Days)</p>
            <p class="text-2xl font-extrabold">{{ number_format($summary['total_current'] ?? 0, 2) }}</p>
            <p class="text-xs text-blue-100 mt-1 opacity-90">Healthy aging slab</p>
        </div>

        <!-- Overdue (31 - 90 Days) -->
        <div class="bg-gradient-to-br from-amber-600 to-orange-700 rounded-2xl p-5 text-white shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-100 mb-1">Overdue (31 - 90 Days)</p>
            <p class="text-2xl font-extrabold">{{ number_format($summary['total_30_90'] ?? 0, 2) }}</p>
            <p class="text-xs text-amber-100 mt-1 opacity-90">Follow-up required</p>
        </div>

        <!-- Critical (> 90 Days) -->
        <div class="bg-gradient-to-br from-purple-600 to-violet-700 rounded-2xl p-5 text-white shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-purple-100 mb-1">Critical (> 90 Days)</p>
            <p class="text-2xl font-extrabold">{{ number_format($summary['total_over90'] ?? 0, 2) }}</p>
            <p class="text-xs text-purple-100 mt-1 opacity-90">High default risk</p>
        </div>
    </div>

    <!-- Outstanding Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-lg font-bold text-gray-900">Outstanding Aging Ledger</h2>
            <div class="text-xs font-semibold text-gray-500">
                Total Entities: {{ count($subLedgers) }}
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Entity Name & Code</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Control Account</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-900 uppercase tracking-wider">Total Due</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-emerald-700 uppercase tracking-wider">0-30 Days</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-blue-700 uppercase tracking-wider">31-60 Days</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-amber-700 uppercase tracking-wider">61-90 Days</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-orange-700 uppercase tracking-wider">91-120 Days</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-rose-700 uppercase tracking-wider">Over 120 Days</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($subLedgers as $item)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-bold text-gray-900 text-sm">{{ $item->name }}</div>
                                <div class="text-xs text-gray-500 font-mono">{{ $item->code ?? 'N/A' }}</div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-gray-600">
                                <span class="px-2 py-0.5 bg-gray-100 rounded text-gray-700">{{ $item->account_name }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-extrabold text-gray-900">
                                {{ number_format($item->current_balance, 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-semibold text-emerald-600">
                                {{ $item->ageing['current'] > 0 ? number_format($item->ageing['current'], 2) : '-' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-semibold text-blue-600">
                                {{ $item->ageing['days30'] > 0 ? number_format($item->ageing['days30'], 2) : '-' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-semibold text-amber-600">
                                {{ $item->ageing['days60'] > 0 ? number_format($item->ageing['days60'], 2) : '-' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-semibold text-orange-600">
                                {{ $item->ageing['days90'] > 0 ? number_format($item->ageing['days90'], 2) : '-' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-bold text-rose-600">
                                {{ $item->ageing['over90'] > 0 ? number_format($item->ageing['over90'], 2) : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <div class="w-16 h-16 mx-auto mb-3 bg-emerald-50 rounded-full flex items-center justify-center text-emerald-500">
                                    <i class="fas fa-check-circle text-2xl"></i>
                                </div>
                                <p class="text-base font-semibold text-gray-700">Zero Outstanding {{ ucfirst($type) }} Dues</p>
                                <p class="text-xs text-gray-500 mt-1">All accounts are settled up to date.</p>
                            </td>
                        </tr>
                    @endforelse
                    @if(count($subLedgers) > 0)
                        <tr class="bg-slate-100 font-bold border-t-2 border-slate-300">
                            <td colspan="2" class="px-5 py-4 text-right text-sm text-gray-900 uppercase">Total Outstanding:</td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-base font-extrabold text-gray-900">{{ number_format($summary['total_outstanding'] ?? 0, 2) }}</td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-emerald-700">{{ number_format($summary['total_current'] ?? 0, 2) }}</td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-blue-700">{{ number_format(collect($subLedgers)->sum('ageing.days30'), 2) }}</td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-amber-700">{{ number_format(collect($subLedgers)->sum('ageing.days60'), 2) }}</td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-orange-700">{{ number_format(collect($subLedgers)->sum('ageing.days90'), 2) }}</td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-rose-700">{{ number_format($summary['total_over90'] ?? 0, 2) }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
