@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Edit Sales Order: {{ $order->order_number }}</h1>
    <form method="POST" action="{{ route('sales.update', $order) }}">
        @csrf @method('PUT')
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div>
                <label class="block text-sm font-medium">Customer *</label>
                <select name="customer_id" required class="w-full border rounded p-2">
                    @foreach(\App\Modules\Crm\Models\Customer::latest()->get() as $customer)
                        <option value="{{ $customer->id }}" {{ old('customer_id', $order->customer_id) == $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Status</label>
                <select name="status" class="w-full border rounded p-2">
                    <option value="completed" {{ old('status', $order->status) == 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="pending" {{ old('status', $order->status) == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="cancelled" {{ old('status', $order->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Payment Method</label>
                <select name="payment_method" class="w-full border rounded p-2">
                    <option value="cash" {{ old('payment_method', $order->payment_method) == 'cash' ? 'selected' : '' }}>Cash</option>
                    <option value="card" {{ old('payment_method', $order->payment_method) == 'card' ? 'selected' : '' }}>Card</option>
                    <option value="bank_transfer" {{ old('payment_method', $order->payment_method) == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 mb-6">
            <div>
                <label class="block text-sm font-medium">Total Amount</label>
                <input type="number" name="total_amount" step="0.01" value="{{ old('total_amount', $order->total_amount) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Paid Amount</label>
                <input type="number" name="paid_amount" step="0.01" value="{{ old('paid_amount', $order->paid_amount) }}" class="w-full border rounded p-2">
            </div>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium">Notes</label>
            <textarea name="notes" rows="2" class="w-full border rounded p-2">{{ old('notes', $order->notes) }}</textarea>
        </div>

        <button type="submit" class="bg-orange-600 text-white px-6 py-2 rounded">Update Sale</button>
    </form>
</div>
@endsection
