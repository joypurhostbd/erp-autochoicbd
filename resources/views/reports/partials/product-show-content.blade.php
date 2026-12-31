{{-- Product summary + Sales + Purchases + Stock movements --}}
<!-- Product summary -->
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5 mb-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Current Stock</p>
        <p class="text-2xl font-extrabold mt-1 {{ $product->isLowStock() ? 'text-rose-600' : 'text-gray-900' }}">{{ number_format($product->stock_quantity ?? 0, 2) }} <span class="text-xs font-normal text-gray-500">{{ $product->unit ?? 'units' }}</span></p>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Cost Price</p>
        <p class="text-2xl font-extrabold mt-1 text-gray-900">
            @if($pinVerified ?? false)
                {{ number_format($product->cost_price ?? 0, 2) }} <span class="text-xs font-normal text-gray-500">{{ $currency ?? 'BDT' }}</span>
            @else
                <span class="blur-sm select-none">******</span>
                <button type="button" onclick="showPinModal()" class="ml-1 text-gray-400 hover:text-gray-600 text-xs">
                    <i class="fas fa-lock"></i>
                </button>
            @endif
        </p>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Selling Price</p>
        <p class="text-2xl font-extrabold mt-1 text-orange-600">{{ number_format($product->selling_price ?? 0, 2) }} <span class="text-xs font-normal text-gray-500">{{ $currency ?? 'BDT' }}</span></p>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Sold</p>
        <p class="text-2xl font-extrabold mt-1 text-blue-600" id="summary-total-sold">{{ number_format($totalSold ?? 0, 2) }} <span class="text-xs font-normal text-gray-500">sold</span></p>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Purchased</p>
        <p class="text-2xl font-extrabold mt-1 text-emerald-600" id="summary-total-purchased">{{ number_format($totalPurchased ?? 0, 2) }} <span class="text-xs font-normal text-gray-500">sourced</span></p>
    </div>
</div>

