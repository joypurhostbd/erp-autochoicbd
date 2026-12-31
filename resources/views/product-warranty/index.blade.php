@extends('layouts.app')

@section('title', 'Product Warranty')

@section('content')
<div class="min-h-screen bg-gradient-to-b from-slate-50 via-white to-slate-50/80">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-sm text-slate-500 mb-6" aria-label="Breadcrumb">
            <a href="{{ route('dashboard') }}" class="hover:text-orange-500 transition-colors">Dashboard</a>
            <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
            <span class="text-slate-700 font-medium">Product Warranty</span>
        </nav>

        {{-- Page header --}}
        <header class="mb-8">
            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-orange-500 to-amber-600 text-white shadow-lg shadow-orange-500/25">
                    <i class="fas fa-shield-alt text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Product Warranty</h1>
                    <p class="mt-1 text-slate-600 max-w-2xl">Track warranty claims: return to stock or send to supplier → notify customer → collect.</p>
                </div>
            </div>
        </header>

        {{-- Stat cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
            <a href="{{ route('product-warranty.index') }}" class="group relative overflow-hidden rounded-2xl bg-white px-5 py-5 shadow-sm ring-1 ring-slate-200/80 hover:shadow-md hover:ring-slate-300/80 transition-all duration-200 {{ !request('status') ? 'ring-2 ring-orange-500 shadow-md' : '' }}">
                @if(!request('status'))<div class="absolute inset-0 bg-gradient-to-br from-orange-500/5 to-transparent pointer-events-none"></div>@endif
                <div class="relative flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">All</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ $warranties->total() }}</p>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-500 group-hover:bg-slate-200/80 transition-colors">
                        <i class="fas fa-list text-lg"></i>
                    </div>
                </div>
            </a>
            @if($hasClaimStage ?? true)
            <a href="{{ route('product-warranty.index', ['status' => 'in_claim']) }}" class="group relative overflow-hidden rounded-2xl bg-white px-5 py-5 shadow-sm ring-1 ring-slate-200/80 hover:shadow-md hover:ring-teal-300/80 transition-all duration-200 {{ request('status') === 'in_claim' ? 'ring-2 ring-teal-500 shadow-md' : '' }}">
                @if(request('status') === 'in_claim')<div class="absolute inset-0 bg-gradient-to-br from-teal-500/5 to-transparent pointer-events-none"></div>@endif
                <div class="relative flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">In claim</p>
                        <p class="mt-1 text-2xl font-bold text-teal-600 tabular-nums">{{ $inClaimCount }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">Supplier → pickup</p>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-100 text-teal-600 group-hover:bg-teal-200/80 transition-colors">
                        <i class="fas fa-truck-loading text-lg"></i>
                    </div>
                </div>
            </a>
            @endif
            <a href="{{ route('product-warranty.index', ['status' => 'active']) }}" class="group relative overflow-hidden rounded-2xl bg-white px-5 py-5 shadow-sm ring-1 ring-slate-200/80 hover:shadow-md hover:ring-emerald-300/80 transition-all duration-200 {{ request('status') === 'active' ? 'ring-2 ring-emerald-500 shadow-md' : '' }}">
                @if(request('status') === 'active')<div class="absolute inset-0 bg-gradient-to-br from-emerald-500/5 to-transparent pointer-events-none"></div>@endif
                <div class="relative flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Active</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-600 tabular-nums">{{ $activeCount }}</p>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 group-hover:bg-emerald-200/80 transition-colors">
                        <i class="fas fa-check-circle text-lg"></i>
                    </div>
                </div>
            </a>
            <a href="{{ route('product-warranty.index', ['status' => 'expired']) }}" class="group relative overflow-hidden rounded-2xl bg-white px-5 py-5 shadow-sm ring-1 ring-slate-200/80 hover:shadow-md transition-all duration-200 {{ request('status') === 'expired' ? 'ring-2 ring-slate-400 shadow-md' : '' }}">
                @if(request('status') === 'expired')<div class="absolute inset-0 bg-gradient-to-br from-slate-400/5 to-transparent pointer-events-none"></div>@endif
                <div class="relative flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Expired</p>
                        <p class="mt-1 text-2xl font-bold text-slate-600 tabular-nums">{{ $expiredCount }}</p>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-500 group-hover:bg-slate-200/80 transition-colors">
                        <i class="fas fa-clock text-lg"></i>
                    </div>
                </div>
            </a>
            <a href="{{ route('product-warranty.index', ['status' => 'returned']) }}" class="group relative overflow-hidden rounded-2xl bg-white px-5 py-5 shadow-sm ring-1 ring-slate-200/80 hover:shadow-md transition-all duration-200 {{ request('status') === 'returned' ? 'ring-2 ring-slate-500 shadow-md' : '' }}">
                @if(request('status') === 'returned')<div class="absolute inset-0 bg-gradient-to-br from-slate-500/5 to-transparent pointer-events-none"></div>@endif
                <div class="relative flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Returned</p>
                        <p class="mt-1 text-2xl font-bold text-slate-800 tabular-nums">{{ $returnedCount }}</p>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600 group-hover:bg-slate-200/80 transition-colors">
                        <i class="fas fa-undo text-lg"></i>
                    </div>
                </div>
            </a>
        </div>

        @php
            $claimStageLabels = [
                \App\Modules\Product\Models\ProductWarranty::STAGE_RECEIVED_FROM_CUSTOMER => 'Received from customer',
                \App\Modules\Product\Models\ProductWarranty::STAGE_SENT_TO_SUPPLIER => 'Sent to supplier',
                \App\Modules\Product\Models\ProductWarranty::STAGE_AT_SUPPLIER => 'At supplier',
                \App\Modules\Product\Models\ProductWarranty::STAGE_RETURNED_FROM_SUPPLIER => 'Returned from supplier',
                \App\Modules\Product\Models\ProductWarranty::STAGE_READY_FOR_PICKUP => 'Ready for pickup',
                \App\Modules\Product\Models\ProductWarranty::STAGE_COLLECTED => 'Collected',
            ];
            $hasClaimStage = $hasClaimStage ?? false;
        @endphp

        @if(!$hasClaimStage)
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50/80 px-5 py-4 text-sm text-amber-800 shadow-sm">
            <strong>Warranty claim workflow</strong> is not set up yet. Run tenant migrations: <code class="bg-amber-100 px-1.5 py-0.5 rounded text-xs font-mono">php artisan tenants:migrate --force</code>
        </div>
        @endif

        {{-- Table card --}}
        <div class="rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/80 overflow-hidden">
            {{-- Toolbar --}}
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <h2 class="text-lg font-semibold text-slate-900">Warranties</h2>
                    <form id="warranty-search-form" method="GET" action="{{ route('product-warranty.index') }}" class="flex flex-wrap gap-2 items-center">
                        @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
                        @if($hasClaimStage)
                        <select name="claim_stage" class="h-10 rounded-xl border-slate-300 text-sm px-4 focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 bg-white">
                            <option value="">All stages</option>
                            @foreach($claimStageLabels as $val => $label)
                                <option value="{{ $val }}" {{ request('claim_stage') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @endif
                        <div class="relative">
                            <!-- <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i> -->
                            <input type="search" name="search" value="{{ request('search') }}" placeholder="Product, customer, serial…" class="h-10 pl-9 pr-4 rounded-xl border-slate-300 text-sm w-52 sm:w-64 focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 bg-white">
                        </div>
                        <button type="submit" class="h-10 rounded-xl bg-slate-900 text-white px-5 text-sm font-medium hover:bg-slate-800 transition-colors shadow-sm">
                            Search
                        </button>
                    </form>
                </div>
            </div>

            <div id="warranty-filter-error" role="alert" aria-live="polite" class="hidden px-6 pt-4"></div>

            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200/80">
                            <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Product</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Customer (owner)</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Valid until</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                            @if($hasClaimStage)
                            <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Claim stage</th>
                            @endif
                            <th class="px-6 py-4 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="warranty-tbody" class="divide-y divide-slate-100">
                        @forelse($warranties as $w)
                        <tr class="hover:bg-slate-50/70 transition-colors group">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-900">{{ $w->product_name ?? $w->product?->name ?? '—' }}</div>
                                @if($w->customer)
                                <div class="text-xs text-slate-600 mt-1"><span class="text-slate-500">Customer’s product:</span> <strong class="text-slate-700">{{ $w->customer->name }}</strong></div>
                                @else
                                <div class="text-xs text-slate-400 mt-1">No customer</div>
                                @endif
                                @if($w->serial_imei)<div class="text-xs text-slate-500 font-mono mt-0.5">{{ Str::limit($w->serial_imei, 32) }}</div>@endif
                            </td>
                            <td class="px-6 py-4">
                                @if($w->customer)
                                <a href="{{ route('customers.show', $w->customer) }}" class="font-medium text-orange-600 hover:text-orange-700 transition-colors">{{ $w->customer->name }}</a>
                                @if($w->customer->phone)<div class="text-xs text-slate-500 mt-0.5">{{ $w->customer->phone }}</div>@endif
                                @else
                                <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ $w->end_date->format('M j, Y') }}</td>
                            <td class="px-6 py-4">
                                @if($w->status === 'returned')
                                    <span class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-semibold bg-slate-100 text-slate-700 ring-1 ring-slate-200/80">Returned</span>
                                @elseif($w->status === 'active' && $w->end_date->isFuture())
                                    <span class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-semibold bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200/80">Active</span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-semibold bg-amber-100 text-amber-700 ring-1 ring-amber-200/80">Expired</span>
                                @endif
                            </td>
                            @if($hasClaimStage)
                            <td class="px-6 py-4">
                                @if(isset($w->claim_stage) && isset($claimStageLabels[$w->claim_stage]))
                                    <span class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold bg-teal-100 text-teal-700 ring-1 ring-teal-200/80">{{ $claimStageLabels[$w->claim_stage] }}</span>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            @endif
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2 flex-nowrap">
                                    <a href="{{ route('product-warranty.show', $w) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-200 transition-colors shrink-0">
                                        <i class="fas fa-eye text-slate-500"></i> View
                                    </a>
                                    @if($w->status === 'active' && $w->end_date->isFuture() && auth()->user()->hasPermission('warranty.manage'))
                                        @if($hasClaimStage && (empty($w->claim_stage) || $w->claim_stage === \App\Modules\Product\Models\ProductWarranty::STAGE_WITH_CUSTOMER))
                                        <a href="{{ route('product-warranty.show', $w) }}#start-claim" class="inline-flex items-center gap-1.5 rounded-lg bg-teal-100 px-3 py-2 text-xs font-medium text-teal-800 hover:bg-teal-200 transition-colors shrink-0">
                                            <i class="fas fa-truck text-teal-600"></i> Start claim
                                        </a>
                                        @endif
                                        <a href="{{ route('product-warranty.return', $w) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-amber-100 px-3 py-2 text-xs font-medium text-amber-800 hover:bg-amber-200 transition-colors shrink-0">
                                            <i class="fas fa-undo text-amber-600"></i> Return to stock
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $hasClaimStage ? 6 : 5 }}" class="px-6 py-20 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-5">
                                        <i class="fas fa-shield-alt text-4xl"></i>
                                    </div>
                                    <p class="text-base font-semibold text-slate-700">No warranties yet</p>
                                    <p class="mt-2 text-sm text-slate-500 max-w-sm">Warranties are registered automatically when you sell a product with warranty.</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div id="warranty-pagination" class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex justify-center">
                @if($warranties->hasPages())
                {{ $warranties->links() }}
                @endif
            </div>
        </div>
    </div>
</div>

@include('partials.live-table-filter')
<script>
(function () {
    if (typeof window.createLiveTableFilter !== 'function') {
        return;
    }

    window.createLiveTableFilter({
        form: '#warranty-search-form',
        errorContainer: '#warranty-filter-error',
        debounceMs: 350,
        resetPageOnFilter: 'delete',
        syncHistory: true,
        targets: [
            { key: 'tbody', selector: '#warranty-tbody', mode: 'outerHTML' },
            { key: 'pagination', selector: '#warranty-pagination', mode: 'outerHTML' },
        ],
        paginationSelector: '#warranty-pagination',
        onLoadingChange: function (isLoading) {
            const tbody = document.getElementById('warranty-tbody');
            if (tbody) {
                tbody.style.opacity = isLoading ? '0.6' : '1';
                tbody.style.pointerEvents = isLoading ? 'none' : '';
            }
        },
    });
})();
</script>
@endsection
