{{-- Wallets & Liquidity KPI Section --}}
@php
    $currency = $walletKpi['currency'] ?? 'BDT';
    $totalLiquid = $walletKpi['total_liquid_balance'] ?? 0;
    $totalCash = $walletKpi['total_cash_balance'] ?? 0;
    $totalBank = $walletKpi['total_bank_balance'] ?? 0;
    $totalMobile = $walletKpi['total_mobile_banking_balance'] ?? 0;
    $wallets = $walletKpi['wallets'] ?? collect();
@endphp

<div x-data="{ activeFilter: 'all', showBreakdown: true }" class="mb-8">
    {{-- KPI Top Summary Header & Cards (Solid Color Enterprise Design) --}}
    <div class="bg-slate-900 rounded-2xl p-6 shadow-sm text-white mb-6 border border-slate-800">
        <div>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b border-slate-800">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 rounded-xl bg-orange-600 flex items-center justify-center shadow-sm">
                        <i class="fas fa-wallet text-xl text-white"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-xl font-bold tracking-tight text-white">Wallet & Liquidity Overview</h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-950 text-emerald-300 border border-emerald-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse mr-1.5"></span> Live Balances
                            </span>
                        </div>
                        <p class="text-xs text-slate-400 mt-0.5">Real-time balances across all cash drawers, bank accounts & digital wallets</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" @click="showBreakdown = !showBreakdown" class="inline-flex items-center px-3 py-1.5 text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg border border-slate-700 transition-colors">
                        <i class="fas" :class="showBreakdown ? 'fa-compress-alt mr-1.5' : 'fa-expand-alt mr-1.5'"></i>
                        <span x-text="showBreakdown ? 'Hide Breakdown' : 'Show Breakdown'"></span>
                    </button>
                    <a href="{{ route('ledger-accounts.create') }}" class="inline-flex items-center px-3.5 py-1.5 text-xs font-semibold bg-orange-600 hover:bg-orange-700 text-white rounded-lg shadow-sm transition-colors">
                        <i class="fas fa-plus mr-1.5"></i> Add Wallet / Account
                    </a>
                </div>
            </div>

            {{-- 4 Metric Summary Cards (Solid Flat Style) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
                {{-- 1. Total Liquid Balance --}}
                <div class="bg-slate-800 rounded-xl p-4 border border-slate-700 shadow-sm relative overflow-hidden group hover:border-slate-600 transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-300 uppercase tracking-wider">Total Liquid Funds</span>
                        <div class="w-8 h-8 rounded-lg bg-indigo-900/60 text-indigo-400 border border-indigo-700/50 flex items-center justify-center">
                            <i class="fas fa-coins text-sm"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-extrabold text-white tracking-tight">
                            <span class="text-sm font-semibold text-indigo-400 mr-1">{{ $currency }}</span>{{ number_format($totalLiquid, 2) }}
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1 flex items-center">
                            <i class="fas fa-layer-group mr-1 text-[10px]"></i> {{ $walletKpi['wallets_count'] }} Active Accounts
                        </p>
                    </div>
                </div>

                {{-- 2. Cash in Hand --}}
                <div class="bg-slate-800 rounded-xl p-4 border border-slate-700 shadow-sm relative overflow-hidden group hover:border-slate-600 transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-300 uppercase tracking-wider">Cash in Hand</span>
                        <div class="w-8 h-8 rounded-lg bg-emerald-900/60 text-emerald-400 border border-emerald-700/50 flex items-center justify-center">
                            <i class="fas fa-money-bill-wave text-sm"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-extrabold text-white tracking-tight">
                            <span class="text-sm font-semibold text-emerald-400 mr-1">{{ $currency }}</span>{{ number_format($totalCash, 2) }}
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1 flex items-center">
                            <i class="fas fa-cash-register mr-1 text-[10px]"></i> Main & Petty Cash
                        </p>
                    </div>
                </div>

                {{-- 3. Bank Accounts --}}
                <div class="bg-slate-800 rounded-xl p-4 border border-slate-700 shadow-sm relative overflow-hidden group hover:border-slate-600 transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-300 uppercase tracking-wider">Bank Balance</span>
                        <div class="w-8 h-8 rounded-lg bg-blue-900/60 text-blue-400 border border-blue-700/50 flex items-center justify-center">
                            <i class="fas fa-university text-sm"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-extrabold text-white tracking-tight">
                            <span class="text-sm font-semibold text-blue-400 mr-1">{{ $currency }}</span>{{ number_format($totalBank, 2) }}
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1 flex items-center">
                            <i class="fas fa-building mr-1 text-[10px]"></i> Corporate & Savings Accounts
                        </p>
                    </div>
                </div>

                {{-- 4. Mobile Banking / Digital Wallets --}}
                <div class="bg-slate-800 rounded-xl p-4 border border-slate-700 shadow-sm relative overflow-hidden group hover:border-slate-600 transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-300 uppercase tracking-wider">Digital Wallets & MFS</span>
                        <div class="w-8 h-8 rounded-lg bg-purple-900/60 text-purple-400 border border-purple-700/50 flex items-center justify-center">
                            <i class="fas fa-mobile-alt text-sm"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-extrabold text-white tracking-tight">
                            <span class="text-sm font-semibold text-purple-400 mr-1">{{ $currency }}</span>{{ number_format($totalMobile, 2) }}
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1 flex items-center">
                            <i class="fas fa-qrcode mr-1 text-[10px]"></i> bKash, Nagad, Rocket, MFS
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Detailed Individual Wallet Cards Grid (Collapsible) --}}
    <div x-show="showBreakdown" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 transform -translate-y-2" x-transition:enter-end="opacity-100 transform translate-y-0" class="space-y-4">
        {{-- Filter Buttons Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-3.5 rounded-xl shadow-sm border border-gray-200">
            <div class="flex items-center gap-1.5 text-xs font-medium text-gray-600">
                <span class="font-semibold text-gray-800 mr-1"><i class="fas fa-filter text-orange-600 mr-1"></i> Filter Wallets:</span>
                <button type="button" @click="activeFilter = 'all'" :class="activeFilter === 'all' ? 'bg-slate-900 text-white font-semibold shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'" class="px-3 py-1.5 rounded-lg transition-colors">
                    All ({{ $walletKpi['wallets_count'] }})
                </button>
                <button type="button" @click="activeFilter = 'cash'" :class="activeFilter === 'cash' ? 'bg-emerald-600 text-white font-semibold shadow-sm' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200'" class="px-3 py-1.5 rounded-lg transition-colors">
                    <i class="fas fa-money-bill-wave mr-1"></i> Cash
                </button>
                <button type="button" @click="activeFilter = 'bank'" :class="activeFilter === 'bank' ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200'" class="px-3 py-1.5 rounded-lg transition-colors">
                    <i class="fas fa-university mr-1"></i> Bank
                </button>
                <button type="button" @click="activeFilter = 'mobile_banking'" :class="activeFilter === 'mobile_banking' ? 'bg-purple-600 text-white font-semibold shadow-sm' : 'bg-purple-50 text-purple-700 hover:bg-purple-100 border border-purple-200'" class="px-3 py-1.5 rounded-lg transition-colors">
                    <i class="fas fa-mobile-alt mr-1"></i> Mobile Banking
                </button>
            </div>

            <div class="flex items-center gap-3 text-xs text-gray-500">
                <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 mr-1.5"></span> In Funds ({{ $walletKpi['positive_wallets_count'] }})</span>
                <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-gray-400 mr-1.5"></span> Zero Balance ({{ $walletKpi['zero_wallets_count'] }})</span>
                @if($walletKpi['negative_wallets_count'] > 0)
                    <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-red-500 mr-1.5"></span> Overdrawn ({{ $walletKpi['negative_wallets_count'] }})</span>
                @endif
            </div>
        </div>

        {{-- Wallet Cards --}}
        @if($wallets->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @foreach($wallets as $wallet)
                    <div x-show="activeFilter === 'all' || activeFilter === '{{ $wallet['category'] }}'"
                         class="bg-white rounded-xl shadow-sm border border-gray-200 hover:shadow-md hover:border-gray-300 transition-all p-4.5 flex flex-col justify-between relative overflow-hidden group">
                        
                        {{-- Status strip indicator --}}
                        <div class="absolute top-0 left-0 right-0 h-1 
                            @if($wallet['status'] === 'positive') bg-emerald-500
                            @elseif($wallet['status'] === 'negative') bg-red-500
                            @else bg-gray-300 @endif"></div>

                        <div>
                            {{-- Card Top: Icon & Category Badge --}}
                            <div class="flex items-start justify-between gap-2 mb-2.5 mt-1">
                                <div class="flex items-center space-x-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0
                                        @if($wallet['category'] === 'cash') bg-emerald-50 text-emerald-700 border border-emerald-200
                                        @elseif($wallet['category'] === 'bank') bg-blue-50 text-blue-700 border border-blue-200
                                        @elseif($wallet['category'] === 'mobile_banking') bg-purple-50 text-purple-700 border border-purple-200
                                        @else bg-amber-50 text-amber-700 border border-amber-200 @endif">
                                        <i class="{{ $wallet['icon'] }} text-sm"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-bold text-gray-900 truncate group-hover:text-orange-600 transition-colors" title="{{ $wallet['name'] }}">
                                            {{ $wallet['name'] }}
                                        </h3>
                                        <span class="text-[11px] font-mono text-gray-500">{{ $wallet['code'] }}</span>
                                    </div>
                                </div>

                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold uppercase tracking-wider {{ $wallet['badge_bg'] }} border flex-shrink-0">
                                    {{ $wallet['category_label'] }}
                                </span>
                            </div>

                            {{-- Account Group Name --}}
                            <p class="text-[11px] text-gray-500 mb-3 flex items-center">
                                <i class="fas fa-folder text-gray-400 mr-1 text-[10px]"></i>
                                <span class="truncate">{{ $wallet['account_group_name'] }}</span>
                            </p>

                            {{-- Balance Section --}}
                            <div class="bg-slate-50 rounded-lg p-3 border border-slate-100 mb-3">
                                <span class="text-[10px] font-medium text-gray-500 uppercase tracking-wider block mb-0.5">Current Balance</span>
                                <div class="flex items-baseline justify-between">
                                    <div class="text-lg font-black tracking-tight
                                        @if($wallet['status'] === 'positive') text-gray-900
                                        @elseif($wallet['status'] === 'negative') text-red-600
                                        @else text-gray-600 @endif">
                                        <span class="text-xs font-semibold text-gray-500 mr-0.5">{{ $currency }}</span>{{ $wallet['formatted_balance'] }}
                                    </div>
                                    
                                    @if($wallet['status'] === 'positive')
                                        <span class="text-[11px] font-semibold text-emerald-600 flex items-center">
                                            <i class="fas fa-check-circle mr-1"></i> Available
                                        </span>
                                    @elseif($wallet['status'] === 'negative')
                                        <span class="text-[11px] font-semibold text-red-600 flex items-center">
                                            <i class="fas fa-exclamation-triangle mr-1"></i> Overdrawn
                                        </span>
                                    @else
                                        <span class="text-[11px] font-medium text-gray-400 flex items-center">
                                            <i class="fas fa-minus-circle mr-1"></i> Nil
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Card Footer Action Link --}}
                        <div class="pt-2 border-t border-gray-100 flex items-center justify-between">
                            <span class="text-[11px] text-gray-400">
                                @if($wallet['is_system'])
                                    <i class="fas fa-shield-alt text-purple-500 mr-0.5"></i> System
                                @else
                                    <i class="fas fa-user-tag text-gray-400 mr-0.5"></i> Custom
                                @endif
                            </span>
                            <a href="{{ $wallet['statement_url'] }}" class="inline-flex items-center text-xs font-semibold text-orange-600 hover:text-orange-700 group-hover:underline">
                                View Statement <i class="fas fa-arrow-right ml-1 text-[10px]"></i>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-white rounded-xl p-8 text-center border border-gray-200 shadow-sm">
                <div class="w-12 h-12 rounded-full bg-orange-100 text-orange-600 mx-auto flex items-center justify-center mb-3">
                    <i class="fas fa-wallet text-xl"></i>
                </div>
                <h4 class="text-base font-semibold text-gray-900">No Liquid Wallet Accounts Found</h4>
                <p class="text-sm text-gray-500 max-w-md mx-auto mt-1 mb-4">Create your primary cash drawers, bank accounts, or mobile wallets (bKash/Nagad) to track liquid balances in real time.</p>
                <a href="{{ route('ledger-accounts.create') }}" class="inline-flex items-center px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors">
                    <i class="fas fa-plus mr-1.5"></i> Create First Wallet Account
                </a>
            </div>
        @endif
    </div>
</div>
