@extends('layouts.app')

@section('title', 'Employee Commission Settings')

@section('content')
<div class="max-w-5xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    {{-- Header --}}
    <div class="mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-amber-500 to-orange-600 rounded-2xl flex items-center justify-center shadow-lg shadow-orange-500/20">
                    <i class="fas fa-coins text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Employee Commission Settings</h1>
                    <p class="text-sm text-gray-600 mt-0.5">
                        Configure enterprise commission formulas, customer assignment rules, and payout policies.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('commissions.index') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl shadow-xs hover:bg-gray-50 focus:outline-hidden focus:ring-2 focus:ring-orange-500">
                    <i class="fas fa-list-check mr-2 text-orange-500"></i> Commission Ledger
                </a>
            </div>
        </div>
    </div>

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 px-4 py-3.5 rounded-r-xl flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <i class="fas fa-check-circle text-emerald-500 text-lg"></i>
                <span class="font-medium text-sm">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.closest('div').remove()" class="text-emerald-600 hover:text-emerald-800 p-1">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="mb-6 bg-rose-50 border-l-4 border-rose-500 text-rose-800 px-4 py-3.5 rounded-r-xl shadow-xs">
            <div class="flex items-center gap-2 mb-2 font-semibold text-sm">
                <i class="fas fa-triangle-exclamation text-rose-500 text-lg"></i>
                <span>Please correct the following errors:</span>
            </div>
            <ul class="list-disc list-inside text-sm space-y-1 text-rose-700">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('marketing.commission-settings.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- 1. Master System Switch --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden">
            <div class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-gradient-to-r from-orange-50/50 via-white to-amber-50/30">
                <div class="flex items-start gap-3.5">
                    <div class="p-2.5 bg-orange-100/80 rounded-xl text-orange-600 mt-0.5">
                        <i class="fas fa-power-off text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">Commission System Activation</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Master switch to enable or suspend all commission calculations across POS and Sales Orders without losing saved configuration.
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3 self-start sm:self-center">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="is_enabled" value="0">
                        <input type="checkbox" name="is_enabled" value="1" class="sr-only peer" id="masterSwitch"
                            {{ old('is_enabled', $settings['is_enabled'] ?? true) ? 'checked' : '' }}>
                        <div class="w-13 h-7 bg-gray-200 peer-focus:outline-hidden peer-focus:ring-2 peer-focus:ring-orange-400 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-orange-600"></div>
                        <span class="ml-3 text-sm font-medium text-gray-800" id="masterSwitchLabel">
                            {{ old('is_enabled', $settings['is_enabled'] ?? true) ? 'Active' : 'Disabled' }}
                        </span>
                    </label>
                </div>
            </div>
        </div>

        {{-- 2. Base Rates & Rules --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-orange-50/30 border-b border-gray-100">
                <h2 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-percent text-orange-500"></i>
                    Base Rates & Referral Commissions
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Standard commission percentages and one-time customer acquisition rewards.</p>
            </div>
            <div class="p-6 space-y-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    {{-- Default Sales Commission % --}}
                    <div>
                        <label for="employee_commission_rate" class="block text-sm font-medium text-gray-700 mb-1">
                            Default Sales Commission Rate (%) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative rounded-xl shadow-xs">
                            <input type="number" name="employee_commission_rate" id="employee_commission_rate"
                                value="{{ old('employee_commission_rate', $settings['employee_commission_rate'] ?? 0) }}"
                                min="0" max="100" step="0.01"
                                class="block w-full rounded-xl border-gray-300 pr-10 focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('employee_commission_rate') border-rose-500 @enderror"
                                placeholder="0.00">
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                <span class="text-gray-500 font-semibold sm:text-sm">%</span>
                            </div>
                        </div>
                        <p class="mt-1.5 text-xs text-gray-500">Standard rate applied to sales orders when no customer group override is configured.</p>
                        @error('employee_commission_rate')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Customer Added One-time Amount --}}
                    <div>
                        <label for="employee_commission_customer_added_amount" class="block text-sm font-medium text-gray-700 mb-1">
                            Customer Acquisition Bonus
                        </label>
                        <div class="relative rounded-xl shadow-xs">
                            <input type="number" name="employee_commission_customer_added_amount" id="employee_commission_customer_added_amount"
                                value="{{ old('employee_commission_customer_added_amount', $settings['employee_commission_customer_added_amount'] ?? 0) }}"
                                min="0" step="0.01"
                                class="block w-full rounded-xl border-gray-300 pr-16 focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('employee_commission_customer_added_amount') border-rose-500 @enderror"
                                placeholder="0.00">
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                <span class="text-gray-500 font-medium sm:text-xs uppercase">BDT</span>
                            </div>
                        </div>
                        <p class="mt-1.5 text-xs text-gray-500">One-time fixed reward credited when an employee is assigned during new customer registration.</p>
                        @error('employee_commission_customer_added_amount')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Enterprise Calculation & Recipient Strategy --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-orange-50/30 border-b border-gray-100">
                <h2 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-sliders text-orange-500"></i>
                    Calculation Basis & Recipient Assignment
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Determine the formula basis and how earned commissions are distributed between staff.</p>
            </div>
            <div class="p-6 space-y-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    {{-- Calculation Basis --}}
                    <div>
                        <label for="employee_commission_calculation_base" class="block text-sm font-medium text-gray-700 mb-1">
                            Calculation Basis
                        </label>
                        <select name="employee_commission_calculation_base" id="employee_commission_calculation_base"
                            class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            <option value="order_total" {{ old('employee_commission_calculation_base', $settings['employee_commission_calculation_base'] ?? 'order_total') === 'order_total' ? 'selected' : '' }}>
                                Grand Total (Order Total)
                            </option>
                            <option value="subtotal" {{ old('employee_commission_calculation_base', $settings['employee_commission_calculation_base'] ?? 'order_total') === 'subtotal' ? 'selected' : '' }}>
                                Subtotal (Net of Tax/Ship)
                            </option>
                            <option value="gross_profit" {{ old('employee_commission_calculation_base', $settings['employee_commission_calculation_base'] ?? 'order_total') === 'gross_profit' ? 'selected' : '' }}>
                                Gross Margin (Revenue − COGS)
                            </option>
                        </select>
                        <p class="mt-1.5 text-xs text-gray-500">Monetary basis for percentage rate.</p>
                    </div>

                    {{-- Recipient Strategy --}}
                    <div>
                        <label for="employee_commission_recipient_mode" class="block text-sm font-medium text-gray-700 mb-1">
                            Recipient Mode
                        </label>
                        <select name="employee_commission_recipient_mode" id="employee_commission_recipient_mode"
                            class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            <option value="assigned_customer_rep" {{ old('employee_commission_recipient_mode', $settings['employee_commission_recipient_mode'] ?? 'assigned_customer_rep') === 'assigned_customer_rep' ? 'selected' : '' }}>
                                Customer's Assigned Rep
                            </option>
                            <option value="cashier_salesperson" {{ old('employee_commission_recipient_mode', $settings['employee_commission_recipient_mode'] ?? 'assigned_customer_rep') === 'cashier_salesperson' ? 'selected' : '' }}>
                                Counter Cashier / Salesperson
                            </option>
                            <option value="hybrid" {{ old('employee_commission_recipient_mode', $settings['employee_commission_recipient_mode'] ?? 'assigned_customer_rep') === 'hybrid' ? 'selected' : '' }}>
                                Hybrid (Split / Multi-attribution)
                            </option>
                        </select>
                        <p class="mt-1.5 text-xs text-gray-500">Defines credited staff member.</p>
                    </div>

                    {{-- Payout Trigger --}}
                    <div>
                        <label for="employee_commission_payout_trigger" class="block text-sm font-medium text-gray-700 mb-1">
                            Qualification Trigger
                        </label>
                        <select name="employee_commission_payout_trigger" id="employee_commission_payout_trigger"
                            class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            <option value="order_completed" {{ old('employee_commission_payout_trigger', $settings['employee_commission_payout_trigger'] ?? 'order_completed') === 'order_completed' ? 'selected' : '' }}>
                                On Order Completion (POS/Retail)
                            </option>
                            <option value="payment_collected" {{ old('employee_commission_payout_trigger', $settings['employee_commission_payout_trigger'] ?? 'order_completed') === 'payment_collected' ? 'selected' : '' }}>
                                On Full Payment (Wholesale/Credit)
                            </option>
                        </select>
                        <p class="mt-1.5 text-xs text-gray-500">When commission is validated.</p>
                    </div>

                    {{-- Holding Period --}}
                    <div>
                        <label for="employee_commission_holding_days" class="block text-sm font-medium text-gray-700 mb-1">
                            Holding Buffer (Days)
                        </label>
                        <div class="relative rounded-xl shadow-xs">
                            <input type="number" name="employee_commission_holding_days" id="employee_commission_holding_days"
                                value="{{ old('employee_commission_holding_days', $settings['employee_commission_holding_days'] ?? 0) }}"
                                min="0" max="365" step="1"
                                class="block w-full rounded-xl border-gray-300 pr-14 focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('employee_commission_holding_days') border-rose-500 @enderror"
                                placeholder="0">
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                <span class="text-gray-500 text-xs">Days</span>
                            </div>
                        </div>
                        <p class="mt-1.5 text-xs text-gray-500">Return window buffer (0 = instant).</p>
                    </div>
                </div>

                {{-- Hybrid Split Configurator (Conditional) --}}
                <div id="hybridSplitWrap" class="{{ old('employee_commission_recipient_mode', $settings['employee_commission_recipient_mode'] ?? 'assigned_customer_rep') === 'hybrid' ? '' : 'hidden' }} mt-4 pt-4 border-t border-gray-100">
                    <div class="bg-amber-50/60 border border-amber-200/80 rounded-xl p-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h4 class="text-sm font-semibold text-amber-950 flex items-center gap-1.5">
                                    <i class="fas fa-arrows-split-up-and-left text-amber-600"></i>
                                    Hybrid Mode Split Ratio
                                </h4>
                                <p class="text-xs text-amber-800 mt-0.5">
                                    Define the percentage division between Counter Cashier and Customer's Assigned Rep when both are associated with the sale.
                                </p>
                            </div>
                            <div class="flex items-center gap-3 w-full sm:w-auto">
                                <div class="flex items-center gap-2">
                                    <label for="employee_commission_hybrid_cashier_share" class="text-xs font-semibold text-gray-700 whitespace-nowrap">
                                        Cashier Share:
                                    </label>
                                    <div class="relative w-28">
                                        <input type="number" name="employee_commission_hybrid_cashier_share" id="employee_commission_hybrid_cashier_share"
                                            value="{{ old('employee_commission_hybrid_cashier_share', $settings['employee_commission_hybrid_cashier_share'] ?? 50) }}"
                                            min="0" max="100" step="1"
                                            class="block w-full rounded-xl border-gray-300 pr-8 focus:border-orange-500 focus:ring-orange-500 text-sm font-bold bg-white text-gray-900">
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                            <span class="text-gray-500 text-xs font-bold">%</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-xs font-medium text-gray-600 bg-white px-3 py-2 rounded-xl border border-gray-200">
                                    Rep Share: <strong id="hybridRepShareText" class="text-orange-600">{{ 100 - (int) old('employee_commission_hybrid_cashier_share', $settings['employee_commission_hybrid_cashier_share'] ?? 50) }}%</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Order Limits & Thresholds --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-orange-50/30 border-b border-gray-100">
                <h2 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-filter-circle-dollar text-orange-500"></i>
                    Order Thresholds & Caps
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Define order qualification boundaries and payout ceilings.</p>
            </div>
            <div class="p-6 space-y-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label for="employee_commission_min_order_amount" class="block text-sm font-medium text-gray-700 mb-1">
                            Minimum Qualifying Order Amount
                        </label>
                        <div class="relative rounded-xl shadow-xs">
                            <input type="number" name="employee_commission_min_order_amount" id="employee_commission_min_order_amount"
                                value="{{ old('employee_commission_min_order_amount', $settings['employee_commission_min_order_amount'] ?? 0) }}"
                                min="0" step="0.01"
                                class="block w-full rounded-xl border-gray-300 pr-16 focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('employee_commission_min_order_amount') border-rose-500 @enderror"
                                placeholder="0.00">
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                <span class="text-gray-500 font-medium sm:text-xs uppercase">BDT</span>
                            </div>
                        </div>
                        <p class="mt-1.5 text-xs text-gray-500">Orders with grand total below this threshold receive 0 commission (0 = no minimum).</p>
                        @error('employee_commission_min_order_amount')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="employee_commission_max_per_order" class="block text-sm font-medium text-gray-700 mb-1">
                            Maximum Commission Cap Per Order
                        </label>
                        <div class="relative rounded-xl shadow-xs">
                            <input type="number" name="employee_commission_max_per_order" id="employee_commission_max_per_order"
                                value="{{ old('employee_commission_max_per_order', $settings['employee_commission_max_per_order'] ?? 0) }}"
                                min="0" step="0.01"
                                class="block w-full rounded-xl border-gray-300 pr-16 focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('employee_commission_max_per_order') border-rose-500 @enderror"
                                placeholder="0.00">
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                <span class="text-gray-500 font-medium sm:text-xs uppercase">BDT</span>
                            </div>
                        </div>
                        <p class="mt-1.5 text-xs text-gray-500">Maximum payout cap per single sales transaction (0 = uncapped).</p>
                        @error('employee_commission_max_per_order')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. Customer Group Rates --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-orange-50/30 border-b border-gray-100">
                <h2 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-users-viewfinder text-orange-500"></i>
                    Customer Group Commission Overrides (Optional)
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Override standard commission percentage based on customer classification group.</p>
            </div>
            <div class="p-6 space-y-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                    <div>
                        <label for="employee_commission_rate_retail" class="block text-sm font-medium text-gray-700 mb-1">
                            Retail Customers (%)
                        </label>
                        <div class="relative rounded-xl shadow-xs">
                            <input type="number" name="employee_commission_rate_retail" id="employee_commission_rate_retail"
                                value="{{ old('employee_commission_rate_retail', $settings['employee_commission_rate_retail'] ?? '') }}"
                                min="0" max="100" step="0.01"
                                class="block w-full rounded-xl border-gray-300 pr-10 focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('employee_commission_rate_retail') border-rose-500 @enderror"
                                placeholder="Default">
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                <span class="text-gray-400 font-semibold sm:text-sm">%</span>
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-gray-400">Leave blank to use default rate.</p>
                    </div>

                    <div>
                        <label for="employee_commission_rate_wholesale" class="block text-sm font-medium text-gray-700 mb-1">
                            Wholesale Customers (%)
                        </label>
                        <div class="relative rounded-xl shadow-xs">
                            <input type="number" name="employee_commission_rate_wholesale" id="employee_commission_rate_wholesale"
                                value="{{ old('employee_commission_rate_wholesale', $settings['employee_commission_rate_wholesale'] ?? '') }}"
                                min="0" max="100" step="0.01"
                                class="block w-full rounded-xl border-gray-300 pr-10 focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('employee_commission_rate_wholesale') border-rose-500 @enderror"
                                placeholder="Default">
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                <span class="text-gray-400 font-semibold sm:text-sm">%</span>
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-gray-400">Leave blank to use default rate.</p>
                    </div>

                    <div>
                        <label for="employee_commission_rate_vip" class="block text-sm font-medium text-gray-700 mb-1">
                            VIP Customers (%)
                        </label>
                        <div class="relative rounded-xl shadow-xs">
                            <input type="number" name="employee_commission_rate_vip" id="employee_commission_rate_vip"
                                value="{{ old('employee_commission_rate_vip', $settings['employee_commission_rate_vip'] ?? '') }}"
                                min="0" max="100" step="0.01"
                                class="block w-full rounded-xl border-gray-300 pr-10 focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('employee_commission_rate_vip') border-rose-500 @enderror"
                                placeholder="Default">
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                <span class="text-gray-400 font-semibold sm:text-sm">%</span>
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-gray-400">Leave blank to use default rate.</p>
                    </div>
                </div>

                @php
                    $extraGroups = collect($customerGroups ?? [])
                        ->filter(fn ($g) => !in_array($g, ['retail', 'wholesale', 'vip'], true))
                        ->values();
                @endphp
                @if($extraGroups->isNotEmpty())
                    <div class="pt-4 border-t border-gray-100">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-3 flex items-center gap-1.5">
                            <i class="fas fa-tags text-orange-400"></i> Additional Detected Customer Groups
                        </h3>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            @foreach($extraGroups as $grp)
                                @php
                                    $val = old("customer_group_rates.{$grp}", $settings['customer_group_rates'][$grp] ?? '');
                                @endphp
                                <div>
                                    <label for="group_rate_{{ $grp }}" class="block text-xs font-medium text-gray-700 mb-1 capitalize">
                                        {{ str_replace(['_', '-'], ' ', $grp) }} (%)
                                    </label>
                                    <div class="relative rounded-xl shadow-xs">
                                        <input type="number" name="customer_group_rates[{{ $grp }}]" id="group_rate_{{ $grp }}"
                                            value="{{ $val !== null ? $val : '' }}"
                                            min="0" max="100" step="0.01"
                                            class="block w-full rounded-xl border-gray-300 pr-10 focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                                            placeholder="Default">
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                            <span class="text-gray-400 font-semibold sm:text-sm">%</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- 6. Non-Commissionable Categories Exclusions --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-orange-50/30 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-shield-halved text-orange-500"></i>
                        Non-Commissionable Categories (Margin Protection)
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">Line totals for items in selected categories will be deducted from the percentage commission calculation base.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="clearAllCategoriesBtn" class="text-xs text-gray-500 hover:text-orange-600 font-medium px-2.5 py-1 rounded-lg hover:bg-orange-50 transition-colors cursor-pointer">
                        Clear All
                    </button>
                </div>
            </div>
            <div class="p-6">
                @php
                    $excludedCats = collect(old('excluded_categories', $settings['employee_commission_excluded_categories'] ?? []))->map(fn ($id) => (int) $id)->all();
                @endphp
                @if(isset($categories) && $categories->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                        @foreach($categories as $cat)
                            @php
                                $isExcluded = in_array((int) $cat->id, $excludedCats, true);
                            @endphp
                            <label class="category-pill-label relative flex items-center p-3 rounded-xl border {{ $isExcluded ? 'border-orange-500 bg-orange-50/60 text-orange-950 font-medium' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }} cursor-pointer transition-all">
                                <input type="checkbox" name="excluded_categories[]" value="{{ $cat->id }}" class="category-checkbox rounded border-gray-300 text-orange-600 focus:ring-orange-500 mr-2.5 h-4 w-4" {{ $isExcluded ? 'checked' : '' }}>
                                <span class="text-xs truncate" title="{{ $cat->name }}">{{ $cat->name }}</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-gray-400 italic">No product categories currently configured in catalog.</p>
                @endif
            </div>
        </div>

        {{-- 7. Fixed Product Commission Rules --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-orange-50/30 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-boxes-stacked text-orange-500"></i>
                        Fixed Commission by Product (Unit-based)
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">Fixed monetary reward per sold unit for designated high-priority or featured items.</p>
                </div>
                <button type="button" id="addFixedProductRow" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 shadow-xs transition-all cursor-pointer">
                    <i class="fas fa-plus"></i> Add Product Rule
                </button>
            </div>
            <div class="p-6">
                <div id="fixedProductsWrap" class="space-y-3">
                    @php
                        $rows = old('fixed_products', $settings['employee_commission_fixed_products'] ?? []);
                    @endphp

                    @forelse($rows as $idx => $row)
                        @php
                            $pid = isset($row['product_id']) ? (int) $row['product_id'] : 0;
                            $amt = isset($row['amount']) ? (float) $row['amount'] : 0.0;
                            $sp = $pid > 0 ? ($selectedProducts[$pid] ?? null) : null;
                            $initialLabel = $sp ? ($sp->name . ($sp->sku ? " ({$sp->sku})" : '')) : ($pid > 0 ? "Product #{$pid}" : '');
                        @endphp
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 border border-gray-200 rounded-xl p-3.5 bg-gray-50/40 fixed-product-row transition-all hover:border-orange-300">
                            <div class="sm:col-span-8">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Product</label>
                                <div class="relative">
                                    <input type="hidden" name="fixed_products[{{ $idx }}][product_id]" class="fixed-product-id" value="{{ $pid }}">
                                    <div class="relative">
                                        <input type="text" class="fixed-product-search block w-full rounded-xl border-gray-300 pl-9 pr-8 shadow-xs focus:border-orange-500 focus:ring-orange-500 sm:text-sm bg-white"
                                            placeholder="Search by product name, SKU or barcode..."
                                            value="{{ $initialLabel }}"
                                            autocomplete="off">
                                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                            <i class="fas fa-search text-xs"></i>
                                        </div>
                                        <button type="button" class="clear-product-btn {{ $pid > 0 ? '' : 'hidden' }} absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
                                            <i class="fas fa-circle-xmark text-xs"></i>
                                        </button>
                                    </div>
                                    <div class="fixed-product-results hidden absolute z-30 mt-1 w-full max-h-56 overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-xl divide-y divide-gray-100"></div>
                                </div>
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Fixed Amount / Unit</label>
                                <div class="relative rounded-xl shadow-xs">
                                    <input type="number" step="0.01" min="0" name="fixed_products[{{ $idx }}][amount]" value="{{ $amt }}"
                                        class="block w-full rounded-xl border-gray-300 pr-14 focus:border-orange-500 focus:ring-orange-500 sm:text-sm bg-white" placeholder="0.00">
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                        <span class="text-gray-400 text-xs uppercase">BDT</span>
                                    </div>
                                </div>
                            </div>
                            <div class="sm:col-span-1 flex items-end">
                                <button type="button" class="remove-fixed-row inline-flex items-center justify-center w-full h-9.5 rounded-xl border border-rose-200 text-rose-600 bg-rose-50/50 hover:bg-rose-100 transition-colors cursor-pointer" title="Remove row">
                                    <i class="fas fa-trash-can text-sm"></i>
                                </button>
                            </div>
                        </div>
                    @empty
                        <div id="noFixedRulesMsg" class="py-8 text-center border-2 border-dashed border-gray-200 rounded-xl bg-gray-50/30">
                            <i class="fas fa-tag text-gray-400 text-2xl mb-2"></i>
                            <p class="text-sm text-gray-500">No fixed product commissions configured yet.</p>
                            <p class="text-xs text-gray-400 mt-0.5">Click "Add Product Rule" to assign custom unit rewards for individual items.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 8. Live Commission Formula Simulator (Interactive Enterprise Widget) --}}
        <div class="bg-white rounded-2xl shadow-sm border border-orange-200 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-orange-500/10 via-amber-500/5 to-transparent border-b border-orange-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-orange-500 rounded-xl text-white shadow-xs">
                        <i class="fas fa-calculator text-base"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Live Commission Policy Simulator</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Simulate actual transactions using current form rules in real time before saving.</p>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-800 self-start sm:self-center">
                    <span class="w-2 h-2 rounded-full bg-orange-500 animate-pulse"></span> Live Reactive
                </span>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    {{-- Simulator Left: Inputs --}}
                    <div class="lg:col-span-5 space-y-4 bg-gray-50/70 p-4 rounded-xl border border-gray-200/80">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-600 mb-1 flex items-center gap-1.5">
                            <i class="fas fa-sliders text-orange-500"></i> Simulation Test Inputs
                        </h4>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Simulated Order Amount</label>
                            <div class="relative rounded-xl shadow-xs">
                                <input type="number" id="simOrderAmount" value="10000" min="0" step="100"
                                    class="block w-full rounded-xl border-gray-300 pr-14 focus:border-orange-500 focus:ring-orange-500 sm:text-sm bg-white font-semibold text-gray-900">
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                    <span class="text-gray-400 text-xs font-bold">BDT</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Customer Classification</label>
                            <select id="simCustomerGroup" class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 sm:text-sm bg-white">
                                <option value="default">Standard / Default Customer</option>
                                <option value="retail">Retail Customer</option>
                                <option value="wholesale">Wholesale Customer</option>
                                <option value="vip">VIP Customer</option>
                                @foreach($extraGroups ?? [] as $grp)
                                    <option value="{{ $grp }}">{{ ucfirst(str_replace(['_', '-'], ' ', $grp)) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Excluded Categories Items Total (Non-Commissionable)</label>
                            <div class="relative rounded-xl shadow-xs">
                                <input type="number" id="simExcludedAmount" value="0" min="0" step="50"
                                    class="block w-full rounded-xl border-gray-300 pr-14 focus:border-orange-500 focus:ring-orange-500 sm:text-sm bg-white">
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                    <span class="text-gray-400 text-xs font-bold">BDT</span>
                                </div>
                            </div>
                            <p class="text-[11px] text-gray-500 mt-1">Simulates line totals for items in non-commissionable categories.</p>
                        </div>

                        <div class="pt-2 border-t border-gray-200">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Fixed Commission Item Simulation</label>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <input type="number" id="simFixedQty" value="0" min="0" step="1" placeholder="Units"
                                        class="block w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 text-xs bg-white">
                                    <span class="text-[10px] text-gray-500 mt-0.5 block">Units Sold</span>
                                </div>
                                <div>
                                    <input type="number" id="simFixedRate" value="50" min="0" step="5" placeholder="BDT / Unit"
                                        class="block w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 text-xs bg-white">
                                    <span class="text-[10px] text-gray-500 mt-0.5 block">Reward / Unit (BDT)</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Simulator Right: Real-time Outputs --}}
                    <div class="lg:col-span-7 flex flex-col justify-between space-y-4">
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="bg-orange-50/70 border border-orange-100 rounded-xl p-3">
                                <span class="text-[11px] font-medium text-orange-800 block">Fixed Spiff</span>
                                <span id="simOutFixed" class="text-base font-bold text-orange-950 mt-1 block">BDT 0.00</span>
                            </div>
                            <div class="bg-blue-50/70 border border-blue-100 rounded-xl p-3">
                                <span class="text-[11px] font-medium text-blue-800 block">Eligible Base</span>
                                <span id="simOutBase" class="text-base font-bold text-blue-950 mt-1 block">BDT 10,000.00</span>
                            </div>
                            <div class="bg-purple-50/70 border border-purple-100 rounded-xl p-3">
                                <span class="text-[11px] font-medium text-purple-800 block">Applied Rate</span>
                                <span id="simOutRate" class="text-base font-bold text-purple-950 mt-1 block">0.00%</span>
                            </div>
                            <div class="bg-emerald-50/80 border border-emerald-200 rounded-xl p-3">
                                <span class="text-[11px] font-medium text-emerald-800 block">Total Payout</span>
                                <span id="simOutTotal" class="text-base font-bold text-emerald-700 mt-1 block">BDT 0.00</span>
                            </div>
                        </div>

                        {{-- Calculation Flow Breakdown --}}
                        <div class="bg-gray-50/90 rounded-xl p-4 border border-gray-200 space-y-2 text-xs text-gray-700">
                            <div class="font-semibold text-gray-900 flex items-center justify-between pb-1.5 border-b border-gray-200">
                                <span>Formula Step-by-Step Audit</span>
                                <span id="simStatusBadge" class="text-[11px] px-2 py-0.5 rounded-full font-medium bg-emerald-100 text-emerald-800">Qualifies</span>
                            </div>
                            <div class="flex justify-between py-0.5">
                                <span class="text-gray-500">1. Gross Calculation Base:</span>
                                <span id="simAuditGross" class="font-mono font-medium">BDT 10,000.00</span>
                            </div>
                            <div class="flex justify-between py-0.5 text-rose-600">
                                <span>2. Excluded Categories & Fixed Deductions:</span>
                                <span id="simAuditDeductions" class="font-mono font-medium">- BDT 0.00</span>
                            </div>
                            <div class="flex justify-between py-0.5 font-medium text-gray-900 border-t border-dashed border-gray-200 pt-1">
                                <span>3. Net Percentage Base:</span>
                                <span id="simAuditNet" class="font-mono font-bold">BDT 10,000.00</span>
                            </div>
                            <div class="flex justify-between py-0.5">
                                <span class="text-gray-500">4. Percentage Commission:</span>
                                <span id="simAuditPercent" class="font-mono font-medium">BDT 0.00</span>
                            </div>
                            <div class="flex justify-between py-0.5">
                                <span class="text-gray-500">5. Fixed Product Spiff:</span>
                                <span id="simAuditFixed" class="font-mono font-medium">+ BDT 0.00</span>
                            </div>
                            <div class="flex justify-between py-1 border-t border-gray-300 font-bold text-gray-900 text-sm">
                                <span>Final Net Commission Payable:</span>
                                <span id="simAuditTotal" class="font-mono text-emerald-600">BDT 0.00</span>
                            </div>
                        </div>

                        {{-- Recipient Distribution Preview --}}
                        <div id="simRecipientPreview" class="p-3 bg-amber-50/50 rounded-xl border border-amber-200/80 text-xs text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <span class="flex items-center gap-1.5">
                                <i class="fas fa-user-check text-amber-600"></i>
                                <span id="simRecipientText">Payable to: <strong>Assigned Account Manager</strong></span>
                            </span>
                            <span id="simSplitBreakdown" class="font-mono font-semibold text-amber-950"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer Actions --}}
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-4 pt-2">
            <a href="{{ route('commissions.index') }}" class="inline-flex items-center justify-center text-sm font-medium text-gray-600 hover:text-gray-900 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Return to Commission Ledger
            </a>
            <button type="submit" class="inline-flex items-center justify-center px-6 py-3 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 shadow-md shadow-orange-500/25 transition-all cursor-pointer">
                <i class="fas fa-save mr-2"></i> Save Commission Settings
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrap = document.getElementById('fixedProductsWrap');
    const btn = document.getElementById('addFixedProductRow');
    const masterSwitch = document.getElementById('masterSwitch');
    const masterSwitchLabel = document.getElementById('masterSwitchLabel');
    const recipientModeSelect = document.getElementById('employee_commission_recipient_mode');
    const hybridSplitWrap = document.getElementById('hybridSplitWrap');
    const hybridCashierInput = document.getElementById('employee_commission_hybrid_cashier_share');
    const hybridRepShareText = document.getElementById('hybridRepShareText');
    const clearAllCategoriesBtn = document.getElementById('clearAllCategoriesBtn');
    const searchUrl = `{{ route('marketing.commission-settings.search-products') }}`;

    // Master Switch Toggle Text
    if (masterSwitch && masterSwitchLabel) {
        masterSwitch.addEventListener('change', function () {
            masterSwitchLabel.textContent = this.checked ? 'Active' : 'Disabled';
            runSimulation();
        });
    }

    // Recipient Mode Toggle for Hybrid Split
    if (recipientModeSelect && hybridSplitWrap) {
        recipientModeSelect.addEventListener('change', function () {
            if (this.value === 'hybrid') {
                hybridSplitWrap.classList.remove('hidden');
            } else {
                hybridSplitWrap.classList.add('hidden');
            }
            runSimulation();
        });
    }

    // Hybrid Split input listener
    if (hybridCashierInput && hybridRepShareText) {
        hybridCashierInput.addEventListener('input', function () {
            const cashierShare = Math.max(0, Math.min(100, parseFloat(this.value) || 0));
            hybridRepShareText.textContent = `${(100 - cashierShare).toFixed(0)}%`;
            runSimulation();
        });
    }

    // Category Exclusions Pills Toggle & Clear
    document.querySelectorAll('.category-checkbox').forEach(function (cb) {
        cb.addEventListener('change', function () {
            const label = this.closest('.category-pill-label');
            if (label) {
                if (this.checked) {
                    label.classList.add('border-orange-500', 'bg-orange-50/60', 'text-orange-950', 'font-medium');
                    label.classList.remove('border-gray-200', 'bg-white', 'text-gray-700');
                } else {
                    label.classList.remove('border-orange-500', 'bg-orange-50/60', 'text-orange-950', 'font-medium');
                    label.classList.add('border-gray-200', 'bg-white', 'text-gray-700');
                }
            }
            runSimulation();
        });
    });

    if (clearAllCategoriesBtn) {
        clearAllCategoriesBtn.addEventListener('click', function () {
            document.querySelectorAll('.category-checkbox').forEach(function (cb) {
                cb.checked = false;
                const label = cb.closest('.category-pill-label');
                if (label) {
                    label.classList.remove('border-orange-500', 'bg-orange-50/60', 'text-orange-950', 'font-medium');
                    label.classList.add('border-gray-200', 'bg-white', 'text-gray-700');
                }
            });
            runSimulation();
        });
    }

    // Fixed Products Table Logic
    if (wrap && btn) {
        let idxCounter = wrap.querySelectorAll('.fixed-product-row').length + 10;

        btn.addEventListener('click', function () {
            const noMsg = document.getElementById('noFixedRulesMsg');
            if (noMsg) noMsg.remove();

            const row = document.createElement('div');
            row.className = 'grid grid-cols-1 sm:grid-cols-12 gap-3 border border-gray-200 rounded-xl p-3.5 bg-gray-50/40 fixed-product-row transition-all hover:border-orange-300';
            row.innerHTML = `
                <div class="sm:col-span-8">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-medium text-gray-600">Product</label>
                        <span class="selected-product-price-badge hidden text-xs text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">
                            Price: BDT <span class="price-val">0.00</span>
                        </span>
                    </div>
                    <div class="relative">
                        <input type="hidden" name="fixed_products[${idxCounter}][product_id]" class="fixed-product-id" value="">
                        <div class="relative">
                            <input type="text" class="fixed-product-search block w-full rounded-xl border-gray-300 pl-9 pr-8 shadow-xs focus:border-orange-500 focus:ring-orange-500 sm:text-sm bg-white"
                                placeholder="Search by product name, SKU or barcode..."
                                autocomplete="off">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                <i class="fas fa-search text-xs"></i>
                            </div>
                            <button type="button" class="clear-product-btn hidden absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
                                <i class="fas fa-circle-xmark text-xs"></i>
                            </button>
                        </div>
                        <div class="fixed-product-results hidden absolute z-30 mt-1 w-full max-h-56 overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-xl divide-y divide-gray-100"></div>
                    </div>
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-medium text-gray-600 mb-1">Fixed Amount / Unit</label>
                    <div class="relative rounded-xl shadow-xs">
                        <input type="number" step="0.01" min="0" name="fixed_products[${idxCounter}][amount]" value="0"
                            class="block w-full rounded-xl border-gray-300 pr-14 focus:border-orange-500 focus:ring-orange-500 sm:text-sm bg-white" placeholder="0.00">
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                            <span class="text-gray-400 text-xs uppercase">BDT</span>
                        </div>
                    </div>
                </div>
                <div class="sm:col-span-1 flex items-end">
                    <button type="button" class="remove-fixed-row inline-flex items-center justify-center w-full h-9.5 rounded-xl border border-rose-200 text-rose-600 bg-rose-50/50 hover:bg-rose-100 transition-colors cursor-pointer" title="Remove row">
                        <i class="fas fa-trash-can text-sm"></i>
                    </button>
                </div>
            `;
            wrap.appendChild(row);
            bindProductSearch(row);
            idxCounter++;
        });

        wrap.addEventListener('click', function (e) {
            const removeBtn = e.target.closest('.remove-fixed-row');
            if (!removeBtn) return;
            const row = removeBtn.closest('.fixed-product-row');
            if (row) {
                row.remove();
                if (wrap.querySelectorAll('.fixed-product-row').length === 0) {
                    wrap.innerHTML = `
                        <div id="noFixedRulesMsg" class="py-8 text-center border-2 border-dashed border-gray-200 rounded-xl bg-gray-50/30">
                            <i class="fas fa-tag text-gray-400 text-2xl mb-2"></i>
                            <p class="text-sm text-gray-500">No fixed product commissions configured yet.</p>
                            <p class="text-xs text-gray-400 mt-0.5">Click "Add Product Rule" to assign custom unit rewards for individual items.</p>
                        </div>
                    `;
                }
            }
        });
    }

    // Autocomplete with Keyboard Navigation & Price Display
    function bindProductSearch(scope) {
        const root = scope || document;
        const rows = root.classList && root.classList.contains('fixed-product-row')
            ? [root]
            : Array.from(root.querySelectorAll('.fixed-product-row'));

        rows.forEach(function (row) {
            const searchInput = row.querySelector('.fixed-product-search');
            const hiddenInput = row.querySelector('.fixed-product-id');
            const resultsBox = row.querySelector('.fixed-product-results');
            const clearBtn = row.querySelector('.clear-product-btn');
            const priceBadge = row.querySelector('.selected-product-price-badge');
            const priceVal = row.querySelector('.price-val');
            if (!searchInput || !hiddenInput || !resultsBox || searchInput.dataset.bound === '1') return;
            searchInput.dataset.bound = '1';

            let debounceTimer = null;
            let activeIndex = -1;

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    hiddenInput.value = '';
                    searchInput.value = '';
                    clearBtn.classList.add('hidden');
                    resultsBox.classList.add('hidden');
                    if (priceBadge) priceBadge.classList.add('hidden');
                    searchInput.focus();
                });
            }

            async function loadProducts(query) {
                resultsBox.innerHTML = '<div class="p-3 text-xs text-gray-500 flex items-center gap-2"><i class="fas fa-spinner fa-spin text-orange-500"></i> Searching catalog...</div>';
                resultsBox.classList.remove('hidden');
                activeIndex = -1;

                if (!query || query.length < 1) {
                    resultsBox.classList.add('hidden');
                    return;
                }

                try {
                    const res = await fetch(`${searchUrl}?q=${encodeURIComponent(query)}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    if (!res.ok) {
                        resultsBox.classList.add('hidden');
                        return;
                    }

                    const json = await res.json();
                    const items = Array.isArray(json.data) ? json.data : [];

                    resultsBox.innerHTML = '';
                    if (items.length === 0) {
                        resultsBox.innerHTML = '<div class="p-3 text-xs text-gray-500 text-center">No active products found.</div>';
                        return;
                    }

                    items.forEach((item, idx) => {
                        const optionBtn = document.createElement('button');
                        optionBtn.type = 'button';
                        optionBtn.dataset.index = idx;
                        optionBtn.className = 'search-result-item w-full px-3.5 py-2.5 text-left text-sm hover:bg-orange-50/80 flex items-center justify-between gap-2 transition-colors cursor-pointer';

                        const priceFormatted = item.price ? `BDT ${Number(item.price).toFixed(2)}` : '';
                        const skuBadge = item.sku ? `<span class="text-xs text-gray-500 font-mono bg-gray-100 px-1.5 py-0.5 rounded">SKU: ${item.sku}</span>` : '';

                        optionBtn.innerHTML = `
                            <div class="flex-1 min-w-0">
                                <div class="font-medium text-gray-900 truncate">${item.name}</div>
                                <div class="flex items-center gap-2 mt-0.5">${skuBadge}</div>
                            </div>
                            ${priceFormatted ? `<div class="text-xs font-semibold text-gray-700 shrink-0">${priceFormatted}</div>` : ''}
                        `;

                        optionBtn.addEventListener('click', function () {
                            selectItem(item);
                        });
                        resultsBox.appendChild(optionBtn);
                    });
                } catch (err) {
                    resultsBox.classList.add('hidden');
                }
            }

            function selectItem(item) {
                hiddenInput.value = String(item.id);
                searchInput.value = item.label || item.name;
                if (clearBtn) clearBtn.classList.remove('hidden');
                resultsBox.classList.add('hidden');
                resultsBox.innerHTML = '';

                if (priceBadge && priceVal) {
                    const pr = Number(item.price || 0);
                    priceVal.textContent = pr.toFixed(2);
                    if (pr > 0) priceBadge.classList.remove('hidden');
                    else priceBadge.classList.add('hidden');
                }
            }

            // Keyboard Navigation
            searchInput.addEventListener('keydown', function (e) {
                const items = resultsBox.querySelectorAll('.search-result-item');
                if (resultsBox.classList.contains('hidden') || items.length === 0) {
                    if (e.key === 'Escape') {
                        resultsBox.classList.add('hidden');
                    }
                    return;
                }

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    activeIndex = (activeIndex + 1) % items.length;
                    highlightItem(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    activeIndex = (activeIndex - 1 + items.length) % items.length;
                    highlightItem(items);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (activeIndex >= 0 && activeIndex < items.length) {
                        items[activeIndex].click();
                    }
                } else if (e.key === 'Escape') {
                    resultsBox.classList.add('hidden');
                }
            });

            function highlightItem(items) {
                items.forEach((el, idx) => {
                    if (idx === activeIndex) {
                        el.classList.add('bg-orange-100/90');
                        el.scrollIntoView({ block: 'nearest' });
                    } else {
                        el.classList.remove('bg-orange-100/90');
                    }
                });
            }

            searchInput.addEventListener('input', function () {
                const q = (searchInput.value || '').trim();
                hiddenInput.value = '';
                if (priceBadge) priceBadge.classList.add('hidden');
                if (clearBtn) {
                    if (q.length > 0) clearBtn.classList.remove('hidden');
                    else clearBtn.classList.add('hidden');
                }

                if (debounceTimer) clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => loadProducts(q), 220);
            });

            searchInput.addEventListener('focus', function () {
                const q = (searchInput.value || '').trim();
                if (q.length >= 1) loadProducts(q);
            });

            document.addEventListener('click', function (e) {
                if (!row.contains(e.target)) {
                    resultsBox.classList.add('hidden');
                }
            });
        });
    }

    bindProductSearch(document);

    // Live Commission Simulator Logic
    function runSimulation() {
        const orderAmountInput = document.getElementById('simOrderAmount');
        const customerGroupSelect = document.getElementById('simCustomerGroup');
        const excludedAmountInput = document.getElementById('simExcludedAmount');
        const fixedQtyInput = document.getElementById('simFixedQty');
        const fixedRateInput = document.getElementById('simFixedRate');

        if (!orderAmountInput || !customerGroupSelect) return;

        const isSystemActive = masterSwitch ? masterSwitch.checked : true;
        const defaultRate = parseFloat(document.getElementById('employee_commission_rate')?.value || 0);
        const minOrder = parseFloat(document.getElementById('employee_commission_min_order_amount')?.value || 0);
        const maxCap = parseFloat(document.getElementById('employee_commission_max_per_order')?.value || 0);
        const recipientMode = recipientModeSelect ? recipientModeSelect.value : 'assigned_customer_rep';
        const cashierShare = hybridCashierInput ? Math.max(0, Math.min(100, parseFloat(hybridCashierInput.value) || 50)) : 50;

        const orderAmount = Math.max(0, parseFloat(orderAmountInput.value) || 0);
        const customerGroup = customerGroupSelect.value;
        const excludedAmount = Math.max(0, parseFloat(excludedAmountInput?.value || 0));
        const fixedQty = Math.max(0, parseFloat(fixedQtyInput?.value || 0));
        const fixedRate = Math.max(0, parseFloat(fixedRateInput?.value || 0));

        // Fixed Spiff
        const fixedTotal = Math.round(fixedQty * fixedRate * 100) / 100;

        // Group Rate Resolution
        let applicableRate = defaultRate;
        let rateSource = 'Default';

        if (customerGroup === 'retail') {
            const r = document.getElementById('employee_commission_rate_retail')?.value;
            if (r !== '' && r !== undefined && r !== null && !isNaN(r)) {
                applicableRate = parseFloat(r);
                rateSource = 'Retail Override';
            }
        } else if (customerGroup === 'wholesale') {
            const w = document.getElementById('employee_commission_rate_wholesale')?.value;
            if (w !== '' && w !== undefined && w !== null && !isNaN(w)) {
                applicableRate = parseFloat(w);
                rateSource = 'Wholesale Override';
            }
        } else if (customerGroup === 'vip') {
            const v = document.getElementById('employee_commission_rate_vip')?.value;
            if (v !== '' && v !== undefined && v !== null && !isNaN(v)) {
                applicableRate = parseFloat(v);
                rateSource = 'VIP Override';
            }
        } else if (customerGroup !== 'default') {
            const customInput = document.getElementById(`group_rate_${customerGroup}`);
            if (customInput && customInput.value !== '' && !isNaN(customInput.value)) {
                applicableRate = parseFloat(customInput.value);
                rateSource = `${customerGroup.toUpperCase()} Override`;
            }
        }

        // Percentage Calculation
        const eligibleBase = Math.max(0, orderAmount - excludedAmount);
        let percentAmount = applicableRate > 0 ? Math.round((eligibleBase * (applicableRate / 100)) * 100) / 100 : 0;

        // Threshold & Cap rules
        let statusText = 'Qualifies';
        let statusClass = 'bg-emerald-100 text-emerald-800';

        if (!isSystemActive) {
            percentAmount = 0;
            statusText = 'System Deactivated';
            statusClass = 'bg-gray-100 text-gray-700';
        } else if (minOrder > 0 && orderAmount < minOrder) {
            percentAmount = 0;
            statusText = `Below Min Order (${minOrder} BDT)`;
            statusClass = 'bg-amber-100 text-amber-800';
        }

        let totalPayable = fixedTotal + percentAmount;
        if (maxCap > 0 && totalPayable > maxCap) {
            totalPayable = maxCap;
            statusText = `Capped at ${maxCap} BDT`;
            statusClass = 'bg-purple-100 text-purple-800';
        }

        // Update DOM Elements
        const outFixed = document.getElementById('simOutFixed');
        const outBase = document.getElementById('simOutBase');
        const outRate = document.getElementById('simOutRate');
        const outTotal = document.getElementById('simOutTotal');
        const auditGross = document.getElementById('simAuditGross');
        const auditDeductions = document.getElementById('simAuditDeductions');
        const auditNet = document.getElementById('simAuditNet');
        const auditPercent = document.getElementById('simAuditPercent');
        const auditFixed = document.getElementById('simAuditFixed');
        const auditTotal = document.getElementById('simAuditTotal');
        const statusBadge = document.getElementById('simStatusBadge');
        const recipientText = document.getElementById('simRecipientText');
        const splitBreakdown = document.getElementById('simSplitBreakdown');

        if (outFixed) outFixed.textContent = `BDT ${fixedTotal.toFixed(2)}`;
        if (outBase) outBase.textContent = `BDT ${eligibleBase.toFixed(2)}`;
        if (outRate) outRate.textContent = `${applicableRate.toFixed(2)}% (${rateSource})`;
        if (outTotal) outTotal.textContent = `BDT ${totalPayable.toFixed(2)}`;

        if (auditGross) auditGross.textContent = `BDT ${orderAmount.toFixed(2)}`;
        if (auditDeductions) auditDeductions.textContent = `- BDT ${excludedAmount.toFixed(2)}`;
        if (auditNet) auditNet.textContent = `BDT ${eligibleBase.toFixed(2)}`;
        if (auditPercent) auditPercent.textContent = `BDT ${percentAmount.toFixed(2)}`;
        if (auditFixed) auditFixed.textContent = `+ BDT ${fixedTotal.toFixed(2)}`;
        if (auditTotal) auditTotal.textContent = `BDT ${totalPayable.toFixed(2)}`;

        if (statusBadge) {
            statusBadge.textContent = statusText;
            statusBadge.className = `text-[11px] px-2 py-0.5 rounded-full font-medium ${statusClass}`;
        }

        // Recipient distribution details
        if (recipientText && splitBreakdown) {
            if (recipientMode === 'cashier_salesperson') {
                recipientText.innerHTML = 'Payable to: <strong>Direct Counter Cashier</strong>';
                splitBreakdown.textContent = `100% (BDT ${totalPayable.toFixed(2)})`;
            } else if (recipientMode === 'hybrid') {
                recipientText.innerHTML = 'Payable via: <strong>Hybrid Split Mode</strong>';
                const cashierPart = Math.round(totalPayable * (cashierShare / 100) * 100) / 100;
                const repPart = Math.round((totalPayable - cashierPart) * 100) / 100;
                splitBreakdown.textContent = `Cashier: BDT ${cashierPart.toFixed(2)} (${cashierShare}%) | Rep: BDT ${repPart.toFixed(2)} (${100 - cashierShare}%)`;
            } else {
                recipientText.innerHTML = "Payable to: <strong>Customer's Assigned Rep</strong>";
                splitBreakdown.textContent = `100% (BDT ${totalPayable.toFixed(2)})`;
            }
        }
    }

    // Attach simulation recalculation triggers to form inputs
    const reactiveSelectors = [
        '#simOrderAmount', '#simCustomerGroup', '#simExcludedAmount', '#simFixedQty', '#simFixedRate',
        '#employee_commission_rate', '#employee_commission_min_order_amount', '#employee_commission_max_per_order',
        '#employee_commission_rate_retail', '#employee_commission_rate_wholesale', '#employee_commission_rate_vip',
        '#employee_commission_hybrid_cashier_share'
    ];

    reactiveSelectors.forEach(selector => {
        const el = document.querySelector(selector);
        if (el) {
            el.addEventListener('input', runSimulation);
            el.addEventListener('change', runSimulation);
        }
    });

    document.querySelectorAll('input[name^="customer_group_rates"]').forEach(el => {
        el.addEventListener('input', runSimulation);
    });

    // Initial run
    runSimulation();
});
</script>
@endsection
