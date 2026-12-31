@extends('layouts.app')

@section('title', 'EMI Overdue Report')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
        <a href="{{ route('emi.index') }}" class="hover:text-orange-600 transition-colors">EMI Collection</a>
        <i class="fas fa-chevron-right text-gray-400 text-xs"></i>
        <span class="text-gray-900 font-medium">Overdue Report</span>
    </nav>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-8 gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 flex items-center">
                <span class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-red-500 to-rose-500 text-white shadow-lg mr-4">
                    <i class="fas fa-exclamation-triangle text-xl"></i>
                </span>
                EMI Overdue Report
            </h1>
            <p class="mt-2 text-sm text-gray-500 ml-16">Installments past due date requiring immediate follow-up</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('emi.index') }}" class="inline-flex items-center rounded-xl border-2 border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 transition-all duration-200">
                <i class="fas fa-wallet mr-2"></i>
                Back to EMI Collection
            </a>
            <a href="{{ route('emi.reports.active') }}" class="inline-flex items-center rounded-xl border-2 border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-all">Active</a>
            <a href="{{ route('emi.reports.completed') }}" class="inline-flex items-center rounded-xl border-2 border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-all">Completed</a>
            <a href="{{ route('emi.reports.profit') }}" class="inline-flex items-center rounded-xl border-2 border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-all">EMI Profit</a>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        @if($installments->isEmpty())
            <div class="p-16 text-center">
                <div class="w-20 h-20 mx-auto rounded-2xl bg-gradient-to-br from-emerald-100 to-teal-100 flex items-center justify-center mb-6">
                    <i class="fas fa-check-circle text-4xl text-emerald-400"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">No overdue installments!</h3>
                <p class="text-gray-500 max-w-sm mx-auto mb-8">All customer EMI installments are up to date with zero defaults.</p>
                <a href="{{ route('emi.index') }}" class="inline-flex items-center rounded-xl bg-gradient-to-r from-orange-500 to-orange-600 px-6 py-3 text-sm font-semibold text-white shadow-lg hover:from-orange-600 hover:to-orange-700 transition-all">
                    <i class="fas fa-wallet mr-2"></i>
                    EMI Collection
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead>
                        <tr class="bg-gradient-to-r from-gray-50 to-slate-50">
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Order</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Customer & Phone</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Installment</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Due date</th>
                            <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Remaining Due</th>
                            <th scope="col" class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @foreach($installments as $inst)
                            <tr class="hover:bg-red-50/50 transition-colors">
                                <td class="px-6 py-4">
                                    <a href="{{ route('sales-orders.show', $inst->sales_order_id) }}" class="font-semibold text-orange-600 hover:text-orange-700 hover:underline">
                                        {{ $inst->salesOrder->order_number ?? '—' }}
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900">{{ $inst->salesOrder->customer->name ?? 'Walk-in' }}</div>
                                    @if($inst->salesOrder->customer && $inst->salesOrder->customer->phone)
                                        <a href="tel:{{ $inst->salesOrder->customer->phone }}" class="text-xs text-blue-600 hover:underline flex items-center gap-1 mt-0.5">
                                            <i class="fas fa-phone text-2xs"></i>
                                            <span>{{ $inst->salesOrder->customer->phone }}</span>
                                        </a>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-lg bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-800">
                                        #{{ $inst->installment_number }}
                                        @if($inst->status === \App\Modules\Sales\Models\EmiInstallment::STATUS_PARTIALLY_PAID)
                                            (Part)
                                        @endif
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm font-medium text-red-600">
                                    {{ $inst->due_date ? $inst->due_date->format('M d, Y') : '—' }}
                                    <div class="text-2xs text-red-500 font-normal mt-0.5">
                                        {{ $inst->due_date ? $inst->due_date->diffForHumans() : '' }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-right font-bold text-gray-900">
                                    {{ number_format($inst->remainingAmount(), 2) }} BDT
                                    @if((float)$inst->paid_amount > 0)
                                        <div class="text-2xs text-gray-400 font-normal">Paid: {{ number_format($inst->paid_amount, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <button type="button" 
                                        onclick="openPayModal({{ $inst->sales_order_id }}, {{ $inst->id }}, '{{ $inst->due_date ? $inst->due_date->format('Y-m-d') : '' }}', {{ $inst->remainingAmount() }}, '{{ $inst->amount }}', '{{ $inst->paid_amount }}')"
                                        class="inline-flex items-center px-3 py-1.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors gap-1">
                                        <i class="fas fa-hand-holding-usd"></i>
                                        <span>Collect Due</span>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100">{{ $installments->links() }}</div>
        @endif
    </div>
</div>

{{-- Pay Installment Modal --}}
<div id="payEmiModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-md w-full overflow-hidden border border-gray-100">
            <div class="px-6 py-5 border-b border-gray-100 bg-gradient-to-r from-orange-50 to-amber-50 flex items-center justify-between">
                <h3 class="text-lg font-bold text-gray-900 flex items-center">
                    <span class="flex items-center justify-center w-10 h-10 rounded-xl bg-orange-100 text-orange-600 mr-3">
                        <i class="fas fa-money-bill-wave"></i>
                    </span>
                    Pay Overdue Installment
                </h3>
                <button type="button" onclick="closePayModal()" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-white/60 flex items-center justify-center transition-colors cursor-pointer" aria-label="Close">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form id="payEmiForm" class="p-6">
                <input type="hidden" id="pay_order_id" name="order_id">
                <input type="hidden" id="pay_installment_id" name="installment_id">
                <div class="text-xs text-gray-600 mb-4 rounded-xl bg-gray-50 p-3 space-y-1">
                    <div class="flex justify-between">
                        <span>Due Date:</span>
                        <span id="pay_due_date" class="font-semibold text-gray-900"></span>
                    </div>
                    <div class="flex justify-between">
                        <span>Installment Total:</span>
                        <span id="pay_total_display" class="font-medium text-gray-700"></span>
                    </div>
                    <div class="flex justify-between text-amber-800 font-semibold pt-1 border-t border-gray-200">
                        <span>Remaining Due:</span>
                        <span><span id="pay_amount_display"></span> BDT</span>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Amount to Pay (BDT)</label>
                        <input type="number" id="pay_amount" name="amount" step="0.01" min="0.01" required 
                            class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm transition-colors font-mono">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Payment Method</label>
                        <select id="pay_method" name="payment_method" required class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm transition-colors">
                            <option value="cash">Cash (নগদ টাকা)</option>
                            <option value="bkash">bKash (বিকাশ)</option>
                            <option value="nagad">Nagad (নগদ)</option>
                            <option value="rocket">Rocket (রকেট)</option>
                            <option value="card">Debit / Credit Card</option>
                            @foreach($banks ?? [] as $bank)
                                <option value="bank_{{ $bank->id }}">{{ $bank->name }} (Bank)</option>
                            @endforeach
                            <option value="sslcommerz">SSLCommerz</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Reference / TrxID (optional)</label>
                        <input type="text" id="pay_ref" name="reference_number" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm transition-colors" placeholder="e.g. bKash TrxID, Bank Cheque #">
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closePayModal()" class="px-5 py-2.5 border-2 border-gray-200 rounded-xl text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors">Cancel</button>
                    <button type="submit" class="inline-flex items-center px-5 py-2.5 rounded-xl bg-gradient-to-r from-orange-500 to-orange-600 text-white text-sm font-semibold shadow-lg hover:from-orange-600 hover:to-orange-700 transition-all">
                        <i class="fas fa-check mr-2"></i>
                        Record Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Receipt Success Modal --}}
<div id="receiptSuccessModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-sm w-full p-6 text-center">
            <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center text-2xl mb-4">
                <i class="fas fa-check"></i>
            </div>
            <h3 class="text-lg font-bold text-gray-900 mb-1">Payment Successful!</h3>
            <p class="text-sm text-gray-500 mb-6" id="receiptSuccessMessage">EMI installment payment recorded & General Ledger updated.</p>
            <div class="flex flex-col gap-2">
                <a id="receiptPrintLink" href="#" target="_blank" class="w-full py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-semibold rounded-xl text-sm shadow-md transition-colors flex items-center justify-center gap-2">
                    <i class="fas fa-print"></i>
                    <span>Print Money Receipt</span>
                </a>
                <button type="button" onclick="window.location.reload()" class="w-full py-2.5 border border-gray-200 text-gray-700 hover:bg-gray-50 font-semibold rounded-xl text-sm transition-colors">
                    Close & Refresh
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function openPayModal(orderId, installmentId, dueDate, remainingAmount, totalAmount, paidAmount) {
    const rem = parseFloat(remainingAmount || 0);
    const tot = parseFloat(totalAmount || 0);
    const paid = parseFloat(paidAmount || 0);

    document.getElementById('pay_order_id').value = orderId;
    document.getElementById('pay_installment_id').value = installmentId;
    document.getElementById('pay_due_date').textContent = dueDate || '—';
    document.getElementById('pay_total_display').textContent = tot.toFixed(2) + ' (Paid: ' + paid.toFixed(2) + ')';
    document.getElementById('pay_amount_display').textContent = rem.toFixed(2);
    document.getElementById('pay_amount').value = rem.toFixed(2);
    document.getElementById('pay_amount').max = rem.toFixed(2);
    document.getElementById('payEmiModal').classList.remove('hidden');
}

function closePayModal() {
    document.getElementById('payEmiModal').classList.add('hidden');
}

document.getElementById('payEmiForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const orderId = document.getElementById('pay_order_id').value;
    const installmentId = document.getElementById('pay_installment_id').value;
    const form = this;
    const submitBtn = form.querySelector('button[type="submit"]');
    submitBtn.disabled = true;

    try {
        const payUrl = '{{ route("emi.pay-installment", ["orderId" => "__O__", "installmentId" => "__I__"]) }}'
            .replace('__O__', orderId).replace('__I__', installmentId);
        const res = await fetch(payUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                amount: parseFloat(document.getElementById('pay_amount').value),
                payment_method: document.getElementById('pay_method').value,
                reference_number: document.getElementById('pay_ref').value || null
            })
        });
        const data = await res.json().catch(() => ({}));
        if (data.success) {
            closePayModal();
            if (data.data && data.data.receipt_url) {
                document.getElementById('receiptPrintLink').href = data.data.receipt_url;
                document.getElementById('receiptSuccessMessage').textContent = data.message;
                document.getElementById('receiptSuccessModal').classList.remove('hidden');
            } else {
                window.location.reload();
            }
        } else {
            alert(data.message || 'Failed to record payment.');
            submitBtn.disabled = false;
        }
    } catch (err) {
        alert('Network error.');
        submitBtn.disabled = false;
    }
});
</script>
@endsection
