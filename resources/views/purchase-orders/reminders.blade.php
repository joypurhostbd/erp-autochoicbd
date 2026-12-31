@extends('layouts.app')

@section('title', 'PO Reminders')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">PO Reminders</h1>
            <p class="text-sm text-gray-500 mt-1">Scheduled reminders: delivery, payment due, renewal</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('purchase-orders.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i> All Purchase Orders
            </a>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <p class="font-semibold text-green-900">{{ session('success') }}</p>
                </div>
            </div>
            <button onclick="document.getElementById('alert-success').classList.add('hidden')" class="ml-4 text-green-600 hover:text-green-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <p class="font-semibold text-red-900">{{ session('error') }}</p>
                </div>
            </div>
            <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="ml-4 text-red-600 hover:text-red-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Filters Card -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6 card-hover smooth-transition">
        <form method="GET" action="{{ route('purchase-orders.reminders') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-5">
                <div>
                    <label for="reminder_reason" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-bell mr-1 text-gray-400"></i>Reminder Type
                    </label>
                    <select name="reminder_reason" id="reminder_reason"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="">All (Delivery, Due, Renewal)</option>
                        <option value="delivery" {{ ($reminderReason ?? '') === 'delivery' ? 'selected' : '' }}>Delivery</option>
                        <option value="due" {{ ($reminderReason ?? '') === 'due' ? 'selected' : '' }}>Payment Due</option>
                        <option value="renewal" {{ ($reminderReason ?? '') === 'renewal' ? 'selected' : '' }}>Renewal</option>
                    </select>
                </div>

                <div>
                    <label for="days_pending" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-calendar-day mr-1 text-gray-400"></i>Days Pending
                    </label>
                    <input type="number" name="days_pending" id="days_pending" value="{{ $daysPending ?? 3 }}" min="1" max="365"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>

                <div>
                    <label for="supplier_id" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-truck mr-1 text-gray-400"></i>Supplier
                    </label>
                    <select name="supplier_id" id="supplier_id" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-search mr-1 text-gray-400"></i>Search
                    </label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="PO Number, Supplier..."
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>

                <div class="flex items-end">
                    <button type="submit" class="w-full inline-flex items-center justify-center px-5 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                        <i class="fas fa-filter mr-2"></i> Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- PO Reminders Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">PO Number</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Supplier</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order Date</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expected Delivery</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reminder Types</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Days Pending</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total (BDT)</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Reminder</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($purchaseOrders as $po)
                    @php
                        $rowClass = $po->is_overdue ? 'bg-red-50' : ($po->days_pending >= 7 ? 'bg-yellow-50' : '');
                    @endphp
                    <tr class="{{ $rowClass }} hover:bg-opacity-80 smooth-transition">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <a href="{{ route('purchase-orders.show', $po->id) }}" class="text-sm font-medium text-orange-600 hover:text-orange-900 font-mono">
                                {{ $po->po_number }}
                            </a>
                            @if($po->is_overdue)
                                <span class="ml-2 text-xs font-medium text-red-600">
                                    <i class="fas fa-exclamation-triangle"></i> OVERDUE
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $po->supplier->name ?? 'N/A' }}</div>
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
                                $colorClass = $statusColors[$po->status] ?? 'bg-gray-100 text-gray-800';
                            @endphp
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $colorClass }}">
                                {{ ucfirst(str_replace('_', ' ', $po->status)) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-500">{{ $po->order_date->format('Y-m-d') }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-500">
                                {{ $po->expected_delivery_date ? $po->expected_delivery_date->format('Y-m-d') : 'Not set' }}
                            </div>
                            @if($po->is_overdue)
                                <div class="text-xs font-medium text-red-600 mt-1">
                                    ({{ $po->overdue_days }} days overdue)
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex flex-wrap gap-1">
                                @if($po->needs_delivery_reminder ?? false)
                                    <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded bg-blue-100 text-blue-800">Delivery</span>
                                @endif
                                @if($po->needs_due_reminder ?? false)
                                    <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded bg-amber-100 text-amber-800">Due</span>
                                @endif
                                @if($po->needs_renewal_reminder ?? false)
                                    <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded bg-emerald-100 text-emerald-800">Renewal</span>
                                @endif
                                @if(!($po->needs_delivery_reminder ?? false) && !($po->needs_due_reminder ?? false) && !($po->needs_renewal_reminder ?? false))
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium {{ $po->days_pending >= 7 ? 'text-red-600' : 'text-gray-900' }}">
                                {{ $po->days_pending }} days
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-semibold text-gray-900">{{ number_format($po->total_amount, 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-500">
                                @if($po->last_reminder)
                                    <i class="fas fa-check-circle text-green-500 mr-1"></i>
                                    {{ $po->last_reminder->sent_at->diffForHumans() }}
                                @else
                                    <span class="text-gray-400"><i class="fas fa-times-circle mr-1"></i>Never</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex items-center space-x-3">
                                <a href="{{ route('purchase-orders.show', $po->id) }}" class="text-orange-600 hover:text-orange-900" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('purchase-orders.reminder-history', $po->id) }}" class="text-blue-600 hover:text-blue-900" title="Reminder History">
                                    <i class="fas fa-history"></i>
                                </a>
                                <form action="{{ route('purchase-orders.reminders.send', $po->id) }}" method="POST" class="inline send-reminder-form" data-po-number="{{ $po->po_number }}">
                                    @csrf
                                    <button type="submit" class="text-green-600 hover:text-green-900" title="Send Reminder">
                                        <i class="fas fa-paper-plane"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="px-6 py-4 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center py-8">
                                <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                                </svg>
                                <p class="text-lg text-gray-600 font-semibold mb-2">No Pending Reminders</p>
                                <p class="text-sm text-gray-500">All purchase orders are up to date!</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $purchaseOrders->appends(request()->query())->links() }}
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-dismiss alerts
        const successAlert = document.getElementById('alert-success');
        if (successAlert) {
            setTimeout(() => { successAlert.classList.add('hidden'); }, 5000);
        }
        const errorAlert = document.getElementById('alert-error');
        if (errorAlert) {
            setTimeout(() => { errorAlert.classList.add('hidden'); }, 5000);
        }
        // Styled confirmation for Send Reminder
        document.querySelectorAll('.send-reminder-form').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                var poNumber = form.getAttribute('data-po-number') || '';
                if (typeof window.showConfirm === 'function') {
                    window.showConfirm('Send reminder for PO #' + poNumber + '?', function(ok) {
                        if (ok) form.submit();
                    });
                } else {
                    if (confirm('Send reminder for PO #' + poNumber + '?')) form.submit();
                }
                return false;
            });
        });
    });
</script>
@endsection
