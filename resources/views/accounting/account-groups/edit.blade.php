@extends('layouts.app')

@section('title', 'Edit Account Group')

@section('content')
<div class="max-w-2xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Edit Account Group</h1>
            <p class="text-sm text-gray-600 mt-1">Update group classification for [{{ $accountGroup->code }}] {{ $accountGroup->name }}</p>
        </div>
        <a href="{{ route('account-groups.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i>Back to List
        </a>
    </div>

    <!-- Form Card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sm:p-8">
        <form action="{{ route('account-groups.update', $accountGroup) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="space-y-6">
                <div>
                    <label for="code" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 mb-1.5">
                        Group Code <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="code" id="code" value="{{ old('code', $accountGroup->code) }}" required
                        class="w-full text-sm rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 @error('code') border-red-500 @enderror">
                    <p class="mt-1 text-xs text-gray-500">Unique alphanumeric code for accounting reference.</p>
                    @error('code')
                        <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 mb-1.5">
                        Group Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="name" value="{{ old('name', $accountGroup->name) }}" required
                        class="w-full text-sm rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 @error('name') border-red-500 @enderror">
                    @error('name')
                        <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="type" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 mb-1.5">
                        Accounting Class / Type <span class="text-red-500">*</span>
                    </label>
                    <select name="type" id="type" required
                        class="w-full text-sm rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 @error('type') border-red-500 @enderror">
                        <option value="asset" {{ old('type', $accountGroup->type) == 'asset' ? 'selected' : '' }}>Asset (Assets & Resources)</option>
                        <option value="liability" {{ old('type', $accountGroup->type) == 'liability' ? 'selected' : '' }}>Liability (Obligations & Debts)</option>
                        <option value="equity" {{ old('type', $accountGroup->type) == 'equity' ? 'selected' : '' }}>Equity (Owner Capital & Retained Earnings)</option>
                        <option value="income" {{ old('type', $accountGroup->type) == 'income' ? 'selected' : '' }}>Income (Revenue & Gains)</option>
                        <option value="expense" {{ old('type', $accountGroup->type) == 'expense' ? 'selected' : '' }}>Expense (Operational & Administrative)</option>
                    </select>
                    @error('type')
                        <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="parent_id" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 mb-1.5">
                        Parent Group <span class="text-gray-400 font-normal lowercase">(optional for sub-groups)</span>
                    </label>
                    <select name="parent_id" id="parent_id"
                        class="w-full text-sm rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                        <option value="">None (Top-Level Main Group)</option>
                        @foreach($parentGroups as $parent)
                            <option value="{{ $parent->id }}" {{ old('parent_id', $accountGroup->parent_id) == $parent->id ? 'selected' : '' }}>
                                [{{ $parent->code }}] {{ $parent->name }} ({{ ucfirst($parent->type) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 mb-1.5">
                        Description
                    </label>
                    <textarea name="description" id="description" rows="3"
                        class="w-full text-sm rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">{{ old('description', $accountGroup->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                    <div>
                        <label for="sort_order" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 mb-1.5">
                            Display Sort Order
                        </label>
                        <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', $accountGroup->sort_order) }}" min="0"
                            class="w-full text-sm rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                        <p class="mt-1 text-xs text-gray-500">Lower numbers appear first in lists.</p>
                    </div>

                    <div class="pt-3 sm:pt-0">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-700 mb-1.5">Status</label>
                        <div class="flex items-center h-10">
                            <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $accountGroup->is_active) ? 'checked' : '' }}
                                class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                            <label for="is_active" class="ml-2 text-sm font-medium text-gray-700">Active (Available for ledger accounts)</label>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-200">
                    <a href="{{ route('account-groups.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 shadow-sm transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="px-5 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 text-sm font-semibold shadow-sm transition-colors">
                        <i class="fas fa-save mr-1.5"></i>Update Group
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection






