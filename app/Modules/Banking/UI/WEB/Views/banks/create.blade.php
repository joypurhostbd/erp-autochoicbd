@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Create Bank Account</h1>
    <form method="POST" action="{{ route('banking.banks.store') }}">
        @csrf
        <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block text-sm font-medium">Bank Name *</label>
                <input type="text" name="name" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Bank Code</label>
                <input type="text" name="code" placeholder="e.g. MBL-001" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Branch Name</label>
                <input type="text" name="branch_name" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Account Number</label>
                <input type="text" name="account_number" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Account Holder Name</label>
                <input type="text" name="account_holder_name" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Opening Balance</label>
                <input type="number" name="opening_balance" step="0.01" value="0" class="w-full border rounded p-2">
            </div>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium">Notes</label>
            <textarea name="notes" rows="2" class="w-full border rounded p-2"></textarea>
        </div>

        <button type="submit" class="bg-orange-600 text-white px-6 py-2 rounded">Save Bank Account</button>
    </form>
</div>
@endsection
