<div id="add-cash-modal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-sm" aria-modal="true" role="dialog">
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="relative w-full max-w-md rounded-2xl border border-slate-200/80 bg-white shadow-2xl overflow-hidden">
            <!-- Modal Header -->
            <div class="px-6 py-4.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-200/80 flex items-center justify-center flex-shrink-0 shadow-2xs">
                        <i class="fas fa-plus text-base"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900 tracking-tight">Add Cash to Till</h2>
                        <p class="text-xs text-slate-500 font-medium">Inject Cash into Store / Cash Register</p>
                    </div>
                </div>
                <button type="button" onclick="document.getElementById('add-cash-modal').classList.add('hidden')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors" aria-label="Close">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 space-y-4">
                <form action="{{ route('banks.store-add-cash') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_form" value="add_cash">
                    @if(($warehouses ?? collect())->count() > 1)
                    <div>
                        <label for="add_cash_warehouse_id" class="block text-xs font-bold text-slate-700 mb-1.5">Till / Destination Warehouse</label>
                        <select name="warehouse_id" id="add_cash_warehouse_id" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm">
                            @foreach($warehouses ?? [] as $w)
                                <option value="{{ $w->id }}" {{ ($defaultWarehouseId ?? null) == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @else
                    <input type="hidden" name="warehouse_id" value="{{ $defaultWarehouseId ?? '' }}">
                    @endif
                    <div>
                        <label for="add_cash_amount" class="block text-xs font-bold text-slate-700 mb-1.5">Amount ({{ $storeCurrency ?? 'BDT' }}) <span class="text-rose-500">*</span></label>
                        <input type="number" name="amount" id="add_cash_amount" value="{{ old('amount') }}" step="0.01" min="0.01" required class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm" placeholder="0.00">
                    </div>
                    <div>
                        <label for="add_cash_date" class="block text-xs font-bold text-slate-700 mb-1.5">Date & Time <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" name="transferred_at" id="add_cash_date" value="{{ old('transferred_at', date('Y-m-d\TH:i')) }}" required class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm">
                    </div>
                    <div>
                        <label for="add_cash_notes" class="block text-xs font-bold text-slate-700 mb-1.5">Notes (optional)</label>
                        <textarea name="notes" id="add_cash_notes" rows="2" maxlength="1000" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm" placeholder="e.g. Initial float / cash injection from safe">{{ old('notes') }}</textarea>
                    </div>
                    <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                        <button type="button" onclick="document.getElementById('add-cash-modal').classList.add('hidden')" class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition-colors shadow-2xs text-center">Cancel</button>
                        <button type="submit" class="w-full sm:w-auto inline-flex justify-center items-center px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition-all focus:ring-2 focus:ring-emerald-500">
                            <i class="fas fa-plus-circle mr-1.5"></i> Add Cash
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
