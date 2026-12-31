@extends('layouts.app')

@section('title', 'Edit Sub-Ledger')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-2xl">
    <div class="mb-6">
        <a href="{{ route('sub-ledgers.index') }}" class="text-blue-600 hover:text-blue-800">
            <i class="fas fa-arrow-left mr-2"></i>Back to Sub-Ledgers
        </a>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Edit Sub-Ledger</h1>

        <form action="{{ route('sub-ledgers.update', $subLedger) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="space-y-6">
                <div>
                    <label for="ledger_account_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Control Account <span class="text-red-500">*</span>
                    </label>
                    <select name="ledger_account_id" id="ledger_account_id" required
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('ledger_account_id') border-red-500 @enderror">
                        <option value="">Select Control Account</option>
                        @foreach($controlAccounts as $account)
                            <option value="{{ $account->id }}" {{ old('ledger_account_id', $subLedger->ledger_account_id) == $account->id ? 'selected' : '' }}>
                                {{ $account->code }} - {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('ledger_account_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="bg-gray-50 p-4 rounded-lg">
                    <p class="text-sm text-gray-600 mb-1">
                        <strong>Type:</strong> <span class="capitalize">{{ $subLedger->sub_ledger_type }}</span>
                    </p>
                    <p class="text-sm text-gray-600">
                        <strong>Current Balance:</strong> 
                        <span class="font-semibold text-gray-900">{{ number_format($subLedger->current_balance, 2) }}</span>
                    </p>
                </div>

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                        Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="name" value="{{ old('name', $subLedger->name) }}" required
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('name') border-red-500 @enderror">
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="code" class="block text-sm font-medium text-gray-700 mb-2">
                        Code
                    </label>
                    <input type="text" name="code" id="code" value="{{ old('code', $subLedger->code) }}"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                        Description
                    </label>
                    <textarea name="description" id="description" rows="3"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description', $subLedger->description) }}</textarea>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $subLedger->is_active) ? 'checked' : '' }}
                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <label for="is_active" class="ml-2 text-sm text-gray-700">Active</label>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <a href="{{ route('sub-ledgers.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Update Sub-Ledger
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection






