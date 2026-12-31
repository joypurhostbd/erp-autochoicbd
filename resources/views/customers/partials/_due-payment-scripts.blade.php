<!-- Due Amount Payment Modal (Customer-level / Invoice Due / Opening Due) -->
@php
    $modalCurrency = $storeCurrency ?? 'BDT';
    $calcInvoiceDue = isset($dueOrders) ? (float) $dueOrders->sum('due_amount') : (float) \App\Modules\Sales\Models\SalesOrder::where('customer_id', $customer->id)->where('status', 'completed')->where('payment_status', '!=', 'paid')->sum('due_amount');
    $calcOpeningDue = (float) ($customer->due_balance ?? 0.0);
    $calcTotalDue = round($calcInvoiceDue + $calcOpeningDue, 2);
    $calcDueOrdersCount = isset($dueOrders) ? $dueOrders->count() : \App\Modules\Sales\Models\SalesOrder::where('customer_id', $customer->id)->where('status', 'completed')->where('payment_status', '!=', 'paid')->where('due_amount', '>', 0)->count();
    $custStoreCredit = (float) ($customer->store_credit_balance ?? 0.0);
@endphp
@if(auth()->user()?->hasPermission('customers.edit'))
<div id="dueAmountPaymentModal" style="display: none;" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full border border-slate-200 overflow-hidden my-8">
        <div class="p-6">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-orange-600 text-white flex items-center justify-center shadow-xs shrink-0">
                        <i class="fas fa-hand-holding-dollar text-base"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 leading-tight">Collect Due Payment</h3>
                        <p class="text-2xs text-slate-500 mt-0.5">{{ $customer->name }} &bull; #{{ $customer->id }} &bull; {{ $customer->phone ?? 'No phone' }}</p>
                    </div>
                </div>
                <button type="button" onclick="closeDueAmountPaymentModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer" aria-label="Close">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <!-- Financial KPI Summary Cards (3-Column Consolidated Layout matching sales orders) -->
            <div class="grid grid-cols-3 gap-2.5 mb-4 text-center">
                <div class="p-2.5 sm:p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 text-center flex flex-col justify-between">
                    <div>
                        <span class="block text-3xs font-bold text-emerald-800 uppercase tracking-wider mb-1">Invoice Due</span>
                        <div class="text-sm sm:text-base font-mono font-black text-emerald-950 my-0.5" id="kpiInvoiceDue">
                            {{ number_format($calcInvoiceDue, 2) }} {{ $modalCurrency }}
                        </div>
                    </div>
                    <div class="pt-1.5 mt-1 border-t border-emerald-200/70 text-3xs text-emerald-700 leading-tight">
                        <span>{{ $calcDueOrdersCount }} {{ $calcDueOrdersCount === 1 ? 'invoice' : 'invoices' }}</span>
                    </div>
                </div>
                <div class="p-2.5 sm:p-3 rounded-xl bg-amber-50/70 border border-amber-200 text-center flex flex-col justify-between">
                    <div>
                        <span class="block text-3xs font-bold text-amber-800 uppercase tracking-wider mb-1">Opening Due</span>
                        <div class="text-sm sm:text-base font-mono font-black text-amber-950 my-0.5" id="kpiOpeningDue">
                            {{ number_format($calcOpeningDue, 2) }} {{ $modalCurrency }}
                        </div>
                    </div>
                    <div class="pt-1.5 mt-1 border-t border-amber-200/70 text-3xs text-amber-800 leading-tight">
                        <span>Direct Ledger</span>
                    </div>
                </div>
                <div class="p-2.5 sm:p-3 rounded-xl bg-rose-50/70 border border-rose-200 text-center flex flex-col justify-between">
                    <div>
                        <span class="block text-3xs font-bold text-rose-800 uppercase tracking-wider mb-1">Total Due</span>
                        <div class="text-sm sm:text-base font-mono font-black text-rose-950 my-0.5" id="kpiTotalDue">
                            {{ number_format($calcTotalDue, 2) }} {{ $modalCurrency }}
                        </div>
                    </div>
                    <div class="pt-1.5 mt-1 border-t border-rose-200/70 text-3xs text-rose-800 leading-tight">
                        <span>Customer Total</span>
                    </div>
                </div>
            </div>

            <form action="{{ route('customers.pay-due', $customer) }}" method="POST" id="dueAmountPaymentForm" onsubmit="return handleDueFormSubmit(event)" class="space-y-3.5">
                @csrf
                
                <!-- Payment Allocation Option Cards (matching sales orders) -->
                <div>
                    <label class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Payment Allocation Option <span class="text-rose-500">*</span>
                    </label>
                    @php
                        $isOpeningDefault = ($calcInvoiceDue <= 0 && $calcOpeningDue > 0);
                    @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <label class="relative flex flex-col p-2.5 rounded-xl border {{ $isOpeningDefault ? 'border-slate-200 bg-white hover:border-orange-400' : 'border-orange-500 bg-orange-50/40 ring-1 ring-orange-500' }} cursor-pointer transition-all target-option-label" id="label_target_invoice_due">
                            <div class="flex items-center justify-between mb-0.5">
                                <span class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fas fa-file-invoice text-orange-600"></i> Invoice Due
                                </span>
                                <input type="radio" name="due_type" value="invoice_due" class="text-orange-600 focus:ring-orange-500" {{ !$isOpeningDefault ? 'checked' : '' }} onchange="updateDueAllocationMode('invoice_due')">
                            </div>
                            <span class="text-3xs text-slate-500 whitespace-nowrap truncate block">Orders FIFO &bull; Excess to opening</span>
                        </label>

                        <label class="relative flex flex-col p-2.5 rounded-xl border {{ $isOpeningDefault ? 'border-orange-500 bg-orange-50/40 ring-1 ring-orange-500' : 'border-slate-200 bg-white hover:border-orange-400' }} cursor-pointer transition-all target-option-label" id="label_target_opening_due">
                            <div class="flex items-center justify-between mb-0.5">
                                <span class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fas fa-book-open text-amber-600"></i> Opening Due
                                </span>
                                <input type="radio" name="due_type" value="opening_due" class="text-orange-600 focus:ring-orange-500" {{ $isOpeningDefault ? 'checked' : '' }} onchange="updateDueAllocationMode('opening_due')">
                            </div>
                            <span class="text-3xs text-slate-500 whitespace-nowrap truncate block">Direct ledger &bull; Excess to orders</span>
                        </label>
                    </div>
                </div>

                <!-- Quick Amount Preset Chips -->
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="text-3xs font-bold text-slate-400 uppercase tracking-wider mr-1">Quick Pay:</span>
                    @if($calcTotalDue > 0)
                    <button type="button" onclick="setDuePreset('smart_all', {{ $calcTotalDue }})" class="px-2.5 py-1 rounded-lg text-3xs font-bold bg-slate-900 text-white hover:bg-slate-800 transition-colors cursor-pointer">
                        Pay Total ({{ number_format($calcTotalDue, 2) }})
                    </button>
                    @endif
                    @if($calcInvoiceDue > 0)
                    <button type="button" onclick="setDuePreset('invoice_due', {{ $calcInvoiceDue }})" class="px-2.5 py-1 rounded-lg text-3xs font-bold bg-emerald-100 text-emerald-900 hover:bg-emerald-200 border border-emerald-300 transition-colors cursor-pointer">
                        Invoices ({{ number_format($calcInvoiceDue, 2) }})
                    </button>
                    @endif
                    @if($calcOpeningDue > 0)
                    <button type="button" onclick="setDuePreset('opening_due', {{ $calcOpeningDue }})" class="px-2.5 py-1 rounded-lg text-3xs font-bold bg-amber-100 text-amber-900 hover:bg-amber-200 border border-amber-300 transition-colors cursor-pointer">
                        Opening ({{ number_format($calcOpeningDue, 2) }})
                    </button>
                    @endif
                    @if($custStoreCredit > 0 && $calcTotalDue > 0)
                    <button type="button" onclick="applyStoreCreditPreset()" class="px-2.5 py-1 rounded-lg text-3xs font-bold bg-purple-100 text-purple-900 hover:bg-purple-200 border border-purple-300 transition-colors cursor-pointer flex items-center gap-1">
                        <i class="fas fa-wallet text-3xs"></i> Use Credit ({{ number_format(min($calcTotalDue, $custStoreCredit), 2) }})
                    </button>
                    @endif
                </div>

                <!-- Prominently Highlighted Payment Amount Input Box (matching sales-orders/41) -->
                <div class="p-3.5 sm:p-4 rounded-2xl bg-gradient-to-br from-orange-50/90 via-orange-50/30 to-amber-50/50 border-2 border-orange-500 shadow-sm transition-all focus-within:ring-4 focus-within:ring-orange-100 focus-within:border-orange-600">
                    <div class="flex items-center justify-between mb-2">
                        <label for="dueAmountPaymentAmount" class="text-xs font-black text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                            <span class="w-6 h-6 rounded-lg bg-orange-600 text-white flex items-center justify-center text-2xs shadow-2xs">
                                <i class="fas fa-hand-holding-dollar"></i>
                            </span>
                            <span>Payment Amount <span class="text-orange-600">({{ $modalCurrency }})</span></span>
                            <span class="text-rose-500 text-sm">*</span>
                        </label>
                        <span class="text-2xs font-semibold text-slate-600 bg-white/90 border border-slate-200 px-2.5 py-0.5 rounded-md shadow-2xs">
                            Max: <strong id="dueAmountPaymentMax" class="font-mono text-slate-900">{{ number_format($calcTotalDue, 2) }}</strong> {{ $modalCurrency }}
                        </span>
                    </div>
                    <div class="relative">
                        <input type="number" id="dueAmountPaymentAmount" name="amount" step="0.01" min="0.01" required 
                            value="{{ $calcTotalDue > 0 ? $calcTotalDue : 0 }}"
                            oninput="recalcDueAllocation()"
                            placeholder="0.00"
                            class="block w-full rounded-xl border-2 border-orange-300 bg-white shadow-inner focus:border-orange-600 focus:ring-0 text-xl sm:text-2xl font-black font-mono text-slate-900 py-2.5 sm:py-3 pl-4 pr-16 tracking-tight">
                        <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none">
                            <span class="bg-orange-600 text-white font-black text-xs px-2.5 py-1 rounded-lg shadow-2xs font-mono">
                                {{ $modalCurrency }}
                            </span>
                        </div>
                    </div>
                    <p class="text-3xs text-slate-500 mt-1.5 flex items-center gap-1">
                        <i class="fas fa-info-circle text-orange-500"></i>
                        <span>Enter amount received from customer. Excess funds auto-cascade between invoices &amp; opening due.</span>
                    </p>
                </div>

                <!-- Settlement Adjustment (Payment Difference) Panel -->
                <div id="settlementDifferenceContainer" class="hidden p-3 bg-amber-50/90 rounded-xl border border-amber-200 text-xs transition-all">
                    <div class="flex items-start gap-2.5">
                        <input type="checkbox" id="enableSettlementAdjustment" onchange="toggleSettlementAdjustment(this.checked)" class="mt-0.5 rounded border-amber-300 text-orange-600 focus:ring-orange-500 cursor-pointer">
                        <div class="flex-1">
                            <label for="enableSettlementAdjustment" class="font-bold text-amber-900 cursor-pointer flex items-center gap-1.5 flex-wrap">
                                <span>Settle remaining difference as Payment Difference</span>
                                <span id="settlementDiffBadge" class="px-2 py-0.5 rounded-full text-3xs font-bold bg-amber-200 text-amber-900 font-mono">0.00 {{ $modalCurrency }}</span>
                            </label>
                            <p class="text-3xs text-amber-700 mt-1 leading-normal">
                                The invoice will be marked as <strong>Fully Settled</strong>. The difference (<span id="settlementDiffAmountText" class="font-mono font-bold">0.00</span> {{ $modalCurrency }}) will be recorded under <strong>Payment Difference Expense (PDIFF001)</strong> and tracked in the customer's adjustment pool for future return deductions.
                            </p>
                        </div>
                    </div>
                </div>
                <input type="hidden" id="settlementAdjustmentInput" name="settlement_adjustment" value="0.00">

                <!-- Real-Time Live Allocation Breakdown Preview (matching sales orders) -->
                <div class="p-3 bg-slate-50/90 rounded-xl border border-slate-200 text-2xs space-y-1.5 font-sans" id="dueAllocationPreview">
                    <div class="hidden flex items-center justify-between text-slate-700" id="previewInvoiceAllocRow">
                        <span class="truncate pr-2 font-medium text-slate-600"><i class="fas fa-file-invoice mr-1.5 text-emerald-600"></i>Allocated to Invoices:</span>
                        <span class="font-mono font-bold text-slate-900 shrink-0 text-right" id="previewInvoiceAlloc">0.00 {{ $modalCurrency }}</span>
                    </div>
                    <div class="hidden flex items-center justify-between text-slate-700" id="previewOpeningAllocRow">
                        <span class="truncate pr-2 font-medium text-slate-600"><i class="fas fa-book-open mr-1.5 text-amber-600"></i>Allocated to Opening Due:</span>
                        <span class="font-mono font-bold text-slate-900 shrink-0 text-right" id="previewOpeningAlloc">0.00 {{ $modalCurrency }}</span>
                    </div>
                    <div id="previewSettlementRow" class="hidden flex items-center justify-between text-amber-800 font-medium">
                        <span class="truncate pr-2"><i class="fas fa-balance-scale mr-1.5 text-amber-600"></i>Payment Difference:</span>
                        <span class="font-mono font-bold shrink-0 text-right" id="previewSettlementAdj">0.00 {{ $modalCurrency }}</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-700 border-t border-slate-200/80 pt-1.5" id="previewRemainingDueRow">
                        <span class="font-semibold text-slate-700">Remaining Unsettled Due:</span>
                        <span class="font-mono font-bold text-rose-600 shrink-0 text-right" id="previewRemainingDue">{{ number_format($calcTotalDue, 2) }} {{ $modalCurrency }}</span>
                    </div>
                </div>

                <!-- Payment Method Selection with live drawer cash and bank balances -->
                <div>
                    <label for="dueAmountPaymentMethod" class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Payment Method <span class="text-rose-500">*</span>
                    </label>
                    <select id="dueAmountPaymentMethod" name="payment_method" required onchange="handleDuePaymentMethodChange(this.value)" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2.5 font-medium">
                        <option value="cash" selected>Cash (Drawer: {{ number_format($currentDrawerCash ?? 0, 2) }} {{ $modalCurrency }})</option>
                        @foreach($banks ?? [] as $bank)
                            <option value="bank_{{ $bank->id }}" data-balance="{{ (float)($bank->opening_balance ?? 0) }}" data-name="{{ $bank->name }}" data-account="{{ $bank->account_number }}">
                                {{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }} — Bal: {{ number_format((float)($bank->opening_balance ?? 0), 2) }} {{ $modalCurrency }}
                            </option>
                        @endforeach
                        @php
                            $activeGateways = $paymentGateways ?? \App\Modules\Sales\Models\PaymentGateway::where('is_active', true)->orderBy('display_name')->get();
                        @endphp
                        @foreach($activeGateways as $gateway)
                            <option value="{{ $gateway->gateway_name }}" data-type="gateway" data-name="{{ $gateway->display_name }}">
                                {{ $gateway->display_name }} (Online Gateway)
                            </option>
                        @endforeach
                        @if($custStoreCredit > 0)
                        <option value="store_credit">Store Credit / Customer Wallet (Bal: {{ number_format($custStoreCredit, 2) }} {{ $modalCurrency }})</option>
                        @endif
                    </select>
                </div>

                <!-- Dynamic Channel Context Card -->
                <div id="duePaymentMethodContextCard" class="hidden p-2.5 bg-slate-50 rounded-xl border border-slate-200 text-xs text-slate-600"></div>

                <!-- Reference & Notes (2-Columns) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label for="dueAmountPaymentRef" class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1">Reference / Trx ID</label>
                        <input type="text" id="dueAmountPaymentRef" name="reference_number" placeholder="e.g. Bank slip, Trx ID" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2">
                    </div>
                    <div>
                        <label for="dueAmountPaymentNote" class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1">Remarks / Note</label>
                        <input type="text" id="dueAmountPaymentNote" name="note" maxlength="500" placeholder="Internal remarks..." class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2">
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeDueAmountPaymentModal()" class="px-4 py-2.5 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" id="dueAmountSubmitBtn" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 shadow-xs transition-colors cursor-pointer flex items-center gap-1.5">
                        <i class="fas fa-check"></i> Record &amp; Apply Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Instant Money Receipt Modal -->
