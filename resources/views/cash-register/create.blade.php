@extends('layouts.app')

@section('title', 'Open Cash Register Session')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div class="flex items-center gap-3">
            <a href="{{ route('cash-register.index') }}" class="flex items-center justify-center w-10 h-10 rounded-xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Open Cash Register Session</h1>
                <p class="text-sm text-gray-500 mt-0.5">Start a new session and register opening cash</p>
            </div>
        </div>
        <a href="{{ route('cash-register.index') }}" class="inline-flex items-center px-4 py-2.5 rounded-xl border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
            <i class="fas fa-times mr-2"></i> Cancel
        </a>
    </div>

    @if($errors->any())
        <div class="mb-6 rounded-xl bg-red-50 border border-red-200 px-4 py-3">
            <ul class="text-sm text-red-700 list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('cash-register.store') }}" method="POST">
        @csrf
        <div class="space-y-6">
            {{-- Main form card --}}
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 bg-gradient-to-r from-orange-50 to-amber-50 border-b border-orange-100">
                    <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-cash-register text-orange-500"></i>
                        Session Details
                    </h2>
                </div>
                <div class="p-6 space-y-6">
                    <div>
                        <label for="warehouse_id" class="block text-sm font-semibold text-gray-700 mb-2">Warehouse <span class="text-red-500">*</span></label>
                        <select name="warehouse_id" id="warehouse_id" required class="block w-full rounded-xl border border-gray-300 px-4 py-3 text-sm focus:border-orange-500 focus:ring-orange-500" onchange="loadLastSession(this.value)">
                            <option value="">Select Warehouse</option>
                            @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ old('warehouse_id', request('warehouse_id', $defaultWarehouseId ?? null)) == $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    @if(!empty($activeWarehouseSession))
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-5">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div>
                                <h3 class="text-sm font-semibold text-emerald-900 mb-1 flex items-center gap-2">
                                    <i class="fas fa-check-circle text-emerald-600"></i>
                                    Active Session Already Running
                                </h3>
                                <p class="text-sm text-emerald-800">
                                    Session <strong>{{ $activeWarehouseSession->session_number }}</strong> was opened by <strong>{{ $activeWarehouseSession->user?->name ?? 'Staff' }}</strong> at {{ $activeWarehouseSession->opened_at->format('M d, H:i') }}.
                                </p>
                                <p class="text-xs text-emerald-700 mt-1">
                                    Multiple staff members in this warehouse share this active register drawer. You do not need to register opening cash again.
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('cash-register.show', $activeWarehouseSession->id) }}" class="inline-flex items-center px-3.5 py-2 rounded-xl border border-emerald-300 bg-white text-xs font-semibold text-emerald-800 hover:bg-emerald-50 transition-colors shadow-sm">
                                    <i class="fas fa-eye mr-1.5"></i> View Session
                                </a>
                                <a href="{{ route('pos.index') }}" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-emerald-600 text-xs font-semibold text-white hover:bg-emerald-700 transition-colors shadow-sm">
                                    <i class="fas fa-cash-register mr-1.5"></i> Go to POS
                                </a>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if($lastSession && empty($activeWarehouseSession))
                    <div class="rounded-xl bg-blue-50 border border-blue-200 p-5">
                        <h3 class="text-sm font-semibold text-blue-900 mb-3 flex items-center gap-2">
                            <i class="fas fa-history text-blue-600"></i>
                            Previous Shift
                        </h3>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                            <div>
                                <p class="text-blue-600 font-medium">Cashier</p>
                                <p class="text-gray-900 font-medium">{{ $lastSession->user->name ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <p class="text-blue-600 font-medium">Closed By</p>
                                <p class="text-gray-900 font-medium">{{ $lastSession->closer->name ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <p class="text-blue-600 font-medium">Closed At</p>
                                <p class="text-gray-900 font-medium">{{ $lastSession->closed_at->format('M d, H:i') }}</p>
                            </div>
                            <div>
                                <p class="text-blue-600 font-medium">Closing Cash</p>
                                <p class="text-xl font-bold text-blue-700">{{ number_format($lastSession->actual_cash, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                            </div>
                        </div>
                        @if($lastSession->cash_difference != 0)
                        <p class="mt-3 text-sm">
                            <span class="font-semibold {{ $lastSession->cash_difference > 0 ? 'text-green-600' : 'text-red-600' }}">
                                Difference: {{ number_format($lastSession->cash_difference, 2) }} {{ $storeCurrency ?? 'BDT' }}
                            </span>
                        </p>
                        @endif
                        <p class="mt-3 text-xs text-blue-700">This closing amount is suggested as your opening cash. Verify the count before starting.</p>
                    </div>
                    @endif

                    <div>
                        <label for="opening_cash" class="block text-sm font-semibold text-gray-700 mb-2">Opening Cash Amount <span class="text-red-500">*</span></label>
                        <input type="number" name="opening_cash" id="opening_cash" value="{{ old('opening_cash', $suggestedOpeningCash) }}" step="0.01" min="0" required class="block w-full rounded-xl border border-gray-300 px-4 py-3 text-lg font-semibold focus:border-orange-500 focus:ring-orange-500" placeholder="0.00">
                        <p class="mt-1 text-xs text-gray-500">Starting cash in the register</p>
                        @if($suggestedOpeningCash > 0)
                        <button type="button" onclick="document.getElementById('opening_cash').value = '{{ $suggestedOpeningCash }}'" class="mt-2 inline-flex items-center text-sm font-medium text-orange-600 hover:text-orange-700">
                            <i class="fas fa-copy mr-1.5"></i> Use previous closing ({{ number_format($suggestedOpeningCash, 2) }} {{ $storeCurrency ?? 'BDT' }})
                        </button>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="notes" class="block text-sm font-semibold text-gray-700 mb-2">Notes</label>
                            <textarea name="notes" id="notes" rows="3" class="block w-full rounded-xl border border-gray-300 px-4 py-3 text-sm focus:border-orange-500 focus:ring-orange-500" placeholder="Optional notes about this session...">{{ old('notes') }}</textarea>
                        </div>
                        <div>
                            <label for="closing_time" class="block text-sm font-semibold text-gray-700 mb-2">
                                Planned closing time
                                <span class="text-xs font-normal text-gray-500">(from Settings, read-only)</span>
                            </label>
                            <input type="time" id="closing_time"
                                   value="{{ $defaultClosingTime }}"
                                   class="block w-full rounded-xl border border-gray-200 px-4 py-3 text-sm bg-gray-100 cursor-not-allowed"
                                   readonly disabled>
                            <p class="mt-1 text-xs text-gray-500">
                                This time comes from Store Settings and controls when the system forces cash session closing. Change it in Settings → Store settings.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                <a href="{{ route('cash-register.index') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-gradient-to-r from-orange-500 to-orange-600 text-white text-sm font-semibold shadow-lg hover:from-orange-600 hover:to-orange-700 transition-all">
                    <i class="fas fa-play mr-2"></i> Open Session
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function loadLastSession(warehouseId) {
    if (!warehouseId) {
        document.getElementById('opening_cash').value = '0';
        return;
    }
    window.location.href = '{{ route("cash-register.create") }}?warehouse_id=' + warehouseId;
}
</script>
@endsection
