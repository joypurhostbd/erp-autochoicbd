@php
    $currency = $storeCurrency ?? 'BDT';
    $customerReturns = $customer->salesReturns()->with(['items.product', 'salesOrder', 'refundedByUser', 'inspectedByUser', 'createdByUser'])->get();
    
    // Direct refunds from customer's sales orders
    $orderIds = $customer->salesOrders()->pluck('id');
    $customerOrderRefunds = collect();
    if ($orderIds->isNotEmpty()) {
        $customerOrderRefunds = \App\Modules\Sales\Models\SalesOrderRefund::whereIn('sales_order_id', $orderIds)
            ->with(['salesOrder', 'processedByUser'])
            ->orderBy('created_at', 'desc')
            ->get();
    }
    
    $totalRefunded = $customer->totalRefundedAmount();
    $totalReturnsCount = $customer->totalReturnsCount();
    $netSpent = $customer->netSpentAmount();
@endphp

<div class="space-y-6">
    <!-- Summary Header Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl shadow-md border border-gray-100 p-5 flex items-center space-x-4">
            <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-xl flex items-center justify-center text-xl font-bold">
                <i class="fas fa-undo"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Return Records</p>
                <p class="text-2xl font-bold text-gray-900 mt-0.5">{{ $totalReturnsCount }}</p>
                <p class="text-xs text-gray-500 mt-1">Return vouchers & refunds</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-md border border-orange-100 p-5 flex items-center space-x-4">
            <div class="w-12 h-12 bg-orange-100 text-orange-600 rounded-xl flex items-center justify-center text-xl font-bold">
                <i class="fas fa-hand-holding-usd"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Refunded</p>
                <p class="text-2xl font-bold text-orange-600 mt-0.5">{{ number_format($totalRefunded, 2) }} {{ $currency }}</p>
                <p class="text-xs text-gray-500 mt-1">Amount refunded or returned</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-md border border-emerald-100 p-5 flex items-center space-x-4">
            <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-xl flex items-center justify-center text-xl font-bold">
                <i class="fas fa-wallet"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Net Retained Spent</p>
                <p class="text-2xl font-bold text-emerald-700 mt-0.5">{{ number_format($netSpent, 2) }} {{ $currency }}</p>
                <p class="text-xs text-gray-500 mt-1">Gross spent minus refunds</p>
            </div>
        </div>
    </div>

    <!-- Returns & Refunds Details List -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-200">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-gradient-to-r from-orange-500 to-amber-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-history text-white text-base"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Returns & Refunds History</h2>
                    <p class="text-sm text-gray-600">Product returns and direct order refunds for {{ $customer->name }}</p>
                </div>
            </div>
        </div>

        @if($customerReturns->isNotEmpty() || $customerOrderRefunds->isNotEmpty())
            <div class="space-y-5">
                {{-- 1. Render Sales Returns (Vouchers) --}}
                @foreach($customerReturns as $sReturn)
                <div class="border border-amber-200 rounded-xl overflow-hidden bg-amber-50/20 shadow-sm">
                    <div class="px-5 py-3.5 bg-amber-100/60 border-b border-amber-200 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center space-x-3">
                            <span class="w-8 h-8 rounded-lg bg-amber-500 text-white flex items-center justify-center text-xs font-bold shadow-sm">
                                <i class="fas fa-file-invoice"></i>
                            </span>
                            <div>
                                <a href="{{ route('returns.show', $sReturn->id) }}" class="font-bold text-amber-900 text-base hover:underline">
                                    Voucher #{{ $sReturn->return_number }}
                                </a>
                                <div class="text-xs text-gray-600 mt-0.5">
                                    Original Order: 
                                    @if($sReturn->salesOrder)
                                        <a href="{{ route('sales-orders.show', $sReturn->salesOrder->id) }}" class="font-semibold text-indigo-600 hover:underline">
                                            #{{ $sReturn->salesOrder->order_number }}
                                        </a>
                                    @else
                                        N/A
                                    @endif
                                    &middot; {{ $sReturn->created_at->format('M d, Y H:i') }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center space-x-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold
                                @if(in_array($sReturn->status, ['completed', 'refunded'])) bg-emerald-100 text-emerald-800
                                @elseif(in_array($sReturn->status, ['inspected', 'received', 'approved'])) bg-amber-100 text-amber-800
                                @else bg-gray-100 text-gray-800
                                @endif">
                                {{ ucfirst(str_replace('_', ' ', $sReturn->status)) }}
                            </span>
                            <span class="inline-flex rounded px-2 py-0.5 text-xs font-medium bg-amber-200 text-amber-900 uppercase">
                                {{ ucfirst($sReturn->return_mode ?? 'Refund') }}
                            </span>
                            <span class="text-lg font-bold text-gray-900 ml-2">
                                {{ number_format($sReturn->net_return_amount ?? $sReturn->subtotal, 2) }} {{ $currency }}
                            </span>
                        </div>
                    </div>

                    @if($sReturn->reason_summary || $sReturn->staff_note || $sReturn->customer_note)
                    <div class="px-5 py-2 text-xs text-gray-700 border-b border-amber-100 bg-white/70">
                        <span class="font-semibold text-gray-900">Notes / Reason:</span>
                        {{ implode(' | ', array_filter([$sReturn->reason_summary, $sReturn->staff_note, $sReturn->customer_note])) }}
                    </div>
                    @endif

                    @if($sReturn->items && $sReturn->items->isNotEmpty())
                    <div class="px-5 py-3.5 bg-white">
                        <div class="text-xs font-bold text-gray-600 uppercase tracking-wide mb-2 flex items-center">
                            <i class="fas fa-boxes mr-1.5 text-amber-600"></i> Returned Line Items ({{ $sReturn->items->count() }})
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-xs border border-gray-200 rounded-lg">
                                <thead class="bg-gray-50 text-gray-700">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold">Product</th>
                                        <th class="px-3 py-2 text-left font-semibold">Serial/Batch</th>
                                        <th class="px-3 py-2 text-right font-semibold">Returned Qty</th>
                                        <th class="px-3 py-2 text-right font-semibold">Unit Price</th>
                                        <th class="px-3 py-2 text-right font-semibold">Line Total</th>
                                        <th class="px-3 py-2 text-left font-semibold">Stock Disposition</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($sReturn->items as $rItem)
                                    <tr class="hover:bg-amber-50/20">
                                        <td class="px-3 py-2 font-medium text-gray-900">{{ $rItem->product->name ?? '—' }}</td>
                                        <td class="px-3 py-2 font-mono text-gray-700">{{ $rItem->serial_imei ?: '—' }}</td>
                                        <td class="px-3 py-2 text-right font-bold text-gray-900">{{ number_format($rItem->return_quantity, 2) }}</td>
                                        <td class="px-3 py-2 text-right text-gray-600">{{ number_format($rItem->unit_price, 2) }} {{ $currency }}</td>
                                        <td class="px-3 py-2 text-right font-bold text-gray-900">{{ number_format($rItem->line_total, 2) }} {{ $currency }}</td>
                                        <td class="px-3 py-2">
                                            @if($rItem->disposition === 'restore_to_stock' || $rItem->disposition === 'restore')
                                                <span class="text-emerald-700 font-semibold text-xs flex items-center">
                                                    <i class="fas fa-check-circle mr-1"></i> Restored to stock
                                                </span>
                                            @elseif($rItem->disposition === 'damaged_inventory' || $rItem->disposition === 'damaged')
                                                <span class="text-rose-600 font-semibold text-xs flex items-center">
                                                    <i class="fas fa-times-circle mr-1"></i> Damaged inventory
                                                </span>
                                            @else
                                                <span class="text-gray-500 text-xs">{{ ucfirst(str_replace('_', ' ', $rItem->disposition ?? 'processed')) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif
                </div>
                @endforeach

                {{-- 2. Render Direct Sales Order Refunds --}}
                @foreach($customerOrderRefunds as $refund)
                <div class="border border-orange-200 rounded-xl overflow-hidden bg-orange-50/20 shadow-sm">
                    <div class="px-5 py-3.5 bg-orange-100/60 border-b border-orange-200 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center space-x-3">
                            <span class="w-8 h-8 rounded-lg bg-orange-500 text-white flex items-center justify-center text-xs font-bold shadow-sm">
                                <i class="fas fa-undo-alt"></i>
                            </span>
                            <div>
                                <div class="font-bold text-orange-900 text-base">
                                    Direct Order Refund #{{ $refund->id }}
                                </div>
                                <div class="text-xs text-gray-600 mt-0.5">
                                    Sales Order: 
                                    @if($refund->salesOrder)
                                        <a href="{{ route('sales-orders.show', $refund->salesOrder->id) }}" class="font-semibold text-indigo-600 hover:underline">
                                            #{{ $refund->salesOrder->order_number }}
                                        </a>
                                    @else
                                        N/A
                                    @endif
                                    &middot; {{ $refund->processed_at ? $refund->processed_at->format('M d, Y H:i') : $refund->created_at->format('M d, Y H:i') }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center space-x-3">
                            <span class="inline-flex rounded px-2 py-0.5 text-xs font-semibold bg-orange-200 text-orange-900 uppercase">
                                {{ $refund->refund_type === 'full' ? 'Full Refund' : ($refund->refund_type === 'product_return' ? 'Product Return' : 'Partial Refund') }}
                            </span>
                            <span class="text-lg font-bold text-gray-900 ml-2">
                                {{ number_format($refund->amount, 2) }} {{ $currency }}
                            </span>
                        </div>
                    </div>

                    @if($refund->reason)
                    <div class="px-5 py-2 text-xs text-gray-700 border-b border-orange-100 bg-white/70">
                        <span class="font-semibold text-gray-900">Reason:</span> {{ $refund->reason }}
                    </div>
                    @endif

                    @if($refund->refund_type === 'product_return' && !empty($refund->details))
                    <div class="px-5 py-3.5 bg-white">
                        <div class="text-xs font-bold text-gray-600 uppercase tracking-wide mb-2 flex items-center">
                            <i class="fas fa-box-open mr-1.5 text-orange-600"></i> Returned Line Items
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-xs border border-gray-200 rounded-lg">
                                <thead class="bg-gray-50 text-gray-700">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold">Product</th>
                                        <th class="px-3 py-2 text-left font-semibold">Serial/Batch</th>
                                        <th class="px-3 py-2 text-right font-semibold">Qty</th>
                                        <th class="px-3 py-2 text-right font-semibold">Unit Price</th>
                                        <th class="px-3 py-2 text-right font-semibold">Refund Amount</th>
                                        <th class="px-3 py-2 text-left font-semibold">Stock</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($refund->details as $line)
                                    @php
                                        $qty = (float) ($line['quantity'] ?? 0);
                                        $unitPrice = (float) ($line['unit_price'] ?? 0);
                                        $lineRefund = $qty * $unitPrice;
                                    @endphp
                                    <tr class="hover:bg-orange-50/20">
                                        <td class="px-3 py-2 font-medium text-gray-900">{{ $line['product_name'] ?? '—' }}</td>
                                        <td class="px-3 py-2 font-mono text-gray-700">{{ $line['serial_imei'] ?? '—' }}</td>
                                        <td class="px-3 py-2 text-right font-bold text-gray-900">{{ number_format($qty, 2) }}</td>
                                        <td class="px-3 py-2 text-right text-gray-600">{{ number_format($unitPrice, 2) }} {{ $currency }}</td>
                                        <td class="px-3 py-2 text-right font-bold text-gray-900">{{ number_format($lineRefund, 2) }} {{ $currency }}</td>
                                        <td class="px-3 py-2">
                                            @if(!empty($line['restored_to_stock']))
                                                <span class="text-emerald-700 font-semibold text-xs flex items-center">
                                                    <i class="fas fa-check-circle mr-1"></i> Restored
                                                </span>
                                            @else
                                                <span class="text-gray-400 text-xs">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif
                </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-12 px-4">
                <div class="w-16 h-16 bg-amber-50 text-amber-400 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                    <i class="fas fa-undo"></i>
                </div>
                <h3 class="text-base font-semibold text-gray-900">No Return or Refund Records</h3>
                <p class="text-sm text-gray-500 mt-1">This customer has no product return vouchers or order refunds.</p>
            </div>
        @endif
    </div>
</div>
