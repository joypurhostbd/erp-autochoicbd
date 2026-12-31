@extends('layouts.app')

@section('title', 'Purchase Orders')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-file-invoice-dollar text-white text-2xl"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Purchase Orders</h1>
                <p class="text-sm text-gray-600 mt-1">Cost &amp; tax breakdown tracking</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('purchase-orders.reminders') }}" class="inline-flex items-center px-4 py-2 border border-yellow-400 rounded-lg shadow-sm text-sm font-medium text-yellow-800 bg-yellow-50 hover:bg-yellow-100 smooth-transition" title="View scheduled reminders: delivery, payment due, renewal">
                <i class="fas fa-bell mr-2"></i> PO Reminders
            </a>
            <a href="{{ route('purchase-orders.create') }}" class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-base font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition transform hover:scale-[1.02]">
                <i class="fas fa-plus mr-2"></i> Create Purchase Order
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
        <form method="GET" action="{{ route('purchase-orders.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-3 lg:grid-cols-4">
                <div>
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-search mr-1 text-gray-400"></i>Search
                    </label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="PO number or supplier..." 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-info-circle mr-1 text-gray-400"></i>Status
                    </label>
                    <select name="status" id="status" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="">All Statuses</option>
                        <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="partially_received" {{ request('status') == 'partially_received' ? 'selected' : '' }}>Partially Received</option>
                        <option value="received" {{ request('status') == 'received' ? 'selected' : '' }}>Received</option>
                        <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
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
                    <label for="warehouse_id" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-warehouse mr-1 text-gray-400"></i>Warehouse
                    </label>
                    <select name="warehouse_id" id="warehouse_id" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="date_from" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-calendar-alt mr-1 text-gray-400"></i>Date From
                    </label>
                    <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>

                <div>
                    <label for="date_to" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-calendar-alt mr-1 text-gray-400"></i>Date To
                    </label>
                    <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>
            </div>

            <div class="flex justify-end space-x-3">
                <a href="{{ route('purchase-orders.index') }}" class="inline-flex items-center px-5 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                    <i class="fas fa-times mr-2"></i> Clear
                </a>
                <button type="submit" class="inline-flex items-center px-5 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                    <i class="fas fa-filter mr-2"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Purchase Orders Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-gray-100">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-list text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Purchase Orders List</h2>
                        <p class="text-sm text-gray-600 mt-1">
                            <span class="font-semibold">{{ $purchaseOrders->total() }}</span> total orders
                            @if($purchaseOrders->currentPage() > 1)
                                | Page {{ $purchaseOrders->currentPage() }} of {{ $purchaseOrders->lastPage() }}
                            @endif
                        </p>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    @php
                        $currentParams = request()->all();
                    @endphp
                    <a href="{{ route('purchase-orders.preview', $currentParams) }}" target="_blank" 
                       class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg text-xs font-semibold hover:bg-blue-200 transition-colors">
                        <i class="fas fa-eye mr-1"></i>Preview
                    </a>
                    <a href="{{ route('purchase-orders.export', $currentParams) }}" 
                       class="inline-flex items-center px-3 py-1.5 bg-green-100 text-green-700 rounded-lg text-xs font-semibold hover:bg-green-200 transition-colors">
                        <i class="fas fa-file-pdf mr-1"></i>Export PDF
                    </a>
                </div>
            </div>
        </div>
        <div class="purchase-orders-table-scroll-wrapper">
            <div id="purchase-orders-table-top-scroll" class="overflow-x-auto overflow-y-hidden border-b border-gray-100" style="height: 14px; scrollbar-width: thin;">
                <div id="purchase-orders-table-top-spacer" style="height: 1px; min-width: 0;"></div>
            </div>
            <div id="purchase-orders-table-body-scroll" class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                    <tr>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-hashtag mr-2 text-gray-500"></i> PO Number</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-truck mr-2 text-gray-500"></i> Supplier</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-warehouse mr-2 text-gray-500"></i> Warehouse</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-calendar mr-2 text-gray-500"></i> Order Date</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-calendar-check mr-2 text-gray-500"></i> Expected</th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-calculator mr-2 text-gray-500"></i> Subtotal</th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-percent mr-2 text-gray-500"></i> Tax</th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-tag mr-2 text-gray-500"></i> Disc.</th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-shipping-fast mr-2 text-gray-500"></i> Ship.</th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-coins mr-2 text-gray-500"></i> Total ({{ $storeCurrency ?? 'BDT' }})</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-money-bill-wave mr-2 text-gray-500"></i> Paid/Due</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-info-circle mr-2 text-gray-500"></i> Status</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider"><i class="fas fa-cog mr-2 text-gray-500"></i> Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($purchaseOrders as $order)
                    <tr class="hover:bg-gray-50 smooth-transition">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <a href="{{ route('purchase-orders.show', $order->id) }}" class="text-sm font-medium text-orange-600 hover:text-orange-900 font-mono">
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
                            <div class="text-sm text-gray-500">
                                {{ $order->expected_delivery_date ? $order->expected_delivery_date->format('Y-m-d') : '—' }}
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-700 tabular-nums">{{ number_format($order->subtotal ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-700 tabular-nums">{{ number_format($order->tax_amount ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-700 tabular-nums">{{ number_format($order->discount_amount ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-700 tabular-nums">{{ number_format($order->shipping_cost ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-semibold text-gray-900 tabular-nums">{{ number_format($order->total_amount, 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($order->status === 'received')
                                <div class="text-sm">
                                    <div class="text-green-600 font-medium">{{ number_format($order->paid_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                                    @if($order->due_amount > 0)
                                        <div class="text-red-600 text-xs">Due: {{ number_format($order->due_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                                    @else
                                        <div class="text-gray-500 text-xs">Fully Paid</div>
                                    @endif
                                </div>
                            @else
                                <div class="text-sm text-gray-400">-</div>
                            @endif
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
                                $colorClass = $statusColors[$order->status] ?? 'bg-gray-100 text-gray-800';
                            @endphp
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $colorClass }}">
                                {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex items-center space-x-3">
                                <a href="{{ route('purchase-orders.show', $order->id) }}" class="text-orange-600 hover:text-orange-900" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @if(in_array($order->status, ['draft', 'pending']))
                                    <a href="{{ route('purchase-orders.edit', $order->id) }}" class="text-blue-600 hover:text-blue-900" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" onclick="showDeleteModal('{{ $order->id }}', '{{ addslashes($order->po_number) }}')" class="text-red-600 hover:text-red-900" title="Delete">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endif
                                @if($order->status === 'received' && $order->due_amount > 0)
                                    <a href="{{ route('purchase-orders.show', $order->id) }}#payment" class="text-orange-600 hover:text-orange-900" title="Make Payment">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="13" class="px-6 py-4 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center py-8">
                                <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <p class="text-lg text-gray-600 font-semibold mb-2">No Purchase Orders Found</p>
                                <p class="text-sm text-gray-500 mb-4">Get started by creating your first purchase order.</p>
                                <a href="{{ route('purchase-orders.create') }}" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                                    <i class="fas fa-plus mr-2"></i> Create Purchase Order
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $purchaseOrders->appends(request()->query())->links() }}
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center z-50 opacity-0 invisible transition-all duration-300 ease-in-out">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 transform scale-90 transition-all duration-300 ease-in-out">
        <div class="bg-gradient-to-r from-red-500 to-orange-500 text-white px-6 py-4 rounded-t-xl flex items-center justify-between">
            <h3 class="text-xl font-bold flex items-center">
                <i class="fas fa-exclamation-triangle mr-3"></i> Delete Purchase Order
            </h3>
            <button type="button" class="text-white hover:text-gray-100" onclick="closeDeleteModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-6">
            <p class="text-gray-700 mb-4">Are you sure you want to delete Purchase Order "<strong id="deletePONumber" class="text-gray-900"></strong>"?</p>
            <p class="text-sm text-red-600 font-medium mb-4 flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i> This action cannot be undone.
            </p>
            <div class="bg-red-50 border-l-4 border-red-400 text-red-700 p-3 rounded-lg mb-6">
                <div class="flex items-center">
                    <i class="fas fa-info-circle text-red-500 mr-2"></i>
                    <p class="text-xs">Only draft purchase orders can be deleted. This will permanently remove all associated data.</p>
                </div>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeDeleteModal()" class="px-5 py-2.5 bg-gray-300 text-gray-800 rounded-lg font-semibold hover:bg-gray-400 transition-colors smooth-transition">
                    Cancel
                </button>
                <form id="deletePOForm" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-5 py-2.5 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg font-semibold hover:from-red-700 hover:to-red-800 transition-all smooth-transition">
                        <i class="fas fa-trash-alt mr-2"></i> Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Auto-dismiss alerts
    document.addEventListener('DOMContentLoaded', function() {
        const successAlert = document.getElementById('alert-success');
        if (successAlert) {
            setTimeout(() => {
                successAlert.classList.add('hidden');
            }, 5000);
        }
        const errorAlert = document.getElementById('alert-error');
        if (errorAlert) {
            setTimeout(() => {
                errorAlert.classList.add('hidden');
            }, 5000);
        }
    });

    // Delete Modal Logic
    const deleteModal = document.getElementById('deleteModal');
    const deletePOForm = document.getElementById('deletePOForm');
    const deletePONumberElement = document.getElementById('deletePONumber');

    function showDeleteModal(poId, poNumber) {
        deletePONumberElement.textContent = poNumber;
        deletePOForm.action = `/purchase-orders/${poId}`;
        deleteModal.classList.remove('opacity-0', 'invisible');
        deleteModal.classList.add('opacity-100', 'visible');
        deleteModal.querySelector('.transform').classList.remove('scale-90');
        deleteModal.querySelector('.transform').classList.add('scale-100');
        document.body.classList.add('overflow-hidden');
    }

    function closeDeleteModal() {
        deleteModal.classList.remove('opacity-100', 'visible');
        deleteModal.classList.add('opacity-0', 'invisible');
        deleteModal.querySelector('.transform').classList.remove('scale-100');
        deleteModal.querySelector('.transform').classList.add('scale-90');
        document.body.classList.remove('overflow-hidden');
    }

    // Close modal on escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && deleteModal.classList.contains('visible')) {
            closeDeleteModal();
        }
    });

    // Close modal on outside click
    deleteModal.addEventListener('click', function(event) {
        if (event.target === deleteModal) {
            closeDeleteModal();
        }
    });

    // Table top scroller: keep horizontal scroll in sync
    function syncPurchaseOrdersTableScroller() {
        const topScroll = document.getElementById('purchase-orders-table-top-scroll');
        const bodyScroll = document.getElementById('purchase-orders-table-body-scroll');
        const spacer = document.getElementById('purchase-orders-table-top-spacer');
        if (!topScroll || !bodyScroll || !spacer) return;
        const table = bodyScroll.querySelector('table');
        if (table) spacer.style.minWidth = table.scrollWidth + 'px';
        function syncFromBody() { topScroll.scrollLeft = bodyScroll.scrollLeft; }
        function syncFromTop() { bodyScroll.scrollLeft = topScroll.scrollLeft; }
        bodyScroll.removeEventListener('scroll', syncFromBody);
        topScroll.removeEventListener('scroll', syncFromTop);
        bodyScroll.addEventListener('scroll', syncFromBody);
        topScroll.addEventListener('scroll', syncFromTop);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', syncPurchaseOrdersTableScroller);
    } else {
        syncPurchaseOrdersTableScroller();
    }
</script>
@endsection
