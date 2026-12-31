@extends('layouts.app')

@section('title', 'Customer Ledger')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <a href="{{ route('customers.show', $customer->id) }}" class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-user text-white text-xl"></i>
                </a>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Ledger: {{ $customer->name }}</h1>
                    <p class="text-sm text-gray-600">Customer ID: {{ $customer->id }}</p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('customers.statement', array_merge(['customer' => $customer->id, 'format' => 'pdf'], compact('dateFrom', 'dateTo'))) }}" class="inline-flex items-center px-3 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-file-pdf mr-2 text-red-500"></i>Download PDF
                </a>
                <a href="{{ route('customers.statement', array_merge(['customer' => $customer->id, 'format' => 'csv'], compact('dateFrom', 'dateTo'))) }}" class="inline-flex items-center px-3 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-file-csv mr-2 text-green-500"></i>Download CSV
                </a>
                <a href="{{ route('customers.show', $customer->id) }}#ledger" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>
    </div>

    @include('customers.partials.ledger')
</div>
@endsection