<div id="instantMoneyReceiptModal" style="display: none;" class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full border border-slate-200 overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
        <!-- Top Status Banner -->
        <div class="p-5 bg-gradient-to-r from-emerald-600 to-teal-700 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-xs flex items-center justify-center text-lg font-bold">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold leading-tight">Payment Collected Successfully</h3>
                    <p class="text-2xs text-emerald-100 mt-0.5" id="receiptModalSub">Official Money Receipt Ready</p>
                </div>
            </div>
            <button type="button" onclick="closeInstantReceiptModal(true)" class="text-white/80 hover:text-white p-1 rounded-lg hover:bg-white/10 transition-colors">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <!-- Receipt Body Details -->
        <div class="p-6 space-y-4">
            <!-- Amount & Receipt Number Highlight -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-center">
                <div class="text-3xs font-bold uppercase tracking-widest text-slate-400 mb-1" id="receiptModalNumber">RECEIPT #MR-20260826-0001</div>
                <div class="text-3xl font-black text-emerald-700 font-mono" id="receiptModalAmount">0.00 BDT</div>
                <div class="text-2xs text-slate-500 font-medium mt-1 uppercase tracking-wider" id="receiptModalMethod">Cash Payment</div>
            </div>

            <!-- Customer & Allocation Summary -->
            <div class="p-3.5 bg-slate-50/70 rounded-xl border border-slate-200/80 text-xs space-y-2">
                <div class="flex items-center justify-between text-slate-600">
                    <span class="text-2xs font-semibold text-slate-500">Customer:</span>
                    <span class="font-bold text-slate-900" id="receiptModalCustomer">{{ $customer->name }}</span>
                </div>
                <div class="flex items-center justify-between text-slate-600" id="receiptModalInvoicesRow">
                    <span class="text-2xs font-semibold text-slate-500">Settled Invoices:</span>
                    <span class="font-mono font-bold text-orange-600 text-2xs" id="receiptModalInvoices">—</span>
                </div>
                <div class="hidden flex items-center justify-between text-slate-600" id="receiptModalSettlementRow">
                    <span class="text-2xs font-semibold text-slate-500">Payment Difference:</span>
                    <span class="font-mono font-bold text-amber-700 text-2xs" id="receiptModalSettlementDiff">0.00 BDT</span>
                </div>
                <div class="flex items-center justify-between text-slate-600 border-t border-slate-200 pt-2">
                    <span class="text-2xs font-semibold text-slate-700">Remaining Due:</span>
                    <span class="font-mono font-bold text-rose-600" id="receiptModalRemaining">0.00 BDT</span>
                </div>
            </div>

            <!-- Print Actions -->
            <div class="space-y-2 pt-2">
                <button type="button" onclick="printReceiptFromModal('standard')" class="w-full inline-flex items-center justify-center px-4 py-3 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer gap-2">
                    <i class="fas fa-print text-sm"></i> Print Money Receipt (A4 / A5)
                </button>

                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="printReceiptFromModal('pos')" class="inline-flex items-center justify-center px-3 py-2.5 bg-orange-50 hover:bg-orange-100 text-orange-800 border border-orange-200 text-xs font-bold rounded-xl shadow-2xs transition-colors cursor-pointer gap-1.5">
                        <i class="fas fa-receipt text-xs text-orange-600"></i> POS Slip (80mm)
                    </button>
                    <a href="#" id="receiptModalFullLink" target="_blank" class="inline-flex items-center justify-center px-3 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold rounded-xl shadow-2xs transition-colors gap-1.5">
                        <i class="fas fa-arrow-up-right-from-square text-2xs text-slate-400"></i> Full View
                    </a>
                </div>
            </div>

            <!-- Close Button -->
            <div class="pt-2 text-center">
                <button type="button" onclick="closeInstantReceiptModal(true)" class="text-xs font-semibold text-slate-500 hover:text-slate-800 transition-colors">
                    Done / Close Window
                </button>
            </div>
        </div>
    </div>
