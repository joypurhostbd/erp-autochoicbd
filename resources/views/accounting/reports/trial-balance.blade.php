@extends('layouts.app')

@section('title', 'Trial Balance Audit')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('accounting.reports.index') }}" class="hover:text-blue-600 font-medium">Accounting Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Trial Balance</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-balance-scale text-blue-600 mr-3"></i>
                Trial Balance
            </h1>
            <p class="text-sm text-gray-600 mt-1">Verification statement ensuring Total Debits equal Total Credits across all active ledger accounts.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = ['date' => $date];
            @endphp
            <a href="{{ route('accounting.reports.trial-balance.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('accounting.reports.trial-balance.export-pdf', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-gray-700 hover:bg-gray-800 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-print mr-2"></i>Print
            </button>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('accounting.reports.trial-balance') }}" class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center space-x-3">
                <label class="text-xs font-bold text-gray-700 uppercase tracking-wider">As of Date:</label>
                <input type="date" name="date" value="{{ $date }}" class="rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-semibold shadow-sm transition-all">
                    <i class="fas fa-filter mr-1.5"></i>Update Date
                </button>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 text-xs text-gray-600">
                <span class="font-bold uppercase tracking-wider text-gray-400 mr-1">Quick Dates:</span>
                <a href="{{ route('accounting.reports.trial-balance', ['date' => now()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">Today</a>
                <a href="{{ route('accounting.reports.trial-balance', ['date' => now()->subMonth()->endOfMonth()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">Last Month End</a>
                <a href="{{ route('accounting.reports.trial-balance', ['date' => now()->endOfYear()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">Year End</a>
            </div>
        </form>
    </div>

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
        <!-- Total Debit -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Total Debit Balance</p>
                    <p class="text-2xl font-extrabold">{{ number_format($totalDebit, 2) }} <span class="text-xs font-normal">{{ $currency ?? 'BDT' }}</span></p>
                    <p class="text-xs text-blue-100 mt-1 opacity-90">All Debit Balances</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-plus-circle text-2xl text-blue-100"></i>
                </div>
            </div>
        </div>

        <!-- Total Credit -->
        <div class="bg-gradient-to-br from-purple-600 to-violet-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-purple-100 mb-1">Total Credit Balance</p>
                    <p class="text-2xl font-extrabold">{{ number_format($totalCredit, 2) }} <span class="text-xs font-normal">{{ $currency ?? 'BDT' }}</span></p>
                    <p class="text-xs text-purple-100 mt-1 opacity-90">All Credit Balances</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-minus-circle text-2xl text-purple-100"></i>
                </div>
            </div>
        </div>

        <!-- Balance Status / Difference -->
        @if($difference < 0.01)
            <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Trial Balance Status</p>
                        <p class="text-2xl font-extrabold flex items-center">
                            <i class="fas fa-check-circle mr-2 text-emerald-300"></i> BALANCED
                        </p>
                        <p class="text-xs text-emerald-100 mt-1 opacity-90">Debits match Credits 100%</p>
                    </div>
                    <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-shield-alt text-2xl text-emerald-100"></i>
                    </div>
                </div>
            </div>
        @else
            <div class="bg-gradient-to-br from-rose-600 to-red-700 rounded-2xl p-5 text-white shadow-md animate-pulse">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-rose-100 mb-1">Unbalanced Difference</p>
                        <p class="text-2xl font-extrabold">{{ number_format($difference, 2) }} <span class="text-xs font-normal">{{ $currency ?? 'BDT' }}</span></p>
                        <p class="text-xs text-rose-100 mt-1 opacity-90">Discrepancy requires audit</p>
                    </div>
                    <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-2xl text-rose-100"></i>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Trial Balance Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-lg font-bold text-gray-900">Trial Balance Ledger</h2>
            <div class="text-xs font-semibold text-gray-500">
                As of {{ \Carbon\Carbon::parse($date)->format('F d, Y') }}
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Account Code</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Account Name</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Account Group</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-blue-700 uppercase tracking-wider">Debit ({{ $currency ?? 'BDT' }})</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-purple-700 uppercase tracking-wider">Credit ({{ $currency ?? 'BDT' }})</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($accounts as $item)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs font-bold text-gray-600">
                                {{ $item['account']->code ?? 'N/A' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <a href="{{ route('accounting.reports.ledger-statement', ['ledger_account_id' => $item['account']->id]) }}" class="font-bold text-gray-900 text-sm hover:text-blue-600">
                                    {{ $item['account']->name }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-gray-600">
                                <span class="px-2 py-0.5 bg-gray-100 rounded text-gray-700">{{ $item['account_group_name'] ?? ucfirst($item['type']) }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-semibold text-blue-600">
                                {{ $item['debit'] > 0 ? number_format($item['debit'], 2) : '-' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-semibold text-purple-600">
                                {{ $item['credit'] > 0 ? number_format($item['credit'], 2) : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                No active ledger account balances found as of this date.
                            </td>
                        </tr>
                    @endforelse
                    <tr class="bg-slate-100 font-bold border-t-2 border-slate-300">
                        <td colspan="3" class="px-5 py-4 text-right text-sm text-gray-900 uppercase">Total Trial Balance:</td>
                        <td class="px-5 py-4 whitespace-nowrap text-right text-base text-blue-700">{{ number_format($totalDebit, 2) }}</td>
                        <td class="px-5 py-4 whitespace-nowrap text-right text-base text-purple-700">{{ number_format($totalCredit, 2) }}</td>
                    </tr>
                    @if($difference > 0.01)
                        <tr class="bg-rose-50 font-bold text-rose-700">
                            <td colspan="3" class="px-5 py-3.5 text-right text-sm">Discrepancy / Out of Balance:</td>
                            <td colspan="2" class="px-5 py-3.5 text-center text-sm font-extrabold">{{ number_format($difference, 2) }} {{ $currency ?? 'BDT' }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
