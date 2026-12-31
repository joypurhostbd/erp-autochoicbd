@php
    $customerService = app(\App\Modules\Crm\Services\CustomerService::class);
    $displayPoints = $actualLoyaltyPoints ?? $customer->loyalty_points;
    $walletSummary = $customer->getWalletSummary();
    $actualPointsValue = $customerService->calculateAmountFromPoints((float) $displayPoints);
    $storeCreditBalance = (float) $walletSummary['store_credit_balance'];
    $refundOwed = (float) ($walletSummary['refund_owed'] ?? 0);
    $totalDue = (float) $walletSummary['total_due'];
    $walletBalance = $storeCreditBalance + $refundOwed - $totalDue;
    $spendableAvailable = max(0.0, $storeCreditBalance + $refundOwed) + $actualPointsValue;
    $redeemRate = $customerService->getPointsRedeemRate();
    $hasStoreCreditModule = function_exists('tenant') && optional(tenant())->hasModule('store-credit');
    $adjustmentPool = \Illuminate\Support\Facades\Schema::hasTable('customer_adjustment_pools')
        ? \App\Modules\Crm\Models\CustomerAdjustmentPool::where('customer_id', $customer->id)->first()
        : null;
    $adjustmentPoolAvailable = (float) ($adjustmentPool?->available_amount ?? 0);
@endphp
<div class="bg-white rounded-xl shadow-2xs border border-slate-200/90 p-6">
    <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-orange-50 text-orange-600 rounded-xl flex items-center justify-center border border-orange-100 shadow-2xs">
                <i class="fas fa-wallet text-sm"></i>
            </div>
            <div>
                <h2 class="text-base font-bold text-slate-900">Wallet &amp; Credit Balance</h2>
                <p class="text-2xs text-slate-500">Store credit, refunds, and due accounts</p>
            </div>
        </div>
        @if($hasStoreCreditModule && auth()->user()?->hasPermission('customers.view'))
        <a href="{{ route('store-credit.index', $customer) }}" class="text-xs font-semibold text-orange-600 hover:text-orange-800 transition-colors">History</a>
        @endif
    </div>
    <dl class="space-y-3.5 text-xs">
        <div>
            <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Store Credit Balance</dt>
            <dd class="mt-0.5 text-lg font-bold text-emerald-700 font-mono">{{ number_format($storeCreditBalance, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
        </div>
        @if(array_key_exists('due_balance', $customer->getAttributes()) || isset($customer->due_balance))
        @php $customerDueBalance = (float) ($customer->due_balance ?? 0); @endphp
        <div class="pt-3 border-t border-slate-100">
            <div class="flex items-center justify-between">
                <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Opening / Direct Due</dt>
                @if(auth()->user()?->hasPermission('customers.edit'))
                <button type="button" onclick="openAddCustomerDueModal()" class="text-2xs font-bold text-orange-600 hover:text-orange-800 transition-colors flex items-center gap-1 cursor-pointer">
                    <i class="fas fa-plus-circle text-3xs"></i> Add / Adjust
                </button>
                @endif
            </div>
            <dd class="mt-1 flex items-center justify-between gap-2 flex-wrap">
                <span class="text-lg font-bold text-amber-700 font-mono">{{ number_format($customerDueBalance, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
            </dd>
        </div>
        @endif
        @if($refundOwed > 0)
        <div class="pt-3 border-t border-slate-100">
            <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Refund Payout Claim</dt>
            <dd class="mt-0.5 flex items-center justify-between gap-2 flex-wrap">
                <span class="text-lg font-bold text-teal-700 font-mono">{{ number_format($refundOwed, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                @if($hasStoreCreditModule && auth()->user()?->hasPermission('customers.edit'))
                <a href="{{ route('store-credit.refund-payout.create', $customer) }}" class="text-2xs font-bold text-teal-700 hover:text-teal-900"><i class="fas fa-check-double mr-1"></i> Disburse</a>
                @endif
            </dd>
        </div>
        @endif
        <div class="pt-3 border-t border-slate-100">
            <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Total Outstanding Due</dt>
            <dd class="mt-0.5 flex items-center justify-between gap-2 flex-wrap">
                <span class="text-lg font-bold {{ $totalDue > 0 ? 'text-rose-600' : 'text-slate-800' }} font-mono">{{ number_format($totalDue, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                <div class="flex items-center gap-1.5 flex-wrap">
                    @if($totalDue > 0 && auth()->user()?->hasPermission('customers.edit'))
                    <button type="button" onclick="openDueAmountPaymentModal('smart_all')" class="inline-flex items-center px-3 py-1.5 text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 rounded-lg shadow-2xs transition-colors cursor-pointer" title="Collect customer due payment (FIFO invoices & opening balance)">
                        <i class="fas fa-hand-holding-dollar mr-1.5"></i> Collect Due
                    </button>
                    <button type="button" onclick="if(typeof openDueReminderModal === 'function'){openDueReminderModal();}else{document.getElementById('dueReminderModal')?.classList.remove('hidden');}" class="inline-flex items-center px-2.5 py-1 text-2xs font-bold text-white bg-purple-700 hover:bg-purple-800 rounded-lg shadow-2xs transition-colors cursor-pointer">
                        <i class="fas fa-paper-plane mr-1 text-3xs"></i> Send Reminder
                    </button>
                    @endif
                </div>
            </dd>
        </div>
        @if($adjustmentPoolAvailable > 0)
        <div class="pt-3 border-t border-slate-100">
            <div class="flex items-center justify-between">
                <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Adjustment Pool (Settlement)</dt>
                <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-3xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">Tracked</span>
            </div>
            <dd class="mt-0.5 flex items-center justify-between gap-2 flex-wrap">
                <span class="text-lg font-bold text-purple-700 font-mono">{{ number_format($adjustmentPoolAvailable, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
            </dd>
            <p class="mt-0.5 text-3xs text-slate-400">Available under-payment difference tracked for future return offsets</p>
        </div>
        @endif
        <div class="pt-3 border-t border-slate-100">
            <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Net Position (Credit &minus; Due)</dt>
            <dd class="mt-0.5 text-lg font-bold {{ $walletBalance >= 0 ? 'text-emerald-700' : 'text-amber-700' }} font-mono">{{ number_format($walletBalance, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
            <p class="mt-0.5 text-3xs text-slate-400">Available credit less total unpaid receivables</p>
        </div>
        <div class="pt-3 border-t border-slate-100">
            <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Spendable Available Funds</dt>
            <dd class="mt-0.5 text-xl font-bold text-slate-900 font-mono">{{ number_format($spendableAvailable, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
            <p class="mt-0.5 text-3xs text-slate-400">Store Credit + Loyalty Value for shopping</p>
        </div>
        @if($hasStoreCreditModule && auth()->user()?->hasPermission('customers.edit'))
        <div class="pt-4 border-t border-slate-100 flex items-center gap-2">
            <a href="{{ route('store-credit.create', $customer) }}" class="flex-1 inline-flex items-center justify-center px-3 py-2 rounded-xl text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 shadow-xs transition-colors">
                <i class="fas fa-plus mr-1.5 text-3xs"></i> Add Credit
            </a>
            <a href="{{ route('store-credit.edit', $customer) }}" class="flex-1 inline-flex items-center justify-center px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition-colors">
                <i class="fas fa-sliders mr-1.5 text-3xs"></i> Adjust
            </a>
        </div>
        @endif
    </dl>
</div>
