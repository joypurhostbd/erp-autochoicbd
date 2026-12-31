@extends('layouts.app')

@section('title', 'Expenses')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Expenses</h1>
                <p class="text-sm text-gray-600 mt-1">Manage and track all business expenses</p>
            </div>
            <div class="flex items-center space-x-3">
                @php
                    $currentParams = request()->all();
                @endphp
                <button onclick="printExpensesReport()" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 shadow-sm transition-all">
                    <i class="fas fa-print mr-2"></i>Print
                </button>
                <a href="{{ route('expenses.export', $currentParams) }}" target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 shadow-sm transition-all">
                    <i class="fas fa-file-pdf mr-2"></i>Export Report
                </a>
                <a href="{{ route('expenses.create') }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg hover:from-orange-600 hover:to-orange-700 shadow-sm transition-all">
                    <i class="fas fa-plus mr-2"></i>New Expense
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

    @if(session('error'))
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-3 text-red-500"></i>
                <p class="font-medium">{{ session('error') }}</p>
            </div>
            <button onclick="document.getElementById('alert-error').remove()" class="text-red-600 hover:text-red-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Expenses</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total'] }}</p>
                </div>
                <div class="bg-blue-100 rounded-full p-3">
                    <i class="fas fa-list text-blue-600 text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-red-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Amount</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($stats['total_amount'], 2) }} BDT</p>
                </div>
                <div class="bg-red-100 rounded-full p-3">
                    <i class="fas fa-money-bill-wave text-red-600 text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-purple-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">This Month</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($stats['this_month'], 2) }} BDT</p>
                </div>
                <div class="bg-purple-100 rounded-full p-3">
                    <i class="fas fa-calendar-alt text-purple-600 text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-yellow-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">This Week</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($stats['this_week'], 2) }} BDT</p>
                </div>
                <div class="bg-yellow-100 rounded-full p-3">
                    <i class="fas fa-calendar-week text-yellow-600 text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Today</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($stats['today'], 2) }} BDT</p>
                </div>
                <div class="bg-green-100 rounded-full p-3">
                    <i class="fas fa-calendar-day text-green-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
        <form method="GET" action="{{ route('expenses.index') }}" class="grid grid-cols-1 md:grid-cols-7 gap-3">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Expense #, Title, Category..." 
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                <select name="category" class="w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    <option value="">All Categories</option>
                    @foreach($expenseCategories as $expenseCategory)
                        <option value="{{ $expenseCategory->name }}" {{ request('category') == $expenseCategory->name ? 'selected' : '' }}>{{ $expenseCategory->name }}</option>
                    @endforeach
                    @foreach($categories as $category)
                        @if(!$expenseCategories->contains('name', $category))
                            <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>{{ $category }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Warehouse</label>
                <select name="warehouse_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    <option value="">All Warehouses</option>
                    @foreach($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
                <select name="payment_method" class="w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    <option value="">All Methods</option>
                    <option value="cash" {{ request('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                    <option value="bank" {{ request('payment_method') == 'bank' ? 'selected' : '' }}>Bank</option>
                    <option value="cheque" {{ request('payment_method') == 'cheque' ? 'selected' : '' }}>Cheque</option>
                    <option value="card" {{ request('payment_method') == 'card' ? 'selected' : '' }}>Card</option>
                    <option value="bkash" {{ request('payment_method') == 'bkash' ? 'selected' : '' }}>bKash</option>
                    <option value="nagad" {{ request('payment_method') == 'nagad' ? 'selected' : '' }}>Nagad</option>
                    <option value="rocket" {{ request('payment_method') == 'rocket' ? 'selected' : '' }}>Rocket</option>
                    <option value="petty_cash" {{ request('payment_method') == 'petty_cash' ? 'selected' : '' }}>Petty Cash</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" 
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" 
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
            </div>
            
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-700 text-sm font-medium">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Expenses Table -->
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expense #</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Datetime</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Title</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Warehouse</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($expenses as $expense)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ $expense->expense_number }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $expense->expense_date->format('M d, Y H:i') }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-900">{{ $expense->expense_title }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $expense->warehouse->name ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $expense->category ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800 uppercase">
                                    {{ $expense->payment_method ?? 'cash' }}
                                </span>
                                @if($expense->bank)
                                    <div class="text-xs text-indigo-600 truncate max-w-[130px]" title="{{ $expense->bank->name }}">
                                        {{ $expense->bank->name }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $expense->user->name ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="text-sm font-semibold text-gray-900">{{ number_format($expense->amount, 2) }} BDT</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                    <a href="{{ route('expenses.show', $expense->id) }}" class="text-blue-600 hover:text-blue-900" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('expenses.edit', $expense->id) }}" class="text-orange-600 hover:text-orange-900" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" onclick="showDeleteConfirm({{ $expense->id }}, '{{ addslashes($expense->expense_title) }}', '{{ $expense->expense_number }}')" class="text-red-600 hover:text-red-900" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center">
                                <div class="text-gray-500">
                                    <i class="fas fa-inbox text-4xl mb-4"></i>
                                    <p class="text-lg font-medium">No expenses found</p>
                                    <p class="text-sm mt-1">Get started by creating your first expense</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        @if($expenses->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>

    <!-- Purchase Report Section -->
    <div class="bg-white rounded-lg shadow-sm mt-6">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Purchase Report</h2>
                    <p class="text-sm text-gray-600 mt-1">View and manage purchase orders</p>
                </div>
            </div>
        </div>

        <!-- Purchase Report Filters -->
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
            <form method="GET" action="{{ route('expenses.index') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4">
                <!-- Preserve expense filters -->
                <input type="hidden" name="search" value="{{ request('search') }}">
                <input type="hidden" name="category" value="{{ request('category') }}">
                <input type="hidden" name="warehouse_id" value="{{ request('warehouse_id') }}">
                <input type="hidden" name="user_id" value="{{ request('user_id') }}">
                <input type="hidden" name="date_from" value="{{ request('date_from') }}">
                <input type="hidden" name="date_to" value="{{ request('date_to') }}">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">PO Search</label>
                    <input type="text" name="po_search" value="{{ request('po_search') }}" 
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                        placeholder="PO Number, Supplier...">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="po_status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="">All Status</option>
                        <option value="draft" {{ request('po_status') == 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="pending" {{ request('po_status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('po_status') == 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="partially_received" {{ request('po_status') == 'partially_received' ? 'selected' : '' }}>Partially Received</option>
                        <option value="received" {{ request('po_status') == 'received' ? 'selected' : '' }}>Received</option>
                        <option value="cancelled" {{ request('po_status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Supplier</label>
                    <select name="po_supplier_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ request('po_supplier_id') == $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Warehouse</label>
                    <select name="po_warehouse_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ request('po_warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                    <input type="date" name="po_date_from" value="{{ request('po_date_from') }}" 
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                    <input type="date" name="po_date_to" value="{{ request('po_date_to') }}" 
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                </div>
                
                <div class="lg:col-span-6 flex items-center justify-end space-x-2">
                    <a href="{{ route('expenses.index') }}" class="px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                        Reset
                    </a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 text-sm font-medium">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Purchase Report Statistics -->
        <div class="px-6 py-4 bg-blue-50 border-b border-gray-200">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Purchase Orders</p>
                    <p class="text-xl font-bold text-gray-900">{{ $poStats['total'] }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Amount</p>
                    <p class="text-xl font-bold text-gray-900">{{ number_format($poStats['total_amount'], 2) }} BDT</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Paid</p>
                    <p class="text-xl font-bold text-green-600">{{ number_format($poStats['total_paid'], 2) }} BDT</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Due</p>
                    <p class="text-xl font-bold text-red-600">{{ number_format($poStats['total_due'], 2) }} BDT</p>
                </div>
            </div>
        </div>

        <!-- Purchase Orders Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">PO Number</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Supplier</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Warehouse</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order Date</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total (BDT)</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Paid (BDT)</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due (BDT)</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($purchaseOrders as $order)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="{{ route('purchase-orders.show', $order->id) }}" class="text-sm font-medium text-blue-600 hover:text-blue-900 font-mono">
                                    {{ $order->po_number }}
                                </a>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $order->supplier->name ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-500">{{ $order->warehouse->name ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-500">{{ $order->order_date->format('Y-m-d') }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-gray-900">{{ number_format($order->total_amount, 2) }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-green-600">{{ number_format($order->paid_amount, 2) }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-red-600">{{ number_format($order->due_amount, 2) }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    $statusColors = [
                                        'draft' => 'bg-gray-100 text-gray-800',
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'approved' => 'bg-blue-100 text-blue-800',
                                        'partially_received' => 'bg-purple-100 text-purple-800',
                                        'received' => 'bg-green-100 text-green-800',
                                        'cancelled' => 'bg-red-100 text-red-800',
                                    ];
                                    $statusColor = $statusColors[$order->status] ?? 'bg-gray-100 text-gray-800';
                                @endphp
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $statusColor }}">
                                    {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center space-x-2">
                                    <a href="{{ route('purchase-orders.show', $order->id) }}" class="text-blue-600 hover:text-blue-900" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('purchase-orders.edit', $order->id) }}" class="text-orange-600 hover:text-orange-900" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center">
                                <div class="text-gray-500">
                                    <i class="fas fa-shopping-cart text-4xl mb-4"></i>
                                    <p class="text-lg font-medium">No purchase orders found</p>
                                    <p class="text-sm mt-1">Try adjusting your filters</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Purchase Orders Pagination -->
        @if($purchaseOrders->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $purchaseOrders->appends(request()->except('po_page'))->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center" style="display: none;">
    <div id="deleteConfirmOverlay" class="fixed inset-0"></div>
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 transform transition-all relative z-50">
        <div class="p-6">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Delete Expense</h3>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-2">
                Are you sure you want to delete the expense <strong id="deleteExpenseTitle"></strong>?
            </p>
            <p class="text-sm text-gray-500 mb-2">
                Expense Number: <strong id="deleteExpenseNumber"></strong>
            </p>
            <p class="text-sm text-gray-500 mb-6">
                This action cannot be undone. All expense data will be permanently deleted.
            </p>
            <form id="deleteExpenseForm" method="POST">
                @csrf
                @method('DELETE')
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeDeleteConfirm()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-trash mr-2"></i> Delete Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showDeleteConfirm(expenseId, expenseTitle, expenseNumber) {
    const modal = document.getElementById('deleteConfirmModal');
    const form = document.getElementById('deleteExpenseForm');
    const titleElement = document.getElementById('deleteExpenseTitle');
    const numberElement = document.getElementById('deleteExpenseNumber');
    
    // Set expense details
    titleElement.textContent = expenseTitle;
    numberElement.textContent = expenseNumber;
    
    // Set form action
    form.action = '{{ url("expenses") }}/' + expenseId;
    
    // Show modal
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.style.display = 'flex';
    }
    document.body.style.overflow = 'hidden';
}

function closeDeleteConfirm() {
    const modal = document.getElementById('deleteConfirmModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

// Close modal when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    const overlay = document.getElementById('deleteConfirmOverlay');
    if (overlay) {
        overlay.addEventListener('click', function() {
            closeDeleteConfirm();
        });
    }

    // Close modal on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDeleteConfirm();
        }
    });
});

function printExpensesReport() {
    // Create a new window for printing
    const printWindow = window.open('', '_blank');
    
    // Get filter information
    const dateFrom = '{{ request('date_from') ?: '' }}';
    const dateTo = '{{ request('date_to') ?: '' }}';
    const category = '{{ request('category') ?: '' }}';
    @php
        $warehouseName = '';
        if (request('warehouse_id')) {
            $warehouse = $warehouses->firstWhere('id', request('warehouse_id'));
            $warehouseName = $warehouse ? $warehouse->name : '';
        }
        $userName = '';
        if (request('user_id')) {
            $user = $users->firstWhere('id', request('user_id'));
            $userName = $user ? $user->name : '';
        }
    @endphp
    const warehouseName = '{{ $warehouseName }}';
    const userName = '{{ $userName }}';
    
    // Get statistics
    const totalExpenses = {{ $stats['total'] }};
    const totalAmount = {{ number_format($stats['total_amount'], 2, '.', '') }};
    const thisMonth = {{ number_format($stats['this_month'], 2, '.', '') }};
    const thisWeek = {{ number_format($stats['this_week'], 2, '.', '') }};
    
    // Build expenses table rows from current page
    let expensesRows = '';
    const expensesTable = document.querySelector('.bg-white.rounded-lg.shadow-sm table tbody');
    if (expensesTable) {
        const rows = expensesTable.querySelectorAll('tr');
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            if (cells.length > 0 && !row.querySelector('td[colspan]')) { // Skip empty row
                expensesRows += '<tr>';
                // Get first 7 columns (excluding Actions column which is last)
                for (let i = 0; i < Math.min(cells.length - 1, 7); i++) {
                    const cellText = cells[i].textContent.trim();
                    if (i === 6) { // Amount column
                        expensesRows += `<td class="text-right">${cellText}</td>`;
                    } else {
                        expensesRows += `<td>${cellText}</td>`;
                    }
                }
                expensesRows += '</tr>';
            }
        });
    }
    
    if (!expensesRows) {
        expensesRows = '<tr><td colspan="7" style="text-align: center; padding: 20px;">No expenses found</td></tr>';
    }
    
    // Build purchase orders table rows
    let purchaseRows = '';
    const poTable = document.querySelectorAll('.bg-white.rounded-lg.shadow-sm.mt-6 table tbody');
    if (poTable.length > 1) { // Second table is purchase orders
        const poTableBody = poTable[1];
        const rows = poTableBody.querySelectorAll('tr');
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            if (cells.length > 0 && !row.querySelector('td[colspan]')) {
                purchaseRows += '<tr>';
                // Get first 8 columns (excluding Actions)
                for (let i = 0; i < Math.min(cells.length - 1, 8); i++) {
                    const cellText = cells[i].textContent.trim();
                    if (i >= 4 && i <= 6) { // Amount columns
                        purchaseRows += `<td class="text-right">${cellText}</td>`;
                    } else {
                        purchaseRows += `<td>${cellText}</td>`;
                    }
                }
                purchaseRows += '</tr>';
            }
        });
    }
    
    // Get PO statistics
    const poTotal = {{ $poStats['total'] ?? 0 }};
    const poTotalAmount = {{ number_format($poStats['total_amount'] ?? 0, 2, '.', '') }};
    const poTotalPaid = {{ number_format($poStats['total_paid'] ?? 0, 2, '.', '') }};
    const poTotalDue = {{ number_format($poStats['total_due'] ?? 0, 2, '.', '') }};
    
    // Create print-friendly HTML
    const printHTML = `<!DOCTYPE html>
<html>
<head>
    <title>Expenses Report</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; padding: 20px; background: #fff; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
        .header h1 { font-size: 24px; color: #f97316; margin-bottom: 5px; }
        .header p { color: #666; font-size: 14px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 30px; }
        .stat-card { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; text-align: center; }
        .stat-card h3 { font-size: 11px; color: #666; margin-bottom: 8px; text-transform: uppercase; }
        .stat-card .value { font-size: 20px; font-weight: bold; color: #333; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #e5e7eb; }
        th { background: #f9fafb; font-weight: bold; font-size: 11px; text-transform: uppercase; }
        .text-right { text-align: right; }
        .filters { background: #f9fafb; padding: 15px; margin-bottom: 20px; border-radius: 8px; }
        .filters p { margin: 5px 0; font-size: 11px; }
        @media print { body { padding: 10px; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="header">
        <h1>EXPENSES & PURCHASE REPORT</h1>
        <p>Generated: ${new Date().toLocaleString()}</p>
        ${dateFrom || dateTo ? `<p>Period: ${dateFrom || 'Start'} - ${dateTo || 'End'}</p>` : ''}
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Expenses</h3>
            <div class="value">${totalExpenses}</div>
        </div>
        <div class="stat-card">
            <h3>Total Amount</h3>
            <div class="value">${totalAmount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} BDT</div>
        </div>
        <div class="stat-card">
            <h3>This Month</h3>
            <div class="value">${thisMonth.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} BDT</div>
        </div>
        <div class="stat-card">
            <h3>This Week</h3>
            <div class="value">${thisWeek.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} BDT</div>
        </div>
    </div>
    
    ${category || warehouseName || userName ? `
    <div class="filters">
        <strong>Filters Applied:</strong>
        ${category ? `<p>Category: ${category}</p>` : ''}
        ${warehouseName ? `<p>Warehouse: ${warehouseName}</p>` : ''}
        ${userName ? `<p>User: ${userName}</p>` : ''}
    </div>
    ` : ''}
    
    <h2 style="margin-top: 30px; margin-bottom: 15px; font-size: 16px; border-bottom: 1px solid #e5e7eb; padding-bottom: 10px;">EXPENSES</h2>
    <table>
        <thead>
            <tr>
                <th>Expense #</th>
                <th>Date</th>
                <th>Title</th>
                <th>Warehouse</th>
                <th>Category</th>
                <th>User</th>
                <th class="text-right">Amount (BDT)</th>
            </tr>
        </thead>
        <tbody>
            ${expensesRows}
            ${totalExpenses > 0 ? `
                <tr style="background: #f9fafb; font-weight: bold;">
                    <td colspan="6" class="text-right">TOTAL:</td>
                    <td class="text-right">${totalAmount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} BDT</td>
                </tr>
            ` : ''}
        </tbody>
    </table>
    
    ${purchaseRows ? `
    <div style="page-break-before: always; margin-top: 40px;">
        <h2 style="font-size: 18px; font-weight: bold; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px;">PURCHASE ORDERS</h2>
        <div class="stats-grid" style="margin-bottom: 20px;">
            <div class="stat-card">
                <h3>Total POs</h3>
                <div class="value">${poTotal}</div>
            </div>
            <div class="stat-card">
                <h3>Total Amount</h3>
                <div class="value">${poTotalAmount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} BDT</div>
            </div>
            <div class="stat-card">
                <h3>Total Paid</h3>
                <div class="value">${poTotalPaid.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} BDT</div>
            </div>
            <div class="stat-card">
                <h3>Total Due</h3>
                <div class="value">${poTotalDue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} BDT</div>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>PO Number</th>
                    <th>Supplier</th>
                    <th>Warehouse</th>
                    <th>Order Date</th>
                    <th class="text-right">Total (BDT)</th>
                    <th class="text-right">Paid (BDT)</th>
                    <th class="text-right">Due (BDT)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                ${purchaseRows}
                ${poTotal > 0 ? `
                    <tr style="background: #f9fafb; font-weight: bold;">
                        <td colspan="4" class="text-right">TOTAL:</td>
                        <td class="text-right">${poTotalAmount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} BDT</td>
                        <td class="text-right">${poTotalPaid.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} BDT</td>
                        <td class="text-right">${poTotalDue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} BDT</td>
                        <td></td>
                    </tr>
                ` : ''}
            </tbody>
        </table>
    </div>
    ` : ''}
    
    <div style="margin-top: 30px; text-align: center; color: #666; font-size: 11px;">
        <p><strong>{{ config('app.name', 'POS System') }}</strong> - Expenses & Purchase Report</p>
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
