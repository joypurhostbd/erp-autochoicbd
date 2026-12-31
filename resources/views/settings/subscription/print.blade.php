<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice #{{ $invoice->invoice_number ?: ('INV-' . str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT)) }} - {{ config('app.name', 'MaccPro ERP') }}</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        @media print {
            .no-print { display: none !important; }
            body { 
                background: white !important; 
                padding: 0 !important; 
                margin: 0 !important; 
            }
            .print-container { 
                box-shadow: none !important; 
                border: none !important; 
                padding: 0 !important; 
                max-width: 100% !important; 
            }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen py-8 px-4 font-sans text-slate-800 antialiased">
    <div class="max-w-3xl mx-auto space-y-4">
        <!-- Top Action Bar (hidden on print) -->
        <div class="no-print flex items-center justify-between bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <a href="{{ route('settings.subscription.index') }}" class="inline-flex items-center text-xs font-semibold text-slate-600 hover:text-slate-900 transition-colors">
                <i class="fas fa-arrow-left mr-2 text-slate-400"></i> Back to Subscription
            </a>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-lg text-xs font-bold shadow-2xs transition-colors cursor-pointer">
                    <i class="fas fa-print"></i> Print / Save PDF
                </button>
            </div>
        </div>

        <!-- Official Invoice Document Sheet -->
        <div class="print-container bg-white p-8 sm:p-12 rounded-2xl border border-slate-200 shadow-sm space-y-8">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-200 gap-4">
                <div>
                    <div class="flex items-center gap-2.5 mb-1.5">
                        <div class="w-9 h-9 rounded-xl bg-orange-600 text-white flex items-center justify-center font-black text-base shadow-xs">
                            <i class="fas fa-crown"></i>
                        </div>
                        <span class="text-xl font-extrabold tracking-tight text-slate-900">{{ config('app.name', 'MaccPro ERP') }}</span>
                    </div>
                    <p class="text-2xs text-slate-500 font-medium">Enterprise Cloud ERP &amp; Multi-Store Platform</p>
                </div>

                <div class="sm:text-right">
                    <span class="text-2xs font-bold uppercase tracking-widest text-slate-400">Official Receipt</span>
                    <h1 class="text-lg sm:text-xl font-bold font-mono text-slate-900">
                        {{ $invoice->invoice_number ?: ('#INV-' . str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT)) }}
                    </h1>
                    <div class="mt-1">
                        @if($invoice->isPaid())
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-2xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <i class="fas fa-check-circle"></i> Paid &amp; Settled
                            </span>
                        @elseif($invoice->status === 'partial')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-2xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                <i class="fas fa-clock"></i> Partial Payment
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-2xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                <i class="fas fa-exclamation-circle"></i> Unpaid / Pending
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Invoice Meta Info -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">
                <div>
                    <span class="text-3xs font-bold uppercase tracking-wider text-slate-400">Billed To (Tenant Store):</span>
                    <p class="font-bold text-slate-900 text-sm mt-0.5">{{ $invoice->tenant_name ?: ($tenant?->id ?? 'Store') }}</p>
                    <p class="text-slate-600 mt-0.5">
                        Domain: <span class="font-mono">{{ $invoice->tenant_domain ?: ($tenant?->domains->first()?->domain ?? request()->getHost()) }}</span>
                    </p>
                    @if($invoice->billing_email || $tenant?->contact_email)
                        <p class="text-slate-600">Email: {{ $invoice->billing_email ?: $tenant?->contact_email }}</p>
                    @endif
                    @if($invoice->billing_phone || $tenant?->contact_phone)
                        <p class="text-slate-600">Phone: {{ $invoice->billing_phone ?: $tenant?->contact_phone }}</p>
                    @endif
                </div>

                <div class="sm:text-right space-y-1">
                    <span class="text-3xs font-bold uppercase tracking-wider text-slate-400">Billing Details:</span>
                    <p class="text-slate-600">
                        Invoice Date: <strong class="text-slate-800 font-mono">{{ $invoice->invoice_date ? \Carbon\Carbon::parse($invoice->invoice_date)->format('M d, Y') : $invoice->created_at->format('M d, Y') }}</strong>
                    </p>
                    <p class="text-slate-600">
                        Due Date: <strong class="text-slate-800 font-mono">{{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('M d, Y') : 'Due on receipt' }}</strong>
                    </p>
                    @if($invoice->paid_at)
                    <p class="text-slate-600">
                        Paid Date: <strong class="text-emerald-700 font-mono">{{ \Carbon\Carbon::parse($invoice->paid_at)->format('M d, Y h:i A') }}</strong>
                    </p>
                    @endif
                </div>
            </div>

            <!-- Line Items Table -->
            <div>
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-y border-slate-200 bg-slate-50/75">
                            <th class="py-2.5 px-3 font-bold text-slate-700 uppercase tracking-wider text-3xs">Description</th>
                            <th class="py-2.5 px-3 font-bold text-slate-700 uppercase tracking-wider text-3xs text-center">Period</th>
                            <th class="py-2.5 px-3 font-bold text-slate-700 uppercase tracking-wider text-3xs text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="py-3 px-3">
                                <span class="font-bold text-slate-900 block">{{ $invoice->plan_name ?: 'SaaS Subscription Plan' }}</span>
                                <span class="text-3xs text-slate-500 block">{{ $invoice->notes ?: 'Enterprise ERP & POS Cloud Subscription' }}</span>
                            </td>
                            <td class="py-3 px-3 text-center text-slate-600">
                                {{ ucfirst($invoice->billing_period ?? 'Monthly') }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-slate-900">
                                ৳ {{ number_format((float) $invoice->subtotal, 2) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Totals & Payment Summary -->
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-6 pt-4 border-t border-slate-200 text-xs">
                <div class="space-y-1.5 max-w-sm">
                    @if($invoice->payment_method)
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-2xs space-y-1">
                        <span class="font-bold uppercase tracking-wider text-slate-500 block">Payment Method &amp; Reference</span>
                        <p class="font-semibold text-slate-800">
                            Gateway: <span class="uppercase font-mono">{{ $invoice->payment_method }}</span>
                        </p>
                        @if($invoice->payment_reference)
                        <p class="text-slate-600">
                            Ref: <span class="font-mono text-slate-800">{{ $invoice->payment_reference }}</span>
                        </p>
                        @endif
                    </div>
                    @endif
                </div>

                <div class="sm:w-64 space-y-2">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal:</span>
                        <span class="font-mono font-medium">৳ {{ number_format((float) $invoice->subtotal, 2) }}</span>
                    </div>

                    @if((float) $invoice->tax_amount > 0)
                    <div class="flex justify-between text-slate-600 text-3xs">
                        <span>VAT / Tax ({{ $invoice->tax_rate }}%):</span>
                        <span class="font-mono">৳ {{ number_format((float) $invoice->tax_amount, 2) }}</span>
                    </div>
                    @endif

                    @if((float) $invoice->discount_amount > 0)
                    <div class="flex justify-between text-emerald-600 text-3xs">
                        <span>Discount:</span>
                        <span class="font-mono">- ৳ {{ number_format((float) $invoice->discount_amount, 2) }}</span>
                    </div>
                    @endif

                    <div class="flex justify-between text-sm font-bold text-slate-900 pt-2 border-t border-slate-200">
                        <span>Total:</span>
                        <span class="font-mono">৳ {{ number_format((float) $invoice->total_amount, 2) }}</span>
                    </div>

                    <div class="flex justify-between text-xs font-semibold text-emerald-700">
                        <span>Paid:</span>
                        <span class="font-mono">৳ {{ number_format((float) $invoice->paid_amount, 2) }}</span>
                    </div>

                    @if((float) $invoice->due_amount > 0)
                    <div class="flex justify-between text-xs font-bold text-rose-700 pt-1 border-t border-slate-100">
                        <span>Due Balance:</span>
                        <span class="font-mono">৳ {{ number_format((float) $invoice->due_amount, 2) }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Footer / Terms -->
            <div class="pt-6 border-t border-slate-100 text-center text-3xs text-slate-400 space-y-1">
                <p>This is a computer-generated tax invoice &amp; payment receipt. No signature is required.</p>
                <p>Thank you for using {{ config('app.name', 'MaccPro ERP') }}. For billing inquiries, contact billing@joypurhost.com.</p>
            </div>
        </div>
    </div>
</body>
</html>
