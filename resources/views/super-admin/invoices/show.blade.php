@extends('layouts.super-admin')

@section('title', 'Invoice')
@section('subtitle', $invoice->invoice_number)

@section('content')
<div class="space-y-6">
    <!-- Back Button -->
    <div>
        <a href="{{ route('super-admin.invoices.index') }}" class="inline-flex items-center space-x-2 text-sm font-medium text-gray-600 hover:text-gray-900 smooth-transition">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Invoices</span>
        </a>
    </div>

    <!-- Invoice Header -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Invoice #{{ $invoice->invoice_number }}</h1>
                <p class="text-sm text-gray-600 mt-1">Date: {{ $invoice->invoice_date->format('F d, Y') }}</p>
            </div>
            <div class="text-right">
                @if($invoice->isPaid())
                    <span class="px-4 py-2 bg-green-100 text-green-700 rounded-lg font-semibold">
                        <i class="fas fa-check-circle mr-2"></i>Paid
                    </span>
                @elseif($invoice->status === 'partial')
                    <span class="px-4 py-2 bg-yellow-100 text-yellow-700 rounded-lg font-semibold">
                        <i class="fas fa-exclamation-circle mr-2"></i>Partial Payment
                    </span>
                @else
                    <span class="px-4 py-2 bg-red-100 text-red-700 rounded-lg font-semibold">
                        <i class="fas fa-clock mr-2"></i>Pending Payment
                    </span>
                @endif
            </div>
        </div>

        <!-- Invoice Details -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <h3 class="text-sm font-semibold text-gray-700 mb-2">Bill To:</h3>
                <div class="text-sm text-gray-900">
                    <p class="font-semibold">{{ $invoice->tenant_name ?? 'N/A' }}</p>
                    @if($invoice->billing_email)
                        <p class="text-gray-600">{{ $invoice->billing_email }}</p>
                    @endif
                    @if($invoice->billing_phone)
                        <p class="text-gray-600">{{ $invoice->billing_phone }}</p>
                    @endif
                    @if($invoice->billing_address)
                        <p class="text-gray-600 mt-2">{{ $invoice->billing_address }}</p>
                    @endif
                </div>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-gray-700 mb-2">Invoice Details:</h3>
                <div class="text-sm text-gray-900 space-y-1">
                    <p><span class="font-medium">Invoice Date:</span> {{ $invoice->invoice_date->format('F d, Y') }}</p>
                    <p><span class="font-medium">Due Date:</span> {{ $invoice->due_date->format('F d, Y') }}</p>
                    @if($invoice->plan_name)
                        <p><span class="font-medium">Plan:</span> {{ $invoice->plan_name }}</p>
                    @endif
                    @if($invoice->tenant_domain)
                        <p><span class="font-medium">Domain:</span> {{ $invoice->tenant_domain }}</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Invoice Items -->
        <div class="border-t border-gray-200 pt-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Invoice Items</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div>
                                    <div class="text-sm font-medium text-gray-900">
                                        @if($invoice->plan_name)
                                            {{ $invoice->plan_name }} Subscription
                                        @else
                                            Tenant Setup Fee
                                        @endif
                                    </div>
                                    @if($invoice->plan_name)
                                        <div class="text-sm text-gray-500">Plan: {{ $invoice->plan_name }}</div>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-gray-900">
                                {{ number_format($invoice->subtotal, 2) }} BDT
                            </td>
                        </tr>
                        @if($invoice->tax_amount > 0)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                Tax ({{ number_format($invoice->tax_rate, 2) }}%)
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-900">
                                {{ number_format($invoice->tax_amount, 2) }} BDT
                            </td>
                        </tr>
                        @endif
                        @if($invoice->discount_amount > 0)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                Discount ({{ number_format($invoice->discount_rate, 2) }}%)
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-green-600">
                                -{{ number_format($invoice->discount_amount, 2) }} BDT
                            </td>
                        </tr>
                        @endif
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                Total Amount
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-lg font-bold text-gray-900">
                                {{ number_format($invoice->total_amount, 2) }} BDT
                            </td>
                        </tr>
                        @if($invoice->paid_amount > 0)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-700">
                                Paid Amount
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-green-600">
                                {{ number_format($invoice->paid_amount, 2) }} BDT
                            </td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                Due Amount
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-lg font-bold text-red-600">
                                {{ number_format($invoice->due_amount, 2) }} BDT
                            </td>
                        </tr>
                        @endif
                    </tfoot>
                </table>
            </div>
        </div>

        @if($invoice->notes)
        <div class="mt-6 p-4 bg-blue-50 border-l-4 border-blue-500 rounded-lg">
            <p class="text-sm text-blue-800"><strong>Notes:</strong> {{ $invoice->notes }}</p>
        </div>
        @endif
    </div>

    <!-- Payment Section -->
    @if(!$invoice->isPaid())
    @php
        $paymentGatewayService = app(\App\Modules\SuperAdmin\Services\CentralPaymentGatewayService::class);
        $bkashConfigured = $paymentGatewayService->isConfigured('bkash');
        $piprapayConfigured = $paymentGatewayService->isConfigured('piprapay');
        $uddoktapayConfigured = $paymentGatewayService->isConfigured('uddoktapay');
        $bkashAvailable = $paymentGatewayService->isAvailable('bkash');
        $piprapayAvailable = $paymentGatewayService->isAvailable('piprapay');
        $uddoktapayAvailable = $paymentGatewayService->isAvailable('uddoktapay');
    @endphp
    
    @if(!$bkashConfigured || !$piprapayConfigured || !$uddoktapayConfigured)
    <div class="bg-yellow-50 border-l-4 border-yellow-400 rounded-lg p-6 mb-6">
        <div class="flex items-start">
            <div class="flex-shrink-0">
                <i class="fas fa-exclamation-triangle text-yellow-600 text-2xl"></i>
            </div>
            <div class="ml-4 flex-1">
                <h3 class="text-lg font-semibold text-yellow-900 mb-2">
                    Payment Gateway Configuration
                </h3>
                @if(!$bkashConfigured)
                <div class="mb-4">
                    <p class="text-sm text-yellow-800 mb-2 font-semibold">Bkash Payment Not Configured:</p>
                    <div class="bg-white rounded-lg p-3 text-sm font-mono text-gray-800 mb-2">
                        <div class="space-y-1">
                            <div>BKASH_SANDBOX=true</div>
                            <div>BKASH_APP_KEY=your_app_key</div>
                            <div>BKASH_APP_SECRET=your_app_secret</div>
                            <div>BKASH_USERNAME=your_username</div>
                            <div>BKASH_PASSWORD=your_password</div>
                        </div>
                    </div>
                </div>
                @endif
                @if(!$piprapayConfigured)
                <div class="mb-4">
                    <p class="text-sm text-yellow-800 mb-2 font-semibold">PipraPay Payment Not Configured:</p>
                    <div class="bg-white rounded-lg p-3 text-sm font-mono text-gray-800 mb-2">
                        <div class="space-y-1">
                            <div>PIPRAPAY_SANDBOX=true</div>
                            <div>PIPRAPAY_API_KEY=your_api_key</div>
                            <div>PIPRAPAY_API_SECRET=your_api_secret</div>
                        </div>
                    </div>
                </div>
                @endif
                @if(!$uddoktapayConfigured)
                <div class="mb-4">
                    <p class="text-sm text-yellow-800 mb-2 font-semibold">UddoktaPay Payment Not Configured:</p>
                    <div class="bg-white rounded-lg p-3 text-sm font-mono text-gray-800 mb-2">
                        <div class="space-y-1">
                            <div>UDDOKTAPAY_SANDBOX=true</div>
                            <div>UDDOKTAPAY_API_KEY=your_api_key</div>
                        </div>
                    </div>
                </div>
                @endif
                <p class="text-xs text-yellow-700 mt-3">
                    <i class="fas fa-info-circle mr-1"></i>
                    Add credentials to your <code class="bg-yellow-100 px-2 py-1 rounded">.env</code> file, then run <code class="bg-yellow-100 px-1 rounded">php artisan config:clear</code>
                </p>
            </div>
        </div>
    </div>
    @endif
    
    <div class="bg-white rounded-xl shadow-lg p-8">
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-2">
                <i class="fas fa-credit-card mr-3 text-orange-500"></i>Complete Payment
            </h2>
            <p class="text-gray-600">Choose your preferred payment method to proceed</p>
        </div>

        <form method="POST" action="{{ route('super-admin.invoices.payment', $invoice->id) }}" id="payment_form" class="space-y-8">
            @csrf
            <input type="hidden" name="payment_method" id="selected_payment_method" required>

            <!-- Payment Method Selection -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-4">
                    <i class="fas fa-wallet mr-2 text-orange-500"></i>Select Payment Method
                </label>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Cash Payment Card -->
                    <label class="payment-method-card cursor-pointer" data-method="cash">
                        <input type="radio" name="payment_method_radio" value="cash" class="hidden payment-radio" onchange="selectPaymentMethod('cash')">
                        <div class="payment-card-content">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-16 h-16 bg-gradient-to-br from-green-400 to-green-600 rounded-xl flex items-center justify-center shadow-lg">
                                    <i class="fas fa-money-bill-wave text-white text-2xl"></i>
                                </div>
                                <div class="payment-check-icon hidden">
                                    <i class="fas fa-check-circle text-green-500 text-3xl"></i>
                                </div>
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-2">Cash Payment</h3>
                            <p class="text-sm text-gray-600 mb-4">Pay with cash or bank transfer</p>
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-shield-alt mr-2 text-green-500"></i>
                                <span>Secure & Instant</span>
                            </div>
                        </div>
                    </label>

                    <!-- Bkash Payment Card -->
                    <label class="payment-method-card cursor-pointer {{ !$bkashAvailable ? 'opacity-50 cursor-not-allowed' : '' }}" data-method="bkash">
                        <input type="radio" name="payment_method_radio" value="bkash" class="hidden payment-radio" onchange="selectPaymentMethod('bkash')" {{ !$bkashAvailable ? 'disabled' : '' }}>
                        <div class="payment-card-content">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-16 h-16 bg-gradient-to-br from-pink-500 to-pink-700 rounded-xl flex items-center justify-center shadow-lg">
                                    <i class="fas fa-mobile-alt text-white text-2xl"></i>
                                </div>
                                <div class="payment-check-icon hidden">
                                    <i class="fas fa-check-circle text-pink-500 text-3xl"></i>
                                </div>
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-2">bKash</h3>
                            <p class="text-sm text-gray-600 mb-4">Pay securely via bKash mobile wallet</p>
                            @if(!$bkashConfigured)
                            <div class="flex items-center text-sm text-yellow-600 bg-yellow-50 px-2 py-1 rounded">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <span>Not Configured</span>
                            </div>
                            @elseif(!$bkashAvailable)
                            <div class="flex items-center text-sm text-slate-600 bg-slate-100 px-2 py-1 rounded">
                                <i class="fas fa-ban mr-2"></i>
                                <span>Disabled by Admin</span>
                            </div>
                            @else
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-lock mr-2 text-pink-500"></i>
                                <span>Secure Gateway</span>
                            </div>
                            @endif
                        </div>
                    </label>

                    <!-- PipraPay Payment Card -->
                    <label class="payment-method-card cursor-pointer {{ !$piprapayAvailable ? 'opacity-50 cursor-not-allowed' : '' }}" data-method="piprapay">
                        <input type="radio" name="payment_method_radio" value="piprapay" class="hidden payment-radio" onchange="selectPaymentMethod('piprapay')" {{ !$piprapayAvailable ? 'disabled' : '' }}>
                        <div class="payment-card-content">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-blue-700 rounded-xl flex items-center justify-center shadow-lg">
                                    <i class="fas fa-credit-card text-white text-2xl"></i>
                                </div>
                                <div class="payment-check-icon hidden">
                                    <i class="fas fa-check-circle text-blue-500 text-3xl"></i>
                                </div>
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-2">PipraPay</h3>
                            <p class="text-sm text-gray-600 mb-4">Pay securely via PipraPay gateway</p>
                            @if(!$piprapayConfigured)
                            <div class="flex items-center text-sm text-yellow-600 bg-yellow-50 px-2 py-1 rounded">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <span>Not Configured</span>
                            </div>
                            @elseif(!$piprapayAvailable)
                            <div class="flex items-center text-sm text-slate-600 bg-slate-100 px-2 py-1 rounded">
                                <i class="fas fa-ban mr-2"></i>
                                <span>Disabled by Admin</span>
                            </div>
                            @else
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-shield-alt mr-2 text-blue-500"></i>
                                <span>Secure Gateway</span>
                            </div>
                            @endif
                        </div>
                    </label>

                    <!-- UddoktaPay Payment Card -->
                    <label class="payment-method-card cursor-pointer {{ !$uddoktapayAvailable ? 'opacity-50 cursor-not-allowed' : '' }}" data-method="uddoktapay">
                        <input type="radio" name="payment_method_radio" value="uddoktapay" class="hidden payment-radio" onchange="selectPaymentMethod('uddoktapay')" {{ !$uddoktapayAvailable ? 'disabled' : '' }}>
                        <div class="payment-card-content">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-16 h-16 bg-gradient-to-br from-purple-500 to-purple-700 rounded-xl flex items-center justify-center shadow-lg">
                                    <i class="fas fa-wallet text-white text-2xl"></i>
                                </div>
                                <div class="payment-check-icon hidden">
                                    <i class="fas fa-check-circle text-purple-500 text-3xl"></i>
                                </div>
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-2">UddoktaPay</h3>
                            <p class="text-sm text-gray-600 mb-4">Pay securely via UddoktaPay gateway</p>
                            @if(!$uddoktapayConfigured)
                            <div class="flex items-center text-sm text-yellow-600 bg-yellow-50 px-2 py-1 rounded">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <span>Not Configured</span>
                            </div>
                            @elseif(!$uddoktapayAvailable)
                            <div class="flex items-center text-sm text-slate-600 bg-slate-100 px-2 py-1 rounded">
                                <i class="fas fa-ban mr-2"></i>
                                <span>Disabled by Admin</span>
                            </div>
                            @else
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-shield-alt mr-2 text-purple-500"></i>
                                <span>Secure Gateway</span>
                            </div>
                            @endif
                        </div>
                    </label>
                </div>
            </div>

            <!-- Payment Details (shown when method selected) -->
            <div id="payment_details" class="hidden space-y-6 p-6 bg-gradient-to-br from-gray-50 to-orange-50 rounded-xl border-2 border-orange-200">
                <div class="flex items-center mb-4">
                    <div class="w-10 h-10 bg-orange-500 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-info-circle text-white"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900">Payment Information</h3>
                        <p class="text-sm text-gray-600" id="payment_method_info"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="paid_amount" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-dollar-sign mr-2 text-orange-500"></i>Payment Amount <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="number" name="paid_amount" id="paid_amount" 
                                value="{{ old('paid_amount', $invoice->due_amount) }}" 
                                step="0.01" min="0" max="{{ $invoice->due_amount }}" required
                                class="block w-full rounded-lg border-2 border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition pl-10 py-3">
                            <span class="absolute left-3 top-3.5 text-gray-500 font-medium">BDT</span>
                        </div>
                        <p class="mt-2 text-xs text-gray-600 bg-white px-3 py-2 rounded-lg">
                            <i class="fas fa-info-circle mr-1 text-orange-500"></i>
                            Due Amount: <span class="font-semibold">{{ number_format($invoice->due_amount, 2) }} BDT</span>
                        </p>
                    </div>

                    <div id="reference_field">
                        <label for="payment_reference" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-hashtag mr-2 text-orange-500"></i>Reference Number
                        </label>
                        <input type="text" name="payment_reference" id="payment_reference" 
                            value="{{ old('payment_reference') }}"
                            class="block w-full rounded-lg border-2 border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition py-3"
                            placeholder="Transaction ID, Receipt Number, etc.">
                    </div>
                </div>

                <div>
                    <label for="payment_notes" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-sticky-note mr-2 text-orange-500"></i>Payment Notes (Optional)
                    </label>
                    <textarea name="payment_notes" id="payment_notes" rows="3"
                        class="block w-full rounded-lg border-2 border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition"
                        placeholder="Add any additional payment details...">{{ old('payment_notes') }}</textarea>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end space-x-4 pt-6 border-t-2 border-gray-200">
                <a href="{{ route('super-admin.invoices.index') }}" 
                   class="inline-flex items-center space-x-2 px-6 py-3 bg-white border-2 border-gray-300 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50 smooth-transition shadow-sm">
                    <i class="fas fa-times"></i>
                    <span>Cancel</span>
                </a>
                <button type="submit" id="submit_payment_btn" disabled
                        class="inline-flex items-center space-x-3 px-8 py-3 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg text-sm font-semibold hover:from-orange-600 hover:to-orange-700 smooth-transition shadow-lg disabled:opacity-50 disabled:cursor-not-allowed transform hover:scale-105">
                    <i class="fas fa-check-circle text-lg"></i>
                    <span id="submit_btn_text">Select Payment Method</span>
                </button>
            </div>
        </form>
    </div>
    @endif

    @if($invoice->isPaid() && $invoice->tenant)
    @php
        $linkedTenant = $invoice->tenant;
        $isDedicated = (bool) $linkedTenant->use_dedicated_server;
        $serverStatus = $linkedTenant->server_status ?? 'active';
        $tenantDomain = $linkedTenant->domains->first()?->domain ?? $invoice->tenant_domain;
        $tenantUrl = $tenantDomain ? (str_starts_with($tenantDomain, 'http') ? $tenantDomain : "https://{$tenantDomain}") : null;
    @endphp
    <div class="bg-white border {{ $serverStatus === 'active' ? 'border-emerald-200' : ($serverStatus === 'failed' ? 'border-rose-200' : 'border-blue-200') }} shadow-sm rounded-xl p-6 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start space-x-4">
                <div class="w-12 h-12 rounded-xl {{ $serverStatus === 'active' ? 'bg-emerald-100 text-emerald-600' : ($serverStatus === 'failed' ? 'bg-rose-100 text-rose-600' : 'bg-blue-100 text-blue-600') }} flex items-center justify-center text-xl flex-shrink-0">
                    <i class="fas {{ $isDedicated ? 'fa-server' : 'fa-building' }}"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-lg font-bold text-gray-900">Tenant: {{ $linkedTenant->id }}</h3>
                        @if($isDedicated)
                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-purple-100 text-purple-800 border border-purple-200">
                                <i class="fas fa-crown text-[10px] mr-1"></i>VIP / Dedicated Server
                            </span>
                        @endif
                        @if($serverStatus === 'active')
                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <i class="fas fa-check-circle text-[10px] mr-1"></i>Live &amp; Active
                            </span>
                        @elseif($serverStatus === 'failed')
                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-100 text-rose-800 border border-rose-200">
                                <i class="fas fa-exclamation-triangle text-[10px] mr-1"></i>Provisioning Failed
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-100 text-amber-800 border border-amber-200">
                                <i class="fas fa-sync fa-spin text-[10px] mr-1"></i>{{ ucfirst($serverStatus) }}
                            </span>
                        @endif
                    </div>
                    <p class="text-sm text-gray-600 mt-1">
                        Domain: <a href="{{ $tenantUrl }}" target="_blank" class="font-mono text-blue-600 hover:underline">{{ $tenantDomain }}</a>
                    </p>
                </div>
            </div>
            <div class="flex items-center space-x-3">
                @if($tenantUrl && $serverStatus === 'active')
                    <a href="{{ $tenantUrl }}" target="_blank" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition flex items-center space-x-1.5">
                        <i class="fas fa-external-link-alt"></i>
                        <span>Visit Site</span>
                    </a>
                @endif
                <a href="{{ route('super-admin.tenants.show', $linkedTenant->id) }}" class="px-4 py-2 bg-gray-900 hover:bg-black text-white text-xs font-semibold rounded-lg shadow-sm transition flex items-center space-x-1.5">
                    <i class="fas fa-cog"></i>
                    <span>Manage Tenant</span>
                </a>
            </div>
        </div>
        @if($serverStatus === 'failed' && $linkedTenant->server_error_log)
            <div class="mt-4 p-3 bg-rose-50 border border-rose-200 rounded-lg text-xs font-mono text-rose-800 overflow-x-auto whitespace-pre-wrap">
                {{ \Illuminate\Support\Str::limit($linkedTenant->server_error_log, 300) }}
            </div>
        @endif
    </div>
    @endif

    <!-- Complete Tenant Creation with Real-Time Live Stepper & One-Click Lock -->
    @php
        $trackerService = app(\App\Modules\SuperAdmin\Services\TenantProvisioningTracker::class);
        $activeTracker = $trackerService->get($invoice->id);
        $hasSessionData = session()->has('pending_tenant_data');
        $canShowProvisioning = $invoice->isPaid() && (! $invoice->tenant_id || ($activeTracker && in_array($activeTracker['status'] ?? '', ['in_progress', 'queued'])));
    @endphp

    @if($canShowProvisioning && ($hasSessionData || $activeTracker))
    <div x-data="tenantProvisioner({
            invoiceId: {{ $invoice->id }},
            pollUrl: '{{ route('super-admin.invoices.provisioning-status', $invoice->id) }}',
            submitUrl: '{{ route('super-admin.invoices.complete-tenant', $invoice->id) }}',
            csrfToken: '{{ csrf_token() }}',
            initialState: {{ json_encode($activeTracker) ?: 'null' }},
            hasSession: {{ $hasSessionData ? 'true' : 'false' }}
         })"
         x-init="init()"
         class="bg-white border border-gray-200 shadow-sm rounded-xl p-6 relative overflow-hidden mb-6">

        <!-- State 1: Ready to Trigger Provisioning (One-Click Bulletproof Lock) -->
        <div x-show="status === 'idle' || status === 'queued_pending'" x-cloak class="flex items-start">
            <div class="flex-shrink-0 w-12 h-12 rounded-xl bg-green-100 flex items-center justify-center text-green-600">
                <i class="fas fa-rocket text-xl"></i>
            </div>
            <div class="ml-4 flex-1">
                <h3 class="text-lg font-bold text-gray-900 mb-1">Payment Completed!</h3>
                <p class="text-sm text-gray-600 mb-4">
                    Invoice has been verified. You can now launch and provision the tenant on the server.
                </p>
                <div class="flex items-center space-x-3">
                    <button type="button"
                            @click="startProvisioning()"
                            :disabled="isSubmitting"
                            :class="{ 'opacity-50 cursor-not-allowed pointer-events-none': isSubmitting }"
                            class="inline-flex items-center space-x-2 px-6 py-3 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white rounded-lg text-sm font-semibold shadow-md transition transform active:scale-95">
                        <i class="fas fa-play-circle text-lg" x-show="!isSubmitting"></i>
                        <i class="fas fa-circle-notch fa-spin text-lg" x-show="isSubmitting"></i>
                        <span x-text="isSubmitting ? 'Initializing Background Pipeline...' : 'Complete Tenant Creation'"></span>
                    </button>
                </div>
            </div>
        </div>

        <!-- State 2: Live Provisioning Stepper (Active In-Progress or Queued) -->
        <div x-show="status === 'in_progress' || status === 'queued'" x-cloak class="space-y-6">
            <!-- Header with Pulsing Radar -->
            <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                <div class="flex items-center space-x-3">
                    <div class="relative flex items-center justify-center w-10 h-10 rounded-full bg-blue-100 text-blue-600">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                        <i class="fas fa-cog fa-spin text-lg relative z-10"></i>
                    </div>
                    <div>
                        <h4 class="text-base font-bold text-gray-900">Tenant Provisioning Pipeline</h4>
                        <p class="text-xs text-gray-500">Executing background tasks across database and VPS</p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                        <i class="fas fa-sync fa-spin mr-1.5 text-xs"></i> Live Syncing
                    </span>
                </div>
            </div>

            <!-- Animated Progress Bar -->
            <div>
                <div class="flex justify-between items-center mb-2">
                    <span class="text-sm font-semibold text-gray-800" x-text="stepTitle"></span>
                    <span class="text-sm font-bold text-blue-600" x-text="progress + '%'"></span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-3.5 overflow-hidden p-0.5 border border-gray-200">
                    <div class="bg-gradient-to-r from-blue-500 via-indigo-500 to-emerald-500 h-full rounded-full transition-all duration-700 ease-out shadow-inner"
                         :style="'width: ' + progress + '%'"></div>
                </div>
            </div>

            <!-- Sequential Stepper Icons -->
            <div class="grid grid-cols-5 gap-2 pt-2">
                <!-- Step 1: Handshake -->
                <div class="text-center">
                    <div class="w-8 h-8 mx-auto rounded-full flex items-center justify-center text-xs font-bold transition"
                         :class="step > 1 ? 'bg-emerald-500 text-white' : (step === 1 ? 'bg-blue-600 text-white ring-4 ring-blue-100' : 'bg-gray-200 text-gray-500')">
                        <i class="fas fa-check" x-show="step > 1"></i>
                        <span x-show="step <= 1">1</span>
                    </div>
                    <span class="block text-[11px] font-medium mt-1.5" :class="step >= 1 ? 'text-gray-900 font-semibold' : 'text-gray-400'">Verify Plan</span>
                </div>

                <!-- Step 2: Database -->
                <div class="text-center">
                    <div class="w-8 h-8 mx-auto rounded-full flex items-center justify-center text-xs font-bold transition"
                         :class="step > 2 ? 'bg-emerald-500 text-white' : (step === 2 ? 'bg-blue-600 text-white ring-4 ring-blue-100' : 'bg-gray-200 text-gray-500')">
                        <i class="fas fa-check" x-show="step > 2"></i>
                        <span x-show="step <= 2">2</span>
                    </div>
                    <span class="block text-[11px] font-medium mt-1.5" :class="step >= 2 ? 'text-gray-900 font-semibold' : 'text-gray-400'">Database</span>
                </div>

                <!-- Step 3: Admin & Seeds -->
                <div class="text-center">
                    <div class="w-8 h-8 mx-auto rounded-full flex items-center justify-center text-xs font-bold transition"
                         :class="step > 3 ? 'bg-emerald-500 text-white' : (step === 3 ? 'bg-blue-600 text-white ring-4 ring-blue-100' : 'bg-gray-200 text-gray-500')">
                        <i class="fas fa-check" x-show="step > 3"></i>
                        <span x-show="step <= 3">3</span>
                    </div>
                    <span class="block text-[11px] font-medium mt-1.5" :class="step >= 3 ? 'text-gray-900 font-semibold' : 'text-gray-400'">Admin & Setup</span>
                </div>

                <!-- Step 4: Dedicated VPS -->
                <div class="text-center">
                    <div class="w-8 h-8 mx-auto rounded-full flex items-center justify-center text-xs font-bold transition"
                         :class="step > 4 ? 'bg-emerald-500 text-white' : (step === 4 ? 'bg-blue-600 text-white ring-4 ring-blue-100' : 'bg-gray-200 text-gray-500')">
                        <i class="fas fa-check" x-show="step > 4"></i>
                        <span x-show="step <= 4">4</span>
                    </div>
                    <span class="block text-[11px] font-medium mt-1.5" :class="step >= 4 ? 'text-gray-900 font-semibold' : 'text-gray-400'">VPS Deploy</span>
                </div>

                <!-- Step 5: Ready -->
                <div class="text-center">
                    <div class="w-8 h-8 mx-auto rounded-full flex items-center justify-center text-xs font-bold transition"
                         :class="step >= 5 ? 'bg-emerald-500 text-white ring-4 ring-emerald-100' : 'bg-gray-200 text-gray-500'">
                        <i class="fas fa-check" x-show="step >= 5"></i>
                        <span x-show="step < 5">5</span>
                    </div>
                    <span class="block text-[11px] font-medium mt-1.5" :class="step >= 5 ? 'text-emerald-700 font-bold' : 'text-gray-400'">Live Launch</span>
                </div>
            </div>

            <!-- Terminal Live Logs Console -->
            <div class="mt-4 border border-gray-800 rounded-lg overflow-hidden">
                <div class="bg-gray-800 px-3 py-1.5 flex items-center justify-between text-xs text-gray-300">
                    <span class="font-mono flex items-center"><i class="fas fa-terminal mr-2 text-green-400"></i> Provisioning Activity Logs</span>
                    <button type="button" @click="showLogs = !showLogs" class="text-gray-400 hover:text-white text-xs">
                        <span x-text="showLogs ? 'Hide Logs' : 'Show Logs'"></span>
                    </button>
                </div>
                <div x-show="showLogs" class="bg-gray-950 p-3 font-mono text-xs text-green-400 space-y-1 max-h-40 overflow-y-auto" id="provisioningLogContainer">
                    <template x-for="(log, idx) in logs" :key="idx">
                        <div x-text="log" class="leading-relaxed"></div>
                    </template>
                </div>
            </div>
        </div>

        <!-- State 3: Completed Successfully -->
        <div x-show="status === 'completed'" x-cloak class="bg-gradient-to-r from-emerald-50 to-green-50 rounded-xl p-6 border border-emerald-200 flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xl shadow-lg flex-shrink-0">
                    <i class="fas fa-check-double"></i>
                </div>
                <div>
                    <h4 class="text-lg font-bold text-emerald-950">Tenant Provisioning Completed!</h4>
                    <p class="text-sm text-emerald-800">Tenant is active, database is migrated, and services are fully operational.</p>
                </div>
            </div>
            <div class="flex items-center space-x-3">
                <template x-if="tenantUrl">
                    <a :href="tenantUrl" target="_blank" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow transition flex items-center space-x-2">
                        <i class="fas fa-external-link-alt"></i>
                        <span>Visit Tenant Site</span>
                    </a>
                </template>
                <template x-if="tenantAdminUrl">
                    <a :href="tenantAdminUrl" class="px-5 py-2.5 bg-gray-900 hover:bg-black text-white text-sm font-semibold rounded-lg shadow transition flex items-center space-x-2">
                        <i class="fas fa-building"></i>
                        <span>Manage Tenant</span>
                    </a>
                </template>
            </div>
        </div>

        <!-- State 4: Failed State with Retry -->
        <div x-show="status === 'failed'" x-cloak class="bg-red-50 border border-red-200 rounded-xl p-6">
            <div class="flex items-start space-x-4">
                <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center text-lg flex-shrink-0">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="flex-1">
                    <h4 class="text-base font-bold text-red-900">Provisioning Encountered an Error</h4>
                    <p class="text-sm text-red-700 mt-1 font-mono" x-text="errorMessage"></p>
                    <div class="mt-4 flex items-center space-x-3">
                        <button type="button" @click="startProvisioning()" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg shadow transition flex items-center space-x-1.5">
                            <i class="fas fa-redo"></i>
                            <span>Retry Provisioning</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script>
    function tenantProvisioner(config) {
        return {
            status: 'idle',
            progress: 0,
            step: 1,
            stepTitle: 'Queued...',
            logs: [],
            tenantUrl: null,
            tenantAdminUrl: null,
            errorMessage: null,
            isSubmitting: false,
            showLogs: true,
            pollTimer: null,

            init() {
                if (config.initialState && config.initialState.status) {
                    this.applyState(config.initialState);
                    if (this.status === 'in_progress' || this.status === 'queued') {
                        this.startPolling();
                    }
                } else if (config.hasSession) {
                    this.status = 'idle';
                    this.pollStatus();
                }
            },

            applyState(data) {
                this.status = data.status || 'idle';
                this.progress = data.progress || 0;
                this.step = data.step || 1;
                this.stepTitle = data.step_title || '';
                this.logs = data.logs || [];
                this.tenantUrl = data.tenant_url || null;
                this.tenantAdminUrl = data.tenant_admin_url || null;
                this.errorMessage = data.error || null;

                if (data.is_completed) {
                    this.status = 'completed';
                    this.stopPolling();
                    window.removeEventListener('beforeunload', this.preventUnload);
                } else if (data.has_failed) {
                    this.status = 'failed';
                    this.stopPolling();
                    window.removeEventListener('beforeunload', this.preventUnload);
                }

                this.$nextTick(() => {
                    const el = document.getElementById('provisioningLogContainer');
                    if (el) el.scrollTop = el.scrollHeight;
                });
            },

            preventUnload(e) {
                e.preventDefault();
                e.returnValue = 'Tenant provisioning is in progress. Leaving now may interrupt status tracking.';
                return e.returnValue;
            },

            async startProvisioning() {
                if (this.isSubmitting) return;
                this.isSubmitting = true;
                this.status = 'queued';
                this.progress = 5;
                this.step = 1;
                this.stepTitle = 'Initializing background pipeline...';
                this.logs = ['[' + new Date().toLocaleTimeString() + '] Dispatching provisioning job...'];

                window.addEventListener('beforeunload', this.preventUnload);

                try {
                    const res = await fetch(config.submitUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': config.csrfToken
                        }
                    });

                    const data = await res.json();
                    if (data.success && data.status) {
                        this.applyState(data.status);
                        this.startPolling();
                    } else if (data.error) {
                        this.status = 'failed';
                        this.errorMessage = data.error;
                        this.stopPolling();
                    }
                } catch (err) {
                    console.error('Provisioning trigger error:', err);
                    this.pollStatus();
                    this.startPolling();
                } finally {
                    this.isSubmitting = false;
                }
            },

            startPolling() {
                if (this.pollTimer) clearInterval(this.pollTimer);
                this.pollTimer = setInterval(() => this.pollStatus(), 2000);
            },

            stopPolling() {
                if (this.pollTimer) {
                    clearInterval(this.pollTimer);
                    this.pollTimer = null;
                }
            },

            async pollStatus() {
                try {
                    const res = await fetch(config.pollUrl, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (data && data.status && data.status !== 'idle') {
                            this.applyState(data);
                        }
                    }
                } catch (e) {
                    console.warn('Poll error:', e);
                }
            }
        };
    }
    </script>
    @endif

    <!-- Action Buttons -->
    <div class="flex items-center justify-end space-x-3">
        <a href="{{ route('super-admin.invoices.print', $invoice->id) }}" target="_blank"
           class="inline-flex items-center space-x-2 px-6 py-3 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 smooth-transition shadow-sm">
            <i class="fas fa-print"></i>
            <span>Print Invoice</span>
        </a>
        @if($invoice->isPaid() && $invoice->tenant_id)
        <a href="{{ route('super-admin.tenants.show', $invoice->tenant_id) }}"
           class="inline-flex items-center space-x-2 px-6 py-3 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-lg text-sm font-medium hover:from-blue-600 hover:to-blue-700 smooth-transition shadow-lg">
            <i class="fas fa-building"></i>
            <span>View Tenant</span>
        </a>
        @endif
    </div>