</div>

<script>
var customerTotalInvoiceDue = {{ $calcInvoiceDue }};
var customerTotalOpeningDue = {{ $calcOpeningDue }};
var customerTotalReceivable = {{ $calcTotalDue }};
var customerStoreCreditBalance = {{ $custStoreCredit }};
var storeCurrencySymbol = '{{ $modalCurrency }}';
var currentActiveReceiptUrl = '';

function openDueAmountPaymentModal(targetType, customAmount) {
    if (targetType === 'smart_all' || !targetType) {
        targetType = customerTotalInvoiceDue > 0 ? 'invoice_due' : 'opening_due';
    }
    var modal = document.getElementById('dueAmountPaymentModal');
    if (!modal) return;

    var radios = document.querySelectorAll('input[name="due_type"]');
    radios.forEach(function(r) {
        if (r.value === targetType) {
            r.checked = true;
        }
    });

    updateDueAllocationMode(targetType);

    var amountInput = document.getElementById('dueAmountPaymentAmount');
    if (customAmount !== undefined && customAmount !== null) {
        amountInput.value = parseFloat(customAmount).toFixed(2);
    } else {
        if (customerTotalReceivable > 0) {
            amountInput.value = customerTotalReceivable.toFixed(2);
        } else if (targetType === 'invoice_due') {
            amountInput.value = customerTotalInvoiceDue > 0 ? customerTotalInvoiceDue.toFixed(2) : '0.00';
        } else {
            amountInput.value = customerTotalOpeningDue > 0 ? customerTotalOpeningDue.toFixed(2) : '0.00';
        }
    }
    recalcDueAllocation();
    var methodSelect = document.getElementById('dueAmountPaymentMethod');
    if (methodSelect) {
        handleDuePaymentMethodChange(methodSelect.value);
    }
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
}

function closeDueAmountPaymentModal() {
    var modal = document.getElementById('dueAmountPaymentModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
    var btn = document.getElementById('dueAmountSubmitBtn');
    if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check"></i> Record &amp; Apply Payment';
    }
}

function handleDuePaymentMethodChange(method) {
    var contextCard = document.getElementById('duePaymentMethodContextCard');
    if (!contextCard) return;

    var methodSelect = document.getElementById('dueAmountPaymentMethod');
    var selectedOption = methodSelect?.options[methodSelect?.selectedIndex];
    var amount = parseFloat(document.getElementById('dueAmountPaymentAmount')?.value || 0) || 0;
    var currency = '{{ $modalCurrency }}';

    var html = '';

    if (method === 'cash') {
        var drawerCash = {{ (float) ($currentDrawerCash ?? 0) }};
        var projectedDrawer = drawerCash + amount;
        html = `
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                        <i class="fas fa-money-bill-wave"></i>
                    </span>
                    <div>
                        <span class="font-bold text-slate-800">Cash Payment (Drawer Inflow)</span>
                        <p class="text-3xs text-slate-500">Active Register Session Cash</p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-3xs text-slate-500 block uppercase">Cash in Drawer</span>
                    <span class="font-mono font-bold text-emerald-700 text-sm">${drawerCash.toFixed(2)} ${currency}</span>
                </div>
            </div>
            ${amount > 0 ? `<p class="mt-2 text-3xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-md px-2 py-1">Payment of ${amount.toFixed(2)} ${currency} will increase drawer cash to <strong>${projectedDrawer.toFixed(2)} ${currency}</strong>.</p>` : ''}
        `;
    } else if (method && method.startsWith('bank_')) {
        var bankName = selectedOption?.getAttribute('data-name') || 'Selected Bank';
        var bankAcc = selectedOption?.getAttribute('data-account') || '—';
        var bankBal = parseFloat(selectedOption?.getAttribute('data-balance') || 0);
        html = `
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-xs">
                        <i class="fas fa-university"></i>
                    </span>
                    <div>
                        <span class="font-bold text-slate-800">${bankName}</span>
                        <p class="text-3xs text-slate-500">Account: <strong class="font-mono text-slate-700">${bankAcc}</strong></p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-3xs text-slate-500 block uppercase">Bank Balance</span>
                    <span class="font-mono font-bold text-purple-700 text-sm">${bankBal.toFixed(2)} ${currency}</span>
                </div>
            </div>
        `;
    } else if (method === 'store_credit') {
        html = `
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs">
                        <i class="fas fa-wallet"></i>
                    </span>
                    <div>
                        <span class="font-bold text-slate-800">Customer Wallet / Store Credit</span>
                        <p class="text-3xs text-slate-500">Available: <strong class="font-mono text-blue-700">${customerStoreCreditBalance.toFixed(2)} ${currency}</strong></p>
                    </div>
                </div>
            </div>
        `;
    } else if (['bkash', 'nagad', 'rocket', 'sslcommerz'].includes(method)) {
        var gatewayName = selectedOption?.text || method.toUpperCase();
        html = `
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-xs">
                        <i class="fas fa-satellite-dish"></i>
                    </span>
                    <div>
                        <span class="font-bold text-slate-800">${gatewayName}</span>
                        <p class="text-3xs text-slate-500">Configured via <strong>Settings &rarr; Local Payment Gateways</strong></p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-3xs text-emerald-600 font-bold uppercase block bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">Active Gateway</span>
                </div>
            </div>
        `;
    }

    if (html.trim() !== '') {
        contextCard.innerHTML = html;
        contextCard.classList.remove('hidden');
    } else {
        contextCard.innerHTML = '';
        contextCard.classList.add('hidden');
    }
}

function updateDueAllocationMode(mode) {
    document.querySelectorAll('.target-option-label').forEach(function(el) {
        el.classList.remove('border-orange-500', 'bg-orange-50/40', 'ring-1', 'ring-orange-500');
    });
    var activeLabel = document.getElementById('label_target_' + mode);
    if (activeLabel) {
        activeLabel.classList.add('border-orange-500', 'bg-orange-50/40', 'ring-1', 'ring-orange-500');
    }

    var maxEl = document.getElementById('dueAmountPaymentMax');
    var amountInput = document.getElementById('dueAmountPaymentAmount');
    var maxVal = customerTotalReceivable > 0 ? customerTotalReceivable : (mode === 'invoice_due' ? customerTotalInvoiceDue : customerTotalOpeningDue);

    if (maxEl) maxEl.textContent = maxVal.toFixed(2);
    if (amountInput) amountInput.max = maxVal.toFixed(2);

    recalcDueAllocation();
}

function setDuePreset(targetType, amount) {
    if (targetType === 'smart_all' || !targetType) {
        targetType = customerTotalInvoiceDue > 0 ? 'invoice_due' : 'opening_due';
    }
    var radios = document.querySelectorAll('input[name="due_type"]');
    radios.forEach(function(r) {
        if (r.value === targetType) {
            r.checked = true;
        }
    });
    updateDueAllocationMode(targetType);
    var amountInput = document.getElementById('dueAmountPaymentAmount');
    if (amountInput) {
        amountInput.value = parseFloat(amount).toFixed(2);
        recalcDueAllocation();
    }
}

