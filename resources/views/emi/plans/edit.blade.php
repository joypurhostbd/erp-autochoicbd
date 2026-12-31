@extends('layouts.app')

@section('title', 'Edit EMI Plan')

@section('content')
<div class="max-w-3xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
        <a href="{{ route('emi.plans.index') }}" class="hover:text-orange-600 transition-colors">EMI Plans</a>
        <i class="fas fa-chevron-right text-gray-400 text-xs"></i>
        <span class="text-gray-900 font-medium">Edit {{ $plan->name }}</span>
    </nav>

    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900 flex items-center">
            <span class="flex items-center justify-center w-11 h-11 rounded-xl bg-gradient-to-br from-orange-500 to-amber-500 text-white shadow-lg mr-3">
                <i class="fas fa-pen text-lg"></i>
            </span>
            Edit EMI Plan
        </h1>
        <p class="mt-2 text-sm text-gray-500 ml-14">{{ $plan->name }} · {{ $plan->months }} months</p>
    </div>

    <!-- Form Card -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white">
            <h2 class="text-sm font-semibold text-gray-700 uppercase tracking-wider">Plan details</h2>
        </div>
        <form action="{{ route('emi.plans.update', $plan) }}" method="POST" class="p-6 sm:p-8">
            @csrf
            @method('PUT')
            @include('emi.plans._form', ['plan' => $plan])

            @if(isset($banks) && $banks->isNotEmpty())
            <div class="mt-8 pt-8 border-t border-gray-200">
                <div class="flex items-center gap-3 mb-2">
                    <span class="flex items-center justify-center w-10 h-10 rounded-xl bg-slate-100 text-slate-600">
                        <i class="fas fa-university"></i>
                    </span>
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">Bank-wise interest rate</h3>
                        <p class="text-xs text-gray-500">Override the default rate when customer finances through a specific bank. Leave blank to use default.</p>
                    </div>
                </div>
                <div class="mt-4 space-y-3 p-4 rounded-xl bg-slate-50/80 border border-slate-100">
                    @php
                        $ratesByBank = $plan->bankRates->keyBy('bank_id');
                    @endphp
                    @foreach($banks as $bank)
                        @php
                            $bankRate = $ratesByBank->get($bank->id);
                            $currentRate = $bankRate ? (float) $bankRate->interest_rate : '';
                        @endphp
                        <div class="flex items-center gap-4 p-3 rounded-lg bg-white border border-gray-100 hover:border-orange-200 transition-colors">
                            <label for="bank_rate_{{ $bank->id }}" class="flex-1 text-sm font-medium text-gray-700 min-w-0">
                                {{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }}
                            </label>
                            <div class="flex items-center gap-2">
                                <input type="number" name="bank_rates[{{ $bank->id }}]" id="bank_rate_{{ $bank->id }}"
                                    value="{{ old('bank_rates.'.$bank->id, $currentRate !== '' ? $currentRate : '') }}"
                                    min="0" max="100" step="0.01" placeholder="Default"
                                    class="block w-24 rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm text-right">
                                <span class="text-gray-400 text-sm">%</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="mt-8 pt-6 border-t border-gray-100 flex flex-wrap gap-3">
                <button type="submit" class="inline-flex items-center rounded-xl bg-gradient-to-r from-orange-500 to-orange-600 px-6 py-2.5 text-sm font-semibold text-white shadow-lg hover:from-orange-600 hover:to-orange-700 transition-all">
                    <i class="fas fa-save mr-2"></i>
                    Update Plan
                </button>
                <a href="{{ route('emi.plans.index') }}" class="inline-flex items-center rounded-xl border-2 border-gray-200 bg-white px-6 py-2.5 text-sm font-semibold text-gray-700 hover:border-gray-300 hover:bg-gray-50 transition-all">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
