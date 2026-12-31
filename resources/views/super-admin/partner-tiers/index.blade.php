@extends('layouts.super-admin')

@section('title', 'Partner Commercial Tiers')

@section('content')
<div class="p-6 space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('superadmin.partners.index') }}" class="hover:underline">Reseller Partners</a>
                <span>/</span>
                <span class="text-slate-700 font-semibold">Commercial Tiers</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Partner Commercial Tiers</h1>
            <p class="text-xs text-slate-500 mt-1">Configure dynamic reseller tiers, default store quotas, baseline wholesale margins, and UI badges.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('superadmin.partners.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shadow-2xs transition-colors">
                <i class="fas fa-arrow-left text-slate-400"></i>
                <span>Back to Partners</span>
            </a>
            <a href="{{ route('superadmin.partner-tiers.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold text-white bg-orange-600 hover:bg-orange-500 active:bg-orange-700 transition-all shadow-xs">
                <i class="fas fa-plus-circle"></i>
                <span>Add Commercial Tier</span>
            </a>
        </div>
    </div>

    <!-- Feedback Alerts -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fas fa-check-circle text-emerald-500"></i>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fas fa-exclamation-triangle text-rose-500"></i>
                <span>{{ session('error') }}</span>
            </div>
        </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Configured Tiers</div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['totalTiers']) }}</div>
            <span class="text-[10px] text-slate-500">System commercial levels</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Active Tiers</div>
            <div class="text-2xl font-black text-emerald-700 mt-1">{{ number_format($stats['activeTiers']) }}</div>
            <span class="text-[10px] text-slate-500">Available for onboarding</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-purple-600">Total Partner Fleet</div>
            <div class="text-2xl font-black text-purple-900 mt-1">{{ number_format($stats['totalAssignedPartners']) }}</div>
            <span class="text-[10px] text-slate-500">Active partner organizations</span>
        </div>
    </div>

    <!-- Tiers Listing Table -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="fas fa-layer-group text-orange-500 text-xs"></i>
                <span>Configured Commercial Tiers</span>
            </h3>
            <span class="text-xs text-slate-500">{{ $tiers->count() }} tiers defined</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4 w-12 text-center">#</th>
                        <th class="py-3 px-4">Tier Name & Slug</th>
                        <th class="py-3 px-4">Badge Preview</th>
                        <th class="py-3 px-4">Default Quota</th>
                        <th class="py-3 px-4">Min Discount %</th>
                        <th class="py-3 px-4 text-center">Assigned Partners</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tiers as $tier)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-3 px-4 text-center font-mono text-slate-400 font-bold">
                                {{ $tier->sort_order }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ $tier->name }}</div>
                                <div class="font-mono text-[10px] text-slate-400">{{ $tier->slug }}</div>
                                @if($tier->description)
                                    <div class="text-[11px] text-slate-500 mt-0.5 max-w-xs truncate">{{ $tier->description }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide border {{ $tier->badge_classes }}">
                                    <i class="fas fa-award mr-1.5 text-[10px]"></i>
                                    {{ $tier->name }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-800">{{ $tier->default_max_tenants_quota }}</span>
                                <span class="text-[10px] text-slate-400">stores</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-bold text-emerald-700">{{ $tier->min_wholesale_discount_percent }}%</span>
                                <span class="text-[10px] text-slate-400">discount</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ $tier->partners_count > 0 ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $tier->partners_count }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <form method="POST" action="{{ route('superadmin.partner-tiers.toggle', $tier->id) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-bold transition-colors {{ $tier->is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}" title="Click to toggle status">
                                        <i class="fas {{ $tier->is_active ? 'fa-check-circle text-emerald-500' : 'fa-pause-circle text-slate-400' }}"></i>
                                        <span>{{ $tier->is_active ? 'Active' : 'Disabled' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-right space-x-2">
                                <a href="{{ route('superadmin.partner-tiers.edit', $tier->id) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                                    <i class="fas fa-edit text-slate-500 text-[10px]"></i>
                                    <span>Edit</span>
                                </a>

                                @if($tier->partners_count === 0)
                                    <form method="POST" action="{{ route('superadmin.partner-tiers.destroy', $tier->id) }}" class="inline" onsubmit="return confirm('Delete commercial tier [{{ $tier->name }}]?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 transition-colors">
                                            <i class="fas fa-trash-alt text-[10px]"></i>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">
                                <i class="fas fa-layer-group text-3xl text-slate-300 mb-2"></i>
                                <p>No commercial tiers configured yet.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
