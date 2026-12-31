@extends('layouts.app')

@section('title', 'SMS Wallet & Balance — Settings')

@section('content')
<div class="py-6 space-y-6 max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-orange-50 text-orange-700 border border-orange-200 flex items-center justify-center shrink-0 shadow-2xs">
                <i class="fas fa-wallet text-xl"></i>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">SMS Wallet &amp; Recharge</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        ● Platform Managed SMS
                    </span>
                    @if(isset($tenant_plan) && $tenant_plan)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                            <i class="fas fa-crown mr-1 text-indigo-500"></i> {{ $tenant_plan->name }} ({{ $tenant_plan->default_sms_credits ?? 0 }} Free SMS Included)
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Top-up SMS credits, monitor balance, and view message delivery ledger.</p>
            </div>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <a href="{{ route('settings.notifications') }}" 
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 transition-colors">
                <i class="fas fa-bell mr-1.5 text-slate-400"></i> Notification Settings
            </a>
            <a href="#packages-section" 
               class="inline-flex items-center justify-center rounded-xl bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer">
                <i class="fas fa-plus-circle mr-1.5"></i> Buy SMS Credits
            </a>
        </div>
    </div>

    @if(($wallet->balance_credits ?? 0) <= 0)
        <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-800 p-4 rounded-r-xl shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <i class="fas fa-exclamation-circle text-rose-600 text-lg shrink-0"></i>
                <div>
                    <span class="font-bold text-sm">Credit Limit Reached (0 Balance):</span>
                    <p class="text-xs text-rose-700 mt-0.5">Outbound SMS for customer orders, receipts, payment reminders, and admin security are strictly paused. Recharge below to resume SMS sending immediately.</p>
                </div>
            </div>
            <a href="#packages-section" class="shrink-0 px-3.5 py-1.5 rounded-lg bg-rose-600 text-white font-bold text-xs hover:bg-rose-700 shadow-2xs text-center">Recharge Now</a>
        </div>
    @endif

    <!-- Live Wallet Summary Cards (Flat Enterprise Theme) -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- 1. Live Available Credits -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Available SMS Balance</p>
                    <p class="text-3xl font-bold font-mono {{ ($wallet->balance_credits ?? 0) > 0 ? (($wallet->balance_credits ?? 0) > 50 ? 'text-slate-900' : 'text-amber-600') : 'text-rose-700' }}">
                        {{ number_format($wallet->balance_credits ?? 0) }}
                        <span class="text-xs font-medium text-slate-500 font-sans">SMS</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl {{ ($wallet->balance_credits ?? 0) > 0 ? (($wallet->balance_credits ?? 0) > 50 ? 'bg-orange-50 text-orange-700 border-orange-200' : 'bg-amber-50 text-amber-700 border-amber-200') : 'bg-rose-50 text-rose-700 border-rose-200' }} border flex items-center justify-center shrink-0">
                    <i class="fas fa-comment-sms text-xl"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span>Status:</span>
                <span class="font-bold {{ ($wallet->balance_credits ?? 0) > 50 ? 'text-emerald-700' : (($wallet->balance_credits ?? 0) > 0 ? 'text-amber-600' : 'text-rose-700') }}">
                    {{ ($wallet->balance_credits ?? 0) > 50 ? 'Active & Ready' : (($wallet->balance_credits ?? 0) > 0 ? 'Low Balance' : 'Depleted (Paused)') }}
                </span>
            </div>
        </div>

        <!-- 2. Rate per SMS -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Standard Rate</p>
                    <p class="text-3xl font-bold font-mono text-slate-900">
                        ৳ {{ number_format((float) ($wallet ? $wallet->getEffectiveRate() : 0.40), 2) }}
                        <span class="text-xs font-normal text-slate-500 font-sans">/ SMS</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-tag text-xl"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span>Encoding Part</span>
                <span class="font-semibold text-slate-700">160 Eng / 70 Bangla</span>
            </div>
        </div>

        <!-- 3. Total Sent SMS -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Dispatched SMS</p>
                    <p class="text-3xl font-bold font-mono text-slate-900">
                        {{ number_format($wallet->total_used ?? 0) }}
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-700 border border-purple-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-paper-plane text-xl"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span>This Month</span>
                <span class="font-bold text-slate-700">{{ number_format($recent_usage_count ?? 0) }} sent</span>
            </div>
        </div>

        <!-- 4. Total Credited -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Lifetime Recharged</p>
                    <p class="text-3xl font-bold font-mono text-slate-900">
                        {{ number_format($wallet->total_credited ?? 0) }}
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-circle-check text-xl"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span>Master Gateway</span>
                <span class="font-bold text-slate-700">JoypurHost SMS</span>
            </div>
        </div>
    </div>

    <!-- Flexible Dynamic SMS Recharge & Auto-Tier Calculator -->
    <div id="packages-section" x-data="smsRechargeCalculator({{ $packages->map(fn($p) => [
        'id' => $p->id,
        'name' => $p->name,
        'cost_per_sms' => (float) $p->cost_per_sms,
        'min_amount' => (float) ($p->min_amount ?? 0),
        'max_amount' => $p->max_amount !== null ? (float) $p->max_amount : null,
    ])->toJson() }})" class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-orange-50/70 via-white to-slate-50 flex items-center justify-between flex-wrap gap-2">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-orange-600 text-white flex items-center justify-center font-bold text-sm shadow-xs">
                    <i class="fas fa-bolt-lightning"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight">Flexible SMS Recharge (Custom Amount)</h2>
                    <p class="text-xs text-slate-500">Recharge any amount (৳ 10 to ৳ 100,000). System automatically upgrades you to cheaper SMS tiers as your recharge amount increases!</p>
                </div>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-2xs font-bold bg-orange-100 text-orange-800 border border-orange-200">
                <i class="fas fa-wand-magic-sparkles mr-1"></i> Auto Tier Upgrade Active
            </span>
        </div>

        <form method="POST" action="{{ route('settings.sms-wallet.recharge') }}" class="p-6 space-y-6">
            @csrf
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Left: Recharge Amount & Gateway Selection -->
                <div class="lg:col-span-7 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Enter Recharge Amount (BDT ৳)
                        </label>
                        <div class="relative rounded-xl shadow-2xs">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                                <span class="text-slate-400 font-bold text-sm">৳</span>
                            </div>
                            <input type="number" 
                                   name="custom_amount" 
                                   x-model.number="amount" 
                                   min="10" 
                                   max="100000" 
                                   step="1"
                                   required 
                                   class="block w-full rounded-xl border border-slate-300 pl-8 pr-12 py-3 text-base font-bold font-mono text-slate-900 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" 
                                   placeholder="e.g. 500">
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5">
                                <span class="text-2xs font-semibold text-slate-400">BDT</span>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Amount Buttons -->
                    <div>
                        <p class="text-2xs font-bold uppercase tracking-wider text-slate-400 mb-2">Quick Select Tier Amounts</p>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="pkg in sortedPackagesAsc" :key="pkg.id">
                                <button type="button" 
                                        @click="amount = Number(pkg.min_amount) || 0" 
                                        class="px-3 py-1.5 rounded-lg border text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer"
                                        :class="(matchedTier && matchedTier.id === pkg.id) 
                                            ? 'border-orange-500 bg-orange-50 text-orange-800 shadow-2xs ring-1 ring-orange-400' 
                                            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:border-slate-300'">
                                    <span>৳ <span x-text="Number(pkg.min_amount).toLocaleString()"></span></span>
                                    <span class="text-3xs px-1.5 py-0.5 rounded font-medium"
                                          :class="(matchedTier && matchedTier.id === pkg.id) ? 'bg-orange-200 text-orange-900' : 'bg-slate-100 text-slate-500'"
                                          x-text="pkg.name"></span>
                                </button>
                            </template>
                            <button type="button" @click="amount = (Number(amount) || 0) + 500" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">+ ৳ 500</button>
                            <button type="button" @click="amount = (Number(amount) || 0) + 1000" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">+ ৳ 1,000</button>
                        </div>
                    </div>

                    <!-- Payment Gateway Option -->
                    <div>
                        <p class="text-2xs font-bold uppercase tracking-wider text-slate-400 mb-2">Payment Gateway</p>
                        @if(!empty($activeGateways) && count($activeGateways) > 0)
                            <div class="grid grid-cols-{{ min(count($activeGateways), 3) }} gap-3">
                                @foreach($activeGateways as $gwKey => $gw)
                                    <label class="flex items-center justify-center p-3 rounded-xl border cursor-pointer transition-all text-xs font-bold"
                                           :class="paymentMethod === '{{ $gwKey }}' ? 'border-orange-500 bg-orange-50/50 text-orange-950 ring-1 ring-orange-500' : 'border-slate-200 hover:bg-slate-50 text-slate-700'">
                                        <input type="radio" name="payment_method" value="{{ $gwKey }}" x-model="paymentMethod" class="sr-only">
                                        <i class="fas {{ $gw['icon'] ?? 'fa-credit-card' }} mr-2 {{ $gwKey === 'bkash' ? 'text-rose-600' : ($gwKey === 'piprapay' ? 'text-purple-600' : ($gwKey === 'uddoktapay' ? 'text-blue-600' : 'text-slate-600')) }}"></i>
                                        <span>{{ $gwKey === 'bkash' ? 'bKash' : ($gwKey === 'piprapay' ? 'PipraPay' : ($gwKey === 'uddoktapay' ? 'UddoktaPay' : ($gw['name'] ?? ucfirst($gwKey)))) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800 flex items-center gap-2">
                                <i class="fas fa-triangle-exclamation text-amber-600"></i>
                                <span>No online payment gateways are currently enabled. Please contact Super Admin.</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Right: Live Real-Time Tier Qualification & Upsell Box -->
                <div class="lg:col-span-5 bg-slate-50 rounded-xl p-5 border border-slate-200/80 flex flex-col justify-between space-y-4">
                    <div>
                        <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                            <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Qualified Tier:</span>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-orange-600 text-white shadow-2xs" x-text="matchedTier ? matchedTier.name : 'Standard Tier'">
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 border-b border-slate-200">
                            <div>
                                <span class="text-3xs font-bold uppercase tracking-wider text-slate-400">Rate / SMS</span>
                                <p class="text-xl font-bold font-mono text-slate-900">
                                    ৳ <span x-text="matchedTier ? Number(matchedTier.cost_per_sms).toFixed(2) : '{{ number_format((float) ($wallet ? $wallet->getEffectiveRate() : 1.00), 2) }}'"></span>
                                </p>
                            </div>
                            <div class="text-right">
                                <span class="text-3xs font-bold uppercase tracking-wider text-slate-400">SMS Credits</span>
                                <p class="text-2xl font-bold font-mono text-emerald-700">
                                    <span x-text="calculatedCredits.toLocaleString()"></span>
                                    <span class="text-xs font-sans font-semibold text-emerald-900">SMS</span>
                                </p>
                            </div>
                        </div>

                        <!-- Dynamic Upsell / Auto-Upgrade Progress Alert -->
                        <div class="mt-4" x-show="nextTier">
                            <div class="p-3 bg-amber-50/90 border border-amber-200/90 rounded-xl text-xs space-y-1.5">
                                <div class="flex items-center justify-between font-bold text-amber-900">
                                    <span class="flex items-center gap-1.5">
                                        <i class="fas fa-arrow-trend-up text-amber-600"></i>
                                        <span>Next Tier: <span x-text="nextTier ? nextTier.name : ''"></span></span>
                                    </span>
                                    <span class="text-2xs font-mono bg-amber-200/60 px-2 py-0.5 rounded text-amber-950 font-bold">
                                        Save with ৳ <span x-text="nextTier ? Number(nextTier.cost_per_sms).toFixed(2) : ''"></span>/SMS
                                    </span>
                                </div>
                                <p class="text-2xs text-amber-800">
                                    Add <strong class="font-mono">৳ <span x-text="shortfall.toFixed(2)"></span></strong> more (Total ৳ <span x-text="nextTier ? Number(nextTier.min_amount).toFixed(0) : ''"></span>) to auto-upgrade and unlock <strong x-text="nextTierBonusCredits.toLocaleString()"></strong> SMS!
                                </p>
                                <!-- Progress bar -->
                                <div class="w-full bg-amber-200/70 rounded-full h-1.5 overflow-hidden">
                                    <div class="bg-amber-600 h-1.5 rounded-full transition-all duration-300" :style="'width: ' + progressPercent + '%'"></div>
                                </div>
                                <div class="pt-1 text-right">
                                    <button type="button" @click="amount = nextTier.min_amount" class="text-3xs font-bold text-amber-900 underline hover:text-amber-950 cursor-pointer">
                                        Upgrade to <span x-text="nextTier ? nextTier.name : ''"></span> now &rarr;
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4" x-show="isHighestTier">
                            <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-xs flex items-center gap-2 text-emerald-800">
                                <i class="fas fa-crown text-amber-500 text-sm"></i>
                                <span class="font-semibold">Top tier unlocked! You enjoy the maximum SMS discount on the platform.</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <button type="submit" 
                                :disabled="!amount || amount < 10 || {{ empty($activeGateways) ? 'true' : 'false' }}"
                                class="w-full inline-flex items-center justify-center py-3 px-4 rounded-xl text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 disabled:opacity-50 disabled:cursor-not-allowed shadow-xs transition-colors cursor-pointer">
                            <i class="fas fa-bolt mr-2"></i>
                            Recharge ৳ <span x-text="(amount || 0).toLocaleString()"></span> Now (<span x-text="calculatedCredits.toLocaleString()"></span> SMS)
                        </button>
                        <p class="text-center text-3xs text-slate-400 mt-2">
                            Credits will be added instantly to your wallet upon successful payment.
                        </p>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Buy SMS Packages Section (Fixed Bundles) -->
    <div class="space-y-4">
        <div>
            <h2 class="text-base font-bold text-slate-900 tracking-tight">Fixed SMS Credit Bundles (1-Click Buy)</h2>
            <p class="text-xs text-slate-500">Prefer standard bundles? Select any fixed package below for instant top-up.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($packages as $pkg)
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-6 flex flex-col justify-between hover:border-slate-300 transition-all">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-orange-700 bg-orange-50 border border-orange-200 px-2.5 py-0.5 rounded-full">
                            {{ $pkg->name }}
                        </span>
                        <span class="text-2xs text-slate-500 font-mono">৳ {{ number_format((float) $pkg->cost_per_sms, 2) }}/sms</span>
                    </div>

                    <div class="mt-3 flex items-baseline border-b border-slate-100 pb-4 mb-4">
                        <span class="text-3xl font-bold font-mono text-slate-900">{{ number_format($pkg->credits) }}</span>
                        <span class="text-xs text-slate-500 ml-1.5 font-semibold">SMS Credits</span>
                    </div>

                    <ul class="space-y-2 text-xs text-slate-600 mb-6">
                        <li class="flex items-center">
                            <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                            <span>Price: <strong class="text-slate-900 font-mono">৳ {{ number_format((float) $pkg->price, 2) }}</strong></span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-layer-group text-orange-600 mr-2 text-2xs"></i>
                            <span>Tier Slab: <strong class="text-slate-900 font-mono">৳ {{ number_format((float) ($pkg->min_amount ?? 0), 0) }} — {{ $pkg->max_amount ? '৳ ' . number_format((float) $pkg->max_amount, 0) : 'Unlimited' }}</strong></span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                            <span>Validity: <strong class="text-slate-900">Lifetime / No Expiry</strong></span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                            <span>Supports: <strong class="text-slate-900">OTP, Due Alerts, Invoices</strong></span>
                        </li>
                    </ul>
                </div>

                <div>
                    <form method="POST" action="{{ route('settings.sms-wallet.recharge') }}" onsubmit="return confirm('Confirm purchasing {{ number_format($pkg->credits) }} SMS for ৳ {{ number_format((float) $pkg->price, 2) }}?')">
                        @csrf
                        <input type="hidden" name="package_id" value="{{ $pkg->id }}">
                        <input type="hidden" name="payment_method" value="{{ !empty($activeGateways) ? array_key_first($activeGateways) : 'bkash' }}">
                        <button type="submit" @if(empty($activeGateways)) disabled @endif class="w-full inline-flex items-center justify-center py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 disabled:opacity-50 disabled:cursor-not-allowed shadow-xs transition-colors cursor-pointer">
                            <i class="fas fa-bolt mr-1.5"></i> 1-Click Buy (৳ {{ number_format((float) $pkg->price, 2) }})
                        </button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- Credit Transaction History Ledger -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center font-bold text-sm">
                    <i class="fas fa-list"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">SMS Transaction Ledger</h3>
                    <p class="text-xs text-slate-500">History of credit recharges and automated message usage</p>
                </div>
            </div>
        </div>

        @if($transactions->isEmpty())
            <div class="px-6 py-8 text-center text-slate-400 text-xs">
                No SMS transactions recorded yet.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/90">
                        <tr>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Date &amp; Time</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Transaction Type</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Description</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Credits Change</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Balance After</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($transactions as $tx)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="px-5 py-3 text-slate-600 font-mono">
                                {{ $tx->created_at->format('M d, Y H:i:s') }}
                            </td>
                            <td class="px-5 py-3">
                                @if($tx->type === 'credit')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        + Recharge Credit
                                    </span>
                                @elseif($tx->type === 'debit')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                        - SMS Usage
                                    </span>
                                @elseif($tx->type === 'refund')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        ↩ SMS Refund
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        {{ ucfirst($tx->type) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-700 font-medium">
                                {{ $tx->description ?: 'SMS Dispatch' }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-bold {{ in_array($tx->type, ['credit', 'refund']) ? 'text-emerald-700' : 'text-slate-700' }}">
                                {{ in_array($tx->type, ['credit', 'refund']) ? '+' : '-' }}{{ number_format($tx->credits) }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono text-slate-900 font-bold">
                                {{ number_format($tx->balance_after) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if(method_exists($transactions, 'hasPages') && $transactions->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/60">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

<script>
    function smsRechargeCalculator(packagesData) {
        const pkgs = packagesData || [];
        const sortedAsc = [...pkgs].sort((a, b) => (Number(a.min_amount) || 0) - (Number(b.min_amount) || 0));
        const defaultAmt = sortedAsc.length > 1 ? Number(sortedAsc[1].min_amount) : (sortedAsc[0] ? Number(sortedAsc[0].min_amount) : 250);

        return {
            amount: defaultAmt,
            paymentMethod: '{{ !empty($activeGateways) ? array_key_first($activeGateways) : "bkash" }}',
            packages: pkgs,

            get sortedPackagesDesc() {
                return [...this.packages].sort((a, b) => (Number(b.min_amount) || 0) - (Number(a.min_amount) || 0));
            },

            get sortedPackagesAsc() {
                return [...this.packages].sort((a, b) => (Number(a.min_amount) || 0) - (Number(b.min_amount) || 0));
            },

            get highestTierMinAmount() {
                return this.sortedPackagesDesc[0] ? (parseFloat(this.sortedPackagesDesc[0].min_amount) || 0) : 0;
            },

            get isHighestTier() {
                return !this.nextTier && this.sortedPackagesDesc.length > 0 && (parseFloat(this.amount) || 0) >= this.highestTierMinAmount;
            },

            get matchedTier() {
                const amt = parseFloat(this.amount) || 0;
                const highest = this.sortedPackagesDesc[0];
                if (highest && amt >= (parseFloat(highest.min_amount) || 0)) {
                    return highest;
                }
                for (const pkg of this.sortedPackagesDesc) {
                    const min = parseFloat(pkg.min_amount) || 0;
                    const max = pkg.max_amount !== null && pkg.max_amount !== undefined ? parseFloat(pkg.max_amount) : null;
                    if (amt >= min) {
                        if (max === null || amt <= max) {
                            return pkg;
                        }
                    }
                }
                return this.sortedPackagesAsc[0] || null;
            },

            get nextTier() {
                const amt = parseFloat(this.amount) || 0;
                for (const pkg of this.sortedPackagesAsc) {
                    const min = parseFloat(pkg.min_amount) || 0;
                    if (min > amt) {
                        return pkg;
                    }
                }
                return null;
            },

            get shortfall() {
                if (!this.nextTier) return 0;
                const amt = parseFloat(this.amount) || 0;
                return Math.max(0, (parseFloat(this.nextTier.min_amount) || 0) - amt);
            },

            get progressPercent() {
                if (!this.nextTier) return 100;
                const currentMin = this.matchedTier ? (parseFloat(this.matchedTier.min_amount) || 0) : 0;
                const nextMin = parseFloat(this.nextTier.min_amount) || 0;
                const amt = parseFloat(this.amount) || 0;
                if (nextMin <= currentMin) return 100;
                const percent = Math.min(100, Math.max(0, ((amt - currentMin) / (nextMin - currentMin)) * 100));
                return Math.round(percent);
            },

            get calculatedCredits() {
                const amt = parseFloat(this.amount) || 0;
                if (amt <= 0) return 0;
                const defaultRate = {{ (float) ($wallet ? $wallet->getEffectiveRate() : 1.00) }};
                const rate = this.matchedTier && this.matchedTier.cost_per_sms > 0 
                    ? parseFloat(this.matchedTier.cost_per_sms) 
                    : defaultRate;
                return Math.floor(amt / rate);
            },

            get nextTierBonusCredits() {
                if (!this.nextTier) return 0;
                const targetAmt = parseFloat(this.nextTier.min_amount) || 0;
                const defaultRate = {{ (float) ($wallet ? $wallet->getEffectiveRate() : 1.00) }};
                const rate = this.nextTier.cost_per_sms > 0 ? parseFloat(this.nextTier.cost_per_sms) : defaultRate;
                return Math.floor(targetAmt / rate);
            }
        };
    }
</script>
@endsection
