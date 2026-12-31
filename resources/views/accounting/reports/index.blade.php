@extends('layouts.app')

@section('title', 'Accounting Reports')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Accounting Reports</h1>
        <p class="text-sm text-gray-600 mt-1">Financial reports and statements</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <!-- Ledger Statement -->
        <div class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-file-alt text-blue-600 text-xl"></i>
                </div>
                <a href="{{ route('accounting.reports.ledger-statement') }}" class="text-blue-600 hover:text-blue-700">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Ledger Statement</h3>
            <p class="text-sm text-gray-600 mb-4">View detailed transaction history for any ledger account</p>
            <a href="{{ route('accounting.reports.ledger-statement') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">
                View Report
            </a>
        </div>

        <!-- Trial Balance -->
        <div class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-balance-scale text-green-600 text-xl"></i>
                </div>
                <a href="{{ route('accounting.reports.trial-balance') }}" class="text-green-600 hover:text-green-700">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Trial Balance</h3>
            <p class="text-sm text-gray-600 mb-4">Summary of all ledger account balances</p>
            <a href="{{ route('accounting.reports.trial-balance') }}" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm">
                View Report
            </a>
        </div>

        <!-- Income Statement -->
        <div class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-chart-line text-purple-600 text-xl"></i>
                </div>
                <a href="{{ route('accounting.reports.income-statement') }}" class="text-purple-600 hover:text-purple-700">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Income Statement</h3>
            <p class="text-sm text-gray-600 mb-4">Profit & Loss statement showing revenue and expenses</p>
            <a href="{{ route('accounting.reports.income-statement') }}" class="inline-flex items-center px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 text-sm">
                View Report
            </a>
        </div>

        <!-- Balance Sheet -->
        <div class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-file-contract text-orange-600 text-xl"></i>
                </div>
                <a href="{{ route('accounting.reports.balance-sheet') }}" class="text-orange-600 hover:text-orange-700">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Balance Sheet</h3>
            <p class="text-sm text-gray-600 mb-4">Assets, liabilities, and equity at a point in time</p>
            <a href="{{ route('accounting.reports.balance-sheet') }}" class="inline-flex items-center px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 text-sm">
                View Report
            </a>
        </div>

        <!-- Cash Flow -->
        <div class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-money-bill-wave text-yellow-600 text-xl"></i>
                </div>
                <a href="{{ route('accounting.reports.cash-flow') }}" class="text-yellow-600 hover:text-yellow-700">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Cash Flow Statement</h3>
            <p class="text-sm text-gray-600 mb-4">Cash inflows and outflows by activity type</p>
            <a href="{{ route('accounting.reports.cash-flow') }}" class="inline-flex items-center px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 text-sm">
                View Report
            </a>
        </div>

        <!-- Outstanding Report -->
        <div class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-red-600 text-xl"></i>
                </div>
                <a href="{{ route('accounting.reports.outstanding') }}" class="text-red-600 hover:text-red-700">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Outstanding Report</h3>
            <p class="text-sm text-gray-600 mb-4">Receivables and payables with ageing analysis</p>
            <a href="{{ route('accounting.reports.outstanding') }}" class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm">
                View Report
            </a>
        </div>
    </div>
</div>
@endsection






