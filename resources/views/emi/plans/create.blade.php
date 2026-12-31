@extends('layouts.app')

@section('title', 'Add EMI Plan')

@section('content')
<div class="max-w-3xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
        <a href="{{ route('emi.plans.index') }}" class="hover:text-orange-600 transition-colors">EMI Plans</a>
        <i class="fas fa-chevron-right text-gray-400 text-xs"></i>
        <span class="text-gray-900 font-medium">Add Plan</span>
    </nav>

    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900 flex items-center">
            <span class="flex items-center justify-center w-11 h-11 rounded-xl bg-gradient-to-br from-orange-500 to-amber-500 text-white shadow-lg mr-3">
                <i class="fas fa-plus text-lg"></i>
            </span>
            Add EMI Plan
        </h1>
        <p class="mt-2 text-sm text-gray-500 ml-14">Create a new plan for EMI on sales orders</p>
    </div>

    <!-- Form Card -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white">
            <h2 class="text-sm font-semibold text-gray-700 uppercase tracking-wider">Plan details</h2>
        </div>
        <form action="{{ route('emi.plans.store') }}" method="POST" class="p-6 sm:p-8">
            @csrf
            @include('emi.plans._form', ['plan' => $plan])
            <div class="mt-8 pt-6 border-t border-gray-100 flex flex-wrap gap-3">
                <button type="submit" class="inline-flex items-center rounded-xl bg-gradient-to-r from-orange-500 to-orange-600 px-6 py-2.5 text-sm font-semibold text-white shadow-lg hover:from-orange-600 hover:to-orange-700 transition-all">
                    <i class="fas fa-check mr-2"></i>
                    Create Plan
                </button>
                <a href="{{ route('emi.plans.index') }}" class="inline-flex items-center rounded-xl border-2 border-gray-200 bg-white px-6 py-2.5 text-sm font-semibold text-gray-700 hover:border-gray-300 hover:bg-gray-50 transition-all">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
