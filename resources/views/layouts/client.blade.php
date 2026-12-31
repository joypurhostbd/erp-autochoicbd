<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Client Portal') - {{ config('app.name', 'MaccPro ERP') }}</title>
    
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/tailwind.min.css') : asset('css/tailwind.min.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <script>
        if (typeof tailwind !== 'undefined') {
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                        }
                    }
                }
            };
        }
    </script>
</head>
<body class="h-full font-sans text-slate-800 antialiased flex flex-col bg-slate-50">
    <!-- Top Navigation Bar -->
    <header class="bg-slate-900 text-white border-b border-slate-800 sticky top-0 z-40 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand / Logo -->
                <div class="flex items-center gap-6">
                    <a href="{{ route('client.dashboard') }}" class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-orange-600 flex items-center justify-center text-white font-black text-base shadow-xs">
                            <i class="fas fa-cubes"></i>
                        </div>
                        <div>
                            <span class="font-bold text-base tracking-tight text-white block leading-tight">{{ config('app.name', 'MaccPro ERP') }}</span>
                            <span class="text-[10px] text-slate-400 font-semibold uppercase tracking-widest block">Client Portal</span>
                        </div>
                    </a>

                    <!-- Navigation Links -->
                    <nav class="hidden md:flex items-center space-x-1 pl-4 border-l border-slate-800 text-xs font-semibold">
                        <a href="{{ route('client.dashboard') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('client.dashboard') ? 'bg-slate-800 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-gauge mr-1.5 text-amber-500"></i> Overview
                        </a>
                        <a href="{{ route('client.stores.index') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('client.stores.*') ? 'bg-slate-800 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-store mr-1.5 text-orange-400"></i> My Stores &amp; Outlets
                        </a>
                    </nav>
                </div>

                <!-- Right Side Actions & User Menu -->
                <div class="flex items-center gap-3">
                    @if(Auth::check() && method_exists(Auth::user(), 'isSuperAdmin') && Auth::user()->isSuperAdmin())
                        <a href="{{ route('super-admin.dashboard') }}" class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-500 hover:bg-amber-600 text-slate-950 transition-colors shadow-2xs">
                            <i class="fas fa-shield-halved mr-1.5"></i> Super Admin Panel
                        </a>
                    @endif

                    <!-- User dropdown -->
                    <div class="flex items-center gap-3 pl-3 border-l border-slate-800">
                        <div class="hidden sm:block text-right">
                            <div class="text-xs font-bold text-white">{{ Auth::user()->name ?? 'Tenant Owner' }}</div>
                            <div class="text-[11px] text-slate-400 font-mono truncate max-w-[160px]">{{ Auth::user()->email ?? '' }}</div>
                        </div>

                        <form method="POST" action="{{ route('client.logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-700 bg-slate-800 hover:bg-slate-700 text-slate-200 transition-colors" title="Sign out of Client Portal">
                                <i class="fas fa-arrow-right-from-bracket mr-1.5"></i> Logout
                            </button>
                        </form>
                    </div>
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

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-4 mt-auto text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>&copy; {{ date('Y') }} {{ config('app.name', 'MaccPro ERP') }}. Enterprise Cloud Platform.</span>
            <span class="font-medium text-slate-600">Powered by JoypurHost Infrastructure</span>
        </div>
    </footer>
</body>
</html>
