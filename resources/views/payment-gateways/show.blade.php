@extends('layouts.app')

@section('title', 'Payment Gateway Details')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-credit-card text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">{{ $gateway->display_name }}</h1>
                    <p class="text-sm text-gray-600 mt-1">Payment gateway configuration details</p>
                </div>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('payment-gateways.edit', $gateway->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                    <i class="fas fa-edit mr-2"></i> Edit
                </a>
                <form action="{{ route('payment-gateways.toggle-status', $gateway->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white transition-colors
                        {{ $gateway->is_active ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700' }}">
                        <i class="fas {{ $gateway->is_active ? 'fa-toggle-off' : 'fa-toggle-on' }} mr-2"></i>
                        {{ $gateway->is_active ? 'Deactivate' : 'Activate' }}
                    </button>
                </form>
                <a href="{{ route('payment-gateways.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i> Back
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3 text-green-500"></i>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').remove()" class="text-green-600 hover:text-green-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Gateway Information -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Basic Information Card -->
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                    <div class="w-12 h-12 bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-info-circle text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Gateway Information</h2>
                        <p class="text-sm text-gray-600">Basic configuration details</p>
                    </div>
                </div>
                
                <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-credit-card mr-1 text-gray-400"></i>Gateway Name
                        </dt>
                        <dd class="text-sm font-semibold text-gray-900">{{ ucfirst($gateway->gateway_name) }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-tag mr-1 text-gray-400"></i>Display Name
                        </dt>
                        <dd class="text-sm text-gray-900">{{ $gateway->display_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-server mr-1 text-gray-400"></i>Environment
                        </dt>
                        <dd class="text-sm">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                                {{ $gateway->environment === 'production' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                <i class="fas {{ $gateway->environment === 'production' ? 'fa-server' : 'fa-flask' }} mr-1"></i>
                                {{ ucfirst($gateway->environment) }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-toggle-on mr-1 text-gray-400"></i>Status
                        </dt>
                        <dd class="text-sm">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                                {{ $gateway->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                <i class="fas {{ $gateway->is_active ? 'fa-check-circle' : 'fa-times-circle' }} mr-1"></i>
                                {{ $gateway->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </dd>
                    </div>
                    @if($gateway->merchant_id)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-id-card mr-1 text-gray-400"></i>Merchant ID
                        </dt>
                        <dd class="text-sm text-gray-900 font-mono bg-gray-50 p-2 rounded">{{ $gateway->merchant_id }}</dd>
                    </div>
                    @endif
                    @if($gateway->store_id)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-store mr-1 text-gray-400"></i>Store ID
                        </dt>
                        <dd class="text-sm text-gray-900 font-mono bg-gray-50 p-2 rounded">{{ $gateway->store_id }}</dd>
                    </div>
                    @endif
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-key mr-1 text-gray-400"></i>Merchant Key
                        </dt>
                        <dd class="text-sm text-gray-900">
                            <span class="inline-flex items-center px-2 py-1 rounded bg-gray-100 text-gray-700 font-mono">
                                {{ $hasKey ? '****' : 'Not configured' }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-lock mr-1 text-gray-400"></i>Merchant Secret
                        </dt>
                        <dd class="text-sm text-gray-900">
                            <span class="inline-flex items-center px-2 py-1 rounded bg-gray-100 text-gray-700 font-mono">
                                {{ $hasSecret ? '****' : 'Not configured' }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- API URLs Card -->
            @if($gateway->api_url || $gateway->callback_url || $gateway->success_url || $gateway->fail_url || $gateway->cancel_url)
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                    <div class="w-12 h-12 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-link text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">API URLs</h2>
                        <p class="text-sm text-gray-600">Gateway endpoints and callbacks</p>
                    </div>
                </div>
                
                <dl class="space-y-4">
                    @if($gateway->api_url)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-globe mr-1 text-gray-400"></i>API URL
                        </dt>
                        <dd class="text-sm text-gray-900 break-all bg-gray-50 p-2 rounded font-mono">{{ $gateway->api_url }}</dd>
                    </div>
                    @endif
                    @if($gateway->callback_url)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-undo mr-1 text-gray-400"></i>Callback URL
                        </dt>
                        <dd class="text-sm text-gray-900 break-all bg-gray-50 p-2 rounded font-mono">{{ $gateway->callback_url }}</dd>
                    </div>
                    @endif
                    @if($gateway->success_url)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-check-circle mr-1 text-gray-400"></i>Success URL
                        </dt>
                        <dd class="text-sm text-gray-900 break-all bg-gray-50 p-2 rounded font-mono">{{ $gateway->success_url }}</dd>
                    </div>
                    @endif
                    @if($gateway->fail_url)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-times-circle mr-1 text-gray-400"></i>Fail URL
                        </dt>
                        <dd class="text-sm text-gray-900 break-all bg-gray-50 p-2 rounded font-mono">{{ $gateway->fail_url }}</dd>
                    </div>
                    @endif
                    @if($gateway->cancel_url)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-ban mr-1 text-gray-400"></i>Cancel URL
                        </dt>
                        <dd class="text-sm text-gray-900 break-all bg-gray-50 p-2 rounded font-mono">{{ $gateway->cancel_url }}</dd>
                    </div>
                    @endif
                </dl>
            </div>
            @endif

            @if($gateway->description)
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-12 h-12 bg-gradient-to-r from-gray-500 to-gray-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-align-left text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Description</h2>
                    </div>
                </div>
                <p class="text-sm text-gray-700">{{ $gateway->description }}</p>
            </div>
            @endif
        </div>

        <!-- Commission & Fees Card -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 sticky top-6">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                    <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-green-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-dollar-sign text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Commission & Fees</h2>
                        <p class="text-sm text-gray-600">Transaction fee structure</p>
                    </div>
                </div>
                
                <dl class="space-y-6">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-2">
                            <i class="fas fa-percent mr-1 text-gray-400"></i>Commission Rate
                        </dt>
                        <dd class="text-3xl font-bold text-gray-900">{{ number_format($gateway->commission_rate ?? 0, 2) }}%</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-2">
                            <i class="fas fa-money-bill-wave mr-1 text-gray-400"></i>Fixed Fee
                        </dt>
                        <dd class="text-3xl font-bold text-gray-900">{{ number_format($gateway->fixed_fee ?? 0, 2) }} <span class="text-lg text-gray-600">BDT</span></dd>
                    </div>
                    <div class="pt-6 border-t border-gray-200">
                        <dt class="text-sm font-medium text-gray-700 mb-3">
                            <i class="fas fa-calculator mr-1 text-gray-400"></i>Fee Calculation Example
                        </dt>
                        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-4 space-y-2">
                            <p class="text-xs font-semibold text-gray-700">For 1,000 BDT transaction:</p>
                            <div class="text-xs text-gray-600 space-y-1">
                                <div class="flex justify-between">
                                    <span>Commission ({{ number_format($gateway->commission_rate ?? 0, 2) }}%):</span>
                                    <span class="font-semibold">{{ number_format((1000 * ($gateway->commission_rate ?? 0)) / 100, 2) }} BDT</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Fixed Fee:</span>
                                    <span class="font-semibold">{{ number_format($gateway->fixed_fee ?? 0, 2) }} BDT</span>
                                </div>
                                <div class="pt-2 border-t border-gray-300 flex justify-between">
                                    <span class="font-semibold text-gray-900">Total Fee:</span>
                                    <span class="font-bold text-indigo-600">{{ number_format($gateway->calculateFee(1000), 2) }} BDT</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes slideIn {
    from {
        transform: translateX(-100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.animate-slide-in {
    animation: slideIn 0.3s ease-out;
}
</style>
@endsection
