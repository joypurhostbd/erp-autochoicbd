@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Edit Purchase Order: {{ $po->po_number }}</h1>
    <form method="POST" action="{{ route('purchase.update', $po) }}">
        @csrf @method('PUT')
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div>
                <label class="block text-sm font-medium">Supplier *</label>
                <select name="supplier_id" required class="w-full border rounded p-2">
                    @foreach(\App\Modules\Purchase\Models\Supplier::where('is_active', true)->get() as $supplier)
                        <option value="{{ $supplier->id }}" {{ old('supplier_id', $po->supplier_id) == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Status</label>
                <select name="status" class="w-full border rounded p-2">
                    <option value="pending" {{ old('status', $po->status) == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ old('status', $po->status) == 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="received" {{ old('status', $po->status) == 'received' ? 'selected' : '' }}>Received</option>
                    <option value="cancelled" {{ old('status', $po->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Expected Delivery Date</label>
                <input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date', $po->expected_delivery_date ? $po->expected_delivery_date->format('Y-m-d') : '') }}" class="w-full border rounded p-2">
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 mb-6">
            <div>
                <label class="block text-sm font-medium">Total Amount</label>
                <input type="number" name="total_amount" step="0.01" value="{{ old('total_amount', $po->total_amount) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Paid Amount</label>
                <input type="number" name="paid_amount" step="0.01" value="{{ old('paid_amount', $po->paid_amount) }}" class="w-full border rounded p-2">
            </div>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium">Notes</label>
            <textarea name="notes" rows="2" class="w-full border rounded p-2">{{ old('notes', $po->notes) }}</textarea>
        </div>

        <button type="submit" class="bg-orange-600 text-white px-6 py-2 rounded">Update Purchase Order</button>
    </form>
</div>
@endsection
