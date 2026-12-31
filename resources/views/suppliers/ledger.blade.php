@extends('layouts.app')

@section('title', 'Supplier Ledger')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <a href="{{ route('suppliers.show', $supplier->id) }}" class="w-12 h-12 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-truck text-white text-xl"></i>
                </a>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Ledger: {{ $supplier->name }}</h1>
                    <p class="text-sm text-gray-600">Supplier ID: {{ $supplier->id }}{{ $supplier->company_name ? ' | ' . $supplier->company_name : '' }}</p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('suppliers.statement', array_merge(['supplier' => $supplier->id, 'format' => 'pdf'], compact('dateFrom', 'dateTo'))) }}" class="inline-flex items-center px-3 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-file-pdf mr-2 text-red-500"></i>Download PDF
                </a>
                <a href="{{ route('suppliers.statement', array_merge(['supplier' => $supplier->id, 'format' => 'csv'], compact('dateFrom', 'dateTo'))) }}" class="inline-flex items-center px-3 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-file-csv mr-2 text-green-500"></i>Download CSV
                </a>
                <a href="{{ route('suppliers.show', $supplier->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>
    </div>

    @include('suppliers.partials.ledger')
</div>
@endsection
