<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if(config('app.super_admin_favicon_path') && \Illuminate\Support\Facades\Storage::disk('public')->exists(config('app.super_admin_favicon_path')))
        <link rel="icon" type="image/png" href="{{ route('branding.asset', ['path' => config('app.super_admin_favicon_path')]) }}">
    @endif
    <!-- Cache Control: Browser cache expires after 10 minutes -->
    <meta http-equiv="Cache-Control" content="max-age=600, must-revalidate, public">
    <meta http-equiv="Pragma" content="public">
    <meta http-equiv="Expires" content="{{ gmdate('D, d M Y H:i:s', time() + 600) }} GMT">
    <title>@yield('title', 'Super Admin') - {{ config('app.name', 'MAccPro ERP') }}</title>
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/tailwind.min.css') : asset('css/tailwind.min.css') }}">
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/app-fallback.css') : asset('css/app-fallback.css') }}">
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/custom.css') : asset('css/custom.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <script>
        if (typeof console !== 'undefined' && console.warn) {
            const originalWarn = console.warn;
            console.warn = function(...args) {
                if (args[0] && typeof args[0] === 'string' && args[0].includes('cdn.tailwindcss.com')) {
                    return;
                }
                originalWarn.apply(console, args);
            };
        }
        
        if (typeof tailwind !== 'undefined') {
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            main: '#F5F7FA',
                            surface: '#FFFFFF',
                            'surface-soft': '#F8FAFC',
                            border: '#E6EAF0',
                            strong: '#111827',
                            primary: '#172033',
                            secondary: '#475467',
                            muted: '#667085',
                            brand: {
                                DEFAULT: '#F97316',
                                hover: '#EA580C',
                                soft: '#FFF7ED',
                                tint: '#FFEDD5',
                            },
                            navy: '#0F172A',
                            slate: '#334155',
                            success: { DEFAULT: '#10B981', soft: '#ECFDF5' },
                            warning: { DEFAULT: '#F59E0B', soft: '#FFFBEB' },
                            danger: { DEFAULT: '#EF4444', soft: '#FEF2F2' },
                            info: { DEFAULT: '#3B82F6', soft: '#EFF6FF' },
                            accent: { DEFAULT: '#8B5CF6', soft: '#F5F3FF' },
                            cyan: { DEFAULT: '#06B6D4', soft: '#ECFEFF' },
                        },
                        fontFamily: {
                            sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                        },
                        boxShadow: {
                            'soft': '0 1px 3px 0 rgba(16, 24, 40, 0.04)',
                            'soft-md': '0 4px 12px -2px rgba(16, 24, 40, 0.06)',
                        }
                    }
                }
            };
        }
    </script>
    <style>
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        .smooth-transition { transition: all 0.15s cubic-bezier(0.4, 0, 0.2, 1); }
        [x-cloak] { display: none !important; }
        @media (min-width: 1024px) {
            #super-admin-sidebar {
                display: flex !important;
            }
        }
    </style>
    @stack('head')
