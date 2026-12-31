@extends('layouts.app')

@section('title', 'Income & Profit Report')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Income & Profit Report</h1>
                <p class="text-sm text-gray-600 mt-1">Auto-generated from sales orders - Profit & Loss Analysis</p>
            </div>
            <div class="flex items-center space-x-3">
                @php
                    $currentParams = request()->all();
                @endphp
                <button onclick="printIncomeReport()" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 shadow-sm transition-all">
                    <i class="fas fa-print mr-2"></i>Print
                </button>
                <a href="{{ route('income.export', $currentParams) }}" target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 shadow-sm transition-all">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
            </div>
        </div>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3 text-green-500"></i>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').remove()" class="text-green-600 hover:text-green-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
        <form method="GET" action="{{ route('income.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" 
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm"
                    placeholder="Order #, Customer...">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" 
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" 
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Warehouse</label>
                <select name="warehouse_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm">
                    <option value="">All Warehouses</option>
                    @foreach($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                            {{ $warehouse->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Customer</label>
                <select name="customer_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm">
                    <option value="">All Customers</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                            {{ $customer->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            
            <div class="md:col-span-5 flex items-center justify-end space-x-2">
                <a href="{{ route('income.index') }}" class="px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    Reset
                </a>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 text-sm font-medium">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Profit & Loss Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <!-- Revenue -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-green-100 mb-1">Total Revenue</p>
                    @if($pinVerified ?? false)
                        <p class="text-3xl font-bold" data-stat="period_revenue">{{ number_format($stats['period_revenue'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-green-100 mt-1" data-stat="period_orders">{{ $stats['period_orders'] }} orders</p>
                    @else
                        <p class="text-3xl font-bold relative" data-stat="period_revenue">
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-2 text-green-100 hover:text-white text-xs underline" title="Enter PIN to view">
                                <i class="fas fa-lock"></i>
                            </button>
                        </p>
                        <p class="text-xs text-green-100 mt-1" data-stat="period_orders">
                            <span class="blur-sm select-none">** orders</span>
                        </p>
                    @endif
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4 backdrop-blur-sm">
                    <i class="fas fa-money-bill-wave text-2xl"></i>
                </div>
            </div>
        </div>
        
        <!-- Gross Profit -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-blue-100 mb-1">Gross Profit</p>
                    @if($pinVerified ?? false)
                        <p class="text-3xl font-bold" data-stat="period_profit">{{ number_format($stats['period_profit'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-blue-100 mt-1" data-stat="period_profit_margin">{{ number_format($stats['period_profit_margin'], 1) }}% margin</p>
                    @else
                        <p class="text-3xl font-bold relative" data-stat="period_profit">
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-2 text-blue-100 hover:text-white text-xs underline" title="Enter PIN to view">
                                <i class="fas fa-lock"></i>
                            </button>
                        </p>
                        <p class="text-xs text-blue-100 mt-1" data-stat="period_profit_margin">
                            <span class="blur-sm select-none">**% margin</span>
                        </p>
                    @endif
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4 backdrop-blur-sm">
                    <i class="fas fa-chart-line text-2xl"></i>
                </div>
            </div>
        </div>
        
        <!-- Expenses -->
        <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-lg shadow-lg p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-red-100 mb-1">Expenses</p>
                    @if($pinVerified ?? false)
                        <p class="text-3xl font-bold" data-stat="period_expenses">{{ number_format($stats['period_expenses'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-red-100 mt-1">Period expenses</p>
                    @else
                        <p class="text-3xl font-bold relative" data-stat="period_expenses">
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-2 text-red-100 hover:text-white text-xs underline" title="Enter PIN to view">
                                <i class="fas fa-lock"></i>
                            </button>
                        </p>
                        <p class="text-xs text-red-100 mt-1">
                            <span class="blur-sm select-none">Period expenses</span>
                        </p>
                    @endif
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4 backdrop-blur-sm">
                    <i class="fas fa-arrow-down text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Payment Differences -->
        <div class="bg-gradient-to-br from-amber-500 to-amber-600 rounded-lg shadow-lg p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-amber-100 mb-1">Payment Differences</p>
                    @if($pinVerified ?? false)
                        <p class="text-3xl font-bold" data-stat="period_payment_diff">{{ number_format($stats['period_payment_diff'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-amber-100 mt-1">Settlement shortfalls</p>
                    @else
                        <p class="text-3xl font-bold relative" data-stat="period_payment_diff">
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-2 text-amber-100 hover:text-white text-xs underline" title="Enter PIN to view">
                                <i class="fas fa-lock"></i>
                            </button>
                        </p>
                        <p class="text-xs text-amber-100 mt-1">
                            <span class="blur-sm select-none">Settlement shortfalls</span>
                        </p>
                    @endif
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4 backdrop-blur-sm">
                    <i class="fas fa-hand-holding-usd text-2xl"></i>
                </div>
            </div>
        </div>
        
        <!-- Net Profit/Loss -->
        <div class="bg-gradient-to-br {{ $stats['period_net_profit'] >= 0 ? 'from-green-500 to-green-600' : 'from-red-500 to-red-600' }} rounded-lg shadow-lg p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium {{ $stats['period_net_profit'] >= 0 ? 'text-green-100' : 'text-red-100' }} mb-1">Net {{ $stats['period_net_profit'] >= 0 ? 'Profit' : 'Loss' }}</p>
                    @if($pinVerified ?? false)
                        <p class="text-3xl font-bold" data-stat="period_net_profit">{{ number_format($stats['period_net_profit'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs {{ $stats['period_net_profit'] >= 0 ? 'text-green-100' : 'text-red-100' }} mt-1" data-stat="period_net_profit_margin">{{ number_format($stats['period_net_profit_margin'], 1) }}% margin</p>
                    @else
                        <p class="text-3xl font-bold relative" data-stat="period_net_profit">
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-2 {{ $stats['period_net_profit'] >= 0 ? 'text-green-100' : 'text-red-100' }} hover:text-white text-xs underline" title="Enter PIN to view">
                                <i class="fas fa-lock"></i>
                            </button>
                        </p>
                        <p class="text-xs {{ $stats['period_net_profit'] >= 0 ? 'text-green-100' : 'text-red-100' }} mt-1" data-stat="period_net_profit_margin">
                            <span class="blur-sm select-none">**% margin</span>
                        </p>
                    @endif
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4 backdrop-blur-sm">
                    <i class="fas fa-{{ $stats['period_net_profit'] >= 0 ? 'chart-pie' : 'exclamation-triangle' }} text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats Row -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-600">Today Revenue</p>
                    @if($pinVerified ?? false)
                        <p class="text-xl font-bold text-gray-900 mt-1" data-stat="today_revenue">{{ number_format($stats['today_revenue'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-gray-500 mt-1" data-stat="today_orders">{{ $stats['today_orders'] }} orders</p>
                    @else
                        <p class="text-xl font-bold text-gray-900 mt-1 relative" data-stat="today_revenue">
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                <i class="fas fa-lock"></i>
                            </button>
                        </p>
                        <p class="text-xs text-gray-500 mt-1" data-stat="today_orders">
                            <span class="blur-sm select-none">** orders</span>
                        </p>
                    @endif
                </div>
                <i class="fas fa-calendar-day text-green-500 text-xl"></i>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-600">This Month</p>
                    @if($pinVerified ?? false)
                        <p class="text-xl font-bold text-gray-900 mt-1" data-stat="this_month_revenue">{{ number_format($stats['this_month_revenue'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-gray-500 mt-1" data-stat="this_month_orders">{{ $stats['this_month_orders'] }} orders</p>
                    @else
                        <p class="text-xl font-bold text-gray-900 mt-1 relative" data-stat="this_month_revenue">
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                <i class="fas fa-lock"></i>
                            </button>
                        </p>
                        <p class="text-xs text-gray-500 mt-1" data-stat="this_month_orders">
                            <span class="blur-sm select-none">** orders</span>
                        </p>
                    @endif
                </div>
                <i class="fas fa-calendar-alt text-blue-500 text-xl"></i>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-purple-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-600">All Time Revenue</p>
                    @if($pinVerified ?? false)
                        <p class="text-xl font-bold text-gray-900 mt-1" data-stat="all_time_revenue">{{ number_format($stats['all_time_revenue'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-gray-500 mt-1" data-stat="all_time_orders">{{ $stats['all_time_orders'] }} orders</p>
                    @else
                        <p class="text-xl font-bold text-gray-900 mt-1 relative" data-stat="all_time_revenue">
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                <i class="fas fa-lock"></i>
                            </button>
                        </p>
                        <p class="text-xs text-gray-500 mt-1" data-stat="all_time_orders">
                            <span class="blur-sm select-none">** orders</span>
                        </p>
                    @endif
                </div>
                <i class="fas fa-chart-bar text-purple-500 text-xl"></i>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-indigo-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-600">All Time Net Profit</p>
                    @if($pinVerified ?? false)
                        <p class="text-xl font-bold {{ $stats['all_time_net_profit'] >= 0 ? 'text-green-600' : 'text-red-600' }} mt-1" data-stat="all_time_net_profit">{{ number_format($stats['all_time_net_profit'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-gray-500 mt-1">After expenses</p>
                    @else
                        <p class="text-xl font-bold text-gray-900 mt-1 relative" data-stat="all_time_net_profit">
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                <i class="fas fa-lock"></i>
                            </button>
                        </p>
                        <p class="text-xs text-gray-500 mt-1">
                            <span class="blur-sm select-none">After expenses</span>
                        </p>
                    @endif
                </div>
                <i class="fas fa-percentage text-indigo-500 text-xl"></i>
            </div>
        </div>
    </div>

    <!-- Profit & Loss Breakdown -->
    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
        <h2 class="text-xl font-bold text-gray-900 mb-4">Profit & Loss Breakdown (Selected Period)</h2>
        <div class="space-y-3">
            <div class="flex items-center justify-between py-2 border-b border-gray-200">
                <span class="text-gray-700 font-medium">Total Revenue (Sales)</span>
                @if($pinVerified ?? false)
                    <span class="text-gray-900 font-bold" data-stat="period_revenue">{{ number_format($stats['period_revenue'], 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                @else
                    <span class="text-gray-900 font-bold relative" data-stat="period_revenue">
                        <span class="blur-sm select-none">******</span>
                        <button type="button" onclick="showPinModal()" class="ml-2 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                            <i class="fas fa-lock"></i>
                        </button>
                    </span>
                @endif
            </div>
            <div class="flex items-center justify-between py-2 border-b border-gray-200">
                <span class="text-gray-700 font-medium">Cost of Goods Sold (COGS)</span>
                @if($pinVerified ?? false)
                    <span class="text-red-600 font-bold" data-stat="period_cogs">-{{ number_format($stats['period_cogs'], 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                @else
                    <span class="text-red-600 font-bold relative" data-stat="period_cogs">
                        <span class="blur-sm select-none">-******</span>
                        <button type="button" onclick="showPinModal()" class="ml-2 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                            <i class="fas fa-lock"></i>
                        </button>
                    </span>
                @endif
            </div>
            <div class="flex items-center justify-between py-2 border-b-2 border-gray-300">
                <span class="text-gray-900 font-semibold">Gross Profit</span>
                @if($pinVerified ?? false)
                    <span class="text-blue-600 font-bold text-lg" data-stat="period_profit">{{ number_format($stats['period_profit'], 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                @else
                    <span class="text-blue-600 font-bold text-lg relative" data-stat="period_profit">
                        <span class="blur-sm select-none">******</span>
                        <button type="button" onclick="showPinModal()" class="ml-2 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                            <i class="fas fa-lock"></i>
                        </button>
                    </span>
                @endif
            </div>
            <div class="flex items-center justify-between py-2 border-b border-gray-200">
                <span class="text-gray-700 font-medium">Operating Expenses</span>
                @if($pinVerified ?? false)
                    <span class="text-red-600 font-bold" data-stat="period_expenses">-{{ number_format($stats['period_expenses'], 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                @else
                    <span class="text-red-600 font-bold relative" data-stat="period_expenses">
                        <span class="blur-sm select-none">-******</span>
                        <button type="button" onclick="showPinModal()" class="ml-2 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                            <i class="fas fa-lock"></i>
                        </button>
                    </span>
                @endif
            </div>
            <div class="flex items-center justify-between py-2 border-b border-gray-200">
                <span class="text-gray-700 font-medium">Payment Differences (Settlements)</span>
                @if($pinVerified ?? false)
                    <span class="text-amber-600 font-bold" data-stat="period_payment_diff">-{{ number_format($stats['period_payment_diff'], 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                @else
                    <span class="text-amber-600 font-bold relative" data-stat="period_payment_diff">
                        <span class="blur-sm select-none">-******</span>
                        <button type="button" onclick="showPinModal()" class="ml-2 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                            <i class="fas fa-lock"></i>
                        </button>
                    </span>
                @endif
            </div>
            <div class="flex items-center justify-between py-2 bg-gray-50 rounded-lg px-4">
                <span class="text-gray-900 font-bold text-lg">Net {{ $stats['period_net_profit'] >= 0 ? 'Profit' : 'Loss' }}</span>
                @if($pinVerified ?? false)
                    <span class="text-{{ $stats['period_net_profit'] >= 0 ? 'green' : 'red' }}-600 font-bold text-xl" data-stat="period_net_profit">{{ number_format($stats['period_net_profit'], 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                @else
                    <span class="text-gray-600 font-bold text-xl relative" data-stat="period_net_profit">
                        <span class="blur-sm select-none">******</span>
                        <button type="button" onclick="showPinModal()" class="ml-2 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                            <i class="fas fa-lock"></i>
                        </button>
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- Capital Amounts Section -->
    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold text-gray-900">Capital Amounts (Investments)</h2>
            <i class="fas fa-coins text-purple-500 text-xl"></i>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-purple-50 rounded-lg p-4 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-gray-600">Period Capital</p>
                        @if($pinVerified ?? false)
                            <p class="text-xl font-bold text-gray-900 mt-1" data-stat="period_capital_amounts">{{ number_format($stats['period_capital_amounts'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        @else
                            <p class="text-xl font-bold text-gray-900 mt-1 relative" data-stat="period_capital_amounts">
                                <span class="blur-sm select-none">******</span>
                                <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                    <i class="fas fa-lock"></i>
                                </button>
                            </p>
                        @endif
                    </div>
                    <i class="fas fa-calendar-check text-purple-500 text-xl"></i>
                </div>
            </div>
            <div class="bg-purple-50 rounded-lg p-4 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-gray-600">This Month</p>
                        @if($pinVerified ?? false)
                            <p class="text-xl font-bold text-gray-900 mt-1" data-stat="this_month_capital_amounts">{{ number_format($stats['this_month_capital_amounts'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        @else
                            <p class="text-xl font-bold text-gray-900 mt-1 relative" data-stat="this_month_capital_amounts">
                                <span class="blur-sm select-none">******</span>
                                <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                    <i class="fas fa-lock"></i>
                                </button>
                            </p>
                        @endif
                    </div>
                    <i class="fas fa-calendar-alt text-purple-500 text-xl"></i>
                </div>
            </div>
            <div class="bg-purple-50 rounded-lg p-4 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-gray-600">Today</p>
                        @if($pinVerified ?? false)
                            <p class="text-xl font-bold text-gray-900 mt-1" data-stat="today_capital_amounts">{{ number_format($stats['today_capital_amounts'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        @else
                            <p class="text-xl font-bold text-gray-900 mt-1 relative" data-stat="today_capital_amounts">
                                <span class="blur-sm select-none">******</span>
                                <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                    <i class="fas fa-lock"></i>
                                </button>
                            </p>
                        @endif
                    </div>
                    <i class="fas fa-calendar-day text-purple-500 text-xl"></i>
                </div>
            </div>
            <div class="bg-purple-50 rounded-lg p-4 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-gray-600">All Time Capital</p>
                        @if($pinVerified ?? false)
                            <p class="text-xl font-bold text-gray-900 mt-1" data-stat="all_time_capital_amounts">{{ number_format($stats['all_time_capital_amounts'], 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        @else
                            <p class="text-xl font-bold text-gray-900 mt-1 relative" data-stat="all_time_capital_amounts">
                                <span class="blur-sm select-none">******</span>
                                <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                    <i class="fas fa-lock"></i>
                                </button>
                            </p>
                        @endif
                    </div>
                    <i class="fas fa-chart-line text-purple-500 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Insights Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Top Warehouses -->
        <div class="bg-white rounded-lg shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Top Performing Warehouses</h3>
                <i class="fas fa-warehouse text-green-500"></i>
            </div>
            @if($stats['top_warehouses']->count() > 0)
                <div class="space-y-3">
                    @foreach($stats['top_warehouses'] as $warehouse)
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-900">{{ $warehouse->name }}</p>
                                <p class="text-xs text-gray-500">{{ $warehouse->orders }} orders</p>
                            </div>
                            <div class="text-right">
                                @if($pinVerified ?? false)
                                    <p class="text-sm font-bold text-green-600">{{ number_format($warehouse->revenue, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                                @else
                                    <p class="text-sm font-bold text-green-600 relative">
                                        <span class="blur-sm select-none">******</span>
                                        <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                            <i class="fas fa-lock"></i>
                                        </button>
                                    </p>
                                @endif
                            </div>
                        </div>
                        @if(!$loop->last)
                            <div class="border-t border-gray-200"></div>
                        @endif
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500 text-center py-4">No warehouse data available</p>
            @endif
        </div>

        <!-- Top Customers -->
        <div class="bg-white rounded-lg shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Top Customers</h3>
                <i class="fas fa-users text-blue-500"></i>
            </div>
            @if($stats['top_customers']->count() > 0)
                <div class="space-y-3">
                    @foreach($stats['top_customers'] as $customer)
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-900">{{ $customer->name }}</p>
                                <p class="text-xs text-gray-500">{{ $customer->orders }} orders</p>
                            </div>
                            <div class="text-right">
                                @if($pinVerified ?? false)
                                    <p class="text-sm font-bold text-blue-600">{{ number_format($customer->revenue, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                                @else
                                    <p class="text-sm font-bold text-blue-600 relative">
                                        <span class="blur-sm select-none">******</span>
                                        <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                            <i class="fas fa-lock"></i>
                                        </button>
                                    </p>
                                @endif
                            </div>
                        </div>
                        @if(!$loop->last)
                            <div class="border-t border-gray-200"></div>
                        @endif
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500 text-center py-4">No customer data available</p>
            @endif
        </div>
    </div>

    <!-- Sales Orders Table -->
    <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Sales Orders (Income Source)</h2>
                    <p class="text-sm text-gray-600 mt-1">Completed sales orders generating revenue</p>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order #</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Warehouse</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Revenue</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">COGS</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Profit</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($salesOrders as $order)
                        @php
                            $orderRealized = \App\Modules\Sales\Services\SalesRevenueService::realizedAmountsForOrder($order);
                            $orderRevenue = $orderRealized['gross_revenue'];
                            $orderCOGS = $orderRealized['cogs'];
                            $orderProfit = $orderRealized['profit'];
                            $orderProfitMargin = $orderRealized['margin'];
                            $orderCollected = $orderRealized['collected_revenue'];
                            $orderSettlement = (float) ($order->payments ? $order->payments->where('status', 'completed')->sum('settlement_adjustment') : 0);
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="{{ route('sales-orders.show', $order->id) }}" class="text-sm font-medium text-green-600 hover:text-green-900 font-mono">
                                    {{ $order->order_number }}
                                </a>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $order->customer->name ?? 'Walk-in' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-500">{{ $order->warehouse->name ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-500">{{ $order->order_date->format('Y-m-d') }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($pinVerified ?? false)
                                    <div class="text-sm font-semibold text-gray-900">{{ number_format($orderRevenue, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                                    @if($orderCollected < $orderRevenue)
                                        <div class="text-xs text-gray-500">Collected: {{ number_format($orderCollected, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                                    @endif
                                    @if($orderSettlement > 0)
                                        <div class="mt-0.5">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800" title="Settlement Adjustment / Shortfall">
                                                Settled (-{{ number_format($orderSettlement, 2) }} {{ $storeCurrency ?? 'BDT' }})
                                            </span>
                                        </div>
                                    @endif
                                @else
                                    <div class="text-sm font-semibold text-gray-900 relative">
                                        <span class="blur-sm select-none">******</span>
                                        <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                            <i class="fas fa-lock"></i>
                                        </button>
                                    </div>
                                    @if($orderSettlement > 0)
                                        <div class="mt-0.5">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800" title="Settlement Adjustment / Shortfall">
                                                Settled
                                            </span>
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($pinVerified ?? false)
                                    <div class="text-sm font-semibold text-red-600">{{ number_format($orderCOGS, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                                @else
                                    <div class="text-sm font-semibold text-red-600 relative">
                                        <span class="blur-sm select-none">******</span>
                                        <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                            <i class="fas fa-lock"></i>
                                        </button>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($pinVerified ?? false)
                                    <div class="text-sm font-semibold {{ $orderProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                        {{ number_format($orderProfit, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                    </div>
                                    <div class="text-xs text-gray-500">{{ number_format($orderProfitMargin, 1) }}%</div>
                                @else
                                    <div class="text-sm font-semibold text-gray-600 relative">
                                        <span class="blur-sm select-none">******</span>
                                        <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs" title="Enter PIN to view">
                                            <i class="fas fa-lock"></i>
                                        </button>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        <span class="blur-sm select-none">**%</span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <a href="{{ route('sales-orders.show', $order->id) }}" class="text-blue-600 hover:text-blue-900" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center">
                                <div class="text-gray-500">
                                    <i class="fas fa-shopping-cart text-4xl mb-4"></i>
                                    <p class="text-lg font-medium">No sales orders found</p>
                                    <p class="text-sm mt-1">Try adjusting your filters or date range</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        @if($salesOrders->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $salesOrders->appends(request()->except('page'))->links() }}
            </div>
        @endif
    </div>
</div>

<!-- PIN Verification Modal -->
<div id="pinModal" style="display: none;" class="fixed inset-0 bg-gray-900 bg-opacity-50 z-[60] items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 border-2 border-gray-600">
        <div class="bg-orange-500 text-white px-4 py-3 rounded-t-lg flex items-center justify-between">
            <h3 class="text-lg font-bold">Enter Manager PIN</h3>
            <button onclick="closePinModal()" class="text-white hover:text-gray-200 transition-colors">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        <div class="p-6">
            <p class="text-sm text-gray-700 mb-4">Enter your manager PIN to view revenue and financial amounts on this page.</p>
            <form id="pinForm" onsubmit="verifyPin(event)">
                <div class="mb-4">
                    <label for="pinInput" class="block text-sm font-medium text-gray-700 mb-2">PIN</label>
                    <input type="password" id="pinInput" name="pin" maxlength="8" minlength="4" required
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                        placeholder="Enter 4-8 digit PIN"
                        autofocus>
                </div>
                <div id="pinError" class="mb-4 text-sm text-red-600 hidden"></div>
                <div class="flex space-x-3 justify-end">
                    <button type="button" onclick="closePinModal()" 
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="px-4 py-2 text-sm font-medium text-white bg-orange-600 border border-transparent rounded-md hover:bg-orange-700">
                        Verify
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const STORE_CURRENCY = @json($storeCurrency ?? 'BDT');
// Store stats data for unlocking after PIN verification
const incomeStats = @json($stats);
console.log('Income stats loaded:', incomeStats);
// Get sales orders with items relationship loaded
@php
    $salesOrdersArray = $salesOrders->map(function($order) {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'total_amount' => $order->total_amount,
            'paid_amount' => $order->paid_amount,
            'settlement_adjustment' => (float) ($order->payments ? $order->payments->where('status', 'completed')->sum('settlement_adjustment') : 0),
            'items' => $order->items->map(function($item) {
                return [
                    'id' => $item->id,
                    'unit_cost' => $item->unit_cost,
                    'quantity' => $item->quantity,
                ];
            })->toArray(),
        ];
    })->toArray();
@endphp
const salesOrdersData = @json($salesOrdersArray);
console.log('Sales orders data loaded:', salesOrdersData);

// Auto-lock: Synchronize with server PIN verification status
let pinVerified = {{ ($pinVerified ?? false) ? 'true' : 'false' }};
let autoLockTimer = null;

function showPinModal() {
    const pinModal = document.getElementById('pinModal');
    const pinInput = document.getElementById('pinInput');
    
    if (!pinModal) {
        console.error('PIN modal not found');
        return;
    }
    
    pinModal.style.display = 'flex';
    if (pinInput) {
        pinInput.focus();
    }
}

function closePinModal() {
    const pinModal = document.getElementById('pinModal');
    const pinForm = document.getElementById('pinForm');
    const pinError = document.getElementById('pinError');
    
    if (!pinModal) {
        console.error('PIN modal not found');
        return;
    }
    
    pinModal.style.display = 'none';
    if (pinForm) {
        pinForm.reset();
    }
    if (pinError) {
        pinError.classList.add('hidden');
        pinError.textContent = '';
    }
}

async function verifyPin(event) {
    event.preventDefault();
    
    const pin = document.getElementById('pinInput').value;
    const errorDiv = document.getElementById('pinError');
    
    if (!pin || pin.length < 4) {
        errorDiv.textContent = 'PIN must be at least 4 digits';
        errorDiv.classList.remove('hidden');
        return;
    }
    
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const response = await fetch('{{ route("income.verify-pin") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || ''
            },
            body: JSON.stringify({ pin: pin })
        });
        
        const result = await response.json();
        
        if (response.ok && result.success) {
            // PIN verified, unlock numbers without reloading page
            // This ensures auto-lock on next manual page reload (F5/refresh)
            pinVerified = true;
            console.log('PIN verified, unlocking numbers...');
            unlockAllFinancialNumbers();
            closePinModal();
            
            // Start auto-lock timer (15 seconds)
            startAutoLockTimer();
        } else {
            errorDiv.textContent = result.message || 'Invalid PIN';
            errorDiv.classList.remove('hidden');
            document.getElementById('pinInput').value = '';
            document.getElementById('pinInput').focus();
        }
    } catch (error) {
        console.error('PIN verification error:', error);
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.classList.remove('hidden');
    }
}

function unlockAllFinancialNumbers() {
    if (!incomeStats) {
        console.error('Income stats not available');
        alert('Error: Stats data not available');
        return;
    }
    
    const formatNumber = (num) => {
        return parseFloat(num || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    };
    
    console.log('Unlocking financial numbers with stats:', incomeStats);
    
    // Step 1: Handle all elements with data-stat attributes (main stats cards and breakdown)
    // Exclude Top Warehouses, Top Customers, and Sales Orders sections
    document.querySelectorAll('[data-stat]').forEach(element => {
        // Skip if this element is inside Top Warehouses, Top Customers, or Sales Orders sections
        const isInWarehousesSection = element.closest('h3')?.textContent.includes('Top Performing Warehouses');
        const isInCustomersSection = element.closest('h3')?.textContent.includes('Top Customers');
        const isInSalesOrdersSection = element.closest('table') !== null;
        
        if (isInWarehousesSection || isInCustomersSection || isInSalesOrdersSection) {
            return; // Skip - will be handled separately
        }
        
        const statKey = element.getAttribute('data-stat');
        const blurred = element.querySelector('.blur-sm');
        
        if (blurred && incomeStats[statKey] !== undefined) {
            let value = incomeStats[statKey];
            let suffix = ' ' + STORE_CURRENCY;
            let prefix = '';
            
            if (statKey.includes('orders')) {
                suffix = ' orders';
            } else if (statKey.includes('margin')) {
                suffix = '% margin';
            } else if (statKey.includes('cogs') || statKey.includes('expenses') || statKey.includes('payment_diff')) {
                prefix = '-';
            }
            
            blurred.textContent = prefix + formatNumber(value) + suffix;
            blurred.classList.remove('blur-sm', 'select-none');
            
            // Remove lock button if exists
            const lockBtn = element.querySelector('button[onclick="showPinModal()"]');
            if (lockBtn) lockBtn.remove();
        }
    });
    
    // Step 2: Handle remaining blurred elements with fallback (excluding dynamic sections)
    document.querySelectorAll('.blur-sm').forEach(blurred => {
        // Skip if already processed or in dynamic sections
        if (!blurred.classList.contains('blur-sm')) return;
        
        // Skip if in Top Warehouses, Top Customers, or Sales Orders sections
        const warehousesHeading = Array.from(document.querySelectorAll('h3')).find(h3 => 
            h3.textContent.includes('Top Performing Warehouses')
        );
        const customersHeading = Array.from(document.querySelectorAll('h3')).find(h3 => 
            h3.textContent.includes('Top Customers')
        );
        
        if (warehousesHeading && warehousesHeading.closest('.bg-white')?.contains(blurred)) return;
        if (customersHeading && customersHeading.closest('.bg-white')?.contains(blurred)) return;
        if (blurred.closest('table')) return; // Skip table rows - handled separately
        
        const parentElement = blurred.closest('[data-stat], p, div');
        const statKey = parentElement?.getAttribute('data-stat');
        
        let value = null;
        let suffix = ' ' + STORE_CURRENCY;
        let prefix = '';
        
        if (statKey && incomeStats[statKey] !== undefined) {
            // Direct mapping via data-stat attribute
            value = incomeStats[statKey];
            if (statKey.includes('orders')) {
                suffix = ' orders';
            } else if (statKey.includes('margin')) {
                suffix = '% margin';
            } else if (statKey.includes('cogs') || statKey.includes('expenses')) {
                // COGS and expenses should have negative prefix
                prefix = '-';
            }
        } else {
            // Fallback: identify by parent context text
            const parentText = (parentElement?.textContent || '').toLowerCase();
            const grandParentText = (parentElement?.parentElement?.textContent || '').toLowerCase();
            const contextText = parentText + ' ' + grandParentText;
            
            // Map by context
            if (contextText.includes('total revenue') && blurred.textContent.includes('****')) {
                value = incomeStats.period_revenue;
            } else if (contextText.includes('total revenue') && blurred.textContent.includes('orders')) {
                value = incomeStats.period_orders;
                suffix = ' orders';
            } else if (contextText.includes('gross profit') && !blurred.textContent.includes('%')) {
                value = incomeStats.period_profit;
            } else if (contextText.includes('gross profit') && blurred.textContent.includes('%')) {
                value = incomeStats.period_profit_margin;
                suffix = '% margin';
            } else if (contextText.includes('expenses') && !contextText.includes('operating')) {
                value = incomeStats.period_expenses;
            } else if ((contextText.includes('net profit') || contextText.includes('net loss')) && !blurred.textContent.includes('%')) {
                value = incomeStats.period_net_profit;
            } else if ((contextText.includes('net profit') || contextText.includes('net loss')) && blurred.textContent.includes('%')) {
                value = incomeStats.period_net_profit_margin;
                suffix = '% margin';
            } else if (contextText.includes('today revenue') && blurred.textContent.includes('****')) {
                value = incomeStats.today_revenue;
            } else if (contextText.includes('today revenue') && blurred.textContent.includes('orders')) {
                value = incomeStats.today_orders;
                suffix = ' orders';
            } else if (contextText.includes('this month') && contextText.includes('revenue') && blurred.textContent.includes('****')) {
                value = incomeStats.this_month_revenue;
            } else if (contextText.includes('this month') && blurred.textContent.includes('orders')) {
                value = incomeStats.this_month_orders;
                suffix = ' orders';
            } else if (contextText.includes('all time revenue') && blurred.textContent.includes('****')) {
                value = incomeStats.all_time_revenue;
            } else if (contextText.includes('all time revenue') && blurred.textContent.includes('orders')) {
                value = incomeStats.all_time_orders;
                suffix = ' orders';
            } else if (contextText.includes('all time net profit')) {
                value = incomeStats.all_time_net_profit;
            } else if (contextText.includes('period capital')) {
                value = incomeStats.period_capital_amounts;
            } else if (contextText.includes('this month') && contextText.includes('capital')) {
                value = incomeStats.this_month_capital_amounts;
            } else if (contextText.includes('today') && contextText.includes('capital')) {
                value = incomeStats.today_capital_amounts;
            } else if (contextText.includes('all time capital')) {
                value = incomeStats.all_time_capital_amounts;
            } else if (contextText.includes('revenue (sales)')) {
                value = incomeStats.period_revenue;
            } else if (contextText.includes('cogs') || contextText.includes('cost of goods')) {
                value = incomeStats.period_cogs;
                prefix = '-';
            } else if (contextText.includes('operating expenses')) {
                value = incomeStats.period_expenses;
                prefix = '-';
            } else if (contextText.includes('payment differences') || contextText.includes('settlements')) {
                value = incomeStats.period_payment_diff;
                prefix = '-';
            }
        }
        
        if (value !== null && value !== undefined) {
            blurred.textContent = prefix + formatNumber(value) + suffix;
            blurred.classList.remove('blur-sm', 'select-none');
        } else {
            // If still can't identify, just remove blur (values will show on next page load)
            blurred.classList.remove('blur-sm', 'select-none');
            console.warn('Could not identify stat for element:', blurred, 'Context:', parentElement?.textContent);
        }
    });
    
    // Note: Sales Orders table is handled separately below after this function
    
    // Handle Top Warehouses - unlock revenue values
    console.log('Top warehouses data:', incomeStats.top_warehouses);
    if (incomeStats.top_warehouses) {
        // Convert to array if it's an object
        let warehouses = [];
        if (Array.isArray(incomeStats.top_warehouses)) {
            warehouses = incomeStats.top_warehouses;
        } else if (typeof incomeStats.top_warehouses === 'object') {
            warehouses = Object.values(incomeStats.top_warehouses);
        }
        
        console.log('Processed warehouses array:', warehouses);
        
        // Find the Top Performing Warehouses section by heading
        const warehousesHeading = Array.from(document.querySelectorAll('h3')).find(h3 => 
            h3.textContent.includes('Top Performing Warehouses')
        );
        console.log('Found warehouses heading:', warehousesHeading);
        
        if (warehousesHeading) {
            const warehouseSection = warehousesHeading.closest('.bg-white');
            console.log('Found warehouse section:', warehouseSection);
            
            if (warehouseSection) {
                // Find all rows with blurred elements in the warehouse section
                const warehouseRows = warehouseSection.querySelectorAll('.flex.items-center.justify-between');
                console.log('Found warehouse rows:', warehouseRows.length, 'warehouses data:', warehouses.length);
                
                let warehouseIndex = 0;
                warehouseRows.forEach((row, rowIndex) => {
                    // Find the blurred element in the right column (text-right div)
                    const rightColumn = row.querySelector('.text-right');
                    if (!rightColumn) return;
                    
                    const blurred = rightColumn.querySelector('.blur-sm');
                    console.log('Row', rowIndex, '- Found blurred element:', blurred);
                    
                    if (blurred && warehouses[warehouseIndex]) {
                        const warehouse = warehouses[warehouseIndex];
                        console.log('Warehouse data:', warehouse);
                        
                        // Handle different possible revenue field names and convert string to number
                        let revenueValue = warehouse.revenue || warehouse.total_revenue || warehouse.amount || 0;
                        // Convert string to number if needed
                        if (typeof revenueValue === 'string') {
                            revenueValue = revenueValue.replace(/,/g, ''); // Remove commas
                        }
                        const revenue = parseFloat(revenueValue) || 0;
                        console.log('Unlocking warehouse:', warehouse.name || warehouse.id, 'revenue:', revenue);
                        
                        if (!isNaN(revenue)) {
                            blurred.textContent = formatNumber(revenue) + ' ' + STORE_CURRENCY;
                            blurred.classList.remove('blur-sm', 'select-none');
                            
                            // Remove lock button
                            const lockBtn = rightColumn.querySelector('button[onclick="showPinModal()"]');
                            if (lockBtn) {
                                lockBtn.remove();
                                console.log('Removed lock button');
                            }
                            
                            console.log('Successfully unlocked warehouse revenue:', revenue);
                        } else {
                            console.warn('Invalid revenue value for warehouse:', warehouse, 'revenueValue:', revenueValue);
                        }
                        warehouseIndex++;
                    } else {
                        if (!blurred) {
                            console.warn('Missing blurred element for row:', rowIndex);
                        }
                        if (!warehouses[warehouseIndex]) {
                            console.warn('Missing warehouse data for index:', warehouseIndex);
                        }
                    }
                });
            }
        } else {
            console.error('Could not find Top Performing Warehouses heading');
        }
    } else {
        console.warn('No top_warehouses data in incomeStats');
    }
    
    // Handle Top Customers - unlock revenue values
    console.log('Top customers data:', incomeStats.top_customers);
    if (incomeStats.top_customers) {
        // Convert to array if it's an object
        let customers = [];
        if (Array.isArray(incomeStats.top_customers)) {
            customers = incomeStats.top_customers;
        } else if (typeof incomeStats.top_customers === 'object') {
            customers = Object.values(incomeStats.top_customers);
        }
        
        console.log('Processed customers array:', customers);
        
        // Find the Top Customers section by heading
        const customersHeading = Array.from(document.querySelectorAll('h3')).find(h3 => 
            h3.textContent.includes('Top Customers')
        );
        console.log('Found customers heading:', customersHeading);
        
        if (customersHeading) {
            const customerSection = customersHeading.closest('.bg-white');
            console.log('Found customer section:', customerSection);
            
            if (customerSection) {
                // Find all rows with blurred elements in the customer section
                const customerRows = customerSection.querySelectorAll('.flex.items-center.justify-between');
                console.log('Found customer rows:', customerRows.length, 'customers data:', customers.length);
                
                let customerIndex = 0;
                customerRows.forEach((row, rowIndex) => {
                    // Find the blurred element in the right column (text-right div)
                    const rightColumn = row.querySelector('.text-right');
                    if (!rightColumn) return;
                    
                    const blurred = rightColumn.querySelector('.blur-sm');
                    console.log('Customer Row', rowIndex, '- Found blurred element:', blurred);
                    
                    if (blurred && customers[customerIndex]) {
                        const customer = customers[customerIndex];
                        console.log('Customer data:', customer);
                        
                        // Handle different possible revenue field names and convert string to number
                        let revenueValue = customer.revenue || customer.total_revenue || customer.amount || 0;
                        // Convert string to number if needed
                        if (typeof revenueValue === 'string') {
                            revenueValue = revenueValue.replace(/,/g, ''); // Remove commas
                        }
                        const revenue = parseFloat(revenueValue) || 0;
                        console.log('Unlocking customer:', customer.name || customer.id, 'revenue:', revenue);
                        
                        if (!isNaN(revenue)) {
                            blurred.textContent = formatNumber(revenue) + ' ' + STORE_CURRENCY;
                            blurred.classList.remove('blur-sm', 'select-none');
                            
                            // Remove lock button
                            const lockBtn = rightColumn.querySelector('button[onclick="showPinModal()"]');
                            if (lockBtn) {
                                lockBtn.remove();
                                console.log('Removed lock button');
                            }
                            
                            console.log('Successfully unlocked customer revenue:', revenue);
                        } else {
                            console.warn('Invalid revenue value for customer:', customer, 'revenueValue:', revenueValue);
                        }
                        customerIndex++;
                    } else {
                        if (!blurred) {
                            console.warn('Missing blurred element for customer row:', rowIndex);
                        }
                        if (!customers[customerIndex]) {
                            console.warn('Missing customer data for index:', customerIndex);
                        }
                    }
                });
            }
        } else {
            console.error('Could not find Top Customers heading');
        }
    } else {
        console.warn('No top_customers data in incomeStats');
    }
    
    // Handle Sales Orders Table - unlock Revenue, COGS, and Profit columns
    console.log('Sales orders data:', salesOrdersData);
    if (salesOrdersData && Array.isArray(salesOrdersData) && salesOrdersData.length > 0) {
        const tableRows = document.querySelectorAll('tbody tr');
        console.log('Found table rows:', tableRows.length, 'sales orders data:', salesOrdersData.length);
        
        tableRows.forEach((row, index) => {
            // Skip empty rows (like "No sales orders found")
            if (row.querySelector('td[colspan]')) {
                return;
            }
            
            if (salesOrdersData[index]) {
                const order = salesOrdersData[index];
                console.log('Processing order:', order.order_number || order.id, 'index:', index);
                
                // Calculate COGS and profit for this order
                let orderCOGS = 0;
                let orderProfit = 0;
                
                // Check if items are loaded
                if (order.items && Array.isArray(order.items) && order.items.length > 0) {
                    orderCOGS = order.items.reduce((sum, item) => {
                        const cost = parseFloat(item.unit_cost || item.unit_cost || 0);
                        const qty = parseFloat(item.quantity || 0);
                        return sum + (cost * qty);
                    }, 0);
                } else {
                    // If items not loaded, try to calculate from order data if available
                    console.warn('Items not loaded for order:', order.order_number || order.id);
                }
                
                const totalAmount = parseFloat(order.total_amount || 0);
                const paidAmount = parseFloat(order.paid_amount || 0);
                const collectionRatio = totalAmount > 0 && paidAmount > 0
                    ? Math.min(paidAmount, totalAmount) / totalAmount
                    : 0;
                const realizedRevenue = collectionRatio > 0 ? Math.min(paidAmount, totalAmount) : 0;
                const grossRevenue = totalAmount;
                orderCOGS = orderCOGS * collectionRatio;
                orderProfit = realizedRevenue - orderCOGS;
                const orderProfitMargin = realizedRevenue > 0
                    ? ((orderProfit / realizedRevenue) * 100)
                    : 0;
                
                // Get all cells in this row
                const cells = row.querySelectorAll('td');
                console.log('Found cells:', cells.length);
                
                // Revenue column (5th column, index 4)
                if (cells[4]) {
                    const revenueDiv = cells[4].querySelector('.relative');
                    if (revenueDiv) {
                        const revenueCell = revenueDiv.querySelector('.blur-sm');
                        if (revenueCell) {
                            revenueCell.textContent = formatNumber(grossRevenue) + ' ' + STORE_CURRENCY;
                            revenueCell.classList.remove('blur-sm', 'select-none');
                            const lockBtn = revenueDiv.querySelector('button[onclick="showPinModal()"]');
                            if (lockBtn) lockBtn.remove();
                            const settledBadge = cells[4].querySelector('.bg-amber-100');
                            if (settledBadge && order.settlement_adjustment > 0) {
                                settledBadge.textContent = 'Settled (-' + formatNumber(order.settlement_adjustment) + ' ' + STORE_CURRENCY + ')';
                            }
                            console.log('Unlocked revenue:', grossRevenue);
                        } else {
                            console.warn('Revenue blurred element not found in cell 4');
                        }
                    } else {
                        console.warn('Revenue relative div not found in cell 4');
                    }
                } else {
                    console.warn('Cell 4 (Revenue) not found');
                }
                
                // COGS column (6th column, index 5)
                if (cells[5]) {
                    const cogsDiv = cells[5].querySelector('.relative');
                    if (cogsDiv) {
                        const cogsCell = cogsDiv.querySelector('.blur-sm');
                        if (cogsCell) {
                            cogsCell.textContent = formatNumber(orderCOGS) + ' ' + STORE_CURRENCY;
                            cogsCell.classList.remove('blur-sm', 'select-none');
                            const lockBtn = cogsDiv.querySelector('button[onclick="showPinModal()"]');
                            if (lockBtn) lockBtn.remove();
                            console.log('Unlocked COGS:', orderCOGS);
                        } else {
                            console.warn('COGS blurred element not found in cell 5');
                        }
                    } else {
                        console.warn('COGS relative div not found in cell 5');
                    }
                } else {
                    console.warn('Cell 5 (COGS) not found');
                }
                
                // Profit column (7th column, index 6)
                if (cells[6]) {
                    const profitDiv = cells[6].querySelector('.relative');
                    if (profitDiv) {
                        const profitCell = profitDiv.querySelector('.blur-sm');
                        if (profitCell) {
                            profitCell.textContent = formatNumber(orderProfit) + ' ' + STORE_CURRENCY;
                            profitCell.classList.remove('blur-sm', 'select-none');
                            const lockBtn = profitDiv.querySelector('button[onclick="showPinModal()"]');
                            if (lockBtn) lockBtn.remove();
                            console.log('Unlocked profit:', orderProfit);
                        } else {
                            console.warn('Profit blurred element not found in cell 6');
                        }
                    } else {
                        console.warn('Profit relative div not found in cell 6');
                    }
                    
                    // Profit margin (the small text below profit)
                    const profitMarginText = cells[6].querySelector('.text-xs .blur-sm');
                    if (profitMarginText) {
                        profitMarginText.textContent = formatNumber(orderProfitMargin) + '%';
                        profitMarginText.classList.remove('blur-sm', 'select-none');
                        console.log('Unlocked profit margin:', orderProfitMargin);
                    } else {
                        console.warn('Profit margin blurred element not found');
                    }
                } else {
                    console.warn('Cell 6 (Profit) not found');
                }
            }
        });
    } else {
        console.warn('Sales orders data not available or empty');
    }
    
    console.log('Financial numbers unlocked successfully');
}

/**
 * Lock all financial numbers by re-blurring them
 */
function lockAllFinancialNumbers() {
    console.log('Auto-locking financial numbers after 15 seconds...');
    
    // Re-blur all elements with data-stat attributes
    document.querySelectorAll('[data-stat]').forEach(element => {
        // Skip if in dynamic sections (handled separately)
        const isInWarehousesSection = element.closest('h3')?.textContent.includes('Top Performing Warehouses');
        const isInCustomersSection = element.closest('h3')?.textContent.includes('Top Customers');
        const isInSalesOrdersSection = element.closest('table') !== null;
        
        if (isInWarehousesSection || isInCustomersSection || isInSalesOrdersSection) {
            return;
        }
        
        // Find or create blurred element
        let blurred = element.querySelector('.blur-sm');
        if (!blurred) {
            // Create blurred span
            blurred = document.createElement('span');
            blurred.className = 'blur-sm select-none';
            blurred.textContent = '******';
            
            // Replace content
            const textContent = element.textContent.trim();
            element.innerHTML = '';
            element.appendChild(blurred);
            
            // Add lock button
            const lockBtn = document.createElement('button');
            lockBtn.type = 'button';
            lockBtn.onclick = showPinModal;
            lockBtn.className = 'ml-1 text-gray-400 hover:text-gray-600 text-xs';
            lockBtn.title = 'Enter PIN to view';
            lockBtn.innerHTML = '<i class="fas fa-lock"></i>';
            element.appendChild(lockBtn);
        } else {
            // Restore blurred state
            blurred.textContent = '******';
            blurred.classList.add('blur-sm', 'select-none');
            
            // Ensure lock button exists
            if (!element.querySelector('button[onclick="showPinModal()"]')) {
                const lockBtn = document.createElement('button');
                lockBtn.type = 'button';
                lockBtn.onclick = showPinModal;
                lockBtn.className = 'ml-1 text-gray-400 hover:text-gray-600 text-xs';
                lockBtn.title = 'Enter PIN to view';
                lockBtn.innerHTML = '<i class="fas fa-lock"></i>';
                element.appendChild(lockBtn);
            }
        }
    });
    
    // Re-blur Top Warehouses section
    const warehousesHeading = Array.from(document.querySelectorAll('h3')).find(h3 => 
        h3.textContent.includes('Top Performing Warehouses')
    );
    if (warehousesHeading) {
        const warehousesSection = warehousesHeading.closest('.bg-white');
        if (warehousesSection) {
            warehousesSection.querySelectorAll('tbody tr').forEach(row => {
                const textRight = row.querySelector('.text-right');
                if (textRight) {
                    let blurred = textRight.querySelector('.blur-sm');
                    if (!blurred) {
                        blurred = document.createElement('span');
                        blurred.className = 'blur-sm select-none';
                        textRight.innerHTML = '';
                        textRight.appendChild(blurred);
                        const lockBtn = document.createElement('button');
                        lockBtn.type = 'button';
                        lockBtn.onclick = showPinModal;
                        lockBtn.className = 'ml-1 text-gray-400 hover:text-gray-600 text-xs';
                        lockBtn.innerHTML = '<i class="fas fa-lock"></i>';
                        textRight.appendChild(lockBtn);
                    }
                    blurred.textContent = '******';
                    blurred.classList.add('blur-sm', 'select-none');
                }
            });
        }
    }
    
    // Re-blur Top Customers section
    const customersHeading = Array.from(document.querySelectorAll('h3')).find(h3 => 
        h3.textContent.includes('Top Customers')
    );
    if (customersHeading) {
        const customersSection = customersHeading.closest('.bg-white');
        if (customersSection) {
            customersSection.querySelectorAll('tbody tr').forEach(row => {
                const textRight = row.querySelector('.text-right');
                if (textRight) {
                    let blurred = textRight.querySelector('.blur-sm');
                    if (!blurred) {
                        blurred = document.createElement('span');
                        blurred.className = 'blur-sm select-none';
                        textRight.innerHTML = '';
                        textRight.appendChild(blurred);
                        const lockBtn = document.createElement('button');
                        lockBtn.type = 'button';
                        lockBtn.onclick = showPinModal;
                        lockBtn.className = 'ml-1 text-gray-400 hover:text-gray-600 text-xs';
                        lockBtn.innerHTML = '<i class="fas fa-lock"></i>';
                        textRight.appendChild(lockBtn);
                    }
                    blurred.textContent = '******';
                    blurred.classList.add('blur-sm', 'select-none');
                }
            });
        }
    }
    
    // Re-blur Sales Orders table
    document.querySelectorAll('tbody tr').forEach(row => {
        const cells = row.querySelectorAll('td');
        if (cells.length >= 7) {
            // Revenue, COGS, Profit columns (indices 4, 5, 6)
            [4, 5, 6].forEach(index => {
                const cell = cells[index];
                if (cell) {
                    const relativeDiv = cell.querySelector('.relative');
                    if (relativeDiv) {
                        let blurred = relativeDiv.querySelector('.blur-sm');
                        if (!blurred) {
                            blurred = document.createElement('span');
                            blurred.className = 'blur-sm select-none';
                            relativeDiv.innerHTML = '';
                            relativeDiv.appendChild(blurred);
                            const lockBtn = document.createElement('button');
                            lockBtn.type = 'button';
                            lockBtn.onclick = showPinModal;
                            lockBtn.className = 'ml-1 text-gray-400 hover:text-gray-600 text-xs';
                            lockBtn.innerHTML = '<i class="fas fa-lock"></i>';
                            relativeDiv.appendChild(lockBtn);
                        }
                        blurred.textContent = '******';
                        blurred.classList.add('blur-sm', 'select-none');
                    }
                }
            });
        }
    });
    
    // Reset pinVerified flag
    pinVerified = false;
    console.log('Financial numbers locked successfully');
}

/**
 * Start auto-lock timer (configurable via settings)
 */
function startAutoLockTimer() {
    var lockTimeoutMs = {{ ($managerPinLockTimeoutSeconds ?? 15) > 0 ? ($managerPinLockTimeoutSeconds ?? 15) * 1000 : 0 }};
    if (lockTimeoutMs <= 0) {
        console.log('Auto-lock disabled (never)');
        return;
    }
    if (autoLockTimer) {
        clearTimeout(autoLockTimer);
    }
    autoLockTimer = setTimeout(() => {
        lockAllFinancialNumbers();
        autoLockTimer = null;
    }, lockTimeoutMs);
    console.log('Auto-lock timer started (' + (lockTimeoutMs / 1000) + ' seconds)');
}

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    const pinModal = document.getElementById('pinModal');
    if (e.key === 'Escape' && pinModal && !pinModal.classList.contains('hidden')) {
        closePinModal();
    }
});

// Close modal on outside click
const pinModalElement = document.getElementById('pinModal');
if (pinModalElement) {
    pinModalElement.addEventListener('click', function(e) {
        if (e.target === this) {
            closePinModal();
        }
    });
}

// Start auto-lock timer on page load if already verified with an active timeout window
document.addEventListener('DOMContentLoaded', function() {
    @if(($pinVerified ?? false) && ($managerPinLockTimeoutSeconds ?? 15) > 0)
        startAutoLockTimer();
    @endif
});

function printIncomeReport() {
    if (!pinVerified) {
        showPinModal();
        return;
    }

    // Create a new window for printing
    const printWindow = window.open('', '_blank');
    
    // Create print-friendly HTML with actual data
    const dateFrom = '{{ $dateFrom }}';
    const dateTo = '{{ $dateTo }}';
    const totalRevenue = {{ number_format($stats['period_revenue'], 2, '.', '') }};
    const totalCOGS = {{ number_format($stats['period_cogs'], 2, '.', '') }};
    const totalProfit = {{ number_format($stats['period_profit'], 2, '.', '') }};
    const totalExpenses = {{ number_format($stats['period_expenses'], 2, '.', '') }};
    const netProfit = {{ number_format($stats['period_net_profit'], 2, '.', '') }};
    const profitMargin = {{ number_format($stats['period_profit_margin'], 1, '.', '') }};
    const netProfitMargin = {{ number_format($stats['period_net_profit_margin'], 1, '.', '') }};
    const isProfit = netProfit >= 0;
    
    const printHTML = `<!DOCTYPE html>
<html>
<head>
    <title>Income & Profit Report</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; padding: 20px; background: #fff; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
        .header h1 { font-size: 24px; color: #059669; margin-bottom: 5px; }
        .header p { color: #666; font-size: 14px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 30px; }
        .stat-card { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; text-align: center; }
        .stat-card h3 { font-size: 11px; color: #666; margin-bottom: 8px; text-transform: uppercase; }
        .stat-card .value { font-size: 20px; font-weight: bold; color: #333; }
        .breakdown { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px; margin-bottom: 30px; }
        .breakdown h2 { font-size: 18px; margin-bottom: 15px; color: #333; }
        .breakdown-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e5e7eb; }
        .breakdown-row:last-child { border-bottom: none; font-weight: bold; font-size: 14px; background: #f9fafb; padding: 12px; margin-top: 10px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #e5e7eb; }
        th { background: #f9fafb; font-weight: bold; font-size: 11px; text-transform: uppercase; }
        .text-right { text-align: right; }
        .text-green { color: #059669; }
        .text-red { color: #dc2626; }
        @media print { body { padding: 10px; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="header">
        <h1>INCOME & PROFIT REPORT</h1>
        <p>Generated: ${new Date().toLocaleString()}</p>
        <p>Period: ${dateFrom} to ${dateTo}</p>
    </div>
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Revenue</h3>
            <div class="value">${totalRevenue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${STORE_CURRENCY}</div>
        </div>
        <div class="stat-card">
            <h3>Gross Profit</h3>
            <div class="value">${totalProfit.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${STORE_CURRENCY}</div>
        </div>
        <div class="stat-card">
            <h3>Expenses</h3>
            <div class="value">${totalExpenses.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${STORE_CURRENCY}</div>
        </div>
        <div class="stat-card">
            <h3>Net ${isProfit ? 'Profit' : 'Loss'}</h3>
            <div class="value ${isProfit ? 'text-green' : 'text-red'}">${netProfit.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${STORE_CURRENCY}</div>
        </div>
    </div>
    <div class="breakdown">
        <h2>Profit & Loss Breakdown</h2>
        <div class="breakdown-row">
            <span class="breakdown-label">Total Revenue (Sales)</span>
            <span class="breakdown-value">${totalRevenue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${STORE_CURRENCY}</span>
        </div>
        <div class="breakdown-row">
            <span class="breakdown-label">Cost of Goods Sold (COGS)</span>
            <span class="breakdown-value text-red">-${totalCOGS.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${STORE_CURRENCY}</span>
        </div>
        <div class="breakdown-row">
            <span class="breakdown-label">Gross Profit</span>
            <span class="breakdown-value text-green">${totalProfit.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${STORE_CURRENCY}</span>
        </div>
        <div class="breakdown-row">
            <span class="breakdown-label">Operating Expenses</span>
            <span class="breakdown-value text-red">-${totalExpenses.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${STORE_CURRENCY}</span>
        </div>
        <div class="breakdown-row">
            <span class="breakdown-label">Net ${isProfit ? 'Profit' : 'Loss'}</span>
            <span class="breakdown-value ${isProfit ? 'text-green' : 'text-red'}">${netProfit.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${STORE_CURRENCY}</span>
        </div>
    </div>
    <div style="margin-top: 30px; text-align: center; color: #666; font-size: 11px;">
        <p><strong>{{ config('app.name', 'POS System') }}</strong> - Income & Profit Report</p>
        <p>Generated on ${new Date().toLocaleString()}</p>
    </div>
</body>
</html>`;
    
    printWindow.document.write(printHTML);
    printWindow.document.close();
    
    // Wait for content to load, then print
    setTimeout(() => {
        printWindow.print();
    }, 500);
}
</script>
@endsection
