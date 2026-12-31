@extends('partner::layouts.partner')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <!-- Partner Organization Header -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">{{ $partner->name }}</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200 uppercase tracking-wider">
                    {{ $partner->tier->value ?? 'Standard' }} Tier
                </span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase tracking-wider">
                    {{ $partner->status->value ?? 'Active' }}
                </span>
            </div>
            <p class="text-xs text-slate-500">
                Partner ID: <code class="font-mono text-slate-700 font-bold">{{ $partner->id }}</code> &bull; 
                Contact: <span class="font-medium text-slate-700">{{ $partner->contact_email }}</span>
            </p>
        </div>

        <!-- Quick Action Buttons -->
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('partner.tenants.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white shadow-xs hover:brightness-110 active:brightness-95 transition-all" style="background-color: var(--partner-primary)">
                <i class="fas fa-plus-circle"></i>
                <span>Provision New Store</span>
            </a>
            <a href="{{ route('partner.packages.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shadow-2xs transition-colors">
                <i class="fas fa-box-archive text-purple-600"></i>
                <span>Create Package</span>
            </a>
            <a href="{{ route('partner.wallet.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shadow-2xs transition-colors">
                <i class="fas fa-wallet text-amber-500"></i>
                <span>Top-up Wallet</span>
            </a>
        </div>
    </div>

    <!-- Metrics Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Active Stores Card -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Active Stores</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm font-bold">
                    <i class="fas fa-store"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-slate-900">{{ $stats['activeStores'] }}</span>
                <span class="text-xs text-slate-400 font-medium">/ {{ $stats['totalStores'] }} total</span>
            </div>
            <div class="mt-2 text-xs text-slate-500 flex items-center gap-1">
                <span class="font-bold text-slate-700">{{ $stats['quotaRemaining'] }}</span> stores remaining in quota ({{ $stats['maxQuota'] }} max)
            </div>
        </div>

        <!-- Prepaid Wallet Balance Card -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Prepaid Balance</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm font-bold">
                    <i class="fas fa-coins"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-1">
                <span class="text-xs font-bold text-slate-400">৳</span>
                <span class="text-3xl font-black text-slate-900">{{ number_format($stats['cachedBalance'], 2) }}</span>
            </div>
            <div class="mt-2 text-xs text-slate-500">
                Purchasing Power: <span class="font-bold text-emerald-600">৳{{ number_format($stats['purchasingPower'], 2) }}</span>
            </div>
        </div>

        <!-- Retail Packages Card -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Active Packages</span>
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm font-bold">
                    <i class="fas fa-layer-group"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-slate-900">{{ $stats['packagesCount'] }}</span>
                <span class="text-xs text-slate-400 font-medium">packages assembled</span>
            </div>
            <div class="mt-2 text-xs text-slate-500">
                <a href="{{ route('partner.packages.index') }}" class="text-blue-600 hover:underline font-semibold">View catalog &rarr;</a>
            </div>
        </div>

        <!-- Wholesale Contract Card -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Wholesale Contract</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm font-bold">
                    <i class="fas fa-file-contract"></i>
                </div>
            </div>
            <div class="mt-3">
                <span class="text-lg font-black text-slate-900 block truncate">
                    {{ $activeContract?->contract_number ?? 'No Active Contract' }}
                </span>
                <div class="mt-1 text-xs text-slate-500">
                    Wholesale Rate: <span class="font-bold text-slate-700">৳{{ number_format((float) ($activeContract?->wholesale_price ?? 0), 2) }}</span> / store
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Stores & Transactions Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Stores Table -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden flex flex-col">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fas fa-store text-slate-400 text-xs"></i>
                    <h2 class="text-sm font-bold text-slate-900">Recent Customer Stores</h2>
                </div>
                <a href="{{ route('partner.tenants.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">View All &rarr;</a>
            </div>
            <div class="flex-1 overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-4">Store / Domain</th>
                            <th class="py-3 px-4">Package</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentStores as $tenant)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900">{{ $tenant->id }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">{{ $tenant->domains->first()->domain ?? 'No Domain' }}</div>
                                </td>
                                <td class="py-3 px-4 font-medium">{{ $tenant->partnerPackage?->name ?? $tenant->plan ?? 'Standard' }}</td>
                                <td class="py-3 px-4">
                                    @if($tenant->is_suspended)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Suspended</span>
                                    @elseif($tenant->is_active)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Inactive</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('partner.tenants.show', $tenant->id) }}" class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                                        Manage
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-400">
                                    <i class="fas fa-store-slash text-2xl mb-2 block"></i>
                                    No customer stores provisioned yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Wallet Ledger Table -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden flex flex-col">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fas fa-wallet text-slate-400 text-xs"></i>
                    <h2 class="text-sm font-bold text-slate-900">Recent Wallet Ledger Activity</h2>
                </div>
                <a href="{{ route('partner.wallet.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">View Ledger &rarr;</a>
            </div>
            <div class="flex-1 overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-4">Transaction / Type</th>
                            <th class="py-3 px-4">Amount</th>
                            <th class="py-3 px-4">Balance After</th>
                            <th class="py-3 px-4 text-right">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentTransactions as $tx)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900 font-mono text-[11px]">{{ $tx->transaction_number }}</div>
                                    <div class="text-[11px] text-slate-400 capitalize">{{ str_replace('_', ' ', $tx->type->value ?? $tx->type) }}</div>
                                </td>
                                <td class="py-3 px-4 font-bold {{ ($tx->direction->value ?? $tx->direction) === 'credit' ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ ($tx->direction->value ?? $tx->direction) === 'credit' ? '+' : '-' }}৳{{ number_format($tx->amount, 2) }}
                                </td>
                                <td class="py-3 px-4 font-mono font-medium text-slate-700">৳{{ number_format($tx->balance_after, 2) }}</td>
                                <td class="py-3 px-4 text-right text-slate-400 text-[11px]">{{ $tx->created_at->format('M d, H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-400">
                                    <i class="fas fa-receipt text-2xl mb-2 block"></i>
                                    No transactions recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