function applyStoreCreditPreset() {
    var selectEl = document.getElementById('dueAmountPaymentMethod');
    if (selectEl) {
        selectEl.value = 'store_credit';
        handleDuePaymentMethodChange('store_credit');
    }
}

function recalcDueAllocation() {
    var amountInput = document.getElementById('dueAmountPaymentAmount');
    var amount = parseFloat(amountInput?.value || 0);
    var previewEl = document.getElementById('dueAllocationPreview');
    var invAllocEl = document.getElementById('previewInvoiceAlloc');
    var opAllocEl = document.getElementById('previewOpeningAlloc');
    var remDueEl = document.getElementById('previewRemainingDue');
    var settlementContainer = document.getElementById('settlementDifferenceContainer');
    var settlementCheckbox = document.getElementById('enableSettlementAdjustment');
    var settlementInput = document.getElementById('settlementAdjustmentInput');
    var settlementBadge = document.getElementById('settlementDiffBadge');
    var settlementText = document.getElementById('settlementDiffAmountText');
    var settlementRow = document.getElementById('previewSettlementRow');
    var settlementVal = document.getElementById('previewSettlementAdj');
    var submitBtn = document.getElementById('dueAmountSubmitBtn');

    var selectedMode = document.querySelector('input[name="due_type"]:checked')?.value || 'invoice_due';

    if (isNaN(amount) || amount <= 0) {
        if (previewEl) previewEl.classList.add('hidden');
        if (settlementContainer) settlementContainer.classList.add('hidden');
        if (settlementInput) settlementInput.value = '0.00';
        if (settlementRow) settlementRow.classList.add('hidden');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-check mr-1.5"></i> Record &amp; Apply Payment';
        }
        return;
    }

    if (submitBtn) {
        submitBtn.disabled = false;
    }

    // Bidirectional cascading allocation calculation:
    var invAlloc = 0.0;
    var opAlloc = 0.0;

    if (selectedMode === 'invoice_due') {
        invAlloc = Math.min(amount, customerTotalInvoiceDue);
        var remainingAfterInv = Math.max(0, amount - invAlloc);
        opAlloc = Math.min(remainingAfterInv, customerTotalOpeningDue);
    } else {
        opAlloc = Math.min(amount, customerTotalOpeningDue);
        var remainingAfterOp = Math.max(0, amount - opAlloc);
        invAlloc = Math.min(remainingAfterOp, customerTotalInvoiceDue);
    }

    var totalAlloc = invAlloc + opAlloc;

    // Check if under-payment occurs against target due or total receivable
    var targetDue = selectedMode === 'invoice_due' ? (customerTotalInvoiceDue > 0 ? customerTotalInvoiceDue : customerTotalReceivable) : (customerTotalOpeningDue > 0 ? customerTotalOpeningDue : customerTotalReceivable);
    var underpaymentDiff = 0.0;
    if (targetDue > 0 && amount > 0 && amount < targetDue) {
        underpaymentDiff = Math.max(0, Math.round((targetDue - amount + Number.EPSILON) * 100) / 100);
    }

    if (settlementContainer) {
        if (underpaymentDiff > 0) {
            settlementContainer.classList.remove('hidden');
            if (settlementBadge) settlementBadge.textContent = underpaymentDiff.toFixed(2) + ' ' + storeCurrencySymbol;
            if (settlementText) settlementText.textContent = underpaymentDiff.toFixed(2);
        } else {
            settlementContainer.classList.add('hidden');
            if (settlementCheckbox) settlementCheckbox.checked = false;
        }
    }

    var isSettlementApplied = settlementCheckbox && settlementCheckbox.checked && underpaymentDiff > 0;
    var appliedDiff = isSettlementApplied ? underpaymentDiff : 0.0;
    if (settlementInput) {
        settlementInput.value = appliedDiff.toFixed(2);
    }

    var newTotalDue = Math.max(0, Math.round((customerTotalReceivable - totalAlloc - appliedDiff + Number.EPSILON) * 100) / 100);

    var invAllocRow = document.getElementById('previewInvoiceAllocRow');
    var opAllocRow = document.getElementById('previewOpeningAllocRow');

    if (invAllocEl) invAllocEl.textContent = invAlloc.toFixed(2) + ' ' + storeCurrencySymbol;
    if (opAllocEl) opAllocEl.textContent = opAlloc.toFixed(2) + ' ' + storeCurrencySymbol;
    if (remDueEl) remDueEl.textContent = newTotalDue.toFixed(2) + ' ' + storeCurrencySymbol;

    // Active-only dynamic visibility: show only when > 0, hide when 0.00
    if (invAllocRow) {
        if (invAlloc > 0.005) {
            invAllocRow.classList.remove('hidden');
        } else {
            invAllocRow.classList.add('hidden');
        }
    }

    if (opAllocRow) {
        if (opAlloc > 0.005) {
            opAllocRow.classList.remove('hidden');
        } else {
            opAllocRow.classList.add('hidden');
        }
    }

    if (settlementRow && settlementVal) {
        if (isSettlementApplied && appliedDiff > 0.005) {
            settlementRow.classList.remove('hidden');
            settlementVal.textContent = appliedDiff.toFixed(2) + ' ' + storeCurrencySymbol;
        } else {
            settlementRow.classList.add('hidden');
        }
    }

    if (submitBtn) {
        if (isSettlementApplied && appliedDiff > 0.005) {
            submitBtn.innerHTML = '<i class="fas fa-handshake mr-1.5"></i> Settle Due &amp; Apply Payment';
        } else {
            submitBtn.innerHTML = '<i class="fas fa-check mr-1.5"></i> Record &amp; Apply Payment';
        }
    }

    if (previewEl) {
        if (invAlloc > 0.005 || opAlloc > 0.005 || (isSettlementApplied && appliedDiff > 0.005)) {
            previewEl.classList.remove('hidden');
        } else {
            previewEl.classList.add('hidden');
        }
    }

    var currentMethod = document.getElementById('dueAmountPaymentMethod')?.value;
    if (currentMethod === 'store_credit') {
        var contextCard = document.getElementById('duePaymentMethodContextCard');
        if (contextCard && !contextCard.classList.contains('hidden')) {
            var appliedAmt = amount;
            var remainingCredit = Math.max(0, Math.round((customerStoreCreditBalance - appliedAmt + Number.EPSILON) * 100) / 100);
            contextCard.innerHTML = '<div class="space-y-1.5">' +
                '<div class="flex items-center justify-between font-medium">' +
                '<span class="flex items-center gap-1.5 text-slate-800"><i class="fas fa-wallet text-purple-600"></i> Store Credit Wallet</span>' +
                '<span class="font-bold font-mono text-purple-700">Available: ' + customerStoreCreditBalance.toFixed(2) + ' ' + storeCurrencySymbol + '</span>' +
                '</div>' +
                '<div class="flex items-center justify-between text-3xs text-slate-600 border-t border-slate-200/70 pt-1">' +
                '<span>Applied to Due: <strong class="font-mono text-slate-800">' + appliedAmt.toFixed(2) + ' ' + storeCurrencySymbol + '</strong></span>' +
                '<span>Remaining Credit: <strong class="font-mono text-slate-800">' + remainingCredit.toFixed(2) + ' ' + storeCurrencySymbol + '</strong></span>' +
                '</div>' +
                '<p class="text-3xs text-purple-700 bg-purple-50 border border-purple-200 rounded px-2 py-0.5">' +
                '<i class="fas fa-info-circle mr-1"></i> Payment is capped to available customer credit. No physical cash required.' +
                '</p>' +
                '</div>';
        }
    }
}

function toggleSettlementAdjustment(checked) {
    recalcDueAllocation();
}

