<div class="space-y-6">
    <!-- Orders Header & Filters Card -->
    <div class="bg-white rounded-xl shadow-2xs border border-slate-200/90 p-6">
        <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100 flex-wrap gap-2">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-slate-100 text-slate-700 rounded-xl flex items-center justify-center border border-slate-200 shadow-2xs">
                    <i class="fas fa-shopping-cart text-sm"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900">All Sales Orders</h2>
                    <p class="text-2xs text-slate-500">Chronological history of all sales orders registered for {{ $customer->name }}</p>
                </div>
            </div>
        </div>

        <!-- Filters Form -->
        <form id="ordersFilterForm" class="flex flex-wrap items-end gap-3 mb-5 p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            <div>
                <label class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">Status</label>
                <select id="orderStatusFilter" class="rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-1.5">
                    <option value="">All Statuses</option>
                    <option value="completed">Completed</option>
                    <option value="pending">Pending</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="refunded">Refunded</option>
                </select>
            </div>
            <div>
                <label class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">Payment</label>
                <select id="orderPaymentFilter" class="rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-1.5">
                    <option value="">All Payments</option>
                    <option value="paid">Paid</option>
                    <option value="partial">Partial</option>
                    <option value="pending">Unpaid</option>
                </select>
            </div>
            <div>
                <label class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">From Date</label>
                <input type="date" id="orderDateFrom" class="rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-1.5">
            </div>
            <div>
                <label class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">To Date</label>
                <input type="date" id="orderDateTo" class="rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-1.5">
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="filterOrders()" class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer">
                    <i class="fas fa-filter mr-1 text-3xs"></i> Filter
                </button>
                <button type="button" onclick="resetOrderFilters()" class="px-3 py-1.5 border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 text-xs font-semibold rounded-xl transition-colors cursor-pointer">
                    Reset
                </button>
            </div>
        </form>

        <!-- Orders Table -->
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs" id="ordersTable">
                <thead class="bg-slate-50 text-2xs font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="py-3 px-4">Order Number</th>
                        <th scope="col" class="px-3 py-3">Date</th>
                        <th scope="col" class="px-3 py-3">Salesperson</th>
                        <th scope="col" class="px-3 py-3 text-right">Gross Total</th>
                        <th scope="col" class="px-3 py-3 text-right">Paid</th>
                        <th scope="col" class="px-3 py-3 text-right">Refunded</th>
                        <th scope="col" class="px-3 py-3 text-right">Due</th>
                        <th scope="col" class="px-3 py-3">Status</th>
                        <th scope="col" class="px-3 py-3">Payment</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white text-slate-700" id="ordersTableBody">
                    @php
                        $allOrders = $customer->salesOrders()->with(['salesperson', 'warehouse'])->orderBy('order_date', 'desc')->paginate(50);
                    @endphp
                    @forelse($allOrders as $order)
                    @php
                        $refAmount = $order->totalRefundedAmount();
                        $effPayStatus = $order->effectivePaymentStatus();
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition-colors order-row"
                        data-status="{{ $order->status }}"
                        data-payment="{{ $effPayStatus }}"
                        data-date="{{ $order->order_date ? $order->order_date->format('Y-m-d') : '' }}">
                        <td class="whitespace-nowrap py-3 px-4 font-mono font-bold text-orange-600">
                            <a href="{{ route('sales-orders.show', $order->id) }}" class="hover:underline">{{ $order->order_number }}</a>
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-slate-600">{{ $order->order_date ? $order->order_date->format('M d, Y') : '—' }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-slate-600">{{ $order->salesperson->name ?? $order->creator->name ?? '—' }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-slate-900 text-right font-mono font-semibold">{{ number_format($order->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-emerald-700 text-right font-mono font-semibold">{{ number_format($order->paid_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-right font-mono font-semibold text-orange-600">
                            @if($refAmount > 0)
                                -{{ number_format($refAmount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                            @else
                                <span class="text-slate-300 font-normal">—</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-right font-mono font-bold {{ $order->due_amount > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                            {{ $order->due_amount > 0 ? number_format($order->due_amount, 2) . ' ' . ($storeCurrency ?? 'BDT') : '—' }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-3">
                            @php
                                $st = $order->status;
                                $stClass = match($st) {
                                    'completed' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'pending' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    'cancelled', 'voided' => 'bg-rose-50 text-rose-800 border-rose-200',
                                    default => 'bg-slate-100 text-slate-800 border-slate-200',
                                };
                            @endphp
                            <span class="inline-flex rounded-full px-2 py-0.5 text-2xs font-semibold border {{ $stClass }}">
                                {{ ucfirst($st) }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-3 py-3">
                            @php
                                $payClass = match($effPayStatus) {
                                    'paid' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'partial' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    'refunded', 'partially_refunded' => 'bg-orange-50 text-orange-800 border-orange-200',
                                    default => 'bg-rose-50 text-rose-800 border-rose-200',
                                };
                            @endphp
                            <span class="inline-flex rounded-full px-2 py-0.5 text-2xs font-semibold border {{ $payClass }}">
                                {{ $order->effectivePaymentStatusLabel() }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center text-xs text-slate-500">
                            <i class="fas fa-shopping-cart text-2xl text-slate-300 mb-2 block"></i>
                            No sales orders registered yet for this customer.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($allOrders->hasPages())
        <div class="mt-4">
            {{ $allOrders->links() }}
        </div>
        @endif

        <!-- Order Summary Aggregates -->
        @php
            $custTotalRefunded = $customer->totalRefundedAmount();
            $custGrossRevenue = (float) $allOrders->sum('total_amount');
            $custNetRevenue = max(0, $custGrossRevenue - $custTotalRefunded);
        @endphp
        <div class="mt-5 pt-4 border-t border-slate-100 grid grid-cols-2 sm:grid-cols-4 gap-4 text-center">
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                <p class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Total Orders</p>
                <p class="text-lg font-bold text-slate-900 font-mono mt-0.5">{{ number_format($allOrders->total()) }}</p>
            </div>
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                <p class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Gross Orders Value</p>
                <p class="text-lg font-bold text-slate-900 font-mono mt-0.5">{{ number_format($custGrossRevenue, 2) }} <span class="text-2xs font-normal">{{ $storeCurrency ?? 'BDT' }}</span></p>
            </div>
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                <p class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Total Refunded</p>
                <p class="text-lg font-bold text-orange-600 font-mono mt-0.5">{{ number_format($custTotalRefunded, 2) }} <span class="text-2xs font-normal">{{ $storeCurrency ?? 'BDT' }}</span></p>
            </div>
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                <p class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Net Retained Revenue</p>
                <p class="text-lg font-bold text-emerald-700 font-mono mt-0.5">{{ number_format($custNetRevenue, 2) }} <span class="text-2xs font-normal">{{ $storeCurrency ?? 'BDT' }}</span></p>
            </div>
        </div>
    </div>
</div>

<script>
function filterOrders() {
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

function resetOrderFilters() {
    document.getElementById('orderStatusFilter').value = '';
    document.getElementById('orderPaymentFilter').value = '';
    document.getElementById('orderDateFrom').value = '';
    document.getElementById('orderDateTo').value = '';
    document.querySelectorAll('.order-row').forEach(function(row) { row.style.display = ''; });
}
</script>
