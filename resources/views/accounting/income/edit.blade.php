@extends('layouts.app')

@section('title', 'Edit Income')

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Edit Income</h1>
                <p class="text-sm text-gray-600 mt-1">Update income information</p>
            </div>
            <a href="{{ route('income.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i>Back to List
            </a>
        </div>
    </div>

    <!-- Form -->
    <form action="{{ route('income.update', $income->id) }}" method="POST" class="bg-white rounded-lg shadow-sm p-6">
        @csrf
        @method('PUT')

        <div class="space-y-6">
            <!-- Basic Information -->
            <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Income Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="income_title" class="block text-sm font-medium text-gray-700 mb-2">
                            Income Title <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="income_title" id="income_title" value="{{ old('income_title', $income->income_title) }}" required
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm @error('income_title') border-red-500 @enderror"
                            placeholder="Enter income title">
                        @error('income_title')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="income_date" class="block text-sm font-medium text-gray-700 mb-2">
                            Datetime <span class="text-red-500">*</span>
                        </label>
                        <input type="datetime-local" name="income_date" id="income_date" value="{{ old('income_date', $income->income_date->format('Y-m-d\TH:i')) }}" required
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm @error('income_date') border-red-500 @enderror">
                        @error('income_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="warehouse_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Warehouse
                        </label>
                        <select name="warehouse_id" id="warehouse_id"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm @error('warehouse_id') border-red-500 @enderror">
                            <option value="">Select Warehouse</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" {{ old('warehouse_id', $income->warehouse_id) == $warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }} {{ $warehouse->code ? '(' . $warehouse->code . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('warehouse_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700 mb-2">
                            Income Category
                        </label>
                        <select name="category" id="category"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm @error('category') border-red-500 @enderror">
                            <option value="">Select Category</option>
                            @foreach($expenseCategories as $expenseCategory)
                                <option value="{{ $expenseCategory->name }}" {{ old('category', $income->category) == $expenseCategory->name ? 'selected' : '' }}>
                                    {{ $expenseCategory->name }}
                                </option>
                            @endforeach
                            @if($income->category && !$expenseCategories->contains('name', $income->category))
                                <option value="{{ $income->category }}" selected>{{ $income->category }}</option>
                            @endif
                        </select>
                        <p class="mt-1 text-xs text-gray-500">Or <a href="{{ route('expense-categories.create') }}" target="_blank" class="text-green-600 hover:text-green-800">create a new category</a></p>
                        @error('category')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="user_id" class="block text-sm font-medium text-gray-700 mb-2">
                            User
                        </label>
                        <select name="user_id" id="user_id"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm @error('user_id') border-red-500 @enderror">
                            <option value="">Select User</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ old('user_id', $income->user_id) == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }} {{ $user->email ? '(' . $user->email . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('user_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="amount" class="block text-sm font-medium text-gray-700 mb-2">
                            Amount (BDT) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.01" name="amount" id="amount" value="{{ old('amount', $income->amount) }}" min="0.01" required
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm @error('amount') border-red-500 @enderror"
                            placeholder="0.00">
                        @error('amount')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Details -->
            <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Additional Information</h2>
                <div>
                    <label for="details" class="block text-sm font-medium text-gray-700 mb-2">
                        Details
                    </label>
                    <textarea name="details" id="details" rows="4"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm @error('details') border-red-500 @enderror"
                        placeholder="Enter income details">{{ old('details', $income->details) }}</textarea>
                    @error('details')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-200">
                <a href="{{ route('income.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700">
                    <i class="fas fa-save mr-2"></i>Update Income
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
