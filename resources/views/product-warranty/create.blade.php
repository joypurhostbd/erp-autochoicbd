@extends('layouts.app')

@section('title', 'Register warranty')

@section('content')
<div class="min-h-screen bg-slate-50/60">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <nav class="flex items-center gap-2 text-sm text-slate-500 mb-6">
            <a href="{{ route('dashboard') }}" class="hover:text-orange-600 font-medium">Dashboard</a>
            <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
            <a href="{{ route('product-warranty.index') }}" class="hover:text-orange-600 font-medium">Product Warranty</a>
            <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
            <span class="text-slate-700 font-medium">Register warranty</span>
        </nav>

        <h1 class="text-2xl font-semibold text-slate-900 tracking-tight mb-2">Register product warranty</h1>
        <p class="text-sm text-slate-500 mb-8">When selling a product with warranty, provide the details below. Warranty valid date is used when processing returns.</p>

        @if(isset($salesOrder) && $salesOrder)
        <div class="mb-6 rounded-xl bg-slate-50 border border-slate-200 px-4 py-3 text-sm text-slate-700">
            <span class="font-medium">Linking to sales order:</span> <a href="{{ route('sales-orders.show', $salesOrder) }}" class="text-orange-600 hover:text-orange-700 font-mono">{{ $salesOrder->order_number }}</a>
            @if($salesOrder->customer)<span class="text-slate-500"> — {{ $salesOrder->customer->name }}</span>@endif
        </div>
        @endif

        @if($errors->any())
        <div class="mb-6 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc list-inside space-y-1">{{ implode('', array_map(fn($e) => "<li>$e</li>", $errors->all())) }}</ul>
        </div>
        @endif

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
            <form action="{{ route('product-warranty.store') }}" method="POST" class="p-6 space-y-6" id="warranty-form">
                @csrf
                @if(!empty($salesOrderId))
                <input type="hidden" name="sales_order_id" value="{{ $salesOrderId }}">
                @endif

                <div>
                    <label for="product_id" class="block text-sm font-medium text-slate-700 mb-1">Product (optional)</label>
                    <select id="product_id" name="product_id" class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">
                        <option value="">— Type product name below —</option>
                        @foreach($products ?? [] as $p)
                        <option value="{{ $p->id }}" data-name="{{ e($p->name) }}" data-warranty="{{ e($p->warranty ?? '') }}">{{ $p->name }}@if($p->sku) ({{ $p->sku }})@endif</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="product_name" class="block text-sm font-medium text-slate-700 mb-1">Product name <span class="text-red-500">*</span></label>
                    <input type="text" id="product_name" name="product_name" value="{{ old('product_name') }}" required placeholder="e.g. Laptop XYZ" class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-slate-700 mb-1">Warranty start date <span class="text-red-500">*</span></label>
                        <input type="date" id="start_date" name="start_date" value="{{ old('start_date', now()->format('Y-m-d')) }}" required class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">
                    </div>
                    <div>
                        <label for="end_date" class="block text-sm font-medium text-slate-700 mb-1">Warranty valid until <span class="text-red-500">*</span></label>
                        <input type="date" id="end_date" name="end_date" value="{{ old('end_date') }}" required class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">
                    </div>
                </div>

                <div>
                    <label for="warranty_type" class="block text-sm font-medium text-slate-700 mb-1">Warranty type</label>
                    <input type="text" id="warranty_type" name="warranty_type" value="{{ old('warranty_type') }}" placeholder="e.g. Standard 1 year, Manufacturer" class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">
                </div>

                <div>
                    <label for="serial_imei" class="block text-sm font-medium text-slate-700 mb-1">Serial / IMEI</label>
                    <input type="text" id="serial_imei" name="serial_imei" value="{{ old('serial_imei') }}" placeholder="Optional" class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">
                </div>

                <div>
                    <label for="customer_id" class="block text-sm font-medium text-slate-700 mb-1">Customer</label>
                    <select id="customer_id" name="customer_id" class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">
                        <option value="">— Optional —</option>
                        @foreach(\App\Modules\Crm\Models\Customer::orderBy('name')->get() as $c)
                        <option value="{{ $c->id }}" {{ old('customer_id', $customerId ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">Notes</label>
                    <textarea id="notes" name="notes" rows="2" placeholder="Optional" class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">{{ old('notes') }}</textarea>
                </div>

                <div class="flex flex-wrap gap-3 pt-4 border-t border-slate-100">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-orange-700">Save warranty</button>
                    <a href="{{ !empty($salesOrderId) ? route('sales-orders.show', $salesOrderId) : route('product-warranty.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var productSelect = document.getElementById('product_id');
    var productName = document.getElementById('product_name');
    var warrantyType = document.getElementById('warranty_type');
    if (productSelect && productName) {
        productSelect.addEventListener('change', function() {
            var opt = this.options[this.selectedIndex];
            if (opt && opt.value) {
                productName.value = opt.getAttribute('data-name') || opt.textContent.trim().split(' (')[0];
                if (warrantyType && opt.getAttribute('data-warranty')) warrantyType.value = opt.getAttribute('data-warranty') || '';
            }
        });
    }
});
</script>
@endsection
