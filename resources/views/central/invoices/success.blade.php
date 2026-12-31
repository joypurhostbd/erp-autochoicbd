<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment Successful - {{ config('app.name', 'MaccPro ERP') }}</title>
    
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/tailwind.min.css') : asset('css/tailwind.min.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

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
    <div class="max-w-md w-full space-y-6 text-center">
        <!-- Success Icon -->
        <div class="w-16 h-16 rounded-full bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400 text-3xl mx-auto shadow-lg">
            <i class="fas fa-check-circle"></i>
        </div>

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">Payment Received!</h1>
            <p class="text-xs text-slate-400 mt-1">Your invoice has been settled and services are active.</p>
        </div>

        <!-- Receipt Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-2xl text-left space-y-3.5 text-xs">
            <div class="flex justify-between border-b border-slate-800 pb-3 text-slate-400">
                <span>Invoice Number</span>
                <span class="font-mono font-bold text-white">#INV-{{ str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT) }}</span>
            </div>

            <div class="flex justify-between border-b border-slate-800 pb-3 text-slate-400">
                <span>Amount Paid</span>
                <span class="font-mono font-bold text-emerald-400 text-sm">৳ {{ number_format((float) $invoice->paid_amount, 2) }}</span>
            </div>

            <div class="flex justify-between border-b border-slate-800 pb-3 text-slate-400">
                <span>Payment Method</span>
                <span class="font-bold text-white uppercase">{{ $invoice->payment_method ?: 'Online PGW' }}</span>
            </div>

            <div class="flex justify-between border-b border-slate-800 pb-3 text-slate-400">
                <span>Transaction Reference</span>
                <span class="font-mono font-semibold text-slate-300 text-2xs truncate max-w-[200px]">{{ $invoice->payment_reference ?: 'N/A' }}</span>
            </div>

            <div class="flex justify-between text-slate-400">
                <span>Service / Store</span>
                <span class="font-semibold text-white">{{ $invoice->tenant_id ?: 'Central Service' }}</span>
            </div>
        </div>

        <!-- Action Links -->
        <div class="space-y-2">
            @if($tenant && $tenant->domains->first())
                @php
                    $isSmsRecharge = str_contains(strtolower((string) $invoice->plan_name), 'sms') || str_contains(strtolower((string) $invoice->notes), 'sms credits');
                    $tenantReturnUrl = $isSmsRecharge 
                        ? 'http://'.$tenant->domains->first()->domain.'/settings/sms-wallet' 
                        : 'http://'.$tenant->domains->first()->domain.'/dashboard';
                @endphp
                <a href="{{ $tenantReturnUrl }}" 
                   class="w-full inline-flex items-center justify-center rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold py-2.5 px-4 text-xs shadow-md transition-colors">
                    <i class="fas {{ $isSmsRecharge ? 'fa-wallet' : 'fa-arrow-up-right-from-square' }} mr-2"></i> 
                    {{ $isSmsRecharge ? 'Return to SMS Wallet' : 'Launch Store Workspace' }}
                </a>
            @endif
            <a href="{{ route('client.dashboard') }}" 
               class="w-full inline-flex items-center justify-center rounded-xl bg-slate-900 hover:bg-slate-800 text-slate-300 border border-slate-800 font-bold py-2.5 px-4 text-xs transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Return to Client Hub
            </a>
        </div>
    </div>
</body>
</html>
