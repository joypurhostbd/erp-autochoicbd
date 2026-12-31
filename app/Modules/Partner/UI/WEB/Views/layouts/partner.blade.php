<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Partner Portal') - {{ $branding->brandName ?? config('app.name', 'MaccPro ERP') }}</title>
    
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/tailwind.min.css') : asset('css/tailwind.min.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        :root {
            --partner-primary: {{ $branding->primaryColor ?? '#2563eb' }};
            --partner-secondary: {{ $branding->secondaryColor ?? '#1e40af' }};
        }
        .bg-partner-primary { background-color: var(--partner-primary); }
        .text-partner-primary { color: var(--partner-primary); }
        .border-partner-primary { border-color: var(--partner-primary); }
        .hover\:bg-partner-primary:hover { background-color: var(--partner-primary); }
    </style>
</head>
<body class="h-full font-sans text-slate-800 antialiased flex flex-col bg-slate-50">
    <!-- Top Navigation Bar -->
    <header class="bg-slate-900 text-white border-b border-slate-800 sticky top-0 z-40 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand / Logo -->
                <div class="flex items-center gap-6">
                    <a href="{{ route('partner.dashboard') }}" class="flex items-center gap-3">
                        @if(!empty($branding->logoUrl))
                            <img src="{{ $branding->logoUrl }}" alt="{{ $branding->brandName }}" class="h-9 w-auto max-w-[140px] object-contain rounded-lg">
                        @else
                            <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white font-black text-base shadow-xs" style="background-color: var(--partner-primary)">
                                <i class="fas fa-handshake"></i>
                            </div>
                        @endif
                        <div>
                            <span class="font-bold text-base tracking-tight text-white block leading-tight">{{ $branding->brandName ?? $partner->name ?? 'Partner Hub' }}</span>
                            <span class="text-[10px] text-slate-400 font-semibold uppercase tracking-widest block">Reseller Portal</span>
                        </div>
                    </a>

                    <!-- Navigation Links -->
                    <nav class="hidden md:flex items-center space-x-1 pl-4 border-l border-slate-800 text-xs font-semibold">
                        <a href="{{ route('partner.dashboard') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('partner.dashboard') ? 'bg-slate-800 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-chart-pie mr-1.5 text-blue-400"></i> Dashboard
                        </a>
                        <a href="{{ route('partner.analytics') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('partner.analytics') ? 'bg-slate-800 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-chart-line mr-1.5 text-indigo-400"></i> Fleet Analytics
                        </a>
                        <a href="{{ route('partner.tenants.index') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('partner.tenants.*') ? 'bg-slate-800 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-store mr-1.5 text-emerald-400"></i> Customer Stores
                        </a>
                        <a href="{{ route('partner.packages.index') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('partner.packages.*') ? 'bg-slate-800 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-box-open mr-1.5 text-purple-400"></i> Packages
                        </a>
                        <a href="{{ route('partner.wallet.index') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('partner.wallet.*') ? 'bg-slate-800 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-wallet mr-1.5 text-amber-400"></i> Wallet &amp; Billing
                        </a>
                        <a href="{{ route('partner.branding.index') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('partner.branding.*') ? 'bg-slate-800 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-palette mr-1.5 text-pink-400"></i> Branding &amp; Domains
                        </a>
                        <a href="{{ route('partner.staff.index') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('partner.staff.*') ? 'bg-slate-800 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-users-gear mr-1.5 text-cyan-400"></i> Staff
                        </a>
                    </nav>
                </div>

                <!-- Right Side Actions & User Menu -->
                <div class="flex items-center gap-3">
                    @if(Auth::guard('partner')->check())
                        <div class="hidden sm:block text-right">
                            <div class="text-xs font-bold text-white">{{ Auth::guard('partner')->user()->name }}</div>
                            <div class="text-[11px] text-slate-400 font-mono capitalize">{{ str_replace('_', ' ', Auth::guard('partner')->user()->role->value) }}</div>
                        </div>

                        <form method="POST" action="{{ route('partner.logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-700 bg-slate-800 hover:bg-slate-700 text-slate-200 transition-colors" title="Sign out of Partner Portal">
                                <i class="fas fa-arrow-right-from-bracket mr-1.5"></i> Logout
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if(session('success'))
            <div id="alert-success" class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-xl shadow-2xs flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <i class="fas fa-check-circle text-emerald-600 text-lg shrink-0"></i>
                    <p class="text-xs sm:text-sm font-medium">{{ session('success') }}</p>
                </div>
                <button type="button" onclick="document.getElementById('alert-success').remove()" class="text-emerald-600 hover:text-emerald-800 p-1 rounded-lg hover:bg-emerald-100 transition-colors">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div id="alert-error" class="mb-5 bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 rounded-xl shadow-2xs flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <i class="fas fa-exclamation-circle text-rose-600 text-lg shrink-0"></i>
                    <p class="text-xs sm:text-sm font-medium">{{ session('error') }}</p>
                </div>
                <button type="button" onclick="document.getElementById('alert-error').remove()" class="text-rose-600 hover:text-rose-800 p-1 rounded-lg hover:bg-rose-100 transition-colors">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5 bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 rounded-xl shadow-2xs">
                <div class="flex items-center gap-2 mb-1">
                    <i class="fas fa-exclamation-triangle text-rose-600 shrink-0"></i>
                    <span class="text-xs font-bold uppercase tracking-wider">Please correct the following errors:</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-0.5 text-rose-700 ml-4">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-4 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <p>{{ $branding->copyrightText ?? ('© ' . date('Y') . ' ' . ($branding->brandName ?? config('app.name', 'MaccPro ERP')) . '. All rights reserved.') }}</p>
            <div class="flex items-center gap-4">
                @if(!empty($branding->supportEmail))
                    <a href="mailto:{{ $branding->supportEmail }}" class="hover:underline"><i class="fas fa-envelope mr-1"></i> {{ $branding->supportEmail }}</a>
                @endif
                @if(!empty($branding->supportPhone))
                    <a href="tel:{{ $branding->supportPhone }}" class="hover:underline"><i class="fas fa-phone mr-1"></i> {{ $branding->supportPhone }}</a>
                @endif
            </div>
        </div>
    </footer>
</body>
</html>
