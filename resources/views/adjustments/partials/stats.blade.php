<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    {{-- Total Adjustments --}}
    <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md hover:border-blue-300 transition-all group">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Adjustments</span>
            <span class="p-2.5 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 group-hover:bg-blue-600 group-hover:text-white transition-all">
                <i class="fas fa-sliders-h text-sm"></i>
            </span>
        </div>
        <div class="mt-3 flex items-baseline gap-1.5">
            <span class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">{{ number_format($totalAdjustments ?? 0) }}</span>
            <span class="text-xs font-semibold text-gray-400">Records</span>
        </div>
        <div class="mt-2.5 flex items-center justify-between text-2xs pt-2 border-t border-gray-100 text-gray-500">
            <span>Active: <strong class="text-gray-800">{{ number_format($activeCount ?? 0) }}</strong></span>
            <span>Reversals: <strong class="text-gray-800">{{ number_format($reversalCount ?? 0) }}</strong></span>
        </div>
    </div>

    {{-- Total Stock Inflow (Increase) --}}
    <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md hover:border-emerald-300 transition-all group">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Stock Increase (+)</span>
            <span class="p-2.5 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 group-hover:bg-emerald-600 group-hover:text-white transition-all">
                <i class="fas fa-arrow-trend-up text-sm"></i>
            </span>
        </div>
        <div class="mt-3 flex items-baseline gap-1.5">
            <span class="text-2xl sm:text-3xl font-black text-emerald-700 tracking-tight">+{{ number_format($totalIncrease ?? 0, 2) }}</span>
            <span class="text-xs font-bold text-emerald-600 uppercase">Units</span>
        </div>
        <div class="mt-2.5 flex items-center gap-1 text-2xs pt-2 border-t border-gray-100 text-emerald-700 font-semibold">
            <i class="fas fa-circle-plus text-3xs"></i>
            <span>Positive adjustments added</span>
        </div>
    </div>

    {{-- Total Stock Outflow (Decrease) --}}
    <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md hover:border-rose-300 transition-all group">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Stock Decrease (-)</span>
            <span class="p-2.5 rounded-xl bg-rose-50 text-rose-600 border border-rose-100 group-hover:bg-rose-600 group-hover:text-white transition-all">
                <i class="fas fa-arrow-trend-down text-sm"></i>
            </span>
        </div>
        <div class="mt-3 flex items-baseline gap-1.5">
            <span class="text-2xl sm:text-3xl font-black text-rose-600 tracking-tight">-{{ number_format($totalDecrease ?? 0, 2) }}</span>
            <span class="text-xs font-bold text-rose-600 uppercase">Units</span>
        </div>
        <div class="mt-2.5 flex items-center gap-1 text-2xs pt-2 border-t border-gray-100 text-rose-600 font-semibold">
            <i class="fas fa-circle-minus text-3xs"></i>
            <span>Damage / loss / audit reductions</span>
        </div>
    </div>

    {{-- Total Adjusted Valuation --}}
    <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md hover:border-purple-300 transition-all group">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Value</span>
            <span class="p-2.5 rounded-xl bg-purple-50 text-purple-600 border border-purple-100 group-hover:bg-purple-600 group-hover:text-white transition-all">
                <i class="fas fa-coins text-sm"></i>
            </span>
        </div>
        <div class="mt-3 flex items-baseline gap-1.5">
            <span class="text-xl sm:text-2xl font-black text-purple-800 tracking-tight">{{ number_format($totalValue ?? 0, 2) }}</span>
            <span class="text-xs font-bold text-purple-600">{{ $storeCurrency ?? 'BDT' }}</span>
        </div>
        <div class="mt-2.5 flex items-center gap-1 text-2xs pt-2 border-t border-gray-100 text-purple-700 font-medium">
            <i class="fas fa-calculator text-3xs"></i>
            <span>Net adjustment cost value</span>
        </div>
    </div>

    {{-- Reversals / Deleted Status --}}
    <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md hover:border-gray-400 transition-all group">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Reversed / Deleted</span>
            <span class="p-2.5 rounded-xl bg-gray-100 text-gray-600 border border-gray-200 group-hover:bg-gray-700 group-hover:text-white transition-all">
                <i class="fas fa-rotate-left text-sm"></i>
            </span>
        </div>
        <div class="mt-3 flex items-baseline gap-1.5">
            <span class="text-2xl sm:text-3xl font-black text-gray-700 tracking-tight">{{ number_format($reversalCount ?? 0) }}</span>
            <span class="text-xs font-semibold text-gray-400">Reversals</span>
        </div>
        <div class="mt-2.5 flex items-center justify-between text-2xs pt-2 border-t border-gray-100 text-gray-500">
            <span class="inline-flex items-center gap-1 text-emerald-700 font-bold">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> {{ $activeCount ?? 0 }} Active
            </span>
            <span class="text-gray-400">Immutable log</span>
        </div>
    </div>
</div>
