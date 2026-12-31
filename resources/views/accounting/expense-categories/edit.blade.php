@extends('layouts.app')

@section('title', 'Edit Expense Category')

@section('content')
<div class="max-w-2xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Edit Expense Category</h1>
                <p class="text-sm text-gray-600 mt-1">Update category information</p>
            </div>
            <a href="{{ route('expense-categories.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i>Back to List
            </a>
        </div>
    </div>

    <!-- Form -->
    <form action="{{ route('expense-categories.update', $category->id) }}" method="POST" class="bg-white rounded-lg shadow-sm p-6">
        @csrf
        @method('PUT')

        <div class="space-y-6">
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                    Category Name <span class="text-red-500">*</span>
                </label>
                <input type="text" name="name" id="name" value="{{ old('name', $category->name) }}" required
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('name') border-red-500 @enderror"
                    placeholder="e.g., Office Supplies, Travel, Utilities">
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                    Description
                </label>
                <textarea name="description" id="description" rows="3"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('description') border-red-500 @enderror"
                    placeholder="Brief description of this category">{{ old('description', $category->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="ledger_account_id" class="block text-sm font-medium text-gray-700 mb-2">
                    Chart of Accounts Ledger Account (GL)
                </label>
                <select name="ledger_account_id" id="ledger_account_id"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('ledger_account_id') border-red-500 @enderror">
                    <option value="">-- Auto-create / Bind by Group --</option>
                    @foreach($expenseAccounts as $acc)
                        <option value="{{ $acc->id }}" {{ old('ledger_account_id', $category->ledger_account_id) == $acc->id ? 'selected' : '' }}>
                            {{ $acc->code }} - {{ $acc->name }} ({{ $acc->accountGroup->name ?? 'Expenses' }})
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">
                    Linked Chart of Accounts expense account for direct double-entry posting.
                </p>
                @error('ledger_account_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="account_group_id" class="block text-sm font-medium text-gray-700 mb-2">
                    ERP Expense Group
                </label>
                <select name="account_group_id" id="account_group_id"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('account_group_id') border-red-500 @enderror">
                    @foreach($accountGroups as $group)
                        <option value="{{ $group->id }}" {{ old('account_group_id', $category->account_group_id ?? 1) == $group->id ? 'selected' : '' }}>
                            {{ $group->name }} ({{ $group->code }})
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">Accounting classification in Income Statement (Operating, Administrative, Sales, etc.)</p>
                @error('account_group_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <input type="hidden" name="balance_sheet_type" value="{{ $category->balance_sheet_type ?? 'liability' }}">

            <div>
                <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-2">
                    Sort Order
                </label>
                <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', $category->sort_order) }}" min="0"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('sort_order') border-red-500 @enderror"
                    placeholder="0">
                <p class="mt-1 text-xs text-gray-500">Lower numbers appear first</p>
                @error('sort_order')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="flex items-center">
                    <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $category->is_active) ? 'checked' : '' }}
                        class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded">
                    <label for="is_active" class="ml-2 block text-sm text-gray-900">
                        Active
                    </label>
                </div>
                <p class="mt-1 text-xs text-gray-500">Inactive categories won't appear in expense forms</p>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-200">
                <a href="{{ route('expense-categories.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700">
                    <i class="fas fa-save mr-2"></i>Update Category
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