</div>

<style>
.payment-method-card {
    position: relative;
    border: 2px solid #e5e7eb;
    border-radius: 1rem;
    padding: 1.5rem;
    background: white;
    transition: all 0.3s ease;
    overflow: hidden;
}

.payment-method-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #f97316, #ea580c);
    transform: scaleX(0);
    transition: transform 0.3s ease;
}

.payment-method-card:hover {
    border-color: #f97316;
    transform: translateY(-4px);
    box-shadow: 0 10px 25px rgba(249, 115, 22, 0.15);
}

.payment-method-card:hover::before {
    transform: scaleX(1);
}

.payment-method-card.selected {
    border-color: #f97316;
    background: linear-gradient(135deg, #fff7ed 0%, #ffffff 100%);
    box-shadow: 0 10px 25px rgba(249, 115, 22, 0.2);
}

.payment-method-card.selected::before {
    transform: scaleX(1);
}

.payment-check-icon {
    position: absolute;
    top: 1rem;
    right: 1rem;
    animation: checkIn 0.3s ease;
}

@keyframes checkIn {
    from {
        opacity: 0;
        transform: scale(0);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

.payment-card-content {
    position: relative;
}
</style>

<script>
function selectPaymentMethod(method) {
    // Update hidden input
    document.getElementById('selected_payment_method').value = method;
    
    // Update UI
    document.querySelectorAll('.payment-method-card').forEach(card => {
        card.classList.remove('selected');
        const checkIcon = card.querySelector('.payment-check-icon');
        checkIcon.classList.add('hidden');
    });
    
    const selectedCard = document.querySelector(`[data-method="${method}"]`);
    selectedCard.classList.add('selected');
    const checkIcon = selectedCard.querySelector('.payment-check-icon');
    checkIcon.classList.remove('hidden');
    
    // Show payment details
    const paymentDetails = document.getElementById('payment_details');
    paymentDetails.classList.remove('hidden');
    
    // Update payment method info
    const paymentInfo = document.getElementById('payment_method_info');
    const referenceField = document.getElementById('reference_field');
    const submitBtn = document.getElementById('submit_payment_btn');
    const submitBtnText = document.getElementById('submit_btn_text');
    
    if (method === 'bkash') {
        paymentInfo.textContent = 'You will be redirected to bKash payment gateway to complete the transaction.';
        referenceField.style.display = 'none';
        submitBtnText.innerHTML = '<i class="fas fa-mobile-alt mr-2"></i>Pay with bKash';
        submitBtn.disabled = false;
    } else if (method === 'piprapay') {
        paymentInfo.textContent = 'You will be redirected to PipraPay payment gateway to complete the transaction.';
        referenceField.style.display = 'none';
        submitBtnText.innerHTML = '<i class="fas fa-credit-card mr-2"></i>Pay with PipraPay';
        submitBtn.disabled = false;
    } else if (method === 'uddoktapay') {
        paymentInfo.textContent = 'You will be redirected to UddoktaPay payment gateway to complete the transaction.';
        referenceField.style.display = 'none';
        submitBtnText.innerHTML = '<i class="fas fa-wallet mr-2"></i>Pay with UddoktaPay';
        submitBtn.disabled = false;
    } else if (method === 'cash') {
        paymentInfo.textContent = 'Enter payment details and reference number for cash or bank transfer.';
        referenceField.style.display = 'block';
        submitBtnText.innerHTML = '<i class="fas fa-check-circle mr-2"></i>Process Cash Payment';
        submitBtn.disabled = false;
    }
}

// Form submission handler
document.getElementById('payment_form').addEventListener('submit', function(e) {
    const selectedMethod = document.getElementById('selected_payment_method').value;
    
    if (!selectedMethod) {
        e.preventDefault();
        alert('Please select a payment method');
        return false;
    }
    
    // If Bkash, the form will be handled by the controller redirect
    if (selectedMethod === 'bkash') {
        // Let the form submit normally - controller will redirect to Bkash
    }
});
</script>
@endsection

