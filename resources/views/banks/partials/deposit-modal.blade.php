<div id="deposit-modal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-sm" aria-modal="true" role="dialog">
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="relative w-full max-w-md rounded-2xl border border-slate-200/80 bg-white shadow-2xl overflow-hidden">
            <!-- Modal Header -->
            <div class="px-6 py-4.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 border border-blue-200/80 flex items-center justify-center flex-shrink-0 shadow-2xs">
                        <i class="fas fa-arrow-right text-base"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900 tracking-tight">Deposit Cash to Bank</h2>
                        <p class="text-xs text-slate-500 font-medium">Store Cash → Bank Account</p>
                    </div>
                </div>
                <button type="button" onclick="document.getElementById('deposit-modal').classList.add('hidden')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors" aria-label="Close">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <!-- Context Info -->
            <div class="p-6 space-y-4">
                <div class="rounded-xl border border-blue-100 bg-blue-50/40 p-3.5 flex justify-between items-center text-xs">
                    <span class="font-medium text-slate-600">Store Cash on Hand:</span>
                    <span class="font-bold text-blue-700 font-mono">{{ number_format($storeCashBalance ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                </div>

                <form action="{{ route('banks.store-cash-deposit') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_form" value="deposit">
                    @if(($warehouses ?? collect())->count() > 1)
                    <div>
                        <label for="deposit_warehouse_id" class="block text-xs font-bold text-slate-700 mb-1.5">Till / Warehouse</label>
                        <select name="warehouse_id" id="deposit_warehouse_id" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm">
                            @foreach($warehouses ?? [] as $w)
                                <option value="{{ $w->id }}" {{ ($defaultWarehouseId ?? null) == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @else
                    <input type="hidden" name="warehouse_id" value="{{ $defaultWarehouseId ?? '' }}">
                    @endif
                    <div>
                        <label for="deposit_bank_id" class="block text-xs font-bold text-slate-700 mb-1.5">Destination Bank <span class="text-rose-500">*</span></label>
                        <select name="bank_id" id="deposit_bank_id" required class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm">
                            <option value="">Select destination bank</option>
                            @foreach($banksForTransfer ?? [] as $b)
                                <option value="{{ $b->id }}" data-balance="{{ number_format((float)$b->opening_balance, 2, '.', '') }}" {{ old('bank_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}{{ $b->account_number ? ' (' . $b->account_number . ')' : '' }} — {{ number_format((float) $b->opening_balance, 2) }} {{ $storeCurrency ?? 'BDT' }}</option>
                            @endforeach
                        </select>
                        <p id="deposit-bank-balance" class="mt-1 text-xs text-slate-500 hidden">Current balance: <span class="font-medium tabular-nums font-mono"></span> {{ $storeCurrency ?? 'BDT' }}</p>
                    </div>
                    <div>
                        <label for="deposit_amount" class="block text-xs font-bold text-slate-700 mb-1.5">Amount ({{ $storeCurrency ?? 'BDT' }}) <span class="text-rose-500">*</span></label>
                        <input type="number" name="amount" id="deposit_amount" value="{{ old('amount') }}" step="0.01" min="0.01" max="{{ $storeCashBalance ?? 0 }}" required class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm" placeholder="0.00">
                    </div>
                    <div>
                        <label for="deposit_date" class="block text-xs font-bold text-slate-700 mb-1.5">Deposit Date & Time <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" name="transferred_at" id="deposit_date" value="{{ old('transferred_at', date('Y-m-d\TH:i')) }}" required class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm">
                    </div>
                    <div>
                        <label for="deposit_reference" class="block text-xs font-bold text-slate-700 mb-1.5">Reference / Slip Number</label>
                        <input type="text" name="reference_number" id="deposit_reference" value="{{ old('reference_number') }}" maxlength="100" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm" placeholder="e.g. Deposit slip #">
                    </div>
                    <div>
                        <label for="deposit_notes" class="block text-xs font-bold text-slate-700 mb-1.5">Notes (optional)</label>
                        <textarea name="notes" id="deposit_notes" rows="2" maxlength="1000" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm" placeholder="Internal transaction note">{{ old('notes') }}</textarea>
                    </div>
                    <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                        <button type="button" onclick="document.getElementById('deposit-modal').classList.add('hidden')" class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition-colors shadow-2xs text-center">Cancel</button>
                        <button type="submit" class="w-full sm:w-auto inline-flex justify-center items-center px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm transition-all focus:ring-2 focus:ring-blue-500">
                            <i class="fas fa-check-circle mr-1.5"></i> Confirm Deposit
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
(function() {
    var sel = document.getElementById('deposit_bank_id');
    var balEl = document.getElementById('deposit-bank-balance');
    if (sel && balEl) {
        function update() {
            var opt = sel.options[sel.selectedIndex];
            if (opt && opt.value) {
                var b = opt.getAttribute('data-balance');
                if (b != null && b !== '') {
                    balEl.classList.remove('hidden');
                    balEl.querySelector('span').textContent = parseFloat(b).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                } else balEl.classList.add('hidden');
            } else balEl.classList.add('hidden');
        }
        sel.addEventListener('change', update);
        update();
    }
})();
</script>
