@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Create Customer</h1>
    <form method="POST" action="{{ route('customers.store') }}">
        @csrf
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm">Name</label>
                <input type="text" name="name" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm">Email</label>
                <input type="email" name="email" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm">Phone</label>
                <input type="text" name="phone" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm">City</label>
                <input type="text" name="city" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm">Postal Code</label>
                <input type="text" name="postal_code" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm">Opening Balance</label>
                <input type="number" name="opening_balance" value="0" step="0.01" class="w-full border rounded p-2">
            </div>
        </div>
        <div class="mt-4">
            <label class="block text-sm">Address</label>
            <textarea name="address" rows="3" class="w-full border rounded p-2"></textarea>
        </div>
        <div class="mt-4">
            <label class="block text-sm">Notes</label>
            <textarea name="notes" rows="3" class="w-full border rounded p-2"></textarea>
        </div>
        <button type="submit" class="mt-4 bg-orange-600 text-white px-6 py-2 rounded">Save</button>
    </form>
</div>
@endsection
