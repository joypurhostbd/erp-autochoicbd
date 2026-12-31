@extends('layouts.app')

@section('title', 'Cash Register Session Details')

@section('content')
<div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center">
        <div class="sm:flex-auto">
            <h1 class="text-2xl font-semibold text-gray-900">Session #{{ $session->session_number }}</h1>
            <p class="mt-2 text-sm text-gray-700">Cash register session details</p>
        </div>
        <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none flex gap-2">
            <button onclick="window.print()" class="no-print inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors">
                <i class="fas fa-print mr-2"></i> Print Report
            </button>
            @php
                $canCloseSession = $session->status === 'open' && (
                    $session->user_id === auth()->id()
                    || (method_exists(auth()->user(), 'isSuperAdmin') && auth()->user()->isSuperAdmin())
                    || (method_exists(auth()->user(), 'hasRole') && (auth()->user()->hasRole('Super Admin') || auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Store Manager')))
                    || (method_exists(auth()->user(), 'hasPermission') && auth()->user()->hasPermission('cash-register.close'))
                );
            @endphp
            @if($canCloseSession)
            <a href="{{ route('cash-register.close-form', $session->id) }}" class="no-print inline-flex items-center justify-center rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-red-700 transition-colors">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
                Close Session
            </a>
            @endif
            <a href="{{ route('cash-register.index') }}" class="no-print inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors">
                Back to Sessions
            </a>
        </div>
    </div>

    <div class="mt-8 space-y-8">
        <!-- Summary Cards Row with Icons -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Session Information -->
            <div class="bg-gradient-to-br from-slate-50 to-gray-50 shadow-lg border-2 border-slate-200 rounded-xl p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-slate-100 rounded-full -mr-16 -mt-16 opacity-50"></div>
                <div class="relative">
                    <div class="flex items-center mb-4">
                        <div class="p-3 bg-slate-600 rounded-lg mr-3">
                            <i class="fas fa-calendar-alt text-white text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Session Information</h2>
                    </div>
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Session Number</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $session->session_number }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Warehouse</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $session->warehouse->name ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Opened By</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $session->user->name ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Opened At</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $session->opened_at->format('M d, Y h:i A') }}</dd>
                    </div>
                    @if($session->closed_at)
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Closed By</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $session->closer->name ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Closed At</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $session->closed_at->format('M d, Y h:i A') }}</dd>
                    </div>
                    @endif
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Status</dt>
                        <dd class="mt-1 text-sm">
                            <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5
                                @if($session->status === 'open') bg-green-100 text-green-800
                                @else bg-gray-100 text-gray-800
                                @endif">
                                {{ ucfirst($session->status) }}
                            </span>
                        </dd>
                    </div>
                    @if($session->notes)
                    <div class="sm:col-span-2">
                        <dt class="text-sm font-medium text-gray-500">Notes</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $session->notes }}</dd>
                    </div>
                    @endif
                </dl>
            </div>
            </div>
            
            <!-- Session Statistics -->
            <div class="bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 shadow-lg border-2 border-blue-300 rounded-xl p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-blue-200 rounded-full -mr-16 -mt-16 opacity-50"></div>
                <div class="relative">
                    <div class="flex items-center mb-4">
                        <div class="p-3 bg-blue-600 rounded-lg mr-3">
                            <i class="fas fa-chart-bar text-white text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Session Statistics</h2>
                    </div>
                <dl class="space-y-4">
                    <!-- Sales Statistics -->
                    <div class="pt-2 border-t border-blue-100">
                        <h3 class="text-xs font-semibold text-gray-700 uppercase mb-3">Sales</h3>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center text-sm">
                                <dt class="text-gray-600">Total Orders</dt>
                                <dd class="text-gray-900 font-bold">{{ $salesOrders->count() }}</dd>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <dt class="text-gray-600">Total Amount</dt>
                                <dd class="text-gray-900 font-bold">{{ number_format($totalSales ?? $salesOrders->sum('total_amount'), 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <dt class="text-gray-600">Paid Amount</dt>
                                <dd class="text-green-600 font-bold">{{ number_format($totalSalesPaid ?? $salesOrders->sum('paid_amount'), 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <dt class="text-gray-600">Cash Sales</dt>
                                <dd class="text-green-600 font-semibold">{{ number_format($cashSales ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Purchase Statistics -->
                    <div class="pt-2 border-t border-blue-100">
                        <h3 class="text-xs font-semibold text-gray-700 uppercase mb-3">Purchases</h3>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center text-sm">
                                <dt class="text-gray-600">Total Orders</dt>
                                <dd class="text-gray-900 font-bold">{{ ($purchaseOrders ?? collect())->count() }}</dd>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <dt class="text-gray-600">Total Amount</dt>
                                <dd class="text-gray-900 font-bold">{{ number_format(($purchaseOrders ?? collect())->sum('total_amount'), 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <dt class="text-gray-600">Paid Amount</dt>
                                <dd class="text-green-600 font-bold">{{ number_format(($purchaseOrders ?? collect())->sum('paid_amount'), 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <dt class="text-gray-600">Due Amount</dt>
                                <dd class="text-red-600 font-bold">{{ number_format(($purchaseOrders ?? collect())->sum('due_amount'), 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <dt class="text-gray-600">Cash Payments</dt>
                                <dd class="text-red-600 font-semibold">{{ number_format($cashPurchasePayments ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Other Statistics -->
                    <div class="pt-2 border-t border-blue-100">
                        <h3 class="text-xs font-semibold text-gray-700 uppercase mb-3">Other</h3>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center text-sm">
                                <dt class="text-gray-600">Stock Adjustments</dt>
                                <dd class="text-gray-900 font-semibold">{{ ($adjustments ?? collect())->count() }}</dd>
                            </div>
                            @if(isset($supplierSummary) && $supplierSummary->count() > 0)
                            <div class="flex justify-between items-center text-sm">
                                <dt class="text-gray-600">Suppliers</dt>
                                <dd class="text-gray-900 font-semibold">{{ $supplierSummary->count() }}</dd>
                            </div>
                            @endif
                            @php
                                $uniqueCustomers = $salesOrders->pluck('customer_id')->filter()->unique()->count();
                            @endphp
                            @if($uniqueCustomers > 0)
                            <div class="flex justify-between items-center text-sm">
                                <dt class="text-gray-600">Customers</dt>
                                <dd class="text-gray-900 font-semibold">{{ $uniqueCustomers }}</dd>
                            </div>
                            @endif
                        </div>
                    </div>
                </dl>
                </div>
            </div>

            <!-- Cash Summary -->
            <div class="bg-gradient-to-br from-green-50 via-emerald-50 to-teal-50 shadow-lg border-2 border-green-300 rounded-xl p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-green-200 rounded-full -mr-16 -mt-16 opacity-50"></div>
                <div class="relative">
                    <div class="flex items-center mb-4">
                        <div class="p-3 bg-green-600 rounded-lg mr-3">
                            <i class="fas fa-money-bill-wave text-white text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Cash Summary</h2>
                    </div>
                <dl class="space-y-4">
                    <div class="flex justify-between items-center text-sm">
                        <dt class="text-gray-600 font-medium">Opening Cash</dt>
                        <dd class="text-gray-900 font-bold text-lg">{{ number_format($session->opening_cash, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    
                    <div class="flex justify-between items-center text-sm pt-2 border-t border-green-100">
                        <dt class="text-gray-600 font-medium">New Cash Sales</dt>
                        <dd class="text-green-600 font-bold">+{{ number_format($cashSalesNew ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    
                    @if(($totalDueCollected ?? 0) > 0)
                    <div class="flex justify-between items-center text-sm">
                        <dt class="text-gray-600 font-medium">Due Collections (Cash)</dt>
                        <dd class="text-green-600 font-bold">+{{ number_format($totalDueCollected ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    @if(($cashOrderDues ?? 0) > 0 && ($cashDirectDues ?? 0) > 0)
                    <div class="flex justify-between items-center text-xs text-gray-500 pl-3">
                        <span>Invoice Dues: +{{ number_format($cashOrderDues, 2) }}</span>
                        <span>Direct Dues: +{{ number_format($cashDirectDues, 2) }}</span>
                    </div>
                    @endif
                    @endif
                    
                    @if(($cashPurchasePayments ?? 0) > 0)
                    <div class="flex justify-between items-center text-sm">
                        <dt class="text-gray-600 font-medium">Cash Payments (PO & Suppliers)</dt>
                        <dd class="text-red-600 font-bold">-{{ number_format($cashPurchasePayments ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    @endif
                    
                    @if(($supplierCashPaymentsFromSummary ?? 0) > 0 && ($supplierCashPaymentsFromSummary ?? 0) < ($cashPurchasePayments ?? 0))
                    <div class="flex justify-between items-center text-sm pl-4 text-xs">
                        <dt class="text-gray-500">of which Supplier Payments</dt>
                        <dd class="text-red-500">-{{ number_format($supplierCashPaymentsFromSummary ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    @endif
                    
                    @if(($expensesDuringSession ?? 0) > 0)
                    <div class="flex justify-between items-center text-sm">
                        <dt class="text-gray-600 font-medium">Expenses (Cash)</dt>
                        <dd class="text-red-600 font-bold">-{{ number_format($expensesDuringSession ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    @endif

                    @if(($cashSupplierRefunds ?? 0) > 0)
                    <div class="flex justify-between items-center text-sm">
                        <dt class="text-gray-600 font-medium">Supplier refunds (cash)</dt>
                        <dd class="text-green-600 font-bold">+{{ number_format($cashSupplierRefunds ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    @endif

                    @if(($customerCashRefunds ?? 0) > 0)
                    <div class="flex justify-between items-center text-sm">
                        <dt class="text-gray-600 font-medium">Customer Returns/Refunds (cash)</dt>
                        <dd class="text-red-600 font-bold">-{{ number_format($customerCashRefunds ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    @endif

                    @if(($cashDeposits ?? 0) > 0)
                    <div class="flex justify-between items-center text-sm">
                        <dt class="text-gray-600 font-medium">Cash Deposited to Bank</dt>
                        <dd class="text-red-600 font-bold">-{{ number_format($cashDeposits, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    @endif

                    @if(($cashWithdrawals ?? 0) > 0)
                    <div class="flex justify-between items-center text-sm">
                        <dt class="text-gray-600 font-medium">Bank Withdrawn to Cash</dt>
                        <dd class="text-green-600 font-bold">+{{ number_format($cashWithdrawals, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    @endif

                    @if(($addCash ?? 0) > 0)
                    <div class="flex justify-between items-center text-sm">
                        <dt class="text-gray-600 font-medium">Add Cash to Till</dt>
                        <dd class="text-green-600 font-bold">+{{ number_format($addCash, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    @endif

                    @if(($removeCash ?? 0) > 0)
                    <div class="flex justify-between items-center text-sm">
                        <dt class="text-gray-600 font-medium">Remove Cash from Till</dt>
                        <dd class="text-red-600 font-bold">-{{ number_format($removeCash, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    @endif
                    
                    <div class="border-t-2 border-green-300 pt-4 mt-4">
                        <div class="flex justify-between items-center mb-2">
                            <dt class="text-base font-semibold text-gray-900">Expected Cash</dt>
                            <dd class="text-base font-bold text-gray-900">{{ number_format($recalculatedExpectedCash ?? ($session->opening_cash + ($cashSalesNew ?? 0) + ($totalDueCollected ?? 0) - ($cashPurchasePayments ?? 0) - ($expensesDuringSession ?? 0) + ($cashSupplierRefunds ?? 0) - ($customerCashRefunds ?? 0) - ($cashDeposits ?? 0) + ($cashWithdrawals ?? 0) + ($addCash ?? 0) - ($removeCash ?? 0)), 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        <p class="text-xs text-gray-600 mt-2 bg-white/50 rounded px-2 py-1 leading-relaxed">
                            <span class="font-medium">Calculation:</span> 
                            {{ number_format($session->opening_cash, 2) }} 
                            <span class="text-green-600">+ {{ number_format($cashSalesNew ?? 0, 2) }} (Sales)</span>
                            @if(($totalDueCollected ?? 0) > 0)
                            <span class="text-green-600">+ {{ number_format($totalDueCollected ?? 0, 2) }} (Dues)</span>
                            @endif
                            @if(($cashPurchasePayments ?? 0) > 0)
                            <span class="text-red-600">- {{ number_format($cashPurchasePayments ?? 0, 2) }}</span>
                            @endif
                            @if(($expensesDuringSession ?? 0) > 0)
                            <span class="text-red-600">- {{ number_format($expensesDuringSession ?? 0, 2) }} (Exp)</span>
                            @endif
                            @if(($cashSupplierRefunds ?? 0) > 0)
                            <span class="text-green-600">+ {{ number_format($cashSupplierRefunds ?? 0, 2) }}</span>
                            @endif
                            @if(($customerCashRefunds ?? 0) > 0)
                            <span class="text-red-600">- {{ number_format($customerCashRefunds ?? 0, 2) }}</span>
                            @endif
                            @if(($cashDeposits ?? 0) > 0)
                            <span class="text-red-600">- {{ number_format($cashDeposits ?? 0, 2) }} (Deposit)</span>
                            @endif
                            @if(($cashWithdrawals ?? 0) > 0)
                            <span class="text-green-600">+ {{ number_format($cashWithdrawals ?? 0, 2) }} (Withdraw)</span>
                            @endif
                            @if(($addCash ?? 0) > 0)
                            <span class="text-green-600">+ {{ number_format($addCash ?? 0, 2) }}</span>
                            @endif
                            @if(($removeCash ?? 0) > 0)
                            <span class="text-red-600">- {{ number_format($removeCash ?? 0, 2) }}</span>
                            @endif
                        </p>
                    </div>
                    
                    @if($session->closed_at && $session->actual_cash !== null)
                    <div class="border-t-2 border-blue-300 pt-4 mt-4">
                        <div class="flex justify-between items-center mb-2">
                            <dt class="text-base font-semibold text-blue-900">Actual Cash</dt>
                            <dd class="text-base font-bold text-blue-900">{{ number_format($session->actual_cash, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        @php
                            $expectedCashValue = $recalculatedExpectedCash ?? ($session->opening_cash + ($cashSalesNew ?? 0) + ($totalDueCollected ?? 0) - ($cashPurchasePayments ?? 0) - ($expensesDuringSession ?? 0) + ($cashSupplierRefunds ?? 0));
                            $difference = $session->actual_cash - $expectedCashValue;
                        @endphp
                        <div class="flex justify-between items-center text-sm mt-2">
                            <dt class="text-gray-600 font-medium">Difference</dt>
                            <dd class="font-semibold {{ $difference >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $difference >= 0 ? '+' : '' }}{{ number_format($difference, 2) }} {{ $storeCurrency ?? 'BDT' }}
                            </dd>
                        </div>
                    </div>
                    @endif
                </dl>
                </div>
            </div>
        </div>

        <!-- Transaction Summary -->
        <div class="bg-gradient-to-r from-cyan-50 via-blue-50 to-indigo-50 shadow-xl border-2 border-cyan-300 rounded-2xl p-8 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-40 h-40 bg-cyan-200 rounded-full -ml-20 -mt-20 opacity-30"></div>
            <div class="absolute bottom-0 right-0 w-40 h-40 bg-indigo-200 rounded-full -mr-20 -mb-20 opacity-30"></div>
            <div class="relative">
                <div class="flex items-center mb-6">
                    <div class="p-4 bg-gradient-to-r from-cyan-600 to-indigo-600 rounded-xl mr-4">
                        <i class="fas fa-receipt text-white text-2xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900">Transaction Summary</h2>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
                    <!-- Total Sales -->
                    <div class="bg-white rounded-xl p-4 shadow-lg border-2 border-gray-100 hover:border-blue-300 transition-all">
                        <div class="flex items-center mb-2">
                            <div class="p-2 bg-gray-100 rounded-lg mr-2">
                                <i class="fas fa-shopping-cart text-gray-600 text-sm"></i>
                            </div>
                            <p class="text-xs font-semibold text-gray-600 uppercase">Total Sales</p>
                        </div>
                        <p class="text-xl font-bold text-gray-900 mb-1">{{ number_format($totalSales ?? $salesOrders->sum('total_amount'), 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-gray-500"><i class="fas fa-file-invoice mr-1"></i>{{ $salesOrders->count() }} orders</p>
                    </div>

                    <!-- Cash Sales (New) -->
                    <div class="bg-white rounded-xl p-4 shadow-lg border-2 border-green-100 hover:border-green-400 transition-all">
                        <div class="flex items-center mb-2">
                            <div class="p-2 bg-green-100 rounded-lg mr-2">
                                <i class="fas fa-money-bill-wave text-green-600 text-sm"></i>
                            </div>
                            <p class="text-xs font-semibold text-gray-600 uppercase">Cash Sales</p>
                        </div>
                        <p class="text-xl font-bold text-green-600 mb-1">{{ number_format($cashSalesNew ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-gray-500"><i class="fas fa-coins mr-1"></i>New session orders</p>
                    </div>

                    <!-- Due Collected (Cash) -->
                    <div class="bg-white rounded-xl p-4 shadow-lg border-2 border-teal-100 hover:border-teal-400 transition-all">
                        <div class="flex items-center mb-2">
                            <div class="p-2 bg-teal-100 rounded-lg mr-2">
                                <i class="fas fa-hand-holding-usd text-teal-600 text-sm"></i>
                            </div>
                            <p class="text-xs font-semibold text-gray-600 uppercase">Due Collected</p>
                        </div>
                        <p class="text-xl font-bold text-teal-600 mb-1">{{ number_format($totalDueCollected ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-gray-500"><i class="fas fa-history mr-1"></i>{{ ($orderDuePayments ? $orderDuePayments->count() : 0) + ($directDuePayments ? $directDuePayments->count() : 0) }} collections</p>
                    </div>

                    <!-- Cash Expenses -->
                    <div class="bg-white rounded-xl p-4 shadow-lg border-2 border-red-100 hover:border-red-400 transition-all">
                        <div class="flex items-center mb-2">
                            <div class="p-2 bg-red-100 rounded-lg mr-2">
                                <i class="fas fa-receipt text-red-600 text-sm"></i>
                            </div>
                            <p class="text-xs font-semibold text-gray-600 uppercase">Cash Expenses</p>
                        </div>
                        <p class="text-xl font-bold text-red-600 mb-1">{{ number_format($expensesDuringSession ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-gray-500"><i class="fas fa-wallet mr-1"></i>{{ ($expenses ?? collect())->count() }} expenses</p>
                    </div>

                    <!-- Purchase Payments -->
                    <div class="bg-white rounded-xl p-4 shadow-lg border-2 border-amber-100 hover:border-amber-400 transition-all">
                        <div class="flex items-center mb-2">
                            <div class="p-2 bg-amber-100 rounded-lg mr-2">
                                <i class="fas fa-truck text-amber-600 text-sm"></i>
                            </div>
                            <p class="text-xs font-semibold text-gray-600 uppercase">PO Payments</p>
                        </div>
                        <p class="text-xl font-bold text-amber-600 mb-1">{{ number_format($cashPurchasePayments ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-gray-500"><i class="fas fa-coins mr-1"></i>Cash supplier payments</p>
                    </div>

                    <!-- Net Cash Flow -->
                    <div class="bg-white rounded-xl p-4 shadow-lg border-2 {{ ($netCash ?? 0) >= 0 ? 'border-emerald-100 hover:border-emerald-400' : 'border-red-100 hover:border-red-400' }} transition-all">
                        <div class="flex items-center mb-2">
                            <div class="p-2 {{ ($netCash ?? 0) >= 0 ? 'bg-emerald-100' : 'bg-red-100' }} rounded-lg mr-2">
                                <i class="fas fa-chart-line {{ ($netCash ?? 0) >= 0 ? 'text-emerald-600' : 'text-red-600' }} text-sm"></i>
                            </div>
                            <p class="text-xs font-semibold text-gray-600 uppercase">Net Cash Flow</p>
                        </div>
                        <p class="text-xl font-bold {{ ($netCash ?? 0) >= 0 ? 'text-emerald-600' : 'text-red-600' }} mb-1">
                            {{ number_format($netCash ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}
                        </p>
                        <p class="text-xs text-gray-500"><i class="fas fa-exchange-alt mr-1"></i>Net session change</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detailed Transactions Section -->
        <div class="grid grid-cols-1 gap-8">
            <!-- Sales Orders -->
            <div class="bg-white shadow-xl border-2 border-gray-200 rounded-2xl p-6 relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-green-400 to-emerald-500"></div>
                <div class="flex items-center justify-between mb-6 pt-2">
                    <div class="flex items-center">
                        <div class="p-3 bg-green-100 rounded-xl mr-4">
                            <i class="fas fa-shopping-bag text-green-600 text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Sales Orders</h2>
                    </div>
                    <span class="px-4 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">{{ $salesOrders->count() }} orders</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Order</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Method</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($salesOrders as $order)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <a href="{{ route('sales-orders.show', $order->id) }}" class="text-sm font-medium text-orange-600 hover:text-orange-900">
                                        {{ $order->order_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $order->customer->name ?? 'Walk-in' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">{{ number_format($order->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @php
                                        $paymentMethod = $order->payment_method ?? 'N/A';
                                        $methodDisplay = ucfirst(str_replace('_', ' ', $paymentMethod));
                                    @endphp
                                    <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5
                                        @if($paymentMethod === 'cash') bg-green-100 text-green-800
                                        @elseif($paymentMethod === 'card') bg-blue-100 text-blue-800
                                        @elseif(in_array($paymentMethod, ['bkash', 'nagad', 'rocket'])) bg-purple-100 text-purple-800
                                        @elseif($paymentMethod === 'credit' || $paymentMethod === 'store_credit') bg-yellow-100 text-yellow-800
                                        @else bg-gray-100 text-gray-800
                                        @endif">
                                        {{ $methodDisplay }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $order->created_at->format('M d, Y h:i A') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-gray-500">No sales orders found for this session</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Due Collections Received (Cash) -->
            <div class="bg-white shadow-xl border-2 border-gray-200 rounded-2xl p-6 relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-teal-400 to-emerald-500"></div>
                <div class="flex items-center justify-between mb-4 pt-2">
                    <div class="flex items-center">
                        <div class="p-3 bg-teal-100 rounded-xl mr-4">
                            <i class="fas fa-hand-holding-usd text-teal-600 text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-900">Due Collections Received (Cash)</h2>
                            <p class="text-xs text-gray-500">Cash received during this session for previous orders and customer dues</p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="px-3 py-1 bg-teal-100 text-teal-800 rounded-full text-xs font-semibold">
                            Total: {{ number_format($totalDueCollected ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}
                        </span>
                        <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-xs font-semibold">
                            {{ ($orderDuePayments ? $orderDuePayments->count() : 0) + ($directDuePayments ? $directDuePayments->count() : 0) }} records
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference / Order</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Method</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            {{-- Previous Order Due Collections --}}
                            @foreach($orderDuePayments ?? [] as $payment)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 bg-blue-100 text-blue-800">
                                        <i class="fas fa-file-invoice mr-1 self-center"></i> Order Due
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($payment->salesOrder)
                                        <a href="{{ route('sales-orders.show', $payment->salesOrder->id) }}" class="text-sm font-medium text-orange-600 hover:text-orange-900">
                                            {{ $payment->salesOrder->order_number }}
                                        </a>
                                    @else
                                        <span class="text-sm text-gray-500">Order #{{ $payment->sales_order_id }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $payment->salesOrder->customer->name ?? 'Walk-in' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-teal-600 text-right">
                                    +{{ number_format($payment->amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 bg-green-100 text-green-800">
                                        Cash
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ ($payment->paid_at ?? $payment->created_at)->format('M d, Y h:i A') }}
                                </td>
                            </tr>
                            @endforeach

                            {{-- Direct / Opening Customer Due Collections --}}
                            @foreach($directDuePayments ?? [] as $directDue)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 bg-teal-100 text-teal-800">
                                        <i class="fas fa-user-check mr-1 self-center"></i> Direct Customer Due
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $directDue->note ?: 'Opening/Direct Due Payment' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $directDue->customer->name ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-teal-600 text-right">
                                    +{{ number_format($directDue->amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 bg-green-100 text-green-800">
                                        Cash
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $directDue->created_at->format('M d, Y h:i A') }}
                                </td>
                            </tr>
                            @endforeach

                            @if(($orderDuePayments ?? collect())->isEmpty() && ($directDuePayments ?? collect())->isEmpty())
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">No due collections received during this session</td>
                            </tr>
                            @endif
                        </tbody>
                        @if(($totalDueCollected ?? 0) > 0)
                        <tfoot class="bg-gray-50 font-semibold">
                            <tr>
                                <td colspan="3" class="px-6 py-3 text-right text-gray-700">Total Due Collected (Cash):</td>
                                <td class="px-6 py-3 text-right text-teal-600 font-bold">
                                    +{{ number_format($totalDueCollected ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            <!-- Purchase Orders -->
            <div class="bg-white shadow-xl border-2 border-gray-200 rounded-2xl p-6 relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-blue-400 to-indigo-500"></div>
                <div class="flex items-center justify-between mb-6 pt-2">
                    <div class="flex items-center">
                        <div class="p-3 bg-blue-100 rounded-xl mr-4">
                            <i class="fas fa-shopping-cart text-blue-600 text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Purchase Orders</h2>
                    </div>
                    <span class="px-4 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-semibold">{{ ($purchaseOrders ?? collect())->count() }} orders</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">PO #</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Supplier</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Paid</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Due</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Method</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($purchaseOrders ?? [] as $order)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <a href="{{ route('purchase-orders.show', $order->id) }}" class="text-sm font-medium text-orange-600 hover:text-orange-900">
                                        {{ $order->po_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $order->supplier->name ?? 'N/A' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">{{ number_format($order->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 text-right font-medium">{{ number_format($order->paid_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 text-right font-medium">{{ number_format($order->due_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @php
                                        // Get payment methods from purchase order payments
                                        $paymentMethods = $order->payments->pluck('payment_method')->unique()->values();
                                        if ($paymentMethods->isEmpty()) {
                                            $displayMethod = 'N/A';
                                            $isMixed = false;
                                        } else {
                                            $isMixed = $paymentMethods->count() > 1;
                                            if ($isMixed) {
                                                $displayMethod = 'Mixed';
                                            } else {
                                                $displayMethod = ucfirst(str_replace('_', ' ', $paymentMethods->first()));
                                            }
                                        }
                                    @endphp
                                    <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5
                                        @if($displayMethod === 'Cash') bg-green-100 text-green-800
                                        @elseif($displayMethod === 'Card') bg-blue-100 text-blue-800
                                        @elseif(in_array($displayMethod, ['Bkash', 'Nagad', 'Rocket'])) bg-purple-100 text-purple-800
                                        @elseif($displayMethod === 'Mixed') bg-orange-100 text-orange-800
                                        @elseif($displayMethod === 'N/A') bg-gray-100 text-gray-800
                                        @else bg-yellow-100 text-yellow-800
                                        @endif"
                                        @if($isMixed)
                                        title="{{ $paymentMethods->map(fn($m) => ucfirst(str_replace('_', ' ', $m)))->join(', ') }}"
                                        @endif>
                                        {{ $displayMethod }}
                                        @if($isMixed)
                                            <i class="fas fa-info-circle ml-1 text-xs"></i>
                                        @endif
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $order->created_at->format('M d, Y h:i A') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-gray-500">No purchase orders found for this session</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
            </div>
        </div>

            <!-- Expenses -->
            <div class="bg-white shadow-xl border-2 border-gray-200 rounded-2xl p-6 relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-red-400 to-orange-500"></div>
                <div class="flex items-center justify-between mb-6 pt-2">
                    <div class="flex items-center">
                        <div class="p-3 bg-red-100 rounded-xl mr-4">
                            <i class="fas fa-arrow-down text-red-600 text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Expenses</h2>
                    </div>
                    <span class="px-4 py-1 bg-red-100 text-red-800 rounded-full text-sm font-semibold">{{ ($expenses ?? collect())->count() }} expenses</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expense #</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($expenses ?? [] as $expense)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <a href="{{ route('expenses.show', $expense->id) }}" class="text-sm font-medium text-orange-600 hover:text-orange-900">
                                        {{ $expense->expense_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $expense->expense_title }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    @if($expense->category)
                                        <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 bg-gray-100 text-gray-800">
                                            {{ $expense->category }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 text-right font-medium">{{ number_format($expense->amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $expense->user->name ?? 'N/A' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $expense->expense_date->format('M d, Y h:i A') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">No expenses found for this session</td>
                            </tr>
                            @endforelse
                        </tbody>
                        @if(($expenses ?? collect())->count() > 0)
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="3" class="px-6 py-3 text-sm font-semibold text-gray-900 text-right">Total Expenses:</td>
                                <td class="px-6 py-3 text-sm font-bold text-red-600 text-right">{{ number_format($expensesDuringSession ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            <!-- Adjustments -->
            <div class="bg-white shadow-xl border-2 border-gray-200 rounded-2xl p-6 relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-purple-400 to-pink-500"></div>
                <div class="flex items-center justify-between mb-6 pt-2">
                    <div class="flex items-center">
                        <div class="p-3 bg-purple-100 rounded-xl mr-4">
                            <i class="fas fa-adjust text-purple-600 text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Stock Adjustments</h2>
                    </div>
                    <span class="px-4 py-1 bg-purple-100 text-purple-800 rounded-full text-sm font-semibold">{{ ($adjustments ?? collect())->count() }} adjustments</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Quantity</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Unit Cost</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Cost</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($adjustments ?? [] as $adjustment)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $adjustment->product->name ?? 'N/A' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5
                                        {{ $adjustment->quantity >= 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $adjustment->quantity >= 0 ? 'Addition' : 'Subtraction' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">{{ number_format(abs($adjustment->quantity), 2) }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-right">{{ number_format($adjustment->unit_cost, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right font-medium">{{ number_format(abs($adjustment->total_cost), 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $adjustment->created_at->format('M d, Y h:i A') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">No adjustments found for this session</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Detailed Reports Section -->
        <div class="grid grid-cols-1 gap-8">
            <!-- Sales Summary Report -->
            <div class="bg-white shadow-xl border-2 border-gray-200 rounded-2xl p-6 relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-cyan-400 to-blue-500"></div>
                <div class="flex items-center justify-between mb-6 pt-2">
                    <div class="flex items-center">
                        <div class="p-3 bg-cyan-100 rounded-xl mr-4">
                            <i class="fas fa-chart-pie text-cyan-600 text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Sales Summary by Payment Method</h2>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Method</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Orders</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Amount</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Paid Amount</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Percentage</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($salesByPaymentMethod ?? [] as $method)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ ucfirst(str_replace('_', ' ', $method->payment_method ?? 'N/A')) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-right">{{ $method->count ?? 0 }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">{{ number_format($method->total ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 text-right font-medium">{{ number_format($method->paid ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-right">
                                    @php
                                        $percentage = ($totalSales > 0) ? (($method->total ?? 0) / $totalSales) * 100 : 0;
                                    @endphp
                                    {{ number_format($percentage, 1) }}%
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-gray-500">No sales found for this session</td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td class="px-6 py-3 text-sm font-bold text-gray-900">Total</td>
                                <td class="px-6 py-3 text-sm font-bold text-gray-900 text-right">{{ $salesOrders->count() }}</td>
                                <td class="px-6 py-3 text-sm font-bold text-gray-900 text-right">{{ number_format($totalSales ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-3 text-sm font-bold text-green-600 text-right">{{ number_format($totalSalesPaid ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-3 text-sm font-bold text-gray-900 text-right">100%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Supplier Summary Report -->
            @if(isset($supplierSummary) && $supplierSummary->count() > 0)
            <div class="bg-white shadow-xl border-2 border-gray-200 rounded-2xl p-6 relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-orange-400 to-amber-500"></div>
                <div class="flex items-center justify-between mb-6 pt-2">
                    <div class="flex items-center">
                        <div class="p-3 bg-orange-100 rounded-xl mr-4">
                            <i class="fas fa-truck-loading text-orange-600 text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Supplier Summary</h2>
                    </div>
                    <span class="px-4 py-1 bg-orange-100 text-orange-800 rounded-full text-sm font-semibold">{{ $supplierSummary->count() }} suppliers</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Supplier</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Orders</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Amount</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Paid</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Due</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @foreach($supplierSummary as $summary)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    @if($summary['supplier'])
                                        <a href="{{ route('suppliers.show', $summary['supplier']->id) }}" class="text-orange-600 hover:text-orange-900">
                                            {{ $summary['supplier']->name }}
                                        </a>
                                    @else
                                        <span class="text-gray-400">N/A</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-right">{{ $summary['order_count'] }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">{{ number_format($summary['total_amount'], 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 text-right font-medium">{{ number_format($summary['paid_amount'], 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 text-right font-medium">{{ number_format($summary['due_amount'], 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @if($summary['supplier'])
                                        <a href="{{ route('suppliers.show', $summary['supplier']->id) }}" class="text-orange-600 hover:text-orange-700 font-medium">
                                            View
                                        </a>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td class="px-6 py-3 text-sm font-bold text-gray-900">Total</td>
                                <td class="px-6 py-3 text-sm font-bold text-gray-900 text-right">{{ $supplierSummary->sum('order_count') }}</td>
                                <td class="px-6 py-3 text-sm font-bold text-gray-900 text-right">{{ number_format($supplierSummary->sum('total_amount'), 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-3 text-sm font-bold text-green-600 text-right">{{ number_format($supplierSummary->sum('paid_amount'), 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-3 text-sm font-bold text-red-600 text-right">{{ number_format($supplierSummary->sum('due_amount'), 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @endif

            <!-- Purchase Payments Summary -->
            @if(isset($purchasePaymentsByMethod) && $purchasePaymentsByMethod->count() > 0)
            <div class="bg-white shadow-xl border-2 border-gray-200 rounded-2xl p-6 relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-red-400 to-pink-500"></div>
                <div class="flex items-center justify-between mb-6 pt-2">
                    <div class="flex items-center">
                        <div class="p-3 bg-red-100 rounded-xl mr-4">
                            <i class="fas fa-credit-card text-red-600 text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Purchase Payments by Method</h2>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Method</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Payments</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Amount</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Percentage</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @foreach($purchasePaymentsByMethod as $method)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ ucfirst(str_replace('_', ' ', $method->payment_method ?? 'N/A')) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-right">{{ $method->count ?? 0 }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 text-right font-medium">{{ number_format($method->total ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-right">
                                    @php
                                        $percentage = ($totalPurchasePayments > 0) ? (($method->total ?? 0) / $totalPurchasePayments) * 100 : 0;
                                    @endphp
                                    {{ number_format($percentage, 1) }}%
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td class="px-6 py-3 text-sm font-bold text-gray-900">Total</td>
                                <td class="px-6 py-3 text-sm font-bold text-gray-900 text-right">{{ $purchasePaymentsByMethod->sum('count') }}</td>
                                <td class="px-6 py-3 text-sm font-bold text-red-600 text-right">{{ number_format($totalPurchasePayments ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-6 py-3 text-sm font-bold text-gray-900 text-right">100%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<style>
@media print {
    .no-print {
        display: none !important;
    }
    body {
        background: white;
    }
    .bg-white {
        background: white !important;
    }
}
</style>
@endsection

