@extends('partner::layouts.partner')

@section('title', 'Retail Packages')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Retail Packages</h1>
            <p class="text-xs text-slate-500 mt-1">Assemble and price bespoke software bundles within your wholesale contract envelope.</p>
        </div>
        <a href="{{ route('partner.packages.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white shadow-xs hover:brightness-110 active:brightness-95 transition-all self-start" style="background-color: var(--partner-primary)">
            <i class="fas fa-plus-circle"></i>
            <span>Create New Package</span>
        </a>
    </div>

    <!-- Wholesale Contract Envelope Summary -->
    @if($contract)
        <div class="bg-blue-50/70 border border-blue-200/80 rounded-2xl p-5 text-xs text-blue-900 shadow-2xs">
            <div class="flex items-center gap-2 font-bold mb-2">
                <i class="fas fa-file-contract text-blue-600"></i>
                <span>Active Wholesale Envelope (Contract #{{ $contract->contract_number }})</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-3">
                <div>
                    <span class="text-[10px] uppercase font-semibold text-blue-700/80 block">Wholesale Rate</span>
                    <span class="font-bold text-sm text-blue-950">৳{{ number_format((float) $contract->wholesale_price, 2) }}</span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-semibold text-blue-700/80 block">Minimum Retail Price</span>
                    <span class="font-bold text-sm text-blue-950">৳{{ number_format((float) $contract->minimum_retail_price, 2) }}</span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-semibold text-blue-700/80 block">Max Retail Discount</span>
                    <span class="font-bold text-sm text-blue-950">{{ $contract->maximum_retail_discount_percent }}%</span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-semibold text-blue-700/80 block">Licensed Modules</span>
                    <span class="font-bold text-sm text-blue-950 capitalize">{{ count($contract->allowed_modules ?? []) }} Modules</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Packages Table Card -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-5">Package Name</th>
                        <th class="py-3.5 px-4">Retail Price</th>
                        <th class="py-3.5 px-4">Resource Limits</th>
                        <th class="py-3.5 px-4">Modules</th>
                        <th class="py-3.5 px-4">Version</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($packages as $pkg)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-5">
                                <span class="font-bold text-slate-900 text-sm block">{{ $pkg->name }}</span>
                                <span class="text-[11px] text-slate-400 font-mono">{{ $pkg->slug }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-bold text-slate-900">
                                ৳{{ number_format($pkg->retail_price, 2) }}
                                <span class="text-[10px] text-slate-400 font-normal">/ {{ $pkg->billing_period }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="text-[11px] space-y-0.5">
                                    <div>Users: <span class="font-semibold text-slate-800">{{ $pkg->max_users ?? 'Unlimited' }}</span></div>
                                    <div>Products: <span class="font-semibold text-slate-800">{{ $pkg->max_products ?? 'Unlimited' }}</span></div>
                                    <div>Warehouses: <span class="font-semibold text-slate-800">{{ $pkg->max_warehouses ?? 'Unlimited' }}</span></div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                    {{ $pkg->modules->count() }} modules
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px] text-slate-600">
                                v{{ $pkg->version }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($pkg->is_active)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Inactive</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('partner.packages.edit', $pkg->id) }}" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                                        <i class="fas fa-pencil mr-1"></i> Edit
                                    </a>

                                    <form method="POST" action="{{ route('partner.packages.destroy', $pkg->id) }}" onsubmit="return confirm('Are you sure you want to delete this package?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <i class="fas fa-box-open text-3xl mb-3 block text-slate-300"></i>
                                <span class="text-sm font-semibold">No packages created yet.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
