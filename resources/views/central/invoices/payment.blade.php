<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pay Invoice #{{ str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT) }} - {{ config('app.name', 'MaccPro ERP') }}</title>
    
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/tailwind.min.css') : asset('css/tailwind.min.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <script>
        if (typeof tailwind !== 'undefined') {
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                        }
                    }
                }
            };
        }
    </script>
</head>
<body class="h-full font-sans antialiased text-slate-100 flex items-center justify-center p-4 sm:p-6 bg-slate-950">
    <div class="max-w-xl w-full space-y-6">
        <!-- Logo & Header -->
        <div class="text-center">
            <div class="w-12 h-12 rounded-2xl bg-orange-600 border border-orange-500 flex items-center justify-center text-white text-xl font-black mx-auto mb-3 shadow-md">
                <i class="fas fa-credit-card"></i>
            </div>
            <h1 class="text-xl font-bold tracking-tight text-white">{{ config('app.name', 'MaccPro ERP') }} Billing Portal</h1>
            <p class="text-xs text-slate-400 mt-0.5">Secure payment gateway powered by JoypurHost</p>
        </div>

        <!-- Flash Alerts -->
        @if(session('error'))
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 flex items-start space-x-3 text-rose-300 text-xs shadow-md">
                <i class="fas fa-triangle-exclamation text-rose-400 text-base shrink-0 mt-0.5"></i>
                <div class="flex-1 font-medium">{{ session('error') }}</div>
            </div>
        @endif

        @if(session('info'))
            <div class="rounded-xl border border-blue-500/30 bg-blue-500/10 p-4 flex items-start space-x-3 text-blue-300 text-xs shadow-md">
                <i class="fas fa-circle-info text-blue-400 text-base shrink-0 mt-0.5"></i>
                <div class="flex-1 font-medium">{{ session('info') }}</div>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-xs text-rose-300 shadow-md">
                <div class="font-bold flex items-center space-x-2 mb-1">
                    <i class="fas fa-circle-exclamation text-rose-400"></i>
                    <span>Please review the errors below:</span>
                </div>
                <ul class="list-disc list-inside space-y-0.5 text-rose-200">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Main Invoice Checkout Card (Flat Enterprise Theme) -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-2xl space-y-6" x-data="{ gateway: '{{ !empty($activeGateways) ? array_key_first($activeGateways) : '' }}' }">
            <!-- Invoice Meta Header -->
            <div class="flex items-start justify-between border-b border-slate-800 pb-5">
                <div>
                    <span class="text-2xs font-bold uppercase tracking-wider text-slate-400">Official Invoice</span>
                    <h2 class="text-lg font-bold font-mono text-white mt-0.5">
                        #INV-{{ str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT) }}
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        Store: <strong class="text-slate-200">{{ $invoice->tenant_id ?: 'Central Service' }}</strong>
                    </p>
                </div>
                <div class="text-right">
                    <span class="text-2xs font-bold uppercase tracking-wider text-slate-400">Total Payable</span>
                    <div class="text-2xl font-bold font-mono text-emerald-400 mt-0.5">
                        ৳ {{ number_format((float) $invoice->total_amount, 2) }}
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-3xs font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30 mt-1">
                        ● Unpaid
                    </span>
                </div>
            </div>

            <!-- Itemized Summary -->
            <div class="bg-slate-800/60 rounded-xl p-4 border border-slate-800 text-xs space-y-2">
                <div class="flex justify-between text-slate-300">
                    <span class="font-semibold">{{ $invoice->plan_name ?: 'SaaS Subscription Plan' }}</span>
                    <span class="font-mono font-bold">৳ {{ number_format((float) $invoice->subtotal, 2) }}</span>
                </div>
                @if($invoice->tax_amount > 0)
                <div class="flex justify-between text-slate-400 text-2xs">
                    <span>VAT / Tax ({{ $invoice->tax_rate }}%)</span>
                    <span class="font-mono">৳ {{ number_format((float) $invoice->tax_amount, 2) }}</span>
                </div>
                @endif
                @if($invoice->discount_amount > 0)
                <div class="flex justify-between text-emerald-400 text-2xs">
                    <span>Discount</span>
                    <span class="font-mono">- ৳ {{ number_format((float) $invoice->discount_amount, 2) }}</span>
                </div>
                @endif
                <div class="pt-2 border-t border-slate-700/60 flex justify-between font-bold text-white text-xs">
                    <span>Grand Total</span>
                    <span class="font-mono text-emerald-400">৳ {{ number_format((float) $invoice->total_amount, 2) }}</span>
                </div>
            </div>

            @if(empty($activeGateways))
                <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-5 text-center text-xs text-amber-300 space-y-2">
                    <i class="fas fa-triangle-exclamation text-amber-400 text-2xl block"></i>
                    <p class="font-semibold">No automated payment methods are currently active.</p>
                    <p class="text-slate-400 text-2xs">Please contact system administration or support to process your invoice payment.</p>
                </div>
            @else
                <!-- Payment Method Form -->
                <form method="POST" action="{{ route('central.invoices.checkout', $invoice->id) }}" class="space-y-5">
                    @csrf
                    <div>
                        <label class="block text-2xs font-bold uppercase tracking-wider text-slate-300 mb-2.5">
                            Select Payment Method
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-{{ min(4, max(2, count($activeGateways))) }} gap-3">
                            <!-- bKash -->
                            @if(isset($activeGateways['bkash']))
                            <label class="cursor-pointer border rounded-xl p-3 flex flex-col items-center justify-center text-center transition-all"
                                   :class="gateway === 'bkash' ? 'bg-orange-600/10 border-orange-500 text-white ring-1 ring-orange-500' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:border-slate-600'">
                                <input type="radio" name="payment_gateway" value="bkash" class="sr-only" x-model="gateway">
                                <i class="fas fa-mobile-screen-button text-lg mb-1.5 text-pink-500"></i>
                                <span class="text-xs font-bold">bKash</span>
                                <span class="text-3xs text-slate-400">Instant PGW</span>
                            </label>
                            @endif

                            <!-- PipraPay -->
                            @if(isset($activeGateways['piprapay']))
                            <label class="cursor-pointer border rounded-xl p-3 flex flex-col items-center justify-center text-center transition-all"
                                   :class="gateway === 'piprapay' ? 'bg-orange-600/10 border-orange-500 text-white ring-1 ring-orange-500' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:border-slate-600'">
                                <input type="radio" name="payment_gateway" value="piprapay" class="sr-only" x-model="gateway">
                                <i class="fas fa-bolt text-lg mb-1.5 text-emerald-400"></i>
                                <span class="text-xs font-bold">PipraPay</span>
                                <span class="text-3xs text-slate-400">Auto MFS</span>
                            </label>
                            @endif

                            <!-- UddoktaPay -->
                            @if(isset($activeGateways['uddoktapay']))
                            <label class="cursor-pointer border rounded-xl p-3 flex flex-col items-center justify-center text-center transition-all"
                                   :class="gateway === 'uddoktapay' ? 'bg-orange-600/10 border-orange-500 text-white ring-1 ring-orange-500' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:border-slate-600'">
                                <input type="radio" name="payment_gateway" value="uddoktapay" class="sr-only" x-model="gateway">
                                <i class="fas fa-money-bill-transfer text-lg mb-1.5 text-blue-400"></i>
                                <span class="text-xs font-bold">UddoktaPay</span>
                                <span class="text-3xs text-slate-400">Cards &amp; MFS</span>
                            </label>
                            @endif

                            <!-- Bank Transfer -->
                            @if(isset($activeGateways['bank_transfer']))
                            <label class="cursor-pointer border rounded-xl p-3 flex flex-col items-center justify-center text-center transition-all"
                                   :class="gateway === 'bank_transfer' ? 'bg-orange-600/10 border-orange-500 text-white ring-1 ring-orange-500' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:border-slate-600'">
                                <input type="radio" name="payment_gateway" value="bank_transfer" class="sr-only" x-model="gateway">
                                <i class="fas fa-building-columns text-lg mb-1.5 text-amber-400"></i>
                                <span class="text-xs font-bold">Bank</span>
                                <span class="text-3xs text-slate-400">Manual Trx</span>
                            </label>
                            @endif
                        </div>
                    </div>

                    <!-- Bank Transfer Details and Reference Input -->
                    <div x-show="gateway === 'bank_transfer'" class="pt-2 space-y-3" x-cloak>
                        @if(!empty($bankDetails['bank_name']) || !empty($bankDetails['account_no']))
                        <div class="bg-slate-800/90 border border-amber-500/30 rounded-xl p-4 text-xs space-y-2 text-slate-300">
                            <div class="text-2xs font-bold uppercase tracking-wider text-amber-400 mb-1 flex items-center">
                                <i class="fas fa-building-columns mr-1.5"></i> Bank Account Information
                            </div>
                            @if(!empty($bankDetails['bank_name']))
                                <div class="flex justify-between"><span class="text-slate-400">Bank Name:</span> <span class="font-semibold text-white">{{ $bankDetails['bank_name'] }}</span></div>
                            @endif
                            @if(!empty($bankDetails['account_name']))
                                <div class="flex justify-between"><span class="text-slate-400">Account Name:</span> <span class="font-semibold text-white">{{ $bankDetails['account_name'] }}</span></div>
                            @endif
                            @if(!empty($bankDetails['account_no']))
                                <div class="flex justify-between"><span class="text-slate-400">Account No:</span> <span class="font-mono font-bold text-emerald-400">{{ $bankDetails['account_no'] }}</span></div>
                            @endif
                            @if(!empty($bankDetails['branch']))
                                <div class="flex justify-between"><span class="text-slate-400">Branch / Routing:</span> <span class="font-mono text-slate-200">{{ $bankDetails['branch'] }}</span></div>
                            @endif
                            @if(!empty($bankDetails['instructions']))
                                <div class="pt-2 border-t border-slate-700/60 text-2xs text-amber-200/90">
                                    <i class="fas fa-info-circle mr-1"></i>{{ $bankDetails['instructions'] }}
                                </div>
                            @endif
                        </div>
                        @endif

                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                                Bank Deposit / Transfer Reference ID <span class="text-rose-400">*</span>
                            </label>
                            <input type="text" name="transaction_id" placeholder="e.g. BRAC-TRX-9823412 or Deposit Slip #"
                                   class="block w-full rounded-xl border border-slate-700 bg-slate-800 py-2.5 px-3 text-xs text-white placeholder-slate-500 font-mono focus:border-amber-500 focus:outline-none">
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="w-full inline-flex items-center justify-center rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold py-3 px-4 text-xs shadow-md transition-colors cursor-pointer">
                        <i class="fas fa-lock mr-2"></i> Pay ৳ {{ number_format((float) $invoice->total_amount, 2) }} Securely
                    </button>
                </form>
            @endif

            @php
                $storeDomain = $tenant?->domains->first()?->domain ?? $invoice->tenant_domain;
                $isSmsInvoice = str_contains(strtolower((string) $invoice->plan_name), 'sms') || str_contains(strtolower((string) $invoice->notes), 'sms credits');
            @endphp
            @if($storeDomain)
                <div class="pt-2 border-t border-slate-800 text-center">
                    <a href="http://{{ $storeDomain }}/{{ $isSmsInvoice ? 'settings/sms-wallet' : 'dashboard' }}" 
                       class="inline-flex items-center text-xs text-slate-400 hover:text-orange-400 transition-colors">
                        <i class="fas fa-arrow-left mr-1.5"></i> Return to {{ $isSmsInvoice ? 'SMS Wallet' : 'Store Dashboard' }}
                    </a>
                </div>
            @endif
        </div>

        <div class="text-center text-2xs text-slate-500">
            <span>Encrypted 256-bit SSL transaction &bull; JoypurHost Enterprise SaaS</span>
        </div>
    </div>
</body>
</html>
