@extends('layouts.app')

@section('title', 'Notification & Messaging Settings')

@section('content')
<div class="max-w-6xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    {{-- Header --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 rounded-2xl flex items-center justify-center shadow-lg text-white">
                <i class="fas fa-bell text-2xl"></i>
            </div>
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Notification & Messaging Settings</h1>
                <p class="text-sm text-gray-500 mt-0.5">Manage Email (SMTP), SMS, WhatsApp gateways, customer alert rules, and Admin security SMS.</p>
            </div>
        </div>
        <div>
            <a href="{{ route('settings.index') }}" class="inline-flex items-center px-4 py-2 rounded-xl border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-xs transition-colors">
                <i class="fas fa-arrow-left mr-2 text-gray-400"></i> Back to Settings
            </a>
        </div>
    </div>

    {{-- Flash Alerts --}}
    @if(session('success'))
        <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-800 px-4 py-3 rounded-r-xl flex items-center shadow-xs">
            <i class="fas fa-check-circle text-green-500 mr-2.5 text-lg"></i>
            <span class="font-medium text-sm">{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-xl flex items-center shadow-xs">
            <i class="fas fa-exclamation-circle text-red-500 mr-2.5 text-lg"></i>
            <span class="font-medium text-sm">{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-xl shadow-xs">
            <div class="font-semibold text-sm mb-1 flex items-center gap-1.5"><i class="fas fa-exclamation-triangle text-red-500"></i> Please check the form errors:</div>
            <ul class="list-disc list-inside text-sm space-y-0.5 ml-2">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tabs Navigation --}}
    @php
        $activeTab = request('tab', 'gateways');
    @endphp
    <div class="mb-6 border-b border-gray-200">
        <nav class="flex space-x-4 sm:space-x-8" aria-label="Tabs" id="notificationTabs">
            <button type="button" onclick="switchNotificationTab('gateways')" data-tab="gateways"
                class="tab-nav-btn whitespace-nowrap py-3 px-1 border-b-2 font-medium text-sm flex items-center gap-2 {{ $activeTab === 'gateways' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-server"></i>
                <span>Gateways (Email, SMS, WhatsApp)</span>
            </button>
            <button type="button" onclick="switchNotificationTab('rules')" data-tab="rules"
                class="tab-nav-btn whitespace-nowrap py-3 px-1 border-b-2 font-medium text-sm flex items-center gap-2 {{ $activeTab === 'rules' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-sliders-h"></i>
                <span>Customer Notification Rules & Templates</span>
            </button>
            <button type="button" onclick="switchNotificationTab('security')" data-tab="security"
                class="tab-nav-btn whitespace-nowrap py-3 px-1 border-b-2 font-medium text-sm flex items-center gap-2 {{ $activeTab === 'security' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-shield-alt"></i>
                <span>Admin Security & Daily Closing Alerts</span>
            </button>
        </nav>
    </div>

    {{-- TAB 1: GATEWAYS --}}
    <div id="tabContent-gateways" class="tab-pane {{ $activeTab === 'gateways' ? '' : 'hidden' }} space-y-8">
        
        {{-- EMAIL (SMTP) CARD --}}
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-blue-50/70 to-indigo-50/70 border-b border-gray-200 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-xs">
                        <i class="fas fa-envelope text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Email (SMTP) Gateway</h2>
                        <p class="text-xs text-gray-500">Configure mail server for sending order receipts and transactional emails.</p>
                    </div>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $emailSettings['email_enabled'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                    <span class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $emailSettings['email_enabled'] ? 'bg-green-500 animate-pulse' : 'bg-gray-400' }}"></span>
                    {{ $emailSettings['email_enabled'] ? 'Enabled' : 'Disabled' }}
                </span>
            </div>

            <div class="p-6">
                <form action="{{ route('settings.notifications.email') }}" method="POST" class="space-y-5">
                    @csrf
                    <div class="flex items-center justify-between p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-900">Enable Email Notifications</h3>
                            <p class="text-xs text-gray-500">Send emails for order invoices, payment receipts, and due reminders.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="email_enabled" value="1" {{ $emailSettings['email_enabled'] ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3">
                        <div>
                            <label for="mail_mailer" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Mail Driver</label>
                            <select name="mail_mailer" id="mail_mailer" class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                                <option value="smtp" {{ ($emailSettings['mail_mailer'] ?? 'smtp') === 'smtp' ? 'selected' : '' }}>SMTP</option>
                                <option value="log" {{ ($emailSettings['mail_mailer'] ?? '') === 'log' ? 'selected' : '' }}>Log (for local testing)</option>
                            </select>
                        </div>
                        <div>
                            <label for="smtp_host" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">SMTP Host</label>
                            <input type="text" name="smtp_host" id="smtp_host" value="{{ old('smtp_host', $emailSettings['smtp_host'] ?? '') }}"
                                class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                placeholder="mail.yourdomain.com / smtp.gmail.com">
                        </div>
                        <div>
                            <label for="smtp_port" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">SMTP Port</label>
                            <input type="text" name="smtp_port" id="smtp_port" value="{{ old('smtp_port', $emailSettings['smtp_port'] ?? '587') }}"
                                class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                placeholder="587 or 465">
                        </div>
                        <div>
                            <label for="smtp_encryption" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Encryption</label>
                            <select name="smtp_encryption" id="smtp_encryption" class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                                <option value="tls" {{ ($emailSettings['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' }}>TLS</option>
                                <option value="ssl" {{ ($emailSettings['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : '' }}>SSL</option>
                                <option value="none" {{ ($emailSettings['smtp_encryption'] ?? '') === 'none' ? 'selected' : '' }}>None</option>
                            </select>
                        </div>
                        <div>
                            <label for="smtp_username" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">SMTP Username</label>
                            <input type="text" name="smtp_username" id="smtp_username" value="{{ old('smtp_username', $emailSettings['smtp_username'] ?? '') }}"
                                class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                placeholder="info@yourdomain.com">
                        </div>
                        <div>
                            <label for="smtp_password" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">SMTP Password</label>
                            <input type="password" name="smtp_password" id="smtp_password"
                                class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                placeholder="Leave blank to keep existing">
                        </div>
                        <div>
                            <label for="mail_from_address" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">From Address</label>
                            <input type="email" name="mail_from_address" id="mail_from_address" value="{{ old('mail_from_address', $emailSettings['mail_from_address'] ?? '') }}"
                                class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                placeholder="noreply@yourstore.com">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="mail_from_name" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">From Name</label>
                            <input type="text" name="mail_from_name" id="mail_from_name" value="{{ old('mail_from_name', $emailSettings['mail_from_name'] ?? config('app.name')) }}"
                                class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                placeholder="Your Business / POS Name">
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" class="inline-flex items-center px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 shadow-xs transition-colors">
                            <i class="fas fa-save mr-2"></i> Save Email Configuration
                        </button>
                    </div>
                </form>

                {{-- Test Email Form --}}
                <div class="mt-6 pt-6 border-t border-gray-100 bg-gray-50/60 -mx-6 -mb-6 p-6 rounded-b-2xl">
                    <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                        <i class="fas fa-paper-plane text-blue-500"></i> Test Email Delivery
                    </h4>
                    <form action="{{ route('settings.notifications.test-email') }}" method="POST" class="flex flex-wrap items-end gap-3 max-w-xl">
                        @csrf
                        <div class="flex-1 min-w-[240px]">
                            <label for="test_email" class="block text-xs text-gray-500 mb-1">Recipient Email Address</label>
                            <input type="email" name="test_email" id="test_email" value="{{ old('test_email', auth()->user()?->email) }}" required
                                class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                placeholder="name@example.com">
                        </div>
                        <button type="submit" class="inline-flex items-center px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-xs transition-colors">
                            <i class="fas fa-paper-plane mr-2"></i> Send Test Email
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- SMS GATEWAY CARD --}}
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-green-50/70 to-emerald-50/70 border-b border-gray-200 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-green-600 text-white flex items-center justify-center shadow-xs">
                        <i class="fas fa-sms text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">SMS Gateway Configuration</h2>
                        <p class="text-xs text-gray-500">Platform Managed Cloud SMS Gateway powered by JoypurHost Cloud &amp; SMS Wallet.</p>
                    </div>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $smsSettings['sms_enabled'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                    <span class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $smsSettings['sms_enabled'] ? 'bg-green-500 animate-pulse' : 'bg-gray-400' }}"></span>
                    {{ $smsSettings['sms_enabled'] ? 'Enabled' : 'Disabled' }}
                </span>
            </div>

            <div class="p-6 space-y-6">
                {{-- Live SMS Wallet Balance & Credit Limit Status Widget --}}
                <div class="p-4 rounded-xl border {{ ($smsWallet && $smsWallet->balance_credits > 0) ? 'bg-gradient-to-r from-emerald-50/60 to-teal-50/40 border-emerald-200/80' : 'bg-rose-50/70 border-rose-200' }} shadow-2xs">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-xl {{ ($smsWallet && $smsWallet->balance_credits > 0) ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' }} flex items-center justify-center text-lg font-bold shrink-0 shadow-xs">
                                <i class="fas fa-wallet"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-bold text-gray-900">SMS Wallet Credit Balance</h3>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold {{ ($smsWallet && $smsWallet->balance_credits > 0) ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ ($smsWallet && $smsWallet->balance_credits > 0) ? 'Active' : 'Depleted' }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-3 text-xs text-gray-600 mt-1 flex-wrap">
                                    <span>Available: <strong class="font-mono text-sm {{ ($smsWallet && $smsWallet->balance_credits > 0) ? 'text-emerald-700' : 'text-rose-700' }}">{{ number_format($smsWallet->balance_credits ?? 0) }}</strong> Credits</span>
                                    <span class="text-gray-300">|</span>
                                    <span>Plan: <strong class="text-gray-800">{{ $tenantPlan ? $tenantPlan->name : 'Standard' }}</strong> ({{ $tenantPlan->default_sms_credits ?? 0 }} Free Credits Included)</span>
                                    <span class="text-gray-300">|</span>
                                    <span>Rate: <strong class="text-gray-800 font-mono">৳ {{ number_format((float) ($smsWallet ? $smsWallet->getEffectiveRate() : 1.00), 2) }}/SMS</strong></span>
                                </div>
                            </div>
                        </div>
                        <div class="shrink-0 flex items-center gap-2">
                            <a href="{{ route('settings.sms-wallet.index') }}" class="inline-flex items-center px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition-colors">
                                <i class="fas fa-plus-circle mr-1.5"></i> Recharge Wallet
                            </a>
                        </div>
                    </div>

                    @if(!$smsWallet || $smsWallet->balance_credits <= 0)
                        <div class="mt-3 pt-3 border-t border-rose-200/80 flex items-center gap-2 text-xs font-medium text-rose-800">
                            <i class="fas fa-exclamation-triangle text-rose-600 shrink-0"></i>
                            <span>Strict credit limit enforced: Your SMS balance is 0. All outgoing customer alerts and security SMS are temporarily halted until credits are recharged.</span>
                        </div>
                    @endif
                </div>

                <form action="{{ route('settings.notifications.sms') }}" method="POST" class="space-y-5">
                    @csrf
                    <div class="flex items-center justify-between p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-900">Enable SMS Notifications</h3>
                            <p class="text-xs text-gray-500">Send order alerts, due payment receipts, due reminders, and staff login SMS.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="sms_enabled" value="1" {{ $smsSettings['sms_enabled'] ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600"></div>
                        </label>
                    </div>

                    <div class="p-4 rounded-xl border border-blue-100 bg-gradient-to-r from-blue-50/70 via-indigo-50/40 to-slate-50 text-xs text-blue-950 flex items-start gap-3.5 shadow-2xs">
                        <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                            <i class="fas fa-server text-sm"></i>
                        </div>
                        <div class="flex-1 space-y-1">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h4 class="font-bold text-sm text-blue-950">Platform Managed SMS Gateway (JoypurHost Cloud)</h4>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                    <i class="fas fa-shield-halved mr-1 text-blue-600"></i> Wallet Governed
                                </span>
                            </div>
                            <p class="text-gray-600 leading-relaxed">
                                All outbound customer notifications and security alerts are automatically routed through JoypurHost's high-throughput SMS gateway. No manual API keys or third-party server setup required!
                            </p>
                            <div class="flex items-center gap-4 text-2xs text-gray-500 pt-1 flex-wrap font-medium">
                                <span><i class="fas fa-check-circle text-emerald-500 mr-1"></i> Encoding: <strong>160 GSM-7 (Eng) / 70 Unicode (Bangla)</strong></span>
                                <span><i class="fas fa-check-circle text-emerald-500 mr-1"></i> Zero-Overdraft: <strong>Strict balance limit enforcement</strong></span>
                                <span><i class="fas fa-check-circle text-emerald-500 mr-1"></i> Delivery: <strong>Instant OTP, Receipts &amp; Reminders</strong></span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" class="inline-flex items-center px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-green-600 hover:bg-green-700 shadow-xs transition-colors">
                            <i class="fas fa-save mr-2"></i> Save SMS Configuration
                        </button>
                    </div>
                </form>

                {{-- Test SMS Form --}}
                <div class="mt-6 pt-6 border-t border-gray-100 bg-gray-50/60 -mx-6 -mb-6 p-6 rounded-b-2xl">
                    <div class="flex items-center justify-between flex-wrap gap-2 mb-2">
                        <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fas fa-mobile-alt text-green-500"></i> Test SMS Gateway Delivery
                        </h4>
                        <span class="text-2xs text-gray-500">Deducts 1 SMS credit per test</span>
                    </div>
                    <form action="{{ route('settings.notifications.test-sms') }}" method="POST" class="flex flex-wrap items-end gap-3 max-w-xl">
                        @csrf
                        <div class="flex-1 min-w-[240px]">
                            <label for="test_phone" class="block text-xs text-gray-500 mb-1">Recipient Mobile Number (e.g. 01712345678 or 88017...)</label>
                            <input type="text" name="test_phone" id="test_phone" value="{{ old('test_phone') }}" required
                                class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-green-500 focus:ring-green-500 sm:text-sm"
                                placeholder="01712345678">
                        </div>
                        <button type="submit" class="inline-flex items-center px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition-colors">
                            <i class="fas fa-paper-plane mr-2"></i> Send Test SMS
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- WHATSAPP GATEWAY CARD --}}
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-emerald-50/70 to-teal-50/70 border-b border-gray-200 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-xs">
                        <i class="fab fa-whatsapp text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">WhatsApp Gateway Configuration</h2>
                        <p class="text-xs text-gray-500">Connect Joypur Host WhatsApp Gateway, UltraMsg, or Twilio WhatsApp to send order updates & due alerts.</p>
                    </div>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $whatsAppSettings['whatsapp_enabled'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                    <span class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $whatsAppSettings['whatsapp_enabled'] ? 'bg-green-500 animate-pulse' : 'bg-gray-400' }}"></span>
                    {{ $whatsAppSettings['whatsapp_enabled'] ? 'Enabled' : 'Disabled' }}
                </span>
            </div>

            <div class="p-6">
                <form action="{{ route('settings.notifications.whatsapp') }}" method="POST" class="space-y-5">
                    @csrf
                    <div class="flex items-center justify-between p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-900">Enable WhatsApp Messaging</h3>
                            <p class="text-xs text-gray-500">Send WhatsApp messages for POS sales orders, due collections, and due payment reminders.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="whatsapp_enabled" value="1" {{ $whatsAppSettings['whatsapp_enabled'] ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="whatsapp_provider_select" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">WhatsApp Provider</label>
                            <select name="whatsapp_provider" id="whatsapp_provider_select" onchange="toggleWhatsAppProvider(this.value)"
                                class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                <option value="joypur" {{ ($whatsAppSettings['whatsapp_provider'] ?? 'joypur') === 'joypur' ? 'selected' : '' }}>Joypur Host / Custom HTTP WhatsApp Gateway</option>
                                <option value="ultramsg" {{ ($whatsAppSettings['whatsapp_provider'] ?? '') === 'ultramsg' ? 'selected' : '' }}>UltraMsg API</option>
                                <option value="twilio" {{ ($whatsAppSettings['whatsapp_provider'] ?? '') === 'twilio' ? 'selected' : '' }}>Twilio WhatsApp</option>
                            </select>
                        </div>
                    </div>

                    {{-- Joypur / Custom WhatsApp Fields --}}
                    <div id="whatsapp_fields_joypur" class="space-y-4 {{ ($whatsAppSettings['whatsapp_provider'] ?? 'joypur') === 'joypur' ? '' : 'hidden' }}">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="whatsapp_api_key" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">API Key / Token</label>
                                <input type="text" name="whatsapp_api_key" id="whatsapp_api_key" value="{{ old('whatsapp_api_key', $whatsAppSettings['whatsapp_api_key'] ?? '') }}"
                                    class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                    placeholder="WhatsApp API Key">
                            </div>
                            <div>
                                <label for="whatsapp_instance_id" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Instance ID / Sender ID (Optional)</label>
                                <input type="text" name="whatsapp_instance_id" id="whatsapp_instance_id" value="{{ old('whatsapp_instance_id', $whatsAppSettings['whatsapp_instance_id'] ?? '') }}"
                                    class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                    placeholder="e.g. instance1234">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="whatsapp_api_url" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">WhatsApp API Endpoint URL</label>
                                <input type="text" name="whatsapp_api_url" id="whatsapp_api_url" value="{{ old('whatsapp_api_url', $whatsAppSettings['whatsapp_api_url'] ?? 'http://sms.joypurhost.com/api/whatsapp') }}"
                                    class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm font-mono text-xs"
                                    placeholder="http://sms.joypurhost.com/api/whatsapp">
                            </div>
                        </div>
                    </div>

                    {{-- UltraMsg Fields --}}
                    <div id="whatsapp_fields_ultramsg" class="space-y-4 {{ ($whatsAppSettings['whatsapp_provider'] ?? '') === 'ultramsg' ? '' : 'hidden' }}">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="whatsapp_ultramsg_instance_id" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">UltraMsg Instance ID</label>
                                <input type="text" name="whatsapp_ultramsg_instance_id" id="whatsapp_ultramsg_instance_id" value="{{ old('whatsapp_ultramsg_instance_id', $whatsAppSettings['whatsapp_ultramsg_instance_id'] ?? '') }}"
                                    class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                    placeholder="e.g. instance12345">
                            </div>
                            <div>
                                <label for="whatsapp_ultramsg_token" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">UltraMsg Token</label>
                                <input type="text" name="whatsapp_ultramsg_token" id="whatsapp_ultramsg_token" value="{{ old('whatsapp_ultramsg_token', $whatsAppSettings['whatsapp_ultramsg_token'] ?? '') }}"
                                    class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                    placeholder="UltraMsg Token">
                            </div>
                        </div>
                    </div>

                    {{-- Twilio WhatsApp Fields --}}
                    <div id="whatsapp_fields_twilio" class="space-y-4 {{ ($whatsAppSettings['whatsapp_provider'] ?? '') === 'twilio' ? '' : 'hidden' }}">
                        <div>
                            <label for="whatsapp_twilio_from" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Twilio WhatsApp Sender Number</label>
                            <input type="text" name="whatsapp_twilio_from" id="whatsapp_twilio_from" value="{{ old('whatsapp_twilio_from', $whatsAppSettings['whatsapp_twilio_from'] ?? '') }}"
                                class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                placeholder="whatsapp:+14155238886">
                            <p class="text-xs text-gray-500 mt-1">Twilio Account SID and Auth Token will be reused from the SMS gateway settings.</p>
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" class="inline-flex items-center px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition-colors">
                            <i class="fas fa-save mr-2"></i> Save WhatsApp Configuration
                        </button>
                    </div>
                </form>

                {{-- Test WhatsApp Form --}}
                <div class="mt-6 pt-6 border-t border-gray-100 bg-gray-50/60 -mx-6 -mb-6 p-6 rounded-b-2xl">
                    <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                        <i class="fab fa-whatsapp text-emerald-500"></i> Test WhatsApp Message
                    </h4>
                    <form action="{{ route('settings.notifications.test-whatsapp') }}" method="POST" class="flex flex-wrap items-end gap-3 max-w-xl">
                        @csrf
                        <div class="flex-1 min-w-[240px]">
                            <label for="test_whatsapp_phone" class="block text-xs text-gray-500 mb-1">Recipient Mobile Number (e.g. 01712345678 or 88017...)</label>
                            <input type="text" name="test_whatsapp_phone" id="test_whatsapp_phone" value="{{ old('test_whatsapp_phone') }}" required
                                class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                placeholder="01712345678">
                        </div>
                        <button type="submit" class="inline-flex items-center px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-xs transition-colors">
                            <i class="fas fa-paper-plane mr-2"></i> Send Test WhatsApp
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>

    {{-- TAB 2: CUSTOMER NOTIFICATION RULES & TEMPLATES --}}
    <div id="tabContent-rules" class="tab-pane {{ $activeTab === 'rules' ? '' : 'hidden' }}">
        <form action="{{ route('settings.notifications.rules') }}" method="POST" class="space-y-8">
            @csrf
            <input type="hidden" name="active_tab" value="rules">

            {{-- Helper Legend --}}
            <div class="bg-indigo-50/70 border border-indigo-100 rounded-2xl p-5">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fas fa-code text-sm"></i>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-indigo-950">Dynamic Template Placeholders</h4>
                        <p class="text-xs text-indigo-800 mt-0.5">You can use any of these placeholders in your notification templates. They will be automatically replaced with real transaction data:</p>
                        <div class="flex flex-wrap gap-2 mt-2.5">
                            <code class="px-2 py-0.5 bg-white text-indigo-700 rounded-md text-xs font-mono border border-indigo-200 cursor-pointer" title="Click to copy" onclick="copyTag('{customer_name}')">{customer_name}</code>
                            <code class="px-2 py-0.5 bg-white text-indigo-700 rounded-md text-xs font-mono border border-indigo-200 cursor-pointer" title="Click to copy" onclick="copyTag('{order_number}')">{order_number}</code>
                            <code class="px-2 py-0.5 bg-white text-indigo-700 rounded-md text-xs font-mono border border-indigo-200 cursor-pointer" title="Click to copy" onclick="copyTag('{total_amount}')">{total_amount}</code>
                            <code class="px-2 py-0.5 bg-white text-indigo-700 rounded-md text-xs font-mono border border-indigo-200 cursor-pointer" title="Click to copy" onclick="copyTag('{paid_amount}')">{paid_amount}</code>
                            <code class="px-2 py-0.5 bg-white text-indigo-700 rounded-md text-xs font-mono border border-indigo-200 cursor-pointer" title="Click to copy" onclick="copyTag('{due_amount}')">{due_amount}</code>
                            <code class="px-2 py-0.5 bg-white text-indigo-700 rounded-md text-xs font-mono border border-indigo-200 cursor-pointer" title="Click to copy" onclick="copyTag('{collected_amount}')">{collected_amount}</code>
                            <code class="px-2 py-0.5 bg-white text-indigo-700 rounded-md text-xs font-mono border border-indigo-200 cursor-pointer" title="Click to copy" onclick="copyTag('{remaining_due}')">{remaining_due}</code>
                            <code class="px-2 py-0.5 bg-white text-indigo-700 rounded-md text-xs font-mono border border-indigo-200 cursor-pointer" title="Click to copy" onclick="copyTag('{payment_method}')">{payment_method}</code>
                            <code class="px-2 py-0.5 bg-white text-indigo-700 rounded-md text-xs font-mono border border-indigo-200 cursor-pointer" title="Click to copy" onclick="copyTag('{company_name}')">{company_name}</code>
                            <code class="px-2 py-0.5 bg-white text-indigo-700 rounded-md text-xs font-mono border border-indigo-200 cursor-pointer" title="Click to copy" onclick="copyTag('{date}')">{date}</code>
                        </div>
                    </div>
                </div>
            </div>

            {{-- EVENT 1: POS / SALES ORDER --}}
            <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 mb-5 border-b border-gray-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-xs">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900">1. POS & Sales Order Completed Alert</h3>
                            <p class="text-xs text-gray-500">Automatically notify the customer when an order is created or checkout completes in POS.</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="notify_sale_enabled" value="1" {{ $notificationRules['notify_sale_enabled'] ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">Active Channels for this Event</label>
                        <div class="flex flex-wrap gap-6 p-3.5 bg-gray-50 rounded-xl border border-gray-100">
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="notify_sale_sms" value="1" {{ $notificationRules['notify_sale_sms'] ? 'checked' : '' }} class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span class="ml-2 text-sm font-medium text-gray-800 flex items-center gap-1.5"><i class="fas fa-sms text-green-600"></i> SMS</span>
                            </label>
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="notify_sale_whatsapp" value="1" {{ $notificationRules['notify_sale_whatsapp'] ? 'checked' : '' }} class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span class="ml-2 text-sm font-medium text-gray-800 flex items-center gap-1.5"><i class="fab fa-whatsapp text-emerald-600"></i> WhatsApp</span>
                            </label>
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="notify_sale_email" value="1" {{ $notificationRules['notify_sale_email'] ? 'checked' : '' }} class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span class="ml-2 text-sm font-medium text-gray-800 flex items-center gap-1.5"><i class="fas fa-envelope text-blue-600"></i> Email</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="notify_sale_email_subject" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Email Subject</label>
                        <input type="text" name="notify_sale_email_subject" id="notify_sale_email_subject" value="{{ old('notify_sale_email_subject', $notificationRules['notify_sale_email_subject']) }}"
                            class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="notify_sale_template" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Message Body Template (SMS / WhatsApp / Email)</label>
                        <textarea name="notify_sale_template" id="notify_sale_template" rows="4"
                            class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-blue-500 focus:ring-blue-500 sm:text-sm font-mono text-xs">{{ old('notify_sale_template', $notificationRules['notify_sale_template']) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- EVENT 2: DUE COLLECTED / PAYMENT RECEIVED --}}
            <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 mb-5 border-b border-gray-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-600 text-white flex items-center justify-center shadow-xs">
                            <i class="fas fa-hand-holding-usd"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900">2. Due Collected / Payment Received Alert</h3>
                            <p class="text-xs text-gray-500">Automatically notify customer when their due payment is collected on an order or direct account balance.</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="notify_due_collect_enabled" value="1" {{ $notificationRules['notify_due_collect_enabled'] ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-600"></div>
                    </label>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">Active Channels for this Event</label>
                        <div class="flex flex-wrap gap-6 p-3.5 bg-gray-50 rounded-xl border border-gray-100">
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="notify_due_collect_sms" value="1" {{ $notificationRules['notify_due_collect_sms'] ? 'checked' : '' }} class="rounded border-gray-300 text-amber-600 focus:ring-amber-500 h-4 w-4">
                                <span class="ml-2 text-sm font-medium text-gray-800 flex items-center gap-1.5"><i class="fas fa-sms text-green-600"></i> SMS</span>
                            </label>
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="notify_due_collect_whatsapp" value="1" {{ $notificationRules['notify_due_collect_whatsapp'] ? 'checked' : '' }} class="rounded border-gray-300 text-amber-600 focus:ring-amber-500 h-4 w-4">
                                <span class="ml-2 text-sm font-medium text-gray-800 flex items-center gap-1.5"><i class="fab fa-whatsapp text-emerald-600"></i> WhatsApp</span>
                            </label>
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="notify_due_collect_email" value="1" {{ $notificationRules['notify_due_collect_email'] ? 'checked' : '' }} class="rounded border-gray-300 text-amber-600 focus:ring-amber-500 h-4 w-4">
                                <span class="ml-2 text-sm font-medium text-gray-800 flex items-center gap-1.5"><i class="fas fa-envelope text-blue-600"></i> Email</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="notify_due_collect_email_subject" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Email Subject</label>
                        <input type="text" name="notify_due_collect_email_subject" id="notify_due_collect_email_subject" value="{{ old('notify_due_collect_email_subject', $notificationRules['notify_due_collect_email_subject']) }}"
                            class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-amber-500 focus:ring-amber-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="notify_due_collect_template" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Message Body Template (SMS / WhatsApp / Email)</label>
                        <textarea name="notify_due_collect_template" id="notify_due_collect_template" rows="4"
                            class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-amber-500 focus:ring-amber-500 sm:text-sm font-mono text-xs">{{ old('notify_due_collect_template', $notificationRules['notify_due_collect_template']) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- EVENT 3: DUE REMINDER --}}
            <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 mb-5 border-b border-gray-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-purple-600 text-white flex items-center justify-center shadow-xs">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900">3. Customer Due Payment Reminder</h3>
                            <p class="text-xs text-gray-500">Template and channels used when dispatching due reminders to customers from customer profiles & due lists.</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="notify_due_reminder_enabled" value="1" {{ $notificationRules['notify_due_reminder_enabled'] ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600"></div>
                    </label>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">Active Channels for this Event</label>
                        <div class="flex flex-wrap gap-6 p-3.5 bg-gray-50 rounded-xl border border-gray-100">
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="notify_due_reminder_sms" value="1" {{ $notificationRules['notify_due_reminder_sms'] ? 'checked' : '' }} class="rounded border-gray-300 text-purple-600 focus:ring-purple-500 h-4 w-4">
                                <span class="ml-2 text-sm font-medium text-gray-800 flex items-center gap-1.5"><i class="fas fa-sms text-green-600"></i> SMS</span>
                            </label>
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="notify_due_reminder_whatsapp" value="1" {{ $notificationRules['notify_due_reminder_whatsapp'] ? 'checked' : '' }} class="rounded border-gray-300 text-purple-600 focus:ring-purple-500 h-4 w-4">
                                <span class="ml-2 text-sm font-medium text-gray-800 flex items-center gap-1.5"><i class="fab fa-whatsapp text-emerald-600"></i> WhatsApp</span>
                            </label>
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="notify_due_reminder_email" value="1" {{ $notificationRules['notify_due_reminder_email'] ? 'checked' : '' }} class="rounded border-gray-300 text-purple-600 focus:ring-purple-500 h-4 w-4">
                                <span class="ml-2 text-sm font-medium text-gray-800 flex items-center gap-1.5"><i class="fas fa-envelope text-blue-600"></i> Email</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="notify_due_reminder_email_subject" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Email Subject</label>
                        <input type="text" name="notify_due_reminder_email_subject" id="notify_due_reminder_email_subject" value="{{ old('notify_due_reminder_email_subject', $notificationRules['notify_due_reminder_email_subject']) }}"
                            class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-purple-500 focus:ring-purple-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="notify_due_reminder_template" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Message Body Template (SMS / WhatsApp / Email)</label>
                        <textarea name="notify_due_reminder_template" id="notify_due_reminder_template" rows="4"
                            class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-purple-500 focus:ring-purple-500 sm:text-sm font-mono text-xs">{{ old('notify_due_reminder_template', $notificationRules['notify_due_reminder_template']) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center px-6 py-3 rounded-xl text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-md hover:shadow-lg transition-all">
                    <i class="fas fa-save mr-2"></i> Save Notification Rules & Templates
                </button>
            </div>
        </form>
    </div>

    {{-- TAB 3: ADMIN LOGIN & LOGOUT SMS ALERTS --}}
    <div id="tabContent-security" class="tab-pane {{ $activeTab === 'security' ? '' : 'hidden' }}">
        <form action="{{ route('settings.notifications.rules') }}" method="POST" class="space-y-6">
            @csrf
            <input type="hidden" name="active_tab" value="security">

            <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6">
                <div class="flex items-center gap-3 pb-4 mb-5 border-b border-gray-100">
                    <div class="w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center shadow-xs">
                        <i class="fas fa-shield-alt text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Admin Security & Staff Auth SMS Alerts</h3>
                        <p class="text-xs text-gray-500">Receive instant SMS alerts on Tenant Admin's phone whenever staff or admin users log in or log out.</p>
                    </div>
                </div>

                <div class="space-y-5">
                    <div>
                        <label for="admin_alert_phone" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                            Tenant Admin Alert Mobile Number <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="admin_alert_phone" id="admin_alert_phone" value="{{ old('admin_alert_phone', $notificationRules['admin_alert_phone']) }}"
                            class="block w-full max-w-md rounded-xl border-gray-300 shadow-xs focus:border-rose-500 focus:ring-rose-500 sm:text-sm"
                            placeholder="e.g. 01712345678 or 88017xxxxxxxx">
                        <p class="text-xs text-gray-500 mt-1">SMS alerts for login and logout will be sent directly to this phone number using your active SMS gateway.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                        {{-- Login SMS Toggle & Template --}}
                        <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-200/80 space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-sign-in-alt text-green-600"></i>
                                    <span class="text-sm font-bold text-gray-900">Login SMS Alert</span>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="login_notify_sms_admin" value="1" {{ $notificationRules['login_notify_sms_admin'] ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600"></div>
                                </label>
                            </div>
                            <div>
                                <label for="login_sms_template" class="block text-xs text-gray-500 mb-1">Login SMS Template</label>
                                <textarea name="login_sms_template" id="login_sms_template" rows="3"
                                    class="block w-full rounded-lg border-gray-300 shadow-xs focus:border-green-500 focus:ring-green-500 text-xs font-mono">{{ old('login_sms_template', $notificationRules['login_sms_template']) }}</textarea>
                                <p class="text-[11px] text-gray-400 mt-1">Variables: <code>{user_name}</code>, <code>{user_email}</code>, <code>{time}</code>, <code>{ip_address}</code>, <code>{company_name}</code></p>
                            </div>
                        </div>

                        {{-- Logout SMS Toggle & Template --}}
                        <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-200/80 space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-sign-out-alt text-rose-600"></i>
                                    <span class="text-sm font-bold text-gray-900">Logout SMS Alert</span>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="logout_notify_sms_admin" value="1" {{ $notificationRules['logout_notify_sms_admin'] ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-rose-600"></div>
                                </label>
                            </div>
                            <div>
                                <label for="logout_sms_template" class="block text-xs text-gray-500 mb-1">Logout SMS Template</label>
                                <textarea name="logout_sms_template" id="logout_sms_template" rows="3"
                                    class="block w-full rounded-lg border-gray-300 shadow-xs focus:border-rose-500 focus:ring-rose-500 text-xs font-mono">{{ old('logout_sms_template', $notificationRules['logout_sms_template']) }}</textarea>
                                <p class="text-[11px] text-gray-400 mt-1">Variables: <code>{user_name}</code>, <code>{user_email}</code>, <code>{time}</code>, <code>{ip_address}</code>, <code>{company_name}</code></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CARD 2: DAILY BUSINESS CLOSING SUMMARY SMS ALERT --}}
            <div class="bg-white rounded-2xl shadow-xs border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 bg-gradient-to-r from-emerald-50/80 via-teal-50/60 to-indigo-50/60 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-600 text-white flex items-center justify-center shadow-xs">
                            <i class="fas fa-cash-register text-lg"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-bold text-gray-900">Daily Business Closing Summary SMS Alert</h3>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">New Feature</span>
                            </div>
                            <p class="text-xs text-gray-500">Automatically dispatch end-of-day purchase, sales, due, return, expense, and collection summary SMS to Admin.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 self-end sm:self-auto">
                        <span class="text-xs font-semibold text-gray-700">Enable Daily SMS:</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="daily_summary_sms_enabled" id="daily_summary_sms_enabled" value="1" {{ $notificationRules['daily_summary_sms_enabled'] ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                        </label>
                    </div>
                </div>

                <div class="p-6 space-y-6">
                    {{-- 1. Today's Live Metric Telemetry Snapshot --}}
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider flex items-center gap-2">
                                <i class="fas fa-chart-pie text-emerald-600"></i> Today's Live Business Telemetry
                            </h4>
                            <span class="text-xs font-medium text-gray-500">Date: <strong class="text-gray-700">{{ $todaySummary['formatted_date'] ?? now()->format('d M Y') }}</strong></span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
                            {{-- Purchases --}}
                            <div class="p-3 bg-blue-50/70 border border-blue-200/80 rounded-xl">
                                <div class="flex items-center justify-between text-blue-700 text-xs font-semibold mb-1">
                                    <span>Purchase</span>
                                    <i class="fas fa-shopping-bag text-blue-500"></i>
                                </div>
                                <div class="text-sm font-extrabold text-blue-900 truncate">৳ {{ number_format($todaySummary['purchase_amount'] ?? 0, 2) }}</div>
                            </div>

                            {{-- Total Sales --}}
                            <div class="p-3 bg-emerald-50/70 border border-emerald-200/80 rounded-xl">
                                <div class="flex items-center justify-between text-emerald-700 text-xs font-semibold mb-1">
                                    <span>Total Sales</span>
                                    <i class="fas fa-cart-arrow-down text-emerald-500"></i>
                                </div>
                                <div class="text-sm font-extrabold text-emerald-900 truncate">৳ {{ number_format($todaySummary['sales_amount'] ?? 0, 2) }}</div>
                            </div>

                            {{-- Paid Sales --}}
                            <div class="p-3 bg-teal-50/70 border border-teal-200/80 rounded-xl">
                                <div class="flex items-center justify-between text-teal-700 text-xs font-semibold mb-1">
                                    <span>Paid Sales</span>
                                    <i class="fas fa-money-bill-wave text-teal-500"></i>
                                </div>
                                <div class="text-sm font-extrabold text-teal-900 truncate">৳ {{ number_format($todaySummary['paid_sales_amount'] ?? 0, 2) }}</div>
                            </div>

                            {{-- Due Sales --}}
                            <div class="p-3 bg-amber-50/70 border border-amber-200/80 rounded-xl">
                                <div class="flex items-center justify-between text-amber-700 text-xs font-semibold mb-1">
                                    <span>Due Sales</span>
                                    <i class="fas fa-file-invoice-dollar text-amber-500"></i>
                                </div>
                                <div class="text-sm font-extrabold text-amber-900 truncate">৳ {{ number_format($todaySummary['due_sales_amount'] ?? 0, 2) }}</div>
                            </div>

                            {{-- Returns --}}
                            <div class="p-3 bg-purple-50/70 border border-purple-200/80 rounded-xl">
                                <div class="flex items-center justify-between text-purple-700 text-xs font-semibold mb-1">
                                    <span>Product Return</span>
                                    <i class="fas fa-undo-alt text-purple-500"></i>
                                </div>
                                <div class="text-sm font-extrabold text-purple-900 truncate">৳ {{ number_format($todaySummary['returns_amount'] ?? 0, 2) }}</div>
                            </div>

                            {{-- Expenses --}}
                            <div class="p-3 bg-rose-50/70 border border-rose-200/80 rounded-xl">
                                <div class="flex items-center justify-between text-rose-700 text-xs font-semibold mb-1">
                                    <span>Total Expense</span>
                                    <i class="fas fa-receipt text-rose-500"></i>
                                </div>
                                <div class="text-sm font-extrabold text-rose-900 truncate">৳ {{ number_format($todaySummary['expenses_amount'] ?? 0, 2) }}</div>
                            </div>

                            {{-- Due Collection --}}
                            <div class="p-3 bg-indigo-50/70 border border-indigo-200/80 rounded-xl">
                                <div class="flex items-center justify-between text-indigo-700 text-xs font-semibold mb-1">
                                    <span>Due Collection</span>
                                    <i class="fas fa-hand-holding-usd text-indigo-500"></i>
                                </div>
                                <div class="text-sm font-extrabold text-indigo-900 truncate">৳ {{ number_format($todaySummary['due_collection_amount'] ?? 0, 2) }}</div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Configuration Options (7 Checkboxes & Send Time) --}}
                    <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-200/80 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-gray-200/80 pb-3">
                            <div>
                                <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider">SMS Report Inclusions</h4>
                                <p class="text-[11px] text-gray-500">Select which metrics to include in the automated daily closing SMS summary.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <label for="daily_summary_sms_time" class="text-xs font-semibold text-gray-700 whitespace-nowrap">Schedule Time:</label>
                                <input type="time" name="daily_summary_sms_time" id="daily_summary_sms_time" value="{{ old('daily_summary_sms_time', $notificationRules['daily_summary_sms_time']) }}"
                                    class="rounded-lg border-gray-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500 text-xs py-1 px-2.5">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            {{-- Option 1: Purchase --}}
                            <label class="flex items-start gap-2.5 p-2.5 bg-white rounded-lg border border-gray-200 hover:border-blue-300 cursor-pointer transition-colors shadow-2xs">
                                <input type="checkbox" name="daily_summary_include_purchase" value="1" {{ $notificationRules['daily_summary_include_purchase'] ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                <div>
                                    <div class="text-xs font-bold text-gray-900">Today's Purchases</div>
                                    <div class="text-[11px] text-gray-500">Total purchase value today <code>{purchase_amount}</code></div>
                                </div>
                            </label>

                            {{-- Option 2: Total Sales --}}
                            <label class="flex items-start gap-2.5 p-2.5 bg-white rounded-lg border border-gray-200 hover:border-emerald-300 cursor-pointer transition-colors shadow-2xs">
                                <input type="checkbox" name="daily_summary_include_sales" value="1" {{ $notificationRules['daily_summary_include_sales'] ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                <div>
                                    <div class="text-xs font-bold text-gray-900">Today's Total Sales</div>
                                    <div class="text-[11px] text-gray-500">Total sales volume today <code>{sales_amount}</code></div>
                                </div>
                            </label>

                            {{-- Option 3: Paid Sales --}}
                            <label class="flex items-start gap-2.5 p-2.5 bg-white rounded-lg border border-gray-200 hover:border-teal-300 cursor-pointer transition-colors shadow-2xs">
                                <input type="checkbox" name="daily_summary_include_paid_sales" value="1" {{ $notificationRules['daily_summary_include_paid_sales'] ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                <div>
                                    <div class="text-xs font-bold text-gray-900">Paid Sales</div>
                                    <div class="text-[11px] text-gray-500">Total cash/paid sales today <code>{paid_sales_amount}</code></div>
                                </div>
                            </label>

                            {{-- Option 4: Due Sales --}}
                            <label class="flex items-start gap-2.5 p-2.5 bg-white rounded-lg border border-gray-200 hover:border-amber-300 cursor-pointer transition-colors shadow-2xs">
                                <input type="checkbox" name="daily_summary_include_due_sales" value="1" {{ $notificationRules['daily_summary_include_due_sales'] ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                <div>
                                    <div class="text-xs font-bold text-gray-900">Due Sales</div>
                                    <div class="text-[11px] text-gray-500">Total credit/due sales today <code>{due_sales_amount}</code></div>
                                </div>
                            </label>

                            {{-- Option 5: Product Returns --}}
                            <label class="flex items-start gap-2.5 p-2.5 bg-white rounded-lg border border-gray-200 hover:border-purple-300 cursor-pointer transition-colors shadow-2xs">
                                <input type="checkbox" name="daily_summary_include_returns" value="1" {{ $notificationRules['daily_summary_include_returns'] ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                <div>
                                    <div class="text-xs font-bold text-gray-900">Product Returns</div>
                                    <div class="text-[11px] text-gray-500">Total customer returns today <code>{returns_amount}</code></div>
                                </div>
                            </label>

                            {{-- Option 6: Total Expenses --}}
                            <label class="flex items-start gap-2.5 p-2.5 bg-white rounded-lg border border-gray-200 hover:border-rose-300 cursor-pointer transition-colors shadow-2xs">
                                <input type="checkbox" name="daily_summary_include_expenses" value="1" {{ $notificationRules['daily_summary_include_expenses'] ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                <div>
                                    <div class="text-xs font-bold text-gray-900">Total Expenses</div>
                                    <div class="text-[11px] text-gray-500">Total business expenses today <code>{expenses_amount}</code></div>
                                </div>
                            </label>

                            {{-- Option 7: Due Collection --}}
                            <label class="flex items-start gap-2.5 p-2.5 bg-white rounded-lg border border-gray-200 hover:border-indigo-300 cursor-pointer transition-colors shadow-2xs sm:col-span-2">
                                <input type="checkbox" name="daily_summary_include_due_collection" value="1" {{ $notificationRules['daily_summary_include_due_collection'] ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                <div>
                                    <div class="text-xs font-bold text-gray-900">Customer Due Collection</div>
                                    <div class="text-[11px] text-gray-500">Customer dues collected today <code>{due_collection_amount}</code></div>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- 3. SMS Message Template & Clickable Variable Chips --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="daily_summary_sms_template" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                Daily Summary SMS Message Template
                            </label>
                            <span id="daily_summary_sms_counter" class="text-xs font-medium text-gray-500">0 characters • 0 SMS part</span>
                        </div>

                        {{-- Clickable Tag Chips --}}
                        <div class="mb-2 flex flex-wrap items-center gap-1.5 p-2 bg-gray-50 rounded-lg border border-gray-200 text-xs">
                            <span class="text-gray-400 text-[11px] font-medium mr-1"><i class="fas fa-tags"></i> Click to insert:</span>
                            <button type="button" onclick="insertSummaryTag('{store_name}')" class="px-2 py-0.5 bg-white hover:bg-emerald-50 border border-gray-300 hover:border-emerald-400 rounded text-gray-700 font-mono text-[11px] transition-colors">{store_name}</button>
                            <button type="button" onclick="insertSummaryTag('{date}')" class="px-2 py-0.5 bg-white hover:bg-emerald-50 border border-gray-300 hover:border-emerald-400 rounded text-gray-700 font-mono text-[11px] transition-colors">{date}</button>
                            <button type="button" onclick="insertSummaryTag('{sales_amount}')" class="px-2 py-0.5 bg-white hover:bg-emerald-50 border border-gray-300 hover:border-emerald-400 rounded text-emerald-800 font-mono text-[11px] transition-colors">{sales_amount}</button>
                            <button type="button" onclick="insertSummaryTag('{paid_sales_amount}')" class="px-2 py-0.5 bg-white hover:bg-emerald-50 border border-gray-300 hover:border-emerald-400 rounded text-teal-800 font-mono text-[11px] transition-colors">{paid_sales_amount}</button>
                            <button type="button" onclick="insertSummaryTag('{due_sales_amount}')" class="px-2 py-0.5 bg-white hover:bg-emerald-50 border border-gray-300 hover:border-emerald-400 rounded text-amber-800 font-mono text-[11px] transition-colors">{due_sales_amount}</button>
                            <button type="button" onclick="insertSummaryTag('{purchase_amount}')" class="px-2 py-0.5 bg-white hover:bg-emerald-50 border border-gray-300 hover:border-emerald-400 rounded text-blue-800 font-mono text-[11px] transition-colors">{purchase_amount}</button>
                            <button type="button" onclick="insertSummaryTag('{returns_amount}')" class="px-2 py-0.5 bg-white hover:bg-emerald-50 border border-gray-300 hover:border-emerald-400 rounded text-purple-800 font-mono text-[11px] transition-colors">{returns_amount}</button>
                            <button type="button" onclick="insertSummaryTag('{expenses_amount}')" class="px-2 py-0.5 bg-white hover:bg-emerald-50 border border-gray-300 hover:border-emerald-400 rounded text-rose-800 font-mono text-[11px] transition-colors">{expenses_amount}</button>
                            <button type="button" onclick="insertSummaryTag('{due_collection_amount}')" class="px-2 py-0.5 bg-white hover:bg-emerald-50 border border-gray-300 hover:border-emerald-400 rounded text-indigo-800 font-mono text-[11px] transition-colors">{due_collection_amount}</button>
                        </div>

                        <textarea name="daily_summary_sms_template" id="daily_summary_sms_template" rows="5"
                            class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500 text-xs font-mono"
                            oninput="updateSummaryCharCount()">{{ old('daily_summary_sms_template', $notificationRules['daily_summary_sms_template']) }}</textarea>
                    </div>

                    {{-- 4. Live SMS Preview Box & Test Dispatch Button --}}
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-3 border-t border-gray-100">
                        <div class="flex items-center gap-2 text-xs text-gray-500">
                            <i class="fas fa-mobile-alt text-gray-400"></i>
                            <span>Recipient: <strong>{{ $notificationRules['admin_alert_phone'] ?: 'No Admin Phone Configured' }}</strong></span>
                        </div>
                        <div>
                            <button type="button" onclick="triggerTestDailySummarySms()"
                                class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold text-emerald-800 bg-emerald-100 hover:bg-emerald-200 border border-emerald-300 shadow-2xs transition-all">
                                <i class="fas fa-paper-plane mr-2"></i> Send Today's Summary Now (Test SMS)
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center px-6 py-3 rounded-xl text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-md hover:shadow-lg transition-all">
                    <i class="fas fa-save mr-2"></i> Save Admin Security & Daily Closing Alerts
                </button>
            </div>
        </form>

        {{-- Hidden Form for Instant Daily Summary Test SMS --}}
        <form id="dailySummaryTestForm" action="{{ route('settings.notifications.daily-summary-test') }}" method="POST" class="hidden">
            @csrf
            <input type="hidden" name="test_phone" id="hidden_test_phone" value="">
        </form>
    </div>
</div>

<script>
function switchNotificationTab(tabId) {
    document.querySelectorAll('.tab-pane').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('.tab-nav-btn').forEach(btn => {
        btn.classList.remove('border-indigo-600', 'text-indigo-600');
        btn.classList.add('border-transparent', 'text-gray-500');
    });

    const targetPane = document.getElementById('tabContent-' + tabId);
    if (targetPane) {
        targetPane.classList.remove('hidden');
    }

    const activeBtn = document.querySelector(`.tab-nav-btn[data-tab="${tabId}"]`);
    if (activeBtn) {
        activeBtn.classList.remove('border-transparent', 'text-gray-500');
        activeBtn.classList.add('border-indigo-600', 'text-indigo-600');
    }

    // Update browser URL query without reload
    const url = new URL(window.location);
    url.searchParams.set('tab', tabId);
    window.history.replaceState({}, '', url);
}


function toggleWhatsAppProvider(provider) {
    const joypurDiv = document.getElementById('whatsapp_fields_joypur');
    const ultramsgDiv = document.getElementById('whatsapp_fields_ultramsg');
    const twilioDiv = document.getElementById('whatsapp_fields_twilio');

    if (joypurDiv) joypurDiv.classList.add('hidden');
    if (ultramsgDiv) ultramsgDiv.classList.add('hidden');
    if (twilioDiv) twilioDiv.classList.add('hidden');

    if (provider === 'joypur' && joypurDiv) joypurDiv.classList.remove('hidden');
    if (provider === 'ultramsg' && ultramsgDiv) ultramsgDiv.classList.remove('hidden');
    if (provider === 'twilio' && twilioDiv) twilioDiv.classList.remove('hidden');
}

function copyTag(tag) {
    navigator.clipboard.writeText(tag).then(() => {
        if (typeof showToast === 'function') {
            showToast('Copied ' + tag + ' to clipboard!', 'success', 2000);
        } else {
            alert('Copied placeholder ' + tag);
        }
    });
}

function insertSummaryTag(tag) {
    const textarea = document.getElementById('daily_summary_sms_template');
    if (!textarea) return;

    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const text = textarea.value;

    textarea.value = text.substring(0, start) + tag + text.substring(end);
    textarea.selectionStart = textarea.selectionEnd = start + tag.length;
    textarea.focus();
    updateSummaryCharCount();
}

function updateSummaryCharCount() {
    const textarea = document.getElementById('daily_summary_sms_template');
    const counter = document.getElementById('daily_summary_sms_counter');
    if (!textarea || !counter) return;

    const len = textarea.value.length;
    const hasUnicode = /[^\u0000-\u007F]/.test(textarea.value);
    const limit = hasUnicode ? 70 : 160;
    const parts = len === 0 ? 0 : Math.ceil(len / (hasUnicode ? 67 : 153));

    counter.textContent = `${len} characters • ${parts} SMS part${parts > 1 ? 's' : ''} (${hasUnicode ? 'Unicode' : 'GSM'})`;
}

function triggerTestDailySummarySms() {
    const phoneInput = document.getElementById('admin_alert_phone');
    const phone = phoneInput ? phoneInput.value.trim() : '';

    if (!phone) {
        alert('Please enter and save a valid Tenant Admin Mobile Number first.');
        if (phoneInput) phoneInput.focus();
        return;
    }

    if (confirm('Send today\'s business closing summary SMS to ' + phone + ' now?')) {
        const form = document.getElementById('dailySummaryTestForm');
        document.getElementById('hidden_test_phone').value = phone;
        form.submit();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    updateSummaryCharCount();
});
</script>
@endsection
