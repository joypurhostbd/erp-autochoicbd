@extends('layouts.app')

@section('title', 'Edit Ledger Account')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-2xl">
    <div class="mb-6">
        <a href="{{ route('ledger-accounts.index') }}" class="text-blue-600 hover:text-blue-800">
            <i class="fas fa-arrow-left mr-2"></i>Back to Ledger Accounts
        </a>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Edit Ledger Account</h1>

        <form action="{{ route('ledger-accounts.update', $ledgerAccount) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="space-y-6">
                <div>
                    <label for="account_group_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Account Group <span class="text-red-500">*</span>
                    </label>
                    <select name="account_group_id" id="account_group_id" required
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('account_group_id') border-red-500 @enderror">
                        <option value="">Select Group</option>
                        @foreach($accountGroups as $group)
                            <option value="{{ $group->id }}" {{ old('account_group_id', $ledgerAccount->account_group_id) == $group->id ? 'selected' : '' }}>
                                {{ $group->code }} - {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('account_group_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="code" class="block text-sm font-medium text-gray-700 mb-2">
                        Code <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="code" id="code" value="{{ old('code', $ledgerAccount->code) }}" required
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('code') border-red-500 @enderror">
                    @error('code')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                        Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="name" value="{{ old('name', $ledgerAccount->name) }}" required
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('name') border-red-500 @enderror">
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 mb-2">
                            Type <span class="text-red-500">*</span>
                        </label>
                        <select name="type" id="type" required
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="asset" {{ old('type', $ledgerAccount->type) == 'asset' ? 'selected' : '' }}>Asset</option>
                            <option value="liability" {{ old('type', $ledgerAccount->type) == 'liability' ? 'selected' : '' }}>Liability</option>
                            <option value="equity" {{ old('type', $ledgerAccount->type) == 'equity' ? 'selected' : '' }}>Equity</option>
                            <option value="income" {{ old('type', $ledgerAccount->type) == 'income' ? 'selected' : '' }}>Income</option>
                            <option value="expense" {{ old('type', $ledgerAccount->type) == 'expense' ? 'selected' : '' }}>Expense</option>
                        </select>
                    </div>

                    <div>
                        <label for="balance_type" class="block text-sm font-medium text-gray-700 mb-2">
                            Balance Type <span class="text-red-500">*</span>
                        </label>
                        <select name="balance_type" id="balance_type" required
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="debit" {{ old('balance_type', $ledgerAccount->balance_type) == 'debit' ? 'selected' : '' }}>Debit</option>
                            <option value="credit" {{ old('balance_type', $ledgerAccount->balance_type) == 'credit' ? 'selected' : '' }}>Credit</option>
                        </select>
                    </div>
                </div>

                <div class="bg-gray-50 p-4 rounded-lg">
                    <p class="text-sm text-gray-600 mb-2">
                        <strong>Current Balance:</strong> 
                        <span class="font-semibold text-gray-900">{{ number_format($ledgerAccount->current_balance, 2) }}</span>
                    </p>
                    <p class="text-xs text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>Balance cannot be edited directly. It updates automatically when vouchers are posted.
                    </p>
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                        Description
                    </label>
                    <textarea name="description" id="description" rows="3"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description', $ledgerAccount->description) }}</textarea>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center">
                        <input type="checkbox" name="is_tax_related" id="is_tax_related" value="1" {{ old('is_tax_related', $ledgerAccount->is_tax_related) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <label for="is_tax_related" class="ml-2 text-sm text-gray-700">Tax Related</label>
                    </div>
                    <div class="flex items-center">
                        <input type="checkbox" name="is_control_account" id="is_control_account" value="1" {{ old('is_control_account', $ledgerAccount->is_control_account) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <label for="is_control_account" class="ml-2 text-sm text-gray-700">Control Account (for sub-ledgers)</label>
                    </div>
                    <div class="flex items-center">
                        <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $ledgerAccount->is_active) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <label for="is_active" class="ml-2 text-sm text-gray-700">Active</label>
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <a href="{{ route('ledger-accounts.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Update Account
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection






