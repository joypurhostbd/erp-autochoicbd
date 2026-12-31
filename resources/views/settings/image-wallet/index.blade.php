@extends('layouts.app')

@section('title', 'Image & AI Studio Wallet — Settings')

@section('content')
<div class="py-6 space-y-6 max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-violet-50 text-violet-700 border border-violet-200 flex items-center justify-center shrink-0 shadow-2xs">
                <i class="fas fa-wand-magic-sparkles text-xl"></i>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Image &amp; AI Studio Wallet</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        <i class="fas fa-check-circle mr-1 text-emerald-600"></i> Free Uploads (&le; 150 KB) Always Free
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-violet-50 text-violet-700 border border-violet-200">
                        <i class="fas fa-robot mr-1 text-violet-500"></i> U2-Net AI Background Remover
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Manage image optimization credits, AI background removal quota, and recharge packages.</p>
            </div>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <a href="{{ route('products.index') }}" 
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 transition-colors">
                <i class="fas fa-boxes-stacked mr-1.5 text-slate-400"></i> Product Catalog
            </a>
            <a href="#packages-section" 
               class="inline-flex items-center justify-center rounded-xl bg-violet-600 hover:bg-violet-700 text-white px-4 py-2 text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer">
                <i class="fas fa-plus-circle mr-1.5"></i> Buy Image Credits
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs flex items-center gap-2 shadow-2xs">
            <i class="fas fa-check-circle text-emerald-600 text-base"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs flex items-center gap-2 shadow-2xs">
            <i class="fas fa-exclamation-triangle text-rose-600 text-base"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if(($wallet->balance_credits ?? 0) <= 0)
        <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-4 rounded-r-xl shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <i class="fas fa-coins text-amber-600 text-xl shrink-0"></i>
                <div>
                    <span class="font-bold text-sm">Image Credits Depleted (0 Balance):</span>
                    <p class="text-xs text-amber-800 mt-0.5">Images under 150 KB can still be uploaded completely free. For large images (&gt; 150 KB) auto-compression or AI background removal, recharge your wallet below.</p>
                </div>
            </div>
            <a href="#packages-section" class="shrink-0 px-3.5 py-1.5 rounded-lg bg-violet-600 text-white font-bold text-xs hover:bg-violet-700 shadow-2xs text-center">
                Recharge Credits
            </a>
        </div>
    @endif

    <!-- Live Wallet Summary Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- 1. Available Credits -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Available Credits</p>
                    <p class="text-3xl font-bold font-mono {{ ($wallet->balance_credits ?? 0) > 0 ? 'text-violet-700' : 'text-rose-600' }}">
                        {{ number_format($wallet->balance_credits ?? 0) }}
                        <span class="text-xs font-medium text-slate-500 font-sans">Credits</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl {{ ($wallet->balance_credits ?? 0) > 0 ? 'bg-violet-50 text-violet-700 border-violet-200' : 'bg-rose-50 text-rose-700 border-rose-200' }} border flex items-center justify-center shrink-0">
                    <i class="fas fa-coins text-xl"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span>Status:</span>
                <span class="font-bold {{ ($wallet->balance_credits ?? 0) > 10 ? 'text-emerald-700' : (($wallet->balance_credits ?? 0) > 0 ? 'text-amber-600' : 'text-rose-700') }}">
                    {{ ($wallet->balance_credits ?? 0) > 10 ? 'Active & Ready' : (($wallet->balance_credits ?? 0) > 0 ? 'Low Credits' : 'Zero Balance') }}
                </span>
            </div>
        </div>

        <!-- 2. Cost Rate per Image -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Standard Rate</p>
                    <p class="text-3xl font-bold font-mono text-slate-900">
                        ৳ {{ number_format((float) ($wallet->cost_per_image ?? 5.00), 2) }}
                        <span class="text-xs font-normal text-slate-500 font-sans">/ Image</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-tag text-xl"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span>Upload &le; 150 KB</span>
                <span class="font-bold text-emerald-600">Free Forever</span>
            </div>
        </div>

        <!-- 3. Total Optimized / Processed -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Total Processed</p>
                    <p class="text-3xl font-bold font-mono text-slate-900">
                        {{ number_format($wallet->total_used ?? 0) }}
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-700 border border-purple-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-image text-xl"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span>Past 30 Days</span>
                <span class="font-bold text-slate-700">{{ number_format($recent_usage_count ?? 0) }} images</span>
            </div>
        </div>

        <!-- 4. Total Credited -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Lifetime Credited</p>
                    <p class="text-3xl font-bold font-mono text-slate-900">
                        {{ number_format($wallet->total_credited ?? 0) }}
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-circle-check text-xl"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span>AI Engine</span>
                <span class="font-bold text-slate-700">JoypurHost Cloud AI</span>
            </div>
        </div>
    </div>

    <!-- How it works banner -->
    <div class="bg-gradient-to-r from-violet-50 via-slate-50 to-indigo-50 border border-violet-200/80 rounded-2xl p-5 shadow-2xs">
        <h3 class="text-xs font-bold uppercase tracking-wider text-violet-900 mb-3 flex items-center gap-1.5">
            <i class="fas fa-lightbulb text-amber-500"></i> How Image Optimization &amp; AI Studio Works
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <div class="bg-white/80 p-3.5 rounded-xl border border-violet-100">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 font-bold text-2xs mb-2">1</span>
                <h4 class="font-bold text-slate-800">Free Tier (&le; 150 KB)</h4>
                <p class="text-slate-600 mt-1">Images under 150 KB upload freely without any credit deduction or restriction.</p>
            </div>
            <div class="bg-white/80 p-3.5 rounded-xl border border-violet-100">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-violet-100 text-violet-700 font-bold text-2xs mb-2">2</span>
                <h4 class="font-bold text-slate-800">⚡ Auto-Optimize (1 Credit)</h4>
                <p class="text-slate-600 mt-1">High-res photos (2MB-10MB) are automatically resized to max 1200px and converted to modern WebP (~100 KB).</p>
            </div>
            <div class="bg-white/80 p-3.5 rounded-xl border border-violet-100">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 font-bold text-2xs mb-2">3</span>
                <h4 class="font-bold text-slate-800">✨ AI Studio Finish (1 Credit)</h4>
                <p class="text-slate-600 mt-1">Removes messy backgrounds using AI U2-Net model, replacing with clean Studio White or transparent background.</p>
            </div>
        </div>
    </div>

    <!-- Buy Credit Packages Section -->
    <div id="packages-section" class="space-y-4">
        <div>
            <h2 class="text-base font-bold text-slate-900 tracking-tight">Image Credit Packages</h2>
            <p class="text-xs text-slate-500">Select a bundle below to recharge your credits instantly. All credits have lifetime validity with no expiry date.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @forelse($packages as $pkg)
            <div class="bg-white rounded-2xl border {{ $pkg->badge ? 'border-violet-300 ring-2 ring-violet-500/20 shadow-md' : 'border-slate-200/90 shadow-2xs' }} p-6 flex flex-col justify-between hover:border-violet-400 transition-all relative">
                @if($pkg->badge)
                    <span class="absolute -top-3 right-4 inline-flex items-center px-2.5 py-0.5 rounded-full text-3xs font-bold uppercase tracking-wider bg-violet-600 text-white shadow-xs">
                        <i class="fas fa-star mr-1 text-amber-300"></i> {{ $pkg->badge }}
                    </span>
                @endif

                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-violet-700 bg-violet-50 border border-violet-200 px-2.5 py-0.5 rounded-full">
                            {{ $pkg->name }}
                        </span>
                        <span class="text-2xs text-slate-500 font-mono">৳ {{ number_format((float) $pkg->effective_rate, 2) }}/img</span>
                    </div>

                    <div class="mt-3 flex items-baseline border-b border-slate-100 pb-4 mb-4">
                        <span class="text-3xl font-bold font-mono text-slate-900">{{ number_format($pkg->credits) }}</span>
                        <span class="text-xs text-slate-500 ml-1.5 font-semibold">Credits</span>
                    </div>

                    <ul class="space-y-2.5 text-xs text-slate-600 mb-6">
                        <li class="flex items-center">
                            <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                            <span>Price: <strong class="text-slate-900 font-mono">৳ {{ number_format((float) $pkg->price, 2) }}</strong></span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-bolt text-amber-500 mr-2 text-2xs"></i>
                            <span>Rate: <strong class="text-slate-900 font-mono">৳ {{ number_format((float) $pkg->effective_rate, 2) }} / Image</strong></span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-shield-check text-violet-600 mr-2 text-2xs"></i>
                            <span>Validity: <strong class="text-slate-900">Lifetime / No Expiry</strong></span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-wand-magic-sparkles text-indigo-600 mr-2 text-2xs"></i>
                            <span>Includes: <strong class="text-slate-900">AI Background Removal</strong></span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-file-image text-blue-600 mr-2 text-2xs"></i>
                            <span>Format: <strong class="text-slate-900">Auto WebP (&lt; 100 KB)</strong></span>
                        </li>
                    </ul>
                </div>

                <div>
                    <form method="POST" action="{{ route('settings.image-wallet.recharge') }}" onsubmit="return confirm('Confirm purchasing {{ number_format($pkg->credits) }} Credits for ৳ {{ number_format((float) $pkg->price, 2) }}?')">
                        @csrf
                        <input type="hidden" name="package_id" value="{{ $pkg->id }}">
                        
                        <div class="mb-3">
                            <label class="block text-3xs font-bold text-slate-500 uppercase tracking-wider mb-1">Pay via</label>
                            <select name="payment_method" class="block w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-800 focus:border-violet-500 focus:ring-1 focus:ring-violet-500">
                                @if(!empty($activeGateways) && count($activeGateways) > 0)
                                    @foreach($activeGateways as $gwKey => $gw)
                                        <option value="{{ $gwKey }}">{{ $gwKey === 'bkash' ? 'bKash Gateway' : ($gwKey === 'piprapay' ? 'PipraPay' : ($gwKey === 'uddoktapay' ? 'UddoktaPay' : ($gw['name'] ?? ucfirst($gwKey)))) }}</option>
                                    @endforeach
                                @else
                                    <option value="bkash">bKash Gateway</option>
                                    <option value="piprapay">PipraPay</option>
                                    <option value="uddoktapay">UddoktaPay</option>
                                @endif
                                <option value="manual">Manual / Bank</option>
                            </select>
                        </div>

                        <button type="submit" class="w-full inline-flex items-center justify-center py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-violet-600 hover:bg-violet-700 shadow-xs transition-colors cursor-pointer">
                            <i class="fas fa-cart-shopping mr-1.5"></i> Purchase (৳ {{ number_format((float) $pkg->price, 2) }})
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="col-span-4 bg-white p-8 rounded-xl border border-slate-200 text-center text-slate-500 text-xs">
                @if(!empty($gateway_error))
                    <div class="flex flex-col items-center justify-center space-y-2">
                        <i class="fas fa-triangle-exclamation text-amber-500 text-2xl"></i>
                        <span class="font-bold text-slate-700">Central Platform Gateway is temporarily unreachable.</span>
                        <p class="text-slate-500 text-2xs">{{ $gateway_error_message ?? 'Unable to connect to Central billing services in real-time. Please try again shortly or contact platform support.' }}</p>
                    </div>
                @else
                    No active image credit packages found. Please contact platform support.
                @endif
            </div>
            @endforelse
        </div>
    </div>

    <!-- Transaction Ledger -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 rounded-lg bg-violet-100 text-violet-700 border border-violet-200 flex items-center justify-center font-bold text-sm">
                    <i class="fas fa-list-check"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Image &amp; AI Credit Ledger</h3>
                    <p class="text-xs text-slate-500">Detailed record of credit recharges and image optimization debits</p>
                </div>
            </div>
        </div>

        @if($transactions->isEmpty())
            <div class="px-6 py-8 text-center text-slate-400 text-xs">
                No image credit transactions recorded yet.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/90">
                        <tr>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Date &amp; Time</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Type</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Description</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Channel / Ref</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Credits Change</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Balance After</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($transactions as $tx)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="px-5 py-3 text-slate-600 font-mono">
                                {{ $tx->created_at ? $tx->created_at->format('M d, Y h:i A') : 'N/A' }}
                            </td>
                            <td class="px-5 py-3">
                                @if($tx->type === 'credit')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-3xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fas fa-plus mr-1"></i> Recharge
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-3xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        <i class="fas fa-minus mr-1"></i> Debit / Usage
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-700 font-medium">
                                {{ $tx->description ?? 'Image Credit Adjustment' }}
                            </td>
                            <td class="px-5 py-3 text-slate-500 font-mono text-2xs">
                                {{ strtoupper($tx->payment_method ?? 'system') }}
                                @if($tx->reference_id)
                                    <span class="text-slate-400 block">{{ $tx->reference_id }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-bold {{ $tx->type === 'credit' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $tx->type === 'credit' ? '+' : '-' }}{{ number_format($tx->credits) }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-bold text-slate-800">
                                {{ number_format($tx->balance_after) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if(method_exists($transactions, 'links'))
                <div class="px-6 py-3 border-t border-slate-100">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
