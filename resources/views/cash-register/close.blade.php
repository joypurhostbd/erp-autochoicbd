@extends('layouts.app')

@section('title', 'Close Cash Register Session')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('cash-register.show', $session->id) }}" class="flex items-center justify-center w-10 h-10 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors border border-slate-200">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Close Cash Register Session</h1>
                <p class="text-xs text-slate-500 mt-0.5 font-mono">{{ $session->session_number }} • {{ $session->warehouse->name ?? 'N/A' }}</p>
            </div>
        </div>
        <a href="{{ route('cash-register.show', $session->id) }}" class="inline-flex items-center px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors shadow-2xs">
            <i class="fas fa-times mr-1.5 text-slate-400"></i> Cancel
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('cash-register.close', $session->id) }}" method="POST">
        @csrf
        @if(session('cash_session_required') === 'close')
        <input type="hidden" name="cash_session_required" value="close">
        @endif

        <div class="space-y-6">
            {{-- Session Summary Card --}}
            <div class="bg-white rounded-xl shadow-2xs border border-slate-200/90 overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                        <i class="fas fa-calculator text-orange-600"></i>
                        Session Expected Cash Summary
                    </h2>
                    <span class="text-2xs text-slate-500">Auto-calculated from sales, expenses &amp; payouts</span>
                </div>
                <div class="p-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="rounded-xl bg-orange-50/70 border border-orange-200 p-4">
                            <p class="text-2xs font-bold text-orange-700 uppercase tracking-wider">Opening Cash</p>
                            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono">{{ number_format((float)$session->opening_cash, 2) }} <span class="text-xs font-semibold text-slate-500">{{ $storeCurrency ?? 'BDT' }}</span></p>
                        </div>
                        <div class="rounded-xl bg-emerald-50/70 border border-emerald-200 p-4">
                            <p class="text-2xs font-bold text-emerald-700 uppercase tracking-wider">Expected Cash in Drawer</p>
                            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono">{{ number_format((float)$expectedCash, 2) }} <span class="text-xs font-semibold text-slate-500">{{ $storeCurrency ?? 'BDT' }}</span></p>
                        </div>
                    </div>
                </div>
            </div>

            @if($previousSession)
            <div class="bg-white rounded-xl shadow-2xs border border-slate-200/90 overflow-hidden">
                <div class="px-5 py-3 bg-slate-50/80 border-b border-slate-100">
                    <h3 class="text-2xs font-bold uppercase tracking-wider text-slate-700">Previous Shift Reference</h3>
                </div>
                <div class="p-5 text-xs text-slate-700 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <p><span class="text-slate-500">Previous Cashier:</span> <strong class="text-slate-900">{{ $previousSession->user->name ?? 'N/A' }}</strong></p>
                    <p><span class="text-slate-500">Closed By:</span> <strong class="text-slate-900">{{ $previousSession->closer->name ?? 'N/A' }}</strong></p>
                    <p><span class="text-slate-500">Previous Closing Cash:</span> <strong class="text-emerald-700 font-mono">{{ number_format((float)$previousSession->actual_cash, 2) }} {{ $storeCurrency ?? 'BDT' }}</strong></p>
                    <p><span class="text-slate-500">Current Opening Cash:</span> <strong class="text-slate-900 font-mono">{{ number_format((float)$session->opening_cash, 2) }} {{ $storeCurrency ?? 'BDT' }}</strong></p>
                </div>
            </div>
            @endif

            {{-- Count by Notes --}}
            <div class="bg-white rounded-xl shadow-2xs border border-slate-200/90 overflow-hidden">
                <div class="px-5 py-3.5 bg-amber-50/60 border-b border-amber-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-2">
                            <i class="fas fa-money-bill-wave text-amber-600"></i>
                            Denomination Count (Notes Breakdown)
                        </h3>
                        <p class="text-2xs text-slate-500 mt-0.5">Enter the quantity of each banknote denomination.</p>
                    </div>
                </div>
                <div class="p-5">
                    <div id="notes_grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
                        @foreach([1000, 500, 200, 100, 50, 20, 10, 5, 2, 1] as $note)
                        <div class="bg-slate-50/50 p-2.5 rounded-lg border border-slate-200">
                            <label for="note_{{ $note }}" class="block text-2xs font-bold text-slate-600 mb-1 font-mono">{{ number_format($note) }} {{ $storeCurrency ?? 'BDT' }}</label>
                            <input type="number" id="note_{{ $note }}" class="note-qty w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-right text-xs font-mono font-bold focus:border-orange-500 focus:ring-orange-500" min="0" step="1" value="0" data-value="{{ $note }}">
                        </div>
                        @endforeach
                    </div>
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100">
                        <div class="flex items-center gap-2 text-xs">
                            <span class="text-slate-500">Calculated from notes:</span>
                            <span id="notes_total_display" class="text-base font-bold text-slate-900 font-mono">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        <button type="button" id="notes_clear" class="px-3 py-1.5 text-2xs font-bold text-slate-700 bg-slate-100 rounded-lg hover:bg-slate-200 transition-colors border border-slate-200">
                            Reset Notes
                        </button>
                    </div>
                    <div id="shortfall_row" class="mt-3 hidden rounded-xl bg-rose-50 border border-rose-200 px-4 py-2.5 text-xs text-rose-800 flex items-center justify-between">
                        <span class="font-medium"><i class="fas fa-exclamation-circle mr-1 text-rose-600"></i> Cash Difference (Shortfall):</span>
                        <span id="shortfall_display" class="font-bold font-mono">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                </div>
            </div>

            {{-- Actual Cash Input & Closing Notes --}}
            <div class="bg-white rounded-xl shadow-2xs border border-slate-200/90 p-5 space-y-4">
                <div>
                    <label for="actual_cash" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Actual Physical Cash in Drawer <span class="text-rose-600">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" name="actual_cash" id="actual_cash" value="{{ old('actual_cash', number_format((float)$expectedCash, 2, '.', '')) }}" step="0.01" min="0" required class="block w-full rounded-xl border border-slate-300 px-4 py-2.5 text-lg font-bold font-mono text-slate-900 focus:border-orange-500 focus:ring-orange-500" placeholder="0.00">
                        <span class="absolute right-4 top-3 text-xs font-semibold text-slate-400 font-mono">{{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                    <p class="mt-1 text-2xs text-slate-500">Auto-filled from expected cash or updated as you type notes count above.</p>
                </div>
                <div>
                    <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Closing Remarks / Handover Notes</label>
                    <textarea name="notes" id="notes" rows="3" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-orange-500 focus:ring-orange-500" placeholder="Optional notes regarding discrepancies, shift handover, or cash transfers...">{{ old('notes') }}</textarea>
                </div>
            </div>

            {{-- Handover & Audit Warning --}}
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-2xs text-slate-600 flex items-start gap-2.5">
                <i class="fas fa-shield-halved text-slate-500 text-sm shrink-0 mt-0.5"></i>
                <div>
                    <p><strong>Shift Handover Note:</strong> The counted <strong>Actual Cash</strong> will be recorded permanently in the financial audit log and suggested as the opening balance for the subsequent cashier shift.</p>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-2">
                <a href="{{ route('cash-register.show', $session->id) }}" class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors shadow-2xs">
                    Cancel
                </a>
                <button type="submit" class="inline-flex items-center justify-center px-6 py-2.5 rounded-xl bg-rose-600 text-white text-xs font-bold shadow-2xs hover:bg-rose-700 transition-all">
                    <i class="fas fa-lock mr-2"></i> Confirm &amp; Close Session
                </button>
            </div>
        </div>
    </form>
</div>

<script>
(function() {
    var STORE_CURRENCY = @json($storeCurrency ?? 'BDT');
    var expectedCash = {{ (float) $expectedCash }};
    var actualInput = document.getElementById('actual_cash');
    var notesTotalDisplay = document.getElementById('notes_total_display');
    var shortfallDisplay = document.getElementById('shortfall_display');
    var shortfallRow = document.getElementById('shortfall_row');

    function formatNum(n) {
        var v = parseFloat(n);
        return isNaN(v) ? '0.00' : v.toFixed(2);
    }

    function totalFromNotes() {
        var total = 0;
        document.querySelectorAll('.note-qty').forEach(function(inp) {
            var qty = parseInt(inp.value, 10) || 0;
            var value = parseInt(inp.getAttribute('data-value'), 10) || 0;
            total += qty * value;
        });
        return total;
    }

    function updateFromNotes() {
        var total = totalFromNotes();
        if (total > 0) {
            actualInput.value = formatNum(total);
        }
        notesTotalDisplay.textContent = formatNum(total) + ' ' + STORE_CURRENCY;
        checkShortfall();
    }

    function checkShortfall() {
        var actual = parseFloat(actualInput.value) || 0;
        var diff = expectedCash - actual;
        if (Math.abs(diff) > 0.001) {
            shortfallRow.classList.remove('hidden');
            if (diff > 0) {
                shortfallDisplay.textContent = '-' + formatNum(diff) + ' ' + STORE_CURRENCY + ' (Shortage)';
            } else {
                shortfallDisplay.textContent = '+' + formatNum(Math.abs(diff)) + ' ' + STORE_CURRENCY + ' (Excess)';
            }
        } else {
            shortfallRow.classList.add('hidden');
        }
    }

    document.querySelectorAll('.note-qty').forEach(function(inp) {
        inp.addEventListener('input', updateFromNotes);
        inp.addEventListener('change', updateFromNotes);
    });

    document.getElementById('notes_clear').addEventListener('click', function() {
        document.querySelectorAll('.note-qty').forEach(function(inp) { inp.value = '0'; });
        updateFromNotes();
    });

    actualInput.addEventListener('input', checkShortfall);
    checkShortfall();
})();
</script>
@endsection
