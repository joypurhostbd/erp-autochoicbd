@extends('partner::layouts.partner')

@section('title', 'Customer Stores')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Customer Stores</h1>
            <p class="text-xs text-slate-500 mt-1">Manage, monitor, and troubleshoot ERP stores provisioned for your clients.</p>
        </div>
        <a href="{{ route('partner.tenants.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white shadow-xs hover:brightness-110 active:brightness-95 transition-all self-start" style="background-color: var(--partner-primary)">
            <i class="fas fa-plus-circle"></i>
            <span>Provision New Store</span>
        </a>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
        <form method="GET" action="{{ route('partner.tenants.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="flex-1 min-w-[200px]">
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                    placeholder="Search by store ID, domain, or admin email..."
                    class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 placeholder-slate-400 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
            </div>

            <div class="w-40">
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    <option value="">All Statuses</option>
                    <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="suspended" {{ ($filters['status'] ?? '') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
            </div>

            <div class="w-48">
                <select name="package_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    <option value="">All Packages</option>
                    @foreach($packages as $pkg)
                        <option value="{{ $pkg->id }}" {{ ($filters['partner_package_id'] ?? '') == $pkg->id ? 'selected' : '' }}>
                            {{ $pkg->name }} (৳{{ number_format($pkg->retail_price, 0) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800 hover:bg-slate-700 text-white transition-colors cursor-pointer">
                <i class="fas fa-filter mr-1.5"></i> Filter
            </button>

            @if(!empty($filters))
                <a href="{{ route('partner.tenants.index') }}" class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:text-slate-800 transition-colors">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Stores Table Card -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-5">Store ID &amp; Domain</th>
                        <th class="py-3.5 px-4">Package</th>
                        <th class="py-3.5 px-4">Admin Contact</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Provisioned</th>
                        <th class="py-3.5 px-5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tenants as $tenant)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-5">
                                <a href="{{ route('partner.tenants.show', $tenant->id) }}" class="font-bold text-slate-900 hover:text-blue-600 text-sm block">
                                    {{ $tenant->id }}
                                </a>
                                <div class="text-[11px] text-slate-400 font-mono flex items-center gap-1.5 mt-0.5">
                                    <i class="fas fa-globe text-[10px]"></i>
                                    <span>{{ $tenant->domains->first()->domain ?? 'No Domain Configured' }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-slate-800">
                                {{ $tenant->partnerPackage?->name ?? $tenant->plan ?? 'Standard' }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-slate-900">{{ $tenant->admin_name ?? 'Store Admin' }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $tenant->admin_email }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($tenant->is_suspended)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Suspended
                                    </span>
                                @elseif($tenant->is_active)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                        Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 text-[11px]">
                                {{ $tenant->created_at ? $tenant->created_at->format('M d, Y') : 'N/A' }}
                            </td>
                            <td class="py-3.5 px-5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <!-- 1-Click Support Launch -->
                                    <form method="POST" action="{{ route('partner.tenants.support', $tenant->id) }}" target="_blank">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-bold text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 transition-colors cursor-pointer" title="Launch restricted support troubleshooting session">
                                            <i class="fas fa-headset mr-1"></i> Support
                                        </button>
                                    </form>

                                    <!-- Manage Details -->
                                    <a href="{{ route('partner.tenants.show', $tenant->id) }}" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">
                                        <i class="fas fa-gear mr-1"></i> Details
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i class="fas fa-store-slash text-3xl mb-3 block text-slate-300"></i>
                                <span class="text-sm font-semibold">No customer stores found matching your criteria.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tenants->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $tenants->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
