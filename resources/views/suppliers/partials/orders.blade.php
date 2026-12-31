<div class="space-y-6">
    <!-- Orders Header -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-200">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-shopping-cart text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">All Purchase Orders</h2>
                    <p class="text-sm text-gray-600">Complete order history for {{ $supplier->name }}</p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <form id="ordersFilterForm" class="flex flex-wrap items-end gap-4 mb-6">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                <select id="orderStatusFilter" class="rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    <option value="">All Statuses</option>
                    <option value="draft">Draft</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="partially_received">Partially Received</option>
                    <option value="received">Received</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Payment</label>
                <select id="orderPaymentFilter" class="rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    <option value="">All</option>
                    <option value="paid">Paid</option>
                    <option value="partial">Partial</option>
                    <option value="pending">Unpaid</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">From</label>
                <input type="date" id="orderDateFrom" class="rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">To</label>
                <input type="date" id="orderDateTo" class="rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
            </div>
            <button type="button" onclick="filterSupplierOrders()" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Filter</button>
            <button type="button" onclick="resetSupplierOrderFilters()" class="px-4 py-2 border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-50">Reset</button>
        </form>

        <!-- Orders Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-300" id="supplierOrdersTable">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">PO #</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Date</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Warehouse</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Amount</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Paid</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Due</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Status</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Payment</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white" id="supplierOrdersTableBody">
                    @forelse($allPurchaseOrders as $order)
                    @php
                        $paymentStatus = $order->due_amount <= 0 ? 'paid' : ($order->paid_amount > 0 ? 'partial' : 'pending');
                    @endphp
                    <tr class="hover:bg-gray-50 order-row"
                        data-status="{{ $order->status }}"
                        data-payment="{{ $paymentStatus }}"
                        data-date="{{ $order->order_date->format('Y-m-d') }}">
                        <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">
                            <a href="{{ route('purchase-orders.show', $order->id) }}" class="text-indigo-600 hover:text-indigo-900">{{ $order->po_number }}</a>
                        </td>
                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $order->order_date->format('M d, Y') }}</td>
                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $order->warehouse->name ?? 'N/A' }}</td>
                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-900 text-right font-medium">{{ number_format($order->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                        <td class="whitespace-nowrap px-3 py-4 text-sm text-green-600 text-right">{{ number_format($order->paid_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                        <td class="whitespace-nowrap px-3 py-4 text-sm text-right {{ $order->due_amount > 0 ? 'text-red-600 font-bold' : 'text-gray-400' }}">
                            {{ $order->due_amount > 0 ? number_format($order->due_amount, 2) . ' ' . ($storeCurrency ?? 'BDT') : '-' }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-4 text-sm">
                            <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5
                                @if($order->status === 'received') bg-green-100 text-green-800
                                @elseif($order->status === 'approved') bg-blue-100 text-blue-800
                                @elseif($order->status === 'partially_received') bg-yellow-100 text-yellow-800
                                @elseif($order->status === 'pending') bg-yellow-100 text-yellow-800
                                @elseif($order->status === 'cancelled') bg-red-100 text-red-800
                                @else bg-gray-100 text-gray-800
                                @endif">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
                        </td>
                        <td class="whitespace-nowrap px-3 py-4 text-sm">
                            <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5
                                @if($paymentStatus === 'paid') bg-green-100 text-green-800
                                @elseif($paymentStatus === 'partial') bg-yellow-100 text-yellow-800
                                @else bg-red-100 text-red-800
                                @endif">{{ ucfirst($paymentStatus) }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-sm text-gray-500">
                            <i class="fas fa-shopping-cart text-3xl text-gray-300 mb-3 block"></i>
                            No purchase orders found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($allPurchaseOrders->hasPages())
        <div class="mt-4">
            {{ $allPurchaseOrders->links() }}
        </div>
        @endif

        <!-- Order Summary -->
        <div class="mt-4 pt-4 border-t border-gray-200 grid grid-cols-3 gap-4 text-center">
            <div>
                <p class="text-xs font-medium text-gray-500">Total Orders</p>
                <p class="text-lg font-bold text-gray-900">{{ $allPurchaseOrders->total() }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Total Amount</p>
                <p class="text-lg font-bold text-gray-900">{{ number_format($allPurchaseOrders->sum('total_amount'), 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Total Outstanding</p>
                <p class="text-lg font-bold text-red-600">{{ number_format($allPurchaseOrders->sum('due_amount'), 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
            </div>
        </div>
    </div>
</div>

<script>
function filterSupplierOrders() {
    var status = document.getElementById('orderStatusFilter').value;
    var payment = document.getElementById('orderPaymentFilter').value;
    var dateFrom = document.getElementById('orderDateFrom').value;
    var dateTo = document.getElementById('orderDateTo').value;
    var rows = document.querySelectorAll('.order-row');
    rows.forEach(function(row) {
        var show = true;
        if (status && row.dataset.status !== status) show = false;
        if (payment && row.dataset.payment !== payment) show = false;
        if (dateFrom && row.dataset.date < dateFrom) show = false;
        if (dateTo && row.dataset.date > dateTo) show = false;
        row.style.display = show ? '' : 'none';
    });
}

function resetSupplierOrderFilters() {
    document.getElementById('orderStatusFilter').value = '';
    document.getElementById('orderPaymentFilter').value = '';
    document.getElementById('orderDateFrom').value = '';
    document.getElementById('orderDateTo').value = '';
    document.querySelectorAll('.order-row').forEach(function(row) { row.style.display = ''; });
}
</script>
