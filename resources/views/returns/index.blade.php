@extends('layouts.app')

@section('title', 'Product Returns Management')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">

    <!-- Header Section -->
    <div class="sm:flex sm:items-center sm:justify-between mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight flex items-center gap-3">
                <div class="p-2 bg-orange-100 rounded-lg text-orange-600">
                    <i class="fas fa-undo-alt text-xl"></i>
                </div>
                Product Returns Management
            </h1>
            <p class="mt-1 text-sm text-gray-500">Track, inspect, and manage customer product returns, stock restorations, and refunds.</p>
        </div>
        <div class="mt-4 sm:mt-0">
            @hasPermission('returns.create')
            <a href="{{ route('returns.create') }}" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-orange-600 hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 transition-colors">
                <i class="fas fa-plus mr-2"></i> Create Product Return
            </a>
            @endhasPermission
        </div>
    </div>

    <!-- Statistics KPI Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6 mb-8">
        <!-- Total Returns Card -->
        <div class="bg-white overflow-hidden shadow-soft rounded-2xl border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Returns</p>
                    <p class="text-xl font-bold text-gray-900 font-mono mt-1">{{ number_format($stats['total_returns']) }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Approved/Pending: {{ number_format($stats['pending_approval'] + $stats['pending_qc']) }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-box-open text-base"></i>
                </span>
            </div>
        </div>

        <!-- Total Return Value Card -->
        <div class="bg-white overflow-hidden shadow-soft rounded-2xl border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Gross Returns</p>
                    <p class="text-xl font-bold text-gray-900 font-mono mt-1">{{ number_format($stats['total_return_amount'] ?? 0, 2) }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">BDT Net Claim Value</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-receipt text-base"></i>
                </span>
            </div>
        </div>

        <!-- Total Due Adjusted Card -->
        <div class="bg-white overflow-hidden shadow-soft rounded-2xl border border-amber-200 bg-gradient-to-br from-white to-amber-50/40 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-amber-800 uppercase tracking-wider">Due Adjusted</p>
                    <p class="text-xl font-bold text-amber-700 font-mono mt-1">{{ number_format($stats['total_due_adjusted'] ?? 0, 2) }}</p>
                    <p class="text-[11px] text-amber-600 mt-0.5">Offset Against Receivable</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <i class="fas fa-file-invoice-dollar text-base"></i>
                </span>
            </div>
        </div>

        <!-- Total Refunded Amount Card -->
        <div class="bg-white overflow-hidden shadow-soft rounded-2xl border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Refunded</p>
                    <p class="text-xl font-bold text-emerald-600 font-mono mt-1">{{ number_format($stats['total_refunded_amount'], 2) }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Cash / Bank / Credit</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-hand-holding-usd text-base"></i>
                </span>
            </div>
        </div>

        <!-- Unsettled Liability Card -->
        <div class="bg-white overflow-hidden shadow-soft rounded-2xl border border-rose-100 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-rose-600 uppercase tracking-wider">Unsettled Value</p>
                    <p class="text-xl font-bold text-rose-600 font-mono mt-1">{{ number_format($stats['unsettled_amount'] ?? 0, 2) }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Pending Refund/Settlement</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-hourglass-half text-base"></i>
                </span>
            </div>
        </div>

        <!-- Restocked Inventory Valuation Card -->
        <div class="bg-white overflow-hidden shadow-soft rounded-2xl border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Restocked Value</p>
                    <p class="text-xl font-bold text-indigo-700 font-mono mt-1">{{ number_format($stats['restocked_valuation_bdt'] ?? 0, 2) }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">{{ number_format($stats['items_restored']) }} pcs Restored</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-warehouse text-base"></i>
                </span>
            </div>
        </div>
    </div>

    <!-- Filters & Search Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6 p-4">
        <form method="GET" action="{{ route('returns.index') }}" class="flex flex-col lg:flex-row gap-3 items-center justify-between">
            <div class="w-full lg:w-1/4">
                <div class="relative">
                    <input type="text" name="search" value="{{ $search ?? request('search', '') }}" placeholder="Search Return #, Invoice #, Phone..." class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-orange-500 focus:border-orange-500">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-xs"></i>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
                <!-- Status Filter -->
                <select name="status" onchange="this.form.submit()" class="border border-gray-300 rounded-lg text-xs py-2 px-2.5 focus:ring-orange-500 focus:border-orange-500">
                    <option value="all" {{ ($status ?? 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="pending_approval" {{ ($status ?? '') === 'pending_approval' ? 'selected' : '' }}>Pending Approval</option>
                    <option value="approved" {{ ($status ?? '') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="received" {{ ($status ?? '') === 'received' ? 'selected' : '' }}>Received</option>
                    <option value="partially_received" {{ ($status ?? '') === 'partially_received' ? 'selected' : '' }}>Partially Received</option>
                    <option value="inspected" {{ ($status ?? '') === 'inspected' ? 'selected' : '' }}>QC Inspected</option>
                    <option value="partially_inspected" {{ ($status ?? '') === 'partially_inspected' ? 'selected' : '' }}>Partially Inspected</option>
                    <option value="refunded" {{ ($status ?? '') === 'refunded' ? 'selected' : '' }}>Refunded</option>
                    <option value="partially_refunded" {{ ($status ?? '') === 'partially_refunded' ? 'selected' : '' }}>Partially Refunded</option>
                    <option value="completed" {{ ($status ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="rejected" {{ ($status ?? '') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="cancelled" {{ ($status ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>

                <!-- Warehouse Filter -->
                <select name="warehouse_id" onchange="this.form.submit()" class="border border-gray-300 rounded-lg text-xs py-2 px-2.5 focus:ring-orange-500 focus:border-orange-500">
                    <option value="all" {{ ($warehouseId ?? 'all') === 'all' ? 'selected' : '' }}>All Warehouses</option>
                    @foreach($warehouses ?? [] as $wh)
                    <option value="{{ $wh->id }}" {{ (string)($warehouseId ?? '') === (string)$wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                    @endforeach
                </select>

                <!-- Return Mode Filter -->
                <select name="return_mode" onchange="this.form.submit()" class="border border-gray-300 rounded-lg text-xs py-2 px-2.5 focus:ring-orange-500 focus:border-orange-500">
                    <option value="all" {{ ($returnMode ?? 'all') === 'all' ? 'selected' : '' }}>All Return Modes</option>
                    <option value="refund" {{ ($returnMode ?? '') === 'refund' ? 'selected' : '' }}>Refund Only</option>
                    <option value="adjust_due" {{ ($returnMode ?? '') === 'adjust_due' ? 'selected' : '' }}>Adjust Customer Due</option>
                    <option value="exchange" {{ ($returnMode ?? '') === 'exchange' ? 'selected' : '' }}>Exchange Order</option>
                    <option value="store_credit" {{ ($returnMode ?? '') === 'store_credit' ? 'selected' : '' }}>Store Credit</option>
                    <option value="mixed" {{ ($returnMode ?? '') === 'mixed' ? 'selected' : '' }}>Mixed Settlement</option>
                </select>

                <!-- Stock Posted Filter -->
                <select name="is_stock_posted" onchange="this.form.submit()" class="border border-gray-300 rounded-lg text-xs py-2 px-2.5 focus:ring-orange-500 focus:border-orange-500">
                    <option value="all" {{ ($isStockPosted ?? 'all') === 'all' ? 'selected' : '' }}>All Restock Status</option>
                    <option value="1" {{ ($isStockPosted ?? '') === '1' ? 'selected' : '' }}>Restocked</option>
                    <option value="0" {{ ($isStockPosted ?? '') === '0' ? 'selected' : '' }}>Not Restocked</option>
                </select>

                <input type="date" name="date_from" value="{{ $dateFrom ?? request('date_from', '') }}" class="border border-gray-300 rounded-lg text-xs py-2 px-2.5 focus:ring-orange-500 focus:border-orange-500" title="From Date">
                <input type="date" name="date_to" value="{{ $dateTo ?? request('date_to', '') }}" class="border border-gray-300 rounded-lg text-xs py-2 px-2.5 focus:ring-orange-500 focus:border-orange-500" title="To Date">

                <button type="submit" class="px-3 py-2 bg-gray-100 text-gray-700 hover:bg-gray-200 rounded-lg text-xs font-semibold transition-colors">
                    Filter
                </button>
                @if(($search ?? request('search', '')) || ($status ?? 'all') !== 'all' || ($warehouseId ?? 'all') !== 'all' || ($returnMode ?? 'all') !== 'all' || ($isStockPosted ?? 'all') !== 'all' || ($dateFrom ?? request('date_from', '')) || ($dateTo ?? request('date_to', '')))
                <a href="{{ route('returns.index') }}" class="text-xs text-orange-600 hover:text-orange-800 font-semibold ml-1">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Returns Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Return #</th>
                        <th scope="col" class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Invoice #</th>
                        <th scope="col" class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th scope="col" class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Warehouse</th>
                        <th scope="col" class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Settlement Mode</th>
                        <th scope="col" class="px-5 py-3.5 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Stock & GL Status</th>
                        <th scope="col" class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                        <th scope="col" class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th scope="col" class="px-5 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Net Amount</th>
                        <th scope="col" class="px-5 py-3.5 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse($returns as $returnItem)
                    <tr class="hover:bg-gray-50/80 transition-colors">
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <a href="{{ route('returns.show', $returnItem->id) }}" class="text-sm font-semibold text-orange-600 hover:text-orange-900">
                                {{ $returnItem->return_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-sm text-gray-700">
                            @if($returnItem->salesOrder)
                            <a href="{{ route('sales-orders.show', $returnItem->salesOrder->id) }}" class="hover:underline text-gray-900 font-medium">
                                {{ $returnItem->salesOrder->order_number }}
                            </a>
                            @if((float)($returnItem->salesOrder->due_amount ?? 0) > 0)
                            <span class="inline-block ml-1 px-1.5 py-0.2 text-[10px] font-bold bg-amber-100 text-amber-800 rounded">Due</span>
                            @endif
                            @else
                            <span class="text-gray-400">N/A</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $returnItem->customer ? $returnItem->customer->name : 'Walk-in Customer' }}</div>
                            <div class="text-xs text-gray-500">{{ $returnItem->customer ? ($returnItem->customer->phone ?? '') : '' }}</div>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-sm text-gray-600">
                            <i class="fas fa-warehouse text-xs text-gray-400 mr-1"></i>
                            {{ $returnItem->warehouse ? $returnItem->warehouse->name : 'Default' }}
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            @php
                                $modeClasses = [
                                    'refund' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                    'exchange' => 'bg-purple-50 text-purple-700 border border-purple-200',
                                    'store_credit' => 'bg-blue-50 text-blue-700 border border-blue-200',
                                    'adjust_due' => 'bg-amber-100 text-amber-900 border border-amber-300 font-bold',
                                    'mixed' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
                                ];
                                $modeClass = $modeClasses[$returnItem->return_mode] ?? 'bg-gray-50 text-gray-700 border border-gray-200';
                            @endphp
                            <span class="px-2 py-0.5 inline-flex text-[11px] leading-4 font-medium rounded-md capitalize {{ $modeClass }}">
                                @if($returnItem->return_mode === 'adjust_due')
                                <i class="fas fa-file-invoice-dollar mr-1"></i>
                                @endif
                                {{ str_replace('_', ' ', $returnItem->return_mode ?? 'refund') }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-center">
                            <div class="inline-flex items-center gap-1.5 flex-wrap justify-center">
                                @if($returnItem->is_stock_posted)
                                <span class="px-1.5 py-0.5 inline-flex items-center text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 rounded" title="Restocked into warehouse inventory">
                                    <i class="fas fa-check mr-1 text-[9px]"></i> Stock Restored
                                </span>
                                @else
                                <span class="px-1.5 py-0.5 inline-flex items-center text-[10px] font-medium bg-gray-100 text-gray-500 rounded" title="Restock pending QC/disposition">
                                    <i class="fas fa-clock mr-1 text-[9px]"></i> Stock Pending
                                </span>
                                @endif

                                @php
                                    $hasGlVoucher = !empty($returnItem->restock_voucher_id) || $returnItem->refunds->contains(fn($r) => !empty($r->voucher_id));
                                @endphp
                                @if($hasGlVoucher)
                                <span class="px-1.5 py-0.5 inline-flex items-center text-[10px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200 rounded" title="Linked to General Ledger Journal Voucher">
                                    <i class="fas fa-balance-scale mr-1 text-[9px]"></i> GL Posted
                                </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-sm text-gray-500">
                            {{ $returnItem->created_at->format('M d, Y') }}
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            @php
                                $statusClasses = [
                                    'draft' => 'bg-gray-100 text-gray-800',
                                    'pending_approval' => 'bg-amber-100 text-amber-800',
                                    'approved' => 'bg-blue-100 text-blue-800',
                                    'received' => 'bg-indigo-100 text-indigo-800',
                                    'partially_received' => 'bg-indigo-50 text-indigo-700',
                                    'inspected' => 'bg-purple-100 text-purple-800',
                                    'partially_inspected' => 'bg-purple-50 text-purple-700',
                                    'refunded' => 'bg-emerald-100 text-emerald-800',
                                    'partially_refunded' => 'bg-emerald-50 text-emerald-700',
                                    'completed' => 'bg-green-100 text-green-800',
                                    'rejected' => 'bg-rose-100 text-rose-800',
                                    'cancelled' => 'bg-red-100 text-red-800',
                                ];
                                $badgeClass = $statusClasses[$returnItem->status] ?? 'bg-gray-100 text-gray-800';
                            @endphp
                            <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full capitalize {{ $badgeClass }}">
                                {{ str_replace('_', ' ', $returnItem->status) }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-semibold text-gray-900 font-mono">
                            {{ number_format($returnItem->net_return_amount, 2) }} BDT
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-center text-sm font-medium">
                            <a href="{{ route('returns.show', $returnItem->id) }}" class="text-orange-600 hover:text-orange-900 bg-orange-50 hover:bg-orange-100 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors">
                                View Voucher
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-inbox text-4xl text-gray-300 mb-3 block"></i>
                            No product returns found matching search criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($returns->hasPages())
        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50">
            {{ $returns->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
