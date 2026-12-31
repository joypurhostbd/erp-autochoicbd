<div class="space-y-6">
    <!-- Payments Header -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-200">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-green-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-money-bill-wave text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Payment History</h2>
                    <p class="text-sm text-gray-600">All payments made to {{ $supplier->name }}</p>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        @php
            $totalPaymentAmount = $allPayments->sum('amount');
        @endphp
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div class="text-center p-4 rounded-lg bg-green-50 border border-green-200">
                <p class="text-xs font-medium text-green-700 mb-1">Total Paid</p>
                <p class="text-xl font-bold text-green-800">{{ number_format($totalPaid, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
            </div>
            <div class="text-center p-4 rounded-lg bg-red-50 border border-red-200">
                <p class="text-xs font-medium text-red-700 mb-1">Balance Due</p>
                <p class="text-xl font-bold text-red-800">{{ number_format($actualBalanceDue, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
            </div>
            <div class="text-center p-4 rounded-lg bg-blue-50 border border-blue-200">
                <p class="text-xs font-medium text-blue-700 mb-1">Total Purchases</p>
                <p class="text-xl font-bold text-blue-800">{{ number_format($totalPurchases, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
            </div>
        </div>

        <!-- Filter -->
        <div class="flex items-center gap-3 mb-4">
            <label class="text-xs font-medium text-gray-500">Filter by method:</label>
            <select id="paymentMethodFilter" onchange="filterSupplierPayments()" class="rounded-lg border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 text-sm">
                <option value="">All Methods</option>
                <option value="cash">Cash</option>
                <option value="card">Card</option>
                <option value="bkash">bKash</option>
                <option value="nagad">Nagad</option>
                <option value="rocket">Rocket</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="cheque">Cheque</option>
            </select>
        </div>

        <!-- Payments Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-300">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Date</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Payment #</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">PO #</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Amount</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Method</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Reference</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse($allPayments as $payment)
                    <tr class="hover:bg-gray-50 payment-row" data-method="{{ $payment->payment_method }}">
                        <td class="whitespace-nowrap py-3 pl-4 pr-3 text-sm text-gray-500 sm:pl-6">
                            {{ $payment->paid_at ? $payment->paid_at->format('M d, Y H:i') : $payment->created_at->format('M d, Y H:i') }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm font-medium text-gray-900">
                            {{ $payment->payment_number ?? 'PAY-' . $payment->id }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm">
                            @if($payment->purchaseOrder)
                            <a href="{{ route('purchase-orders.show', $payment->purchaseOrder->id) }}" class="text-indigo-600 hover:text-indigo-900">
                                {{ $payment->purchaseOrder->po_number }}
                            </a>
                            @else
                            <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm text-right font-medium text-green-600">
                            {{ number_format($payment->amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-500">
                            @if($payment->payment_method)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700">
                                    {{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}
                                </span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-500">
                            {{ $payment->reference_number ?: '-' }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm">
                            <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5
                                @if($payment->status === 'completed') bg-green-100 text-green-800
                                @elseif($payment->status === 'pending') bg-yellow-100 text-yellow-800
                                @elseif($payment->status === 'failed') bg-red-100 text-red-800
                                @else bg-gray-100 text-gray-800
                                @endif">{{ ucfirst($payment->status) }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-sm text-gray-500">
                            <i class="fas fa-money-bill-wave text-3xl text-gray-300 mb-3 block"></i>
                            No payment records found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($allPayments->hasPages())
        <div class="mt-4">
            {{ $allPayments->links() }}
        </div>
        @endif
    </div>
</div>

<script>
function filterSupplierPayments() {
    var method = document.getElementById('paymentMethodFilter').value;
    document.querySelectorAll('.payment-row').forEach(function(row) {
        row.style.display = (!method || row.dataset.method === method) ? '' : 'none';
    });
}
</script>
