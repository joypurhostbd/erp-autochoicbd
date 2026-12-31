@extends('layouts.super-admin')

@section('title', 'AI & Image Optimizer Packages & Wallet Management')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">AI &amp; Image Optimizer Fleet</h1>
            <p class="text-xs text-slate-500 mt-0.5">Manage Image credit packages, tenant wallet balances, manual adjustments, and AI processing usage.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="openModal('create-pkg-modal')" class="inline-flex items-center justify-center rounded-xl bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 text-xs font-bold shadow-xs transition-colors cursor-pointer">
                <i class="fas fa-plus mr-1.5"></i> Create Image Package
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

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <i class="fas fa-exclamation-circle text-rose-600"></i>
                <span class="font-semibold">{{ session('error') }}</span>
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

    <!-- Active Image Packages Grid -->
    <div>
        <h2 class="text-sm font-bold text-slate-900 mb-3">Published Image Packages (Tenant Marketplace)</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @forelse($packages as $pkg)
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-5 hover:border-slate-300 transition-all flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-slate-900">{{ $pkg->name }}</span>
                        <div class="flex items-center gap-1">
                            @if($pkg->badge)
                                <span class="px-2 py-0.5 text-3xs font-bold bg-amber-50 text-amber-700 border border-amber-200 rounded-full">{{ $pkg->badge }}</span>
                            @endif
                            @if($pkg->is_active)
                                <span class="px-2 py-0.5 text-3xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full">Active</span>
                            @else
                                <span class="px-2 py-0.5 text-3xs font-bold bg-slate-100 text-slate-600 border border-slate-200 rounded-full">Inactive</span>
                            @endif
                        </div>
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
                            <span>Rate / Image:</span>
                            <span>৳ {{ number_format((float) $pkg->effective_rate, 4) }}</span>
                        </div>
                    </div>
                    @if(!empty($pkg->features) && is_array($pkg->features))
                        <ul class="text-3xs text-slate-600 space-y-1 mb-3">
                            @foreach($pkg->features as $feat)
                                <li class="flex items-center gap-1">
                                    <i class="fas fa-check text-emerald-500"></i>
                                    <span>{{ $feat }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                    <button type="button" 
                            onclick="openEditPkgModal({{ $pkg->id }}, '{{ addslashes($pkg->name) }}', {{ $pkg->credits }}, {{ $pkg->price }}, {{ $pkg->cost_per_image }}, '{{ addslashes($pkg->badge ?? '') }}', {{ $pkg->is_active ? 'true' : 'false' }}, {{ $pkg->sort_order }})"
                            class="text-2xs font-bold text-slate-700 hover:text-orange-600 transition-colors cursor-pointer">
                        <i class="fas fa-edit mr-1"></i> Edit
                    </button>
                    <form method="POST" action="{{ route('super-admin.image-packages.destroy', $pkg->id) }}" onsubmit="return confirm('Are you sure you want to delete this package?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-2xs font-bold text-rose-600 hover:text-rose-800 transition-colors cursor-pointer">
                            <i class="fas fa-trash-alt mr-1"></i> Delete
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="col-span-full bg-white rounded-xl border border-slate-200 p-8 text-center text-xs text-slate-400">
                No Image packages published yet. Click "Create Image Package" to add your first bundle.
            </div>
            @endforelse
        </div>
    </div>

    <!-- Tenant Wallet Fleet Overview Table -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Tenant Image Wallet Fleet</h2>
                <p class="text-xs text-slate-500">Live credit balance, usage stats, and manual top-up controls across all tenant accounts.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200/80 text-slate-600 text-3xs uppercase font-bold tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Tenant</th>
                        <th class="py-3 px-4">Credit Balance</th>
                        <th class="py-3 px-4">Total Used</th>
                        <th class="py-3 px-4">Total Credited</th>
                        <th class="py-3 px-4">Effective Rate</th>
                        <th class="py-3 px-4">Last Activity</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($wallets as $wallet)
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="py-3 px-4">
                            <div class="font-bold text-slate-900 font-mono">{{ $wallet->tenant_id }}</div>
                            <div class="text-3xs text-slate-400">{{ $wallet->tenant->name ?? 'N/A' }}</div>
                        </td>
                        <td class="py-3 px-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold font-mono {{ $wallet->balance_credits > 10 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                {{ number_format($wallet->balance_credits) }}
                            </span>
                        </td>
                        <td class="py-3 px-4 font-mono text-slate-500">{{ number_format($wallet->total_used) }}</td>
                        <td class="py-3 px-4 font-mono text-slate-500">{{ number_format($wallet->total_credited) }}</td>
                        <td class="py-3 px-4 font-mono text-slate-500">৳ {{ number_format((float) $wallet->getEffectiveRate(), 2) }}</td>
                        <td class="py-3 px-4 text-3xs text-slate-400">{{ $wallet->updated_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="py-3 px-4 text-right">
                            <button type="button" onclick="openAdjustForTenant('{{ $wallet->tenant_id }}')" class="text-2xs font-bold text-orange-600 hover:text-orange-800 cursor-pointer">
                                <i class="fas fa-plus-circle mr-1"></i> Quick Add
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-xs text-slate-400">No tenant image wallets initialized yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($wallets->hasPages())
        <div class="p-3 border-t border-slate-100">
            {{ $wallets->links() }}
        </div>
        @endif
    </div>

    <!-- Recent Global Transaction Ledger -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">Recent Global Transaction Ledger</h2>
            <p class="text-xs text-slate-500">Live audit trail of credit deductions, bKash purchases, and adjustments.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200/80 text-slate-600 text-3xs uppercase font-bold tracking-wider">
                    <tr>
                        <th class="py-3 px-4">ID</th>
                        <th class="py-3 px-4">Tenant</th>
                        <th class="py-3 px-4">Type</th>
                        <th class="py-3 px-4">Credits</th>
                        <th class="py-3 px-4">Balance After</th>
                        <th class="py-3 px-4">Amount</th>
                        <th class="py-3 px-4">Description</th>
                        <th class="py-3 px-4">Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($recentTransactions as $tx)
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="py-3 px-4 font-mono text-3xs text-slate-400">#{{ $tx->id }}</td>
                        <td class="py-3 px-4 font-bold font-mono text-slate-900">{{ $tx->tenant_id }}</td>
                        <td class="py-3 px-4">
                            @if($tx->type === 'credit')
                                <span class="px-2 py-0.5 text-3xs font-bold bg-emerald-50 text-emerald-700 rounded-full">Credit</span>
                            @else
                                <span class="px-2 py-0.5 text-3xs font-bold bg-rose-50 text-rose-700 rounded-full">Debit</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 font-mono font-bold {{ $tx->type === 'credit' ? 'text-emerald-600' : 'text-slate-900' }}">
                            {{ $tx->type === 'credit' ? '+' : '-' }}{{ number_format($tx->credits) }}
                        </td>
                        <td class="py-3 px-4 font-mono text-slate-500">{{ number_format($tx->balance_after) }}</td>
                        <td class="py-3 px-4 font-mono">৳ {{ number_format((float) $tx->amount, 2) }}</td>
                        <td class="py-3 px-4 text-3xs text-slate-600">{{ $tx->description ?? 'N/A' }}</td>
                        <td class="py-3 px-4 text-3xs text-slate-400">{{ $tx->created_at?->diffForHumans() ?? 'N/A' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="p-8 text-center text-xs text-slate-400">No transactions recorded yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Create Image Package -->
<div id="create-pkg-modal" style="display: none;" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-sm font-bold text-slate-900">Create Image Package</h3>
            <button type="button" onclick="closeModal('create-pkg-modal')" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('super-admin.image-packages.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Package Name</label>
                <input type="text" name="name" required placeholder="e.g. Starter 50 Pack" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Credits (Images)</label>
                    <input type="number" name="credits" required min="1" placeholder="50" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Price (BDT)</label>
                    <input type="number" step="0.01" name="price" required min="0" placeholder="250.00" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Badge (optional)</label>
                    <input type="text" name="badge" placeholder="Popular, Best Value" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Sort Order</label>
                    <input type="number" name="sort_order" value="0" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
                </div>
            </div>
            <label class="flex items-center gap-2 pt-1 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                <span class="font-bold text-slate-700">Active (Visible in tenant marketplace)</span>
            </label>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('create-pkg-modal')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold cursor-pointer">Create Package</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Image Package -->
<div id="edit-pkg-modal" style="display: none;" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-sm font-bold text-slate-900">Edit Image Package</h3>
            <button type="button" onclick="closeModal('edit-pkg-modal')" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="edit-pkg-form" method="POST" action="" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-bold text-slate-700 mb-1">Package Name</label>
                <input type="text" id="edit-pkg-name" name="name" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Credits</label>
                    <input type="number" id="edit-pkg-credits" name="credits" required min="1" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Price (BDT)</label>
                    <input type="number" step="0.01" id="edit-pkg-price" name="price" required min="0" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Badge</label>
                    <input type="text" id="edit-pkg-badge" name="badge" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Sort Order</label>
                    <input type="number" id="edit-pkg-sort-order" name="sort_order" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
                </div>
            </div>
            <label class="flex items-center gap-2 pt-1 cursor-pointer">
                <input type="checkbox" id="edit-pkg-active" name="is_active" value="1" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                <span class="font-bold text-slate-700">Active</span>
            </label>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('edit-pkg-modal')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold cursor-pointer">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Adjust Tenant Wallet -->
<div id="adjust-wallet-modal" style="display: none;" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-sm font-bold text-slate-900">Adjust Tenant Image Wallet</h3>
            <button type="button" onclick="closeModal('adjust-wallet-modal')" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('super-admin.image-wallets.adjust') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Target Tenant</label>
                <select id="adjust-tenant-id" name="tenant_id" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
                    <option value="">Select Tenant</option>
                    @foreach($tenants as $t)
                        <option value="{{ $t->id }}">{{ $t->id }} ({{ $t->name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Credits to Add (positive integer)</label>
                <input type="number" name="credits" required min="1" placeholder="e.g. 50" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Reason / Note</label>
                <input type="text" name="notes" placeholder="e.g. Welcome bonus or promotional credit" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-orange-500 focus:outline-none">
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('adjust-wallet-modal')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer">Submit Adjustment</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'flex';
}
function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
}
function openEditPkgModal(id, name, credits, price, costPerImage, badge, isActive, sortOrder) {
    document.getElementById('edit-pkg-form').action = "{{ url('super-admin/image-packages') }}/" + id;
    document.getElementById('edit-pkg-name').value = name;
    document.getElementById('edit-pkg-credits').value = credits;
    document.getElementById('edit-pkg-price').value = price;
    document.getElementById('edit-pkg-badge').value = badge || '';
    document.getElementById('edit-pkg-sort-order').value = sortOrder || 0;
    document.getElementById('edit-pkg-active').checked = isActive;
    openModal('edit-pkg-modal');
}
function openAdjustForTenant(tenantId) {
    const sel = document.getElementById('adjust-tenant-id');
    if (sel) sel.value = tenantId;
    openModal('adjust-wallet-modal');
}
</script>
@endsection
