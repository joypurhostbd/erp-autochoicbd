@extends('layouts.super-admin')

@section('title', 'Reseller Partners Governance')

@section('content')
<div class="p-6 space-y-6">
    <!-- Header & Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Reseller Partners Governance</h1>
            <p class="text-xs text-slate-500 mt-1">Platform control plane for managing SaaS resellers, wholesale contracts, and credit limits.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('superadmin.partner-tiers.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition-colors shadow-2xs">
                <i class="fas fa-layer-group text-purple-500"></i>
                <span>Commercial Tiers</span>
            </a>
            <a href="{{ route('superadmin.partners.support-sessions') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-800 text-white hover:bg-slate-700 transition-colors shadow-2xs">
                <i class="fas fa-headset text-amber-400"></i>
                <span>Support Sessions Audit</span>
            </a>
            <a href="{{ route('superadmin.partners.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold text-white bg-orange-600 hover:bg-orange-500 active:bg-orange-700 transition-all shadow-xs">
                <i class="fas fa-plus-circle"></i>
                <span>Onboard Reseller Partner</span>
            </a>
        </div>
    </div>

    <!-- Executive KPI Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Partners</div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['totalPartners']) }}</div>
            <span class="text-[10px] text-slate-500">Commercial organizations</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Active Partners</div>
            <div class="text-2xl font-black text-emerald-700 mt-1">{{ number_format($stats['activePartners']) }}</div>
            <span class="text-[10px] text-slate-500">In good standing</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-rose-500">Suspended</div>
            <div class="text-2xl font-black text-rose-600 mt-1">{{ number_format($stats['suspendedPartners']) }}</div>
            <span class="text-[10px] text-slate-500">In grace or frozen</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-blue-600">Reseller Stores</div>
            <div class="text-2xl font-black text-blue-900 mt-1">{{ number_format($stats['totalResellerStores']) }}</div>
            <span class="text-[10px] text-slate-500">End-customer instances</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-purple-600">Total Wallet Float</div>
            <div class="text-2xl font-black text-purple-900 mt-1">৳{{ number_format($stats['totalWalletFloat'], 2) }}</div>
            <span class="text-[10px] text-slate-500">Prepaid balance reserve</span>
        </div>
    </div>

    <!-- Filter Bar Card -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
        <form method="GET" action="{{ route('superadmin.partners.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search partner name, email, slug..."
                       class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-orange-500 focus:outline-hidden">
            </div>
            <div>
                <select name="status" class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-orange-500 focus:outline-hidden">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}" {{ request('status') === $status->value ? 'selected' : '' }}>{{ ucfirst($status->value) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="tier" class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-orange-500 focus:outline-hidden">
                    <option value="">All Tiers</option>
                    @foreach($tiers as $tier)
                        @php
                            $tierVal = is_object($tier) ? ($tier->slug ?? ($tier->value ?? '')) : (string) $tier;
                            $tierName = is_object($tier) ? ($tier->name ?? (method_exists($tier, 'label') ? $tier->label() : ucfirst($tierVal))) : ucfirst($tierVal);
                        @endphp
                        <option value="{{ $tierVal }}" {{ request('tier') === $tierVal ? 'selected' : '' }}>{{ $tierName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 transition-colors">Filter</button>
                @if(request()->hasAny(['search', 'status', 'tier']))
                    <a href="{{ route('superadmin.partners.index') }}" class="px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Partners Table Card -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-5">Partner Organization</th>
                        <th class="py-3.5 px-4">Tier & Quota</th>
                        <th class="py-3.5 px-4">Customer Stores</th>
                        <th class="py-3.5 px-4">Prepaid Wallet</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($partners as $partner)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-orange-100 text-orange-700 flex items-center justify-center font-black text-sm">
                                        {{ strtoupper(substr($partner->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('superadmin.partners.show', $partner->id) }}" class="font-bold text-slate-900 text-sm hover:text-orange-600 transition-colors block">
                                            {{ $partner->name }}
                                        </a>
                                        <div class="flex items-center gap-2 text-[11px] text-slate-400">
                                            <span class="font-mono">{{ $partner->slug }}</span>
                                            <span>&bull;</span>
                                            <span>{{ $partner->contact_email }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="space-y-1">
                                    @php
                                        $badgeClasses = $partner->commercialTier?->badge_classes ?? 'bg-slate-100 text-slate-700 border-slate-200';
                                        $tierDisplayName = $partner->commercialTier?->name 
                                            ?? (is_object($partner->tier) && method_exists($partner->tier, 'label') 
                                                ? $partner->tier->label() 
                                                : (is_object($partner->tier) && isset($partner->tier->value) ? $partner->tier->value : (string) $partner->tier));
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border uppercase tracking-wider {{ $badgeClasses }}">
                                        {{ $tierDisplayName }}
                                    </span>
                                    <div class="text-[11px] text-slate-500">Max Quota: <strong class="text-slate-800">{{ $partner->max_tenants_quota }}</strong></div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="space-y-1">
                                    <div class="font-bold text-slate-900 text-sm">
                                        {{ $partner->tenants_count }} <span class="text-xs font-normal text-slate-400">/ {{ $partner->max_tenants_quota }} stores</span>
                                    </div>
                                    @php
                                        $percent = $partner->max_tenants_quota > 0 ? min(100, round(($partner->tenants_count / $partner->max_tenants_quota) * 100)) : 0;
                                    @endphp
                                    <div class="w-24 bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                        <div class="bg-blue-600 h-1.5 rounded-full" style="width: {{ $percent }}%"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="space-y-0.5">
                                    <div class="font-bold text-slate-900 text-sm">
                                        ৳{{ number_format((float) ($partner->billingAccount?->cached_balance ?? 0), 2) }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">
                                        Limit: ৳{{ number_format((float) ($partner->billingAccount?->credit_limit ?? 0), 2) }}
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($partner->status->value === 'active')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> Active
                                    </span>
                                @elseif($partner->status->value === 'suspended')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span> Suspended
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 capitalize">
                                        {{ $partner->status->value }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-right">
                                <a href="{{ route('superadmin.partners.show', $partner->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                                    <span>Manage</span>
                                    <i class="fas fa-chevron-right text-[10px]"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i class="fas fa-building text-3xl mb-3 block text-slate-300"></i>
                                <span class="text-sm font-semibold">No reseller partners found.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($partners->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $partners->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
