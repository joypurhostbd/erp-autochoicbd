@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Create Purchase Order</h1>
    <form method="POST" action="{{ route('purchase.store') }}">
        @csrf
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div>
                <label class="block text-sm font-medium">Supplier *</label>
                <select name="supplier_id" required class="w-full border rounded p-2">
                    <option value="">-- Select Supplier --</option>
                    @foreach(\App\Modules\Purchase\Models\Supplier::where('is_active', true)->get() as $supplier)
                        <option value="{{ $supplier->id }}">{{ $supplier->name }} ({{ $supplier->company_name ?? '' }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Warehouse</label>
                <select name="warehouse_id" class="w-full border rounded p-2">
                    <option value="">-- Default Warehouse --</option>
                    @foreach(\App\Modules\Inventory\Models\Warehouse::where('is_active', true)->get() as $wh)
                        <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Expected Delivery Date</label>
                <input type="date" name="expected_delivery_date" class="w-full border rounded p-2">
            </div>
        </div>

        <h2 class="font-bold text-lg mb-3">Order Items</h2>
        <div class="border rounded p-4 mb-6 bg-gray-50 grid grid-cols-4 gap-4">
            <div>
                <label class="block text-xs text-gray-600">Product *</label>
                <select name="items[0][product_id]" required class="w-full border rounded p-2">
                    <option value="">-- Select Product --</option>
                    @foreach(\App\Modules\Product\Models\Product::where('is_active', true)->get() as $product)
                        <option value="{{ $product->id }}">{{ $product->name }} (Cost: ${{ $product->cost_price }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-600">Quantity *</label>
                <input type="number" name="items[0][quantity]" value="1" step="0.01" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-xs text-gray-600">Unit Cost</label>
                <input type="number" name="items[0][unit_cost]" step="0.01" placeholder="Auto from product" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-xs text-gray-600">Discount</label>
                <input type="number" name="items[0][discount_amount]" value="0" step="0.01" class="w-full border rounded p-2">
            </div>
        </div>

        <div class="grid grid-cols-3 gap-4 mb-6">
            <div>
                <label class="block text-sm font-medium">Subtotal</label>
                <input type="number" name="subtotal" step="0.01" value="0" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Total Amount *</label>
                <input type="number" name="total_amount" step="0.01" value="0" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Paid Amount *</label>
                <input type="number" name="paid_amount" step="0.01" value="0" required class="w-full border rounded p-2">
            </div>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium">Notes</label>
            <textarea name="notes" rows="2" class="w-full border rounded p-2"></textarea>
        </div>

        <button type="submit" class="bg-orange-600 text-white px-6 py-2 rounded">Save Purchase Order</button>
    </form>
</div>
@endsection
