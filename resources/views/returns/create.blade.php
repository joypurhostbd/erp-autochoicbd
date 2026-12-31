@extends('layouts.app')

@section('title', 'Create Product Return')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">

    <!-- Header Section -->
    <div class="mb-8">
        <a href="{{ route('returns.index') }}" class="text-sm font-medium text-orange-600 hover:text-orange-800 flex items-center gap-1 mb-2">
            <i class="fas fa-arrow-left text-xs"></i> Back to Product Returns
        </a>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Create New Product Return Request</h1>
        <p class="mt-1 text-sm text-gray-500">Lookup original sales order invoice or scan product Serial/IMEI to initiate return.</p>
    </div>

    <!-- Flash & Validation Messages -->
    @if(session('error'))
        <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 text-sm rounded-r-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <i class="fas fa-exclamation-circle text-red-500 text-base"></i>
                <span class="font-medium">{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-red-400 hover:text-red-600"><i class="fas fa-times"></i></button>
        </div>
    @endif

    @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 text-sm rounded-r-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <i class="fas fa-check-circle text-emerald-500 text-base"></i>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-emerald-600"><i class="fas fa-times"></i></button>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 p-4 bg-amber-50 border-l-4 border-amber-500 text-amber-800 text-sm rounded-r-lg shadow-sm">
            <div class="flex items-center gap-2 font-semibold mb-1">
                <i class="fas fa-exclamation-triangle text-amber-500 text-base"></i>
                <span>Please fix the following errors before submitting:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-xs text-amber-700 ml-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Step 1: Order Lookup Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
        <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-orange-100 text-orange-600 text-xs flex items-center justify-center font-bold">1</span>
            Invoice & IMEI Lookup
        </h2>

        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <input type="text" 
                       id="search-query-input" 
                       value="{{ request('order_id') ? request('order_id') : old('sales_order_id', '') }}"
                       placeholder="Enter Invoice No (e.g. POS-20260820-0001), IMEI/Serial, Customer Phone, or Order ID..." 
                       class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-orange-500 focus:border-orange-500">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <i class="fas fa-barcode"></i>
                </div>
            </div>
            <button type="button" 
                    id="lookup-order-btn" 
                    class="px-6 py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-medium text-sm rounded-lg shadow-sm transition-colors flex items-center justify-center gap-2 disabled:opacity-50">
                <i class="fas fa-spinner fa-spin hidden" id="lookup-spinner"></i>
                <i class="fas fa-search" id="lookup-icon"></i>
                <span>Lookup Order</span>
            </button>
        </div>

        <div id="search-error-box" class="mt-3 p-3 bg-red-50 text-red-700 text-sm rounded-lg border border-red-200 hidden"></div>
    </div>

    <!-- Step 2: Order & Item Selection Form -->
    <div id="order-details-section" class="hidden">
        <form action="{{ route('returns.store') }}" method="POST" id="returns-submit-form">
            @csrf
            <input type="hidden" name="sales_order_id" id="sales-order-id-field" value="">
            <input type="hidden" name="return_mode" id="return-mode-field" value="refund">

            <!-- Order Summary Banner -->
            <div class="bg-orange-50/50 border border-orange-200 rounded-xl p-5 mb-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-4">
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase">Invoice Number</span>
                    <p class="text-base font-bold text-gray-900 mt-0.5" id="order-number-display">-</p>
                    <p class="text-[11px] text-gray-500 mt-0.5" id="order-date-display"></p>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase">Customer</span>
                    <p class="text-base font-bold text-gray-900 mt-0.5" id="customer-name-display">-</p>
                    <p class="text-xs text-gray-500 mt-0.5" id="customer-phone-display"></p>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase">Customer Ledger</span>
                    <p class="text-xs font-bold text-rose-600 mt-1" id="customer-due-display">Due: 0.00 BDT</p>
                    <p class="text-xs font-bold text-blue-600 mt-0.5" id="customer-credit-display">Credit: 0.00 BDT</p>
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500 uppercase block">Receiving Warehouse</label>
                    <select name="warehouse_id" id="receiving-warehouse-select" class="mt-1 border border-gray-300 rounded-lg text-xs py-1.5 px-2 w-full focus:ring-orange-500 focus:border-orange-500 bg-white font-medium">
                        @foreach($warehouses ?? [] as $wh)
                        <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase">Total Invoice</span>
                    <p class="text-base font-bold text-gray-900 mt-0.5" id="total-amount-display">0.00 BDT</p>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase">Paid Amount</span>
                    <p class="text-base font-bold text-emerald-600 mt-0.5" id="paid-amount-display">0.00 BDT</p>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase">Invoice Outstanding</span>
                    <p class="text-base font-bold text-rose-600 mt-0.5" id="due-amount-display">0.00 BDT</p>
                    <span id="payment-status-badge" class="inline-block mt-0.5 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-gray-100 text-gray-700"></span>
                </div>
            </div>

            <!-- Unpaid / Partial Due Advisory Banner -->
            <div id="unpaid-advisory-banner" class="hidden mb-6 p-4 bg-amber-50 border border-amber-300 rounded-xl flex items-start gap-3">
                <i class="fas fa-exclamation-triangle text-amber-600 mt-0.5 text-lg"></i>
                <div class="text-xs text-amber-900 leading-relaxed">
                    <span class="font-bold text-sm block mb-0.5">Invoice Due Notice: Outstanding Due Balance Detected</span>
                    This invoice has an outstanding due amount of <span id="advisory-due-amount" class="font-bold font-mono">0.00 BDT</span>.
                    For unpaid items, returns must be settled via <span class="font-bold">"Adjust Against Invoice Due"</span> or <span class="font-bold">"Store Credit"</span>. Direct cash/bank payout is strictly restricted to previously paid cash to prevent financial discrepancy.
                </div>
            </div>

            <!-- Itemized Selection Card with Quick Barcode / IMEI Scanner Input -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-8">
                <div class="p-5 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-orange-100 text-orange-600 text-xs flex items-center justify-center font-bold">2</span>
                        Select Items to Return
                    </h2>

                    <!-- Quick Barcode / IMEI Item Scanner Input -->
                    <div class="relative w-full sm:w-96">
                        <input type="text" 
                               id="item-scan-input" 
                               placeholder="Scan Product Barcode, SKU, or IMEI to Return..." 
                               class="w-full pl-9 pr-4 py-2 border border-orange-300 rounded-lg text-xs focus:ring-orange-500 focus:border-orange-500 bg-orange-50/40 font-medium">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-orange-600">
                            <i class="fas fa-barcode text-sm"></i>
                        </div>
                    </div>
                </div>

                <!-- Scan Feedback Alerts -->
                <div id="scan-feedback-success" class="mx-5 mt-4 p-3 bg-emerald-50 text-emerald-800 text-xs rounded-lg border border-emerald-200 font-medium hidden"></div>
                <div id="scan-feedback-error" class="mx-5 mt-4 p-3 bg-red-50 text-red-800 text-xs rounded-lg border border-red-200 font-medium hidden"></div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Product</th>
                                <th scope="col" class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Unit Price</th>
                                <th scope="col" class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Sold Qty</th>
                                <th scope="col" class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Return Qty</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Settlement Mode</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Condition</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white" id="items-table-tbody">
                            <!-- Populated via JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Return Notes & Payout Calculations -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-orange-100 text-orange-600 text-xs flex items-center justify-center font-bold">3</span>
                        Return Reason & Notes
                    </h2>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Standard Reason Category</label>
                        <select id="reason-category-select" class="w-full border border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-orange-500 mb-2 bg-white">
                            <option value="">-- Select Standard Reason --</option>
                            <option value="Defective / Hardware Fault">Defective / Hardware Fault</option>
                            <option value="Wrong Item / Wrong Specification Sent">Wrong Item / Wrong Specification Sent</option>
                            <option value="Damaged During Delivery / Transit">Damaged During Delivery / Transit</option>
                            <option value="Customer Dissatisfaction / Exchange Request">Customer Dissatisfaction / Exchange Request</option>
                            <option value="Billing / Contract Cancellation">Billing / Contract Cancellation</option>
                            <option value="Customer Changed Mind">Customer Changed Mind</option>
                            <option value="Custom">Other (Custom Reason)</option>
                        </select>
                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Reason Summary</label>
                        <input type="text" name="reason_summary" id="reason-summary-input" placeholder="e.g. Defective Item, Wrong Size, Customer Changed Mind" class="w-full border border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-orange-500">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Customer Remarks</label>
                            <textarea name="customer_note" rows="3" placeholder="Notes from customer..." class="w-full border border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-orange-500"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Staff Internal Note</label>
                            <textarea name="staff_note" rows="3" placeholder="Internal notes..." class="w-full border border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-orange-500"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Financial Calculation Card -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Payout Calculation</h2>

                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between text-gray-600">
                            <span>Return Subtotal</span>
                            <span class="font-medium text-gray-900" id="calc-subtotal-display">0.00 BDT</span>
                        </div>
                        <div class="flex justify-between text-gray-600" id="calc-discount-row">
                            <span class="flex items-center gap-1">
                                <span>Discount Adjustment</span>
                                <i class="fas fa-info-circle text-xs text-gray-400" title="Pro-rated item and invoice discounts"></i>
                            </span>
                            <span class="font-medium text-red-600" id="calc-discount-display">-0.00 BDT</span>
                        </div>
                        <div class="flex justify-between text-gray-600" id="calc-tax-row">
                            <span class="flex items-center gap-1">
                                <span>Tax Adjustment</span>
                                <i class="fas fa-info-circle text-xs text-gray-400" title="Pro-rated invoice VAT/Tax"></i>
                            </span>
                            <span class="font-medium text-emerald-600" id="calc-tax-display">+0.00 BDT</span>
                        </div>
                        <div class="flex justify-between items-center text-gray-600">
                            <span>Restocking Fee Deduction</span>
                            <input type="number" step="0.01" min="0" value="0.00" name="restocking_fee" id="restocking-fee-input" class="w-24 border border-gray-300 rounded-lg text-xs text-right py-1 px-2 focus:ring-orange-500">
                        </div>
                        <div class="border-t border-gray-200 pt-3 flex justify-between text-base font-bold text-gray-900">
                            <span>Net Refund Amount</span>
                            <span class="text-orange-600 font-bold" id="calc-net-refund-display">0.00 BDT</span>
                        </div>
                        <div id="unpaid-breakdown-note" class="hidden text-xs bg-amber-50 p-2.5 rounded-lg border border-amber-200 text-amber-900 space-y-1 mt-2">
                            <div class="flex justify-between">
                                <span>Net Due Adjustment:</span>
                                <span class="font-bold font-mono" id="calc-adjust-due-display">0.00 BDT</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Max Cash Refundable:</span>
                                <span class="font-bold font-mono" id="calc-max-cash-display">0.00 BDT</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6">
                        <button type="submit" 
                                id="submit-return-btn"
                                disabled
                                class="w-full py-3 bg-orange-600 hover:bg-orange-700 text-white font-semibold rounded-lg shadow-sm transition-colors text-sm disabled:opacity-50 disabled:cursor-not-allowed">
                            Submit Product Return Request
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    let currentOrder = null;
    let selectedQtys = {};
    let selectedSerialsByItem = {};

    const searchInput = document.getElementById('search-query-input');
    const lookupBtn = document.getElementById('lookup-order-btn');
    const lookupSpinner = document.getElementById('lookup-spinner');
    const lookupIcon = document.getElementById('lookup-icon');
    const searchErrorBox = document.getElementById('search-error-box');

    const orderSection = document.getElementById('order-details-section');
    const salesOrderIdField = document.getElementById('sales-order-id-field');
    const orderNumberDisplay = document.getElementById('order-number-display');
    const customerNameDisplay = document.getElementById('customer-name-display');
    const customerPhoneDisplay = document.getElementById('customer-phone-display');
    const warehouseNameDisplay = document.getElementById('warehouse-name-display');
    const totalAmountDisplay = document.getElementById('total-amount-display');
    const paidAmountDisplay = document.getElementById('paid-amount-display');
    const dueAmountDisplay = document.getElementById('due-amount-display');
    const paymentStatusBadge = document.getElementById('payment-status-badge');
    const unpaidAdvisoryBanner = document.getElementById('unpaid-advisory-banner');
    const advisoryDueAmount = document.getElementById('advisory-due-amount');

    const itemScanInput = document.getElementById('item-scan-input');
    const scanSuccessBox = document.getElementById('scan-feedback-success');
    const scanErrorBox = document.getElementById('scan-feedback-error');
    const itemsTbody = document.getElementById('items-table-tbody');

    const calcSubtotalDisplay = document.getElementById('calc-subtotal-display');
    const calcDiscountDisplay = document.getElementById('calc-discount-display');
    const restockingFeeInput = document.getElementById('restocking-fee-input');
    const calcNetRefundDisplay = document.getElementById('calc-net-refund-display');
    const submitBtn = document.getElementById('submit-return-btn');
    const returnForm = document.getElementById('returns-submit-form');

    function formatMoney(amount) {
        const n = parseFloat(amount) || 0;
        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function showSearchError(msg) {
        searchErrorBox.textContent = msg;
        searchErrorBox.classList.remove('hidden');
    }

    function hideSearchError() {
        searchErrorBox.textContent = '';
        searchErrorBox.classList.add('hidden');
    }

    function showScanFeedback(successMsg, errorMsg) {
        if (successMsg) {
            scanSuccessBox.innerHTML = '<i class="fas fa-check-circle mr-1.5"></i> ' + successMsg;
            scanSuccessBox.classList.remove('hidden');
        } else {
            scanSuccessBox.classList.add('hidden');
        }

        if (errorMsg) {
            scanErrorBox.innerHTML = '<i class="fas fa-exclamation-triangle mr-1.5"></i> ' + errorMsg;
            scanErrorBox.classList.remove('hidden');
        } else {
            scanErrorBox.classList.add('hidden');
        }
    }

    function renderOrderItems() {
        if (!currentOrder || !Array.isArray(currentOrder.items)) return;

        itemsTbody.innerHTML = '';
        currentOrder.items.forEach((item, index) => {
            const qty = selectedQtys[item.id] || 0;
            const lineTotal = qty * (parseFloat(item.unit_price) || 0);
            const availableSerials = Array.isArray(item.available_serials) ? item.available_serials : [];
            const returnedSerials = Array.isArray(item.returned_serials_list) ? item.returned_serials_list : [];
            const hasSerials = availableSerials.length > 0;

            if (!selectedSerialsByItem[item.id]) {
                selectedSerialsByItem[item.id] = [];
            }

            const tr = document.createElement('tr');
            tr.id = `item-row-${item.id}`;
            if (qty > 0) {
                tr.className = 'bg-orange-50/50';
            }

            // Interactive Serial / IMEI Pills Markup
            let serialsMarkup = '';
            if (hasSerials) {
                const chips = availableSerials.map(s => {
                    const isSelected = selectedSerialsByItem[item.id].includes(s);
                    const activeClasses = isSelected 
                        ? 'bg-emerald-600 text-white font-bold ring-2 ring-emerald-400 shadow-xs' 
                        : 'bg-gray-100 text-gray-700 hover:bg-gray-200 border border-gray-300';
                    const checkIcon = isSelected 
                        ? '<i class="fas fa-check-circle mr-1 text-xs"></i>' 
                        : '<i class="far fa-circle mr-1 text-xs text-gray-400"></i>';

                    return `<button type="button" 
                                    data-item-id="${item.id}" 
                                    data-serial="${s}" 
                                    class="serial-pill inline-flex items-center px-2.5 py-1 rounded-md text-xs font-mono transition-all cursor-pointer ${activeClasses}">
                                ${checkIcon} ${s}
                            </button>`;
                }).join('');

                const returnedChips = returnedSerials.map(s => {
                    return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono bg-red-50 text-red-600 border border-red-200 line-through opacity-75" title="Already returned">
                                <i class="fas fa-times-circle mr-1 text-[10px]"></i> ${s}
                            </span>`;
                }).join('');

                serialsMarkup = `
                    <div class="mt-3 p-3 bg-slate-50 border border-slate-200 rounded-lg">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-gray-700 flex items-center gap-1.5">
                                <i class="fas fa-microchip text-orange-600"></i>
                                Select Serial / IMEI to Return:
                            </span>
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-medium text-gray-500" id="serial-count-${item.id}">
                                    ${selectedSerialsByItem[item.id].length} of ${availableSerials.length} selected
                                </span>
                                <button type="button" 
                                        data-select-all-serials="${item.id}" 
                                        class="select-all-serials-btn text-[11px] font-semibold text-orange-600 hover:text-orange-800 underline">
                                    All
                                </button>
                                <span class="text-gray-300">|</span>
                                <button type="button" 
                                        data-clear-serials="${item.id}" 
                                        class="clear-serials-btn text-[11px] font-semibold text-gray-500 hover:text-gray-700 underline">
                                    Clear
                                </button>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1.5" id="serial-chips-container-${item.id}">
                            ${chips}
                        </div>
                        ${returnedChips ? `
                        <div class="mt-2 pt-2 border-t border-slate-200 flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] font-medium text-gray-400">Previously Returned:</span>
                            ${returnedChips}
                        </div>` : ''}
                        <input type="hidden" name="items[${index}][serial_imei]" id="item-serial-field-${item.id}" value="${selectedSerialsByItem[item.id].join(', ')}">
                    </div>
                `;
            } else {
                // For non-pre-serialized products or manual entry
                serialsMarkup = `
                    <div class="mt-2">
                        <div class="relative">
                            <input type="text" 
                                   name="items[${index}][serial_imei]" 
                                   id="item-serial-field-${item.id}"
                                   data-item-id="${item.id}"
                                   placeholder="Scan / enter Serial / IMEI (optional)..." 
                                   class="manual-serial-input w-full pl-7 pr-3 py-1 text-xs border border-gray-300 rounded-md font-mono focus:ring-orange-500 focus:border-orange-500 bg-gray-50/50">
                            <div class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none text-gray-400">
                                <i class="fas fa-barcode text-[11px]"></i>
                            </div>
                        </div>
                    </div>
                `;
            }

            let returnedBadge = (parseFloat(item.already_returned_quantity) > 0 && !hasSerials)
                ? `<div class="text-xs text-orange-700 bg-orange-50 border border-orange-200 rounded px-2 py-1 mt-1 inline-block">
                    <span class="font-semibold">Already Returned: ${item.already_returned_quantity} pcs</span>
                   </div>`
                : '';

            let discountBadge = (parseFloat(item.discount_amount) > 0)
                ? `<div class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded px-1.5 py-0.5 mt-1 inline-flex items-center gap-1">
                    <i class="fas fa-tag text-[10px]"></i>
                    <span>Sold with discount (${item.discount_rate ? item.discount_rate + '%' : formatMoney(item.discount_amount) + ' BDT'})</span>
                   </div>`
                : '';

            tr.innerHTML = `
                <td class="px-4 py-4 max-w-xs sm:max-w-sm">
                    <div class="text-sm font-semibold text-gray-900">${item.product_name || ''}</div>
                    ${item.product_sku ? `<div class="text-xs text-gray-500 font-mono mt-0.5">SKU: ${item.product_sku}</div>` : ''}
                    ${returnedBadge}
                    ${discountBadge}
                    ${serialsMarkup}
                    <input type="hidden" name="items[${index}][sales_order_item_id]" value="${item.id}">
                </td>
                <td class="px-4 py-4 text-center text-sm font-medium text-gray-700 align-top pt-5">${formatMoney(item.unit_price)}</td>
                <td class="px-4 py-4 text-center text-sm text-gray-500 align-top pt-5">${item.quantity} pcs</td>
                <td class="px-4 py-4 text-center align-top pt-4">
                    <div class="inline-flex items-center gap-1.5">
                        <input type="number" 
                               step="1" 
                               min="0" 
                               max="${item.returnable_quantity}" 
                               value="${qty}" 
                               data-item-id="${item.id}"
                               data-unit-price="${item.unit_price}"
                               data-max-qty="${item.returnable_quantity}"
                               name="items[${index}][return_quantity]" 
                               ${item.returnable_quantity <= 0 ? 'disabled' : ''}
                               class="qty-input w-20 border border-gray-300 rounded-lg text-sm text-center py-1.5 focus:ring-orange-500 focus:border-orange-500 disabled:bg-gray-100 disabled:cursor-not-allowed font-semibold">
                        ${item.returnable_quantity > 0 ? `
                        <button type="button" 
                                data-max-btn="${item.id}" 
                                class="max-btn px-2 py-1 text-[11px] font-semibold text-orange-600 bg-orange-50 hover:bg-orange-100 border border-orange-200 rounded transition-colors"
                                title="Set Max Quantity">
                            Max
                        </button>` : ''}
                    </div>
                    <div class="text-xs text-gray-400 mt-1">Max: ${item.returnable_quantity}</div>
                </td>
                <td class="px-4 py-4 align-top pt-4">
                    <select name="items[${index}][settlement_type]" class="border border-gray-300 rounded-lg text-xs py-1.5 px-2 focus:ring-orange-500 w-full sm:w-auto">
                        <option value="adjust_due" ${(parseFloat(currentOrder.due_amount || 0) > 0.0001) ? 'selected' : ''}>Adjust Against Invoice Due</option>
                        <option value="refund" ${(parseFloat(currentOrder.paid_amount || 0) > 0.0001 && parseFloat(currentOrder.due_amount || 0) <= 0.0001) ? 'selected' : ''}>Refund Payout</option>
                        <option value="exchange">Product Exchange</option>
                        <option value="store_credit">Store Credit</option>
                    </select>
                </td>
                <td class="px-4 py-4 align-top pt-4">
                    <select name="items[${index}][condition]" class="border border-gray-300 rounded-lg text-xs py-1.5 px-2 focus:ring-orange-500 w-full sm:w-auto">
                        <option value="sellable">Sellable (Good)</option>
                        <option value="open_box">Open Box</option>
                        <option value="damaged">Damaged / Defective</option>
                        <option value="scrap">Scrap</option>
                    </select>
                </td>
                <td class="px-4 py-4 text-right text-sm font-semibold text-gray-900 align-top pt-5" id="line-total-${item.id}">${formatMoney(lineTotal)} BDT</td>
            `;

            itemsTbody.appendChild(tr);
        });

        attachItemEvents();
        recalculateTotals();
    }

    function syncSerialPillsUI(itemId) {
        const item = currentOrder ? currentOrder.items.find(i => i.id == itemId) : null;
        if (!item || !Array.isArray(item.available_serials) || item.available_serials.length === 0) return;

        const container = document.getElementById(`serial-chips-container-${itemId}`);
        if (!container) return;

        const currentSelected = selectedSerialsByItem[itemId] || [];
        const pills = container.querySelectorAll(`.serial-pill[data-item-id="${itemId}"]`);

        pills.forEach(pill => {
            const serial = pill.dataset.serial;
            const isSelected = currentSelected.includes(serial);

            if (isSelected) {
                pill.className = 'serial-pill inline-flex items-center px-2.5 py-1 rounded-md text-xs font-mono transition-all cursor-pointer bg-emerald-600 text-white font-bold ring-2 ring-emerald-400 shadow-xs';
                pill.innerHTML = `<i class="fas fa-check-circle mr-1 text-xs"></i> ${serial}`;
            } else {
                pill.className = 'serial-pill inline-flex items-center px-2.5 py-1 rounded-md text-xs font-mono transition-all cursor-pointer bg-gray-100 text-gray-700 hover:bg-gray-200 border border-gray-300';
                pill.innerHTML = `<i class="far fa-circle mr-1 text-xs text-gray-400"></i> ${serial}`;
            }
        });

        const countEl = document.getElementById(`serial-count-${itemId}`);
        if (countEl) {
            countEl.textContent = `${currentSelected.length} of ${item.available_serials.length} selected`;
        }

        const serialField = document.getElementById(`item-serial-field-${itemId}`);
        if (serialField) {
            serialField.value = currentSelected.join(', ');
        }
    }

    function attachItemEvents() {
        // Serial Pill Click Events
        document.querySelectorAll('.serial-pill').forEach(pill => {
            pill.addEventListener('click', function() {
                const itemId = this.dataset.itemId;
                const serial = this.dataset.serial;
                const item = currentOrder.items.find(i => i.id == itemId);
                if (!item) return;

                if (!selectedSerialsByItem[itemId]) {
                    selectedSerialsByItem[itemId] = [];
                }

                const idx = selectedSerialsByItem[itemId].indexOf(serial);
                if (idx > -1) {
                    selectedSerialsByItem[itemId].splice(idx, 1);
                } else {
                    if (selectedSerialsByItem[itemId].length >= item.returnable_quantity) {
                        showScanFeedback(null, `Cannot select more than ${item.returnable_quantity} serials for "${item.product_name}".`);
                        return;
                    }
                    selectedSerialsByItem[itemId].push(serial);
                }

                const newQty = selectedSerialsByItem[itemId].length;
                selectedQtys[itemId] = newQty;

                const input = document.querySelector(`.qty-input[data-item-id="${itemId}"]`);
                if (input) input.value = newQty;

                const row = document.getElementById(`item-row-${itemId}`);
                if (row) {
                    if (newQty > 0) row.classList.add('bg-orange-50/50');
                    else row.classList.remove('bg-orange-50/50');
                }

                const lineTotalEl = document.getElementById(`line-total-${itemId}`);
                if (lineTotalEl) {
                    const price = parseFloat(item.unit_price) || 0;
                    lineTotalEl.textContent = formatMoney(newQty * price) + ' BDT';
                }

                syncSerialPillsUI(itemId);
                recalculateTotals();
            });
        });

        // Select All Serials Button
        document.querySelectorAll('.select-all-serials-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const itemId = this.dataset.selectAllSerials;
                const item = currentOrder.items.find(i => i.id == itemId);
                if (!item || !Array.isArray(item.available_serials)) return;

                selectedSerialsByItem[itemId] = item.available_serials.slice(0, (int = item.returnable_quantity));
                const newQty = selectedSerialsByItem[itemId].length;
                selectedQtys[itemId] = newQty;

                const input = document.querySelector(`.qty-input[data-item-id="${itemId}"]`);
                if (input) input.value = newQty;

                const row = document.getElementById(`item-row-${itemId}`);
                if (row) row.classList.add('bg-orange-50/50');

                const lineTotalEl = document.getElementById(`line-total-${itemId}`);
                if (lineTotalEl) {
                    const price = parseFloat(item.unit_price) || 0;
                    lineTotalEl.textContent = formatMoney(newQty * price) + ' BDT';
                }

                syncSerialPillsUI(itemId);
                recalculateTotals();
            });
        });

        // Clear Serials Button
        document.querySelectorAll('.clear-serials-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const itemId = this.dataset.clearSerials;
                const item = currentOrder.items.find(i => i.id == itemId);
                if (!item) return;

                selectedSerialsByItem[itemId] = [];
                selectedQtys[itemId] = 0;

                const input = document.querySelector(`.qty-input[data-item-id="${itemId}"]`);
                if (input) input.value = 0;

                const row = document.getElementById(`item-row-${itemId}`);
                if (row) row.classList.remove('bg-orange-50/50');

                const lineTotalEl = document.getElementById(`line-total-${itemId}`);
                if (lineTotalEl) {
                    lineTotalEl.textContent = '0.00 BDT';
                }

                syncSerialPillsUI(itemId);
                recalculateTotals();
            });
        });

        // Quantity Input Event
        document.querySelectorAll('.qty-input').forEach(input => {
            input.addEventListener('input', function() {
                const itemId = this.dataset.itemId;
                const max = parseFloat(this.dataset.maxQty) || 0;
                const item = currentOrder ? currentOrder.items.find(i => i.id == itemId) : null;
                let val = parseFloat(this.value) || 0;
                if (val < 0) val = 0;
                if (val > max) val = max;
                this.value = val;
                selectedQtys[itemId] = val;

                // If item has available serials, auto-select the first N serials
                if (item && Array.isArray(item.available_serials) && item.available_serials.length > 0) {
                    selectedSerialsByItem[itemId] = item.available_serials.slice(0, Math.floor(val));
                    syncSerialPillsUI(itemId);
                }

                const row = document.getElementById(`item-row-${itemId}`);
                if (row) {
                    if (val > 0) row.classList.add('bg-orange-50/50');
                    else row.classList.remove('bg-orange-50/50');
                }

                const lineTotalEl = document.getElementById(`line-total-${itemId}`);
                if (lineTotalEl) {
                    const price = parseFloat(this.dataset.unitPrice) || 0;
                    lineTotalEl.textContent = formatMoney(val * price) + ' BDT';
                }

                recalculateTotals();
            });
        });

        // Max Button Event
        document.querySelectorAll('.max-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const itemId = this.dataset.maxBtn;
                const input = document.querySelector(`.qty-input[data-item-id="${itemId}"]`);
                const item = currentOrder ? currentOrder.items.find(i => i.id == itemId) : null;
                if (input && item) {
                    const max = parseFloat(input.dataset.maxQty) || 0;
                    input.value = max;
                    selectedQtys[itemId] = max;

                    if (Array.isArray(item.available_serials) && item.available_serials.length > 0) {
                        selectedSerialsByItem[itemId] = item.available_serials.slice(0, Math.floor(max));
                        syncSerialPillsUI(itemId);
                    }

                    const row = document.getElementById(`item-row-${itemId}`);
                    if (row) row.classList.add('bg-orange-50/50');

                    const lineTotalEl = document.getElementById(`line-total-${itemId}`);
                    if (lineTotalEl) {
                        const price = parseFloat(input.dataset.unitPrice) || 0;
                        lineTotalEl.textContent = formatMoney(max * price) + ' BDT';
                    }

                    recalculateTotals();
                }
            });
        });
    }

    function recalculateTotals() {
        if (!currentOrder || !Array.isArray(currentOrder.items)) return;

        let subtotal = 0;
        let totalReturnQty = 0;
        let totalDiscountDeduction = 0;
        let totalTaxAdjustment = 0;

        const orderSubtotal = parseFloat(currentOrder.subtotal) || (currentOrder.items.reduce((acc, i) => acc + ((parseFloat(i.quantity) || 0) * (parseFloat(i.unit_price) || 0)), 0));
        const orderDiscount = (parseFloat(currentOrder.discount_amount) || 0) + (parseFloat(currentOrder.coupon_discount) || 0);

        currentOrder.items.forEach(item => {
            const q = selectedQtys[item.id] || 0;
            totalReturnQty += q;

            const unitPrice = parseFloat(item.unit_price) || 0;
            const lineRawSubtotal = q * unitPrice;
            subtotal += lineRawSubtotal;

            const itemSoldQty = Math.max(1, parseFloat(item.quantity) || 1);
            const itemDiscTotal = parseFloat(item.discount_amount) || 0;
            const lineItemDisc = (q / itemSoldQty) * itemDiscTotal;

            let globalDiscShare = 0;
            if (orderSubtotal > 0 && orderDiscount > 0) {
                globalDiscShare = (lineRawSubtotal / orderSubtotal) * orderDiscount;
            }

            const lineTotalDisc = lineItemDisc + globalDiscShare;
            totalDiscountDeduction += lineTotalDisc;

            const lineNetTotal = Math.max(0, lineRawSubtotal - lineTotalDisc);

            // Pro-rated Tax calculation
            const itemTaxTotal = parseFloat(item.tax_amount) || 0;
            const itemTaxRate = parseFloat(item.tax_rate) || 0;
            let lineItemTax = 0;
            if (itemTaxTotal > 0) {
                lineItemTax = (q / itemSoldQty) * itemTaxTotal;
            } else if (itemTaxRate > 0) {
                lineItemTax = lineNetTotal * (itemTaxRate / 100);
            }
            totalTaxAdjustment += lineItemTax;

            const lineTotalEl = document.getElementById(`line-total-${item.id}`);
            if (lineTotalEl) {
                lineTotalEl.textContent = formatMoney(lineNetTotal + lineItemTax) + ' BDT';
            }
        });

        const restockingFee = parseFloat(restockingFeeInput.value) || 0;
        const netRefund = Math.max(0, (subtotal - totalDiscountDeduction + totalTaxAdjustment) - restockingFee);

        calcSubtotalDisplay.textContent = formatMoney(subtotal) + ' BDT';
        if (calcDiscountDisplay) {
            calcDiscountDisplay.textContent = '-' + formatMoney(totalDiscountDeduction) + ' BDT';
        }
        const calcTaxDisplay = document.getElementById('calc-tax-display');
        if (calcTaxDisplay) {
            calcTaxDisplay.textContent = '+' + formatMoney(totalTaxAdjustment) + ' BDT';
        }
        calcNetRefundDisplay.textContent = formatMoney(netRefund) + ' BDT';

        const orderDue = currentOrder ? (parseFloat(currentOrder.due_amount) || 0) : 0;
        const orderPaid = currentOrder ? (parseFloat(currentOrder.paid_amount) || 0) : 0;
        const dueOffset = Math.min(orderDue, netRefund);
        const maxCash = Math.min(orderPaid, Math.max(0, netRefund - orderDue));

        const unpaidNote = document.getElementById('unpaid-breakdown-note');
        const calcAdjustDueDisplay = document.getElementById('calc-adjust-due-display');
        const calcMaxCashDisplay = document.getElementById('calc-max-cash-display');
        if (unpaidNote && orderDue > 0) {
            unpaidNote.classList.remove('hidden');
            if (calcAdjustDueDisplay) calcAdjustDueDisplay.textContent = formatMoney(dueOffset) + ' BDT';
            if (calcMaxCashDisplay) calcMaxCashDisplay.textContent = formatMoney(maxCash) + ' BDT';
        } else if (unpaidNote) {
            unpaidNote.classList.add('hidden');
        }

        const returnModeField = document.getElementById('return-mode-field');
        if (returnModeField) {
            if (orderDue > 0 && maxCash <= 0.0001) {
                returnModeField.value = 'adjust_due';
            } else {
                returnModeField.value = 'refund';
            }
        }

        if (totalReturnQty > 0 && netRefund > 0) {
            submitBtn.disabled = false;
        } else {
            submitBtn.disabled = true;
        }
    }

    function doSearchOrder() {
        const q = (searchInput.value || '').trim();
        if (!q) {
            showSearchError('Please enter an invoice number, serial/IMEI, customer phone, or order ID.');
            return;
        }

        hideSearchError();
        showScanFeedback(null, null);
        lookupBtn.disabled = true;
        lookupSpinner.classList.remove('hidden');
        lookupIcon.classList.add('hidden');

        fetch(`/returns/search-order?search=${encodeURIComponent(q)}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(async response => {
            lookupBtn.disabled = false;
            lookupSpinner.classList.add('hidden');
            lookupIcon.classList.remove('hidden');

            let result = {};
            try {
                result = await response.json();
            } catch (e) {
                result = {};
            }

            if (response.ok && result.success && result.data) {
                currentOrder = result.data;
                selectedQtys = {};
                selectedSerialsByItem = {};

                salesOrderIdField.value = currentOrder.id;
                orderNumberDisplay.textContent = currentOrder.order_number || '-';
                const orderDateEl = document.getElementById('order-date-display');
                if (orderDateEl) orderDateEl.textContent = currentOrder.order_date || '';

                customerNameDisplay.textContent = currentOrder.customer_name || 'Walk-in Customer';
                customerPhoneDisplay.textContent = currentOrder.customer_phone || '';

                const customerDueEl = document.getElementById('customer-due-display');
                if (customerDueEl) customerDueEl.textContent = 'Due: ' + formatMoney(currentOrder.customer_due_balance || 0) + ' BDT';

                const customerCreditEl = document.getElementById('customer-credit-display');
                if (customerCreditEl) customerCreditEl.textContent = 'Credit: ' + formatMoney(currentOrder.customer_store_credit_balance || 0) + ' BDT';

                const whSelect = document.getElementById('receiving-warehouse-select');
                if (whSelect && currentOrder.warehouse_id) {
                    whSelect.value = currentOrder.warehouse_id;
                }

                totalAmountDisplay.textContent = formatMoney(currentOrder.total_amount) + ' BDT';
                paidAmountDisplay.textContent = formatMoney(currentOrder.paid_amount) + ' BDT';
                dueAmountDisplay.textContent = formatMoney(currentOrder.due_amount) + ' BDT';

                const due = parseFloat(currentOrder.due_amount) || 0;
                const pStatus = (currentOrder.payment_status || 'unpaid').toUpperCase();
                paymentStatusBadge.textContent = pStatus;
                if (due <= 0.0001) {
                    paymentStatusBadge.className = 'inline-block mt-0.5 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800';
                    unpaidAdvisoryBanner.classList.add('hidden');
                } else {
                    paymentStatusBadge.className = 'inline-block mt-0.5 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-rose-100 text-rose-800';
                    advisoryDueAmount.textContent = formatMoney(due) + ' BDT';
                    unpaidAdvisoryBanner.classList.remove('hidden');
                }

                if (Array.isArray(currentOrder.items)) {
                    currentOrder.items.forEach(item => {
                        selectedQtys[item.id] = 0;
                        selectedSerialsByItem[item.id] = [];
                    });
                }

                orderSection.classList.remove('hidden');
                renderOrderItems();
            } else {
                currentOrder = null;
                orderSection.classList.add('hidden');
                showSearchError((result && result.message) ? result.message : 'No completed sales order found matching query.');
            }
        })
        .catch(err => {
            lookupBtn.disabled = false;
            lookupSpinner.classList.add('hidden');
            lookupIcon.classList.remove('hidden');
            currentOrder = null;
            orderSection.classList.add('hidden');
            showSearchError('Server communication error looking up sales order.');
        });
    }

    function doScanBarcode() {
        const query = (itemScanInput.value || '').trim().toLowerCase();
        if (!query || !currentOrder || !Array.isArray(currentOrder.items)) return;

        let matchedItem = null;
        let matchedSerial = null;

        for (let item of currentOrder.items) {
            const pName = (item.product_name || '').toLowerCase();
            const pSku = (item.product_sku || '').toLowerCase();
            const availSerials = Array.isArray(item.available_serials) ? item.available_serials : [];

            // Check if matches an available serial exactly
            for (let s of availSerials) {
                if (s.toLowerCase() === query) {
                    matchedItem = item;
                    matchedSerial = s;
                    break;
                }
            }

            if (matchedItem) break;

            if (pSku === query || pName.includes(query)) {
                matchedItem = item;
                break;
            }
        }

        if (matchedItem) {
            if (matchedSerial) {
                if (!selectedSerialsByItem[matchedItem.id]) {
                    selectedSerialsByItem[matchedItem.id] = [];
                }

                if (!selectedSerialsByItem[matchedItem.id].includes(matchedSerial)) {
                    if (selectedSerialsByItem[matchedItem.id].length < matchedItem.returnable_quantity) {
                        selectedSerialsByItem[matchedItem.id].push(matchedSerial);
                        const newQty = selectedSerialsByItem[matchedItem.id].length;
                        selectedQtys[matchedItem.id] = newQty;

                        const input = document.querySelector(`.qty-input[data-item-id="${matchedItem.id}"]`);
                        if (input) input.value = newQty;

                        const row = document.getElementById(`item-row-${matchedItem.id}`);
                        if (row) row.classList.add('bg-orange-50/50');

                        const lineTotalEl = document.getElementById(`line-total-${matchedItem.id}`);
                        if (lineTotalEl) {
                            const price = parseFloat(matchedItem.unit_price) || 0;
                            lineTotalEl.textContent = formatMoney(newQty * price) + ' BDT';
                        }

                        syncSerialPillsUI(matchedItem.id);
                        recalculateTotals();
                        showScanFeedback(`Selected Serial/IMEI "${matchedSerial}" for "${matchedItem.product_name}" (Return Qty: ${newQty})`, null);
                    } else {
                        showScanFeedback(null, `Maximum returnable quantity (${matchedItem.returnable_quantity}) reached for "${matchedItem.product_name}".`);
                    }
                } else {
                    showScanFeedback(`Serial/IMEI "${matchedSerial}" is already selected.`, null);
                }
            } else {
                const currentQty = selectedQtys[matchedItem.id] || 0;
                if (currentQty < matchedItem.returnable_quantity) {
                    const newQty = currentQty + 1;
                    selectedQtys[matchedItem.id] = newQty;

                    if (Array.isArray(matchedItem.available_serials) && matchedItem.available_serials.length > 0) {
                        selectedSerialsByItem[matchedItem.id] = matchedItem.available_serials.slice(0, newQty);
                        syncSerialPillsUI(matchedItem.id);
                    }

                    const input = document.querySelector(`.qty-input[data-item-id="${matchedItem.id}"]`);
                    if (input) input.value = newQty;

                    const row = document.getElementById(`item-row-${matchedItem.id}`);
                    if (row) row.classList.add('bg-orange-50/50');

                    const lineTotalEl = document.getElementById(`line-total-${matchedItem.id}`);
                    if (lineTotalEl) {
                        const price = parseFloat(matchedItem.unit_price) || 0;
                        lineTotalEl.textContent = formatMoney(newQty * price) + ' BDT';
                    }

                    recalculateTotals();
                    showScanFeedback(`Scanned "${matchedItem.product_name}" (Return Qty: ${newQty})`, null);
                } else {
                    showScanFeedback(null, `Maximum returnable quantity (${matchedItem.returnable_quantity}) reached for "${matchedItem.product_name}".`);
                }
            }
        } else {
            showScanFeedback(null, `No item or available Serial/IMEI matching "${query}" in this order.`);
        }

        itemScanInput.value = '';
    }

    lookupBtn.addEventListener('click', doSearchOrder);
    searchInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            doSearchOrder();
        }
    });

    itemScanInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            doScanBarcode();
        }
    });

    const reasonCategorySelect = document.getElementById('reason-category-select');
    const reasonSummaryInput = document.getElementById('reason-summary-input');
    if (reasonCategorySelect && reasonSummaryInput) {
        reasonCategorySelect.addEventListener('change', function() {
            if (this.value && this.value !== 'Custom') {
                reasonSummaryInput.value = this.value;
            }
        });
    }

    restockingFeeInput.addEventListener('input', recalculateTotals);

    returnForm.addEventListener('submit', function(e) {
        let totalQty = 0;
        Object.values(selectedQtys).forEach(q => totalQty += (parseFloat(q) || 0));

        if (totalQty <= 0) {
            e.preventDefault();
            alert('Please select at least one item to return with quantity greater than 0.');
            return false;
        }

        // Validate that each serialized item has exact number of serials selected
        if (currentOrder && Array.isArray(currentOrder.items)) {
            for (let item of currentOrder.items) {
                const q = selectedQtys[item.id] || 0;
                const availSerials = Array.isArray(item.available_serials) ? item.available_serials : [];
                if (q > 0 && availSerials.length > 0) {
                    const selSerials = selectedSerialsByItem[item.id] || [];
                    if (selSerials.length !== q) {
                        e.preventDefault();
                        alert(`Item "${item.product_name}" has return quantity ${q}, but ${selSerials.length} serial/IMEI(s) selected. Please select exactly ${q} serials before submitting.`);
                        return false;
                    }
                }
            }
        }
    });

    if (searchInput.value.trim() !== '') {
        doSearchOrder();
    }
})();
</script>
@endsection
