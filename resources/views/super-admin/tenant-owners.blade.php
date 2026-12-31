@extends('layouts.super-admin')

@section('title', 'Tenant Owners')
@section('subtitle', 'Manage and monitor all customer accounts and their owned tenant store subscriptions')

@section('content')
<div class="space-y-6">
    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#111827] tracking-tight">Tenant Owners & Subscriptions Portfolio</h1>
            <p class="text-xs text-[#667085] mt-0.5">Track central customer user accounts, owned store subscriptions, active domains, and multi-tenant portfolios</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('super-admin.tenants.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-semibold transition-colors shadow-sm">
                <i class="fas fa-plus-circle"></i>
                <span>Provision New Store</span>
            </a>
        </div>
    </div>

    <!-- 4 Summary KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
        <!-- Card 1: Total Customer Owners -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft hover:border-[#B2DDFF] transition flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#3B82F6] rounded-t-2xl"></div>
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Total Owners</span>
                <span class="w-8 h-8 rounded-lg bg-[#EFF8FF] text-[#175CD3] flex items-center justify-center">
                    <i class="fas fa-users-cog text-xs"></i>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-bold text-[#111827] font-mono tracking-tight">{{ $summaryStats['total_owners'] ?? 0 }}</span>
                    <span class="text-xs text-[#475467]">accounts</span>
                </div>
                <div class="mt-2 pt-2 border-t border-[#E9EEF5] flex items-center justify-between text-xs">
                    <span class="text-[#175CD3] font-semibold">Central Accounts</span>
                    <span class="text-[#344054] font-mono">Customer Base</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Multi-Store Owners -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft hover:border-[#DDD6FE] transition flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#8B5CF6] rounded-t-2xl"></div>
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Multi-Store Owners</span>
                <span class="w-8 h-8 rounded-lg bg-[#F5F3FF] text-[#6D28D9] flex items-center justify-center">
                    <i class="fas fa-layer-group text-xs"></i>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-bold text-[#6D28D9] font-mono tracking-tight">{{ $summaryStats['multi_store_owners'] ?? 0 }}</span>
                    <span class="text-xs text-[#475467]">owners (>1 store)</span>
                </div>
                <div class="mt-2 pt-2 border-t border-[#E9EEF5] flex items-center justify-between text-xs">
                    <a href="{{ route('super-admin.tenant-owners', ['multi_store_only' => 1]) }}" class="text-[#6D28D9] font-bold hover:underline">
                        View Multi-Store Portfolio &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- Card 3: Total Subscribed Stores -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft hover:border-[#A6F4C5] transition flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#10B981] rounded-t-2xl"></div>
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Total Subscribed Stores</span>
                <span class="w-8 h-8 rounded-lg bg-[#ECFDF3] text-[#027A48] flex items-center justify-center">
                    <i class="fas fa-store text-xs"></i>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-bold text-[#027A48] font-mono tracking-tight">{{ $summaryStats['total_stores'] ?? 0 }}</span>
                    <span class="text-xs text-[#475467]">instances</span>
                </div>
                <div class="mt-2 pt-2 border-t border-[#E9EEF5] flex items-center justify-between text-xs">
                    <span class="text-[#027A48] font-semibold">{{ $summaryStats['active_stores'] ?? 0 }} Active Stores</span>
                    <span class="text-[#10B981] font-semibold font-mono">Deployed</span>
                </div>
            </div>
        </div>

        <!-- Card 4: Navigation Quick Actions -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft hover:border-[#FED7AA] transition flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#F97316] rounded-t-2xl"></div>
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Quick Navigation</span>
                <span class="w-8 h-8 rounded-lg bg-[#FFF7ED] text-[#F97316] flex items-center justify-center">
                    <i class="fas fa-compass text-xs"></i>
                </span>
            </div>
            <div class="space-y-1.5 pt-1">
                <a href="{{ route('super-admin.tenants') }}" class="block text-xs font-semibold text-[#175CD3] hover:underline">
                    <i class="fas fa-list mr-1"></i>All Tenant Instances Table
                </a>
                <a href="{{ route('super-admin.system-monitoring.index') }}" class="block text-xs font-semibold text-[#F97316] hover:underline">
                    <i class="fas fa-heartbeat mr-1"></i>System Monitoring & Remote DBs
                </a>
            </div>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft">
        <form method="GET" action="{{ route('super-admin.tenant-owners') }}" class="space-y-3">
            <div class="flex items-center justify-between pb-2 border-b border-[#E9EEF5]">
                <div class="flex items-center gap-2">
                    <i class="fas fa-filter text-[#F97316] text-xs"></i>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#111827]">Filter Customer Accounts</h3>
                </div>
                @if(request()->anyFilled(['search', 'multi_store_only']))
                <a href="{{ route('super-admin.tenant-owners') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#B42318] hover:underline">
                    <i class="fas fa-times"></i>
                    <span>Reset Query</span>
                </a>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 items-end">
                <div class="sm:col-span-2">
                    <label for="search" class="block text-xs font-semibold text-[#344054] mb-1">Search Customer Name / Email / Tenant ID / Domain</label>
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-[#98A2B3] text-xs"></i>
                        <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Owner Name, Owner Email, Tenant Store ID, Domain..."
                            class="block w-full pl-8 rounded-lg border border-[#D0D5DD] text-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316]">
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#344054] cursor-pointer">
                        <input type="checkbox" name="multi_store_only" value="1" {{ request('multi_store_only') ? 'checked' : '' }} class="rounded text-[#F97316] focus:ring-[#F97316]">
                        <span>Multi-Store Owners Only (>1)</span>
                    </label>
                    <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#F97316] hover:bg-[#EA580C] text-white rounded-lg text-xs font-semibold transition-colors shadow-sm">
                        <i class="fas fa-search text-[11px]"></i>
                        <span>Apply Query</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Tenant Owners Table Card -->
    <div class="bg-white rounded-2xl border border-[#E9EEF5] shadow-soft overflow-hidden relative">
        <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#8B5CF6]"></div>
        <div class="p-5 border-b border-[#E9EEF5] flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-[#111827]">Registered Customer / Owner Accounts</h2>
                <p class="text-xs text-[#475467]">
                    Showing <strong class="text-[#111827]">{{ $owners->count() }}</strong> of <strong class="text-[#111827]">{{ $owners->total() }}</strong> owner accounts
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#475467]">
                <thead class="bg-[#F0F5FF] text-[#344054] uppercase font-semibold text-[11px] border-b border-[#E9EEF5]">
                    <tr>
                        <th class="py-3.5 px-5">Customer Account</th>
                        <th class="py-3.5 px-5">Stores Portfolio</th>
                        <th class="py-3.5 px-5">Subscribed Store Instances & Domains</th>
                        <th class="py-3.5 px-5 text-center min-w-[200px]">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E9EEF5]">
                    @forelse($owners as $owner)
                    <tr class="hover:bg-[#FFF8F3] transition-colors">
                        <!-- Customer Account -->
                        <td class="py-4 px-5 whitespace-nowrap align-top">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-purple-500 to-indigo-600 text-white font-bold flex items-center justify-center text-xs shadow-sm shrink-0">
                                    {{ strtoupper(substr($owner->name, 0, 1)) }}
                                </div>
                                <div>
                                    <h3 class="font-bold text-[#111827] text-xs">{{ $owner->name }}</h3>
                                    <p class="text-[11px] font-mono text-[#667085] mt-0.5">{{ $owner->email }}</p>
                                    <span class="inline-block text-[10px] font-mono text-gray-400 mt-0.5">User ID: #{{ $owner->id }}</span>
                                </div>
                            </div>
                        </td>

                        <!-- Stores Portfolio Count -->
                        <td class="py-4 px-5 whitespace-nowrap align-top">
                            <div class="space-y-1">
                                @if($owner->tenants_count > 1)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                        <i class="fas fa-layer-group text-[10px]"></i>
                                        {{ $owner->tenants_count }} Stores Owned
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                        <i class="fas fa-store text-[10px]"></i>
                                        1 Store Owned
                                    </span>
                                @endif
                            </div>
                        </td>

                        <!-- Subscribed Store Instances & Domains -->
                        <td class="py-4 px-5 align-top">
                            <div class="space-y-2 max-w-xl">
                                @foreach($owner->tenants as $tenant)
                                    <div class="p-2.5 rounded-xl border border-[#E9EEF5] bg-gray-50/70 hover:bg-white hover:shadow-xs transition flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="w-6 h-6 rounded-md bg-[#0F172A] text-[#F97316] font-mono font-bold flex items-center justify-center text-[10px] shrink-0">
                                                {{ strtoupper(substr($tenant->id, 0, 1)) }}
                                            </span>
                                            <div class="min-w-0">
                                                <a href="{{ route('super-admin.tenants.show', $tenant->id) }}" class="font-bold text-[#111827] hover:text-[#F97316] font-mono text-xs block truncate" title="{{ $tenant->id }}">
                                                    {{ $tenant->id }}
                                                </a>
                                                @if($tenant->domains->first())
                                                    <span class="text-[11px] font-mono text-[#175CD3] block truncate">{{ $tenant->domains->first()->domain }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1.5 shrink-0">
                                            @if($tenant->plan)
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-purple-50 text-purple-700 uppercase">{{ $tenant->plan }}</span>
                                            @endif

                                            @if($tenant->is_suspended)
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-red-100 text-red-800">Suspended</span>
                                            @elseif($tenant->is_active)
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-100 text-emerald-800">Active</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-gray-100 text-gray-600">Inactive</span>
                                            @endif

                                            <a href="{{ route('super-admin.tenants.access', $tenant->id) }}" class="p-1 rounded bg-teal-50 text-teal-700 hover:bg-teal-100 text-[10px]" title="Console Access">
                                                <i class="fas fa-key"></i>
                                            </a>
                                            <a href="{{ route('super-admin.tenants.show', $tenant->id) }}" class="p-1 rounded bg-slate-100 text-slate-700 hover:bg-orange-50 text-[10px]" title="Inspect Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </td>

                        <!-- Actions -->
                        <td class="py-4 px-5 whitespace-nowrap text-center align-top">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('super-admin.tenants', ['user_id' => $owner->id]) }}" 
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-purple-50 text-purple-700 hover:bg-purple-100 border border-purple-200/80 transition shadow-2xs" 
                                   title="Filter Stores Table for this Owner">
                                    <i class="fas fa-filter text-[10px] text-purple-500"></i>
                                    <span>Filter Stores</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-12 text-center text-[#98A2B3]">
                            <i class="fas fa-users-slash text-3xl mb-2 block text-[#D0D5DD]"></i>
                            No customer owner accounts matching the search query.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($owners->hasPages())
        <div class="px-6 py-4 border-t border-[#E9EEF5] bg-[#F8FAFC]">
            {{ $owners->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
