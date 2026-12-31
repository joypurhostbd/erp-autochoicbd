@extends('layouts.app')

@section('title', 'Edit Bank')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 max-w-2xl mx-auto">
    <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
        <a href="{{ route('cash-register.index') }}" class="hover:text-orange-600 transition-colors font-medium"><i class="fas fa-arrow-left mr-1"></i> Cash Register</a>
        <span class="text-gray-300">/</span>
        <a href="{{ route('banks.index') }}" class="hover:text-orange-600 transition-colors font-medium">Banks</a>
        <span class="text-gray-300">/</span>
        <span class="text-gray-900 font-medium">Edit</span>
    </nav>

    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 text-white shadow-sm">
                <i class="fas fa-university text-lg"></i>
            </span>
            Edit Bank
        </h1>
        <p class="mt-2 text-sm text-gray-500">Update bank details for <span class="font-semibold text-gray-700">{{ $bank->name }}</span>. Balance changes are recorded via fund transfers and cash movements.</p>
    </div>

    @if($errors->any())
    <div class="mb-6 rounded-xl bg-red-50 border border-red-200/80 px-4 py-3.5 shadow-sm">
        <p class="font-semibold text-red-900 flex items-center gap-2 mb-2"><i class="fas fa-exclamation-circle"></i> Please fix the following:</p>
        <ul class="list-disc list-inside text-sm text-red-800 space-y-1">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden">
        <form action="{{ route('banks.update', $bank) }}" method="POST" class="p-6 space-y-6">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-building text-gray-400"></i> Bank details
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="name" class="block text-sm font-semibold text-gray-700 mb-1.5">Bank name <span class="text-red-500">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $bank->name) }}" required placeholder="e.g. Brac Bank"
                            class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 py-2.5 px-4 text-sm transition-colors">
                    </div>
                    <div>
                        <label for="code" class="block text-sm font-semibold text-gray-700 mb-1.5">Code</label>
                        <input type="text" id="code" name="code" value="{{ old('code', $bank->code) }}" placeholder="e.g. BRAC"
                            class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 py-2.5 px-4 text-sm transition-colors">
                    </div>
                    <div>
                        <label for="branch_name" class="block text-sm font-semibold text-gray-700 mb-1.5">Branch name</label>
                        <input type="text" id="branch_name" name="branch_name" value="{{ old('branch_name', $bank->branch_name) }}" placeholder="e.g. Dhanmondi Branch"
                            class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 py-2.5 px-4 text-sm transition-colors">
                    </div>
                </div>
            </div>

            <div class="border-t border-gray-100 pt-6 space-y-4">
                <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-wallet text-gray-400"></i> Account (optional)
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="account_holder_name" class="block text-sm font-semibold text-gray-700 mb-1.5">Account holder name</label>
                        <input type="text" id="account_holder_name" name="account_holder_name" value="{{ old('account_holder_name', $bank->account_holder_name) }}"
                            class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 py-2.5 px-4 text-sm transition-colors">
                    </div>
                    <div>
                        <label for="account_number" class="block text-sm font-semibold text-gray-700 mb-1.5">Account number</label>
                        <input type="text" id="account_number" name="account_number" value="{{ old('account_number', $bank->account_number) }}"
                            class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 py-2.5 px-4 text-sm transition-colors">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Current balance ({{ $storeCurrency ?? 'BDT' }})</label>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-3">
                            <p class="text-lg font-semibold text-gray-900 tabular-nums font-mono">{{ number_format((float) $bank->opening_balance, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                            <p class="mt-1.5 text-xs text-gray-500">Includes the opening balance set at creation plus deposits, withdrawals, transfers, and payments. To adjust the balance, use <a href="{{ route('banks.index') }}" class="text-orange-600 hover:text-orange-700 font-medium">Fund transfer</a>, Cash deposit, or Cash withdrawal on the Banks page.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="border-t border-gray-100 pt-6 space-y-4">
                <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-cog text-gray-400"></i> Other
                </h2>
                <div class="flex items-center gap-3">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $bank->is_active) ? 'checked' : '' }}
                        class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                    <label for="is_active" class="text-sm font-medium text-gray-700">Active (show in POS tender)</label>
                </div>
                <div>
                    <label for="notes" class="block text-sm font-semibold text-gray-700 mb-1.5">Notes</label>
                    <textarea id="notes" name="notes" rows="2" placeholder="Optional notes"
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 py-2.5 px-4 text-sm transition-colors resize-none">{{ old('notes', $bank->notes) }}</textarea>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-4 border-t border-gray-100">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-colors">
                    <i class="fas fa-save text-sm"></i> Update Bank
                </button>
                <a href="{{ route('banks.index') }}" class="inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2 transition-colors">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