</head>
<body class="bg-[#F5F7FA] text-[#172033] antialiased selection:bg-orange-500 selection:text-white min-h-screen" x-data="{ mobileMenuOpen: false }">
    <!-- Mobile Sidebar Drawer -->
    <div x-show="mobileMenuOpen" 
         x-cloak 
         class="relative z-50 lg:hidden" 
         role="dialog" 
         aria-modal="true">
        <div x-show="mobileMenuOpen" 
             x-transition:enter="transition-opacity ease-linear duration-200" 
             x-transition:enter-start="opacity-0" 
             x-transition:enter-end="opacity-100" 
             x-transition:leave="transition-opacity ease-linear duration-200" 
             x-transition:leave-start="opacity-100" 
             x-transition:leave-end="opacity-0" 
             @click="mobileMenuOpen = false" 
             class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs"></div>

        <div class="fixed inset-0 flex">
            <div x-show="mobileMenuOpen" 
                 x-transition:enter="transition ease-in-out duration-200 transform" 
                 x-transition:enter-start="-translate-x-full" 
                 x-transition:enter-end="translate-x-0" 
                 x-transition:leave="transition ease-in-out duration-200 transform" 
                 x-transition:leave-start="translate-x-0" 
                 x-transition:leave-end="-translate-x-full" 
                 class="relative mr-16 flex w-full max-w-xs flex-1">
                
                <div class="absolute left-full top-0 flex w-16 justify-center pt-5">
                    <button type="button" @click="mobileMenuOpen = false" class="-m-2.5 p-2.5 text-white hover:text-orange-400 transition">
                        <span class="sr-only">Close sidebar</span>
                        <i class="fas fa-times text-lg"></i>
                    </button>
                </div>

                <div class="flex grow flex-col gap-y-4 overflow-y-auto bg-[#0F172A] px-4 pb-4">
                    <div class="flex h-16 shrink-0 items-center border-b border-slate-800">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 bg-orange-500 rounded-lg flex items-center justify-center text-white shrink-0 shadow-sm">
                                <i class="fas fa-cubes text-sm"></i>
                            </div>
                            <div>
                                <h1 class="text-white font-bold text-sm tracking-tight leading-none">{{ config('app.name', 'MAccPro ERP') }}</h1>
                                <p class="text-orange-400 text-[10px] font-semibold tracking-wider uppercase mt-1">Enterprise Platform</p>
                            </div>
                        </div>
                    </div>

                    <nav class="flex flex-1 flex-col space-y-1">
                        <div class="px-2 pt-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Core</div>
                        <a href="{{ route('super-admin.dashboard') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.dashboard') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-chart-pie w-4 text-center"></i>
                            <span>Dashboard</span>
                        </a>
                        <a href="{{ route('super-admin.system-monitoring.index') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.system-monitoring*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-heartbeat w-4 text-center"></i>
                            <span>System Health</span>
                        </a>

                        <div class="px-2 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Tenancy</div>
                        <a href="{{ route('super-admin.tenants') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.tenants') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-building w-4 text-center"></i>
                            <span>Tenants</span>
                        </a>
                        <a href="{{ route('super-admin.tenant-owners') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.tenant-owners*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-users-cog w-4 text-center"></i>
                            <span>Tenant Owners</span>
                        </a>
                        <a href="{{ route('super-admin.tenants.create') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.tenants.create') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-plus-circle w-4 text-center"></i>
                            <span>Create Tenant</span>
                        </a>
                        <a href="{{ route('super-admin.plans.index') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.plans*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-tags w-4 text-center"></i>
                            <span>Subscription Plans</span>
                        </a>
                        <a href="{{ route('super-admin.modules.index') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.modules*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-puzzle-piece w-4 text-center"></i>
                            <span>App Modules</span>
                        </a>

                        <div class="px-2 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Partners &amp; Resellers</div>
                        <a href="{{ route('superadmin.partners.index') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('superadmin.partners.index') || request()->routeIs('superadmin.partners.create') || request()->routeIs('superadmin.partners.show') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-handshake w-4 text-center text-orange-400"></i>
                            <span>Reseller Partners</span>
                        </a>
                        <a href="{{ route('superadmin.partner-tiers.index') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('superadmin.partner-tiers*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-layer-group w-4 text-center text-purple-400"></i>
                            <span>Commercial Tiers</span>
                        </a>
                        <a href="{{ route('superadmin.partners.support-sessions') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('superadmin.partners.support-sessions*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-headset w-4 text-center text-amber-400"></i>
                            <span>Support Audit</span>
                        </a>

                        <div class="px-2 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Finance &amp; Services</div>
                        <a href="{{ route('super-admin.invoices.index') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.invoices*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-file-invoice-dollar w-4 text-center"></i>
                            <span>Billing & Invoices</span>
                        </a>
                        <a href="{{ route('super-admin.sms-packages.index') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.sms-packages*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-comment-sms w-4 text-center text-emerald-400"></i>
                            <span>SMS Reseller &amp; Wallets</span>
                        </a>
                        <a href="{{ route('super-admin.image-packages.index') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.image-packages*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-wand-magic-sparkles w-4 text-center text-violet-400"></i>
                            <span>AI Image Optimizer &amp; Wallets</span>
                        </a>
                        <a href="{{ route('client.dashboard') }}" target="_blank"
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold text-slate-300 hover:text-white hover:bg-slate-800/60">
                            <i class="fas fa-arrow-up-right-from-square w-4 text-center text-amber-400"></i>
                            <span>Client Portal Hub</span>
                        </a>

                        <div class="px-2 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">System</div>
                        <a href="{{ route('super-admin.settings') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.settings*') && !request()->routeIs('super-admin.settings.system-branding*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-cog w-4 text-center"></i>
                            <span>Global Settings</span>
                        </a>
                        <a href="{{ route('super-admin.settings.system-branding') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.settings.system-branding*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-palette w-4 text-center"></i>
                            <span>Branding</span>
                        </a>
                        <a href="{{ route('super-admin.backups.index') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.backups*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-cloud-arrow-up w-4 text-center"></i>
                            <span>Backups &amp; Recovery</span>
                        </a>
                        <a href="{{ route('super-admin.documentation.index') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.documentation*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-book-open w-4 text-center"></i>
                            <span>Documentation</span>
                        </a>
                        <a href="{{ route('super-admin.support-requests.index') }}" 
                           class="flex items-center space-x-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('super-admin.support-requests*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            <i class="fas fa-headset w-4 text-center"></i>
                            <span>Support Requests</span>
                        </a>
                    </nav>

                    @auth
                    <div class="border-t border-slate-800 pt-3 mt-auto">
                        <div class="flex items-center space-x-2.5 px-2 py-1.5">
                            <div class="w-7 h-7 bg-orange-500 rounded-md flex items-center justify-center text-white text-xs font-bold shrink-0">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-slate-200 truncate">{{ Auth::user()->name }}</p>
                                <p class="text-[10px] text-slate-400 truncate font-mono">{{ Auth::user()->email }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('super-admin.logout') }}" class="mt-2">
                            @csrf
                            <button type="submit" class="w-full flex items-center justify-center space-x-2 px-3 py-1.5 text-xs font-semibold text-slate-300 hover:text-white bg-slate-800/50 rounded-lg">
                                <i class="fas fa-sign-out-alt text-xs"></i>
                                <span>Sign Out</span>
                            </button>
                        </form>
                    </div>
                    @endauth
                </div>
            </div>
        </div>
    </div>

    <div class="flex min-h-screen">
        <!-- Soft Minimal Dark Sidebar -->
        <aside id="super-admin-sidebar" class="hidden lg:flex lg:flex-col lg:w-60 bg-[#0F172A] border-r border-slate-700/40 lg:sticky lg:top-0 lg:self-start lg:h-screen z-30">
            <!-- Brand -->
            <div class="flex items-center h-16 px-5 border-b border-slate-800/60">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-orange-500 rounded-lg flex items-center justify-center text-white shadow-sm shadow-orange-500/20 shrink-0">
                        @if(config('app.super_admin_logo_path') && \Illuminate\Support\Facades\Storage::disk('public')->exists(config('app.super_admin_logo_path')))
                            <img src="{{ route('branding.asset', ['path' => config('app.super_admin_logo_path')]) }}" alt="Logo" class="h-5 w-auto object-contain">
                        @else
                            <i class="fas fa-cubes text-sm"></i>
                        @endif
                    </div>
                    <div>
                        <h1 class="text-white font-bold text-sm tracking-tight leading-none">{{ config('app.name', 'MAccPro') }}</h1>
                        <p class="text-orange-400 text-[10px] font-semibold tracking-wider uppercase mt-1">Enterprise ERP</p>
                    </div>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
                <div class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Core</div>
                
                <a href="{{ route('super-admin.dashboard') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.dashboard') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-chart-pie w-4 text-center"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('super-admin.system-monitoring.index') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.system-monitoring*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-heartbeat w-4 text-center"></i>
                    <span>System Health</span>
                </a>

                <div class="px-3 pt-3.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Tenancy</div>
                
                <a href="{{ route('super-admin.tenants') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.tenants') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-building w-4 text-center"></i>
                    <span>Tenants</span>
                </a>
                
                <a href="{{ route('super-admin.tenant-owners') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.tenant-owners*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-users-cog w-4 text-center"></i>
                    <span>Tenant Owners</span>
                </a>
                
                <a href="{{ route('super-admin.tenants.create') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.tenants.create') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-plus-circle w-4 text-center"></i>
                    <span>Create Tenant</span>
                </a>
                
                <a href="{{ route('super-admin.plans.index') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.plans*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-tags w-4 text-center"></i>
                    <span>Subscription Plans</span>
                </a>
                
                <a href="{{ route('super-admin.modules.index') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.modules*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-puzzle-piece w-4 text-center"></i>
                    <span>App Modules</span>
                </a>

                <div class="px-3 pt-3.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Partners &amp; Resellers</div>
                
                <a href="{{ route('superadmin.partners.index') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('superadmin.partners.index') || request()->routeIs('superadmin.partners.create') || request()->routeIs('superadmin.partners.show') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-handshake w-4 text-center text-orange-400"></i>
                    <span>Reseller Partners</span>
                </a>

                <a href="{{ route('superadmin.partner-tiers.index') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('superadmin.partner-tiers*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-layer-group w-4 text-center text-purple-400"></i>
                    <span>Commercial Tiers</span>
                </a>

                <a href="{{ route('superadmin.partners.support-sessions') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('superadmin.partners.support-sessions*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-headset w-4 text-center text-amber-400"></i>
                    <span>Support Audit</span>
                </a>

                <div class="px-3 pt-3.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Finance &amp; Services</div>
                
                <a href="{{ route('super-admin.invoices.index') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.invoices*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-file-invoice-dollar w-4 text-center"></i>
                    <span>Billing & Invoices</span>
                </a>

                <a href="{{ route('super-admin.sms-packages.index') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.sms-packages*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-comment-sms w-4 text-center text-emerald-400"></i>
                    <span>SMS Reseller &amp; Wallets</span>
                </a>

                <a href="{{ route('super-admin.image-packages.index') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.image-packages*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-wand-magic-sparkles w-4 text-center text-violet-400"></i>
                    <span>AI Image Optimizer &amp; Wallets</span>
                </a>

                <a href="{{ route('client.dashboard') }}" target="_blank"
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold text-slate-300 hover:text-white hover:bg-slate-800/50">
                    <i class="fas fa-arrow-up-right-from-square w-4 text-center text-amber-400"></i>
                    <span>Client Portal Hub</span>
                </a>

                <div class="px-3 pt-3.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">System</div>
                
                <a href="{{ route('super-admin.settings') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.settings*') && !request()->routeIs('super-admin.settings.system-branding*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-cog w-4 text-center"></i>
                    <span>Global Settings</span>
                </a>

                <a href="{{ route('super-admin.settings.system-branding') }}"
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.settings.system-branding*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-palette w-4 text-center"></i>
                    <span>Branding</span>
                </a>

                <a href="{{ route('super-admin.backups.index') }}" 
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.backups*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-cloud-arrow-up w-4 text-center"></i>
                    <span>Backups &amp; Recovery</span>
                </a>

                <a href="{{ route('super-admin.documentation.index') }}"
                   class="flex items-center space-x-3 px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.documentation*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <i class="fas fa-book-open w-4 text-center"></i>
                    <span>Documentation</span>
                </a>

                <a href="{{ route('super-admin.support-requests.index') }}"
                   class="flex items-center justify-between px-3 py-2 rounded-lg smooth-transition text-xs font-semibold {{ request()->routeIs('super-admin.support-requests*') ? 'bg-orange-500 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/50' }}">
                    <span class="flex items-center space-x-3">
                        <i class="fas fa-headset w-4 text-center"></i>
                        <span>Support Requests</span>
                    </span>
                    @if(($superAdminSupportOpenCount ?? 0) > 0)
                        <span class="inline-flex h-4 min-w-[18px] items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white">
                            {{ min(($superAdminSupportOpenCount ?? 0), 99) }}
                        </span>
                    @endif
                </a>
            </nav>

            <!-- Bottom User Profile -->
            @auth
            <div class="p-3 border-t border-slate-800/60 bg-[#0F172A]">
                <div class="flex items-center space-x-2.5 px-2.5 py-2 rounded-lg bg-slate-900/60">
                    <div class="w-7 h-7 bg-orange-500 rounded-md flex items-center justify-center text-white text-xs font-bold shrink-0">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-100 truncate">{{ Auth::user()->name }}</p>
                        <p class="text-[10px] text-slate-400 truncate font-mono">{{ Auth::user()->email }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('super-admin.logout') }}" class="mt-1.5">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center space-x-2 px-3 py-1 text-xs font-semibold text-slate-400 hover:text-white hover:bg-slate-800/60 rounded-md transition-colors">
                        <i class="fas fa-sign-out-alt text-[10px]"></i>
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
            @endauth
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Navigation Bar -->
            <header class="bg-white border-b border-[#E6EAF0] sticky top-0 z-20">
                <div class="flex items-center justify-between h-14 px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button type="button" 
                                @click="mobileMenuOpen = true" 
                                class="inline-flex lg:hidden items-center justify-center p-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100">
                            <i class="fas fa-bars text-base"></i>
                        </button>

                        @hasSection('doc_embedded')
                            <div>
                                <h2 class="text-sm font-bold text-[#111827]">Documentation</h2>
                                <p class="text-[11px] text-[#667085] hidden sm:block">Platform architecture & guides</p>
                            </div>
                        @else
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-[#111827] leading-tight">@yield('title', 'Super Admin')</h2>
                                <p class="text-[11px] text-[#667085] hidden sm:block">@yield('subtitle', 'Enterprise analytics, multi-tenant telemetry and platform operations')</p>
                            </div>
                        @endif
                    </div>
                    
                    <div class="flex items-center space-x-3">
                        <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#ECFDF3] text-[#027A48]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#10B981] animate-pulse"></span>
                            System Operational
                        </span>

                        <!-- Alerts / Notifications -->
                        <details class="relative group">
                            <summary class="relative inline-flex list-none cursor-pointer items-center justify-center w-8 h-8 rounded-lg bg-[#F6F8FB] hover:bg-[#EAECF0] text-[#475467] transition"
                                     title="Notifications & Communication">
                                <i class="fas fa-bell text-xs"></i>
                                @if(($superAdminNotificationBadgeCount ?? 0) > 0)
                                    <span class="absolute -top-1 -right-1 inline-flex h-3.5 min-w-[14px] items-center justify-center rounded-full bg-red-500 px-0.5 text-[8px] font-bold text-white ring-1 ring-white">
                                        {{ min(($superAdminNotificationBadgeCount ?? 0), 99) }}
                                    </span>
                                @endif
                            </summary>
                            <div class="absolute right-0 mt-2 w-96 rounded-xl border border-[#E9EEF5] bg-white shadow-soft-md z-50 overflow-hidden">
                                <div class="bg-[#0F172A] px-4 py-3 text-white">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <i class="fas fa-bell text-orange-400 text-xs"></i>
                                            <div>
                                                <p class="text-xs font-bold text-white">Platform Notifications</p>
                                                <p class="text-[10px] text-slate-400">{{ $superAdminNotificationBadgeCount ?? 0 }} items needing review</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="max-h-[360px] overflow-y-auto divide-y divide-[#E9EEF5] text-xs">
                                    <div class="p-3">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <h4 class="font-bold text-[#111827] text-xs">Subscription Expiry Alerts</h4>
                                            <span class="text-[10px] font-bold text-[#B54708] bg-[#FFFAEB] rounded px-1.5 py-0.5">{{ $superAdminRenewalAlertCount ?? 0 }}</span>
                                        </div>
                                        @if(($superAdminRenewalPreview ?? collect())->isNotEmpty())
                                            <div class="space-y-1">
                                                @foreach(($superAdminRenewalPreview ?? collect()) as $item)
                                                    <div class="rounded-lg bg-[#FFFAEB]/60 p-2 text-[#475467]">
                                                        <p class="font-semibold text-[#172033] text-[11px] truncate">{{ $item['contact_email'] ?: $item['id'] }}</p>
                                                        <p class="text-[10px] text-[#667085]">Ends {{ $item['subscription_ends_at'] }} ({{ $item['days_left'] }} day(s) left)</p>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="text-[11px] text-[#98A2B3]">No expiry alerts.</p>
                                        @endif
                                    </div>
                                    <div class="p-3">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <h4 class="font-bold text-[#111827] text-xs">New Subscriptions</h4>
                                            <span class="text-[10px] font-bold text-[#175CD3] bg-[#EFF8FF] rounded px-1.5 py-0.5">{{ $superAdminNewSubscriptionAlertCount ?? 0 }}</span>
                                        </div>
                                        @if(($superAdminNewSubscriptionPreview ?? collect())->isNotEmpty())
                                            <div class="space-y-1">
                                                @foreach(($superAdminNewSubscriptionPreview ?? collect()) as $item)
                                                    <div class="rounded-lg bg-[#F6F8FB] p-2 text-[#475467]">
                                                        <p class="font-semibold text-[#172033] text-[11px] truncate">{{ $item['contact_email'] ?: $item['id'] }}</p>
                                                        <p class="text-[10px] text-[#667085]">Plan: {{ strtoupper($item['plan'] ?: '-') }} | {{ $item['created_at_human'] ?? '' }}</p>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="text-[11px] text-[#98A2B3]">No new subscription events.</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="border-t border-[#E9EEF5] bg-[#F6F8FB] px-3 py-2 flex items-center justify-between text-xs">
                                    <a href="{{ route('super-admin.settings.notifications-communication') }}" class="font-bold text-[#F97316] hover:text-[#EA580C]">
                                        All Notifications
                                    </a>
                                    <a href="{{ route('super-admin.support-requests.index') }}" class="font-bold text-[#344054] hover:text-[#172033]">
                                        Support Desk &rarr;
                                    </a>
                                </div>
                            </div>
                        </details>

                        <!-- Server Clock -->
                        <div class="hidden sm:flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-[#F6F8FB] text-xs font-mono font-semibold text-[#344054]">
                            <i class="far fa-clock text-[#F97316] text-[11px]"></i>
                            <span id="current-time"></span>
                        </div>

                        <!-- User Profile -->
                        @auth
                        <div class="flex items-center gap-2 pl-2">
                            <div class="w-7 h-7 rounded-md bg-[#0F172A] text-white font-bold flex items-center justify-center text-xs">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                            <div class="hidden xl:block text-left">
                                <p class="text-xs font-bold text-[#111827] leading-none">{{ Auth::user()->name }}</p>
                                <p class="text-[10px] text-[#667085] font-mono mt-0.5">Super Admin</p>
                            </div>
                        </div>
                        @endauth
                    </div>
                </div>
            </header>

            <!-- Main Body Wrapper -->
            <main class="flex-1 p-5 sm:p-6 lg:p-7 max-w-7xl w-full mx-auto">
                @if(session('success'))
                    <div class="mb-4 bg-[#ECFDF3] border border-[#A6F4C5] text-[#027A48] p-3 rounded-xl flex items-center text-xs font-medium">
                        <i class="fas fa-check-circle mr-2 text-sm text-[#10B981]"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-4 bg-[#FEF2F2] border border-[#FECA96] text-[#B42318] p-3 rounded-xl flex items-center text-xs font-medium">
                        <i class="fas fa-exclamation-circle mr-2 text-sm text-[#EF4444]"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 bg-[#FEF2F2] border border-[#FECA96] text-[#B42318] p-3 rounded-xl text-xs">
                        <p class="font-bold mb-1">Please fix the following:</p>
                        <ul class="list-disc list-inside space-y-0.5 text-[#912018]">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script>
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            const element = document.getElementById('current-time');
            if (element) element.textContent = timeString;
            
            const displayElement = document.getElementById('current-time-display');
            if (displayElement) displayElement.textContent = timeString;
        }
        updateTime();
        setInterval(updateTime, 1000);
    </script>
    @stack('scripts')
</body>
</html>