function handleDuePaymentMethodChange(val) {
    var contextCard = document.getElementById('duePaymentMethodContextCard');
    var selectEl = document.getElementById('dueAmountPaymentMethod');
    var selectedOpt = selectEl ? selectEl.options[selectEl.selectedIndex] : null;
    var maxEl = document.getElementById('dueAmountPaymentMax');
    var amountInput = document.getElementById('dueAmountPaymentAmount');
    var currentRadio = document.querySelector('input[name="due_type"]:checked');
    var currentMode = currentRadio ? currentRadio.value : 'invoice_due';
    var fullDue = customerTotalReceivable > 0 ? customerTotalReceivable : (currentMode === 'invoice_due' ? customerTotalInvoiceDue : customerTotalOpeningDue);

    if (val === 'store_credit') {
        if (customerStoreCreditBalance <= 0) {
            alert('This customer has 0.00 Store Credit balance.');
            if (selectEl) selectEl.value = 'cash';
            if (contextCard) contextCard.classList.add('hidden');
            return;
        }

        var maxCredit = Math.min(fullDue, customerStoreCreditBalance);
        if (maxEl) maxEl.textContent = maxCredit.toFixed(2);
        if (amountInput) {
            amountInput.max = maxCredit.toFixed(2);
            var currentAmt = parseFloat(amountInput.value || 0);
            if (currentAmt > maxCredit || currentAmt <= 0) {
                amountInput.value = maxCredit.toFixed(2);
            }
        }
        recalcDueAllocation();
    } else {
        if (maxEl) maxEl.textContent = fullDue.toFixed(2);
        if (amountInput) {
            amountInput.max = fullDue.toFixed(2);
            var currVal = parseFloat(amountInput.value || 0);
            if (currVal <= 0 || (customerStoreCreditBalance > 0 && currVal <= customerStoreCreditBalance && currVal < fullDue)) {
                amountInput.value = fullDue.toFixed(2);
                recalcDueAllocation();
            }
        }
    }

    if (contextCard) {
        if (val.indexOf('bank_') === 0 && selectedOpt) {
            var bName = selectedOpt.getAttribute('data-name') || 'Bank Account';
            var bAcc = selectedOpt.getAttribute('data-account') || '';
            var bBal = parseFloat(selectedOpt.getAttribute('data-balance') || 0).toFixed(2);
            contextCard.innerHTML = '<div class="flex items-center justify-between font-medium"><span><i class="fas fa-university text-orange-500 mr-1.5"></i>' + bName + (bAcc ? ' (' + bAcc + ')' : '') + '</span><span class="font-bold text-slate-800">Ledger Bal: ' + bBal + ' ' + storeCurrencySymbol + '</span></div>';
            contextCard.classList.remove('hidden');
        } else if (val === 'cash') {
            contextCard.innerHTML = '<div class="flex items-center justify-between font-medium"><span><i class="fas fa-cash-register text-emerald-500 mr-1.5"></i>Cash Drawer</span><span class="text-2xs text-slate-500">Auto-recorded in active cash drawer</span></div>';
            contextCard.classList.remove('hidden');
        } else if (val === 'store_credit') {
            var appliedAmt = parseFloat(amountInput?.value || 0);
            var remainingCredit = Math.max(0, Math.round((customerStoreCreditBalance - appliedAmt + Number.EPSILON) * 100) / 100);
            contextCard.innerHTML = '<div class="space-y-1.5">' +
                '<div class="flex items-center justify-between font-medium">' +
                '<span class="flex items-center gap-1.5 text-slate-800"><i class="fas fa-wallet text-purple-600"></i> Store Credit Wallet</span>' +
                '<span class="font-bold font-mono text-purple-700">Available: ' + customerStoreCreditBalance.toFixed(2) + ' ' + storeCurrencySymbol + '</span>' +
                '</div>' +
                '<div class="flex items-center justify-between text-3xs text-slate-600 border-t border-slate-200/70 pt-1">' +
                '<span>Applied to Due: <strong class="font-mono text-slate-800">' + appliedAmt.toFixed(2) + ' ' + storeCurrencySymbol + '</strong></span>' +
                '<span>Remaining Credit: <strong class="font-mono text-slate-800">' + remainingCredit.toFixed(2) + ' ' + storeCurrencySymbol + '</strong></span>' +
                '</div>' +
                '<p class="text-3xs text-purple-700 bg-purple-50 border border-purple-200 rounded px-2 py-0.5">' +
                '<i class="fas fa-info-circle mr-1"></i> Payment is capped to available customer credit. No physical cash required.' +
                '</p>' +
                '</div>';
            contextCard.classList.remove('hidden');
        } else {
            contextCard.innerHTML = '<div class="text-2xs text-slate-500"><i class="fas fa-info-circle text-blue-500 mr-1"></i>Enter Transaction ID / Slip reference below for audit trail.</div>';
            contextCard.classList.remove('hidden');
        }
    }
}

async function handleDueFormSubmit(e) {
    e.preventDefault();
    var form = document.getElementById('dueAmountPaymentForm');
    var btn = document.getElementById('dueAmountSubmitBtn');
    
    var method = form.querySelector('[name="payment_method"]')?.value;
    var payAmount = parseFloat(form.querySelector('[name="amount"]')?.value || 0);

    if (method === 'store_credit' && payAmount > (customerStoreCreditBalance + 0.005)) {
        alert('Payment amount (' + payAmount.toFixed(2) + ') exceeds available Store Credit balance (' + customerStoreCreditBalance.toFixed(2) + ' ' + storeCurrencySymbol + ').');
        return false;
    }

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1.5"></i> Recording...';
    }

    try {
        var formData = new FormData(form);
        var response = await fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('input[name="_token"]')?.value
            }
        });

        var resData = await response.json();

        if (response.ok && (resData.success || resData.data)) {
            closeDueAmountPaymentModal();
            openInstantReceiptModal(resData.receipt || {}, resData.receipt_url || '');
        } else {
            alert(resData.message || 'Payment submission failed. Please check the inputs.');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check"></i> Record &amp; Apply Payment';
            }
        }
    } catch (err) {
        console.error('AJAX payment submit result/reload:', err);
        closeDueAmountPaymentModal();
        window.location.reload();
    }
    return false;
}

function openInstantReceiptModal(receipt, receiptUrl) {
    receipt = receipt || {};
    currentActiveReceiptUrl = receiptUrl || ('/customers/{{ $customer->id }}/due-receipt?amount=' + (receipt.amount || 0));
    
    var modal = document.getElementById('instantMoneyReceiptModal');
    if (!modal) {
        window.location.reload();
        return;
    }

    var numEl = document.getElementById('receiptModalNumber');
    var amtEl = document.getElementById('receiptModalAmount');
    var metEl = document.getElementById('receiptModalMethod');
    var invEl = document.getElementById('receiptModalInvoices');
    var remEl = document.getElementById('receiptModalRemaining');
    var linkEl = document.getElementById('receiptModalFullLink');

    if (numEl) numEl.textContent = 'RECEIPT #' + (receipt.receipt_number || 'MR-NEW');
    if (amtEl) amtEl.textContent = Number(receipt.amount || 0).toFixed(2) + ' ' + storeCurrencySymbol;
    if (metEl) metEl.textContent = ((receipt.payment_method || 'Cash') + ' PAYMENT').toUpperCase();
    if (invEl) {
        if (receipt.settled_orders && receipt.settled_orders.length > 0) {
            invEl.textContent = receipt.settled_orders.join(', ');
        } else if (receipt.allocated_to_invoices > 0) {
            invEl.textContent = Number(receipt.allocated_to_invoices).toFixed(2) + ' ' + storeCurrencySymbol;
        } else {
            invEl.textContent = 'Opening Balance Due';
        }
    }
    var setRow = document.getElementById('receiptModalSettlementRow');
    var setEl = document.getElementById('receiptModalSettlementDiff');
    var setVal = Number(receipt.settlement_adjustment || 0);
    if (setRow && setEl) {
        if (setVal > 0) {
            setRow.classList.remove('hidden');
            setEl.textContent = setVal.toFixed(2) + ' ' + storeCurrencySymbol;
        } else {
            setRow.classList.add('hidden');
        }
    }
    if (remEl) {
        var remVal = Math.max(0, Math.round((customerTotalReceivable - Number(receipt.amount || 0) - setVal + Number.EPSILON) * 100) / 100);
        remEl.textContent = remVal.toFixed(2) + ' ' + storeCurrencySymbol;
    }
    if (linkEl) {
        linkEl.href = currentActiveReceiptUrl;
    }

    modal.classList.remove('hidden');
    modal.style.display = 'flex';
}

function printReceiptFromModal(type) {
    if (!currentActiveReceiptUrl) return;
    var printUrl = currentActiveReceiptUrl + (type === 'pos' ? '&pos=1&print=1' : '&print=1');
    var printWin = window.open(printUrl, '_blank', 'width=850,height=900,menubar=no,toolbar=no,location=no,status=no');
    if (printWin) {
        printWin.focus();
    }
}

function closeInstantReceiptModal(reloadPage) {
    var modal = document.getElementById('instantMoneyReceiptModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
    if (reloadPage) {
        window.location.reload();
    }
}

// Modal backdrop click listener removed: modal closes strictly via X icon or Cancel button.
document.getElementById('instantMoneyReceiptModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeInstantReceiptModal(true);
});

// Initialize default state
document.addEventListener('DOMContentLoaded', function() {
    var initialMode = customerTotalInvoiceDue > 0 ? 'invoice_due' : (customerTotalOpeningDue > 0 ? 'opening_due' : 'invoice_due');
    var initialRadio = document.querySelector('input[name="due_type"][value="' + initialMode + '"]');
    if (initialRadio) {
        initialRadio.checked = true;
    }
    updateDueAllocationMode(initialMode);
    @if(session('due_payment_receipt'))
        openInstantReceiptModal(@json(session('due_payment_receipt')), '{{ session('receipt_url') ?? '' }}');
    @endif
});
</script>
@endif