<!-- Sales: How many sold and to whom -->
<div class="mb-8">
    <div class="flex items-center mb-4">
        <div class="w-1.5 h-6 bg-blue-500 rounded-full mr-3"></div>
        <h2 class="text-xl font-bold text-gray-900">Sales Transactions Ledger</h2>
        <span class="ml-3 px-2.5 py-0.5 bg-blue-50 text-blue-700 text-xs font-bold rounded-full">{{ $salesByCustomer->count() }} Invoices</span>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-blue-50/50 flex items-center justify-between">
            <span class="text-sm font-semibold text-gray-700">Total Quantity Sold: <strong>{{ number_format($totalSold ?? 0, 2) }}</strong> · Revenue Generated: <strong>{{ number_format($totalSalesValue ?? 0, 2) }} {{ $currency ?? 'BDT' }}</strong></span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase">Date</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase">Invoice #</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase">Customer</th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-600 uppercase">Quantity</th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-600 uppercase">Amount ({{ $currency ?? 'BDT' }})</th>
                    </tr>
                </thead>
                <tbody id="product-report-sales-tbody" class="divide-y divide-gray-100 bg-white">
                    @forelse($salesByCustomer as $row)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-3.5 text-sm text-gray-600">{{ $row->order_date ? \Carbon\Carbon::parse($row->order_date)->format('M d, Y') : '—' }}</td>
                        <td class="px-6 py-3.5 text-sm font-mono font-bold text-blue-600">
                            <a href="{{ route('sales-orders.show', $row->order_id) }}" class="hover:underline">{{ $row->order_number }}</a>
                        </td>
                        <td class="px-6 py-3.5 text-sm font-medium text-gray-900">{{ $row->customer }}</td>
                        <td class="px-6 py-3.5 text-sm text-right font-bold text-gray-900">{{ number_format($row->quantity, 2) }}</td>
                        <td class="px-6 py-3.5 text-sm text-right font-bold text-blue-600">{{ number_format($row->total_amount ?? 0, 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500">No sales transactions recorded for this product in selected period.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Purchases: Sourcing History -->
<div class="mb-8">
    <div class="flex items-center mb-4">
        <div class="w-1.5 h-6 bg-emerald-500 rounded-full mr-3"></div>
        <h2 class="text-xl font-bold text-gray-900">Procurement & Purchase History</h2>
        <span class="ml-3 px-2.5 py-0.5 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-full">{{ $purchasesBySupplier->count() }} Purchase Orders</span>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-emerald-50/50 flex items-center justify-between">
            <span class="text-sm font-semibold text-gray-700">Total Ordered: <strong>{{ number_format($totalPurchased ?? 0, 2) }}</strong> · Total Received: <strong>{{ number_format($totalReceived ?? 0, 2) }}</strong> · Sourcing Spend: <strong>{{ number_format($totalPurchaseValue ?? 0, 2) }} {{ $currency ?? 'BDT' }}</strong></span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase">Date</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase">PO Number</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase">Supplier</th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-600 uppercase">Ordered</th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-600 uppercase">Received</th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-600 uppercase">Total Amount ({{ $currency ?? 'BDT' }})</th>
                    </tr>
                </thead>
                <tbody id="product-report-purchases-tbody" class="divide-y divide-gray-100 bg-white">
                    @forelse($purchasesBySupplier as $row)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-3.5 text-sm text-gray-600">{{ $row->order_date ? \Carbon\Carbon::parse($row->order_date)->format('M d, Y') : '—' }}</td>
                        <td class="px-6 py-3.5 text-sm font-mono font-bold text-emerald-600">
                            {{ $row->po_number }}
                        </td>
                        <td class="px-6 py-3.5 text-sm font-medium text-gray-900">{{ $row->supplier }}</td>
                        <td class="px-6 py-3.5 text-sm text-right font-semibold text-gray-700">{{ number_format($row->quantity, 2) }}</td>
                        <td class="px-6 py-3.5 text-sm text-right font-bold text-emerald-600">{{ number_format($row->received_quantity ?? $row->quantity, 2) }}</td>
                        <td class="px-6 py-3.5 text-sm text-right font-bold text-gray-900">{{ number_format($row->total_amount ?? 0, 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">No purchase history recorded for this product in selected period.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Stock Ledger Movements -->
<div class="mb-8">
    <div class="flex items-center mb-4">
        <div class="w-1.5 h-6 bg-purple-500 rounded-full mr-3"></div>
        <h2 class="text-xl font-bold text-gray-900">Stock Movement Ledger</h2>
        <span class="ml-3 px-2.5 py-0.5 bg-purple-50 text-purple-700 text-xs font-bold rounded-full">{{ $stockMovements->count() }} Movements</span>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase">Date</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase">Type</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase">Warehouse</th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-600 uppercase">Quantity</th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-600 uppercase">Balance Qty</th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-600 uppercase">Balance Cost</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($stockMovements as $move)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-3.5 text-sm text-gray-600">{{ $move->transaction_date ? \Carbon\Carbon::parse($move->transaction_date)->format('M d, Y H:i') : '—' }}</td>
                        <td class="px-6 py-3.5 text-sm">
                            <span class="px-2 py-0.5 rounded-full text-xs font-bold 
                                {{ $move->transaction_type === 'in' ? 'bg-emerald-50 text-emerald-700' : ($move->transaction_type === 'out' ? 'bg-rose-50 text-rose-700' : 'bg-blue-50 text-blue-700') }}">
                                {{ strtoupper($move->transaction_type) }}
                            </span>
                        </td>
                        <td class="px-6 py-3.5 text-sm font-medium text-gray-900">{{ $move->warehouse->name ?? '—' }}</td>
                        <td class="px-6 py-3.5 text-sm text-right font-bold {{ $move->quantity >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ ($move->quantity >= 0 ? '+' : '') . number_format($move->quantity, 2) }}
                        </td>
                        <td class="px-6 py-3.5 text-sm text-right font-extrabold text-gray-900">{{ number_format($move->balance_quantity ?? 0, 2) }}</td>
                        <td class="px-6 py-3.5 text-sm text-right font-bold text-amber-600">
                            @if($pinVerified ?? false)
                                {{ number_format($move->balance_cost ?? 0, 2) }}
                            @else
                                <span class="blur-sm">******</span>
                            @endif
                        </td>
                        <td class="px-6 py-3.5 text-xs text-gray-500">{{ $move->notes ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">No stock movements recorded.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
