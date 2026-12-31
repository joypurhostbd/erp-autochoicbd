@extends('layouts.super-admin')

@section('title', 'Platform Settings')
@section('subtitle', 'Enterprise platform configurations, payment gateways, communication channels, and performance tools')

@section('content')
<style>
    input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="reset"]):not([type="file"]):not([type="image"]):not([type="hidden"]).has-leading-icon,
    select.has-leading-icon {
        padding-left: 2.65rem !important;
    }
</style>
<div class="space-y-6" x-data="{
    activeTab: (window.location.hash && (window.location.hash === '#git-tenants' || window.location.hash.startsWith('#git'))) ? 'git' : (window.location.hash ? window.location.hash.replace('#', '') : 'general'),
    cacheLoading: false,
    cacheResult: null,
    testEmailLoading: false,
    testEmailResult: null,
    copiedEndpoint: null,
    switchTab(tab) {
        this.activeTab = tab;
        window.location.hash = tab;
    },
    copyToClipboard(text, id) {
        navigator.clipboard.writeText(text);
        this.copiedEndpoint = id;
        setTimeout(() => { this.copiedEndpoint = null; }, 2000);
    }
}">
    <!-- Compact White Surface Header Card (Option B) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-soft p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4 border-l-4 border-l-orange-500">
        <div class="flex items-center space-x-3.5 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-orange-500 text-white flex items-center justify-center text-base shadow-sm shadow-orange-500/20 shrink-0">
                <i class="fas fa-sliders-h"></i>
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-0.5">
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight">Global Platform Settings</h1>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        Live System
                    </span>
                    <span class="hidden md:inline-flex items-center gap-2 text-[10px] font-mono text-slate-400">
                        <span>Laravel v{{ $systemInfo['app']['laravel_ver'] ?? app()->version() }}</span>
                        <span>&bull;</span>
                        <span>PHP v{{ $systemInfo['app']['php_ver'] ?? PHP_VERSION }}</span>
                        <span>&bull;</span>
                        <span class="text-emerald-600 font-medium">PostgreSQL {{ ucfirst($systemInfo['database']['status'] ?? 'Connected') }}</span>
                    </span>
                </div>
                <p class="text-xs text-slate-500 truncate sm:whitespace-normal">Centrally configure platform credentials, payment gateways, mail/SMS providers, and runtime cache optimization.</p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('super-admin.settings.system-status') }}" 
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 shadow-2xs transition duration-150">
                <i class="fas fa-heartbeat text-emerald-500"></i>
                <span>System Status</span>
            </a>
            <a href="{{ route('super-admin.settings.audit-logs') }}" 
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 shadow-2xs transition duration-150">
                <i class="fas fa-history text-orange-500"></i>
                <span>Audit Trail</span>
            </a>
            <a href="{{ route('super-admin.dashboard') }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold shadow-sm shadow-orange-500/20 transition duration-150">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>Dashboard</span>
            </a>
        </div>
    </div>

    <!-- Flash Notifications -->
    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/90 p-4 flex items-start space-x-3 text-emerald-800 shadow-xs animate-fade-in">
            <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                <i class="fas fa-circle-check text-sm"></i>
            </div>
            <div class="flex-1 text-xs sm:text-sm font-medium leading-relaxed">{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50/90 p-4 flex items-start space-x-3 text-rose-800 shadow-xs animate-fade-in">
            <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
                <i class="fas fa-triangle-exclamation text-sm"></i>
            </div>
            <div class="flex-1 text-xs sm:text-sm font-medium leading-relaxed">{{ session('error') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50/90 p-4 text-rose-800 shadow-xs">
            <div class="flex items-center space-x-2 font-semibold text-xs sm:text-sm mb-2">
                <i class="fas fa-circle-exclamation text-rose-600"></i>
                <span>Please correct the validation errors below:</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-1 text-rose-700 pl-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Main Settings Hub Card -->
    <div class="bg-white rounded-2xl shadow-soft border border-slate-200/90 overflow-hidden">
        <!-- Adaptive Segmented Tabs Navigation Bar -->
        <div class="border-b border-slate-200 bg-slate-50/90 px-3 sm:px-6">
            <div class="relative">
                <nav class="flex space-x-1.5 sm:space-x-2 overflow-x-auto py-3 scrollbar-none snap-x" aria-label="Settings Tabs">
                    <!-- Tab 1: General -->
                    <button type="button" @click="switchTab('general')" 
                            :class="activeTab === 'general' ? 'bg-orange-500 text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-semibold'" 
                            class="px-3.5 py-2 rounded-xl text-xs flex items-center space-x-2 transition duration-150 shrink-0 snap-start">
                        <i class="fas fa-sliders-h text-[13px]"></i>
                        <span>General &amp; Platform</span>
                    </button>

                    <!-- Tab 2: Payment Gateways -->
                    <button type="button" @click="switchTab('payment')" 
                            :class="activeTab === 'payment' ? 'bg-orange-500 text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-semibold'" 
                            class="px-3.5 py-2 rounded-xl text-xs flex items-center space-x-2 transition duration-150 shrink-0 snap-start">
                        <i class="fas fa-credit-card text-[13px]"></i>
                        <span>Payment Gateways</span>
                        @if(($paymentGateways['bkash']['is_available'] ?? false) || ($paymentGateways['piprapay']['is_available'] ?? false) || ($paymentGateways['uddoktapay']['is_available'] ?? false) || ($paymentGateways['bank_transfer']['is_available'] ?? false))
                            <span class="w-2 h-2 rounded-full bg-emerald-400" title="Gateways Active"></span>
                        @endif
                    </button>

                    <!-- Tab 3: Mail & SMS -->
                    <button type="button" @click="switchTab('communication')" 
                            :class="activeTab === 'communication' ? 'bg-orange-500 text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-semibold'" 
                            class="px-3.5 py-2 rounded-xl text-xs flex items-center space-x-2 transition duration-150 shrink-0 snap-start">
                        <i class="fas fa-envelope-open-text text-[13px]"></i>
                        <span>Mail &amp; SMS</span>
                        @if($emailConfigured || $smsConfigured)
                            <span class="w-2 h-2 rounded-full bg-emerald-400" title="Services Configured"></span>
                        @endif
                    </button>

                    <!-- Tab 4: Performance & Cache -->
                    <button type="button" @click="switchTab('cache')" 
                            :class="activeTab === 'cache' ? 'bg-orange-500 text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-semibold'" 
                            class="px-3.5 py-2 rounded-xl text-xs flex items-center space-x-2 transition duration-150 shrink-0 snap-start">
                        <i class="fas fa-bolt text-[13px]"></i>
                        <span>Performance &amp; Cache</span>
                    </button>

                    <!-- Tab 5: Server Diagnostics -->
                    <button type="button" @click="switchTab('system')" 
                            :class="activeTab === 'system' ? 'bg-orange-500 text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-semibold'" 
                            class="px-3.5 py-2 rounded-xl text-xs flex items-center space-x-2 transition duration-150 shrink-0 snap-start">
                        <i class="fas fa-server text-[13px]"></i>
                        <span>Server Diagnostics</span>
                    </button>

                    <!-- Tab 6: Git & Deployment -->
                    <button type="button" @click="switchTab('git')" 
                            :class="activeTab === 'git' ? 'bg-orange-500 text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-semibold'" 
                            class="px-3.5 py-2 rounded-xl text-xs flex items-center space-x-2 transition duration-150 shrink-0 snap-start">
                        <i class="fab fa-git-alt text-[13px]"></i>
                        <span>Git &amp; Deployment</span>
                        @if(!($gitData['status']['is_clean'] ?? true) || (($gitData['status']['behind_count'] ?? 0) > 0))
                            <span class="w-2 h-2 rounded-full bg-amber-400" title="Repository Updates or Dirty Tree"></span>
                        @endif
                    </button>

                    <!-- Tab 7: Security & Tools Hub -->
                    <button type="button" @click="switchTab('hub')" 
                            :class="activeTab === 'hub' ? 'bg-orange-500 text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-semibold'" 
                            class="px-3.5 py-2 rounded-xl text-xs flex items-center space-x-2 transition duration-150 shrink-0 snap-start">
                        <i class="fas fa-shield-halved text-[13px]"></i>
                        <span>Security &amp; Tools Hub</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold" :class="activeTab === 'hub' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'">16</span>
                    </button>

                    <!-- Tab 8: AI & Image Optimizer -->
                    <button type="button" @click="switchTab('ai_image')" 
                            :class="activeTab === 'ai_image' ? 'bg-orange-500 text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-semibold'" 
                            class="px-3.5 py-2 rounded-xl text-xs flex items-center space-x-2 transition duration-150 shrink-0 snap-start">
                        <i class="fas fa-magic text-[13px]"></i>
                        <span>AI &amp; Image Optimizer</span>
                        @if($aiImageConfigured ?? false)
                            <span class="w-2 h-2 rounded-full bg-emerald-400" title="AI Configured"></span>
                        @endif
                    </button>
                </nav>
            </div>
        </div>

        <!-- Tab Contents Container -->
        <div class="p-5 sm:p-7 md:p-8">

            <!-- ========================================================= -->
            <!-- TAB 1: General & Platform Configuration                   -->
            <!-- ========================================================= -->
            <div x-show="activeTab === 'general'" x-cloak class="space-y-6 animate-fade-in">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                            <i class="fas fa-sliders-h text-orange-500"></i>
                            <span>General Platform Configuration</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Core parameters defining the central application instance, SaaS branding, and localized defaults.</p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 self-start sm:self-auto">
                        <i class="fas fa-shield-check mr-1.5 text-slate-400"></i>Atomic .env Synchronization
                    </span>
                </div>

                <form method="POST" action="{{ route('super-admin.settings.update') }}" class="space-y-6">
                    @csrf
                    <input type="hidden" name="gateway" value="general">

                    <!-- Fieldset 1: Identity & Public Access -->
                    <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-4 shadow-2xs">
                        <div class="flex items-center space-x-2 pb-2 border-b border-slate-100">
                            <span class="w-7 h-7 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center text-xs font-bold">1</span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Platform Identity &amp; Access</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Application Name
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-building"></i>
                                    </div>
                                    <input type="text" name="APP_NAME" value="{{ $envValues['APP_NAME'] ?? config('app.name') }}" required
                                           class="w-full has-leading-icon pr-3 py-2 rounded-xl border-slate-300 text-xs shadow-xs focus:border-orange-500 focus:ring-orange-500 font-medium"
                                           placeholder="MAccPro ERP">
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1">Displayed on login, emails, invoices, and tab titles.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                                    <span>Application Root URL</span>
                                    @if(!empty($envValues['APP_URL']))
                                        <a href="{{ $envValues['APP_URL'] }}" target="_blank" class="text-[10px] text-orange-600 hover:underline">
                                            Visit <i class="fas fa-external-link-alt text-[9px]"></i>
                                        </a>
                                    @endif
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-link"></i>
                                    </div>
                                    <input type="url" name="APP_URL" value="{{ $envValues['APP_URL'] ?? config('app.url') }}" required
                                           class="w-full has-leading-icon pr-3 py-2 rounded-xl border-slate-300 text-xs shadow-xs focus:border-orange-500 focus:ring-orange-500 font-mono"
                                           placeholder="http://maccpro-mon.test">
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1">Base domain used for generating absolute URLs and links.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Public Tenant Registration
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-user-plus"></i>
                                    </div>
                                    <select name="TENANT_REGISTRATION_ENABLED" 
                                            class="w-full has-leading-icon pr-8 py-2 rounded-xl border-slate-300 text-xs shadow-xs focus:border-orange-500 focus:ring-orange-500 font-medium">
                                        <option value="true" {{ ($envValues['TENANT_REGISTRATION_ENABLED'] ?? 'true') === 'true' ? 'selected' : '' }}>Open (Allow New Tenants to Sign Up)</option>
                                        <option value="false" {{ ($envValues['TENANT_REGISTRATION_ENABLED'] ?? 'true') === 'false' ? 'selected' : '' }}>Closed (Super Admin / Invitation Only)</option>
                                    </select>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1">Controls self-service onboarding for new organizations.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Fieldset 2: Environment & Debug Security -->
                    <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-4 shadow-2xs">
                        <div class="flex items-center space-x-2 pb-2 border-b border-slate-100">
                            <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center text-xs font-bold">2</span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Runtime &amp; Security Environment</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Environment Mode
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                    <select name="APP_ENV" class="w-full has-leading-icon pr-8 py-2 rounded-xl border-slate-300 text-xs shadow-xs focus:border-orange-500 focus:ring-orange-500 font-medium">
                                        @foreach(['production' => 'Production (Live)', 'staging' => 'Staging (Test Bed)', 'local' => 'Local (Development)'] as $val => $lbl)
                                            <option value="{{ $val }}" {{ ($envValues['APP_ENV'] ?? config('app.env')) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1">Ensure 'Production' is active on live cloud servers.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Debug Mode
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-bug"></i>
                                    </div>
                                    <select name="APP_DEBUG" class="w-full has-leading-icon pr-8 py-2 rounded-xl border-slate-300 text-xs shadow-xs focus:border-orange-500 focus:ring-orange-500 font-medium">
                                        <option value="false" {{ ($envValues['APP_DEBUG'] ?? 'false') === 'false' ? 'selected' : '' }}>Disabled (Secure for Production)</option>
                                        <option value="true" {{ ($envValues['APP_DEBUG'] ?? 'false') === 'true' ? 'selected' : '' }}>Enabled (Verbose Error Stack Traces)</option>
                                    </select>
                                </div>
                                @if(($envValues['APP_DEBUG'] ?? 'false') === 'true')
                                    <p class="text-[11px] text-rose-600 font-semibold mt-1">
                                        <i class="fas fa-exclamation-triangle"></i> Debug mode exposes internal stack traces. Disable in production!
                                    </p>
                                @else
                                    <p class="text-[11px] text-emerald-600 mt-1">
                                        <i class="fas fa-check-circle"></i> Secure: Stack traces hidden from end users.
                                    </p>
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                                    <span>System Timezone</span>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ now()->format('H:i:s') }}</span>
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <input type="text" name="APP_TIMEZONE" value="{{ $envValues['APP_TIMEZONE'] ?? config('app.timezone') }}" required
                                           class="w-full has-leading-icon pr-3 py-2 rounded-xl border-slate-300 text-xs shadow-xs focus:border-orange-500 focus:ring-orange-500 font-medium"
                                           placeholder="Asia/Dhaka">
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1">Standard PHP timezone (e.g. Asia/Dhaka, UTC).</p>
                            </div>
                        </div>
                    </div>

                    <!-- Fieldset 3: Regional & Commerce Defaults -->
                    <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-4 shadow-2xs">
                        <div class="flex items-center space-x-2 pb-2 border-b border-slate-100">
                            <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold">3</span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Localization &amp; Currency Defaults</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Default Locale
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-language"></i>
                                    </div>
                                    <input type="text" name="APP_LOCALE" value="{{ $envValues['APP_LOCALE'] ?? config('app.locale') }}" required
                                           class="w-full has-leading-icon pr-3 py-2 rounded-xl border-slate-300 text-xs shadow-xs focus:border-orange-500 focus:ring-orange-500 font-medium"
                                           placeholder="en">
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1">Default language code (e.g. bn, en).</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Default Currency Code
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </div>
                                    <input type="text" name="DEFAULT_CURRENCY" value="{{ $envValues['DEFAULT_CURRENCY'] ?? 'BDT' }}"
                                           class="w-full has-leading-icon pr-3 py-2 rounded-xl border-slate-300 text-xs shadow-xs focus:border-orange-500 focus:ring-orange-500 font-mono uppercase"
                                           placeholder="BDT">
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1">Standard 3-letter ISO currency code.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Currency Symbol
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-coins"></i>
                                    </div>
                                    <input type="text" name="CURRENCY_SYMBOL" value="{{ $envValues['CURRENCY_SYMBOL'] ?? '৳' }}"
                                           class="w-full has-leading-icon pr-3 py-2 rounded-xl border-slate-300 text-xs shadow-xs focus:border-orange-500 focus:ring-orange-500 font-medium"
                                           placeholder="৳">
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1">Symbol displayed on tenant invoices and POS slips.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Save Action Bar -->
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-xs text-slate-400">Updates are safely parsed and committed to environment storage.</span>
                        <button type="submit" class="inline-flex items-center px-6 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-md shadow-orange-600/20 transition duration-150">
                            <i class="fas fa-save mr-2"></i>Save General Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- ========================================================= -->
            <!-- TAB 2: Payment Gateway Integrations                       -->
            <!-- ========================================================= -->
            <div x-show="activeTab === 'payment'" x-cloak class="space-y-6 animate-fade-in">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                            <i class="fas fa-credit-card text-orange-500"></i>
                            <span>Central Payment Gateway Integrations</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Configure automated billing gateways for tenant subscription renewals and central invoice settlements.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-slate-500 font-medium">Active Gateways:</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            {{ collect($paymentGateways)->where('is_available', true)->count() }} / {{ count($paymentGateways) }}
                        </span>
                    </div>
                </div>

                <!-- 1. bKash Tokenized Gateway -->
                <div x-data="{
                    enabled: {{ ($paymentGateways['bkash']['is_enabled'] ?? false) ? 'true' : 'false' }},
                    loading: false,
                    showSecret: false,
                    showPass: false,
                    async toggle() {
                        if (this.loading) return;
                        this.loading = true;
                        try {
                            const res = await fetch('{{ route('super-admin.settings.payment-gateways.toggle') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({ gateway: 'bkash', enabled: !this.enabled })
                            });
                            const data = await res.json();
                            if (data.success) {
                                this.enabled = data.enabled;
                            }
                        } catch (e) {
                            console.error('Failed to toggle gateway', e);
                        } finally {
                            this.loading = false;
                        }
                    }
                }" class="rounded-2xl border transition-all duration-200 shadow-2xs overflow-hidden"
                :class="enabled && {{ $paymentGateways['bkash']['is_configured'] ? 'true' : 'false' }} ? 'border-pink-300 bg-white ring-1 ring-pink-100' : (!{{ $paymentGateways['bkash']['is_configured'] ? 'true' : 'false' }} ? 'border-amber-200 bg-amber-50/20' : 'border-slate-200 bg-white')">
                    
                    <!-- Gateway Card Header -->
                    <div class="p-5 sm:p-6 bg-slate-50/80 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 rounded-xl bg-pink-600 text-white flex items-center justify-center shadow-md shadow-pink-600/20 shrink-0">
                                <i class="fas fa-mobile-screen-button text-xl"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">bKash Tokenized Checkout</h3>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-pink-100 text-pink-700">Official API</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">Direct merchant integration for tokenized bKash user checkouts and recurring agreements.</p>
                            </div>
                        </div>

                        <!-- Status & Quick Toggle Controls -->
                        <div class="flex items-center space-x-3 self-end sm:self-auto">
                            <!-- Toggle Button -->
                            <button type="button" @click="toggle()" :disabled="loading"
                                    :class="enabled ? 'bg-pink-600' : 'bg-slate-300'"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-pink-500 focus:ring-offset-2"
                                    title="Toggle bKash Gateway Active Status">
                                <span :class="enabled ? 'translate-x-5' : 'translate-x-0'"
                                      class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out flex items-center justify-center">
                                    <i x-show="loading" class="fas fa-circle-notch fa-spin text-[8px] text-slate-400"></i>
                                </span>
                            </button>

                            @if(!$paymentGateways['bkash']['is_configured'])
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-300">
                                    <i class="fas fa-triangle-exclamation mr-1.5 text-amber-600"></i>Action Required
                                </span>
                            @else
                                <span :class="enabled ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-slate-100 text-slate-600 border-slate-300'"
                                      class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border transition-colors">
                                    <i class="fas mr-1.5" :class="enabled ? 'fa-circle-check text-emerald-600' : 'fa-ban text-slate-400'"></i>
                                    <span x-text="enabled ? 'Enabled & Active' : 'Disabled / Inactive'"></span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Gateway Form -->
                    <form method="POST" action="{{ route('super-admin.settings.update') }}" class="p-5 sm:p-6 space-y-4">
                        @csrf
                        <input type="hidden" name="gateway" value="bkash">

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Gateway Status</label>
                                <select name="BKASH_ENABLED" class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-pink-500 focus:ring-pink-500 font-medium" 
                                        :value="enabled ? 'true' : 'false'" @change="enabled = ($event.target.value === 'true')">
                                    <option value="true">Enabled / Active</option>
                                    <option value="false">Disabled / Inactive</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Environment Mode</label>
                                <select name="BKASH_SANDBOX" class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-pink-500 focus:ring-pink-500 font-medium">
                                    <option value="true" {{ ($envValues['BKASH_SANDBOX'] ?? 'true') === 'true' ? 'selected' : '' }}>Sandbox (Test Bed)</option>
                                    <option value="false" {{ ($envValues['BKASH_SANDBOX'] ?? 'true') === 'false' ? 'selected' : '' }}>Live (Production Merchant)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">App Key</label>
                                <input type="text" name="BKASH_APP_KEY" value="{{ $envValues['BKASH_APP_KEY'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-pink-500 focus:ring-pink-500"
                                       placeholder="Enter bKash App Key">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5 flex justify-between">
                                    <span>App Secret</span>
                                    <button type="button" @click="showSecret = !showSecret" class="text-slate-400 hover:text-slate-600 text-[11px]">
                                        <i class="fas" :class="showSecret ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </label>
                                <input :type="showSecret ? 'text' : 'password'" name="BKASH_APP_SECRET" value="{{ $envValues['BKASH_APP_SECRET'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-pink-500 focus:ring-pink-500"
                                       placeholder="Enter bKash App Secret">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Username</label>
                                <input type="text" name="BKASH_USERNAME" value="{{ $envValues['BKASH_USERNAME'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-pink-500 focus:ring-pink-500"
                                       placeholder="Enter Merchant Username">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5 flex justify-between">
                                    <span>Password</span>
                                    <button type="button" @click="showPass = !showPass" class="text-slate-400 hover:text-slate-600 text-[11px]">
                                        <i class="fas" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </label>
                                <input :type="showPass ? 'text' : 'password'" name="BKASH_PASSWORD" value="{{ $envValues['BKASH_PASSWORD'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-pink-500 focus:ring-pink-500"
                                       placeholder="Enter Merchant Password">
                            </div>

                            <div class="lg:col-span-3">
                                <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                                    <span>Callback Endpoint URL</span>
                                    <button type="button" @click="copyToClipboard('{{ $envValues['BKASH_CALLBACK_URL'] ?: 'https://erp.maccpro.com/invoices/{id}/payment/bkash/callback' }}', 'bkash_cb')" 
                                            class="text-[11px] text-pink-600 hover:underline inline-flex items-center gap-1 font-sans">
                                        <i class="fas" :class="copiedEndpoint === 'bkash_cb' ? 'fa-check text-emerald-600' : 'fa-copy'"></i>
                                        <span x-text="copiedEndpoint === 'bkash_cb' ? 'Copied!' : 'Copy Endpoint'"></span>
                                    </button>
                                </label>
                                <input type="text" name="BKASH_CALLBACK_URL" value="{{ $envValues['BKASH_CALLBACK_URL'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-pink-500 focus:ring-pink-500"
                                       placeholder="https://erp.maccpro.com/invoices/{id}/payment/bkash/callback">
                            </div>
                        </div>

                        <div class="flex justify-end pt-3 border-t border-slate-100">
                            <button type="submit" class="px-5 py-2 rounded-xl bg-pink-600 hover:bg-pink-700 text-white text-xs font-bold shadow-sm shadow-pink-600/20 transition duration-150">
                                <i class="fas fa-save mr-1.5"></i>Save bKash Settings
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 2. PipraPay Multi-Channel Gateway -->
                <div x-data="{
                    enabled: {{ ($paymentGateways['piprapay']['is_enabled'] ?? false) ? 'true' : 'false' }},
                    loading: false,
                    showSecret: false,
                    async toggle() {
                        if (this.loading) return;
                        this.loading = true;
                        try {
                            const res = await fetch('{{ route('super-admin.settings.payment-gateways.toggle') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({ gateway: 'piprapay', enabled: !this.enabled })
                            });
                            const data = await res.json();
                            if (data.success) {
                                this.enabled = data.enabled;
                            }
                        } catch (e) {
                            console.error('Failed to toggle gateway', e);
                        } finally {
                            this.loading = false;
                        }
                    }
                }" class="rounded-2xl border transition-all duration-200 shadow-2xs overflow-hidden"
                :class="enabled && {{ $paymentGateways['piprapay']['is_configured'] ? 'true' : 'false' }} ? 'border-purple-300 bg-white ring-1 ring-purple-100' : (!{{ $paymentGateways['piprapay']['is_configured'] ? 'true' : 'false' }} ? 'border-amber-200 bg-amber-50/20' : 'border-slate-200 bg-white')">
                    
                    <!-- Gateway Card Header -->
                    <div class="p-5 sm:p-6 bg-slate-50/80 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 rounded-xl bg-purple-600 text-white flex items-center justify-center shadow-md shadow-purple-600/20 shrink-0">
                                <i class="fas fa-wallet text-xl"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">PipraPay Aggregator</h3>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-purple-100 text-purple-700">Multi-Channel</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">Bangladeshi payment aggregator (bKash, Nagad, Rocket, Upay, Cards, Internet Banking).</p>
                            </div>
                        </div>

                        <!-- Status & Quick Toggle Controls -->
                        <div class="flex items-center space-x-3 self-end sm:self-auto">
                            <!-- Toggle Button -->
                            <button type="button" @click="toggle()" :disabled="loading"
                                    :class="enabled ? 'bg-purple-600' : 'bg-slate-300'"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2"
                                    title="Toggle PipraPay Gateway Active Status">
                                <span :class="enabled ? 'translate-x-5' : 'translate-x-0'"
                                      class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out flex items-center justify-center">
                                    <i x-show="loading" class="fas fa-circle-notch fa-spin text-[8px] text-slate-400"></i>
                                </span>
                            </button>

                            @if(!$paymentGateways['piprapay']['is_configured'])
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-300">
                                    <i class="fas fa-triangle-exclamation mr-1.5 text-amber-600"></i>Action Required
                                </span>
                            @else
                                <span :class="enabled ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-slate-100 text-slate-600 border-slate-300'"
                                      class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border transition-colors">
                                    <i class="fas mr-1.5" :class="enabled ? 'fa-circle-check text-emerald-600' : 'fa-ban text-slate-400'"></i>
                                    <span x-text="enabled ? 'Enabled & Active' : 'Disabled / Inactive'"></span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Gateway Form -->
                    <form method="POST" action="{{ route('super-admin.settings.update') }}" class="p-5 sm:p-6 space-y-4">
                        @csrf
                        <input type="hidden" name="gateway" value="piprapay">

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Gateway Status</label>
                                <select name="PIPRAPAY_ENABLED" class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-purple-500 focus:ring-purple-500 font-medium" 
                                        :value="enabled ? 'true' : 'false'" @change="enabled = ($event.target.value === 'true')">
                                    <option value="true">Enabled / Active</option>
                                    <option value="false">Disabled / Inactive</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Sandbox Mode</label>
                                <select name="PIPRAPAY_SANDBOX" class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-purple-500 focus:ring-purple-500 font-medium">
                                    <option value="true" {{ ($envValues['PIPRAPAY_SANDBOX'] ?? 'true') === 'true' ? 'selected' : '' }}>Enabled (Sandbox)</option>
                                    <option value="false" {{ ($envValues['PIPRAPAY_SANDBOX'] ?? 'true') === 'false' ? 'selected' : '' }}>Disabled (Production)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">API Key</label>
                                <input type="text" name="PIPRAPAY_API_KEY" value="{{ $envValues['PIPRAPAY_API_KEY'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-purple-500 focus:ring-purple-500"
                                       placeholder="Enter PipraPay API Key">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5 flex justify-between">
                                    <span>API Secret</span>
                                    <button type="button" @click="showSecret = !showSecret" class="text-slate-400 hover:text-slate-600 text-[11px]">
                                        <i class="fas" :class="showSecret ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </label>
                                <input :type="showSecret ? 'text' : 'password'" name="PIPRAPAY_API_SECRET" value="{{ $envValues['PIPRAPAY_API_SECRET'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-purple-500 focus:ring-purple-500"
                                       placeholder="Enter PipraPay API Secret">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Production Base URL</label>
                                <input type="text" name="PIPRAPAY_BASE_URL" value="{{ $envValues['PIPRAPAY_BASE_URL'] ?? 'https://api.piprapay.com/api/v1' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-purple-500 focus:ring-purple-500">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Sandbox URL</label>
                                <input type="text" name="PIPRAPAY_SANDBOX_URL" value="{{ $envValues['PIPRAPAY_SANDBOX_URL'] ?? 'https://sandbox.piprapay.com/api/v1' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-purple-500 focus:ring-purple-500">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Timeout (Seconds)</label>
                                <input type="number" name="PIPRAPAY_TIMEOUT" value="{{ $envValues['PIPRAPAY_TIMEOUT'] ?? '30' }}" min="5" max="180"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-purple-500 focus:ring-purple-500">
                            </div>
                        </div>

                        <div class="flex justify-end pt-3 border-t border-slate-100">
                            <button type="submit" class="px-5 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-sm shadow-purple-600/20 transition duration-150">
                                <i class="fas fa-save mr-1.5"></i>Save PipraPay Settings
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 3. UddoktaPay Gateway -->
                <div x-data="{
                    enabled: {{ ($paymentGateways['uddoktapay']['is_enabled'] ?? false) ? 'true' : 'false' }},
                    loading: false,
                    showKey: false,
                    async toggle() {
                        if (this.loading) return;
                        this.loading = true;
                        try {
                            const res = await fetch('{{ route('super-admin.settings.payment-gateways.toggle') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({ gateway: 'uddoktapay', enabled: !this.enabled })
                            });
                            const data = await res.json();
                            if (data.success) {
                                this.enabled = data.enabled;
                            }
                        } catch (e) {
                            console.error('Failed to toggle gateway', e);
                        } finally {
                            this.loading = false;
                        }
                    }
                }" class="rounded-2xl border transition-all duration-200 shadow-2xs overflow-hidden"
                :class="enabled && {{ $paymentGateways['uddoktapay']['is_configured'] ? 'true' : 'false' }} ? 'border-blue-300 bg-white ring-1 ring-blue-100' : (!{{ $paymentGateways['uddoktapay']['is_configured'] ? 'true' : 'false' }} ? 'border-amber-200 bg-amber-50/20' : 'border-slate-200 bg-white')">
                    
                    <!-- Gateway Card Header -->
                    <div class="p-5 sm:p-6 bg-slate-50/80 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-md shadow-blue-600/20 shrink-0">
                                <i class="fas fa-money-check-dollar text-xl"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">UddoktaPay Automated Settlement</h3>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-700">Instant IPN</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">Automated Bangladeshi payment gateway with instant transaction verification &amp; webhook IPN.</p>
                            </div>
                        </div>

                        <!-- Status & Quick Toggle Controls -->
                        <div class="flex items-center space-x-3 self-end sm:self-auto">
                            <!-- Toggle Button -->
                            <button type="button" @click="toggle()" :disabled="loading"
                                    :class="enabled ? 'bg-blue-600' : 'bg-slate-300'"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                                    title="Toggle UddoktaPay Gateway Active Status">
                                <span :class="enabled ? 'translate-x-5' : 'translate-x-0'"
                                      class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out flex items-center justify-center">
                                    <i x-show="loading" class="fas fa-circle-notch fa-spin text-[8px] text-slate-400"></i>
                                </span>
                            </button>

                            @if(!$paymentGateways['uddoktapay']['is_configured'])
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-300">
                                    <i class="fas fa-triangle-exclamation mr-1.5 text-amber-600"></i>Action Required
                                </span>
                            @else
                                <span :class="enabled ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-slate-100 text-slate-600 border-slate-300'"
                                      class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border transition-colors">
                                    <i class="fas mr-1.5" :class="enabled ? 'fa-circle-check text-emerald-600' : 'fa-ban text-slate-400'"></i>
                                    <span x-text="enabled ? 'Enabled & Active' : 'Disabled / Inactive'"></span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Gateway Form -->
                    <form method="POST" action="{{ route('super-admin.settings.update') }}" class="p-5 sm:p-6 space-y-4">
                        @csrf
                        <input type="hidden" name="gateway" value="uddoktapay">

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Gateway Status</label>
                                <select name="UDDOKTAPAY_ENABLED" class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-blue-500 focus:ring-blue-500 font-medium" 
                                        :value="enabled ? 'true' : 'false'" @change="enabled = ($event.target.value === 'true')">
                                    <option value="true">Enabled / Active</option>
                                    <option value="false">Disabled / Inactive</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Sandbox Mode</label>
                                <select name="UDDOKTAPAY_SANDBOX" class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-blue-500 focus:ring-blue-500 font-medium">
                                    <option value="true" {{ ($envValues['UDDOKTAPAY_SANDBOX'] ?? 'true') === 'true' ? 'selected' : '' }}>Enabled (Sandbox)</option>
                                    <option value="false" {{ ($envValues['UDDOKTAPAY_SANDBOX'] ?? 'true') === 'false' ? 'selected' : '' }}>Disabled (Production)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5 flex justify-between">
                                    <span>API Key</span>
                                    <button type="button" @click="showKey = !showKey" class="text-slate-400 hover:text-slate-600 text-[11px]">
                                        <i class="fas" :class="showKey ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </label>
                                <input :type="showKey ? 'text' : 'password'" name="UDDOKTAPAY_API_KEY" value="{{ $envValues['UDDOKTAPAY_API_KEY'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-blue-500 focus:ring-blue-500"
                                       placeholder="Enter UddoktaPay API Key">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Sandbox URL</label>
                                <input type="text" name="UDDOKTAPAY_BASE_URL" value="{{ $envValues['UDDOKTAPAY_BASE_URL'] ?? 'https://sandbox.uddoktapay.com/api' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-blue-500 focus:ring-blue-500">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Production URL</label>
                                <input type="text" name="UDDOKTAPAY_PRODUCTION_URL" value="{{ $envValues['UDDOKTAPAY_PRODUCTION_URL'] ?? 'https://uddoktapay.com/api' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-blue-500 focus:ring-blue-500">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Timeout (Seconds)</label>
                                <input type="number" name="UDDOKTAPAY_TIMEOUT" value="{{ $envValues['UDDOKTAPAY_TIMEOUT'] ?? '30' }}" min="5" max="180"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>

                        <div class="flex justify-end pt-3 border-t border-slate-100">
                            <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm shadow-blue-600/20 transition duration-150">
                                <i class="fas fa-save mr-1.5"></i>Save UddoktaPay Settings
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 4. Bank Transfer / Manual Gateway -->
                <div x-data="{
                    enabled: {{ ($paymentGateways['bank_transfer']['is_enabled'] ?? false) ? 'true' : 'false' }},
                    loading: false,
                    async toggle() {
                        if (this.loading) return;
                        this.loading = true;
                        try {
                            const res = await fetch('{{ route('super-admin.settings.payment-gateways.toggle') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({ gateway: 'bank_transfer', enabled: !this.enabled })
                            });
                            const data = await res.json();
                            if (data.success) {
                                this.enabled = data.enabled;
                            }
                        } catch (e) {
                            console.error('Failed to toggle gateway', e);
                        } finally {
                            this.loading = false;
                        }
                    }
                }" class="rounded-2xl border transition-all duration-200 shadow-2xs overflow-hidden"
                :class="enabled ? 'border-amber-300 bg-white ring-1 ring-amber-100' : 'border-slate-200 bg-white'">
                    
                    <!-- Gateway Card Header -->
                    <div class="p-5 sm:p-6 bg-slate-50/80 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 rounded-xl bg-amber-600 text-white flex items-center justify-center shadow-md shadow-amber-600/20 shrink-0">
                                <i class="fas fa-building-columns text-xl"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">Bank Transfer / Offline Payment</h3>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800">Wire / Slip</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">Corporate direct bank deposit, RTGS/NPSB wire transfer, and manual verification slips.</p>
                            </div>
                        </div>

                        <!-- Status & Quick Toggle Controls -->
                        <div class="flex items-center space-x-3 self-end sm:self-auto">
                            <!-- Toggle Button -->
                            <button type="button" @click="toggle()" :disabled="loading"
                                    :class="enabled ? 'bg-amber-600' : 'bg-slate-300'"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2"
                                    title="Toggle Bank Transfer Gateway Active Status">
                                <span :class="enabled ? 'translate-x-5' : 'translate-x-0'"
                                      class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out flex items-center justify-center">
                                    <i x-show="loading" class="fas fa-circle-notch fa-spin text-[8px] text-slate-400"></i>
                                </span>
                            </button>

                            <span :class="enabled ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-slate-100 text-slate-600 border-slate-300'"
                                  class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border transition-colors">
                                <i class="fas mr-1.5" :class="enabled ? 'fa-circle-check text-emerald-600' : 'fa-ban text-slate-400'"></i>
                                <span x-text="enabled ? 'Enabled & Active' : 'Disabled / Inactive'"></span>
                            </span>
                        </div>
                    </div>

                    <!-- Gateway Form -->
                    <form method="POST" action="{{ route('super-admin.settings.update') }}" class="p-5 sm:p-6 space-y-4">
                        @csrf
                        <input type="hidden" name="gateway" value="bank_transfer">

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Gateway Status</label>
                                <select name="BANK_TRANSFER_ENABLED" class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-amber-500 focus:ring-amber-500 font-medium" 
                                        :value="enabled ? 'true' : 'false'" @change="enabled = ($event.target.value === 'true')">
                                    <option value="true">Enabled / Active</option>
                                    <option value="false">Disabled / Inactive</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Bank Name</label>
                                <input type="text" name="BANK_TRANSFER_BANK_NAME" value="{{ $envValues['BANK_TRANSFER_BANK_NAME'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-amber-500 focus:ring-amber-500 font-medium"
                                       placeholder="e.g. BRAC Bank PLC">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Account Holder Name</label>
                                <input type="text" name="BANK_TRANSFER_ACCOUNT_NAME" value="{{ $envValues['BANK_TRANSFER_ACCOUNT_NAME'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-amber-500 focus:ring-amber-500 font-medium"
                                       placeholder="e.g. JoypurHost Enterprise">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Account Number</label>
                                <input type="text" name="BANK_TRANSFER_ACCOUNT_NO" value="{{ $envValues['BANK_TRANSFER_ACCOUNT_NO'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-amber-500 focus:ring-amber-500"
                                       placeholder="e.g. 1501201234567001">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Branch / Routing Number</label>
                                <input type="text" name="BANK_TRANSFER_BRANCH" value="{{ $envValues['BANK_TRANSFER_BRANCH'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-amber-500 focus:ring-amber-500"
                                       placeholder="e.g. Gulshan Branch / Routing: 060261234">
                            </div>

                            <div class="md:col-span-2 lg:col-span-3">
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Payment Instructions for Tenants</label>
                                <textarea name="BANK_TRANSFER_INSTRUCTIONS" rows="2"
                                          class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-amber-500 focus:ring-amber-500 leading-relaxed"
                                          placeholder="Instructions displayed on the invoice checkout page (e.g. Please use your Invoice # as transfer reference)">{{ $envValues['BANK_TRANSFER_INSTRUCTIONS'] ?? '' }}</textarea>
                            </div>
                        </div>

                        <div class="flex justify-end pt-3 border-t border-slate-100">
                            <button type="submit" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-sm shadow-amber-600/20 transition duration-150">
                                <i class="fas fa-save mr-1.5"></i>Save Bank Transfer Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- TAB 3: Communication & Messaging (Mail & SMS)             -->
            <!-- ========================================================= -->
            <div x-show="activeTab === 'communication'" x-cloak class="space-y-6 animate-fade-in">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                            <i class="fas fa-envelope-open-text text-orange-500"></i>
                            <span>Central Communication &amp; Messaging Services</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Central SMTP mail dispatch and SMS gateways with live test verification consoles.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $emailConfigured ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            <i class="fas {{ $emailConfigured ? 'fa-circle-check text-emerald-600' : 'fa-circle-xmark text-amber-600' }} mr-1.5"></i>
                            SMTP: {{ $emailConfigured ? 'Configured' : 'Needs Config' }}
                        </span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $smsConfigured ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            <i class="fas {{ $smsConfigured ? 'fa-circle-check text-emerald-600' : 'fa-circle-xmark text-amber-600' }} mr-1.5"></i>
                            SMS: {{ $smsConfigured ? 'Configured' : 'Needs Config' }}
                        </span>
                    </div>
                </div>

                <!-- 1. SMTP Email Configuration Card -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
                    <div class="p-5 sm:p-6 bg-slate-50/80 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 rounded-xl bg-rose-600 text-white flex items-center justify-center shadow-md shadow-rose-600/20 shrink-0">
                                <i class="fas fa-envelope text-xl"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">SMTP Email Dispatch Server</h3>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-rose-100 text-rose-700">Central Outbound</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">Central mail provider for system alerts, password resets, onboarding emails, and billing notices.</p>
                            </div>
                        </div>

                        <div>
                            @if($emailConfigured)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    <i class="fas fa-circle-check mr-1.5 text-emerald-600"></i>Configured &amp; Ready
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                    <i class="fas fa-triangle-exclamation mr-1.5 text-amber-600"></i>Action Required
                                </span>
                            @endif
                        </div>
                    </div>

                    <form method="POST" action="{{ route('super-admin.settings.update') }}" class="p-5 sm:p-6 space-y-4" x-data="{ showPass: false }">
                        @csrf
                        <input type="hidden" name="gateway" value="email">

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Mailer Driver</label>
                                <select name="MAIL_MAILER" class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-rose-500 focus:ring-rose-500 font-medium">
                                    @foreach(['smtp' => 'SMTP (Recommended)', 'sendmail' => 'Sendmail', 'log' => 'Log (Testing Only)'] as $m => $lbl)
                                        <option value="{{ $m }}" {{ ($envValues['MAIL_MAILER'] ?? 'smtp') === $m ? 'selected' : '' }}>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">SMTP Host</label>
                                <input type="text" name="MAIL_HOST" value="{{ $envValues['MAIL_HOST'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-rose-500 focus:ring-rose-500 font-mono"
                                       placeholder="mail.privateemail.com">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">SMTP Port</label>
                                <input type="number" name="MAIL_PORT" value="{{ $envValues['MAIL_PORT'] ?? '587' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-rose-500 focus:ring-rose-500 font-mono"
                                       placeholder="587">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Encryption / Scheme</label>
                                @php
                                    $currentScheme = strtolower(trim((string) ($envValues['MAIL_SCHEME'] ?? 'tls')));
                                @endphp
                                <select name="MAIL_SCHEME" class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-rose-500 focus:ring-rose-500 font-medium">
                                    <option value="tls" {{ in_array($currentScheme, ['tls', 'smtp'], true) ? 'selected' : '' }}>TLS / STARTTLS (Port 587)</option>
                                    <option value="ssl" {{ in_array($currentScheme, ['ssl', 'smtps'], true) ? 'selected' : '' }}>SSL / Direct TLS (Port 465)</option>
                                    <option value="null" {{ in_array($currentScheme, ['null', 'none', ''], true) ? 'selected' : '' }}>None / Plain (Port 25)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">SMTP Username</label>
                                <input type="text" name="MAIL_USERNAME" value="{{ $envValues['MAIL_USERNAME'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-rose-500 focus:ring-rose-500"
                                       placeholder="postmaster@yourdomain.com">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5 flex justify-between">
                                    <span>SMTP Password</span>
                                    <button type="button" @click="showPass = !showPass" class="text-slate-400 hover:text-slate-600 text-[11px]">
                                        <i class="fas" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </label>
                                <input :type="showPass ? 'text' : 'password'" name="MAIL_PASSWORD" value="{{ $envValues['MAIL_PASSWORD'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-rose-500 focus:ring-rose-500"
                                       placeholder="SMTP App Password">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">From Address</label>
                                <input type="email" name="MAIL_FROM_ADDRESS" value="{{ $envValues['MAIL_FROM_ADDRESS'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-rose-500 focus:ring-rose-500"
                                       placeholder="noreply@yourdomain.com">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">From Name</label>
                                <input type="text" name="MAIL_FROM_NAME" value="{{ $envValues['MAIL_FROM_NAME'] ?? config('app.name') }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-rose-500 focus:ring-rose-500 font-medium"
                                       placeholder="{{ config('app.name') }}">
                            </div>
                        </div>

                        <div class="flex justify-end pt-3 border-t border-slate-100">
                            <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-sm shadow-rose-600/20 transition duration-150">
                                <i class="fas fa-save mr-1.5"></i>Save Email Settings
                            </button>
                        </div>
                    </form>

                    <!-- Integrated Live SMTP Diagnostic Test Panel -->
                    <div class="border-t border-slate-200 bg-slate-50/60 p-5 sm:p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div>
                                <h4 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                                    <i class="fas fa-paper-plane text-rose-500"></i>
                                    <span>Live SMTP Handshake &amp; Diagnostic Test</span>
                                </h4>
                                <p class="text-[11px] text-slate-500 mt-0.5">Dispatches an immediate diagnostic email to confirm credentials, port reachability, and TLS encryption.</p>
                            </div>

                            <form method="POST" action="{{ route('super-admin.settings.email-test') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full sm:w-auto">
                                @csrf
                                <div class="w-full sm:w-64">
                                    <input type="email" name="email" value="{{ Auth::user()->email ?? '' }}" required
                                           class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-rose-500 focus:ring-rose-500"
                                           placeholder="recipient@example.com">
                                </div>
                                <button type="submit" class="w-full sm:w-auto px-4 py-2 rounded-xl bg-rose-100 text-rose-800 hover:bg-rose-200 border border-rose-300 text-xs font-bold transition duration-150 shrink-0">
                                    <i class="fas fa-vial mr-1.5"></i>Send Test Email
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- 2. SMS Gateway Configuration Card -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
                    <div class="p-5 sm:p-6 bg-slate-50/80 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 rounded-xl bg-cyan-600 text-white flex items-center justify-center shadow-md shadow-cyan-600/20 shrink-0">
                                <i class="fas fa-comments text-xl"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">SMS Gateway Dispatch Engine</h3>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-cyan-100 text-cyan-800">Joypur Host + Twilio</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">High-throughput OTP verification, SMS billing alerts, and customized sender ID masking.</p>
                            </div>
                        </div>

                        <div>
                            @if($smsConfigured)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    <i class="fas fa-circle-check mr-1.5 text-emerald-600"></i>Configured &amp; Ready
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                    <i class="fas fa-triangle-exclamation mr-1.5 text-amber-600"></i>Action Required
                                </span>
                            @endif
                        </div>
                    </div>

                    <form method="POST" action="{{ route('super-admin.settings.update') }}" class="p-5 sm:p-6 space-y-4" x-data="{
                        provider: '{{ $envValues['SMS_PROVIDER'] ?? 'joypur' }}',
                        showJoypurKey: false,
                        showTwilioToken: false
                    }">
                        @csrf
                        <input type="hidden" name="gateway" value="sms">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">SMS Service Status</label>
                                <select name="SMS_ENABLED" class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-cyan-500 focus:ring-cyan-500 font-medium">
                                    <option value="true" {{ ($envValues['SMS_ENABLED'] ?? 'false') === 'true' ? 'selected' : '' }}>Enabled</option>
                                    <option value="false" {{ ($envValues['SMS_ENABLED'] ?? 'false') === 'false' ? 'selected' : '' }}>Disabled</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Active SMS Provider</label>
                                <select name="SMS_PROVIDER" x-model="provider" class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-cyan-500 focus:ring-cyan-500 font-medium">
                                    <option value="joypur">Joypur Host SMS (Bangladesh GET/POST API &amp; Masking)</option>
                                    <option value="twilio">Twilio SMS (International API)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Joypur Host SMS Fields -->
                        <div x-show="provider === 'joypur'" class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-3 border-t border-slate-100">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5 flex justify-between">
                                    <span>Joypur Host API Key</span>
                                    <button type="button" @click="showJoypurKey = !showJoypurKey" class="text-slate-400 hover:text-slate-600 text-[11px]">
                                        <i class="fas" :class="showJoypurKey ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </label>
                                <input :type="showJoypurKey ? 'text' : 'password'" name="SMS_JOYPUR_API_KEY" value="{{ $envValues['SMS_JOYPUR_API_KEY'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-cyan-500 focus:ring-cyan-500"
                                       placeholder="Enter Joypur Host API Key">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Sender ID / Masking</label>
                                <input type="text" name="SMS_JOYPUR_SENDER_ID" value="{{ $envValues['SMS_JOYPUR_SENDER_ID'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-cyan-500 focus:ring-cyan-500 font-mono"
                                       placeholder="8809617611040">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Endpoint URL</label>
                                <input type="url" name="SMS_JOYPUR_API_URL" value="{{ $envValues['SMS_JOYPUR_API_URL'] ?? 'http://sms.joypurhost.com/api/smsapi' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-cyan-500 focus:ring-cyan-500">
                            </div>
                        </div>

                        <!-- Twilio SMS Fields -->
                        <div x-show="provider === 'twilio'" class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-3 border-t border-slate-100">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Twilio Account SID</label>
                                <input type="text" name="TWILIO_ACCOUNT_SID" value="{{ $envValues['TWILIO_ACCOUNT_SID'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-cyan-500 focus:ring-cyan-500"
                                       placeholder="ACxxxxxxxxxxxxxxxxxxxxxxxx">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5 flex justify-between">
                                    <span>Twilio Auth Token</span>
                                    <button type="button" @click="showTwilioToken = !showTwilioToken" class="text-slate-400 hover:text-slate-600 text-[11px]">
                                        <i class="fas" :class="showTwilioToken ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </label>
                                <input :type="showTwilioToken ? 'text' : 'password'" name="TWILIO_AUTH_TOKEN" value="{{ $envValues['TWILIO_AUTH_TOKEN'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-cyan-500 focus:ring-cyan-500"
                                       placeholder="Auth Token">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">From Phone Number</label>
                                <input type="text" name="TWILIO_FROM_NUMBER" value="{{ $envValues['TWILIO_FROM_NUMBER'] ?? '' }}"
                                       class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-cyan-500 focus:ring-cyan-500 font-mono"
                                       placeholder="+1234567890">
                            </div>
                        </div>

                        <div class="flex justify-end pt-3 border-t border-slate-100">
                            <button type="submit" class="px-5 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold shadow-sm shadow-cyan-600/20 transition duration-150">
                                <i class="fas fa-save mr-1.5"></i>Save SMS Settings
                            </button>
                        </div>
                    </form>

                    <!-- Integrated Live SMS Diagnostic Test Panel -->
                    <div class="border-t border-slate-200 bg-slate-50/60 p-5 sm:p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div>
                                <h4 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                                    <i class="fas fa-mobile-alt text-cyan-500"></i>
                                    <span>Live SMS Diagnostic Test</span>
                                </h4>
                                <p class="text-[11px] text-slate-500 mt-0.5">Send a test SMS to confirm credit balance, sender ID masking, and carrier delivery status.</p>
                            </div>

                            <form method="POST" action="{{ route('super-admin.settings.sms-test') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full sm:w-auto">
                                @csrf
                                <div class="w-full sm:w-64">
                                    <input type="text" name="test_phone" value="{{ old('test_phone') }}" required
                                           class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-cyan-500 focus:ring-cyan-500 font-mono"
                                           placeholder="e.g. 8801700000000">
                                </div>
                                <button type="submit" class="w-full sm:w-auto px-4 py-2 rounded-xl bg-cyan-100 text-cyan-800 hover:bg-cyan-200 border border-cyan-300 text-xs font-bold transition duration-150 shrink-0">
                                    <i class="fas fa-paper-plane mr-1.5"></i>Send Test SMS
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- TAB 4: Performance & Cache Management                     -->
            <!-- ========================================================= -->
            <div x-show="activeTab === 'cache'" x-cloak class="space-y-6 animate-fade-in">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                            <i class="fas fa-bolt text-orange-500"></i>
                            <span>System Performance &amp; Cache Management</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Server-side execution of Artisan cache flushing, view recompilation, and production bytecode warmups.</p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                        <i class="fas fa-memory mr-1.5"></i>Driver: {{ strtoupper($systemInfo['drivers']['cache'] ?? 'FILE') }}
                    </span>
                </div>

                <!-- Tier 1: Targeted Cache Clearance -->
                <div>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-700">Safe Maintenance</span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Targeted Subsystem Cache Clearing</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <!-- 1. Config Cache -->
                        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs hover:border-orange-300 transition flex flex-col justify-between">
                            <div>
                                <div class="w-10 h-10 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center mb-3">
                                    <i class="fas fa-cog text-base"></i>
                                </div>
                                <h4 class="text-sm font-bold text-slate-900">Configuration</h4>
                                <p class="text-xs text-slate-500 mt-1">Clears cached configuration files and reloads all .env variables.</p>
                            </div>
                            <form method="POST" action="{{ route('super-admin.settings.clear-cache') }}" class="mt-4 pt-3 border-t border-slate-100">
                                @csrf
                                <input type="hidden" name="type" value="config">
                                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-orange-50 hover:text-orange-700 text-slate-700 text-xs font-bold transition border border-slate-200">
                                    <i class="fas fa-trash-can mr-1.5"></i>Clear Config
                                </button>
                            </form>
                        </div>

                        <!-- 2. Route Cache -->
                        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs hover:border-blue-300 transition flex flex-col justify-between">
                            <div>
                                <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center mb-3">
                                    <i class="fas fa-route text-base"></i>
                                </div>
                                <h4 class="text-sm font-bold text-slate-900">Route Tables</h4>
                                <p class="text-xs text-slate-500 mt-1">Flushes cached central and tenant route tables to register new endpoints.</p>
                            </div>
                            <form method="POST" action="{{ route('super-admin.settings.clear-cache') }}" class="mt-4 pt-3 border-t border-slate-100">
                                @csrf
                                <input type="hidden" name="type" value="route">
                                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-blue-50 hover:text-blue-700 text-slate-700 text-xs font-bold transition border border-slate-200">
                                    <i class="fas fa-trash-can mr-1.5"></i>Clear Routes
                                </button>
                            </form>
                        </div>

                        <!-- 3. Compiled Views -->
                        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs hover:border-emerald-300 transition flex flex-col justify-between">
                            <div>
                                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3">
                                    <i class="fas fa-code text-base"></i>
                                </div>
                                <h4 class="text-sm font-bold text-slate-900">Compiled Views</h4>
                                <p class="text-xs text-slate-500 mt-1">Removes compiled Blade templates in storage/framework/views.</p>
                            </div>
                            <form method="POST" action="{{ route('super-admin.settings.clear-cache') }}" class="mt-4 pt-3 border-t border-slate-100">
                                @csrf
                                <input type="hidden" name="type" value="view">
                                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-emerald-50 hover:text-emerald-700 text-slate-700 text-xs font-bold transition border border-slate-200">
                                    <i class="fas fa-trash-can mr-1.5"></i>Clear Views
                                </button>
                            </form>
                        </div>

                        <!-- 4. Application Data Cache -->
                        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs hover:border-purple-300 transition flex flex-col justify-between">
                            <div>
                                <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center mb-3">
                                    <i class="fas fa-database text-base"></i>
                                </div>
                                <h4 class="text-sm font-bold text-slate-900">Data &amp; Models</h4>
                                <p class="text-xs text-slate-500 mt-1">Flushes cached business models, plan counters, and temporary stores.</p>
                            </div>
                            <form method="POST" action="{{ route('super-admin.settings.clear-cache') }}" class="mt-4 pt-3 border-t border-slate-100">
                                @csrf
                                <input type="hidden" name="type" value="cache">
                                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-purple-50 hover:text-purple-700 text-slate-700 text-xs font-bold transition border border-slate-200">
                                    <i class="fas fa-trash-can mr-1.5"></i>Clear Data
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Tier 2: Platform-Wide Operations (High Impact) -->
                <div>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-orange-100 text-orange-800">Platform Operations</span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Full System Flush &amp; Bytecode Optimization</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Clear All (optimize:clear) -->
                        <div class="bg-gradient-to-br from-amber-50/70 to-white rounded-2xl border border-amber-200 p-6 shadow-2xs flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shadow-xs">
                                        <i class="fas fa-broom text-lg"></i>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-100 text-amber-900 border border-amber-300">
                                        High Impact
                                    </span>
                                </div>
                                <h3 class="text-base font-bold text-slate-900">Flush All Platform Caches</h3>
                                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                    Executes <code class="font-mono text-[11px] bg-white px-1.5 py-0.5 rounded border border-amber-200">php artisan optimize:clear</code> across config, routes, views, and events.
                                </p>
                            </div>
                            <form method="POST" action="{{ route('super-admin.settings.clear-cache') }}" class="mt-5 pt-4 border-t border-amber-100">
                                @csrf
                                <input type="hidden" name="type" value="all">
                                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition shadow-sm shadow-amber-600/20">
                                    <i class="fas fa-broom mr-2"></i>Clear All System Caches
                                </button>
                            </form>
                        </div>

                        <!-- Production Optimization (optimize) -->
                        <div class="bg-gradient-to-br from-emerald-50/70 to-white rounded-2xl border border-emerald-200 p-6 shadow-2xs flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shadow-xs">
                                        <i class="fas fa-rocket text-lg"></i>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-100 text-emerald-900 border border-emerald-300">
                                        Recommended for Prod
                                    </span>
                                </div>
                                <h3 class="text-base font-bold text-slate-900">Production Warmup &amp; Optimization</h3>
                                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                    Pre-compiles routes and configuration manifests for lowest TTFB and maximum high-traffic request throughput.
                                </p>
                            </div>
                            <form method="POST" action="{{ route('super-admin.settings.optimize') }}" class="mt-5 pt-4 border-t border-emerald-100">
                                @csrf
                                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm shadow-emerald-600/20">
                                    <i class="fas fa-rocket mr-2"></i>Run Full Production Optimize
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- TAB 5: Server & Environment Diagnostics                   -->
            <!-- ========================================================= -->
            <div x-show="activeTab === 'system'" x-cloak class="space-y-6 animate-fade-in">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                            <i class="fas fa-server text-orange-500"></i>
                            <span>Server &amp; Environment Diagnostics</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Live operational telemetry, PostgreSQL database metrics, and PHP runtime health.</p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse mr-1.5"></span>Telemetry Online
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <!-- 1. Application & Framework Stack -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs flex flex-col justify-between">
                        <div>
                            <div class="flex items-center space-x-3 mb-4">
                                <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                                    <i class="fas fa-layer-group text-base"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">Application Framework</h3>
                                    <p class="text-[11px] text-slate-400">Laravel core &amp; environment state</p>
                                </div>
                            </div>
                            <div class="space-y-2.5 text-xs divide-y divide-slate-100">
                                <div class="flex justify-between items-center pt-1.5">
                                    <span class="text-slate-500">Laravel Version:</span>
                                    <span class="font-mono font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded">{{ $systemInfo['app']['laravel_ver'] }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500">PHP Version:</span>
                                    <span class="font-mono font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded">{{ $systemInfo['app']['php_ver'] }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500">Environment:</span>
                                    <span class="font-bold px-2 py-0.5 rounded capitalize text-white {{ $systemInfo['app']['env'] === 'production' ? 'bg-emerald-600' : 'bg-amber-600' }}">
                                        {{ $systemInfo['app']['env'] }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500">Debug Mode:</span>
                                    <span class="font-bold {{ $systemInfo['app']['debug'] ? 'text-red-600' : 'text-emerald-600' }}">
                                        {{ $systemInfo['app']['debug'] ? 'Enabled (Warning)' : 'Disabled (Secure)' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Central PostgreSQL Database -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs flex flex-col justify-between">
                        <div>
                            <div class="flex items-center space-x-3 mb-4">
                                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                                    <i class="fas fa-database text-base"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">PostgreSQL Central DB</h3>
                                    <p class="text-[11px] text-slate-400">Primary relational database engine</p>
                                </div>
                            </div>
                            <div class="space-y-2.5 text-xs divide-y divide-slate-100">
                                <div class="flex justify-between items-center pt-1.5">
                                    <span class="text-slate-500">Status:</span>
                                    <span class="font-bold text-emerald-800 bg-emerald-100 px-2.5 py-0.5 rounded-full text-[11px]">
                                        <i class="fas fa-circle-check mr-1 text-emerald-600"></i>{{ ucfirst($systemInfo['database']['status']) }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500">Server Version:</span>
                                    <span class="font-mono text-slate-900 font-medium">{{ $systemInfo['database']['server_version'] }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500">Host &amp; Port:</span>
                                    <span class="font-mono text-slate-700">{{ $systemInfo['database']['host'] }}:{{ $systemInfo['database']['port'] }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500">Database Name:</span>
                                    <span class="font-mono font-bold text-slate-800 bg-slate-100 px-2 py-0.5 rounded">{{ $systemInfo['database']['database'] }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Resources & Storage -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs flex flex-col justify-between">
                        <div>
                            <div class="flex items-center space-x-3 mb-4">
                                <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center">
                                    <i class="fas fa-hard-drive text-base"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">Resources &amp; Storage</h3>
                                    <p class="text-[11px] text-slate-400">Server memory &amp; disk allocation</p>
                                </div>
                            </div>
                            <div class="space-y-2.5 text-xs divide-y divide-slate-100">
                                <div class="flex justify-between items-center pt-1.5">
                                    <span class="text-slate-500">Memory Limit:</span>
                                    <span class="font-mono font-bold text-slate-900">{{ $systemInfo['server']['memory_limit'] }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500">Current Usage:</span>
                                    <span class="font-mono font-semibold text-slate-700">{{ $systemInfo['server']['memory_usage'] }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500">Free Disk Space:</span>
                                    <span class="font-mono font-semibold text-emerald-700">{{ $systemInfo['storage']['free_space'] }} / {{ $systemInfo['storage']['total_space'] }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500">Max Execution:</span>
                                    <span class="font-mono text-slate-700">{{ $systemInfo['server']['max_execution_time'] }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Drivers & Subsystems -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs flex flex-col justify-between">
                        <div>
                            <div class="flex items-center space-x-3 mb-4">
                                <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center">
                                    <i class="fas fa-cubes text-base"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">Drivers &amp; Subsystems</h3>
                                    <p class="text-[11px] text-slate-400">Session, cache &amp; worker queues</p>
                                </div>
                            </div>
                            <div class="space-y-2.5 text-xs divide-y divide-slate-100">
                                <div class="flex justify-between items-center pt-1.5">
                                    <span class="text-slate-500">Cache Driver:</span>
                                    <span class="font-mono font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded">{{ $systemInfo['drivers']['cache'] }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500">Session Driver:</span>
                                    <span class="font-mono font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded">{{ $systemInfo['drivers']['session'] }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500">Queue Connection:</span>
                                    <span class="font-mono font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded">{{ $systemInfo['drivers']['queue'] }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500">OpCache Enabled:</span>
                                    <span class="font-bold {{ $systemInfo['server']['opcache_enabled'] ? 'text-emerald-600' : 'text-slate-500' }}">
                                        {{ $systemInfo['server']['opcache_enabled'] ? 'Yes (Optimized)' : 'No' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 5. PHP Extensions Matrix -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs lg:col-span-2">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-xl bg-teal-100 text-teal-600 flex items-center justify-center">
                                    <i class="fas fa-puzzle-piece text-base"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">Critical PHP Extensions Matrix</h3>
                                    <p class="text-[11px] text-slate-400">Required bytecode modules for ERP, crypto &amp; multi-tenancy</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                {{ collect($systemInfo['server']['extensions'])->filter()->count() }} / {{ count($systemInfo['server']['extensions']) }} Loaded
                            </span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                            @foreach($systemInfo['server']['extensions'] as $ext => $loaded)
                                <div class="flex items-center justify-between bg-slate-50/80 p-2.5 rounded-xl border border-slate-200">
                                    <span class="font-mono font-semibold text-slate-800">{{ $ext }}</span>
                                    <i class="fas {{ $loaded ? 'fa-circle-check text-emerald-500' : 'fa-circle-xmark text-rose-500' }}"></i>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- TAB 6: Git & Version Control / Deployment Hub             -->
            <!-- ========================================================= -->
            <div x-show="activeTab === 'git'" x-cloak class="space-y-6 animate-fade-in">
                @include('super-admin.partials.git-management')
            </div>

            <!-- ========================================================= -->
            <!-- TAB 7: Security, Governance & Administration Hub          -->
            <!-- ========================================================= -->
            <div x-show="activeTab === 'hub'" x-cloak class="space-y-7 animate-fade-in">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                            <i class="fas fa-shield-halved text-orange-500"></i>
                            <span>Security, Governance &amp; Administration Hub</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Quick actions, compliance tools, audit trails, and direct navigation — <span class="font-bold text-slate-800">16 modules organized into 4 clusters</span>.</p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200">
                        <i class="fas fa-shield text-orange-500 mr-1.5"></i>Super Admin Access Only
                    </span>
                </div>

                <!-- Cluster 1: Security & Identity Governance -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-800">Security</span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Access Control &amp; Audit Logs</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <!-- 1. Two-Factor Authentication -->
                        <a href="{{ route('super-admin.settings.two-factor') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-cyan-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-qrcode text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-cyan-700">Two-Factor Authentication</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Manage authenticator app-based 2FA security.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-cyan-500 transition"></i>
                        </a>

                        <!-- 2. Login Security -->
                        <a href="{{ route('super-admin.settings.login-security') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-slate-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-user-shield text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-slate-900">Login Security &amp; Alerts</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Failed attempt lockouts and login alerts.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-slate-600 transition"></i>
                        </a>

                        <!-- 3. Audit Logs -->
                        <a href="{{ route('super-admin.settings.audit-logs') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-orange-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-clipboard-list text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-orange-700">Super Admin Audit Trail</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Immutable record of administrative actions.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-orange-500 transition"></i>
                        </a>

                        <!-- 4. Action History -->
                        <a href="{{ route('super-admin.settings.action-history') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-teal-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-history text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-teal-700">Action History Timeline</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Chronological summary of platform modifications.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-teal-500 transition"></i>
                        </a>

                        <!-- 5. IP & Sessions -->
                        <a href="{{ route('super-admin.settings.ip-session-logs') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-indigo-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-network-wired text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-indigo-700">IP &amp; Session Activity</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Active user sessions and originating IP addresses.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-indigo-500 transition"></i>
                        </a>
                    </div>
                </div>

                <!-- Cluster 2: Data Privacy & Compliance Tools -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-purple-100 text-purple-800">Compliance</span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Data Privacy &amp; Governance</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <!-- 6. Encryption Tools -->
                        <a href="{{ route('super-admin.settings.encryption-tools') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-rose-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-lock text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-rose-700">Encryption Tools</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">AES-256 string encryption &amp; decryption tester.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-rose-500 transition"></i>
                        </a>

                        <!-- 7. GDPR & Data Compliance -->
                        <a href="{{ route('super-admin.settings.gdpr-compliance') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-purple-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-fingerprint text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-purple-700">GDPR &amp; Data Compliance</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Tenant data anonymization and export tools.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-purple-500 transition"></i>
                        </a>

                        <!-- 8. Read-Only Compliance -->
                        <a href="{{ route('super-admin.settings.read-only-compliance') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-amber-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-shield-halved text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-amber-700">Read-Only Compliance</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Compliance lock mode for audits &amp; demos.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-amber-500 transition"></i>
                        </a>
                    </div>
                </div>

                <!-- Cluster 3: Platform Operations & Codebase -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800">Operations</span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">System State &amp; Deployment</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <!-- 9. Git Pull & Deployment Shortcut -->
                        <button type="button" @click="switchTab('git')" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-orange-400 hover:shadow-md transition duration-150 text-left flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fab fa-git-alt text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-orange-700">Git Pull &amp; VIP Branches</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Deployment pipelines and isolated client codebases.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-orange-500 transition"></i>
                        </button>

                        <!-- 10. System Status -->
                        <a href="{{ route('super-admin.settings.system-status') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-emerald-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-server text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-emerald-700">System Status &amp; Telemetry</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Health snapshot and environment details.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-emerald-500 transition"></i>
                        </a>

                        <!-- 11. Refresh Tenant Stats -->
                        <form action="{{ route('super-admin.tenants.refresh-stats') }}" method="POST" class="group">
                            @csrf
                            <button type="submit" class="w-full bg-white rounded-2xl border border-slate-200 p-4 hover:border-sky-400 hover:shadow-md transition duration-150 text-left flex items-start space-x-3.5">
                                <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                    <i class="fas fa-arrows-rotate text-base"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h4 class="text-xs font-bold text-slate-900 group-hover:text-sky-700">Refresh Tenant Stats</h4>
                                    <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Recalculate usage and dashboard metrics.</p>
                                </div>
                                <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-sky-500 transition"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Cluster 4: Brand Identity & Communication -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-fuchsia-100 text-fuchsia-800">Brand &amp; Portals</span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Communication &amp; Navigation</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <!-- 12. System Branding -->
                        <a href="{{ route('super-admin.settings.system-branding') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-fuchsia-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-fuchsia-50 text-fuchsia-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-palette text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-fuchsia-700">System Branding &amp; Logos</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Favicon, dashboard logo, and support contacts.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-fuchsia-500 transition"></i>
                        </a>

                        <!-- 13. Knowledge Base -->
                        <a href="{{ route('super-admin.settings.knowledge-base') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-violet-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-book-open text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-violet-700">Knowledge Base &amp; Docs</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Internal guides, SOPs, and troubleshooting docs.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-violet-500 transition"></i>
                        </a>

                        <!-- 14. Notifications & Communication -->
                        <a href="{{ route('super-admin.settings.notifications-communication') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-red-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-bell text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-red-700">Notifications &amp; Communication</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Broadcasts and renewal reminders.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-red-500 transition"></i>
                        </a>

                        <!-- 15. View Invoices -->
                        <a href="{{ route('super-admin.invoices.index') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-blue-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-file-invoice-dollar text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-blue-700">Billing &amp; Invoices</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Central billing and invoice records.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-blue-500 transition"></i>
                        </a>

                        <!-- 16. Back to Dashboard -->
                        <a href="{{ route('super-admin.dashboard') }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-emerald-400 hover:shadow-md transition duration-150 flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                <i class="fas fa-home text-base"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 group-hover:text-emerald-700">Back to Dashboard</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Return to super-admin overview.</p>
                            </div>
                            <i class="fas fa-arrow-right text-slate-300 text-xs mt-1 group-hover:text-emerald-500 transition"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- TAB 8: AI & Image Optimizer Configuration                 -->
            <!-- ========================================================= -->
            <div x-show="activeTab === 'ai_image'" x-cloak class="space-y-6 animate-fade-in" x-data="{
                testLoading: false,
                testResult: null,
                selectedDriver: '{{ $envValues['AI_REMBG_DRIVER'] ?? 'rembg' }}',
                detectingModels: false,
                detectedModels: [],
                detectMessage: '',
                detectStatus: null,
                async autoDetectModels() {
                    const endpoint = document.getElementById('ai_endpoint_input') ? document.getElementById('ai_endpoint_input').value : '';
                    const apiKey = document.getElementById('ai_api_key_input') ? document.getElementById('ai_api_key_input').value : '';
                    if (!endpoint) {
                        this.detectStatus = false;
                        this.detectMessage = 'Please enter AI Base Endpoint URL first.';
                        return;
                    }
                    this.detectingModels = true;
                    this.detectMessage = '';
                    this.detectStatus = null;
                    try {
                        const res = await fetch('{{ route('super-admin.settings.ai-models') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ endpoint: endpoint, api_key: apiKey })
                        });
                        const data = await res.json();
                        if (data.success && data.models && data.models.length > 0) {
                            this.detectedModels = data.models;
                            this.detectStatus = true;
                            this.detectMessage = data.message;
                            if (data.recommended && document.getElementById('ai_model_input')) {
                                document.getElementById('ai_model_input').value = data.recommended;
                            }
                        } else {
                            this.detectStatus = false;
                            this.detectMessage = data.message || 'No models detected.';
                        }
                    } catch (e) {
                        this.detectStatus = false;
                        this.detectMessage = e.message || 'Failed to detect models.';
                    } finally {
                        this.detectingModels = false;
                    }
                },
                selectModel(modelName) {
                    if (document.getElementById('ai_model_input')) {
                        document.getElementById('ai_model_input').value = modelName;
                    }
                },
                async testAiEndpoint() {
                    this.testLoading = true;
                    this.testResult = null;
                    try {
                        const payload = {
                            driver: this.selectedDriver,
                            endpoint: document.getElementById('ai_endpoint_input') ? document.getElementById('ai_endpoint_input').value : '',
                            api_key: document.getElementById('ai_api_key_input') ? document.getElementById('ai_api_key_input').value : '',
                            api_mode: document.getElementById('ai_api_mode_input') ? document.getElementById('ai_api_mode_input').value : 'openai_compatible',
                            model: document.getElementById('ai_model_input') ? document.getElementById('ai_model_input').value : 'rembg',
                            replicate_api_token: document.getElementById('replicate_api_token_input') ? document.getElementById('replicate_api_token_input').value : '',
                            replicate_model: document.getElementById('replicate_model_input') ? document.getElementById('replicate_model_input').value : '',
                            cloudflare_account_id: document.getElementById('cloudflare_account_id_input') ? document.getElementById('cloudflare_account_id_input').value : '',
                            cloudflare_api_token: document.getElementById('cloudflare_api_token_input') ? document.getElementById('cloudflare_api_token_input').value : '',
                            cloudflare_model: document.getElementById('cloudflare_model_input') ? document.getElementById('cloudflare_model_input').value : '',
                            openai_api_key: document.getElementById('openai_api_key_input') ? document.getElementById('openai_api_key_input').value : '',
                            openai_model: document.getElementById('openai_model_input') ? document.getElementById('openai_model_input').value : '',
                            openai_prompt: document.getElementById('openai_prompt_input') ? document.getElementById('openai_prompt_input').value : '',
                        };
                        const res = await fetch('{{ route('super-admin.settings.ai-test') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify(payload)
                        });
                        const data = await res.json();
                        this.testResult = data;
                    } catch (e) {
                        this.testResult = { status: false, message: e.message || 'Request failed' };
                    } finally {
                        this.testLoading = false;
                    }
                }
            }">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                            <i class="fas fa-magic text-orange-500"></i>
                            <span>AI &amp; Image Optimizer Microservice</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Configure AI background removal engines (Self-hosted rembg, Low-cost Replicate, or Free Cloudflare Workers AI).</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('super-admin.image-packages.index') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-700 text-xs font-bold border border-orange-200 transition">
                            <i class="fas fa-cubes"></i>
                            <span>Manage Image Packages</span>
                        </a>
                    </div>
                </div>

                <!-- Test Connection Status Alert -->
                <div x-show="testResult" x-cloak class="rounded-xl p-4 text-xs flex items-start gap-3 border transition-all"
                     :class="testResult && testResult.status ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'">
                    <div class="w-6 h-6 rounded-lg flex items-center justify-center shrink-0 mt-0.5"
                         :class="testResult && testResult.status ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600'">
                        <i class="fas" :class="testResult && testResult.status ? 'fa-check' : 'fa-times'"></i>
                    </div>
                    <div class="flex-1 space-y-1">
                        <div class="font-bold" x-text="testResult ? testResult.message : ''"></div>
                        <template x-if="testResult && testResult.latency_ms">
                            <div class="font-mono text-3xs opacity-80" x-text="'Latency: ' + testResult.latency_ms + 'ms'"></div>
                        </template>
                    </div>
                </div>

                <form method="POST" action="{{ route('super-admin.settings.update') }}" class="space-y-6">
                    @csrf
                    <input type="hidden" name="gateway" value="ai_image">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- 1. Enable / Disable Toggle -->
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-2">
                            <label class="block text-xs font-bold text-slate-800">AI Service Activation</label>
                            <select name="AI_REMBG_ENABLED" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-medium text-slate-800 focus:border-orange-500 focus:outline-none">
                                <option value="true" {{ ($envValues['AI_REMBG_ENABLED'] ?? 'false') === 'true' ? 'selected' : '' }}>Enabled (Active for all tenants)</option>
                                <option value="false" {{ ($envValues['AI_REMBG_ENABLED'] ?? 'false') === 'false' ? 'selected' : '' }}>Disabled (Only aspect ratio optimizer active)</option>
                            </select>
                            <p class="text-3xs text-slate-500">When enabled, tenants can request AI Studio Background Removal using their image credits.</p>
                        </div>

                        <!-- 2. AI Driver Selector -->
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-bold text-slate-800">Processing Driver</label>
                                <span class="px-2 py-0.5 rounded text-3xs font-bold uppercase tracking-wider"
                                      :class="{
                                          'bg-emerald-100 text-emerald-700': selectedDriver === 'rembg',
                                          'bg-sky-100 text-sky-700': selectedDriver === 'replicate',
                                          'bg-orange-100 text-orange-700': selectedDriver === 'cloudflare',
                                          'bg-purple-100 text-purple-700': selectedDriver === 'openai',
                                          'bg-slate-200 text-slate-700': selectedDriver === 'null'
                                      }"
                                      x-text="selectedDriver === 'rembg' ? '100% Free / Self-Hosted' : (selectedDriver === 'replicate' ? 'Low Cost API' : (selectedDriver === 'cloudflare' ? 'Free Tier API' : (selectedDriver === 'openai' ? 'Official OpenAI API' : 'Testing')))">
                                </span>
                            </div>
                            <select name="AI_REMBG_DRIVER" x-model="selectedDriver" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-medium text-slate-800 focus:border-orange-500 focus:outline-none">
                                <option value="rembg">Dedicated rembg (U2-Net) VPS Microservice (Free - Self-Hosted)</option>
                                <option value="openai">OpenAI Official Image API (DALL-E / GPT-Image Transparent)</option>
                                <option value="replicate">Replicate Cloud API (Low-Cost Pay-As-You-Go ~ $0.002/img)</option>
                                <option value="cloudflare">Cloudflare Workers AI (Free Tier 10k Neurons/Day)</option>
                                <option value="null">Mock / Null Driver (Testing Only)</option>
                            </select>
                            <p class="text-3xs text-slate-500">Choose between OpenAI, your own VPS microservice, low-cost Replicate, or Cloudflare Workers AI.</p>
                        </div>
                    </div>

                    <!-- Driver-Specific Configuration Cards -->

                    <!-- 1. REMBG / Self-Hosted VPS -->
                    <!-- 1. REMBG / Self-Hosted VPS -->
                    <div x-show="selectedDriver === 'rembg'" class="space-y-4 p-5 rounded-2xl border border-emerald-100 bg-emerald-50/30">
                        <div class="flex items-center gap-2 text-xs font-bold text-emerald-900 pb-2 border-b border-emerald-100">
                            <i class="fas fa-server text-emerald-600"></i>
                            <span>JoypurHost VPS rembg Microservice Settings</span>
                            <span class="ml-auto text-3xs bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full font-bold">OpenAI-Compatible Microservice Supported</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-800 mb-1">API Architecture Protocol</label>
                                <select id="ai_api_mode_input" name="AI_REMBG_API_MODE" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-medium text-slate-800 focus:border-emerald-500 focus:outline-none">
                                    <option value="openai_compatible" {{ ($envValues['AI_REMBG_API_MODE'] ?? 'openai_compatible') === 'openai_compatible' ? 'selected' : '' }}>OpenAI-Compatible API (/v1/images/edits Specification)</option>
                                    <option value="legacy" {{ ($envValues['AI_REMBG_API_MODE'] ?? 'openai_compatible') === 'legacy' ? 'selected' : '' }}>Legacy rembg Standalone (/api/remove Specification)</option>
                                </select>
                                <p class="text-3xs text-slate-500 mt-1">Select OpenAI-compatible standard protocol for FastAPI/LiteLLM/rembg microservices.</p>
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-bold text-slate-800">Model Name / Identifier</label>
                                    <button type="button" @click="autoDetectModels()" :disabled="detectingModels"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-[10px] font-bold transition disabled:opacity-50 cursor-pointer shadow-2xs">
                                        <i class="fas fa-wand-magic-sparkles text-[9px]" :class="detectingModels ? 'animate-spin' : ''"></i>
                                        <span x-text="detectingModels ? 'Detecting...' : 'Auto-Detect'"></span>
                                    </button>
                                </div>
                                <input type="text" id="ai_model_input" name="AI_REMBG_MODEL"
                                       value="{{ $envValues['AI_REMBG_MODEL'] ?? 'rembg' }}"
                                       placeholder="rembg, u2net, or briaai/birefnet"
                                       class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-mono text-slate-800 focus:border-emerald-500 focus:outline-none">
                                <p class="text-3xs text-slate-500 mt-1">Model passed in request body (<code class="font-mono text-emerald-800">rembg</code>, <code class="font-mono text-emerald-800">u2net</code>, or custom).</p>

                                <!-- Auto-Detect Results Pill Bar -->
                                <template x-if="detectStatus !== null">
                                    <div class="mt-2 text-3xs font-medium" :class="detectStatus ? 'text-emerald-700' : 'text-rose-600'">
                                        <span x-text="detectMessage"></span>
                                    </div>
                                </template>
                                <template x-if="detectedModels.length > 0">
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <span class="text-3xs text-slate-400 font-bold uppercase tracking-wider">Detected:</span>
                                        <template x-for="m in detectedModels" :key="m">
                                            <button type="button" @click="selectModel(m)"
                                                    class="px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 font-mono text-[11px] font-semibold transition cursor-pointer"
                                                    x-text="m">
                                            </button>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-800 mb-1">AI Base Endpoint URL (VPS API)</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-network-wired"></i>
                                    </span>
                                    <input type="text" id="ai_endpoint_input" name="AI_REMBG_ENDPOINT"
                                           value="{{ $envValues['AI_REMBG_ENDPOINT'] ?? 'http://127.0.0.1:7000/v1' }}"
                                           placeholder="http://YOUR_VPS_IP:7000/v1"
                                           class="w-full pl-9 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-mono text-slate-800 focus:border-emerald-500 focus:outline-none">
                                </div>
                                <p class="text-3xs text-slate-500 mt-1">E.g., <code class="bg-emerald-100/80 px-1 py-0.5 rounded text-emerald-900 font-mono">http://vps:7000/v1</code> (auto resolves <code class="font-mono">/images/edits</code> and <code class="font-mono">/models</code>).</p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-800 mb-1">Secret API Token (Bearer / X-API-Key)</label>
                                <div class="relative" x-data="{ showKey: false }">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-key"></i>
                                    </span>
                                    <input :type="showKey ? 'text' : 'password'" id="ai_api_key_input" name="AI_REMBG_API_KEY"
                                           value="{{ $envValues['AI_REMBG_API_KEY'] ?? '' }}"
                                           placeholder="Bearer token or secret API key"
                                           class="w-full pl-9 pr-9 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-mono text-slate-800 focus:border-emerald-500 focus:outline-none">
                                    <button type="button" @click="showKey = !showKey" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 text-xs cursor-pointer">
                                        <i class="fas" :class="showKey ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </div>
                                <p class="text-3xs text-slate-500 mt-1">Bearer or X-API-Key token configured in your VPS proxy service.</p>
                            </div>
                        </div>
                    </div>

                    <!-- 2. REPLICATE CLOUD API -->
                    <div x-show="selectedDriver === 'replicate'" x-cloak class="space-y-4 p-5 rounded-2xl border border-sky-100 bg-sky-50/30">
                        <div class="flex items-center gap-2 text-xs font-bold text-sky-900 pb-2 border-b border-sky-100">
                            <i class="fas fa-cloud text-sky-600"></i>
                            <span>Replicate Cloud API Settings</span>
                            <span class="ml-auto text-3xs bg-sky-100 text-sky-800 px-2 py-0.5 rounded-full font-bold">Pay As You Go (~$0.0015 - $0.002 / Image)</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-800 mb-1">Replicate API Token (Bearer Token)</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-key"></i>
                                    </span>
                                    <input type="password" id="replicate_api_token_input" name="REPLICATE_API_TOKEN"
                                           value="{{ $envValues['REPLICATE_API_TOKEN'] ?? '' }}"
                                           placeholder="r8_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
                                           class="w-full pl-9 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-mono text-slate-800 focus:border-sky-500 focus:outline-none">
                                </div>
                                <p class="text-3xs text-slate-500 mt-1">Get your token from <a href="https://replicate.com/account/api-tokens" target="_blank" class="text-sky-600 hover:underline">replicate.com/account/api-tokens</a>.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-800 mb-1">Replicate Model Name</label>
                                <input type="text" id="replicate_model_input" name="REPLICATE_REMBG_MODEL"
                                       value="{{ $envValues['REPLICATE_REMBG_MODEL'] ?? 'lucataco/remove-bg' }}"
                                       placeholder="lucataco/remove-bg"
                                       class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-mono text-slate-800 focus:border-sky-500 focus:outline-none">
                                <p class="text-3xs text-slate-500 mt-1">Default: <code class="font-mono text-sky-800">lucataco/remove-bg</code> or <code class="font-mono text-sky-800">cjwbw/rembg</code>.</p>
                            </div>
                        </div>
                    </div>

                    <!-- 3. CLOUDFLARE WORKERS AI -->
                    <div x-show="selectedDriver === 'cloudflare'" x-cloak class="space-y-4 p-5 rounded-2xl border border-orange-100 bg-orange-50/30">
                        <div class="flex items-center gap-2 text-xs font-bold text-orange-900 pb-2 border-b border-orange-100">
                            <i class="fab fa-cloudflare text-orange-600"></i>
                            <span>Cloudflare Workers AI Settings</span>
                            <span class="ml-auto text-3xs bg-orange-100 text-orange-800 px-2 py-0.5 rounded-full font-bold">Free 10,000 Neurons / Day</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-800 mb-1">Cloudflare Account ID</label>
                                <input type="text" id="cloudflare_account_id_input" name="CLOUDFLARE_ACCOUNT_ID"
                                       value="{{ $envValues['CLOUDFLARE_ACCOUNT_ID'] ?? '' }}"
                                       placeholder="Your 32-character Account ID"
                                       class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-mono text-slate-800 focus:border-orange-500 focus:outline-none">
                                <p class="text-3xs text-slate-500 mt-1">Found in Cloudflare Dashboard URL or Overview page.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-800 mb-1">Cloudflare Workers AI API Token</label>
                                <input type="password" id="cloudflare_api_token_input" name="CLOUDFLARE_AI_TOKEN"
                                       value="{{ $envValues['CLOUDFLARE_AI_TOKEN'] ?? '' }}"
                                       placeholder="Bearer API Token with Workers AI read/edit permission"
                                       class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-mono text-slate-800 focus:border-orange-500 focus:outline-none">
                                <p class="text-3xs text-slate-500 mt-1">Created under Cloudflare > My Profile > API Tokens.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-800 mb-1">AI Model Name</label>
                                <input type="text" id="cloudflare_model_input" name="CLOUDFLARE_AI_MODEL"
                                       value="{{ $envValues['CLOUDFLARE_AI_MODEL'] ?? '@cf/briaai/birefnet' }}"
                                       placeholder="@cf/briaai/birefnet"
                                       class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-mono text-slate-800 focus:border-orange-500 focus:outline-none">
                                <p class="text-3xs text-slate-500 mt-1">Recommended: <code class="font-mono text-orange-800">@cf/briaai/birefnet</code>.</p>
                            </div>
                        </div>
                    </div>

                    <!-- 4. OPENAI CLOUD IMAGE API -->
                    <div x-show="selectedDriver === 'openai'" x-cloak class="space-y-4 p-5 rounded-2xl border border-purple-100 bg-purple-50/30">
                        <div class="flex items-center gap-2 text-xs font-bold text-purple-900 pb-2 border-b border-purple-100">
                            <i class="fas fa-sparkles text-purple-600"></i>
                            <span>OpenAI Image API Settings</span>
                            <span class="ml-auto text-3xs bg-purple-100 text-purple-800 px-2 py-0.5 rounded-full font-bold">GPT-Image Transparent / DALL-E</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-800 mb-1">OpenAI API Key (Secret Key)</label>
                                <div class="relative" x-data="{ showKey: false }">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="fas fa-key"></i>
                                    </span>
                                    <input :type="showKey ? 'text' : 'password'" id="openai_api_key_input" name="OPENAI_API_KEY"
                                           value="{{ $envValues['OPENAI_API_KEY'] ?? '' }}"
                                           placeholder="sk-proj-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
                                           class="w-full pl-9 pr-9 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-mono text-slate-800 focus:border-purple-500 focus:outline-none">
                                    <button type="button" @click="showKey = !showKey" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 text-xs cursor-pointer">
                                        <i class="fas" :class="showKey ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </div>
                                <p class="text-3xs text-slate-500 mt-1">Get your secret key from <a href="https://platform.openai.com/api-keys" target="_blank" class="text-purple-600 hover:underline">platform.openai.com/api-keys</a>.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-800 mb-1">OpenAI Image Model</label>
                                <input type="text" id="openai_model_input" name="OPENAI_REMBG_MODEL"
                                       value="{{ $envValues['OPENAI_REMBG_MODEL'] ?? 'gpt-image-2.5-sunburst' }}"
                                       placeholder="gpt-image-2.5-sunburst"
                                       class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-mono text-slate-800 focus:border-purple-500 focus:outline-none">
                                <p class="text-3xs text-slate-500 mt-1">Recommended: <code class="font-mono text-purple-800">gpt-image-2.5-sunburst</code> or <code class="font-mono text-purple-800">gpt-image-2.5-flare</code>.</p>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-800 mb-1">Background Removal Instruction Prompt</label>
                            <input type="text" id="openai_prompt_input" name="OPENAI_REMBG_PROMPT"
                                   value="{{ $envValues['OPENAI_REMBG_PROMPT'] ?? 'Remove the background completely and isolate the subject on a pure transparent background.' }}"
                                   placeholder="Remove the background completely and isolate the subject on a pure transparent background."
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-medium text-slate-800 focus:border-purple-500 focus:outline-none">
                            <p class="text-3xs text-slate-500 mt-1">System prompt passed to OpenAI's <code class="font-mono text-purple-800">/v1/images/edits</code> with <code class="font-mono text-purple-800">background='transparent'</code>.</p>
                        </div>
                    </div>

                    <!-- 5. NULL / MOCK DRIVER -->
                    <div x-show="selectedDriver === 'null'" x-cloak class="p-4 rounded-xl border border-slate-200 bg-slate-50 text-slate-600 text-xs">
                        <i class="fas fa-info-circle text-slate-400 mr-1"></i>
                        Mock / Null Driver returns original image bytes directly without contacting any remote AI servers. Suitable for offline test environments.
                    </div>

                    <!-- Universal Settings: Request Timeout -->
                    <div class="max-w-xs">
                        <label class="block text-xs font-bold text-slate-800 mb-1">Request Timeout (Seconds)</label>
                        <input type="number" name="AI_REMBG_TIMEOUT" min="1" max="120"
                               value="{{ $envValues['AI_REMBG_TIMEOUT'] ?? '15' }}"
                               class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-mono text-slate-800 focus:border-orange-500 focus:outline-none">
                        <p class="text-3xs text-slate-500 mt-1">Recommended: 15-25 seconds for cloud / VPS models.</p>
                    </div>

                    <!-- Actions Row -->
                    <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <button type="button" @click="testAiEndpoint()" :disabled="testLoading"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition disabled:opacity-50 cursor-pointer">
                            <i class="fas fa-plug text-orange-500" :class="testLoading ? 'animate-spin' : ''"></i>
                            <span x-text="testLoading ? 'Testing Driver Connection...' : 'Test Connection (Live Ping)'"></span>
                        </button>

                        <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                            <i class="fas fa-save"></i>
                            <span>Save AI Settings</span>
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>
@endsection