<!-- Due Payment Modal (order-level) -->
<div id="duePaymentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Pay Due Amount</h3>
                <button onclick="closeDuePaymentModal()" class="text-gray-400 hover:text-gray-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
            </div>
            <div class="mb-4 space-y-2">
                <div class="flex justify-between text-sm"><span class="text-gray-600">Order Number:</span><span class="font-semibold" id="duePaymentOrderNumber"></span></div>
                <div class="flex justify-between text-sm"><span class="text-gray-600">Total Amount:</span><span class="font-semibold" id="duePaymentTotalAmount"></span></div>
                <div class="flex justify-between text-sm"><span class="text-gray-600">Paid Amount:</span><span class="font-semibold text-green-600" id="duePaymentPaidAmount"></span></div>
                <div class="flex justify-between text-sm border-t pt-2"><span class="text-gray-600 font-semibold">Due Amount:</span><span class="font-bold text-red-600" id="duePaymentDueAmount"></span></div>
                <div id="dueWalletInfoSection" class="hidden border-t pt-2 mt-2">
                    <div class="flex justify-between text-sm mb-1"><span class="text-gray-600">Available Wallet Balance:</span><span class="font-semibold text-blue-600" id="duePaymentWalletBalance">0.00 BDT</span></div>
                    <button type="button" id="dueUseWalletBtn" onclick="useDueWalletBalance()" class="mt-2 w-full px-3 py-1.5 bg-blue-600 text-white rounded text-xs font-medium hover:bg-blue-700 transition-colors">Use Wallet Balance</button>
                </div>
            </div>
            <form id="duePaymentForm" onsubmit="submitDuePayment(event)">
                <input type="hidden" id="duePaymentOrderId" name="order_id">
                <div class="mb-4">
                    <label for="duePaymentAmount" class="block text-sm font-medium text-gray-700 mb-2">Payment Amount</label>
                    <input type="number" id="duePaymentAmount" name="amount" step="0.01" min="0.01" required class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    <p class="mt-1 text-xs text-gray-500">Max: <span id="duePaymentMaxAmount"></span> BDT</p>
                </div>
                <div class="mb-4">
                    <label for="duePaymentMethod" class="block text-sm font-medium text-gray-700 mb-2">Payment Method</label>
                    <select id="duePaymentMethod" name="payment_method" required class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="">Select Payment Method</option>
                        <option value="cash">Cash</option>
                        @foreach($banks ?? [] as $bank)
                            <option value="bank_{{ $bank->id }}">{{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }}</option>
                        @endforeach
                        <option value="store_credit">Store Credit / Wallet</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="duePaymentReference" class="block text-sm font-medium text-gray-700 mb-2">Reference Number (Optional)</label>
                    <input type="text" id="duePaymentReference" name="reference_number" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                </div>
                <div class="mb-4">
                    <label for="duePaymentNotes" class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                    <textarea id="duePaymentNotes" name="notes" rows="2" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"></textarea>
                </div>
                <div class="flex items-center justify-end space-x-3 pt-4 border-t">
                    <button type="button" onclick="closeDuePaymentModal()" class="px-4 py-2 border border-slate-200 rounded-xl shadow-2xs text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition-colors">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition-colors cursor-pointer"><i class="fas fa-check mr-1"></i> Make Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Due Payment Modal -->
<div id="bulkDuePaymentModal" style="display: none;" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full border border-slate-200 overflow-hidden">
        <div class="p-6">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-slate-900 text-white flex items-center justify-center">
                        <i class="fas fa-layer-group text-xs"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Settle Selected Due Orders</h3>
                        <p class="text-2xs text-slate-500">Bulk payment settlement for multiple invoices</p>
                    </div>
                </div>
                <button type="button" onclick="closeBulkDuePaymentModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition-colors">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <div class="mb-4 p-3.5 bg-slate-50 rounded-xl border border-slate-200 space-y-2 text-xs">
                <div class="flex justify-between text-xs"><span class="text-slate-500">Selected Orders Count:</span><span class="font-bold text-slate-900 font-mono" id="bulkDueSelectedCount">0</span></div>
                <div class="flex justify-between text-xs border-t border-slate-200 pt-2"><span class="text-slate-700 font-bold">Total Payable Due:</span><span class="font-bold text-rose-600 font-mono" id="bulkDueTotalAmount">0.00 {{ $storeCurrency ?? 'BDT' }}</span></div>
            </div>
            <form id="bulkDuePaymentForm" onsubmit="submitBulkDuePayment(event)">
                <input type="hidden" id="bulkDueOrderIds" name="order_ids">
                <div class="mb-3.5 text-xs">
                    <label for="bulkDuePaymentMethod" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">Payment Method <span class="text-rose-500">*</span></label>
                    <select id="bulkDuePaymentMethod" name="payment_method" required class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2.5">
                        <option value="">Select Method</option>
                        <option value="cash">Cash</option>
                        @foreach($banks ?? [] as $bank)
                            <option value="bank_{{ $bank->id }}">{{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }}</option>
                        @endforeach
                        <option value="credit">Credit / Direct Account</option>
                    </select>
                    <p class="mt-1 text-3xs text-slate-500">Note: Store credit / wallet settlements must be done individually per order.</p>
                </div>
                <div class="mb-3.5 text-xs">
                    <label for="bulkDuePaymentReference" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">Reference / Trx ID (Optional)</label>
                    <input type="text" id="bulkDuePaymentReference" name="reference_number" placeholder="e.g. Bank slip or Txn number" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2">
                </div>
                <div class="mb-4 text-xs">
                    <label for="bulkDuePaymentNotes" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">Settlement Notes (Optional)</label>
                    <textarea id="bulkDuePaymentNotes" name="notes" rows="2" placeholder="Internal remarks..." class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeBulkDuePaymentModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition-colors">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 shadow-xs transition-colors cursor-pointer"><i class="fas fa-check mr-1"></i> Pay All Selected</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentDueCustomerId = {{ $customer->id }};
let currentDueWalletBalance = 0;

function openDuePaymentModal(orderId, orderNumber, dueAmount, totalAmount, paidAmount) {
    document.getElementById('duePaymentOrderId').value = orderId;
    document.getElementById('duePaymentOrderNumber').textContent = orderNumber;
    document.getElementById('duePaymentTotalAmount').textContent = parseFloat(totalAmount).toFixed(2) + ' BDT';
    document.getElementById('duePaymentPaidAmount').textContent = parseFloat(paidAmount).toFixed(2) + ' BDT';
    document.getElementById('duePaymentDueAmount').textContent = parseFloat(dueAmount).toFixed(2) + ' BDT';
    document.getElementById('duePaymentMaxAmount').textContent = parseFloat(dueAmount).toFixed(2);
    document.getElementById('duePaymentAmount').value = parseFloat(dueAmount).toFixed(2);
    document.getElementById('duePaymentAmount').max = parseFloat(dueAmount).toFixed(2);

    var walletSection = document.getElementById('dueWalletInfoSection');
    if (currentDueCustomerId) {
        var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        fetch('/api/pos/customers/' + currentDueCustomerId + '/wallet', { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken || '' } })
            .then(function(r) { return r.json(); })
            .then(function(result) {
                if (result.success && result.data) {
                    var wallet = result.data;
                    currentDueWalletBalance = parseFloat(wallet.wallet_balance || 0);
                    document.getElementById('duePaymentWalletBalance').textContent = currentDueWalletBalance.toFixed(2) + ' BDT';
                    walletSection.classList.remove('hidden');
                    var btn = document.getElementById('dueUseWalletBtn');
                    if (currentDueWalletBalance > 0) { btn.disabled = false; btn.className = 'mt-2 w-full px-3 py-1.5 bg-blue-600 text-white rounded text-xs font-medium hover:bg-blue-700 transition-colors'; btn.textContent = 'Use Wallet Balance'; }
                    else { btn.disabled = true; btn.className = 'mt-2 w-full px-3 py-1.5 bg-gray-400 text-white rounded text-xs font-medium cursor-not-allowed'; btn.textContent = currentDueWalletBalance < 0 ? 'Negative Balance' : 'No Balance'; }
                } else { walletSection.classList.add('hidden'); }
            })
            .catch(function() { walletSection.classList.add('hidden'); });
    } else { walletSection.classList.add('hidden'); }
    document.getElementById('duePaymentModal').classList.remove('hidden');
}

function closeDuePaymentModal() { document.getElementById('duePaymentModal').classList.add('hidden'); document.getElementById('duePaymentForm').reset(); }

function useDueWalletBalance() {
    if (currentDueWalletBalance <= 0) { showToast('No wallet balance available!', 'warning', 3000); return; }
    var dueAmount = parseFloat(document.getElementById('duePaymentDueAmount').textContent.replace(' BDT', ''));
    var walletToUse = Math.min(currentDueWalletBalance, dueAmount);
    if (walletToUse > 0) {
        document.getElementById('duePaymentAmount').value = walletToUse.toFixed(2);
        document.getElementById('duePaymentMethod').value = 'store_credit';
        var btn = document.getElementById('dueUseWalletBtn');
        btn.textContent = 'Using ' + walletToUse.toFixed(2) + ' BDT from Wallet';
        btn.disabled = true; btn.className = 'mt-2 w-full px-3 py-1.5 bg-green-600 text-white rounded text-xs font-medium';
        showToast('Using ' + walletToUse.toFixed(2) + ' BDT from wallet balance', 'info', 2000);
    }
}

