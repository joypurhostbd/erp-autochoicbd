<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice #{{ $invoice->invoice_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none; }
            body { margin: 0; padding: 20px; }
        }
    </style>
</head>
<body class="bg-white p-8">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <div class="flex justify-between items-start mb-8 pb-6 border-b-2 border-gray-300">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">INVOICE</h1>
                <p class="text-sm text-gray-600 mt-1">{{ config('app.name', 'POS System') }}</p>
            </div>
            <div class="text-right">
                <p class="text-lg font-semibold text-gray-900">#{{ $invoice->invoice_number }}</p>
                <p class="text-sm text-gray-600">Date: {{ $invoice->invoice_date->format('F d, Y') }}</p>
            </div>
        </div>

        <!-- Bill To and Invoice Details -->
        <div class="grid grid-cols-2 gap-8 mb-8">
            <div>
                <h3 class="text-sm font-semibold text-gray-700 mb-2 uppercase">Bill To:</h3>
                <div class="text-sm text-gray-900">
                    <p class="font-semibold">{{ $invoice->tenant_name ?? 'N/A' }}</p>
                    @if($invoice->billing_email)
                        <p>{{ $invoice->billing_email }}</p>
                    @endif
                    @if($invoice->billing_phone)
                        <p>{{ $invoice->billing_phone }}</p>
                    @endif
                    @if($invoice->billing_address)
                        <p class="mt-2">{{ $invoice->billing_address }}</p>
                    @endif
                </div>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-gray-700 mb-2 uppercase">Invoice Details:</h3>
                <div class="text-sm text-gray-900 space-y-1">
                    <p><span class="font-medium">Invoice Date:</span> {{ $invoice->invoice_date->format('F d, Y') }}</p>
                    <p><span class="font-medium">Due Date:</span> {{ $invoice->due_date->format('F d, Y') }}</p>
                    @if($invoice->plan_name)
                        <p><span class="font-medium">Plan:</span> {{ $invoice->plan_name }}</p>
                    @endif
                    <p><span class="font-medium">Status:</span> 
                        <span class="uppercase font-semibold">{{ $invoice->status }}</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- Invoice Items -->
        <div class="mb-8">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="border border-gray-300 px-4 py-3 text-left text-sm font-semibold text-gray-700">Description</th>
                        <th class="border border-gray-300 px-4 py-3 text-right text-sm font-semibold text-gray-700">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="border border-gray-300 px-4 py-3">
                            <div class="font-medium text-gray-900">
                                @if($invoice->plan_name)
                                    {{ $invoice->plan_name }} Subscription
                                @else
                                    Tenant Setup Fee
                                @endif
                            </div>
                        </td>
                        <td class="border border-gray-300 px-4 py-3 text-right font-medium text-gray-900">
                            {{ number_format($invoice->subtotal, 2) }} BDT
                        </td>
                    </tr>
                    @if($invoice->tax_amount > 0)
                    <tr>
                        <td class="border border-gray-300 px-4 py-3 text-gray-600">
                            Tax ({{ number_format($invoice->tax_rate, 2) }}%)
                        </td>
                        <td class="border border-gray-300 px-4 py-3 text-right text-gray-900">
                            {{ number_format($invoice->tax_amount, 2) }} BDT
                        </td>
                    </tr>
                    @endif
                    @if($invoice->discount_amount > 0)
                    <tr>
                        <td class="border border-gray-300 px-4 py-3 text-gray-600">
                            Discount ({{ number_format($invoice->discount_rate, 2) }}%)
                        </td>
                        <td class="border border-gray-300 px-4 py-3 text-right text-green-600">
                            -{{ number_format($invoice->discount_amount, 2) }} BDT
                        </td>
                    </tr>
                    @endif
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td class="border border-gray-300 px-4 py-3 text-sm font-semibold text-gray-900">
                            Total Amount
                        </td>
                        <td class="border border-gray-300 px-4 py-3 text-right text-lg font-bold text-gray-900">
                            {{ number_format($invoice->total_amount, 2) }} BDT
                        </td>
                    </tr>
                    @if($invoice->paid_amount > 0)
                    <tr>
                        <td class="border border-gray-300 px-4 py-3 text-sm font-medium text-gray-700">
                            Paid Amount
                        </td>
                        <td class="border border-gray-300 px-4 py-3 text-right text-sm font-medium text-green-600">
                            {{ number_format($invoice->paid_amount, 2) }} BDT
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-gray-300 px-4 py-3 text-sm font-semibold text-gray-900">
                            Due Amount
                        </td>
                        <td class="border border-gray-300 px-4 py-3 text-right text-lg font-bold text-red-600">
                            {{ number_format($invoice->due_amount, 2) }} BDT
                        </td>
                    </tr>
                    @endif
                </tfoot>
            </table>
        </div>

        @if($invoice->payment_method && $invoice->paid_at)
        <div class="mb-8 p-4 bg-gray-50 border border-gray-300 rounded">
            <h3 class="text-sm font-semibold text-gray-700 mb-2 uppercase">Payment Information:</h3>
            <div class="text-sm text-gray-900 space-y-1">
                <p><span class="font-medium">Payment Method:</span> {{ ucfirst(str_replace('_', ' ', $invoice->payment_method)) }}</p>
                @if($invoice->payment_reference)
                    <p><span class="font-medium">Reference:</span> {{ $invoice->payment_reference }}</p>
                @endif
                <p><span class="font-medium">Paid Date:</span> {{ $invoice->paid_at->format('F d, Y h:i A') }}</p>
            </div>
        </div>
        @endif

        @if($invoice->notes)
        <div class="mb-8 p-4 bg-blue-50 border border-blue-300 rounded">
            <p class="text-sm text-blue-900"><strong>Notes:</strong> {{ $invoice->notes }}</p>
        </div>
        @endif

        @if($invoice->terms)
        <div class="mb-8 p-4 bg-gray-50 border border-gray-300 rounded">
            <h3 class="text-sm font-semibold text-gray-700 mb-2 uppercase">Terms & Conditions:</h3>
            <p class="text-xs text-gray-700">{{ $invoice->terms }}</p>
        </div>
        @endif

        <!-- Footer -->
        <div class="mt-12 pt-6 border-t-2 border-gray-300 text-center text-xs text-gray-600">
            <p>Thank you for your business!</p>
            <p class="mt-2">{{ config('app.name', 'POS System') }} - {{ date('Y') }}</p>
        </div>
    </div>

    <div class="no-print text-center mt-8">
        <button onclick="window.print()" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
            <i class="fas fa-print mr-2"></i>Print Invoice
        </button>
    </div>
</body>
</html>

