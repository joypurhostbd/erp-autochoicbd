@extends('layouts.super-admin')

@section('title', 'Partner Governance: ' . $partner->name)

@section('content')
<div class="p-6 space-y-6" x-data="{ statusModal: false, walletModal: false, creditModal: false, contractModal: false, tierModal: false }">
    <!-- Header & Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('superadmin.partners.index') }}" class="hover:underline">Reseller Partners</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-semibold">{{ $partner->name }}</span>
            </div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">{{ $partner->name }}</h1>
                @if($partner->status->value === 'active')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                @elseif($partner->status->value === 'suspended')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Suspended</span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 capitalize">{{ $partner->status->value }}</span>
                @endif
                @php
                    $badgeClasses = $partner->commercialTier?->badge_classes ?? 'bg-blue-50 text-blue-800 border-blue-200';
                    $tierDisplayName = $partner->commercialTier?->name 
                        ?? (is_object($partner->tier) && method_exists($partner->tier, 'label') 
                            ? $partner->tier->label() 
                            : (is_object($partner->tier) && isset($partner->tier->value) ? $partner->tier->value : (string) $partner->tier));
                @endphp
                <div class="inline-flex items-center gap-1.5">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[10px] font-bold border uppercase tracking-wider {{ $badgeClasses }}">
                        <i class="fas fa-award"></i>
                        <span>{{ $tierDisplayName }}</span>
                    </span>
                    <button type="button" @click="tierModal = true" class="text-[10px] font-bold text-blue-600 hover:text-blue-800 underline cursor-pointer" title="Change Commercial Tier">Change</button>
                </div>
            </div>
            <p class="text-xs text-slate-500 mt-1">Slug: <span class="font-mono text-slate-700">{{ $partner->slug }}</span> &bull; Contact: {{ $partner->contact_name }} ({{ $partner->contact_email }})</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            <button type="button" @click="tierModal = true" class="px-3 py-2 rounded-xl text-xs font-semibold bg-blue-600 hover:bg-blue-500 text-white transition-colors cursor-pointer shadow-2xs">
                <i class="fas fa-layer-group mr-1"></i> Change Tier
            </button>
            <button type="button" @click="walletModal = true" class="px-3 py-2 rounded-xl text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition-colors cursor-pointer shadow-2xs">
                <i class="fas fa-wallet mr-1"></i> Adjust Wallet
            </button>
            <button type="button" @click="contractModal = true" class="px-3 py-2 rounded-xl text-xs font-semibold bg-purple-600 hover:bg-purple-500 text-white transition-colors cursor-pointer shadow-2xs">
                <i class="fas fa-file-contract mr-1"></i> Edit Contract
            </button>
            <button type="button" @click="statusModal = true" class="px-3 py-2 rounded-xl text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-white transition-colors cursor-pointer shadow-2xs">
                <i class="fas fa-shield-halved mr-1"></i> Change Status
            </button>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Customer Stores</span>
            <div class="text-2xl font-black text-slate-900 mt-1">
                {{ $stores->total() }} <span class="text-xs font-normal text-slate-400">/ {{ $partner->max_tenants_quota }} max</span>
            </div>
            @php
                $storePct = $partner->max_tenants_quota > 0 ? min(100, round(($stores->total() / $partner->max_tenants_quota) * 100)) : 0;
            @endphp
            <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2 overflow-hidden">
                <div class="bg-blue-600 h-1.5 rounded-full" style="width: {{ $storePct }}%"></div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 block">Wallet Balance</span>
            <div class="text-2xl font-black text-emerald-700 mt-1">
                ৳{{ number_format((float) ($partner->billingAccount?->cached_balance ?? 0), 2) }}
            </div>
            <span class="text-[10px] text-slate-400 block mt-1">Available purchasing reserve</span>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Credit Limit</span>
                <button type="button" @click="creditModal = true" class="text-[10px] font-bold text-blue-600 hover:underline cursor-pointer">Edit</button>
            </div>
            <div class="text-2xl font-black text-slate-900 mt-1">
                ৳{{ number_format((float) ($partner->billingAccount?->credit_limit ?? 0), 2) }}
            </div>
            <span class="text-[10px] text-slate-400 block mt-1">Total Capacity: ৳{{ number_format((float) ($partner->billingAccount?->getAvailableBalance() ?? 0), 2) }}</span>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-purple-600 block">Wholesale Rate</span>
            <div class="text-2xl font-black text-purple-900 mt-1">
                ৳{{ number_format((float) ($partner->activeContract?->wholesale_price ?? 0), 2) }}
            </div>
            <span class="text-[10px] text-slate-400 block mt-1">Floor: ৳{{ number_format((float) ($partner->activeContract?->minimum_retail_price ?? 0), 2) }}</span>
        </div>
    </div>

    <!-- Fleet Telemetry & Financial Forecasting Widget -->
    @if(isset($telemetry))
        <div class="bg-slate-900 text-white border border-slate-800 rounded-2xl p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4 border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <i class="fas fa-chart-line text-indigo-400"></i>
                    <span class="font-bold text-xs uppercase tracking-wider text-slate-200">Fleet Telemetry &amp; Financial Runway</span>
                </div>
                <span class="text-[10px] text-slate-400 font-mono">
                    Cached {{ \Carbon\Carbon::parse($telemetry->cachedAt)->diffForHumans() }}
                </span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-4 text-xs">
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Monthly Wholesale</span>
                    <span class="text-base font-black text-amber-400">৳{{ number_format($telemetry->monthlyWholesaleCommitment, 2) }}</span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Daily Burn</span>
                    <span class="text-base font-black text-purple-400">৳{{ number_format($telemetry->dailyWholesaleBurnRate, 2) }}</span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Wallet Runway</span>
                    <span class="text-base font-black {{ $telemetry->projectedRunwayDays <= 7 ? 'text-rose-400' : ($telemetry->projectedRunwayDays <= 30 ? 'text-amber-400' : 'text-emerald-400') }}">
                        {{ $telemetry->projectedRunwayDays >= 999 ? '∞' : $telemetry->projectedRunwayDays }} Days
                    </span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Active Stores</span>
                    <span class="text-base font-black text-emerald-400">{{ $telemetry->activeStores }} / {{ $telemetry->totalStores }}</span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Expiring &le; 30d</span>
                    <span class="text-base font-black text-blue-400">{{ $telemetry->storesExpiringWithin30Days }}</span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">In Grace Period</span>
                    <span class="text-base font-black text-rose-400">{{ $telemetry->gracePeriodStores }}</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Active Wholesale Contract Card -->
    @if($partner->activeContract)
        <div class="bg-purple-50/70 border border-purple-200 rounded-2xl p-5 text-xs text-purple-950 shadow-2xs">
            <div class="flex items-center justify-between font-bold mb-3">
                <div class="flex items-center gap-2">
                    <i class="fas fa-file-contract text-purple-600"></i>
                    <span>Active Wholesale Contract (#{{ $partner->activeContract->contract_number }})</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-200 text-purple-800 uppercase">{{ $partner->activeContract->status->value }}</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div>
                    <span class="text-[10px] uppercase font-semibold text-purple-700 block">Wholesale Rate</span>
                    <span class="font-bold text-sm">৳{{ number_format((float) $partner->activeContract->wholesale_price, 2) }}</span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-semibold text-purple-700 block">Min Retail Floor</span>
                    <span class="font-bold text-sm">৳{{ number_format((float) $partner->activeContract->minimum_retail_price, 2) }}</span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-semibold text-purple-700 block">Max Retail Discount</span>
                    <span class="font-bold text-sm">{{ $partner->activeContract->maximum_retail_discount_percent }}%</span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-semibold text-purple-700 block">Licensed Modules</span>
                    <span class="font-bold text-sm">{{ count($partner->activeContract->allowed_modules ?? []) }} Modules</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Customer Stores Table -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="fas fa-store text-blue-500"></i> Customer Stores ({{ $stores->total() }})
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-5">Store ID</th>
                        <th class="py-3.5 px-4">Admin Contact</th>
                        <th class="py-3.5 px-4">Plan / Package</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Created Date</th>
                        <th class="py-3.5 px-5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($stores as $store)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-5 font-bold text-slate-900 font-mono text-sm">
                                {{ $store->id }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div>{{ $store->admin_name ?: 'N/A' }}</div>
                                <span class="text-[11px] text-slate-400">{{ $store->admin_email ?: $store->contact_email }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-800">
                                {{ $store->plan ?: 'Default' }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($store->is_suspended)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Suspended</span>
                                @elseif(!$store->is_active)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Inactive</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 text-[11px]">
                                {{ $store->created_at ? $store->created_at->format('M d, Y') : 'N/A' }}
                            </td>
                            <td class="py-3.5 px-5 text-right">
                                <a href="{{ route('superadmin.tenants.show', $store->id) }}" class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                                    View Store
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                <span class="text-xs font-semibold">No customer stores provisioned yet.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($stores->hasPages())
            <div class="p-3 border-t border-slate-100">
                {{ $stores->links() }}
            </div>
        @endif
    </div>

    <!-- Retail Packages & Staff Split Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Retail Packages -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 font-bold text-sm text-slate-900 flex items-center gap-2">
                <i class="fas fa-box-open text-purple-500"></i> Assembled Packages ({{ count($packages) }})
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($packages as $pkg)
                    <div class="p-3.5 flex items-center justify-between text-xs hover:bg-slate-50/80 transition-colors">
                        <div>
                            <span class="font-bold text-slate-900 block">{{ $pkg->name }}</span>
                            <span class="text-[11px] text-slate-400 font-mono">{{ $pkg->slug }} &bull; v{{ $pkg->version }}</span>
                        </div>
                        <div class="text-right">
                            <span class="font-bold text-slate-900">৳{{ number_format((float) $pkg->retail_price, 2) }}</span>
                            <span class="text-[10px] text-slate-400 block">/ {{ $pkg->billing_period }}</span>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-400">No packages assembled yet.</div>
                @endforelse
            </div>
        </div>

        <!-- Staff Members -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 font-bold text-sm text-slate-900 flex items-center gap-2">
                <i class="fas fa-users text-blue-500"></i> Staff Accounts ({{ count($staffMembers) }})
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($staffMembers as $staff)
                    <div class="p-3.5 flex items-center justify-between text-xs hover:bg-slate-50/80 transition-colors">
                        <div>
                            <span class="font-bold text-slate-900 block">{{ $staff->name }}</span>
                            <span class="text-[11px] text-slate-400">{{ $staff->email }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border bg-slate-50 text-slate-700">
                            {{ $staff->role->label() ?? $staff->role->value }}
                        </span>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-400">No staff members found.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Recent Wallet Ledger Transactions -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 font-bold text-sm text-slate-900 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fas fa-receipt text-emerald-500"></i> Recent Wholesale Wallet Transactions
            </div>
            <button type="button" @click="walletModal = true" class="text-xs font-semibold text-emerald-600 hover:underline cursor-pointer">
                + Manual Adjustment
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-5">Transaction #</th>
                        <th class="py-3 px-4">Type</th>
                        <th class="py-3 px-4">Direction</th>
                        <th class="py-3 px-4">Amount</th>
                        <th class="py-3 px-4">Balance After</th>
                        <th class="py-3 px-4">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-5 font-mono text-[11px] text-slate-700">{{ $tx->transaction_number }}</td>
                            <td class="py-3 px-4 capitalize">{{ str_replace('_', ' ', $tx->type->value ?? $tx->type) }}</td>
                            <td class="py-3 px-4">
                                @if(($tx->direction->value ?? $tx->direction) === 'credit')
                                    <span class="font-bold text-emerald-600">+ CREDIT</span>
                                @else
                                    <span class="font-bold text-rose-600">- DEBIT</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-900">৳{{ number_format((float) $tx->amount, 2) }}</td>
                            <td class="py-3 px-4 font-mono text-[11px]">৳{{ number_format((float) $tx->balance_after, 2) }}</td>
                            <td class="py-3 px-4 text-slate-400 text-[11px]">{{ $tx->created_at ? $tx->created_at->format('M d, Y H:i') : 'N/A' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400 text-xs">No transactions recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Audited Support Sessions & Kill-Switch -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 font-bold text-sm text-slate-900 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fas fa-headset text-amber-500"></i> Reseller Support Sessions Audit
            </div>
            <a href="{{ route('superadmin.partners.support-sessions') }}" class="text-xs text-blue-600 hover:underline">View All Platform Sessions &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-5">Session Token</th>
                        <th class="py-3 px-4">Agent</th>
                        <th class="py-3 px-4">Target Store</th>
                        <th class="py-3 px-4">Purpose</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-5 text-right">Kill Switch</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($supportSessions as $sess)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-5 font-mono text-[11px] text-slate-700">{{ substr($sess->session_token_id, 0, 16) }}...</td>
                            <td class="py-3 px-4">{{ $sess->partnerUser?->name ?: 'Staff ID: ' . $sess->partner_user_id }}</td>
                            <td class="py-3 px-4 font-mono text-slate-900">{{ $sess->tenant_id }}</td>
                            <td class="py-3 px-4 text-slate-500">{{ Str::limit($sess->purpose, 30) }}</td>
                            <td class="py-3 px-4">
                                @if($sess->status->value === 'active')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                                @elseif($sess->status->value === 'revoked')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Revoked</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 capitalize">{{ $sess->status->value }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-5 text-right">
                                @if($sess->status->value === 'active')
                                    <form method="POST" action="{{ route('superadmin.partners.support-sessions.revoke', $sess->session_token_id) }}" onsubmit="return confirm('Kill this support session immediately?');">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 transition-colors cursor-pointer">
                                            Revoke
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-slate-400">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400 text-xs">No support sessions recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Status Change Modal -->
    <div x-show="statusModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div @click.away="statusModal = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4 border border-slate-200">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900">Change Partner Status</h3>
                <button type="button" @click="statusModal = false" class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
            </div>
            <form method="POST" action="{{ route('superadmin.partners.status', $partner->id) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">New Lifecycle Status</label>
                    <select name="status" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2">
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}" {{ $partner->status->value === $st->value ? 'selected' : '' }}>{{ ucfirst($st->value) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Reason / Audit Note</label>
                    <textarea name="reason" rows="3" placeholder="Explain the rationale for status modification..." class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2"></textarea>
                </div>
                <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-[11px] text-amber-900">
                    <i class="fas fa-triangle-exclamation text-amber-600 mr-1"></i>
                    Suspending a partner automatically grants a <strong>14-day Partner Resolution Grace</strong> period to all their customer stores.
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="statusModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 cursor-pointer">Update Status</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Manual Wallet Adjustment Modal -->
    <div x-show="walletModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div @click.away="walletModal = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4 border border-slate-200">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900">Adjust Wholesale Wallet</h3>
                <button type="button" @click="walletModal = false" class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
            </div>
            <form method="POST" action="{{ route('superadmin.partners.wallet.adjust', $partner->id) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Adjustment Direction</label>
                    <select name="direction" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2">
                        <option value="credit">Credit (+) &mdash; Add Funds to Wallet</option>
                        <option value="debit">Debit (-) &mdash; Deduct Funds from Wallet</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Amount (৳)</label>
                    <input type="number" step="0.01" min="0.01" name="amount" required placeholder="1000.00" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Audit Rationale / Reason <span class="text-rose-500">*</span></label>
                    <input type="text" name="reason" required placeholder="e.g. Bank wire deposit verified by finance" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2">
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="walletModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 cursor-pointer">Apply Adjustment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Credit Limit Overdraft Modal -->
    <div x-show="creditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div @click.away="creditModal = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4 border border-slate-200">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900">Update Overdraft Credit Limit</h3>
                <button type="button" @click="creditModal = false" class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
            </div>
            <form method="POST" action="{{ route('superadmin.partners.wallet.credit-limit', $partner->id) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">New Credit Limit (৳)</label>
                    <input type="number" step="0.01" min="0" name="credit_limit" value="{{ (float) ($partner->billingAccount?->credit_limit ?? 0) }}" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2">
                    <p class="text-[11px] text-slate-400 mt-1">Allows partner wallet to absorb renewals into negative balance up to this limit.</p>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="creditModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-500 cursor-pointer">Save Limit</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Wholesale Contract Modal -->
    @if($partner->activeContract)
        <div x-show="contractModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div @click.away="contractModal = false" class="bg-white rounded-2xl shadow-xl max-w-lg w-full p-6 space-y-4 border border-slate-200 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">Edit Wholesale Contract Envelope</h3>
                    <button type="button" @click="contractModal = false" class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
                </div>
                <form method="POST" action="{{ route('superadmin.partners.contract', $partner->id) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Wholesale Price (৳)</label>
                            <input type="number" step="0.01" min="0" name="wholesale_price" value="{{ (float) $partner->activeContract->wholesale_price }}" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Min Retail Floor (৳)</label>
                            <input type="number" step="0.01" min="0" name="minimum_retail_price" value="{{ (float) $partner->activeContract->minimum_retail_price }}" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Max Discount (%)</label>
                            <input type="number" min="0" max="100" name="maximum_retail_discount_percent" value="{{ $partner->activeContract->maximum_retail_discount_percent }}" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Max Stores Quota</label>
                            <input type="number" min="1" name="max_tenants" value="{{ $partner->activeContract->max_tenants }}" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Billing Frequency</label>
                        <select name="billing_frequency" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2">
                            <option value="monthly" {{ $partner->activeContract->billing_frequency === 'monthly' ? 'selected' : '' }}>Monthly</option>
                            <option value="yearly" {{ $partner->activeContract->billing_frequency === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-2">Licensed Modules</label>
                        <div class="grid grid-cols-2 gap-2 max-h-36 overflow-y-auto p-2 border border-slate-200 rounded-xl bg-slate-50">
                            @php
                                $licensed = (array) ($partner->activeContract->allowed_modules ?? []);
                            @endphp
                            @foreach($modules as $mod)
                                <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                                    <input type="checkbox" name="allowed_modules[]" value="{{ $mod->slug }}" {{ in_array($mod->slug, $licensed, true) ? 'checked' : '' }} class="rounded text-purple-600 focus:ring-purple-500">
                                    <span class="capitalize">{{ $mod->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button type="button" @click="contractModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-purple-600 hover:bg-purple-500 cursor-pointer">Save Envelope</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Commercial Tier Update Modal -->
    <div x-show="tierModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div @click.away="tierModal = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4 border border-slate-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm font-bold">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900">Change Commercial Tier</h3>
                </div>
                <button type="button" @click="tierModal = false" class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('superadmin.partners.tier', $partner->id) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <!-- Current Tier Info -->
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 flex items-center justify-between">
                    <span class="text-xs text-slate-600 font-medium">Current Active Tier:</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $badgeClasses }}">
                        <i class="fas fa-award text-[10px]"></i>
                        {{ $tierDisplayName }}
                    </span>
                </div>

                <!-- Select New Tier -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Target Commercial Tier <span class="text-rose-500">*</span></label>
                    <select name="tier" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2.5 font-semibold text-slate-800">
                        @foreach($tiers as $t)
                            @php
                                $tSlug = is_object($t) ? ($t->slug ?? ($t->value ?? '')) : (string) $t;
                                $tName = is_object($t) ? ($t->name ?? (method_exists($t, 'label') ? $t->label() : ucfirst($tSlug))) : ucfirst($tSlug);
                                $tQuota = is_object($t) ? ($t->default_max_tenants_quota ?? 10) : 10;
                                $currentSlug = is_object($partner->tier) && isset($partner->tier->value) ? $partner->tier->value : (string) $partner->tier;
                            @endphp
                            <option value="{{ $tSlug }}" {{ $currentSlug === $tSlug ? 'selected' : '' }}>
                                {{ $tName }} (Default: {{ $tQuota }} stores)
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Upgrades or downgrades the partner's platform commercial standing.</p>
                </div>

                <!-- Max Store Quota Ceiling -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Max Customer Stores Quota</label>
                    <input type="number" min="1" max="100000" name="max_tenants_quota" value="{{ $partner->max_tenants_quota }}" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2">
                    <p class="text-[11px] text-slate-400 mt-1">Maximum allowed active customer retail stores under this tier.</p>
                </div>

                <!-- Audit Rationale -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Audit Rationale / Reason</label>
                    <textarea name="reason" rows="2" placeholder="e.g. Upgraded to Gold following volume commitment agreement..." class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="tierModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-500 cursor-pointer shadow-xs">Update Tier</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