function submitDuePayment(event) {
    event.preventDefault();
    var formData = new FormData(event.target);
    var amount = parseFloat(formData.get('amount'));
    var dueAmount = parseFloat(document.getElementById('duePaymentDueAmount').textContent.replace(' BDT', ''));
    if (amount > dueAmount) { showToast('Payment amount cannot exceed due amount!', 'error', 4000); return; }
    if (amount <= 0) { showToast('Payment amount must be greater than 0!', 'error', 4000); return; }
    var data = { amount: amount, payment_method: formData.get('payment_method'), reference_number: formData.get('reference_number') || null, notes: formData.get('notes') || null, _token: '{{ csrf_token() }}' };
    fetch('/sales-orders/' + formData.get('order_id') + '/make-payment', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': data._token }, body: JSON.stringify(data) })
        .then(function(r) { if (!r.ok) return r.json().then(function(e) { return Promise.reject(e); }); return r.json(); })
        .then(function(result) {
            if (result.success !== false && !result.error) {
                var orderNumber = document.getElementById('duePaymentOrderNumber').textContent;
                showToast('Payment of ' + amount.toFixed(2) + ' BDT recorded successfully for Order ' + orderNumber + '!', 'success', 5000);
                closeDuePaymentModal(); setTimeout(function() { window.location.reload(); }, 1500);
            } else { showToast('Payment Error: ' + (result.message || result.error || 'Payment failed'), 'error', 5000); }
        })
        .catch(function(error) { showToast('Payment Error: ' + (error.message || error.error || 'An error occurred'), 'error', 5000); });
}

function recalcSelectedDue() {
    var checkboxes = document.querySelectorAll('.due-order-checkbox');
    var selected = document.querySelectorAll('.due-order-checkbox:checked');
    var totalEl = document.getElementById('selectedDueTotal');
    var bulkBtn = document.getElementById('bulkDuePayBtn');
    var clearBtn = document.getElementById('clearDueSelectionBtn');
    var selectAll = document.getElementById('selectAllDueOrders');
    var total = 0;
    selected.forEach(function(cb) { total += parseFloat(cb.dataset.due || 0); });
    if (totalEl) totalEl.textContent = total.toFixed(2) + ' BDT';
    if (bulkBtn) bulkBtn.disabled = selected.length === 0;
    if (clearBtn) clearBtn.classList.toggle('hidden', selected.length === 0);
    if (selectAll) { selectAll.checked = selected.length > 0 && selected.length === checkboxes.length; selectAll.indeterminate = selected.length > 0 && selected.length < checkboxes.length; }
}

document.getElementById('selectAllDueOrders')?.addEventListener('change', function() { var c = this.checked; document.querySelectorAll('.due-order-checkbox').forEach(function(cb) { cb.checked = c; }); recalcSelectedDue(); });
document.querySelectorAll('.due-order-checkbox').forEach(function(cb) { cb.addEventListener('change', recalcSelectedDue); });
document.getElementById('clearDueSelectionBtn')?.addEventListener('click', function() { document.querySelectorAll('.due-order-checkbox').forEach(function(cb) { cb.checked = false; }); recalcSelectedDue(); });

function openBulkDuePaymentModal() {
    var selected = Array.from(document.querySelectorAll('.due-order-checkbox:checked'));
    if (!selected.length) { showToast('Please select at least one due order.', 'warning', 3000); return; }
    var ids = selected.map(function(cb) { return cb.value; });
    var total = selected.reduce(function(sum, cb) { return sum + parseFloat(cb.dataset.due || 0); }, 0);
    document.getElementById('bulkDueOrderIds').value = ids.join(',');
    document.getElementById('bulkDueSelectedCount').textContent = ids.length;
    document.getElementById('bulkDueTotalAmount').textContent = total.toFixed(2) + ' BDT';
    document.getElementById('bulkDuePaymentModal').classList.remove('hidden');
}

function closeBulkDuePaymentModal() { document.getElementById('bulkDuePaymentModal').classList.add('hidden'); document.getElementById('bulkDuePaymentForm').reset(); }

function submitBulkDuePayment(event) {
    event.preventDefault();
    var orderIdsStr = document.getElementById('bulkDueOrderIds').value || '';
    var orderIds = orderIdsStr.split(',').map(function(id) { return id.trim(); }).filter(Boolean);
    if (!orderIds.length) { showToast('No orders selected.', 'warning', 3000); return; }
    var method = document.getElementById('bulkDuePaymentMethod').value;
    if (!method) { showToast('Please select a payment method.', 'error', 3000); return; }
    if (method === 'store_credit') { showToast('Store credit / wallet cannot be used for bulk payments.', 'warning', 5000); return; }
    var payload = { order_ids: orderIds, payment_method: method, reference_number: document.getElementById('bulkDuePaymentReference').value || null, notes: document.getElementById('bulkDuePaymentNotes').value || null, _token: '{{ csrf_token() }}' };
    fetch('/customers/' + currentDueCustomerId + '/due-payments/bulk', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': payload._token }, body: JSON.stringify(payload) })
        .then(function(r) { if (!r.ok) return r.json().then(function(e) { return Promise.reject(e); }); return r.json(); })
        .then(function(result) {
            if (result.success !== false && !result.error) { showToast(result.message || 'Bulk payment recorded successfully!', 'success', 5000); closeBulkDuePaymentModal(); setTimeout(function() { window.location.reload(); }, 1500); }
            else { showToast('Bulk Payment Error: ' + (result.message || result.error || 'Failed'), 'error', 5000); }
        })
        .catch(function(error) { showToast('Bulk Payment Error: ' + (error.message || error.error || 'An error occurred'), 'error', 5000); });
}

document.getElementById('duePaymentModal')?.addEventListener('click', function(e) { if (e.target === this) closeDuePaymentModal(); });
document.getElementById('bulkDuePaymentModal')?.addEventListener('click', function(e) { if (e.target === this) closeBulkDuePaymentModal(); });

// --- Add / Adjust Customer Opening Due Modal Functions ---
var currentCustomerOpeningDue = {{ (float) ($customer->due_balance ?? 0) }};
var currentCustomerTotalDue = {{ (float) app(\App\Modules\Crm\Services\CustomerService::class)->getCustomerDueAmount($customer) }};
var addDueCurrencySymbol = '{{ $modalCurrency }}';

function openAddCustomerDueModal() {
    var modal = document.getElementById('addCustomerDueModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.style.display = 'flex';
        recalcAddDueProjection();
        document.getElementById('addDueAmountInput')?.focus();
    }
}

function closeAddCustomerDueModal() {
    var modal = document.getElementById('addCustomerDueModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
        document.getElementById('addCustomerDueForm')?.reset();
        onAdjustmentDirectionChange('increase');
    }
}

function onAdjustmentDirectionChange(direction) {
    var isDecrease = direction === 'decrease';
    var submitBtn = document.getElementById('addDueSubmitBtn');
    var labelOpening = document.getElementById('labelDueTypeOpening');
    var labelDirect = document.getElementById('labelDueTypeDirect');
    var dirIncreaseCard = document.getElementById('dirIncreaseCard');
    var dirDecreaseCard = document.getElementById('dirDecreaseCard');

    if (dirIncreaseCard && dirDecreaseCard) {
        if (isDecrease) {
            dirDecreaseCard.classList.add('border-purple-500', 'bg-purple-50/50', 'ring-1', 'ring-purple-500');
            dirIncreaseCard.classList.remove('border-amber-500', 'bg-amber-50/50', 'ring-1', 'ring-amber-500');
        } else {
            dirIncreaseCard.classList.add('border-amber-500', 'bg-amber-50/50', 'ring-1', 'ring-amber-500');
            dirDecreaseCard.classList.remove('border-purple-500', 'bg-purple-50/50', 'ring-1', 'ring-purple-500');
        }
    }

    if (labelOpening) {
        labelOpening.textContent = isDecrease ? 'Opening Correction' : 'Opening Balance';
    }
    if (labelDirect) {
        labelDirect.textContent = isDecrease ? 'Waiver / Write-off' : 'Direct Due Charge';
    }

    if (submitBtn) {
        if (isDecrease) {
            submitBtn.className = 'inline-flex items-center px-4 py-2 bg-purple-700 hover:bg-purple-800 text-white rounded-xl text-xs font-bold shadow-xs transition-colors cursor-pointer';
            submitBtn.innerHTML = '<i class="fas fa-minus-circle mr-1.5"></i> Apply Due Reduction';
        } else {
            submitBtn.className = 'inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors cursor-pointer';
            submitBtn.innerHTML = '<i class="fas fa-plus-circle mr-1.5"></i> Add Due Balance';
        }
    }

    recalcAddDueProjection();
}

function recalcAddDueProjection() {
    var direction = document.querySelector('input[name="adjustment_direction"]:checked')?.value || 'increase';
    var amountInput = document.getElementById('addDueAmountInput');
    var amount = parseFloat(amountInput?.value || 0);
    var previewEl = document.getElementById('addDuePreviewBox');
    var projOpeningEl = document.getElementById('previewProjOpeningDue');
    var projTotalEl = document.getElementById('previewProjTotalDue');
    var submitBtn = document.getElementById('addDueSubmitBtn');
    var alertMax = document.getElementById('addDueDecreaseAlert');

    if (isNaN(amount) || amount <= 0) {
        if (previewEl) previewEl.classList.add('hidden');
        if (alertMax) alertMax.classList.add('hidden');
        if (submitBtn) submitBtn.disabled = false;
        return;
    }

    if (previewEl) previewEl.classList.remove('hidden');

    var isDecrease = direction === 'decrease';
    var newOpeningDue = 0;
    var newTotalDue = 0;

    if (isDecrease) {
        if (amount > currentCustomerOpeningDue) {
            if (alertMax) {
                alertMax.classList.remove('hidden');
                alertMax.textContent = 'Cannot reduce more than current opening due (' + currentCustomerOpeningDue.toFixed(2) + ' ' + addDueCurrencySymbol + ').';
            }
            if (submitBtn) submitBtn.disabled = true;
            newOpeningDue = 0;
        } else {
            if (alertMax) alertMax.classList.add('hidden');
            if (submitBtn) submitBtn.disabled = false;
            newOpeningDue = Math.max(0, currentCustomerOpeningDue - amount);
        }
        newTotalDue = Math.max(0, currentCustomerTotalDue - amount);
    } else {
        if (alertMax) alertMax.classList.add('hidden');
        if (submitBtn) submitBtn.disabled = false;
        newOpeningDue = currentCustomerOpeningDue + amount;
        newTotalDue = currentCustomerTotalDue + amount;
    }

    if (projOpeningEl) projOpeningEl.textContent = newOpeningDue.toFixed(2) + ' ' + addDueCurrencySymbol;
    if (projTotalEl) projTotalEl.textContent = newTotalDue.toFixed(2) + ' ' + addDueCurrencySymbol;
}

function submitAddCustomerDue(event) {
    event.preventDefault();
    var form = event.target;
    var submitBtn = document.getElementById('addDueSubmitBtn');
    var formData = new FormData(form);
    var amount = parseFloat(formData.get('amount') || 0);
    var direction = formData.get('adjustment_direction') || 'increase';

    if (isNaN(amount) || amount <= 0) {
        showToast('Please enter a valid amount greater than 0.', 'warning', 3000);
        return;
    }

    if (direction === 'decrease' && amount > currentCustomerOpeningDue) {
        showToast('Cannot reduce more than current opening due (' + currentCustomerOpeningDue.toFixed(2) + ' ' + addDueCurrencySymbol + ').', 'error', 4000);
        return;
    }

    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1.5"></i> Processing...';
    }

    var payload = {
        amount: amount,
        adjustment_direction: direction,
        due_type: formData.get('due_type') || 'opening_due',
        effective_date: formData.get('effective_date') || null,
        reference_no: formData.get('reference_no') || null,
        note: formData.get('note') || null,
        _token: '{{ csrf_token() }}'
    };

    fetch('{{ route("customers.add-due", $customer) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': payload._token
        },
        body: JSON.stringify(payload)
    })
    .then(function(r) {
        if (!r.ok) {
            return r.json().then(function(err) { return Promise.reject(err); });
        }
        return r.json();
    })
    .then(function(result) {
        if (result.success !== false) {
            closeAddCustomerDueModal();
            showToast(result.message || 'Customer due adjusted successfully!', 'success', 4000);
            if (result.receipt_url) {
                window.open(result.receipt_url, '_blank');
            }
            setTimeout(function() {
                window.location.reload();
            }, 1000);
        } else {
            showToast(result.message || 'Failed to adjust due.', 'error', 5000);
            if (submitBtn) {
                submitBtn.disabled = false;
                onAdjustmentDirectionChange(direction);
            }
        }
    })
    .catch(function(error) {
        var msg = error.message || (error.errors ? Object.values(error.errors).flat().join(', ') : 'An unexpected error occurred.');
        showToast(msg, 'error', 5000);
        if (submitBtn) {
            submitBtn.disabled = false;
            onAdjustmentDirectionChange(direction);
        }
    });
}

