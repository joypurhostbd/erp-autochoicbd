@extends('layouts.app')

@section('title', 'Return Voucher ' . $salesReturn->return_number)

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">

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

    <!-- Top Navigation & Status Banner -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('returns.index') }}" class="text-sm font-medium text-orange-600 hover:text-orange-800 flex items-center gap-1 mb-2">
                <i class="fas fa-arrow-left text-xs"></i> Back to Product Returns
            </a>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight flex items-center gap-3">
                Return Voucher {{ $salesReturn->return_number }}
                @php
                    $statusClasses = [
                        'draft' => 'bg-gray-100 text-gray-800',
                        'pending_approval' => 'bg-amber-100 text-amber-800',
                        'approved' => 'bg-blue-100 text-blue-800',
                        'received' => 'bg-indigo-100 text-indigo-800',
                        'partially_received' => 'bg-indigo-50 text-indigo-700',
                        'inspected' => 'bg-purple-100 text-purple-800',
                        'partially_inspected' => 'bg-purple-50 text-purple-700',
                        'refunded' => 'bg-emerald-100 text-emerald-800',
                        'partially_refunded' => 'bg-emerald-50 text-emerald-700',
                        'completed' => 'bg-green-100 text-green-800',
                        'rejected' => 'bg-rose-100 text-rose-800',
                        'cancelled' => 'bg-red-100 text-red-800',
                    ];
                    $badgeClass = $statusClasses[$salesReturn->status] ?? 'bg-gray-100 text-gray-800';
                @endphp
                <span class="px-3 py-1 text-xs font-semibold rounded-full capitalize {{ $badgeClass }}">
                    {{ str_replace('_', ' ', $salesReturn->status) }}
                </span>
            </h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('returns.print-slip', $salesReturn->id) }}" target="_blank" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors flex items-center gap-2">
                <i class="fas fa-print"></i> Print Slip
            </a>

            <!-- Lifecycle Action Buttons -->
            @if($salesReturn->status === 'pending_approval')
                @hasPermission('returns.approve')
                <form action="{{ route('returns.approve', $salesReturn->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                        Approve Return
                    </button>
                </form>
                @endhasPermission
            @endif

            @if(in_array($salesReturn->status, ['approved', 'partially_received']))
                @hasPermission('returns.receive')
                <button type="button" onclick="openModal('receiveModal')" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors flex items-center gap-1.5">
                    <i class="fas fa-dolly"></i> Mark Received at Warehouse
                </button>
                @endhasPermission
            @endif

            @if(in_array($salesReturn->status, ['received', 'partially_received', 'partially_inspected']))
                @hasPermission('returns.inspect')
                <button type="button" onclick="openModal('qcModal')" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors flex items-center gap-1.5">
                    <i class="fas fa-clipboard-check"></i> Process QC Inspection & Post Stock
                </button>
                @endhasPermission
            @endif

            @if(in_array($salesReturn->status, ['inspected', 'partially_inspected', 'partially_refunded']))
                @hasPermission('returns.refund')
                <button type="button" onclick="openModal('refundModal')" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors flex items-center gap-1.5">
                    <i class="fas fa-money-bill-wave"></i> Execute Return Settlement
                </button>
                @endhasPermission

                @if(!$salesReturn->replacement_sales_order_id)
                <a href="{{ route('pos.index', ['exchange_return_id' => $salesReturn->id]) }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors flex items-center gap-1.5" title="Open full POS cart with return voucher credit applied">
                    <i class="fas fa-cash-register"></i> Exchange in POS
                </a>
                <a href="{{ route('sales-orders.create', ['exchange_return_id' => $salesReturn->id]) }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors flex items-center gap-1.5" title="Open full Sales Order form with return voucher credit applied">
                    <i class="fas fa-file-invoice-dollar"></i> Exchange In Sale
                </a>
                @endif
            @endif

            @if(!in_array($salesReturn->status, ['refunded', 'completed', 'cancelled', 'rejected']))
                @hasPermission('returns.cancel')
                <button type="button" onclick="openModal('cancelModal')" class="px-4 py-2 bg-red-100 hover:bg-red-200 text-red-700 text-sm font-medium rounded-lg transition-colors flex items-center gap-1.5">
                    <i class="fas fa-ban"></i> Cancel Return
                </button>
                @endhasPermission
            @endif
        </div>
    </div>

    <!-- Main Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left Column: Items & Voucher Info -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Summary Information Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase">Original Order</span>
                    <p class="text-sm font-bold text-gray-900 mt-1">
                        @if($salesReturn->salesOrder)
                        <a href="{{ route('sales-orders.show', $salesReturn->salesOrder->id) }}" class="text-orange-600 hover:underline">
                            {{ $salesReturn->salesOrder->order_number }}
                        </a>
                        @else N/A @endif
                    </p>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase">Customer</span>
                    <p class="text-sm font-bold text-gray-900 mt-1">{{ $salesReturn->customer ? $salesReturn->customer->name : 'Walk-in Customer' }}</p>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase">Warehouse</span>
                    <p class="text-sm font-bold text-gray-900 mt-1">{{ $salesReturn->warehouse ? $salesReturn->warehouse->name : 'Default Warehouse' }}</p>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase">Stock Ledger Status</span>
                    <p class="text-sm font-bold mt-1 {{ $salesReturn->is_stock_posted ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ $salesReturn->is_stock_posted ? 'Posted (QC Passed)' : 'Not Posted' }}
                    </p>
                </div>
            </div>

            @if($salesReturn->replacementSalesOrder)
            <!-- Replacement Sales Order Banner -->
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-blue-100 rounded-lg text-blue-600">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-blue-900">Exchange Replacement Sales Order Created</h4>
                        <p class="text-xs text-blue-700">Linked Order #: <strong>{{ $salesReturn->replacementSalesOrder->order_number }}</strong></p>
                    </div>
                </div>
                <a href="{{ route('sales-orders.show', $salesReturn->replacementSalesOrder->id) }}" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded text-xs font-semibold transition-colors">
                    View Order
                </a>
            </div>
            @endif

            <!-- Return Items Table -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-5 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">Return Line Items</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-500">Product</th>
                                <th class="px-4 py-3 text-center font-semibold text-gray-500">Return / Recv / Inspect / Posted Qty</th>
                                <th class="px-4 py-3 text-center font-semibold text-gray-500">Condition</th>
                                <th class="px-4 py-3 text-right font-semibold text-gray-500">Unit Price</th>
                                <th class="px-4 py-3 text-right font-semibold text-gray-500">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($salesReturn->items as $item)
                            <tr>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">{{ $item->product ? $item->product->name : 'N/A' }}</div>
                                    @if($item->serial_imei)
                                    <div class="text-xs text-gray-500">IMEI: {{ $item->serial_imei }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span class="font-bold text-gray-900">{{ (float)$item->return_quantity }}</span> /
                                    <span class="text-indigo-600 font-semibold">{{ (float)$item->received_quantity }}</span> /
                                    <span class="text-purple-600 font-semibold">{{ (float)$item->inspected_quantity }}</span> /
                                    <span class="text-emerald-600 font-semibold">{{ (float)$item->stock_posted_quantity }}</span>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded capitalize bg-gray-100 text-gray-800">
                                        {{ $item->condition ?? 'Pending QC' }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right font-medium text-gray-700">
                                    {{ number_format($item->unit_price, 2) }}
                                </td>
                                <td class="px-4 py-4 text-right font-bold text-gray-900">
                                    {{ number_format($item->line_total, 2) }} BDT
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Refunds History Table -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Refund Payout Transactions</h2>
                @if($salesReturn->refunds->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left font-semibold text-gray-500">Method</th>
                                <th class="px-4 py-2 text-left font-semibold text-gray-500">Reference</th>
                                <th class="px-4 py-2 text-left font-semibold text-gray-500">Status</th>
                                <th class="px-4 py-2 text-left font-semibold text-gray-500">Processed By</th>
                                <th class="px-4 py-2 text-right font-semibold text-gray-500">Amount</th>
                                <th class="px-4 py-2 text-center font-semibold text-gray-500">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($salesReturn->refunds as $ref)
                            <tr>
                                <td class="px-4 py-3 font-semibold uppercase text-xs text-gray-800">{{ str_replace('_', ' ', $ref->payment_method) }}</td>
                                <td class="px-4 py-3 text-gray-600">
                                    {{ $ref->reference_no ?? '—' }}
                                    @if($ref->status === 'reversed' && $ref->reversal_reason)
                                        <div class="text-[11px] text-rose-600 mt-0.5 italic">
                                            Reason: {{ $ref->reversal_reason }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($ref->status === 'completed')
                                        <span class="px-2 py-0.5 text-xs font-semibold rounded capitalize bg-emerald-100 text-emerald-800">
                                            {{ $ref->status }}
                                        </span>
                                    @elseif($ref->status === 'reversed')
                                        <span class="px-2 py-0.5 text-xs font-semibold rounded capitalize bg-rose-100 text-rose-800" title="{{ $ref->reversed_at ? 'Reversed on ' . $ref->reversed_at->format('d M Y, h:i A') : '' }}">
                                            <i class="fas fa-undo text-[10px] mr-1"></i>Reversed
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 text-xs font-semibold rounded capitalize bg-gray-100 text-gray-800">
                                            {{ $ref->status }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-600 text-xs">
                                    {{ $ref->processedByUser ? $ref->processedByUser->name : 'System' }}
                                    @if($ref->status === 'reversed' && $ref->reversedByUser)
                                        <div class="text-[10px] text-gray-400 mt-0.5">
                                            Rev by: {{ $ref->reversedByUser->name }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-bold {{ $ref->status === 'reversed' ? 'text-gray-400 line-through' : 'text-emerald-600' }}">
                                    {{ number_format($ref->amount, 2) }} BDT
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if($ref->status === 'completed')
                                        @hasPermission('returns.refund')
                                        <button type="button"
                                            onclick="openReverseRefundModal('{{ route('returns.refunds.reverse', [$salesReturn->id, $ref->id]) }}', '{{ str_replace('_', ' ', $ref->payment_method) }}', '{{ number_format($ref->amount, 2) }}')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg transition-colors cursor-pointer"
                                            title="Reverse this refund transaction">
                                            <i class="fas fa-undo text-[10px]"></i> Reverse
                                        </button>
                                        @endhasPermission
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="text-sm text-gray-500 italic">No refund payout transactions recorded yet.</p>
                @endif
            </div>

            <!-- Financial Accounting & General Ledger (GL) Journal Vouchers -->
            @php
                $allVouchers = collect();
                if ($salesReturn->restockVoucher) {
                    $allVouchers->push([
                        'title' => 'Inventory Restock Journal Voucher',
                        'type_badge' => 'Stock Restock',
                        'voucher' => $salesReturn->restockVoucher,
                    ]);
                }
                foreach ($salesReturn->refunds as $refund) {
                    if ($refund->voucher) {
                        $allVouchers->push([
                            'title' => 'Settlement Voucher (' . strtoupper(str_replace('_', ' ', $refund->payment_method)) . ')',
                            'type_badge' => 'Settlement',
                            'voucher' => $refund->voucher,
                        ]);
                    }
                }
            @endphp

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-5 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-book text-indigo-600"></i>
                            General Ledger (GL) Accounting Vouchers
                        </h2>
                        <p class="text-xs text-gray-500 mt-0.5">Automated double-entry journal postings reflecting inventory valuation and customer receivable/payable impacts.</p>
                    </div>
                    @if($allVouchers->isNotEmpty())
                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800 flex items-center gap-1">
                        <i class="fas fa-check-double text-[10px]"></i> {{ $allVouchers->count() }} Posted to Ledger
                    </span>
                    @else
                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-600">
                        Pending QC / Settlement
                    </span>
                    @endif
                </div>

                @if($allVouchers->isNotEmpty())
                <div class="p-5 space-y-6">
                    @foreach($allVouchers as $vItem)
                    @php
                        $v = $vItem['voucher'];
                        $totalDebit = $v->entries ? $v->entries->sum('debit_amount') : 0;
                        $totalCredit = $v->entries ? $v->entries->sum('credit_amount') : 0;
                        $isBalanced = abs($totalDebit - $totalCredit) < 0.01;
                    @endphp
                    <div class="border border-slate-200 rounded-xl overflow-hidden shadow-2xs">
                        <div class="bg-slate-50 px-4 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 text-[11px] font-bold rounded bg-indigo-100 text-indigo-800 uppercase">{{ $vItem['type_badge'] }}</span>
                                <span class="font-bold font-mono text-sm text-gray-900">{{ $v->voucher_number }}</span>
                                <span class="text-xs text-gray-500">| Date: {{ $v->voucher_date ? \Carbon\Carbon::parse($v->voucher_date)->format('d M Y') : $v->created_at->format('d M Y') }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                @if($isBalanced)
                                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded flex items-center gap-1">
                                    <i class="fas fa-balance-scale"></i> Double-Entry Balanced
                                </span>
                                @else
                                <span class="text-[11px] font-semibold text-red-700 bg-red-50 border border-red-200 px-2 py-0.5 rounded">
                                    Imbalanced
                                </span>
                                @endif
                                @if(\Illuminate\Support\Facades\Route::has('vouchers.show'))
                                <a href="{{ route('vouchers.show', $v->id) }}" class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold flex items-center gap-1">
                                    View Full Voucher <i class="fas fa-external-link-alt text-[10px]"></i>
                                </a>
                                @endif
                            </div>
                        </div>

                        @if($v->description)
                        <div class="px-4 py-2 bg-white text-xs text-gray-600 border-b border-gray-100 italic">
                            {{ $v->description }}
                        </div>
                        @endif

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-xs">
                                <thead class="bg-gray-50/70">
                                    <tr>
                                        <th class="px-4 py-2 text-left font-semibold text-gray-600">Account Code</th>
                                        <th class="px-4 py-2 text-left font-semibold text-gray-600">Account Name</th>
                                        <th class="px-4 py-2 text-left font-semibold text-gray-600">Narration</th>
                                        <th class="px-4 py-2 text-right font-semibold text-gray-600">Debit (BDT)</th>
                                        <th class="px-4 py-2 text-right font-semibold text-gray-600">Credit (BDT)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white font-mono">
                                    @foreach($v->entries ?? [] as $entry)
                                    <tr>
                                        <td class="px-4 py-2 text-indigo-700 font-bold">{{ $entry->ledgerAccount ? $entry->ledgerAccount->code : '—' }}</td>
                                        <td class="px-4 py-2 font-sans font-medium text-gray-900">{{ $entry->ledgerAccount ? $entry->ledgerAccount->name : 'N/A' }}</td>
                                        <td class="px-4 py-2 font-sans text-gray-500">{{ $entry->narration ?? '—' }}</td>
                                        <td class="px-4 py-2 text-right {{ (float)$entry->debit_amount > 0 ? 'text-gray-900 font-bold' : 'text-gray-400' }}">
                                            {{ (float)$entry->debit_amount > 0 ? number_format($entry->debit_amount, 2) : '—' }}
                                        </td>
                                        <td class="px-4 py-2 text-right {{ (float)$entry->credit_amount > 0 ? 'text-gray-900 font-bold' : 'text-gray-400' }}">
                                            {{ (float)$entry->credit_amount > 0 ? number_format($entry->credit_amount, 2) : '—' }}
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-50 font-bold text-gray-900 font-mono">
                                    <tr>
                                        <td colspan="3" class="px-4 py-2 text-right font-sans">Total:</td>
                                        <td class="px-4 py-2 text-right text-indigo-700">{{ number_format($totalDebit, 2) }} BDT</td>
                                        <td class="px-4 py-2 text-right text-indigo-700">{{ number_format($totalCredit, 2) }} BDT</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="p-6 text-center text-gray-400 text-sm">
                    <i class="fas fa-balance-scale text-3xl mb-2 text-gray-300 block"></i>
                    No general ledger journal vouchers posted yet. Journal entries are automatically posted upon Quality Check inspection (Restock) and Return Settlement execution.
                </div>
                @endif
            </div>

            <!-- Inventory Stock Ledger Movements -->
            @if($salesReturn->stockMovements && $salesReturn->stockMovements->isNotEmpty())
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-5 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-boxes text-purple-600"></i>
                            Restocked Inventory Movements (Stock Ledger)
                        </h2>
                        <p class="text-xs text-gray-500 mt-0.5">Physical items received back into warehouse inventory at valuation cost.</p>
                    </div>
                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-purple-50 text-purple-700 border border-purple-200">
                        {{ $salesReturn->stockMovements->count() }} Item(s) Restored
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold text-gray-600">Product</th>
                                <th class="px-4 py-2.5 text-left font-semibold text-gray-600">Warehouse</th>
                                <th class="px-4 py-2.5 text-center font-semibold text-gray-600">Movement</th>
                                <th class="px-4 py-2.5 text-right font-semibold text-gray-600">Quantity</th>
                                <th class="px-4 py-2.5 text-right font-semibold text-gray-600">Unit Cost</th>
                                <th class="px-4 py-2.5 text-right font-semibold text-gray-600">Total Valuation</th>
                                <th class="px-4 py-2.5 text-left font-semibold text-gray-600">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($salesReturn->stockMovements as $mv)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-900">{{ $mv->product ? $mv->product->name : 'N/A' }}</div>
                                    @if($mv->product && $mv->product->sku)
                                    <div class="text-[11px] text-gray-500 font-mono">SKU: {{ $mv->product->sku }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-600">
                                    {{ $mv->warehouse ? $mv->warehouse->name : ($salesReturn->warehouse ? $salesReturn->warehouse->name : 'Default') }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-100 text-emerald-800 uppercase">
                                        <i class="fas fa-arrow-down mr-0.5"></i> IN
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-gray-900 font-mono">{{ number_format($mv->quantity, 2) }}</td>
                                <td class="px-4 py-3 text-right text-gray-700 font-mono">{{ number_format($mv->unit_cost, 2) }} BDT</td>
                                <td class="px-4 py-3 text-right font-bold text-purple-700 font-mono">{{ number_format($mv->total_cost, 2) }} BDT</td>
                                <td class="px-4 py-3 text-gray-500">{{ $mv->created_at ? $mv->created_at->format('d M Y, h:i A') : '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            <!-- Customer Due & Store Credit Ledger Impact -->
            @if(($salesReturn->dueTransactions && $salesReturn->dueTransactions->isNotEmpty()) || ($salesReturn->storeCreditTransactions && $salesReturn->storeCreditTransactions->isNotEmpty()))
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-5 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-user-tag text-blue-600"></i>
                        Customer CRM Ledger Adjustments
                    </h2>
                </div>
                <div class="p-5 space-y-4">
                    @if($salesReturn->dueTransactions && $salesReturn->dueTransactions->isNotEmpty())
                    <div>
                        <h4 class="text-xs font-bold text-amber-800 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                            <i class="fas fa-file-invoice-dollar text-amber-600"></i> Customer Due Offset Transactions
                        </h4>
                        <div class="border border-amber-200 rounded-lg overflow-hidden">
                            <table class="min-w-full divide-y divide-amber-100 text-xs">
                                <thead class="bg-amber-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold text-amber-900">Type</th>
                                        <th class="px-3 py-2 text-right font-semibold text-amber-900">Amount</th>
                                        <th class="px-3 py-2 text-right font-semibold text-amber-900">Balance Before</th>
                                        <th class="px-3 py-2 text-right font-semibold text-amber-900">Balance After</th>
                                        <th class="px-3 py-2 text-left font-semibold text-amber-900">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-amber-50 bg-white font-mono">
                                    @foreach($salesReturn->dueTransactions as $dt)
                                    <tr>
                                        <td class="px-3 py-2 font-sans font-bold capitalize text-amber-800">{{ $dt->type }}</td>
                                        <td class="px-3 py-2 text-right font-bold text-emerald-600">-{{ number_format($dt->amount, 2) }} BDT</td>
                                        <td class="px-3 py-2 text-right text-gray-500">{{ number_format($dt->balance_before, 2) }}</td>
                                        <td class="px-3 py-2 text-right font-bold text-gray-900">{{ number_format($dt->balance_after, 2) }}</td>
                                        <td class="px-3 py-2 font-sans text-gray-600">{{ $dt->notes ?? '—' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    @if($salesReturn->storeCreditTransactions && $salesReturn->storeCreditTransactions->isNotEmpty())
                    <div>
                        <h4 class="text-xs font-bold text-blue-800 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                            <i class="fas fa-wallet text-blue-600"></i> Customer Store Credit Wallet Transactions
                        </h4>
                        <div class="border border-blue-200 rounded-lg overflow-hidden">
                            <table class="min-w-full divide-y divide-blue-100 text-xs">
                                <thead class="bg-blue-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold text-blue-900">Type</th>
                                        <th class="px-3 py-2 text-right font-semibold text-blue-900">Credit Added</th>
                                        <th class="px-3 py-2 text-right font-semibold text-blue-900">Balance Before</th>
                                        <th class="px-3 py-2 text-right font-semibold text-blue-900">Balance After</th>
                                        <th class="px-3 py-2 text-left font-semibold text-blue-900">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-blue-50 bg-white font-mono">
                                    @foreach($salesReturn->storeCreditTransactions as $sct)
                                    <tr>
                                        <td class="px-3 py-2 font-sans font-bold capitalize text-blue-800">{{ $sct->type }}</td>
                                        <td class="px-3 py-2 text-right font-bold text-blue-600">+{{ number_format($sct->amount, 2) }} BDT</td>
                                        <td class="px-3 py-2 text-right text-gray-500">{{ number_format($sct->balance_before, 2) }}</td>
                                        <td class="px-3 py-2 text-right font-bold text-gray-900">{{ number_format($sct->balance_after, 2) }}</td>
                                        <td class="px-3 py-2 font-sans text-gray-600">{{ $sct->notes ?? '—' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
            @endif

        </div>

        <!-- Right Column: Financial Breakdown & Audit Log -->
        <div class="space-y-6">

            <!-- Financial Calculation Box -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Financial Summary</h2>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between text-gray-600">
                        <span>Items Subtotal</span>
                        <span class="font-medium text-gray-900">{{ number_format($salesReturn->subtotal, 2) }} BDT</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Discount Deduction</span>
                        <span class="font-medium text-red-600">-{{ number_format($salesReturn->discount_deduction, 2) }} BDT</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Restocking Fee</span>
                        <span class="font-medium text-amber-600">-{{ number_format($salesReturn->restocking_fee, 2) }} BDT</span>
                    </div>
                    <div class="border-t border-gray-200 pt-3 flex justify-between text-base font-bold text-gray-900">
                        <span>Net Approved Return</span>
                        <span class="text-orange-600">{{ number_format($salesReturn->net_return_amount, 2) }} BDT</span>
                    </div>
                </div>
            </div>

            <!-- Due Invoice Audit Breakdown -->
            @php
                $order = $salesReturn->salesOrder;
                $orderTotal = (float) ($order?->total_amount ?? 0);
                $orderPaid = (float) ($order?->paid_amount ?? 0);
                $orderDue = (float) ($order?->due_amount ?? 0);
                $priorRefundedCash = (float) ($salesReturn->refunds?->where('payment_method', '!=', 'adjust_due')->where('status', 'completed')->sum('amount') ?? 0);
                $maxCashBankRefundable = max(0.0, round($orderPaid - $priorRefundedCash, 2));
            @endphp
            @if($orderDue > 0 || $salesReturn->return_mode === 'adjust_due')
            <div class="bg-white rounded-xl shadow-sm border border-amber-200 bg-gradient-to-br from-white to-amber-50/40 p-6">
                <div class="flex items-center gap-2 mb-3">
                    <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center">
                        <i class="fas fa-file-invoice-dollar text-sm"></i>
                    </span>
                    <h2 class="text-base font-bold text-amber-900">Due Settlement Audit</h2>
                </div>
                <div class="space-y-2.5 text-xs text-amber-950">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Original Invoice Total:</span>
                        <span class="font-bold font-mono">{{ number_format($orderTotal, 2) }} BDT</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Previously Paid Cash/Bank:</span>
                        <span class="font-bold text-emerald-700 font-mono">{{ number_format($orderPaid, 2) }} BDT</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Outstanding Invoice Due:</span>
                        <span class="font-bold text-rose-600 font-mono">{{ number_format($orderDue, 2) }} BDT</span>
                    </div>
                    <div class="border-t border-amber-200 pt-2 flex justify-between font-bold">
                        <span>Due Offset Value:</span>
                        <span class="text-amber-800 font-mono">{{ number_format(min($orderDue, $salesReturn->net_return_amount), 2) }} BDT</span>
                    </div>
                    <div class="flex justify-between font-bold">
                        <span>Max Cash Payout Permitted:</span>
                        <span class="text-emerald-700 font-mono">{{ number_format($maxCashBankRefundable, 2) }} BDT</span>
                    </div>
                </div>
                <div class="mt-3 p-2 bg-amber-100/60 rounded-lg text-[11px] text-amber-900 leading-tight">
                    <i class="fas fa-info-circle mr-1"></i>
                    Under accounting compliance (GAAP), unpaid balances reduce Accounts Receivable rather than triggering cash disbursements.
                </div>
            </div>
            @endif

            <!-- Visual Lifecycle Timeline -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-sm font-semibold text-gray-900 uppercase tracking-wider mb-4 flex items-center gap-2">
                    <i class="fas fa-history text-orange-600"></i> Return Lifecycle Timeline
                </h2>
                <div class="relative pl-6 space-y-4 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-gray-200">
                    <!-- Created -->
                    <div class="relative">
                        <span class="absolute -left-6 top-1 w-4 h-4 rounded-full bg-blue-500 ring-4 ring-white"></span>
                        <p class="text-xs font-bold text-gray-900">Request Created</p>
                        <p class="text-[11px] text-gray-500">{{ $salesReturn->createdByUser ? $salesReturn->createdByUser->name : 'System' }} • {{ $salesReturn->created_at->format('d M Y, h:i A') }}</p>
                    </div>
                    <!-- Approved -->
                    @if($salesReturn->approved_by || in_array($salesReturn->status, ['approved', 'received', 'inspected', 'refunded', 'completed']))
                    <div class="relative">
                        <span class="absolute -left-6 top-1 w-4 h-4 rounded-full bg-indigo-500 ring-4 ring-white"></span>
                        <p class="text-xs font-bold text-gray-900">Approved by Manager</p>
                        <p class="text-[11px] text-gray-500">{{ $salesReturn->approvedByUser ? $salesReturn->approvedByUser->name : 'Authorized Staff' }} • {{ $salesReturn->approved_at ? \Carbon\Carbon::parse($salesReturn->approved_at)->format('d M Y, h:i A') : 'Recorded' }}</p>
                    </div>
                    @endif
                    <!-- Received -->
                    @if($salesReturn->received_by || in_array($salesReturn->status, ['received', 'inspected', 'refunded', 'completed']))
                    <div class="relative">
                        <span class="absolute -left-6 top-1 w-4 h-4 rounded-full bg-purple-500 ring-4 ring-white"></span>
                        <p class="text-xs font-bold text-gray-900">Received at Warehouse</p>
                        <p class="text-[11px] text-gray-500">{{ $salesReturn->receivedByUser ? $salesReturn->receivedByUser->name : 'Warehouse Staff' }} • {{ $salesReturn->received_at ? \Carbon\Carbon::parse($salesReturn->received_at)->format('d M Y, h:i A') : 'Recorded' }}</p>
                    </div>
                    @endif
                    <!-- Inspected & Stock Posted -->
                    @if($salesReturn->inspected_by || in_array($salesReturn->status, ['inspected', 'refunded', 'completed']))
                    <div class="relative">
                        <span class="absolute -left-6 top-1 w-4 h-4 rounded-full bg-emerald-500 ring-4 ring-white"></span>
                        <p class="text-xs font-bold text-gray-900">QC Passed & Stock Restocked</p>
                        <p class="text-[11px] text-gray-500">{{ $salesReturn->inspectedByUser ? $salesReturn->inspectedByUser->name : 'QC Inspector' }} • {{ $salesReturn->inspected_at ? \Carbon\Carbon::parse($salesReturn->inspected_at)->format('d M Y, h:i A') : 'Recorded' }}</p>
                    </div>
                    @endif
                    <!-- Settled -->
                    @if($salesReturn->refunded_by || in_array($salesReturn->status, ['refunded', 'completed']))
                    <div class="relative">
                        <span class="absolute -left-6 top-1 w-4 h-4 rounded-full bg-green-600 ring-4 ring-white"></span>
                        <p class="text-xs font-bold text-gray-900">Settlement Executed</p>
                        <p class="text-[11px] text-gray-500">{{ $salesReturn->refundedByUser ? $salesReturn->refundedByUser->name : 'Accounts Staff' }} • {{ $salesReturn->refunded_at ? \Carbon\Carbon::parse($salesReturn->refunded_at)->format('d M Y, h:i A') : 'Recorded' }}</p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Staff & Customer Notes -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-3 text-sm">
                <h2 class="text-sm font-semibold text-gray-900 uppercase">Reason & Remarks</h2>
                <p class="text-gray-700"><strong class="text-gray-900">Summary:</strong> {{ $salesReturn->reason_summary ?? 'N/A' }}</p>
                @if($salesReturn->customer_note)
                <p class="text-gray-600"><strong class="text-gray-900">Customer Note:</strong> {{ $salesReturn->customer_note }}</p>
                @endif
                @if($salesReturn->staff_note)
                <p class="text-gray-600"><strong class="text-gray-900">Staff Note:</strong> {{ $salesReturn->staff_note }}</p>
                @endif
            </div>

        </div>

    </div>

</div>

<!-- Modal: Product Exchange -->
<!-- Modal: Product Exchange -->
<div id="exchangeModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-3xl w-full p-6 border border-slate-200 max-h-[90vh] flex flex-col">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-3">
            <div>
                <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-exchange-alt text-blue-600"></i>
                    Create Product Exchange
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">Voucher Credit: <strong class="text-orange-600 font-bold">{{ number_format($salesReturn->net_return_amount, 2) }} BDT</strong></p>
            </div>
            <button type="button" onclick="closeModal('exchangeModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- POS Shortcut Banner -->
        <div class="mb-4 p-3 bg-indigo-50 border border-indigo-200 rounded-xl flex items-center justify-between text-xs text-indigo-900">
            <div class="flex items-center gap-2">
                <i class="fas fa-cash-register text-indigo-600 text-sm"></i>
                <span>Need to scan barcodes, select batches or build a large multi-item cart?</span>
            </div>
            <a href="{{ route('pos.index', ['exchange_return_id' => $salesReturn->id]) }}" class="px-2.5 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded font-semibold transition-colors flex items-center gap-1">
                Open Full POS Exchange <i class="fas fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        <form action="{{ route('returns.exchange', $salesReturn->id) }}" method="POST" id="exchangeForm" class="flex-1 overflow-y-auto pr-1 flex flex-col justify-between">
            @csrf
            
            <div>
                <!-- Items Table -->
                <div class="border border-gray-200 rounded-xl overflow-hidden mb-4 shadow-2xs">
                    <table class="min-w-full divide-y divide-gray-200 text-xs" id="exchangeItemsTable">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2.5 text-left font-semibold text-gray-600">Product</th>
                                <th class="px-2 py-2.5 text-center font-semibold text-gray-600 w-20">Qty</th>
                                <th class="px-2 py-2.5 text-right font-semibold text-gray-600 w-28">Price (BDT)</th>
                                <th class="px-2 py-2.5 text-left font-semibold text-gray-600 w-36">Serial/IMEI (Opt)</th>
                                <th class="px-3 py-2.5 text-right font-semibold text-gray-600 w-28">Total (BDT)</th>
                                <th class="px-2 py-2.5 text-center font-semibold text-gray-600 w-10"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100" id="exchangeItemsBody">
                            <tr class="exchange-item-row">
                                <td class="p-2">
                                    <select name="replacement_items[0][product_id]" required class="exch-product-select w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-blue-500" onchange="onExchProductChange(this)">
                                        <option value="" disabled selected>-- Select Product --</option>
                                        @foreach($products ?? [] as $prod)
                                        <option value="{{ $prod->id }}" data-price="{{ (float)$prod->selling_price }}">
                                            {{ $prod->name }} (Stock: {{ (float)$prod->stock_quantity }})
                                        </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="p-2">
                                    <input type="number" step="1" min="1" value="1" name="replacement_items[0][quantity]" required class="exch-qty-input w-full border border-gray-300 rounded-lg text-xs p-2 font-semibold text-center focus:ring-blue-500" oninput="recalcExchange()">
                                </td>
                                <td class="p-2">
                                    <input type="number" step="0.01" min="0" value="0.00" name="replacement_items[0][unit_price]" required class="exch-price-input w-full border border-gray-300 rounded-lg text-xs p-2 font-semibold text-right focus:ring-blue-500" oninput="recalcExchange()">
                                </td>
                                <td class="p-2">
                                    <input type="text" name="replacement_items[0][serial_imei]" placeholder="IMEI/SN..." class="w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-blue-500">
                                </td>
                                <td class="p-2 text-right font-bold text-gray-900 exch-line-total">
                                    0.00
                                </td>
                                <td class="p-2 text-center">
                                    <button type="button" class="text-gray-300 hover:text-red-500" onclick="removeExchRow(this)" title="Remove item"><i class="fas fa-trash-alt"></i></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mb-4">
                    <button type="button" onclick="addExchRow()" class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold rounded-lg transition-colors flex items-center gap-1">
                        <i class="fas fa-plus text-[10px]"></i> Add Another Product
                    </button>
                </div>

                <!-- Financial Calculation & Difference Section -->
                <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 mb-4 text-xs space-y-2">
                    <div class="flex justify-between text-gray-600">
                        <span>Total Replacement Items:</span>
                        <span class="font-bold text-gray-900" id="exch-subtotal-display">0.00 BDT</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Return Voucher Approved Credit:</span>
                        <span class="font-bold text-emerald-700">-{{ number_format($salesReturn->net_return_amount, 2) }} BDT</span>
                    </div>
                    <div class="border-t border-gray-200 pt-2 flex justify-between text-sm font-extrabold">
                        <span id="exch-balance-label">Net Balance to Pay:</span>
                        <span id="exch-balance-display" class="text-gray-900">0.00 BDT</span>
                    </div>

                    <!-- Difference Payment Channels (Shows when Balance > 0) -->
                    <div id="exch-payment-section" class="hidden border-t border-gray-200 pt-3 mt-2 space-y-2">
                        <div class="font-semibold text-gray-800">Settle Balance Difference:</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <div>
                                <label class="block text-[11px] font-medium text-gray-600 mb-0.5">Payment Method</label>
                                <select name="payment_method" id="exchPaymentMethod" class="w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-blue-500" onchange="onExchPaymentMethodChange(this)">
                                    <option value="cash" selected>Cash Register</option>
                                    <option value="bkash">bKash</option>
                                    <option value="nagad">Nagad</option>
                                    <option value="card">Card / POS POS</option>
                                    <option value="bank">Bank Transfer</option>
                                    <option value="due">Keep as Customer Due</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-gray-600 mb-0.5">Amount Paid (BDT)</label>
                                <input type="number" step="0.01" min="0" name="paid_amount" id="exchPaidAmount" class="w-full border border-gray-300 rounded-lg text-xs p-2 font-bold focus:ring-blue-500">
                            </div>
                            <div id="exchBankWrapper" class="hidden">
                                <label class="block text-[11px] font-medium text-gray-600 mb-0.5">Select Bank Account</label>
                                <select name="bank_id" class="w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-blue-500">
                                    <option value="">-- Choose Bank --</option>
                                    @foreach($banks ?? [] as $b)
                                    <option value="{{ $b->id }}">{{ $b->account_name }} ({{ $b->bank_name }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeModal('exchangeModal')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors flex items-center gap-1.5">
                    <i class="fas fa-check-circle"></i> Create Exchange Order
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Mark Received -->
<div id="receiveModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <i class="fas fa-dolly text-indigo-600"></i>
                Mark Received at Warehouse
            </h3>
            <button type="button" onclick="closeModal('receiveModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form action="{{ route('returns.receive', $salesReturn->id) }}" method="POST">
            @csrf
            <div class="space-y-4 mb-6">
                @foreach($salesReturn->items as $item)
                <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg">
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                        {{ $item->product ? $item->product->name : 'Item' }}
                        <span class="text-gray-400 font-normal">(Approved Return Qty: {{ (float)$item->return_quantity }})</span>
                    </label>
                    <input type="number" 
                           step="1" 
                           min="0" 
                           max="{{ (float)$item->return_quantity }}" 
                           name="received_quantity[{{ $item->id }}]" 
                           value="{{ (float)$item->return_quantity }}" 
                           class="w-full border border-gray-300 rounded-lg text-sm p-2.5 focus:ring-indigo-500 font-semibold">
                </div>
                @endforeach
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="closeModal('receiveModal')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">Confirm Receive</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Process QC Inspection -->
<div id="qcModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-xl w-full p-6 border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <i class="fas fa-clipboard-check text-purple-600"></i>
                Process QC Inspection & Post Stock
            </h3>
            <button type="button" onclick="closeModal('qcModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form action="{{ route('returns.qc', $salesReturn->id) }}" method="POST">
            @csrf
            <div class="space-y-4 mb-6 max-h-96 overflow-y-auto pr-2">
                @foreach($salesReturn->items as $item)
                <div class="p-3.5 bg-gray-50 border border-gray-200 rounded-xl space-y-2">
                    <p class="font-bold text-sm text-gray-900">{{ $item->product ? $item->product->name : 'Item' }}</p>
                    <div class="grid grid-cols-3 gap-2 text-xs">
                        <div>
                            <label class="block font-semibold text-gray-600 mb-1">Inspected Qty</label>
                            <input type="number" step="1" min="0" max="{{ (float)$item->received_quantity }}" name="qc_items[{{ $item->id }}][inspected_quantity]" value="{{ (float)$item->received_quantity }}" class="w-full border border-gray-300 rounded-lg p-2 font-semibold">
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-600 mb-1">Condition</label>
                            <select name="qc_items[{{ $item->id }}][condition]" class="w-full border border-gray-300 rounded-lg p-2">
                                <option value="sellable">Sellable (Good)</option>
                                <option value="open_box">Open Box</option>
                                <option value="damaged">Damaged</option>
                                <option value="scrap">Scrap</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-600 mb-1">Disposition</label>
                            <select name="qc_items[{{ $item->id }}][disposition]" class="w-full border border-gray-300 rounded-lg p-2 font-medium">
                                <option value="restore_to_stock">Restore Stock</option>
                                <option value="damaged_inventory">Damaged Inventory</option>
                                <option value="scrap">Scrap / Write-off</option>
                            </select>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="closeModal('qcModal')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">Post Stock & Complete QC</button>
            </div>
        </form>
    </div>
</div>

@php
    $netReturnAmt = (float)$salesReturn->net_return_amount;
    $customerTotalDue = $salesReturn->customer ? (float)app(\App\Modules\Crm\Services\CustomerService::class)->getCustomerDueAmount($salesReturn->customer) : (float)$orderDue;
    $dueAdjustableAmount = min($customerTotalDue, $netReturnAmt);
    $remainingDueAfterReturn = max(0.0, $customerTotalDue - $dueAdjustableAmount);
    $excessCreditAmount = max(0.0, $netReturnAmt - $customerTotalDue);
@endphp

<!-- Modal: Execute Return Settlement / Refund -->
<div id="refundModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-2">
            <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <i class="fas fa-money-bill-wave text-emerald-600"></i>
                Execute Return Settlement
            </h3>
            <button type="button" onclick="closeModal('refundModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <p class="text-xs text-gray-500 mb-4">Settle return value against invoice due, store credit, or refund payout.</p>

        <form action="{{ route('returns.refund', $salesReturn->id) }}" method="POST">
            @csrf
            
            <!-- Order Financial Overview -->
            <div class="p-3.5 bg-gray-50 border border-gray-200 rounded-xl mb-4 text-xs space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-gray-600">Original Invoice Total:</span>
                    <span class="font-bold text-gray-900">{{ number_format($orderTotal, 2) }} BDT</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Customer Paid Amount:</span>
                    <span class="font-bold text-emerald-700">{{ number_format($orderPaid, 2) }} BDT</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Outstanding Invoice Due:</span>
                    <span class="font-bold {{ $orderDue > 0 ? 'text-rose-600 font-extrabold' : 'text-gray-700' }}">{{ number_format($orderDue, 2) }} BDT</span>
                </div>
                @if($salesReturn->customer_id && $customerTotalDue > $orderDue)
                <div class="flex justify-between">
                    <span class="text-gray-600">Total Customer Receivables:</span>
                    <span class="font-bold text-rose-600 font-extrabold">{{ number_format($customerTotalDue, 2) }} BDT</span>
                </div>
                @endif
                <div class="flex justify-between border-t border-gray-200 pt-1.5 text-sm font-extrabold">
                    <span class="text-gray-800">Return Net Approved Value:</span>
                    <span class="text-orange-600">{{ number_format($netReturnAmt, 2) }} BDT</span>
                </div>
            </div>

            @if($customerTotalDue > 0)
            <div class="p-3 bg-amber-50 border-l-4 border-amber-500 rounded-r-lg text-xs text-amber-900 mb-4">
                <div class="font-bold flex items-center gap-1">
                    <i class="fas fa-info-circle"></i> Outstanding Customer Due Settlement Notice
                </div>
                <p class="mt-1">
                    Customer has an outstanding receivable of <strong>{{ number_format($customerTotalDue, 2) }} BDT</strong>. Standard accounting practice is to <strong>Adjust Against Customer Due</strong> (reduces receivables to {{ number_format($remainingDueAfterReturn, 2) }} BDT). Cash payout is disabled because customer has not paid cash for this return.
                </p>
            </div>
            @endif

            <div id="refund-splits-container" class="space-y-4 mb-4 max-h-80 overflow-y-auto pr-1">
                @if($customerTotalDue > 0 && $excessCreditAmount > 0)
                    <!-- Pre-filled Split 1: Adjust Due -->
                    <div class="split-row p-3 bg-gray-50 border border-gray-200 rounded-xl space-y-3 relative">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-bold text-gray-700 uppercase">Split #1</span>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Channel</label>
                            <select name="refund_splits[0][payment_method]" class="w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-emerald-500 font-medium">
                                <option value="adjust_due" selected>✓ Adjust Against Customer Due (Reduces Receivables to 0.00 BDT)</option>
                                @if($salesReturn->customer_id)
                                    <option value="store_credit">Customer Store Credit Wallet</option>
                                @endif
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Amount (BDT)</label>
                                <input type="number" step="0.01" name="refund_splits[0][amount]" value="{{ number_format($dueAdjustableAmount, 2, '.', '') }}" class="split-amount-input w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-emerald-500 font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Reference / Note</label>
                                <input type="text" name="refund_splits[0][reference_no]" value="Due reduction" placeholder="Optional note..." class="w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-emerald-500">
                            </div>
                        </div>
                    </div>

                    <!-- Pre-filled Split 2: Excess Credit / Cash -->
                    <div class="split-row p-3 bg-gray-50 border border-gray-200 rounded-xl space-y-3 relative">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-bold text-gray-700 uppercase">Split #2</span>
                            <button type="button" class="remove-split-btn text-rose-500 hover:text-rose-700 text-xs"><i class="fas fa-trash-alt"></i> Remove</button>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Channel</label>
                            <select name="refund_splits[1][payment_method]" class="w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-emerald-500 font-medium">
                                @if($salesReturn->customer_id)
                                    <option value="store_credit" {{ $maxCashBankRefundable <= 0 ? 'selected' : '' }}>Customer Store Credit Wallet</option>
                                @endif
                                <option value="cash" {{ $maxCashBankRefundable <= 0 ? 'disabled' : (!$salesReturn->customer_id ? 'selected' : '') }}>
                                    Cash Register Payout {{ $maxCashBankRefundable <= 0 ? '(Disabled: Unpaid Invoice)' : '(Max: ' . number_format($maxCashBankRefundable, 2) . ' BDT)' }}
                                </option>
                                <option value="bank" {{ $maxCashBankRefundable <= 0 ? 'disabled' : '' }}>
                                    Bank Transfer {{ $maxCashBankRefundable <= 0 ? '(Disabled: Unpaid Invoice)' : '(Max: ' . number_format($maxCashBankRefundable, 2) . ' BDT)' }}
                                </option>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Amount (BDT)</label>
                                <input type="number" step="0.01" name="refund_splits[1][amount]" value="{{ number_format($excessCreditAmount, 2, '.', '') }}" class="split-amount-input w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-emerald-500 font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Reference / Note</label>
                                <input type="text" name="refund_splits[1][reference_no]" value="Excess return credit" placeholder="Optional note..." class="w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-emerald-500">
                            </div>
                        </div>
                    </div>
                @else
                    <div class="split-row p-3 bg-gray-50 border border-gray-200 rounded-xl space-y-3 relative">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-bold text-gray-700 uppercase">Split #1</span>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Settlement Channel</label>
                            <select name="refund_splits[0][payment_method]" class="w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-emerald-500 font-medium">
                                @if($customerTotalDue > 0)
                                    <option value="adjust_due" selected>
                                        ✓ Adjust Against Customer Due (Reduces Receivables to {{ number_format($remainingDueAfterReturn, 2) }} BDT)
                                    </option>
                                @endif
                                @if($salesReturn->customer_id)
                                    <option value="store_credit" {{ ($orderDue <= 0 && $maxCashBankRefundable <= 0) ? 'selected' : '' }}>
                                        Customer Store Credit Wallet
                                    </option>
                                @endif
                                <option value="cash" {{ $maxCashBankRefundable <= 0 ? 'disabled' : ($orderDue <= 0 || !$salesReturn->customer_id ? 'selected' : '') }}>
                                    Cash Register Payout {{ $maxCashBankRefundable <= 0 ? '(Disabled: Unpaid Invoice)' : '(Max: ' . number_format($maxCashBankRefundable, 2) . ' BDT)' }}
                                </option>
                                <option value="bank" {{ $maxCashBankRefundable <= 0 ? 'disabled' : '' }}>
                                    Bank Transfer {{ $maxCashBankRefundable <= 0 ? '(Disabled: Unpaid Invoice)' : '(Max: ' . number_format($maxCashBankRefundable, 2) . ' BDT)' }}
                                </option>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Amount (BDT)</label>
                                <input type="number" step="0.01" name="refund_splits[0][amount]" value="{{ number_format($netReturnAmt, 2, '.', '') }}" class="split-amount-input w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-emerald-500 font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Reference / Note</label>
                                <input type="text" name="refund_splits[0][reference_no]" placeholder="Transaction ID or note..." class="w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-emerald-500">
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="flex items-center justify-between mb-4 pt-1 border-t border-gray-100">
                <button type="button" id="add-split-btn" class="text-xs font-semibold text-emerald-700 hover:text-emerald-900 flex items-center gap-1.5 py-1 px-2.5 rounded-md bg-emerald-50 hover:bg-emerald-100 transition-colors">
                    <i class="fas fa-plus"></i> Add Another Split Channel
                </button>
                <div class="text-xs text-gray-600">
                    Total: <span id="splits-total-display" class="font-bold font-mono text-gray-900">{{ number_format($netReturnAmt, 2) }}</span> / {{ number_format($netReturnAmt, 2) }} BDT
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="closeModal('refundModal')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">Confirm Settlement</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Cancel Return -->
<div id="cancelModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <i class="fas fa-ban text-red-600"></i>
                Cancel Return Request
            </h3>
            <button type="button" onclick="closeModal('cancelModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form action="{{ route('returns.cancel', $salesReturn->id) }}" method="POST">
            @csrf
            <div class="mb-6">
                <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Reason for Cancellation</label>
                <textarea name="reason" rows="3" required placeholder="Specify why this return is being cancelled..." class="w-full border border-gray-300 rounded-lg text-sm p-2.5 focus:ring-red-500"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="closeModal('cancelModal')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">Keep Return</button>
                <button type="submit" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">Confirm Cancellation</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Reverse Refund Transaction -->
<div id="reverseRefundModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <i class="fas fa-undo text-rose-600"></i>
                Reverse Refund Payout
            </h3>
            <button type="button" onclick="closeModal('reverseRefundModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <p class="text-xs text-gray-600 mb-3 leading-relaxed">
            You are reversing the <strong id="reverseModalMethod" class="uppercase text-gray-900"></strong> payout of <strong id="reverseModalAmount" class="text-rose-600 font-bold"></strong> BDT. 
            This will reverse the financial ledger entries and return this return order to <strong class="text-indigo-600 font-semibold">Inspected</strong> state so you can re-settle via the correct payment channel.
        </p>

        <form id="reverseRefundForm" method="POST" action="">
            @csrf
            <div class="mb-5">
                <label for="reverseReason" class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                    Reversal Reason <span class="text-rose-500">*</span>
                </label>
                <textarea id="reverseReason" name="reason" rows="3" required
                    placeholder="e.g. Accidentally selected store credit instead of cash..."
                    class="w-full border border-gray-300 rounded-lg text-xs p-2.5 focus:ring-rose-500 focus:border-rose-500"></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-2 border-t border-gray-100">
                <button type="button" onclick="closeModal('reverseRefundModal')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition-colors">
                    Keep Refund
                </button>
                <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-undo"></i> Confirm & Reverse
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) {
    const el = document.getElementById(id);
    if (el) {
        el.classList.remove('hidden');
        el.classList.add('flex');
        el.style.display = 'flex';
    }
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) {
        el.classList.add('hidden');
        el.classList.remove('flex');
        el.style.display = 'none';
    }
}

window.openReverseRefundModal = function(actionUrl, method, amount) {
    const form = document.getElementById('reverseRefundForm');
    const methodEl = document.getElementById('reverseModalMethod');
    const amountEl = document.getElementById('reverseModalAmount');
    const reasonEl = document.getElementById('reverseReason');
    if (form) form.action = actionUrl;
    if (methodEl) methodEl.textContent = method;
    if (amountEl) amountEl.textContent = amount;
    if (reasonEl) reasonEl.value = '';
    openModal('reverseRefundModal');
};

function recalculateSplitsTotal() {
    let total = 0;
    document.querySelectorAll('.split-amount-input').forEach(input => {
        total += parseFloat(input.value) || 0;
    });
    const totalDisplay = document.getElementById('splits-total-display');
    if (totalDisplay) {
        totalDisplay.textContent = total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    ['receiveModal', 'qcModal', 'refundModal', 'exchangeModal', 'cancelModal', 'reverseRefundModal'].forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeModal(modalId);
                }
            });
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            ['receiveModal', 'qcModal', 'refundModal', 'exchangeModal', 'cancelModal', 'reverseRefundModal'].forEach(modalId => {
                closeModal(modalId);
            });
        }
    });

    document.addEventListener('input', function(e) {
        if (e.target && e.target.classList.contains('split-amount-input')) {
            recalculateSplitsTotal();
        }
    });

    const addSplitBtn = document.getElementById('add-split-btn');
    if (addSplitBtn) {
        addSplitBtn.addEventListener('click', function() {
            const container = document.getElementById('refund-splits-container');
            const count = container.querySelectorAll('.split-row').length;
            const newRow = document.createElement('div');
            newRow.className = 'split-row p-3 bg-gray-50 border border-gray-200 rounded-xl space-y-3 relative';
            const isCashDisabled = {{ $maxCashBankRefundable <= 0 ? 'true' : 'false' }};
            const maxCashFormatted = '{{ number_format($maxCashBankRefundable, 2) }}';
            const hasCustomer = {{ $salesReturn->customer_id ? 'true' : 'false' }};
            const storeCreditOption = hasCustomer ? '<option value="store_credit">Customer Store Credit Wallet</option>' : '';
            const cashSelected = !hasCustomer ? 'selected' : '';
            newRow.innerHTML = `
                <div class="flex justify-between items-center">
                    <span class="text-xs font-bold text-gray-700 uppercase">Split #${count + 1}</span>
                    <button type="button" class="remove-split-btn text-rose-500 hover:text-rose-700 text-xs"><i class="fas fa-trash-alt"></i> Remove</button>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Settlement Channel</label>
                    <select name="refund_splits[${count}][payment_method]" class="w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-emerald-500 font-medium">
                        <option value="adjust_due">✓ Adjust Against Invoice Due</option>
                        ${storeCreditOption}
                        <option value="cash" ${cashSelected} ${isCashDisabled ? 'disabled' : ''}>
                            Cash Register Payout ${isCashDisabled ? '(Disabled: Unpaid Invoice)' : `(Max: ${maxCashFormatted} BDT)`}
                        </option>
                        <option value="bank" ${isCashDisabled ? 'disabled' : ''}>
                            Bank Transfer ${isCashDisabled ? '(Disabled: Unpaid Invoice)' : `(Max: ${maxCashFormatted} BDT)`}
                        </option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Amount (BDT)</label>
                        <input type="number" step="0.01" name="refund_splits[${count}][amount]" value="0.00" class="split-amount-input w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-emerald-500 font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Reference / Note</label>
                        <input type="text" name="refund_splits[${count}][reference_no]" placeholder="Transaction ID or note..." class="w-full border border-gray-300 rounded-lg text-xs p-2 focus:ring-emerald-500">
                    </div>
                </div>
            `;
            container.appendChild(newRow);
            recalculateSplitsTotal();
        });
    }

    document.addEventListener('click', function(e) {
        if (e.target && e.target.closest('.remove-split-btn')) {
            const row = e.target.closest('.split-row');
            if (row) {
                row.remove();
                const container = document.getElementById('refund-splits-container');
                const rows = container.querySelectorAll('.split-row');
                rows.forEach((r, idx) => {
                    const title = r.querySelector('span');
                    if (title) title.textContent = `Split #${idx + 1}`;
                    const select = r.querySelector('select');
                    if (select) select.name = `refund_splits[${idx}][payment_method]`;
                    const amt = r.querySelector('input[type="number"]');
                    if (amt) amt.name = `refund_splits[${idx}][amount]`;
                    const ref = r.querySelector('input[type="text"]');
                    if (ref) ref.name = `refund_splits[${idx}][reference_no]`;
                });
                recalculateSplitsTotal();
            }
        }
    });

    // -------------------------------------------------------------
    // Product Exchange Dynamic Items & Calculation Scripts
    // -------------------------------------------------------------
    const returnCreditAmount = {{ (float)$salesReturn->net_return_amount }};

    window.onExchProductChange = function(selectEl) {
        const row = selectEl.closest('tr');
        const selectedOpt = selectEl.options[selectEl.selectedIndex];
        const price = selectedOpt ? (parseFloat(selectedOpt.getAttribute('data-price')) || 0) : 0;
        const priceInput = row.querySelector('.exch-price-input');
        if (priceInput) {
            priceInput.value = price.toFixed(2);
        }
        recalcExchange();
    };

    window.recalcExchange = function() {
        let subtotal = 0;
        const rows = document.querySelectorAll('.exchange-item-row');
        rows.forEach(row => {
            const qty = parseFloat(row.querySelector('.exch-qty-input')?.value) || 0;
            const price = parseFloat(row.querySelector('.exch-price-input')?.value) || 0;
            const lineTotal = Math.round(qty * price * 100) / 100;
            const lineTotalEl = row.querySelector('.exch-line-total');
            if (lineTotalEl) {
                lineTotalEl.textContent = lineTotal.toFixed(2);
            }
            subtotal += lineTotal;
        });

        subtotal = Math.round(subtotal * 100) / 100;
        const subtotalEl = document.getElementById('exch-subtotal-display');
        if (subtotalEl) {
            subtotalEl.textContent = subtotal.toFixed(2) + ' BDT';
        }

        const netDifference = Math.round((subtotal - returnCreditAmount) * 100) / 100;
        const balanceDisplay = document.getElementById('exch-balance-display');
        const balanceLabel = document.getElementById('exch-balance-label');
        const paymentSection = document.getElementById('exch-payment-section');
        const paidAmountInput = document.getElementById('exchPaidAmount');

        if (netDifference > 0) {
            if (balanceLabel) balanceLabel.textContent = 'Net Balance to Pay:';
            if (balanceDisplay) {
                balanceDisplay.textContent = netDifference.toFixed(2) + ' BDT';
                balanceDisplay.className = 'text-rose-600 font-extrabold';
            }
            if (paymentSection) paymentSection.classList.remove('hidden');
            if (paidAmountInput && (!paidAmountInput.value || parseFloat(paidAmountInput.value) <= 0 || parseFloat(paidAmountInput.value) > netDifference)) {
                paidAmountInput.value = netDifference.toFixed(2);
            }
        } else {
            const excessCredit = Math.abs(netDifference);
            if (balanceLabel) balanceLabel.textContent = 'Voucher Fully Covers (Unused Credit: ' + excessCredit.toFixed(2) + ' BDT):';
            if (balanceDisplay) {
                balanceDisplay.textContent = '0.00 BDT';
                balanceDisplay.className = 'text-emerald-700 font-bold';
            }
            if (paymentSection) paymentSection.classList.add('hidden');
            if (paidAmountInput) paidAmountInput.value = '0.00';
        }
    };

    window.addExchRow = function() {
        const tbody = document.getElementById('exchangeItemsBody');
        const count = tbody.querySelectorAll('.exchange-item-row').length;
        const firstRow = tbody.querySelector('.exchange-item-row');
        if (!firstRow) return;

        const newRow = firstRow.cloneNode(true);
        newRow.querySelector('.exch-product-select').name = `replacement_items[${count}][product_id]`;
        newRow.querySelector('.exch-product-select').selectedIndex = 0;
        newRow.querySelector('.exch-qty-input').name = `replacement_items[${count}][quantity]`;
        newRow.querySelector('.exch-qty-input').value = '1';
        newRow.querySelector('.exch-price-input').name = `replacement_items[${count}][unit_price]`;
        newRow.querySelector('.exch-price-input').value = '0.00';
        const serialInput = newRow.querySelector('input[type="text"]');
        if (serialInput) {
            serialInput.name = `replacement_items[${count}][serial_imei]`;
            serialInput.value = '';
        }
        newRow.querySelector('.exch-line-total').textContent = '0.00';

        tbody.appendChild(newRow);
        recalcExchange();
    };

    window.removeExchRow = function(btn) {
        const tbody = document.getElementById('exchangeItemsBody');
        const rows = tbody.querySelectorAll('.exchange-item-row');
        if (rows.length <= 1) {
            alert('At least one replacement product is required.');
            return;
        }
        btn.closest('tr').remove();
        
        const remainingRows = tbody.querySelectorAll('.exchange-item-row');
        remainingRows.forEach((row, idx) => {
            row.querySelector('.exch-product-select').name = `replacement_items[${idx}][product_id]`;
            row.querySelector('.exch-qty-input').name = `replacement_items[${idx}][quantity]`;
            row.querySelector('.exch-price-input').name = `replacement_items[${idx}][unit_price]`;
            const s = row.querySelector('input[type="text"]');
            if (s) s.name = `replacement_items[${idx}][serial_imei]`;
        });
        recalcExchange();
    };

    window.onExchPaymentMethodChange = function(sel) {
        const bankWrap = document.getElementById('exchBankWrapper');
        if (bankWrap) {
            if (sel.value === 'bank') {
                bankWrap.classList.remove('hidden');
            } else {
                bankWrap.classList.add('hidden');
            }
        }
    };
});
</script>

@endsection
