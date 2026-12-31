<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - {{ $payment_number }}</title>
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/tailwind.min.css') : asset('css/tailwind.min.css') }}">
    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @endif
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white !important;
                padding: 0 !important;
            }
            .voucher-card {
                box-shadow: none !important;
                border: 1px solid #e5e7eb !important;
                max-width: 100% !important;
                padding: 1.5rem !important;
            }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen py-8 px-4 font-sans antialiased text-gray-800">
    <!-- Top Action Bar -->
    <div class="max-w-2xl mx-auto mb-4 flex items-center justify-between no-print">
        <a href="{{ route('payments.show', $id) }}" class="text-xs font-bold text-gray-600 hover:text-gray-900 flex items-center gap-1.5 transition">
            <i class="fas fa-arrow-left"></i> Back to Payment Details
        </a>
        <div class="flex items-center gap-2">
            @if(!empty($order_url))
            <a href="{{ $order_url }}" class="px-3 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold rounded-lg border border-indigo-200 transition flex items-center gap-1.5">
                <i class="fas fa-file-invoice"></i> View Order
            </a>
            @endif
            <button onclick="window.print()" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-print"></i> Print Voucher
            </button>
        </div>
    </div>

    <!-- Receipt / Voucher Card -->
    <div class="voucher-card max-w-2xl mx-auto bg-white rounded-2xl shadow-md border border-gray-200 p-6 md:p-8">
        <!-- Store Header -->
        <div class="text-center pb-5 border-b border-gray-200">
            @php
                $storeName = \App\Modules\Settings\Models\Setting::getValue('store_name', config('app.name', 'MaccPro ERP'));
                $storeAddress = \App\Modules\Settings\Models\Setting::getValue('store_address');
                $storePhone = \App\Modules\Settings\Models\Setting::getValue('store_phone');
            @endphp
            <h1 class="text-2xl font-black text-gray-900 tracking-tight">
                {{ $storeName }}
            </h1>
            @if(!empty($storeAddress))
            <p class="text-xs text-gray-500 mt-1">
                {{ $storeAddress }}
            </p>
            @endif
            @if(!empty($storePhone))
            <p class="text-xs text-gray-500 font-mono">
                Phone: {{ $storePhone }}
            </p>
            @endif
            <div class="mt-3 inline-flex items-center gap-2 px-3 py-1 bg-gray-100 rounded-full text-xs font-extrabold uppercase tracking-wider text-gray-700">
                <i class="fas fa-receipt text-emerald-600"></i>
                {{ $type_label }}
            </div>
        </div>

        <!-- Metadata & Party Info Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 py-4 border-b border-gray-200 text-xs">
            <!-- Left Column: Receipt & Party -->
            <div class="space-y-1.5">
                <div>
                    <span class="text-gray-400 block font-semibold uppercase text-[10px]">Receipt / Voucher #</span>
                    <span class="font-mono font-bold text-gray-900 text-sm">{{ $payment_number }}</span>
                </div>
                <div>
                    <span class="text-gray-400 block font-semibold uppercase text-[10px]">Date & Time</span>
                    <span class="font-bold text-gray-800">
                        {{ $paid_at ? \Carbon\Carbon::parse($paid_at)->format('d M, Y - h:i A') : date('d M, Y - h:i A') }}
                    </span>
                </div>
                <div class="pt-1">
                    <span class="text-gray-400 block font-semibold uppercase text-[10px]">{{ $party_type }} Details</span>
                    <span class="font-bold text-gray-900">{{ $party_name }}</span>
                    @if($party_phone)
                        <span class="text-gray-500 block font-mono text-[11px]">{{ $party_phone }}</span>
                    @endif
                    @if($party_address)
                        <span class="text-gray-500 block text-[11px]">{{ $party_address }}</span>
                    @endif
                </div>
            </div>

            <!-- Right Column: Payment & Order Context -->
            <div class="space-y-1.5 sm:text-right">
                <div>
                    <span class="text-gray-400 block font-semibold uppercase text-[10px]">Payment Status</span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        <i class="fas {{ $status === 'completed' ? 'fa-check-circle' : 'fa-clock' }}"></i>
                        {{ ucfirst($status) }}
                    </span>
                </div>
                <div>
                    <span class="text-gray-400 block font-semibold uppercase text-[10px]">Payment Method</span>
                    @if($payment_method === 'store_credit')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[11px]">
                            <i class="fas fa-wallet text-emerald-600"></i> Store Credit (Wallet)
                        </span>
                    @else
                        <span class="font-bold uppercase text-gray-800">
                            {{ str_replace('_', ' ', $payment_method) }}
                            @if(!empty($bank_name)) ({{ $bank_name }}) @endif
                        </span>
                    @endif
                </div>
                @if($order_number)
                <div>
                    <span class="text-gray-400 block font-semibold uppercase text-[10px]">Related Order</span>
                    @if(!empty($order_url))
                        <a href="{{ $order_url }}" class="font-mono font-bold text-indigo-700 hover:underline">
                            #{{ $order_number }}
                        </a>
                    @else
                        <span class="font-mono font-bold text-indigo-700">#{{ $order_number }}</span>
                    @endif
                </div>
                @endif
                @if($transaction_id || $reference_number)
                <div>
                    <span class="text-gray-400 block font-semibold uppercase text-[10px]">Transaction / Ref ID</span>
                    <span class="font-mono text-gray-700 text-[11px]">{{ $transaction_id ?? $reference_number }}</span>
                </div>
                @endif
            </div>
        </div>

        <!-- Purchased Items Breakdown & Financial Summary -->
        @if(isset($items) && count($items) > 0)
        <div class="my-5">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider flex items-center gap-1.5">
                    <i class="fas fa-boxes-stacked text-gray-500"></i> Purchased Items Breakdown
                </h3>
                <span class="text-[10px] text-gray-400 font-semibold">{{ count($items) }} {{ count($items) === 1 ? 'item' : 'items' }}</span>
            </div>
            <div class="overflow-hidden rounded-xl border border-gray-200">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-gray-600 uppercase text-[10px] font-bold border-b border-gray-200">
                        <tr>
                            <th class="py-2.5 px-3 w-10 text-center">#</th>
                            <th class="py-2.5 px-3">Product Description</th>
                            <th class="py-2.5 px-3 text-center">Qty</th>
                            <th class="py-2.5 px-3 text-right">Unit Price</th>
                            <th class="py-2.5 px-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($items as $index => $item)
                        @php
                            $itemName = $item->product_name ?? $item->product?->name ?? 'Product #'.($index + 1);
                            $itemSku = $item->product_sku ?? $item->product?->sku ?? null;
                            $qty = (float) ($item->quantity ?? 0);
                            $unitPrice = (float) ($item->unit_price ?? $item->unit_cost ?? 0);
                            $subtotal = (float) ($item->subtotal ?? $item->total_amount ?? ($qty * $unitPrice));
                        @endphp
                        <tr class="hover:bg-gray-50/50">
                            <td class="py-2.5 px-3 text-center font-mono text-gray-400 text-[11px]">{{ $index + 1 }}</td>
                            <td class="py-2.5 px-3 font-medium text-gray-900">
                                <div>{{ $itemName }}</div>
                                @if($itemSku)
                                    <div class="text-[10px] font-mono text-gray-400">SKU: {{ $itemSku }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold text-gray-700">
                                {{ $qty == floor($qty) ? number_format($qty, 0) : number_format($qty, 2) }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-gray-700">
                                ৳ {{ number_format($unitPrice, 2) }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-gray-900">
                                ৳ {{ number_format($subtotal, 2) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <!-- Integrated Financial Summary Footer -->
                    <tfoot class="bg-gray-50/80 border-t border-gray-200 text-xs divide-y divide-gray-200/60">
                        <tr>
                            <td colspan="4" class="py-2 px-3 text-right text-gray-600 font-medium">Order Total:</td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-gray-900">৳ {{ number_format($order_total, 2) }}</td>
                        </tr>
                        <tr class="bg-emerald-50/40">
                            <td colspan="4" class="py-2 px-3 text-right text-emerald-800 font-bold">Amount Paid (This Voucher):</td>
                            <td class="py-2 px-3 text-right font-mono font-black text-emerald-700 text-sm">৳ {{ number_format($amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="4" class="py-2 px-3 text-right text-gray-600 font-medium">Remaining Due:</td>
                            <td class="py-2 px-3 text-right font-mono font-bold">
                                @if($order_due <= 0)
                                    <span class="text-emerald-700">৳ 0.00 <span class="text-[10px] font-semibold">(Fully Settled ✓)</span></span>
                                @else
                                    <span class="text-rose-600">৳ {{ number_format($order_due, 2) }}</span>
                                @endif
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @else
        <!-- Standalone Amount Card (when no items/order table) -->
        <div class="my-6 p-5 rounded-xl {{ $transaction_type === 'customer' ? 'bg-emerald-50 border border-emerald-200' : 'bg-rose-50 border border-rose-200' }} text-center">
            <span class="text-[11px] font-bold uppercase tracking-wider {{ $transaction_type === 'customer' ? 'text-emerald-800' : 'text-rose-800' }} block">
                Total Paid Amount
            </span>
            <div class="text-3xl font-black {{ $transaction_type === 'customer' ? 'text-emerald-700' : 'text-rose-700' }} mt-1 font-mono">
                ৳ {{ number_format($amount, 2) }}
            </div>
            @if($purpose)
            <div class="text-xs text-gray-600 mt-2">
                <strong>Purpose:</strong> {{ $purpose }}
            </div>
            @endif
        </div>
        @endif

        @if($notes)
        <div class="text-xs text-gray-600 bg-gray-50 p-3 rounded-lg border border-gray-200 mb-5">
            <strong>Notes:</strong> {{ $notes }}
        </div>
        @endif

        <!-- Signatures Section -->
        <div class="mt-8 pt-6 border-t border-dashed border-gray-300 grid grid-cols-2 gap-6 text-center text-xs text-gray-500">
            <div>
                <div class="h-9 flex items-end justify-center pb-1 font-mono font-bold text-gray-800 text-xs">
                    {{ $received_by ?? 'Authorized Staff' }}
                </div>
                <div class="border-t border-gray-300 pt-1 font-medium">
                    Prepared By
                </div>
            </div>
            <div>
                <div class="h-9 flex items-end justify-center pb-1 font-medium text-gray-800 text-xs">
                    {{ $party_name }}
                </div>
                <div class="border-t border-gray-300 pt-1 font-medium">
                    Customer Signature
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="mt-8 text-center text-[10px] text-gray-400">
            Generated by MaccPro ERP &bull; {{ date('Y-m-d H:i:s') }}
        </div>
    </div>

    <script>
        // Auto print prompt if query param ?print=1
        if (new URLSearchParams(window.location.search).get('print') === '1') {
            window.onload = function() {
                window.print();
            }
        }
    </script>
</body>
</html>