document.getElementById('addCustomerDueModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeAddCustomerDueModal();
});
</script>

<!-- Add / Adjust Customer Due Modal (ERP Standard) -->
@if(auth()->user()?->hasPermission('customers.edit'))
<div id="addCustomerDueModal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden overflow-y-auto" style="display: none;">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full border border-slate-200 overflow-hidden my-8 animate-in fade-in zoom-in duration-200">
        <div class="p-6">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 flex items-center justify-center shadow-xs">
                        <i class="fas fa-file-invoice-dollar text-base"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Add / Adjust Customer Due</h3>
                        <p class="text-2xs text-slate-500">{{ $customer->name }} &bull; ID: #{{ $customer->id }}</p>
                    </div>
                </div>
                <button type="button" onclick="closeAddCustomerDueModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <!-- Current Balance Overview Card -->
            <div class="p-3 bg-slate-50 border border-slate-200/90 rounded-xl mb-4 flex items-center justify-between text-xs">
                <div>
                    <span class="text-2xs font-bold text-slate-500 uppercase tracking-wider block">Current Opening Due</span>
                    <strong class="text-sm font-bold text-amber-700 font-mono">৳ {{ number_format((float) ($customer->due_balance ?? 0), 2) }}</strong>
                </div>
                <div class="text-right">
                    <span class="text-2xs font-bold text-slate-500 uppercase tracking-wider block">Total Receivable</span>
                    <strong class="text-sm font-bold text-slate-900 font-mono">৳ {{ number_format(app(\App\Modules\Crm\Services\CustomerService::class)->getCustomerDueAmount($customer), 2) }}</strong>
                </div>
            </div>

            <form id="addCustomerDueForm" onsubmit="submitAddCustomerDue(event)" class="space-y-4">
                <!-- Adjustment Direction: Increase vs Decrease -->
                <div>
                    <label class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Adjustment Action <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <label id="dirIncreaseCard" class="flex items-center gap-2 p-2.5 rounded-xl border border-amber-500 bg-amber-50/50 ring-1 ring-amber-500 cursor-pointer transition-all text-xs font-semibold text-slate-800">
                            <input type="radio" name="adjustment_direction" value="increase" checked onchange="onAdjustmentDirectionChange('increase')" class="text-amber-600 focus:ring-amber-500">
                            <div class="flex items-center gap-1.5">
                                <i class="fas fa-plus-circle text-amber-600 text-xs"></i>
                                <span>Increase (Debit)</span>
                            </div>
                        </label>
                        <label id="dirDecreaseCard" class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer transition-all text-xs font-semibold text-slate-800 hover:border-purple-300">
                            <input type="radio" name="adjustment_direction" value="decrease" onchange="onAdjustmentDirectionChange('decrease')" class="text-purple-600 focus:ring-purple-500">
                            <div class="flex items-center gap-1.5">
                                <i class="fas fa-minus-circle text-purple-600 text-xs"></i>
                                <span>Reduce (Credit)</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Adjustment Nature / Classification -->
                <div>
                    <label class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Classification <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center gap-2 p-2 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer hover:border-slate-300 transition-colors text-xs font-medium text-slate-800">
                            <input type="radio" name="due_type" value="opening_due" checked class="text-slate-700 focus:ring-slate-500">
                            <span id="labelDueTypeOpening">Opening Balance</span>
                        </label>
                        <label class="flex items-center gap-2 p-2 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer hover:border-slate-300 transition-colors text-xs font-medium text-slate-800">
                            <input type="radio" name="due_type" value="direct_adjustment" class="text-slate-700 focus:ring-slate-500">
                            <span id="labelDueTypeDirect">Direct Due Charge</span>
                        </label>
                    </div>
                </div>

                <!-- Amount -->
                <div>
                    <label class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Adjustment Amount (BDT) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 text-sm font-bold font-mono">
                            ৳
                        </div>
                        <input type="number" id="addDueAmountInput" name="amount" step="0.01" min="0.01" placeholder="0.00" required oninput="recalcAddDueProjection()"
                            class="w-full pl-9 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold text-slate-900 font-mono focus:bg-white focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-colors">
                    </div>
                    <div id="addDueDecreaseAlert" class="hidden mt-1.5 p-2 rounded-lg bg-rose-50 text-rose-700 text-2xs font-semibold border border-rose-200"></div>
                </div>

                <!-- Projected Balance Real-time Preview -->
                <div id="addDuePreviewBox" class="hidden p-3 rounded-xl bg-amber-50/60 border border-amber-200/80 text-xs">
                    <div class="flex items-center justify-between text-2xs text-slate-600 mb-1">
                        <span>Projected Opening Due:</span>
                        <strong id="previewProjOpeningDue" class="font-mono text-amber-900 font-bold">0.00 {{ $modalCurrency }}</strong>
                    </div>
                    <div class="flex items-center justify-between text-2xs text-slate-600 border-t border-amber-200/60 pt-1">
                        <span>Projected Total Due:</span>
                        <strong id="previewProjTotalDue" class="font-mono text-slate-900 font-bold">0.00 {{ $modalCurrency }}</strong>
                    </div>
                </div>

                <!-- Effective Date & Reference -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Effective Date
                        </label>
                        <input type="date" name="effective_date" value="{{ date('Y-m-d') }}"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-amber-500 transition-colors">
                    </div>
                    <div>
                        <label class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Reference / Memo #
                        </label>
                        <input type="text" name="reference_no" placeholder="e.g. CORR-01, PREV-02"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-amber-500 transition-colors">
                    </div>
                </div>

                <!-- Note / Reason -->
                <div>
                    <label class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Notes / Reason
                    </label>
                    <textarea name="note" rows="2" placeholder="e.g. Opening balance correction / Customer waiver"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:ring-2 focus:ring-amber-500 transition-colors"></textarea>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeAddCustomerDueModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" id="addDueSubmitBtn" class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors cursor-pointer">
                        <i class="fas fa-plus-circle mr-1.5"></i> Add Due Balance
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

