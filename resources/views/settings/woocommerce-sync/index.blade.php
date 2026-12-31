@extends('layouts.app')

@section('title', 'WooCommerce Sync')

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">WooCommerce Sync</h1>
        <p class="text-sm text-gray-600 mt-1">This page is kept for backward compatibility. Use the main integration page.</p>
    </div>

    <a href="{{ route('settings.woocommerce') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
        Open WooCommerce Integration
    </a>
</div>
@endsection
