<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    @php
        $brandName = config('app.name', 'MaccPro ERP');
        $brandTagline = config('app.brand_tagline', 'Enterprise Multi-Tenant ERP & Intelligent POS Ecosystem');
        $supportEmail = config('app.super_admin_support_email', 'support@maccpro.com');
        $supportPhone = config('app.super_admin_support_phone', '+880 1700-000000');
        $logoPath = (string) config('app.super_admin_logo_path', '');
        $faviconPath = (string) config('app.super_admin_favicon_path', '');
        $logoUrl = $logoPath !== ''
            ? (str_starts_with($logoPath, 'branding/') ? route('branding.asset', ['path' => $logoPath]) : url('storage/' . $logoPath))
            : null;
        $faviconUrl = $faviconPath !== ''
            ? (str_starts_with($faviconPath, 'branding/') ? route('branding.asset', ['path' => $faviconPath]) : url('storage/' . $faviconPath))
            : null;
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $brandName }} — The Operating System for Enterprise Retail & Commerce</title>
    <meta name="description" content="Next-generation Enterprise Modular Monolith ERP with sub-100ms POS checkout, multi-warehouse inventory, double-entry accounting, and isolated PostgreSQL SaaS tenancy.">
    
    @if($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
        <link rel="shortcut icon" href="{{ $faviconUrl }}">
    @endif
    
    <!-- Google Fonts: Plus Jakarta Sans, Inter, & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons & Stylesheets -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/tailwind.min.css') : asset('css/tailwind.min.css') }}">
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/custom.css') : asset('css/custom.css') }}">

    <!-- Tailwind CSS Engine Configuration -->
    <script src="https://cdn.tailwindcss.com"></script>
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

        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        brand: {
                            50: '#fff7ed',
                            100: '#ffedd5',
                            200: '#fed7aa',
                            300: '#fdba74',
                            400: '#fb923c',
                            500: '#f97316',
                            600: '#ea580c',
                            700: '#c2410c',
                            800: '#9a3412',
                            900: '#7c2d12',
                            DEFAULT: '#f97316',
                        },
                        navy: {
                            50: '#f8fafc',
                            100: '#f1f5f9',
                            200: '#e2e8f0',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a',
                            950: '#020617',
                        }
                    },
                    boxShadow: {
                        'soft-xs': '0 1px 2px rgba(15, 23, 42, 0.04)',
                        'soft-sm': '0 2px 5px rgba(15, 23, 42, 0.06)',
                        'soft-md': '0 4px 14px rgba(15, 23, 42, 0.08)',
                        'soft-lg': '0 10px 28px -4px rgba(15, 23, 42, 0.09), 0 4px 8px -2px rgba(15, 23, 42, 0.04)',
                        'soft-xl': '0 20px 40px -6px rgba(15, 23, 42, 0.10), 0 10px 12px -5px rgba(15, 23, 42, 0.04)',
                    }
                }
            }
        }
    </script>
    
    <!-- Alpine.js Core -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .hero-glow {
            background: radial-gradient(50% 50% at 50% 0%, rgba(37, 99, 235, 0.07) 0%, rgba(248, 250, 252, 0) 100%);
        }

        .card-enterprise {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-enterprise:hover {
            border-color: #cbd5e1;
            box-shadow: 0 12px 28px -4px rgba(15, 23, 42, 0.08);
            transform: translateY(-2px);
        }

        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased overflow-x-hidden selection:bg-brand-500 selection:text-white"
      x-data="{
          mobileMenuOpen: false,
          activeDemoTab: 'pos',
          activeWorkflowStep: 1,
          billingAnnual: false,
          openFaq: null,
          roiOutlets: 3,
          roiDailyOrders: 150,
          showBackToTop: false
      }"
      @scroll.window="showBackToTop = (window.pageYOffset > 500)">

    <!-- Top Announcement Strip (Enterprise Uptime & Multi-Tenancy Status) -->
    <div class="bg-slate-900 text-slate-200 border-b border-slate-800 text-xs py-2 px-4">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-center sm:text-left">
            <div class="flex items-center justify-center sm:justify-start gap-2.5">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse mr-1.5"></span> 99.99% SLA
                </span>
                <span class="text-slate-300 font-medium hidden sm:inline">Modular Monolith 2.0 • Dedicated PostgreSQL Tenancy • Sub-100ms POS Engine</span>
                <span class="text-slate-300 font-medium sm:hidden">Enterprise Multi-Tenant Cloud ERP</span>
            </div>
            <div class="flex items-center justify-center gap-4 text-slate-300 text-[11px] font-medium">
                @if(!empty($supportPhone))
                    <a href="tel:{{ $supportPhone }}" class="hover:text-white transition-colors flex items-center gap-1.5">
                        <i class="fas fa-phone-alt text-brand-400 text-xs"></i>
                        <span>{{ $supportPhone }}</span>
                    </a>
                @endif
                <span class="text-slate-700 hidden sm:inline">|</span>
                <a href="{{ route('super-admin.login') }}" class="text-slate-300 hover:text-brand-300 transition-colors flex items-center gap-1.5">
                    <i class="fas fa-user-shield text-brand-400 text-xs"></i>
                    <span>Super Admin Console</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Header & Navigation Bar (Modern Glassmorphic Sticky Header) -->
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/90 shadow-xs transition-all">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20 gap-4">
                <!-- Brand Logo & Monogram -->
                <a href="{{ url('/') }}" class="flex items-center gap-3 shrink-0 group">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="MaccPro ERP" class="h-9 w-auto object-contain transition-transform group-hover:scale-105">
                    @else
                        <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center text-white shadow-md shadow-slate-900/10 group-hover:shadow-slate-900/20 transition-all">
                            <i class="fas fa-layer-group text-base text-brand-400"></i>
                        </div>
                    @endif
                    <div class="flex items-center gap-2">
                        <span class="text-lg font-black tracking-tight text-slate-900 whitespace-nowrap">MaccPro ERP</span>
                        <span class="text-[9px] uppercase font-bold tracking-wider px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 whitespace-nowrap">
                            Suite
                        </span>
                    </div>
                </a>

                <!-- Desktop Nav Links -->
                <nav class="hidden lg:flex items-center gap-5 xl:gap-7 text-sm font-semibold text-slate-700">
                    <a href="#interactive-demo" class="hover:text-blue-600 transition-colors whitespace-nowrap py-1">Live Demo</a>
                    <a href="#workflow" class="hover:text-blue-600 transition-colors whitespace-nowrap py-1">Workflow</a>
                    <a href="#modules" class="hover:text-blue-600 transition-colors whitespace-nowrap py-1">Modules</a>
                    <a href="#industries" class="hover:text-blue-600 transition-colors whitespace-nowrap py-1">Industries</a>
                    <a href="#comparison" class="hover:text-blue-600 transition-colors whitespace-nowrap py-1">Why Us</a>
                    <a href="#roi-calculator" class="hover:text-blue-600 transition-colors whitespace-nowrap py-1">ROI</a>
                    <a href="#pricing" class="hover:text-blue-600 transition-colors whitespace-nowrap py-1">Pricing</a>
                    <a href="#faq" class="hover:text-blue-600 transition-colors whitespace-nowrap py-1">FAQ</a>
                </nav>

                <!-- Desktop Action Buttons -->
                <div class="hidden md:flex items-center gap-2.5 shrink-0">
                    <a href="{{ route('client.login') }}" class="px-3.5 py-2 rounded-lg text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-all whitespace-nowrap flex items-center gap-1.5">
                        <i class="fas fa-building text-slate-500 text-xs"></i>
                        <span>Client Portal</span>
                    </a>
                    <a href="{{ route('client.login') }}" class="px-4 py-2 rounded-lg text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm shadow-blue-500/20 hover:shadow-md transition-all whitespace-nowrap flex items-center gap-1.5">
                        <span>Get Started</span>
                        <i class="fas fa-arrow-right text-[10px]"></i>
                    </a>
                </div>

                <!-- Mobile Menu Button -->
                <button @click="mobileMenuOpen = !mobileMenuOpen" class="lg:hidden p-2.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200 transition-colors" aria-label="Toggle navigation menu">
                    <i class="fas fa-bars text-lg" x-show="!mobileMenuOpen"></i>
                    <i class="fas fa-times text-lg" x-show="mobileMenuOpen" x-cloak></i>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div x-show="mobileMenuOpen" x-cloak class="lg:hidden bg-white border-b border-slate-200 px-5 pt-3 pb-6 space-y-2.5 shadow-lg">
            <a @click="mobileMenuOpen = false" href="#interactive-demo" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50 flex items-center gap-2">
                <i class="fas fa-desktop text-blue-600"></i> Interactive Live Demo
            </a>
            <a @click="mobileMenuOpen = false" href="#workflow" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">Business Flow Pipeline</a>
            <a @click="mobileMenuOpen = false" href="#modules" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">7 Core ERP Modules</a>
            <a @click="mobileMenuOpen = false" href="#industries" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">Tailored Industries</a>
            <a @click="mobileMenuOpen = false" href="#comparison" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">Platform Comparison</a>
            <a @click="mobileMenuOpen = false" href="#roi-calculator" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">ROI Calculator</a>
            <a @click="mobileMenuOpen = false" href="#pricing" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">SaaS Plans & Pricing</a>
            <a @click="mobileMenuOpen = false" href="#faq" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">FAQ</a>
            <div class="pt-3 border-t border-slate-100 space-y-2">
                <a href="{{ route('client.login') }}" class="block text-center w-full py-2.5 rounded-lg text-sm font-bold text-slate-700 bg-slate-100 border border-slate-200">
                    Client Portal Login
                </a>
                <a href="{{ route('super-admin.login') }}" class="block text-center w-full py-2.5 rounded-lg text-sm font-bold text-white bg-slate-900 hover:bg-slate-800">
                    Super Admin Console
                </a>
            </div>
        </div>
    </header>

    <!-- Master Hero & Interactive Live Demo Section (Unified Enterprise Canvas) -->
    <section id="overview" class="relative bg-gradient-to-b from-white via-slate-50 to-white hero-glow pt-12 pb-20 lg:pt-16 lg:pb-28 border-b border-slate-200 overflow-hidden">
        <!-- Ambient subtle glow -->
        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-full max-w-7xl h-96 bg-gradient-to-b from-blue-100/40 via-indigo-50/20 to-transparent blur-3xl pointer-events-none -z-0"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center max-w-4xl mx-auto">
                <!-- Enterprise Compliance Badge -->
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-50 border border-blue-200/80 text-xs font-bold text-blue-800 shadow-xs mb-6">
                    <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span>
                    <span>Enterprise Modular Monolith • Dedicated PostgreSQL Database Tenancy</span>
                </div>

                <!-- Main Bold Headline -->
                <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-slate-900 leading-[1.12] mb-6">
                    The Operating System for Modern <br class="hidden sm:inline">
                    <span class="text-blue-600">Enterprise Retail & Commerce</span>
                </h1>

                <!-- Subtitle -->
                <p class="text-base sm:text-lg lg:text-xl text-slate-600 max-w-3xl mx-auto font-normal leading-relaxed mb-9">
                    Unify high-velocity barcode checkout, real-time multi-warehouse inventory, double-entry financial ledgers, and customer loyalty credit inside a single, bank-grade architecture with zero synchronization delay.
                </p>

                <!-- Dual Action CTAs -->
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5 mb-12">
                    <a href="{{ route('client.login') }}" class="w-full sm:w-auto px-8 py-3.5 rounded-xl font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-600/20 hover:shadow-lg transition-all text-sm flex items-center justify-center gap-2 group">
                        <span>Access Client Workspace</span>
                        <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform"></i>
                    </a>
                    <a href="#interactive-demo" class="w-full sm:w-auto px-7 py-3.5 rounded-xl font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 shadow-xs transition-all text-sm flex items-center justify-center gap-2">
                        <i class="fas fa-play-circle text-blue-600"></i>
                        <span>Explore Interactive Live Demo</span>
                    </a>
                </div>

                <!-- 4 Key Enterprise Metrics Strip -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 max-w-4xl mx-auto mb-16">
                    <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-xs text-center hover:border-slate-300 transition-colors">
                        <p class="text-2xl font-black text-slate-900 font-mono">&lt; 100ms</p>
                        <p class="text-xs text-slate-500 font-semibold mt-1">POS Checkout Speed</p>
                    </div>
                    <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-xs text-center hover:border-slate-300 transition-colors">
                        <p class="text-2xl font-black text-blue-600 font-mono">100%</p>
                        <p class="text-xs text-slate-500 font-semibold mt-1">Tenant Database Isolation</p>
                    </div>
                    <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-xs text-center hover:border-slate-300 transition-colors">
                        <p class="text-2xl font-black text-emerald-600 font-mono">Real-Time</p>
                        <p class="text-xs text-slate-500 font-semibold mt-1">Double-Entry Sync (Dr = Cr)</p>
                    </div>
                    <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-xs text-center hover:border-slate-300 transition-colors">
                        <p class="text-2xl font-black text-purple-600 font-mono">Zero</p>
                        <p class="text-xs text-slate-500 font-semibold mt-1">Vendor Lock-In Backups</p>
                    </div>
                </div>
            </div>

            <!-- Integrated Live Product Showcase Anchor -->
            <div id="interactive-demo" class="max-w-5xl mx-auto pt-2">
                <div class="text-center mb-6">
                    <span class="text-xs uppercase font-extrabold tracking-widest text-blue-700 px-3 py-1 rounded-full bg-blue-50 border border-blue-200">
                        Interactive System Preview • Switch Modules Below
                    </span>
                </div>

                <!-- Tab Switcher Navigation -->
                <div class="flex flex-wrap items-center justify-center gap-2 mb-8 max-w-5xl mx-auto">
                    <button @click="activeDemoTab = 'pos'"
                            :class="activeDemoTab === 'pos' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'"
                            class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 whitespace-nowrap">
                        <i class="fas fa-cash-register"></i>
                        <span>POS Register</span>
                    </button>
                    <button @click="activeDemoTab = 'inventory'"
                            :class="activeDemoTab === 'inventory' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'"
                            class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-warehouse"></i>
                    <span>Multi-Warehouse</span>
                </button>
                <button @click="activeDemoTab = 'accounting'"
                        :class="activeDemoTab === 'accounting' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'"
                        class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-scale-balanced"></i>
                    <span>Double-Entry Ledger</span>
                </button>
                <button @click="activeDemoTab = 'procurement'"
                        :class="activeDemoTab === 'procurement' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'"
                        class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-dolly"></i>
                    <span>Procurement & GRN</span>
                </button>
                <button @click="activeDemoTab = 'crm'"
                        :class="activeDemoTab === 'crm' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'"
                        class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-users-gear"></i>
                    <span>CRM & Loyalty</span>
                </button>
                <button @click="activeDemoTab = 'hrm'"
                        :class="activeDemoTab === 'hrm' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'"
                        class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-user-tie"></i>
                    <span>HRM & Cashier Shifts</span>
                </button>
            </div>

            <!-- Simulated Enterprise Application Window -->
            <div class="max-w-5xl mx-auto rounded-2xl bg-white border border-slate-300 shadow-xl overflow-hidden">
                <!-- Window Header Bar -->
                <div class="bg-slate-100 px-4 py-3 border-b border-slate-200 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-rose-400"></span>
                        <span class="w-3 h-3 rounded-full bg-amber-400"></span>
                        <span class="w-3 h-3 rounded-full bg-emerald-400"></span>
                        <span class="ml-3 font-mono text-xs text-slate-600 font-bold flex items-center gap-1.5" x-text="'https://pos.maccpro-mon.test/' + (activeDemoTab === 'pos' ? 'pos' : (activeDemoTab === 'accounting' ? 'accounting/vouchers' : (activeDemoTab === 'inventory' ? 'inventory/warehouses' : (activeDemoTab === 'procurement' ? 'procurement/purchase-orders' : (activeDemoTab === 'crm' ? 'crm/customers' : 'hrm/shifts')))))">
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200 flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Dedicated PostgreSQL Connected
                        </span>
                    </div>
                </div>

                <!-- Live Tab Content Views -->
                <div class="p-6 lg:p-8 bg-slate-50">
                    
                    <!-- TAB 1: POS REGISTER -->
                    <div x-show="activeDemoTab === 'pos'" class="space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">POS Sales Register #01</h3>
                                <p class="text-xs text-slate-500">Cashier: Sadia Afrin • Terminal: Uttara Branch • Drawer Balance: ৳ 5,000.00</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fas fa-barcode mr-1"></i> Scanner Ready
                                </span>
                                <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    <i class="fas fa-print mr-1"></i> Thermal 80mm
                                </span>
                            </div>
                        </div>

                        <!-- Mock POS Cart & Product Grid -->
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                            <!-- Left: Cart Items -->
                            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-4 shadow-xs space-y-3">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-500 border-b border-slate-100 pb-2">
                                    <span>ITEM DESCRIPTION</span>
                                    <div class="flex items-center gap-8">
                                        <span>QTY</span>
                                        <span>PRICE</span>
                                        <span>TOTAL</span>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between text-xs py-2 border-b border-slate-100">
                                    <div>
                                        <p class="font-bold text-slate-900">Wireless Barcode Scanner Pro</p>
                                        <p class="text-[11px] text-slate-400 font-mono">SKU: BAR-8890-WL • S/N: SN-849201</p>
                                    </div>
                                    <div class="flex items-center gap-8 font-mono">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 font-bold">1</span>
                                        <span class="text-slate-600">৳ 2,450.00</span>
                                        <span class="font-bold text-slate-900">৳ 2,450.00</span>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between text-xs py-2 border-b border-slate-100">
                                    <div>
                                        <p class="font-bold text-slate-900">Thermal Receipt Paper Roll 80mm (Box of 50)</p>
                                        <p class="text-[11px] text-slate-400 font-mono">SKU: PAP-80MM-BOX</p>
                                    </div>
                                    <div class="flex items-center gap-8 font-mono">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 font-bold">2</span>
                                        <span class="text-slate-600">৳ 1,200.00</span>
                                        <span class="font-bold text-slate-900">৳ 2,400.00</span>
                                    </div>
                                </div>
                                <div class="pt-2 flex items-center justify-between text-xs text-emerald-700 bg-emerald-50/70 p-2.5 rounded-lg border border-emerald-100">
                                    <span class="font-semibold"><i class="fas fa-tags mr-1"></i> Customer Tier Discount Applied (5%)</span>
                                    <span class="font-mono font-bold">- ৳ 242.50</span>
                                </div>
                            </div>

                            <!-- Right: Summary & Instant Split Payment -->
                            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs flex flex-col justify-between">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-slate-500">Subtotal:</span>
                                        <span class="font-mono font-bold text-slate-900">৳ 4,850.00</span>
                                    </div>
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-slate-500">VAT / Tax (5%):</span>
                                        <span class="font-mono font-bold text-slate-900">৳ 230.38</span>
                                    </div>
                                    <div class="flex items-center justify-between text-xs text-rose-600">
                                        <span>Discount:</span>
                                        <span class="font-mono font-bold">- ৳ 242.50</span>
                                    </div>
                                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between">
                                        <span class="text-sm font-bold text-slate-900">Net Payable:</span>
                                        <span class="text-xl font-black text-blue-600 font-mono">৳ 4,837.88</span>
                                    </div>

                                    <!-- Customer Profile -->
                                    <div class="mt-3 p-2 rounded-lg bg-slate-50 border border-slate-200 text-xs">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-slate-800">Rafiqul Islam</span>
                                            <span class="text-[10px] font-bold text-blue-700 bg-blue-50 px-1.5 py-0.2 rounded">Gold Member</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 font-mono mt-0.5">01972101994 • Wallet: ৳ 1,500.00</p>
                                    </div>
                                </div>

                                <div class="mt-4 pt-3 border-t border-slate-100 space-y-2">
                                    <button class="w-full py-2.5 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition-colors flex items-center justify-center gap-2">
                                        <i class="fas fa-check-circle"></i> Complete Split Payment (Cash + bKash)
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: MULTI-WAREHOUSE INVENTORY -->
                    <div x-show="activeDemoTab === 'inventory'" x-cloak class="space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">Multi-Warehouse Inventory Visibility</h3>
                                <p class="text-xs text-slate-500">Real-time synchronized stock across Central Hub and Retail Branch Outlets.</p>
                            </div>
                            <button class="px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 flex items-center gap-1.5">
                                <i class="fas fa-arrows-split-up-and-left"></i> Stock Transfer Requisition
                            </button>
                        </div>

                        <div class="overflow-x-auto bg-white rounded-xl border border-slate-200 shadow-xs">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 text-slate-600 uppercase font-bold border-b border-slate-200">
                                    <tr>
                                        <th class="p-3">Product Name & SKU</th>
                                        <th class="p-3">Central Dhaka Hub</th>
                                        <th class="p-3">Uttara Outlet</th>
                                        <th class="p-3">Chittagong Depo</th>
                                        <th class="p-3">Total Stock</th>
                                        <th class="p-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-medium">
                                    <tr>
                                        <td class="p-3">
                                            <p class="font-bold text-slate-900">Thermal Printer 80mm USB+LAN</p>
                                            <p class="text-[11px] text-slate-400 font-mono">PRN-80-LAN</p>
                                        </td>
                                        <td class="p-3 font-mono">140 units</td>
                                        <td class="p-3 font-mono">18 units</td>
                                        <td class="p-3 font-mono">45 units</td>
                                        <td class="p-3 font-mono font-bold text-slate-900">203 units</td>
                                        <td class="p-3"><span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold border border-emerald-200">In Stock</span></td>
                                    </tr>
                                    <tr>
                                        <td class="p-3">
                                            <p class="font-bold text-slate-900">Cash Drawer Heavy Duty (5 Bills)</p>
                                            <p class="text-[11px] text-slate-400 font-mono">CD-410-HD</p>
                                        </td>
                                        <td class="p-3 font-mono">3 units</td>
                                        <td class="p-3 font-mono">1 unit</td>
                                        <td class="p-3 font-mono">0 units</td>
                                        <td class="p-3 font-mono font-bold text-amber-600">4 units</td>
                                        <td class="p-3"><span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-bold border border-amber-200">Low Stock Alert</span></td>
                                    </tr>
                                    <tr>
                                        <td class="p-3">
                                            <p class="font-bold text-slate-900">Omni Barcode Stand Scanner</p>
                                            <p class="text-[11px] text-slate-400 font-mono">OMNI-2D-USB</p>
                                        </td>
                                        <td class="p-3 font-mono">82 units</td>
                                        <td class="p-3 font-mono">12 units</td>
                                        <td class="p-3 font-mono">20 units</td>
                                        <td class="p-3 font-mono font-bold text-slate-900">114 units</td>
                                        <td class="p-3"><span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold border border-emerald-200">In Stock</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 3: DOUBLE-ENTRY ACCOUNTING -->
                    <div x-show="activeDemoTab === 'accounting'" x-cloak class="space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">Automated Double-Entry Journal Voucher</h3>
                                <p class="text-xs text-slate-500">Auto-generated on POS Checkout #INV-2026-9041 • Status: Balanced (Dr = Cr)</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-md text-xs font-mono font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                    Voucher: #JV-2026-0891
                                </span>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-xs">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 text-slate-700 uppercase font-bold border-b border-slate-200">
                                    <tr>
                                        <th class="p-3">Account Code & Title</th>
                                        <th class="p-3">Classification</th>
                                        <th class="p-3 text-right">Debit (BDT)</th>
                                        <th class="p-3 text-right">Credit (BDT)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-medium">
                                    <tr>
                                        <td class="p-3">
                                            <span class="font-mono text-slate-500">1010-01</span> — Cash at Cashier Register
                                        </td>
                                        <td class="p-3"><span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-bold">Asset</span></td>
                                        <td class="p-3 text-right font-mono font-bold text-slate-900">৳ 2,500.00</td>
                                        <td class="p-3 text-right font-mono text-slate-400">—</td>
                                    </tr>
                                    <tr>
                                        <td class="p-3">
                                            <span class="font-mono text-slate-500">1020-04</span> — bKash Merchant Gateway
                                        </td>
                                        <td class="p-3"><span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-bold">Asset</span></td>
                                        <td class="p-3 text-right font-mono font-bold text-slate-900">৳ 2,337.88</td>
                                        <td class="p-3 text-right font-mono text-slate-400">—</td>
                                    </tr>
                                    <tr>
                                        <td class="p-3">
                                            <span class="font-mono text-slate-500">4010-01</span> — Retail Sales Revenue
                                        </td>
                                        <td class="p-3"><span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-bold">Revenue</span></td>
                                        <td class="p-3 text-right font-mono text-slate-400">—</td>
                                        <td class="p-3 text-right font-mono font-bold text-slate-900">৳ 4,607.50</td>
                                    </tr>
                                    <tr>
                                        <td class="p-3">
                                            <span class="font-mono text-slate-500">2020-02</span> — Output VAT Payable (NBR 5%)
                                        </td>
                                        <td class="p-3"><span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 text-[10px] font-bold">Liability</span></td>
                                        <td class="p-3 text-right font-mono text-slate-400">—</td>
                                        <td class="p-3 text-right font-mono font-bold text-slate-900">৳ 230.38</td>
                                    </tr>
                                </tbody>
                                <tfoot class="bg-slate-100 font-bold text-slate-900 border-t border-slate-200">
                                    <tr>
                                        <td colspan="2" class="p-3 text-right uppercase text-[11px] text-slate-600">Total Balanced Ledger:</td>
                                        <td class="p-3 text-right font-mono text-sm text-blue-600">৳ 4,837.88</td>
                                        <td class="p-3 text-right font-mono text-sm text-blue-600">৳ 4,837.88</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 4: PROCUREMENT & GRN -->
                    <div x-show="activeDemoTab === 'procurement'" x-cloak class="space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">Procurement & Goods Receiving (GRN)</h3>
                                <p class="text-xs text-slate-500">Reconcile Supplier Purchase Orders against physical warehouse arrival receipts.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                100% 3-Way Match Verified
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                                <p class="text-xs text-slate-500 font-semibold">1. Purchase Order</p>
                                <p class="text-base font-bold text-slate-900 font-mono mt-1">#PO-2026-441</p>
                                <p class="text-[11px] text-slate-500 mt-1">Supplier: TechSource Dist. Ltd</p>
                                <p class="text-xs font-bold text-blue-600 mt-2">Ordered: 50 Units</p>
                            </div>
                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                                <p class="text-xs text-slate-500 font-semibold">2. Warehouse GRN</p>
                                <p class="text-base font-bold text-slate-900 font-mono mt-1">#GRN-9812</p>
                                <p class="text-[11px] text-slate-500 mt-1">Received at: Central Hub</p>
                                <p class="text-xs font-bold text-emerald-600 mt-2">Verified: 50 Units (0 Damaged)</p>
                            </div>
                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                                <p class="text-xs text-slate-500 font-semibold">3. Supplier Payable Bill</p>
                                <p class="text-base font-bold text-slate-900 font-mono mt-1">#BILL-10492</p>
                                <p class="text-[11px] text-slate-500 mt-1">Terms: Net 30 Days</p>
                                <p class="text-xs font-bold text-purple-600 mt-2">Payable: ৳ 92,500.00</p>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 5: CRM & LOYALTY -->
                    <div x-show="activeDemoTab === 'crm'" x-cloak class="space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">CRM, BD Phone Normalization & Wallet</h3>
                                <p class="text-xs text-slate-500">Prevent duplicate accounts across outlets with automated 11-digit normalization.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Strict BD Phone Normalization
                            </span>
                        </div>

                        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="space-y-3">
                                <h4 class="text-sm font-bold text-slate-900">Customer Identity & Balance</h4>
                                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2 text-xs">
                                    <div class="flex justify-between">
                                        <span class="text-slate-500">Customer Name:</span>
                                        <span class="font-bold text-slate-900">Engr. Sizar Babu</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-slate-500">Standardized Phone:</span>
                                        <span class="font-mono font-bold text-blue-600">01972101994</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-slate-500">Inputs Normalized:</span>
                                        <span class="font-mono text-[11px] text-slate-500">+8801972101994 ➔ 01972101994</span>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-3">
                                <h4 class="text-sm font-bold text-slate-900">Wallet & Loyalty Status</h4>
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="p-3 rounded-lg bg-blue-50 border border-blue-200 text-center">
                                        <p class="text-xs text-blue-700 font-semibold">Store Credit Wallet</p>
                                        <p class="text-lg font-bold text-blue-900 font-mono mt-1">৳ 3,450.00</p>
                                    </div>
                                    <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-center">
                                        <p class="text-xs text-emerald-700 font-semibold">Loyalty Tier</p>
                                        <p class="text-lg font-bold text-emerald-900 font-mono mt-1">Platinum</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 6: HRM & SHIFTS -->
                    <div x-show="activeDemoTab === 'hrm'" x-cloak class="space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">Cashier Shift & Drawer Audit (Z-Report)</h3>
                                <p class="text-xs text-slate-500">Audited opening/closing drawer balances with automated staff sales commissions.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                Shift #44 • Active
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs text-center">
                                <p class="text-xs text-slate-500 font-semibold">Opening Cash</p>
                                <p class="text-lg font-bold text-slate-900 font-mono mt-1">৳ 5,000.00</p>
                                <p class="text-[10px] text-slate-400 mt-1">Verified at 09:00 AM</p>
                            </div>
                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs text-center">
                                <p class="text-xs text-slate-500 font-semibold">Cash Sales</p>
                                <p class="text-lg font-bold text-emerald-600 font-mono mt-1">৳ 38,400.00</p>
                                <p class="text-[10px] text-slate-400 mt-1">42 Transactions</p>
                            </div>
                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs text-center">
                                <p class="text-xs text-slate-500 font-semibold">Digital (bKash/Card)</p>
                                <p class="text-lg font-bold text-blue-600 font-mono mt-1">৳ 24,850.00</p>
                                <p class="text-[10px] text-slate-400 mt-1">28 Transactions</p>
                            </div>
                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs text-center">
                                <p class="text-xs text-slate-500 font-semibold">Staff Commission Earned</p>
                                <p class="text-lg font-bold text-purple-600 font-mono mt-1">৳ 1,265.00</p>
                                <p class="text-[10px] text-purple-600 mt-1">2% Tier Target Met</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- SECTION: End-to-End Enterprise Data Flow Pipeline (Interactive Step Visualizer) -->
    <section id="workflow" class="py-20 lg:py-28 bg-slate-50 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs uppercase font-extrabold tracking-widest text-blue-700 px-3 py-1 rounded-full bg-blue-50 border border-blue-200">
                    Real-Time Lifecycle
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mt-4 tracking-tight">
                    End-to-End Enterprise Transaction Flow
                </h2>
                <p class="text-slate-600 text-base sm:text-lg mt-3">
                    Observe how an item transitions through purchasing, warehousing, barcode sale, and financial ledger posting with zero manual re-entry.
                </p>
            </div>

            <!-- 5 Steps Connected Visualizer -->
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 max-w-6xl mx-auto">
                <!-- Step 1 -->
                <div @click="activeWorkflowStep = 1"
                     :class="activeWorkflowStep === 1 ? 'border-blue-500 ring-2 ring-blue-500/20 shadow-md bg-white' : 'border-slate-200 bg-white hover:border-slate-300'"
                     class="p-5 rounded-2xl border transition-all cursor-pointer flex flex-col justify-between">
                    <div>
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold mb-3 border border-blue-200">
                            <span>01</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900">Procurement & GRN</h4>
                        <p class="text-xs text-slate-500 mt-2 leading-relaxed">
                            Supplier PO generation, 3-way match, and barcode receiving.
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold" :class="activeWorkflowStep === 1 ? 'text-blue-600' : 'text-slate-400'">
                        <span>Warehouse In</span>
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>

                <!-- Step 2 -->
                <div @click="activeWorkflowStep = 2"
                     :class="activeWorkflowStep === 2 ? 'border-blue-500 ring-2 ring-blue-500/20 shadow-md bg-white' : 'border-slate-200 bg-white hover:border-slate-300'"
                     class="p-5 rounded-2xl border transition-all cursor-pointer flex flex-col justify-between">
                    <div>
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold mb-3 border border-emerald-200">
                            <span>02</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900">Stock Allocation</h4>
                        <p class="text-xs text-slate-500 mt-2 leading-relaxed">
                            Batch & serial number tagging, branch allocation & safety alerts.
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold" :class="activeWorkflowStep === 2 ? 'text-blue-600' : 'text-slate-400'">
                        <span>Multi-Location</span>
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>

                <!-- Step 3 -->
                <div @click="activeWorkflowStep = 3"
                     :class="activeWorkflowStep === 3 ? 'border-blue-500 ring-2 ring-blue-500/20 shadow-md bg-white' : 'border-slate-200 bg-white hover:border-slate-300'"
                     class="p-5 rounded-2xl border transition-all cursor-pointer flex flex-col justify-between">
                    <div>
                        <div class="w-10 h-10 rounded-xl bg-orange-50 text-brand-600 flex items-center justify-center font-bold mb-3 border border-orange-200">
                            <span>03</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900">100ms POS Sale</h4>
                        <p class="text-xs text-slate-500 mt-2 leading-relaxed">
                            Barcode scan, split payment (Cash/bKash/Card), and thermal slip print.
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold" :class="activeWorkflowStep === 3 ? 'text-blue-600' : 'text-slate-400'">
                        <span>Instant Checkout</span>
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>

                <!-- Step 4 -->
                <div @click="activeWorkflowStep = 4"
                     :class="activeWorkflowStep === 4 ? 'border-blue-500 ring-2 ring-blue-500/20 shadow-md bg-white' : 'border-slate-200 bg-white hover:border-slate-300'"
                     class="p-5 rounded-2xl border transition-all cursor-pointer flex flex-col justify-between">
                    <div>
                        <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold mb-3 border border-rose-200">
                            <span>04</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900">Customer Wallet & SMS</h4>
                        <p class="text-xs text-slate-500 mt-2 leading-relaxed">
                            Normalized 01XXXXXXXXX phone lookup, cashback loyalty credit & invoice SMS.
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold" :class="activeWorkflowStep === 4 ? 'text-blue-600' : 'text-slate-400'">
                        <span>Retention Loop</span>
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>

                <!-- Step 5 -->
                <div @click="activeWorkflowStep = 5"
                     :class="activeWorkflowStep === 5 ? 'border-blue-500 ring-2 ring-blue-500/20 shadow-md bg-white' : 'border-slate-200 bg-white hover:border-slate-300'"
                     class="p-5 rounded-2xl border transition-all cursor-pointer flex flex-col justify-between">
                    <div>
                        <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold mb-3 border border-purple-200">
                            <span>05</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900">Double-Entry Posting</h4>
                        <p class="text-xs text-slate-500 mt-2 leading-relaxed">
                            Automated balanced journal voucher, real-time COGS and trial balance.
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold" :class="activeWorkflowStep === 5 ? 'text-blue-600' : 'text-slate-400'">
                        <span>Audited Ledger</span>
                        <i class="fas fa-check"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION: 7 Core Integrated ERP Modules Grid -->
    <section id="modules" class="py-20 lg:py-28 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs uppercase font-extrabold tracking-widest text-blue-700 px-3 py-1 rounded-full bg-blue-50 border border-blue-200">
                    Comprehensive Business Architecture
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mt-4 tracking-tight">
                    7 Enterprise Modules Inside One Unified Platform
                </h2>
                <p class="text-slate-600 text-base sm:text-lg mt-3">
                    Eliminate fragmented software subscriptions. All business domains share coherent models, real-time ledgers, and zero synchronization lag.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
                <!-- Module 1: POS -->
                <div class="card-enterprise p-7 rounded-2xl">
                    <div class="w-12 h-12 rounded-xl bg-orange-50 text-brand-600 flex items-center justify-center mb-5 border border-orange-200">
                        <i class="fas fa-cash-register text-xl"></i>
                    </div>
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xl font-bold text-slate-900">Point of Sale (POS)</h3>
                        <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">Sub-100ms</span>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed mb-5">
                        High-speed cash register with barcode scanning, split payments, manager PIN overrides, and multi-currency support.
                    </p>
                    <ul class="text-xs text-slate-600 space-y-2 border-t border-slate-100 pt-4">
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Cash, Card, bKash, Nagad & Store Credit</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Auto thermal receipt printing (58mm/80mm)</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Shift opening & closing drawer balance audit</li>
                    </ul>
                </div>

                <!-- Module 2: Inventory -->
                <div class="card-enterprise p-7 rounded-2xl">
                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-5 border border-blue-200">
                        <i class="fas fa-warehouse text-xl"></i>
                    </div>
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xl font-bold text-slate-900">Multi-Warehouse Inventory</h3>
                        <span class="text-[11px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">Real-Time</span>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed mb-5">
                        Comprehensive stock control across central warehouses and retail outlets with tracking for serials, variants, and batch expiries.
                    </p>
                    <ul class="text-xs text-slate-600 space-y-2 border-t border-slate-100 pt-4">
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Serial & IMEI tracking with warranty logs</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Inter-warehouse stock transfers & requisitions</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Low-stock automated reorder alerts</li>
                    </ul>
                </div>

                <!-- Module 3: Accounting -->
                <div class="card-enterprise p-7 rounded-2xl">
                    <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center mb-5 border border-purple-200">
                        <i class="fas fa-scale-balanced text-xl"></i>
                    </div>
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xl font-bold text-slate-900">Double-Entry Accounting</h3>
                        <span class="text-[11px] font-bold text-purple-700 bg-purple-50 px-2 py-0.5 rounded border border-purple-200">Compliant</span>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed mb-5">
                        Automated multi-legged journal entries created dynamically on sales, refunds, and purchases without manual accountant intervention.
                    </p>
                    <ul class="text-xs text-slate-600 space-y-2 border-t border-slate-100 pt-4">
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> General Ledger, Trial Balance & Balance Sheet</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Cash flow, profit & loss, and tax compliance</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Immutable vouchers with auditable reversal trace</li>
                    </ul>
                </div>

                <!-- Module 4: Procurement -->
                <div class="card-enterprise p-7 rounded-2xl">
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-5 border border-emerald-200">
                        <i class="fas fa-dolly text-xl"></i>
                    </div>
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xl font-bold text-slate-900">Procurement & Vendors</h3>
                        <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">Automated</span>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed mb-5">
                        Manage supplier directories, purchase orders, goods receipt notes (GRN), accounts payable ledgers, and vendor return refunds.
                    </p>
                    <ul class="text-xs text-slate-600 space-y-2 border-t border-slate-100 pt-4">
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Purchase Order to Goods Receive reconciliation</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Supplier payable ledgers & partial payments</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Landed cost calculation & batch margins</li>
                    </ul>
                </div>

                <!-- Module 5: CRM & Loyalty -->
                <div class="card-enterprise p-7 rounded-2xl">
                    <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mb-5 border border-rose-200">
                        <i class="fas fa-users-gear text-xl"></i>
                    </div>
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xl font-bold text-slate-900">CRM & Loyalty Wallet</h3>
                        <span class="text-[11px] font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded border border-rose-200">Retention</span>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed mb-5">
                        Centralize customer profiles with BD phone normalization, store credit wallets, loyalty tiers, credit limits, and due balances.
                    </p>
                    <ul class="text-xs text-slate-600 space-y-2 border-t border-slate-100 pt-4">
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Normalized 01XXXXXXXXX phone validation</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Customer ledger & bulk due payment settlement</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Loyalty points conversion to store credit</li>
                    </ul>
                </div>

                <!-- Module 6: HRM & Commissions -->
                <div class="card-enterprise p-7 rounded-2xl">
                    <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center mb-5 border border-indigo-200">
                        <i class="fas fa-user-tie text-xl"></i>
                    </div>
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xl font-bold text-slate-900">HRM & Staff Commissions</h3>
                        <span class="text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">Productivity</span>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed mb-5">
                        Manage employee profiles, role assignments, granular permissions, cashier shifts, sales commissions, and payroll performance tracking.
                    </p>
                    <ul class="text-xs text-slate-600 space-y-2 border-t border-slate-100 pt-4">
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Automatic staff assignment on customer & order</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Granular role-based access control (RBAC)</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check-circle text-emerald-500"></i> Commission calculation on completed sales</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION: Tailored Solutions for Retail Industry Verticals -->
    <section id="industries" class="py-20 lg:py-28 bg-slate-50 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs uppercase font-extrabold tracking-widest text-blue-700 px-3 py-1 rounded-full bg-blue-50 border border-blue-200">
                    Tailored Sector Solutions
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mt-4 tracking-tight">
                    Engineered for Your Specific Retail Model
                </h2>
                <p class="text-slate-600 text-base sm:text-lg mt-3">
                    Whether managing single checkout queues or hundred-location wholesale distributions, MaccPro adapts to your domain workflows.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-6">
                <!-- Industry 1: Supermarket -->
                <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-xs hover:border-slate-300 transition-colors">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold mb-4 border border-emerald-200">
                        <i class="fas fa-basket-shopping"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Supermarket & Grocery</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Sub-100ms rapid scanning, electronic weigh-scale integration, batch expiry alerts, and promotional combo packs.
                    </p>
                </div>

                <!-- Industry 2: Fashion -->
                <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-xs hover:border-slate-300 transition-colors">
                    <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold mb-4 border border-rose-200">
                        <i class="fas fa-shirt"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Fashion & Apparel</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Size, color, and fit matrix variations, barcode hang-tag printing, seasonal clearance discounts, and exchanges.
                    </p>
                </div>

                <!-- Industry 3: Electronics -->
                <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-xs hover:border-slate-300 transition-colors">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold mb-4 border border-blue-200">
                        <i class="fas fa-mobile-screen"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Electronics & Gadgets</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        IMEI / Serial tracking, manufacturer warranty verification, device service job sheets, and supplier replacement claims.
                    </p>
                </div>

                <!-- Industry 4: Pharmacy -->
                <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-xs hover:border-slate-300 transition-colors">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold mb-4 border border-amber-200">
                        <i class="fas fa-pills"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Pharmacy & Healthcare</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Medicine generic search, strict batch expiry quarantine, prescription storage, and regulatory compliance logs.
                    </p>
                </div>

                <!-- Industry 5: Wholesale -->
                <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-xs hover:border-slate-300 transition-colors">
                    <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold mb-4 border border-purple-200">
                        <i class="fas fa-truck-ramp-box"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Wholesale & Distribution</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Tiered price lists, credit limits, sales executive route booking, and inter-branch transit requisitions.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION: Enterprise Feature Comparison Matrix ("Why MaccPro ERP") -->
    <section id="comparison" class="py-20 lg:py-28 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs uppercase font-extrabold tracking-widest text-blue-700 px-3 py-1 rounded-full bg-blue-50 border border-blue-200">
                    Architectural Advantage
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mt-4 tracking-tight">
                    Why Modern Retailers Choose MaccPro
                </h2>
                <p class="text-slate-600 text-base sm:text-lg mt-3">
                    Compare MaccPro against legacy offline single-PC accounting software and typical shared-database SaaS apps.
                </p>
            </div>

            <div class="overflow-x-auto max-w-5xl mx-auto rounded-2xl border border-slate-200 shadow-sm">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 uppercase font-bold border-b border-slate-200">
                        <tr>
                            <th class="p-4 w-2/5">Capability & Architecture</th>
                            <th class="p-4 text-slate-500 text-center">Legacy Desktop / Cracked POS</th>
                            <th class="p-4 text-slate-500 text-center">Generic Shared SaaS</th>
                            <th class="p-4 bg-blue-50 text-blue-900 text-center border-l border-blue-200">MaccPro Cloud ERP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        <tr>
                            <td class="p-4 font-bold text-slate-900">Data Tenancy & Isolation</td>
                            <td class="p-4 text-center text-rose-600"><i class="fas fa-times mr-1"></i> Local drive risk</td>
                            <td class="p-4 text-center text-amber-600"><i class="fas fa-triangle-exclamation mr-1"></i> Shared table IDs</td>
                            <td class="p-4 text-center bg-blue-50/50 font-bold text-emerald-700 border-l border-blue-200"><i class="fas fa-check-circle mr-1"></i> Dedicated PostgreSQL DB</td>
                        </tr>
                        <tr>
                            <td class="p-4 font-bold text-slate-900">Checkout Latency</td>
                            <td class="p-4 text-center text-slate-500">Fast on 1 PC only</td>
                            <td class="p-4 text-center text-rose-600"><i class="fas fa-times mr-1"></i> 800ms - 2s API lag</td>
                            <td class="p-4 text-center bg-blue-50/50 font-bold text-emerald-700 border-l border-blue-200"><i class="fas fa-check-circle mr-1"></i> Sub-100ms Optimized</td>
                        </tr>
                        <tr>
                            <td class="p-4 font-bold text-slate-900">Double-Entry Financial Accounting</td>
                            <td class="p-4 text-center text-slate-500">Manual accountant entries</td>
                            <td class="p-4 text-center text-amber-600">Basic cash-in/out only</td>
                            <td class="p-4 text-center bg-blue-50/50 font-bold text-emerald-700 border-l border-blue-200"><i class="fas fa-check-circle mr-1"></i> Automated Multi-Legged Vouchers</td>
                        </tr>
                        <tr>
                            <td class="p-4 font-bold text-slate-900">Multi-Warehouse Stock Sync</td>
                            <td class="p-4 text-center text-rose-600"><i class="fas fa-times mr-1"></i> No cross-branch sync</td>
                            <td class="p-4 text-center text-slate-500">Delayed batch updates</td>
                            <td class="p-4 text-center bg-blue-50/50 font-bold text-emerald-700 border-l border-blue-200"><i class="fas fa-check-circle mr-1"></i> Real-time Stock Movement</td>
                        </tr>
                        <tr>
                            <td class="p-4 font-bold text-slate-900">BD Phone & Payment Normalization</td>
                            <td class="p-4 text-center text-rose-600"><i class="fas fa-times mr-1"></i> Allows duplicate accounts</td>
                            <td class="p-4 text-center text-rose-600"><i class="fas fa-times mr-1"></i> No BD normalization</td>
                            <td class="p-4 text-center bg-blue-50/50 font-bold text-emerald-700 border-l border-blue-200"><i class="fas fa-check-circle mr-1"></i> Strict 01XXXXXXXXX Format</td>
                        </tr>
                        <tr>
                            <td class="p-4 font-bold text-slate-900">Offsite Disaster Recovery Backup</td>
                            <td class="p-4 text-center text-rose-600"><i class="fas fa-times mr-1"></i> Zero automatic backup</td>
                            <td class="p-4 text-center text-slate-500">Vendor proprietary lock</td>
                            <td class="p-4 text-center bg-blue-50/50 font-bold text-emerald-700 border-l border-blue-200"><i class="fas fa-check-circle mr-1"></i> 1-Click Google Drive / S3</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- SECTION: Interactive ROI & Operational Savings Calculator -->
    <section id="roi-calculator" class="py-20 lg:py-28 bg-slate-50 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs uppercase font-extrabold tracking-widest text-blue-700 px-3 py-1 rounded-full bg-blue-50 border border-blue-200">
                    Business Impact
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mt-4 tracking-tight">
                    Estimate Your Operational Return on Investment
                </h2>
                <p class="text-slate-600 text-base sm:text-lg mt-3">
                    Adjust the sliders to see how much cashier time, manual accounting hours, and stock discrepancies your business will save monthly.
                </p>
            </div>

            <div class="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-200 p-8 shadow-md">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                    <!-- Left: Sliders -->
                    <div class="space-y-6">
                        <div>
                            <div class="flex justify-between items-center mb-2 text-xs font-bold text-slate-700">
                                <span>Active Outlets / Branches</span>
                                <span class="font-mono text-sm text-blue-600 bg-blue-50 px-2.5 py-0.5 rounded border border-blue-200" x-text="roiOutlets + ' Outlets'"></span>
                            </div>
                            <input type="range" min="1" max="15" step="1" x-model="roiOutlets" class="w-full accent-blue-600 h-2 bg-slate-200 rounded-lg cursor-pointer">
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-2 text-xs font-bold text-slate-700">
                                <span>Daily Orders Per Outlet</span>
                                <span class="font-mono text-sm text-blue-600 bg-blue-50 px-2.5 py-0.5 rounded border border-blue-200" x-text="roiDailyOrders + ' Orders / day'"></span>
                            </div>
                            <input type="range" min="30" max="800" step="10" x-model="roiDailyOrders" class="w-full accent-blue-600 h-2 bg-slate-200 rounded-lg cursor-pointer">
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-1">
                            <p class="font-bold text-slate-800">Based on verified benchmarks:</p>
                            <p>• 15 seconds saved per customer checkout queue</p>
                            <p>• 100% elimination of manual double-entry accounting retyping</p>
                        </div>
                    </div>

                    <!-- Right: Dynamic Results -->
                    <div class="bg-gradient-to-br from-blue-600 to-indigo-700 text-white rounded-2xl p-6 shadow-lg space-y-5">
                        <div>
                            <p class="text-xs uppercase font-bold tracking-wider text-blue-200">Estimated Monthly Hours Saved</p>
                            <p class="text-4xl font-extrabold font-mono mt-1" x-text="Math.round((roiOutlets * roiDailyOrders * 30 * 15) / 3600) + ' Hours'"></p>
                            <p class="text-xs text-blue-100 mt-1">Saved on customer queue time & drawer audits</p>
                        </div>

                        <div class="pt-4 border-t border-blue-500/50">
                            <p class="text-xs uppercase font-bold tracking-wider text-blue-200">Estimated Monthly Value Gained</p>
                            <p class="text-3xl font-extrabold font-mono mt-1" x-text="'৳ ' + (Math.round((roiOutlets * roiDailyOrders * 30 * 15) / 3600 * 250) + (roiOutlets * 8000)).toLocaleString()"></p>
                            <p class="text-xs text-blue-100 mt-1">Reduced stock shrinkage, zero duplicate invoices & saved staff labor</p>
                        </div>

                        <a href="{{ route('client.login') }}" class="block text-center py-3 px-4 rounded-xl text-xs font-bold bg-white text-blue-700 hover:bg-blue-50 shadow-md transition-colors">
                            Claim Your Efficiency Boost
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION: Enterprise Architecture & Data Security -->
    <section id="architecture" class="py-20 lg:py-28 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs uppercase font-extrabold tracking-widest text-slate-700 px-3 py-1 rounded-full bg-slate-100 border border-slate-200">
                    Infrastructure & Tenancy
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mt-4 tracking-tight">
                    Enterprise Modular Monolith on PostgreSQL
                </h2>
                <p class="text-slate-600 text-base sm:text-lg mt-3">
                    Engineered according to rigorous domain-driven design principles. Every tenant operates with complete data isolation, strict boundaries, and auditability.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
                <div class="p-7 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center mb-5 font-bold text-xl">
                        <i class="fas fa-database"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Dedicated PostgreSQL DB Isolation</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Each tenant's financial records, customer details, and inventory reside in an isolated PostgreSQL database, preventing cross-tenant leakage.
                    </p>
                </div>
                <div class="p-7 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center mb-5 font-bold text-xl">
                        <i class="fas fa-shield-halved"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Auditable Transaction Logs</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        All database modifications, deletions, status changes, and staff overrides are tracked in immutable audit logs with user and IP stamps.
                    </p>
                </div>
                <div class="p-7 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="w-12 h-12 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center mb-5 font-bold text-xl">
                        <i class="fas fa-cloud-arrow-up"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Automated Cloud Backups</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        One-click automated Google Drive and S3 offsite backups ensure that business continuity and disaster recovery are always guaranteed.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION: SaaS Subscription Pricing Engine -->
    <section id="pricing" class="py-20 lg:py-28 bg-slate-50 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs uppercase font-extrabold tracking-widest text-blue-700 px-3 py-1 rounded-full bg-blue-50 border border-blue-200">
                    Transparent SaaS Pricing
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mt-4 tracking-tight">
                    Flexible Plans Built for Growth
                </h2>
                <p class="text-slate-600 text-base sm:text-lg mt-3">
                    From single-register boutiques to multi-branch enterprises, choose the plan that suits your scale.
                </p>

                <!-- Billing Cycle Toggle -->
                <div class="inline-flex items-center gap-3 mt-8 p-1.5 rounded-xl bg-white border border-slate-300 shadow-xs">
                    <button @click="billingAnnual = false" :class="!billingAnnual ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="px-5 py-2 rounded-lg text-xs font-bold transition-all">
                        Monthly Billing
                    </button>
                    <button @click="billingAnnual = true" :class="billingAnnual ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="px-5 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5">
                        <span>Annual Billing</span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800 font-extrabold uppercase">Save 20%</span>
                    </button>
                </div>
            </div>

            <!-- Plans Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch max-w-6xl mx-auto">
                @if(isset($plans) && $plans->count() > 0)
                    @foreach($plans as $plan)
                        <div class="rounded-2xl p-8 bg-white border {{ $loop->iteration === 2 ? 'border-blue-500 ring-2 ring-blue-500/20 shadow-xl relative' : 'border-slate-200 shadow-sm' }} flex flex-col justify-between">
                            @if($loop->iteration === 2)
                                <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-4 py-1 rounded-full bg-blue-600 text-white text-[11px] font-extrabold uppercase tracking-wider shadow-sm">
                                    Most Popular Tier
                                </div>
                            @endif
                            <div>
                                <h3 class="text-xl font-bold text-slate-900">{{ $plan->name }}</h3>
                                <p class="text-xs text-slate-500 mt-2 min-h-[32px]">{{ $plan->description ?: 'Comprehensive business ERP suite for operational excellence.' }}</p>
                                
                                <div class="mt-6 mb-6">
                                    <span class="text-4xl font-extrabold text-slate-900 font-mono">
                                        <span x-text="billingAnnual ? '৳ ' + Math.round({{ (float) $plan->price }} * 0.8) : '৳ ' + {{ (float) $plan->price }}">৳ {{ $plan->price }}</span>
                                    </span>
                                    <span class="text-xs text-slate-500 font-medium" x-text="billingAnnual ? '/ month (billed annually)' : '/ month'">/ month</span>
                                </div>

                                <div class="space-y-3 pt-6 border-t border-slate-100 text-xs text-slate-600">
                                    <div class="flex items-center gap-2.5">
                                        <i class="fas fa-check-circle text-emerald-500 text-sm"></i>
                                        <span>Max Users: <strong class="text-slate-900">{{ $plan->max_users ?: 'Unlimited' }}</strong></span>
                                    </div>
                                    <div class="flex items-center gap-2.5">
                                        <i class="fas fa-check-circle text-emerald-500 text-sm"></i>
                                        <span>Max Warehouses: <strong class="text-slate-900">{{ $plan->max_warehouses ?: 'Unlimited' }}</strong></span>
                                    </div>
                                    <div class="flex items-center gap-2.5">
                                        <i class="fas fa-check-circle text-emerald-500 text-sm"></i>
                                        <span>Product Catalog: <strong class="text-slate-900">{{ $plan->max_products ?: 'Unlimited' }}</strong></span>
                                    </div>
                                    <div class="flex items-center gap-2.5">
                                        <i class="fas fa-check-circle text-emerald-500 text-sm"></i>
                                        <span>Isolated PostgreSQL Tenant Database</span>
                                    </div>
                                    <div class="flex items-center gap-2.5">
                                        <i class="fas fa-check-circle text-emerald-500 text-sm"></i>
                                        <span>Full Double-Entry General Ledger</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-8">
                                <a href="{{ route('client.login') }}" class="w-full block text-center py-3 px-4 rounded-xl text-xs font-bold {{ $loop->iteration === 2 ? 'bg-blue-600 hover:bg-blue-700 text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200' }} transition-colors">
                                    Select {{ $plan->name }}
                                </a>
                            </div>
                        </div>
                    @endforeach
                @else
                    <!-- Default Curated Fallback Plans -->
                    <div class="rounded-2xl p-8 bg-white border border-slate-200 shadow-sm flex flex-col justify-between">
                        <div>
                            <h3 class="text-xl font-bold text-slate-900">Retail Starter</h3>
                            <p class="text-xs text-slate-500 mt-2">Single retail counter with essential POS and inventory.</p>
                            <div class="mt-6 mb-6">
                                <span class="text-4xl font-extrabold text-slate-900 font-mono">
                                    <span x-text="billingAnnual ? '৳ 1,600' : '৳ 2,000'">৳ 2,000</span>
                                </span>
                                <span class="text-xs text-slate-500 font-medium">/ month</span>
                            </div>
                            <div class="space-y-3 pt-6 border-t border-slate-100 text-xs text-slate-600">
                                <div class="flex items-center gap-2.5"><i class="fas fa-check-circle text-emerald-500"></i> Up to 3 Cashiers</div>
                                <div class="flex items-center gap-2.5"><i class="fas fa-check-circle text-emerald-500"></i> 1 Warehouse / Outlet</div>
                                <div class="flex items-center gap-2.5"><i class="fas fa-check-circle text-emerald-500"></i> Standard Thermal Invoicing</div>
                                <div class="flex items-center gap-2.5"><i class="fas fa-check-circle text-emerald-500"></i> Isolated PostgreSQL DB</div>
                            </div>
                        </div>
                        <div class="mt-8">
                            <a href="{{ route('client.login') }}" class="w-full block text-center py-3 px-4 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 transition-colors">
                                Get Started
                            </a>
                        </div>
                    </div>

                    <div class="rounded-2xl p-8 bg-white border-2 border-blue-500 ring-2 ring-blue-500/20 shadow-xl relative flex flex-col justify-between">
                        <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-4 py-1 rounded-full bg-blue-600 text-white text-[11px] font-extrabold uppercase tracking-wider shadow-sm">
                            Most Popular Tier
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-slate-900">Business Professional</h3>
                            <p class="text-xs text-slate-500 mt-2">Multi-branch operations with full accounting and payroll.</p>
                            <div class="mt-6 mb-6">
                                <span class="text-4xl font-extrabold text-slate-900 font-mono">
                                    <span x-text="billingAnnual ? '৳ 4,000' : '৳ 5,000'">৳ 5,000</span>
                                </span>
                                <span class="text-xs text-slate-500 font-medium">/ month</span>
                            </div>
                            <div class="space-y-3 pt-6 border-t border-slate-100 text-xs text-slate-600">
                                <div class="flex items-center gap-2.5"><i class="fas fa-check-circle text-emerald-500"></i> Up to 15 Users & Staff</div>
                                <div class="flex items-center gap-2.5"><i class="fas fa-check-circle text-emerald-500"></i> 5 Warehouses / Branches</div>
                                <div class="flex items-center gap-2.5"><i class="fas fa-check-circle text-emerald-500"></i> Double-Entry General Ledger</div>
                                <div class="flex items-center gap-2.5"><i class="fas fa-check-circle text-emerald-500"></i> Automated Daily Cloud Backup</div>
                            </div>
                        </div>
                        <div class="mt-8">
                            <a href="{{ route('client.login') }}" class="w-full block text-center py-3 px-4 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-xs transition-colors">
                                Select Professional
                            </a>
                        </div>
                    </div>

                    <div class="rounded-2xl p-8 bg-white border border-slate-200 shadow-sm flex flex-col justify-between">
                        <div>
                            <h3 class="text-xl font-bold text-slate-900">Corporate Enterprise</h3>
                            <p class="text-xs text-slate-500 mt-2">Nationwide retail chains, wholesale distribution, and APIs.</p>
                            <div class="mt-6 mb-6">
                                <span class="text-4xl font-extrabold text-slate-900 font-mono">
                                    <span x-text="billingAnnual ? '৳ 8,000' : '৳ 10,000'">৳ 10,000</span>
                                </span>
                                <span class="text-xs text-slate-500 font-medium">/ month</span>
                            </div>
                            <div class="space-y-3 pt-6 border-t border-slate-100 text-xs text-slate-600">
                                <div class="flex items-center gap-2.5"><i class="fas fa-check-circle text-emerald-500"></i> Unlimited Users & Outlets</div>
                                <div class="flex items-center gap-2.5"><i class="fas fa-check-circle text-emerald-500"></i> Unlimited Warehouses</div>
                                <div class="flex items-center gap-2.5"><i class="fas fa-check-circle text-emerald-500"></i> REST APIs & Webhook Gateway</div>
                                <div class="flex items-center gap-2.5"><i class="fas fa-check-circle text-emerald-500"></i> Priority 24/7 SLA Engineering</div>
                            </div>
                        </div>
                        <div class="mt-8">
                            <a href="{{ route('client.login') }}" class="w-full block text-center py-3 px-4 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 transition-colors">
                                Contact Enterprise Sales
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <!-- SECTION: FAQ Accordion -->
    <section id="faq" class="py-20 lg:py-28 bg-white border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14">
                <span class="text-xs uppercase font-extrabold tracking-widest text-slate-700 px-3 py-1 rounded-full bg-slate-100 border border-slate-200">
                    Frequently Asked Questions
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mt-4 tracking-tight">
                    Frequently Asked Questions
                </h2>
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-slate-50 overflow-hidden">
                    <button @click="openFaq = (openFaq === 1 ? null : 1)" class="w-full px-6 py-4 text-left font-bold text-slate-900 flex items-center justify-between text-sm">
                        <span>How is multi-tenant database isolation architected?</span>
                        <i class="fas fa-chevron-down text-xs text-slate-400 transition-transform duration-200" :class="openFaq === 1 ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="openFaq === 1" x-cloak class="px-6 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-100 pt-3">
                        Every tenant is provisioned an isolated PostgreSQL database. Connection switching occurs at runtime using domain resolution middleware, guaranteeing complete data segregation between businesses.
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 overflow-hidden">
                    <button @click="openFaq = (openFaq === 2 ? null : 2)" class="w-full px-6 py-4 text-left font-bold text-slate-900 flex items-center justify-between text-sm">
                        <span>Can we use 58mm and 80mm thermal receipt printers?</span>
                        <i class="fas fa-chevron-down text-xs text-slate-400 transition-transform duration-200" :class="openFaq === 2 ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="openFaq === 2" x-cloak class="px-6 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-100 pt-3">
                        Yes. Our receipt formatting engine renders responsive thermal output optimized for both standard 58mm and 80mm ESC/POS hardware, with barcode headers and configurable store footers.
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 overflow-hidden">
                    <button @click="openFaq = (openFaq === 3 ? null : 3)" class="w-full px-6 py-4 text-left font-bold text-slate-900 flex items-center justify-between text-sm">
                        <span>How are Bangladesh mobile numbers validated?</span>
                        <i class="fas fa-chevron-down text-xs text-slate-400 transition-transform duration-200" :class="openFaq === 3 ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="openFaq === 3" x-cloak class="px-6 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-100 pt-3">
                        All Bangladesh numbers entered as +880..., 880..., or with dashes/spaces are automatically normalized to the canonical 11-digit 01XXXXXXXXX format before checking uniqueness, eliminating duplicate customer accounts.
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 overflow-hidden">
                    <button @click="openFaq = (openFaq === 4 ? null : 4)" class="w-full px-6 py-4 text-left font-bold text-slate-900 flex items-center justify-between text-sm">
                        <span>Does the system support automated double-entry ledger posting?</span>
                        <i class="fas fa-chevron-down text-xs text-slate-400 transition-transform duration-200" :class="openFaq === 4 ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="openFaq === 4" x-cloak class="px-6 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-100 pt-3">
                        Yes. Every checkout, refund, and purchase automatically dispatches accounting actions that generate balanced double-entry vouchers with corresponding general ledger postings.
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 overflow-hidden">
                    <button @click="openFaq = (openFaq === 5 ? null : 5)" class="w-full px-6 py-4 text-left font-bold text-slate-900 flex items-center justify-between text-sm">
                        <span>Can we integrate bKash and local digital payments at the POS counter?</span>
                        <i class="fas fa-chevron-down text-xs text-slate-400 transition-transform duration-200" :class="openFaq === 5 ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="openFaq === 5" x-cloak class="px-6 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-100 pt-3">
                        Yes. Cashiers can initiate split payments with bKash dynamic QR generation, Nagad, bank POS terminals, or customer store credit wallet balances.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Enterprise Corporate Footer -->
    <footer class="bg-slate-900 text-slate-400 text-xs py-14 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
                <div class="md:col-span-1">
                    <span class="text-base font-black text-white flex items-center gap-2 mb-3">
                        <i class="fas fa-layer-group text-brand-400"></i>
                        {{ $brandName }}
                    </span>
                    <p class="text-slate-400 leading-relaxed mb-4">
                        Enterprise Multi-Tenant Modular Monolith ERP & Intelligent POS Ecosystem engineered for high availability and performance.
                    </p>
                    <p class="text-[11px] text-slate-400">Developed with Laravel 12 & PostgreSQL.</p>
                </div>

                <div>
                    <h4 class="text-white font-bold text-xs uppercase tracking-wider mb-4">Core Modules</h4>
                    <ul class="space-y-2 text-slate-400">
                        <li><a href="#interactive-demo" class="hover:text-white transition-colors">Point of Sale (POS)</a></li>
                        <li><a href="#modules" class="hover:text-white transition-colors">Multi-Warehouse Inventory</a></li>
                        <li><a href="#modules" class="hover:text-white transition-colors">Double-Entry Accounting</a></li>
                        <li><a href="#modules" class="hover:text-white transition-colors">Procurement & Payables</a></li>
                        <li><a href="#modules" class="hover:text-white transition-colors">CRM & Loyalty Wallet</a></li>
                        <li><a href="#modules" class="hover:text-white transition-colors">HRM & Commissions</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-white font-bold text-xs uppercase tracking-wider mb-4">Platform Links</h4>
                    <ul class="space-y-2 text-slate-400">
                        <li><a href="{{ route('client.login') }}" class="hover:text-white transition-colors">Client Workspace Login</a></li>
                        <li><a href="{{ route('super-admin.login') }}" class="hover:text-white transition-colors">Super Admin Control</a></li>
                        <li><a href="#pricing" class="hover:text-white transition-colors">Subscription Pricing</a></li>
                        <li><a href="#architecture" class="hover:text-white transition-colors">Architecture Overview</a></li>
                        <li><a href="{{ route('health') }}" class="hover:text-white transition-colors">Cluster Health Status</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-white font-bold text-xs uppercase tracking-wider mb-4">Engineering & Support</h4>
                    <p class="text-slate-400 mb-2">Need enterprise onboarding or customized modules?</p>
                    @if(!empty($supportEmail))
                        <p class="text-white font-semibold mb-1"><i class="fas fa-envelope text-brand-400 mr-1.5"></i> {{ $supportEmail }}</p>
                    @endif
                    @if(!empty($supportPhone))
                        <p class="text-white font-semibold"><i class="fas fa-phone text-brand-400 mr-1.5"></i> {{ $supportPhone }}</p>
                    @endif
                </div>
            </div>

            <div class="pt-8 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-4 text-[11px] text-slate-400">
                <p>&copy; {{ date('Y') }} {{ $brandName }}. All rights reserved.</p>
                <div class="flex items-center gap-4">
                    <span>JoypurHost & JoypurColo Infrastructure</span>
                    <span>•</span>
                    <span class="text-emerald-400 flex items-center gap-1"><i class="fas fa-check-circle"></i> Systems Operational</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Back to Top Floating Button -->
    <button x-show="showBackToTop"
            x-cloak
            @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            class="fixed bottom-6 right-6 z-40 p-3 rounded-xl bg-blue-600 text-white shadow-lg hover:bg-blue-700 transition-all text-xs font-bold flex items-center justify-center"
            aria-label="Back to top">
        <i class="fas fa-arrow-up"></i>
    </button>

</body>
</html>
