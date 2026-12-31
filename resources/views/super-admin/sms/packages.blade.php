@extends('layouts.super-admin')

@section('title', 'SMS Reseller Engine & Wallet Management')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">SMS Reseller &amp; Wallet Fleet</h1>
            <p class="text-xs text-slate-500 mt-0.5">Manage SMS credit packages, tenant wallet balances, manual top-ups, and global delivery ledger.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="openModal('create-pkg-modal')" class="inline-flex items-center justify-center rounded-xl bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 text-xs font-bold shadow-xs transition-colors cursor-pointer">
                <i class="fas fa-plus mr-1.5"></i> Create SMS Package
            </button>
            <button type="button" onclick="openModal('adjust-wallet-modal')" class="inline-flex items-center justify-center rounded-xl bg-slate-900 hover:bg-slate-800 text-white px-4 py-2 text-xs font-bold shadow-xs transition-colors cursor-pointer">
                <i class="fas fa-sliders mr-1.5"></i> Adjust Tenant Wallet
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <i class="fas fa-check-circle text-emerald-600"></i>
                <span class="font-semibold">{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <div class="font-bold flex items-center gap-1.5">
                <i class="fas fa-exclamation-circle text-rose-600"></i>
                <span>Please fix the following issues:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-700 pl-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Active SMS Packages Grid -->
    <div>
        <h2 class="text-sm font-bold text-slate-900 mb-3">Published SMS Packages (Tenant Marketplace)</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @forelse($packages as $pkg)
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-5 hover:border-slate-300 transition-all flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-slate-900">{{ $pkg->name }}</span>
                        @if($pkg->is_active)
                            <span class="px-2 py-0.5 text-3xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full">Active</span>
                        @else
                            <span class="px-2 py-0.5 text-3xs font-bold bg-slate-100 text-slate-600 border border-slate-200 rounded-full">Inactive</span>
                        @endif
                    </div>
                    <div class="flex items-baseline mb-3">
                        <span class="text-2xl font-bold font-mono text-slate-900">{{ number_format($pkg->credits) }}</span>
                        <span class="text-xs text-slate-500 ml-1.5 font-medium">Credits</span>
                    </div>
                    <div class="p-2.5 bg-slate-50 rounded-lg text-xs space-y-1 font-mono text-slate-700 mb-3">
                        <div class="flex justify-between">
                            <span>Price:</span>
                            <strong>৳ {{ number_format((float) $pkg->price, 2) }}</strong>
                        </div>
                        <div class="flex justify-between text-2xs text-slate-500">
                            <span>Rate / SMS:</span>
                            <span>৳ {{ number_format((float) $pkg->cost_per_sms, 4) }}</span>
                        </div>
                        <div class="flex justify-between text-2xs pt-1.5 border-t border-slate-200/60">
                            <span class="text-orange-700 font-bold font-sans">Tier Slab:</span>
                            <span class="text-orange-900 font-bold">
                                ৳ {{ number_format((float) ($pkg->min_amount ?? 0), 0) }} — {{ $pkg->max_amount ? '৳ ' . number_format((float) $pkg->max_amount, 0) : 'Unlimited' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                    <button type="button" 
                            onclick="openEditPkgModal({{ $pkg->id }}, '{{ addslashes($pkg->name) }}', {{ $pkg->credits }}, {{ $pkg->price }}, {{ $pkg->cost_per_sms }}, {{ $pkg->is_active ? 'true' : 'false' }}, {{ (float) ($pkg->min_amount ?? 0) }}, {{ $pkg->max_amount ? (float) $pkg->max_amount : 'null' }})"
                            class="text-2xs font-bold text-slate-700 hover:text-orange-600 transition-colors">
                        <i class="fas fa-edit mr-1"></i> Edit
                    </button>
                    <form method="POST" action="{{ route('super-admin.sms-packages.destroy', $pkg->id) }}" onsubmit="return confirm('Are you sure you want to delete this SMS package?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-2xs font-bold text-rose-600 hover:text-rose-800 transition-colors">
                            <i class="fas fa-trash-alt mr-1"></i> Delete
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="col-span-full bg-white rounded-xl border border-slate-200 p-8 text-center text-xs text-slate-400">
                No SMS packages published yet. Click "Create SMS Package" to add your first reseller bundle.
            </div>
            @endforelse
        </div>
    </div>

    <!-- Tenant SMS Wallet Fleet Table -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-700 border border-orange-200 flex items-center justify-center font-bold text-sm">
                    <i class="fas fa-wallet"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tenant SMS Wallets</h3>
                    <p class="text-xs text-slate-500">Live credit balances and usage tracking per tenant store</p>
                </div>
            </div>
        </div>

        @if($wallets->isEmpty())
            <div class="px-6 py-8 text-center text-slate-400 text-xs">
                No tenant SMS wallets provisioned yet.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/90">
                        <tr>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Tenant Store</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Available Balance</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Total Used</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Total Credited</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($wallets as $w)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="px-5 py-3 font-bold text-slate-900 font-mono">
                                {{ $w->tenant_id }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-bold {{ $w->balance_credits > 50 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ number_format($w->balance_credits) }} SMS
                            </td>
                            <td class="px-5 py-3 text-right font-mono text-slate-600">
                                {{ number_format($w->total_used) }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono text-slate-600">
                                {{ number_format($w->total_credited) }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <button type="button" 
                                        onclick="openTopupModal('{{ $w->tenant_id }}')"
                                        class="inline-flex items-center px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-2xs font-bold border border-slate-200 transition-colors">
                                    <i class="fas fa-plus mr-1"></i> Top-up
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-slate-100 bg-slate-50">
                {{ $wallets->links() }}
            </div>
        @endif
    </div>

    <!-- Recent Global SMS Delivery & Recharge Ledger -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 flex items-center justify-center font-bold text-sm">
                    <i class="fas fa-list-check"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Recent Global SMS Transactions</h3>
                    <p class="text-xs text-slate-500">Live platform credit and debit log across all stores</p>
                </div>
            </div>
        </div>

        @if($recentTransactions->isEmpty())
            <div class="px-6 py-8 text-center text-slate-400 text-xs">
                No recent SMS transactions recorded yet.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/90">
                        <tr>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Date &amp; Time</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Tenant Store</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Type</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">SMS Credits</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Balance After</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Description / Reference</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($recentTransactions as $tx)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="px-5 py-3 text-slate-500 font-mono text-2xs whitespace-nowrap">
                                {{ $tx->created_at ? $tx->created_at->format('M d, Y h:i A') : 'N/A' }}
                            </td>
                            <td class="px-5 py-3 font-bold text-slate-900 font-mono">
                                {{ $tx->tenant_id }}
                            </td>
                            <td class="px-5 py-3">
                                @if($tx->type === 'credit')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-3xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        + Recharge
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-3xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                        - Sent SMS
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-bold {{ $tx->type === 'credit' ? 'text-emerald-700' : 'text-slate-800' }}">
                                {{ $tx->type === 'credit' ? '+' : '-' }}{{ number_format(abs($tx->credits)) }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-bold text-slate-700">
                                {{ number_format($tx->balance_after) }}
                            </td>
                            <td class="px-5 py-3 text-slate-600 text-2xs">
                                {{ $tx->description ?: ($tx->reference_id ?: 'Platform Gateway') }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Create Package Modal -->
    <div id="create-pkg-modal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <h3 class="text-base font-bold text-slate-900">Create New SMS Package</h3>
                <button type="button" onclick="closeModal('create-pkg-modal')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('super-admin.sms-packages.store') }}" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Package Name</label>
                    <input type="text" name="name" required placeholder="e.g. Starter Pack" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Credits (Number of SMS)</label>
                    <input type="number" name="credits" required min="10" placeholder="500" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Price (BDT ৳)</label>
                        <input type="number" step="0.01" name="price" required min="0" placeholder="200.00" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Rate / SMS (Optional)</label>
                        <input type="number" step="0.0001" name="cost_per_sms" min="0" placeholder="Auto-calculated" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Min Recharge Amount (৳)</label>
                        <input type="number" step="0.01" name="min_amount" value="0" min="0" placeholder="e.g. 10.00" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Max Recharge Amount (৳)</label>
                        <input type="number" step="0.01" name="max_amount" min="0" placeholder="e.g. 499 (Blank=No Limit)" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="is_active" id="pkg_active" value="1" checked class="rounded border-slate-300 text-orange-600 mr-2">
                    <label for="pkg_active" class="font-medium text-slate-700">Active &amp; Available in Marketplace</label>
                </div>
                <div class="pt-3 border-t border-slate-100 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('create-pkg-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold shadow-xs">Save Package</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Package Modal -->
    <div id="edit-pkg-modal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <h3 class="text-base font-bold text-slate-900">Edit SMS Package</h3>
                <button type="button" onclick="closeModal('edit-pkg-modal')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="edit-pkg-form" method="POST" action="" class="space-y-4 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Package Name</label>
                    <input type="text" name="name" id="edit_pkg_name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Credits (Number of SMS)</label>
                    <input type="number" name="credits" id="edit_pkg_credits" required min="10" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Price (BDT ৳)</label>
                        <input type="number" step="0.01" name="price" id="edit_pkg_price" required min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Rate / SMS (Optional)</label>
                        <input type="number" step="0.0001" name="cost_per_sms" id="edit_pkg_cost_per_sms" min="0" placeholder="Auto" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Min Recharge Amount (৳)</label>
                        <input type="number" step="0.01" name="min_amount" id="edit_pkg_min_amount" min="0" placeholder="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Max Recharge Amount (৳)</label>
                        <input type="number" step="0.01" name="max_amount" id="edit_pkg_max_amount" min="0" placeholder="Blank for Unlimited" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="is_active" id="edit_pkg_active" value="1" class="rounded border-slate-300 text-orange-600 mr-2">
                    <label for="edit_pkg_active" class="font-medium text-slate-700">Active &amp; Available in Marketplace</label>
                </div>
                <div class="pt-3 border-t border-slate-100 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('edit-pkg-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold shadow-xs">Update Package</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Adjust / Topup Modal -->
    <div id="adjust-wallet-modal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <h3 class="text-base font-bold text-slate-900">Adjust Tenant SMS Wallet</h3>
                <button type="button" onclick="closeModal('adjust-wallet-modal')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('super-admin.sms-wallets.adjust') }}" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Target Tenant Store</label>
                    <select name="tenant_id" id="modal_tenant_select" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <option value="">Select Tenant</option>
                        @foreach($tenants as $t)
                            <option value="{{ $t->id }}">{{ $t->id }} ({{ $t->admin_name ?: 'No Name' }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Credit Adjustment (Use positive to add, negative to deduct)</label>
                    <input type="number" name="credits" required placeholder="e.g. 500 or -100" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Reason / Reference Note</label>
                    <input type="text" name="notes" placeholder="e.g. Complimentary signup bonus" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div class="pt-3 border-t border-slate-100 flex justify-end space-x-2">
                    <button type="button" onclick="closeModal('adjust-wallet-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold shadow-xs">Apply Adjustment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openModal(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'flex';
    }

    function closeModal(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    }

    function openTopupModal(tenantId) {
        document.getElementById('modal_tenant_select').value = tenantId;
        openModal('adjust-wallet-modal');
    }

    function openEditPkgModal(id, name, credits, price, costPerSms, isActive, minAmount, maxAmount) {
        document.getElementById('edit-pkg-form').action = "{{ url('super-admin/sms-packages') }}/" + id;
        document.getElementById('edit_pkg_name').value = name;
        document.getElementById('edit_pkg_credits').value = credits;
        document.getElementById('edit_pkg_price').value = price;
        document.getElementById('edit_pkg_cost_per_sms').value = costPerSms;
        document.getElementById('edit_pkg_min_amount').value = (minAmount !== undefined && minAmount !== null) ? minAmount : 0;
        document.getElementById('edit_pkg_max_amount').value = (maxAmount !== undefined && maxAmount !== null) ? maxAmount : '';
        document.getElementById('edit_pkg_active').checked = Boolean(isActive);
        openModal('edit-pkg-modal');
    }
</script>
@endsection
