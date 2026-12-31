@extends('layouts.app')

@section('title', 'Create Sub-Ledger')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-2xl">
    <div class="mb-6">
        <a href="{{ route('sub-ledgers.index') }}" class="text-blue-600 hover:text-blue-800">
            <i class="fas fa-arrow-left mr-2"></i>Back to Sub-Ledgers
        </a>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Create Sub-Ledger</h1>

        <form action="{{ route('sub-ledgers.store') }}" method="POST">
            @csrf

            <div class="space-y-6">
                <div>
                    <label for="ledger_account_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Control Account <span class="text-red-500">*</span>
                    </label>
                    <select name="ledger_account_id" id="ledger_account_id" required
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('ledger_account_id') border-red-500 @enderror">
                        <option value="">Select Control Account</option>
                        @foreach($controlAccounts as $account)
                            <option value="{{ $account->id }}" {{ old('ledger_account_id') == $account->id ? 'selected' : '' }}>
                                {{ $account->code }} - {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('ledger_account_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500">Only control accounts can have sub-ledgers</p>
                </div>

                <div>
                    <label for="sub_ledger_type" class="block text-sm font-medium text-gray-700 mb-2">
                        Sub-Ledger Type <span class="text-red-500">*</span>
                    </label>
                    <select name="sub_ledger_type" id="sub_ledger_type" required
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('sub_ledger_type') border-red-500 @enderror">
                        <option value="">Select Type</option>
                        <option value="customer" {{ old('sub_ledger_type') == 'customer' ? 'selected' : '' }}>Customer</option>
                        <option value="supplier" {{ old('sub_ledger_type') == 'supplier' ? 'selected' : '' }}>Supplier</option>
                        <option value="employee" {{ old('sub_ledger_type') == 'employee' ? 'selected' : '' }}>Employee</option>
                        <option value="bank" {{ old('sub_ledger_type') == 'bank' ? 'selected' : '' }}>Bank</option>
                        <option value="cash" {{ old('sub_ledger_type') == 'cash' ? 'selected' : '' }}>Cash</option>
                    </select>
                    @error('sub_ledger_type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div id="reference_section" style="display: none;">
                    <label for="reference_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Link to Existing Record
                    </label>
                    <select name="reference_id" id="reference_id"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">None (Create New)</option>
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Optional: Link to existing customer, supplier, or employee</p>
                </div>

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                        Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('name') border-red-500 @enderror"
                        placeholder="e.g., John Doe, ABC Suppliers">
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="code" class="block text-sm font-medium text-gray-700 mb-2">
                        Code (Optional)
                    </label>
                    <input type="text" name="code" id="code" value="{{ old('code') }}"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Auto-generated if left blank">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="balance_type" class="block text-sm font-medium text-gray-700 mb-2">
                            Balance Type <span class="text-red-500">*</span>
                        </label>
                        <select name="balance_type" id="balance_type" required
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="debit" {{ old('balance_type') == 'debit' ? 'selected' : '' }}>Debit</option>
                            <option value="credit" {{ old('balance_type') == 'credit' ? 'selected' : '' }}>Credit</option>
                        </select>
                    </div>

                    <div>
                        <label for="opening_balance" class="block text-sm font-medium text-gray-700 mb-2">
                            Opening Balance
                        </label>
                        <input type="number" name="opening_balance" id="opening_balance" value="{{ old('opening_balance', 0) }}" step="0.01"
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                        Description
                    </label>
                    <textarea name="description" id="description" rows="3"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Optional description">{{ old('description') }}</textarea>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <a href="{{ route('sub-ledgers.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Create Sub-Ledger
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// Store data in JavaScript variables
const customersData = @json($customers->map(function($c) { return ['id' => $c->id, 'name' => $c->name]; }));
const suppliersData = @json($suppliers->map(function($s) { return ['id' => $s->id, 'name' => $s->name]; }));
const employeesData = @json($employees->map(function($e) { return ['id' => $e->id, 'name' => $e->first_name . ' ' . $e->last_name]; }));

document.getElementById('sub_ledger_type').addEventListener('change', function() {
    const type = this.value;
    const referenceSection = document.getElementById('reference_section');
    const referenceSelect = document.getElementById('reference_id');
    
    // Clear existing options except the first one
    referenceSelect.innerHTML = '<option value="">None (Create New)</option>';
    
    let data = [];
    let hasData = false;
    
    if (type === 'customer') {
        data = customersData;
        hasData = customersData.length > 0;
    } else if (type === 'supplier') {
        data = suppliersData;
        hasData = suppliersData.length > 0;
    } else if (type === 'employee') {
        data = employeesData;
        hasData = employeesData.length > 0;
    }
    
    if (hasData) {
        referenceSection.style.display = 'block';
        // Add options
        data.forEach(function(item) {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = item.name;
            referenceSelect.appendChild(option);
        });
    } else {
        referenceSection.style.display = 'none';
        referenceSelect.value = '';
    }
});

// Trigger change on page load if type is already selected
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('sub_ledger_type');
    if (typeSelect.value) {
        typeSelect.dispatchEvent(new Event('change'));
    }
});
</script>
@endsection






