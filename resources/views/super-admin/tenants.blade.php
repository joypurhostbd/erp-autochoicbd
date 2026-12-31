@extends('layouts.super-admin')

@section('title', 'Tenants')
@section('subtitle', 'Manage all registered tenant accounts and database instances')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#111827] tracking-tight">Multi-Tenant Management</h1>
            <p class="text-xs text-[#667085] mt-0.5">Control tenant provisioning, master access, database instances, and resource quotas</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('super-admin.tenants.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-semibold transition-colors shadow-sm">
                <i class="fas fa-plus-circle"></i>
                <span>Create Tenant</span>
            </a>
        </div>
    </div>

    <!-- Quick Telemetry Strip -->
    <div class="flex flex-wrap items-center justify-between gap-3 p-3 bg-white rounded-xl border border-[#E9EEF5] shadow-soft">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('super-admin.tenants.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F97316] hover:bg-[#EA580C] text-white font-semibold transition shadow-sm">
                <i class="fas fa-plus-circle text-xs"></i>
                <span>Provision New Store</span>
            </a>
            <form action="{{ route('super-admin.tenants.refresh-stats') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#EFF8FF] hover:bg-[#D1E9FF] text-[#175CD3] font-semibold transition">
                    <i class="fas fa-sync-alt text-xs"></i>
                    <span>Refresh Telemetry</span>
                </button>
            </form>
            <a href="{{ route('super-admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F5F3FF] hover:bg-[#EDE9FE] text-[#6D28D9] font-semibold transition">
                <i class="fas fa-chart-line text-xs"></i>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('super-admin.invoices.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#ECFEFF] hover:bg-[#CFFAFE] text-[#0E7490] font-semibold transition">
                <i class="fas fa-file-invoice text-xs"></i>
                <span>Invoices</span>
            </a>
        </div>
    </div>

    <!-- Summary Statistics Cards (4 Soft Cards, No Box-in-Box) -->
    @if(isset($summaryStats))
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
        <!-- 1. Total Tenants — Blue Accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft hover:border-[#B2DDFF] transition flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#3B82F6] rounded-t-2xl"></div>
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Total Registered</span>
                <span class="w-8 h-8 rounded-lg bg-[#EFF8FF] text-[#175CD3] flex items-center justify-center">
                    <i class="fas fa-store text-xs"></i>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-bold text-[#111827] font-mono tracking-tight">{{ $summaryStats['total'] }}</span>
                    <span class="text-xs text-[#475467]">stores</span>
                </div>
                <div class="mt-2 pt-2 border-t border-[#E9EEF5] flex items-center justify-between text-xs">
                    <span class="text-[#027A48] font-semibold flex items-center gap-1">
                        <i class="fas fa-check-circle text-[11px]"></i>{{ $summaryStats['active'] ?? 0 }} Active
                    </span>
                    @if(!empty($summaryStats['dedicated']))
                    <span class="text-[#4338CA] font-semibold flex items-center gap-1" title="Dedicated VPS Tenants (Protected from auto-update)">
                        <i class="fas fa-server text-[10px]"></i>{{ $summaryStats['dedicated'] }} Dedicated
                    </span>
                    @else
                    <span class="text-[#175CD3] font-semibold font-mono">100% Total</span>
                    @endif
                </div>
            </div>
        </div>
        
        <!-- 2. Active Deployments — Green Accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft hover:border-[#A6F4C5] transition flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#10B981] rounded-t-2xl"></div>
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Active Deployments</span>
                <span class="w-8 h-8 rounded-lg bg-[#ECFDF3] text-[#027A48] flex items-center justify-center">
                    <i class="fas fa-check-double text-xs"></i>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-bold text-[#027A48] font-mono tracking-tight">{{ $summaryStats['active'] ?? 0 }}</span>
                    <span class="text-xs text-[#475467]">stores</span>
                </div>
                <div class="mt-2 pt-2 border-t border-[#E9EEF5] flex items-center justify-between text-xs">
                    <span class="text-[#027A48] font-semibold">
                        {{ $summaryStats['total'] > 0 ? number_format(($summaryStats['active'] / $summaryStats['total']) * 100, 1) : 0 }}% operational
                    </span>
                    <span class="inline-flex items-center gap-1 text-[#027A48] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#10B981] animate-pulse"></span>Online
                    </span>
                </div>
            </div>
        </div>
        
        <!-- 3. Lifetime Volume — Purple Accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft hover:border-[#DDD6FE] transition flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#8B5CF6] rounded-t-2xl"></div>
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Lifetime Volume</span>
                <span class="w-8 h-8 rounded-lg bg-[#F5F3FF] text-[#6D28D9] flex items-center justify-center">
                    <i class="fas fa-money-bill-wave text-xs"></i>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl sm:text-3xl font-bold text-[#111827] font-mono tracking-tight">{{ number_format($summaryStats['total_revenue'] ?? 0, 2) }}</span>
                    <span class="text-xs font-semibold text-[#475467]">BDT</span>
                </div>
                <div class="mt-2 pt-2 border-t border-[#E9EEF5] flex items-center justify-between text-xs">
                    <span class="text-[#475467]">Aggregated sales</span>
                    <span class="text-[#6D28D9] font-semibold font-mono">Revenue</span>
                </div>
            </div>
        </div>
        
        <!-- 4. Platform Orders — Cyan Accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft hover:border-[#A5F3FC] transition flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#06B6D4] rounded-t-2xl"></div>
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Platform Orders</span>
                <span class="w-8 h-8 rounded-lg bg-[#ECFEFF] text-[#0E7490] flex items-center justify-center">
                    <i class="fas fa-shopping-cart text-xs"></i>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-bold text-[#111827] font-mono tracking-tight">{{ number_format($summaryStats['total_orders'] ?? 0) }}</span>
                    <span class="text-xs text-[#475467]">orders</span>
                </div>
                <div class="mt-2 pt-2 border-t border-[#E9EEF5] flex items-center justify-between text-xs">
                    <span class="text-[#475467]">System-wide sales</span>
                    <span class="text-[#0E7490] font-semibold font-mono">POS & Web</span>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Search & Filter Card -->
    <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft">
        <form method="GET" action="{{ route('super-admin.tenants') }}" class="space-y-3">
            <div class="flex items-center justify-between pb-2 border-b border-[#E9EEF5]">
                <div class="flex items-center gap-2">
                    <i class="fas fa-filter text-[#F97316] text-xs"></i>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#111827]">Filter & Query Stores</h3>
                </div>
                @if(request()->anyFilled(['search', 'plan', 'status', 'user_id', 'server_type', 'multi_store_only', 'date_from', 'date_to']))
                <a href="{{ route('super-admin.tenants') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#B42318] hover:underline">
                    <i class="fas fa-times"></i>
                    <span>Reset Filters</span>
                </a>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-6 items-end">
                <div>
                    <label for="search" class="block text-xs font-semibold text-[#344054] mb-1">Search Identifier / Owner / Domain</label>
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-[#98A2B3] text-xs"></i>
                        <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Tenant ID, Owner, Domain..."
                            class="block w-full pl-8 rounded-lg border border-[#D0D5DD] text-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316]">
                    </div>
                </div>

                <div>
                    <label for="user_id" class="block text-xs font-semibold text-[#344054] mb-1">Owner / Customer Account</label>
                    <select name="user_id" id="user_id" class="block w-full rounded-lg border border-[#D0D5DD] text-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316]">
                        <option value="">All Owner Accounts</option>
                        @foreach($tenantOwners ?? [] as $owner)
                            <option value="{{ $owner->id }}" {{ request('user_id') == $owner->id ? 'selected' : '' }}>
                                {{ $owner->name }} ({{ $owner->email }}) — {{ $owner->owned_stores_count }} Store(s)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="server_type" class="block text-xs font-semibold text-[#344054] mb-1">Architecture</label>
                    <select name="server_type" id="server_type" class="block w-full rounded-lg border border-[#D0D5DD] text-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316]">
                        <option value="">All Architectures</option>
                        <option value="cluster" {{ request('server_type') == 'cluster' ? 'selected' : '' }}>Shared Cluster</option>
                        <option value="dedicated" {{ request('server_type') == 'dedicated' ? 'selected' : '' }}>Dedicated VPS (VIP)</option>
                    </select>
                </div>

                <div>
                    <label for="plan" class="block text-xs font-semibold text-[#344054] mb-1">Subscription Plan</label>
                    <select name="plan" id="plan" class="block w-full rounded-lg border border-[#D0D5DD] text-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316]">
                        <option value="">All Subscription Plans</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan }}" {{ request('plan') == $plan ? 'selected' : '' }}>
                                {{ ucfirst($plan) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-xs font-semibold text-[#344054] mb-1">Operational Status</label>
                    <select name="status" id="status" class="block w-full rounded-lg border border-[#D0D5DD] text-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316]">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active Stores</option>
                        <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="trial" {{ request('status') == 'trial' ? 'selected' : '' }}>Active Trial</option>
                        <option value="expired" {{ request('status') == 'expired' ? 'selected' : '' }}>Expired</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#F97316] hover:bg-[#EA580C] text-white rounded-lg text-xs font-semibold transition-colors shadow-sm">
                        <i class="fas fa-search text-[11px]"></i>
                        <span>Apply Query</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Tenants Data Table Card -->
    <div class="bg-white rounded-2xl border border-[#E9EEF5] shadow-soft overflow-hidden relative">
        <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#F97316]"></div>
        <div class="p-5 border-b border-[#E9EEF5] flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-[#111827]">Tenant Store Instances</h2>
                <p class="text-xs text-[#475467]">
                    Showing <strong class="text-[#111827]">{{ $tenants->count() }}</strong> of <strong class="text-[#111827]">{{ $tenants->total() }}</strong> stores registered
                </p>
            </div>
            <span class="px-2.5 py-1 bg-[#EFF8FF] rounded-lg text-xs font-semibold text-[#175CD3] font-mono">
                Prefix: {{ $dbPrefix ?? 'tenant' }}[id]
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#475467]">
                <thead class="bg-[#F0F5FF] text-[#344054] uppercase font-semibold text-[11px] border-b border-[#E9EEF5]">
                    <tr>
                        <th class="py-3 px-5">Store ID</th>
                        <th class="py-3 px-5">Domain Host</th>
                        <th class="py-3 px-5">Owner Account</th>
                        <th class="py-3 px-5">Plan</th>
                        <th class="py-3 px-5">Status</th>
                        <th class="py-3 px-5">Billing</th>
                        <th class="py-3 px-5 text-right">Users</th>
                        <th class="py-3 px-5 text-right">Products</th>
                        <th class="py-3 px-5 text-right">Revenue</th>
                        <th class="py-3 px-5">Created</th>
                        <th class="py-3 px-5 text-center min-w-[280px]">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E9EEF5]">
                    @forelse($tenants as $tenant)
                    @php
                        $stats = $tenant->usage_stats ?? [];
                    @endphp
                    <tr class="hover:bg-[#FFF8F3] transition-colors">
                        <!-- Tenant ID -->
                        <td class="py-3 px-5 whitespace-nowrap">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-md bg-[#0F172A] text-[#F97316] font-bold flex items-center justify-center text-xs">
                                    {{ strtoupper(substr($tenant->id, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <a href="{{ route('super-admin.tenants.show', $tenant->id) }}" class="font-bold text-[#111827] hover:text-[#F97316] font-mono block">
                                            {{ $tenant->id }}
                                        </a>
                                        @if($tenant->use_dedicated_server)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80" title="Dedicated Isolated VPS — Manual deploy only (Protected)">
                                                <i class="fas fa-server text-[8px] text-indigo-600"></i>
                                                <span>VPS</span>
                                            </span>
                                        @endif
                                    </div>
                                    @if($tenant->use_dedicated_server)
                                        <div class="flex items-center gap-1 mt-0.5 text-[10px] text-slate-500 font-mono" title="Dedicated Git Branch: {{ $tenant->git_branch ?: 'enterprise/' . $tenant->id }}">
                                            <i class="fas fa-code-branch text-[9px] text-purple-600"></i>
                                            <span>{{ \Illuminate\Support\Str::limit($tenant->git_branch ?: 'enterprise/' . $tenant->id, 16) }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <!-- Domain Host -->
                        <td class="py-3 px-5 whitespace-nowrap">
                            @if($tenant->domains->first())
                                @php
                                    $domain = $tenant->domains->first()->domain;
                                    $host = request()->getHost();
                                    if (\Illuminate\Support\Str::contains($host, ['localhost', '127.0.0.1'])) {
                                        $url = 'http://' . $domain . ':8000';
                                    } else {
                                        $cleanDomain = (str_starts_with($domain, 'http://') || str_starts_with($domain, 'https://'))
                                            ? $domain
                                            : request()->getScheme() . '://' . $domain;
                                        $url = $cleanDomain;
                                    }
                                @endphp
                                <a href="{{ $url }}" target="_blank" class="inline-flex items-center gap-1 font-mono font-medium text-[#175CD3] hover:underline">
                                    <span>{{ $domain }}</span>
                                    <i class="fas fa-external-link-alt text-[10px]"></i>
                                </a>
                            @else
                                <span class="text-[#98A2B3]">-</span>
                            @endif
                        </td>

                        <!-- Owner Account -->
                        <td class="py-3 px-5 whitespace-nowrap">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-[#111827] text-xs">
                                        {{ $tenant->owner->name ?? ($tenant->admin_name ?? 'N/A') }}
                                    </span>
                                    @if(($tenant->owner_stores_count ?? 1) > 1)
                                        <a href="{{ route('super-admin.tenants', ['user_id' => $tenant->user_id]) }}" 
                                           class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded text-[10px] font-bold bg-purple-100 text-purple-700 hover:bg-purple-200 transition" 
                                           title="View all {{ $tenant->owner_stores_count }} stores owned by this user">
                                            <i class="fas fa-layer-group text-[9px]"></i>
                                            {{ $tenant->owner_stores_count }} Stores
                                        </a>
                                    @endif
                                </div>
                                <p class="text-[11px] font-mono text-[#667085]">
                                    {{ $tenant->owner->email ?? ($tenant->admin_email ?? ($tenant->contact_email ?? '-')) }}
                                </p>
                            </div>
                        </td>

                        <!-- Plan -->
                        <td class="py-3 px-5 whitespace-nowrap">
                            @if($tenant->plan !== null && $tenant->plan !== '')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-[#F4F3FF] text-[#5925DC] uppercase">
                                    {{ $tenant->plan }}
                                </span>
                            @else
                                <span class="text-[#98A2B3]">-</span>
                            @endif
                            @if($tenant->use_dedicated_server)
                                <div class="mt-1 flex items-center gap-1 text-[9px] text-slate-500 font-sans" title="Protected: Zero auto-update. Manual deploy only.">
                                    <i class="fas fa-shield-alt text-emerald-600"></i>
                                    <span>Manual Only</span>
                                </div>
                            @endif
                        </td>

                        <!-- Status -->
                        <td class="py-3 px-5 whitespace-nowrap">
                            @if($tenant->is_suspended)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#FEF3F2] text-[#B42318]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#EF4444]"></span>Suspended
                                </span>
                            @elseif($tenant->is_expired ?? false)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#FFFAEB] text-[#B54708]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#F59E0B]"></span>Expired
                                </span>
                            @elseif($tenant->is_active)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#ECFDF3] text-[#027A48]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#10B981] animate-pulse"></span>Active
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#F2F4F7] text-[#475467]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#98A2B3]"></span>Inactive
                                </span>
                            @endif
                        </td>

                        <!-- Billing / Invoice -->
                        <td class="py-3 px-5 whitespace-nowrap">
                            @php
                                $invoice = $tenant->invoice_info ?? null;
                            @endphp
                            @if($invoice)
                                <div class="space-y-0.5">
                                    @if($invoice->status === 'paid')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-[#ECFDF3] text-[#027A48]">Paid</span>
                                    @elseif($invoice->status === 'pending')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-[#FFFAEB] text-[#B54708]">Pending</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-[#F2F4F7] text-[#475467]">{{ ucfirst($invoice->status) }}</span>
                                    @endif
                                    <a href="{{ route('super-admin.invoices.show', $invoice->id) }}" class="text-[11px] text-[#175CD3] hover:underline font-mono block">
                                        {{ $invoice->invoice_number }}
                                    </a>
                                </div>
                            @else
                                <span class="text-[#98A2B3] text-xs">-</span>
                            @endif
                        </td>

                        <!-- Users -->
                        <td class="py-3 px-5 whitespace-nowrap text-right font-mono font-semibold text-[#111827]">
                            {{ $stats['users'] ?? 0 }}
                        </td>

                        <!-- Products -->
                        <td class="py-3 px-5 whitespace-nowrap text-right font-mono font-semibold text-[#111827]">
                            {{ $stats['products'] ?? 0 }}
                        </td>

                        <!-- Revenue -->
                        <td class="py-3 px-5 whitespace-nowrap text-right font-mono font-bold text-[#111827]">
                            {{ number_format($stats['total_revenue'] ?? 0, 2) }} <span class="text-[10px] text-[#027A48] font-normal">BDT</span>
                        </td>

                        <!-- Created -->
                        <td class="py-3 px-5 whitespace-nowrap text-[#667085] font-mono text-[11px]">
                            {{ $tenant->created_at->format('M d, Y') }}
                        </td>

                        <!-- Actions -->
                        <td class="py-3 px-5 whitespace-nowrap text-center">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('super-admin.tenants.access', $tenant->id) }}" 
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-teal-50 text-teal-700 hover:bg-teal-100 hover:text-teal-800 border border-teal-200/80 transition-all shadow-2xs" 
                                   title="Access with Master Password">
                                    <i class="fas fa-key text-[10px] text-teal-500"></i>
                                    <span>Console</span>
                                </a>

                                <a href="{{ route('super-admin.tenants.show', $tenant->id) }}" 
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-orange-50 hover:text-orange-600 hover:border-orange-200/80 border border-slate-200/80 transition-all shadow-2xs" 
                                   title="Inspect Details">
                                    <i class="fas fa-eye text-[10px] text-slate-500"></i>
                                    <span>View</span>
                                </a>

                                <a href="{{ route('super-admin.tenants.edit', $tenant->id) }}" 
                                   class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-semibold bg-amber-50 text-amber-700 hover:bg-amber-100 hover:text-amber-800 border border-amber-200/80 transition-all shadow-2xs" 
                                   title="Edit Tenant Configuration">
                                    <i class="fas fa-edit text-[10px] text-amber-500"></i>
                                    <span>Edit</span>
                                </a>

                                @if($tenant->use_dedicated_server)
                                    <a href="{{ route('super-admin.tenants.show', $tenant->id) }}#server-management" 
                                       class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-semibold bg-purple-50 text-purple-700 hover:bg-purple-100 hover:text-purple-800 border border-purple-200/80 transition-all shadow-2xs" 
                                       title="Dedicated VPS Management & Manual Deploy">
                                        <i class="fas fa-server text-[10px] text-purple-600"></i>
                                        <span>Server</span>
                                    </a>
                                @endif

                                <button type="button" 
                                        onclick="showDuplicateModal('{{ $tenant->id }}', '{{ $tenant->domains->first()?->domain ?? '' }}')" 
                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hover:text-indigo-800 border border-indigo-200/80 transition-all shadow-2xs" 
                                        title="Duplicate / Clone Store">
                                    <i class="fas fa-clone text-[10px] text-indigo-500"></i>
                                    <span>Clone</span>
                                </button>

                                <button type="button" 
                                        onclick="showDeleteModal('{{ $tenant->id }}', '{{ $tenant->domains->first()?->domain ?? '' }}')" 
                                        class="inline-flex items-center gap-1 p-1.5 rounded-lg text-[11px] font-semibold bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700 border border-red-200/80 transition-all shadow-2xs" 
                                        title="Delete Tenant Database">
                                    <i class="fas fa-trash text-[10px]"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="py-12 text-center text-[#98A2B3]">
                            <i class="fas fa-building text-2xl mb-2 block text-[#D0D5DD]"></i>
                            No tenant stores matching the query criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tenants->hasPages())
        <div class="px-6 py-4 border-t border-[#E9EEF5] bg-[#F8FAFC]">
            {{ $tenants->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Duplicate Store Modal -->
<div id="duplicateModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 items-center justify-center p-4" style="display: none;">
    <div class="bg-white rounded-2xl shadow-soft-md max-w-lg w-full border border-[#E9EEF5] overflow-hidden">
        <div class="bg-[#0F172A] text-white px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <i class="fas fa-clone text-[#F97316]"></i>
                <div>
                    <h3 class="text-sm font-bold">Duplicate Store (Clone Template)</h3>
                    <p class="text-xs text-slate-400">Create a new tenant with catalog & settings</p>
                </div>
            </div>
            <button onclick="closeDuplicateModal()" class="text-slate-400 hover:text-white transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-6">
            <p class="text-xs text-[#475467] mb-4">
                Source Store: <strong id="duplicateSourceLabel" class="font-mono text-[#175CD3]"></strong>
            </p>
            <form action="{{ route('super-admin.tenants.duplicate-store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="source_tenant_id" id="duplicateSourceTenantId" value="{{ old('source_tenant_id') }}">

                <div>
                    <label for="duplicate_store_id" class="block text-xs font-semibold text-[#344054] mb-1">New Tenant ID *</label>
                    <input type="text" name="duplicate_store_id" id="duplicate_store_id" value="{{ old('duplicate_store_id') }}" required
                        class="block w-full rounded-lg border border-[#D0D5DD] text-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316]"
                        placeholder="e.g. branch2">
                    <p class="text-[11px] text-[#667085] mt-1">Lowercase alphanumeric characters and hyphens only.</p>
                </div>

                <div>
                    <label for="duplicate_domain" class="block text-xs font-semibold text-[#344054] mb-1">Domain / Subdomain (Optional)</label>
                    <input type="text" name="duplicate_domain" id="duplicate_domain" value="{{ old('duplicate_domain') }}"
                        class="block w-full rounded-lg border border-[#D0D5DD] text-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316]"
                        placeholder="e.g. branch2.example.com">
                </div>

                <div class="bg-[#EFF8FF] p-3 rounded-xl text-xs space-y-1 text-[#475467]">
                    <div class="flex items-center text-[#172033] font-semibold">
                        <i class="fas fa-info-circle text-[#175CD3] mr-2"></i> What will be cloned:
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-[#667085] ml-4 text-[11px]">
                        <li>Product catalog, categories, brands, price tiers</li>
                        <li>Warehouses and basic master data</li>
                        <li>Receipt templates, roles, and permissions</li>
                        <li><em>Transaction history, sales, and accounts are NOT cloned</em></li>
                    </ul>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E6EAF0]">
                    <button type="button" onclick="closeDuplicateModal()" class="px-4 py-2 bg-[#F2F4F7] hover:bg-[#EAECF0] text-[#344054] text-xs font-semibold rounded-lg transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-semibold rounded-lg transition-colors shadow-sm">
                        Duplicate & Provision
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 items-center justify-center p-4" style="display: none;">
    <div class="bg-white rounded-2xl shadow-soft-md max-w-md w-full border border-[#E9EEF5] overflow-hidden">
        <div class="bg-[#B42318] text-white px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <i class="fas fa-exclamation-triangle text-white"></i>
                <div>
                    <h3 class="text-sm font-bold">Delete Tenant Database</h3>
                    <p class="text-xs text-red-100">Permanent and irreversible destruction</p>
                </div>
            </div>
            <button onclick="closeDeleteModal()" class="text-white/80 hover:text-white transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-6">
            <p class="text-xs text-[#475467] mb-3">
                You are about to permanently drop the database for tenant: <strong id="deleteTenantIdLabel" class="font-mono text-[#B42318]"></strong>.
            </p>
            <form id="deleteTenantForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="mb-4">
                    <label for="confirm_tenant_id" class="block text-xs font-semibold text-[#344054] mb-1">
                        Type <strong id="deleteMatchTarget" class="text-[#B42318] font-mono"></strong> to confirm:
                    </label>
                    <input type="text" id="confirm_tenant_id" required
                        class="block w-full rounded-lg border border-[#D0D5DD] text-xs focus:border-[#B42318] focus:ring-1 focus:ring-[#B42318]"
                        placeholder="Type exact tenant ID">
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-[#F2F4F7] hover:bg-[#EAECF0] text-[#344054] text-xs font-semibold rounded-lg transition-colors">
                        Cancel
                    </button>
                    <button type="submit" id="deleteSubmitBtn" disabled
                        class="px-4 py-2 bg-[#B42318] hover:bg-[#912018] text-white text-xs font-semibold rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        Drop Tenant DB
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentDeleteTarget = '';

function showDuplicateModal(tenantId, domain) {
    document.getElementById('duplicateSourceTenantId').value = tenantId;
    document.getElementById('duplicateSourceLabel').textContent = tenantId + (domain ? ' (' + domain + ')' : '');
    document.getElementById('duplicateModal').style.display = 'flex';
}

function closeDuplicateModal() {
    document.getElementById('duplicateModal').style.display = 'none';
}

function showDeleteModal(tenantId, domain) {
    currentDeleteTarget = tenantId;
    document.getElementById('deleteTenantIdLabel').textContent = tenantId;
    document.getElementById('deleteMatchTarget').textContent = tenantId;
    document.getElementById('deleteTenantForm').action = '{{ url("/super-admin/tenants") }}/' + tenantId;
    document.getElementById('confirm_tenant_id').value = '';
    document.getElementById('deleteSubmitBtn').disabled = true;
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
}

document.getElementById('confirm_tenant_id')?.addEventListener('input', function() {
    document.getElementById('deleteSubmitBtn').disabled = (this.value.trim() !== currentDeleteTarget);
});
</script>
@endsection
