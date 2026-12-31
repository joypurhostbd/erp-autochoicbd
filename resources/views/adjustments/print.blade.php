<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adjustment Print - {{ $referenceNo ?? '#' . $adjustment->id }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media print {
            .no-print { display: none; }
            body { margin: 0; padding: 20px; }
            @page { margin: 1cm; }
        }
        body { margin: 0; padding: 20px; }
    </style>
</head>
<body class="bg-white">
    <div class="max-w-4xl mx-auto p-8">
        <!-- Header -->
        <div class="border-b-2 border-gray-300 pb-6 mb-6">
            <div class="flex justify-between items-start">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">STOCK ADJUSTMENT</h1>
                    <p class="text-sm text-gray-600 mt-1">{{ config('app.name', 'POS System') }}</p>
                </div>
                <div class="text-right">
                    @if($referenceNo)
                        <p class="text-lg font-semibold text-gray-900">Ref: {{ $referenceNo }}</p>
                    @endif
                    <p class="text-sm text-gray-600">Date: {{ $adjustment->transaction_date->format('Y-m-d H:i') }}</p>
                </div>
            </div>
        </div>

        <!-- Adjustment Information -->
        <div class="grid grid-cols-2 gap-6 mb-6">
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Warehouse</label>
                <div class="text-base font-semibold text-gray-900">{{ $adjustment->warehouse->name ?? 'N/A' }}</div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Created By</label>
                <div class="text-base font-semibold text-gray-900">
                    @if($adjustment->creator)
                        {{ $adjustment->creator->name }}
                    @elseif($adjustment->created_by)
                        User ID: {{ $adjustment->created_by }}
                    @else
                        System
                    @endif
                </div>
            </div>
        </div>

        <!-- Products Table -->
        <div class="mb-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-3">Products Adjusted</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 border border-gray-300">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase border-b">Product</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase border-b">SKU/Barcode</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase border-b">Type</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-700 uppercase border-b">Adjustment Qty</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-700 uppercase border-b">Unit Cost</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-700 uppercase border-b">Total Cost</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-700 uppercase border-b">Balance Qty</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($relatedAdjustments as $adj)
                            @php
                                $isIncrease = $adj->quantity > 0;
                                $type = $isIncrease ? 'addition' : 'subtraction';
                                $adjustmentQty = abs($adj->quantity);
                            @endphp
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-900 border-b">{{ $adj->product->name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-500 border-b">
                                    @if($adj->product)
                                        {{ $adj->product->sku ? 'SKU: ' . $adj->product->sku : '' }}
                                        {{ $adj->product->barcode ? ($adj->product->sku ? ' | ' : '') . 'Barcode: ' . $adj->product->barcode : '' }}
                                    @else
                                        N/A
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm border-b">
                                    @if($type === 'addition')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                            <i class="fas fa-plus mr-1"></i>Addition
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                            <i class="fas fa-minus mr-1"></i>Subtraction
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-right font-semibold {{ $type === 'addition' ? 'text-green-600' : 'text-red-600' }} border-b">
                                    @if($type === 'addition')
                                        +{{ number_format($adjustmentQty, 2) }}
                                    @else
                                        -{{ number_format($adjustmentQty, 2) }}
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-right text-gray-900 border-b">{{ number_format($adj->unit_cost ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900 border-b">{{ number_format($adj->total_cost ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold {{ $adj->balance_quantity < 0 ? 'text-red-600' : 'text-gray-900' }} border-b">
                                    {{ number_format($adj->balance_quantity ?? 0, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="3" class="px-4 py-3 text-sm font-semibold text-gray-900 border-t">Total</td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900 border-t">
                                {{ number_format($relatedAdjustments->sum('quantity'), 2) }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900 border-t">-</td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900 border-t">
                                {{ number_format($relatedAdjustments->sum('total_cost'), 2) }} {{ $storeCurrency ?? 'BDT' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900 border-t">-</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        @if($note)
        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-500 mb-1">Note</label>
            <div class="text-sm text-gray-900 bg-gray-50 rounded-lg p-3 border border-gray-200">{{ $note }}</div>
        </div>
        @endif

        @if(!empty($attachments))
        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-500 mb-2">Attachments</label>
            <div class="flex flex-wrap gap-3">
                @foreach($attachments as $attachment)
                    @php
                        $attachment = trim($attachment);
                        $fileName = basename($attachment);
                    @endphp
                    <div class="text-xs text-gray-600 bg-gray-50 px-3 py-2 rounded border border-gray-200">
                        <i class="fas fa-paperclip mr-1"></i>{{ $fileName }}
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Footer -->
        <div class="border-t-2 border-gray-300 pt-6 mt-6 text-center text-xs text-gray-500">
            <p>Generated on {{ now()->format('Y-m-d H:i:s') }}</p>
        </div>

        <!-- Print Button -->
        <div class="no-print mt-6 text-center">
            <button onclick="window.print()" class="inline-flex items-center px-6 py-3 bg-orange-600 text-white rounded-lg hover:bg-orange-700 font-medium">
                <i class="fas fa-print mr-2"></i> Print
            </button>
        </div>
    </div>

    <script>
        // Auto-print when page loads
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
