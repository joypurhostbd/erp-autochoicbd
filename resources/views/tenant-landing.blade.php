<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Cache Control: Browser cache expires after 10 minutes -->
    <meta http-equiv="Cache-Control" content="max-age=600, must-revalidate, public">
    <meta http-equiv="Pragma" content="public">
    <meta http-equiv="Expires" content="{{ gmdate('D, d M Y H:i:s', time() + 600) }} GMT">
    
    <title>{{ $storeName ?: $tenantName ?? 'Store Portal' }} — {{ config('app.name', 'MaccPro POS') }}</title>
    <meta name="description" content="Official Point of Sale and Operations Portal for {{ $storeName ?: $tenantName ?? 'Business' }}. Fast checkouts, real-time inventory, and customer rewards.">
    
    <!-- Google Fonts: Plus Jakarta Sans, Inter, & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    
    <!-- Icons & Stylesheets -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/tailwind.min.css') : asset('css/tailwind.min.css') }}">
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/custom.css') : asset('css/custom.css') }}">

    <style>
        .shadow-soft-xs { box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04); }
        .shadow-soft-sm { box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05); }
        .shadow-soft-md { box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06); }
        .shadow-soft-lg { box-shadow: 0 10px 25px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -2px rgba(0, 0, 0, 0.04); }
        .shadow-soft-xl { box-shadow: 0 20px 35px -5px rgba(0, 0, 0, 0.09), 0 10px 10px -5px rgba(0, 0, 0, 0.03); }
    </style>
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Modern High-End ERP Radial Mesh Background */
        .enterprise-mesh {
            background-color: #f8fafc;
            background-image: 
                radial-gradient(at 15% 15%, rgba(37, 99, 235, 0.07) 0px, transparent 45%),
                radial-gradient(at 85% 20%, rgba(99, 102, 241, 0.06) 0px, transparent 45%),
                radial-gradient(at 50% 80%, rgba(16, 185, 129, 0.04) 0px, transparent 45%),
                linear-gradient(to right, rgba(226, 232, 240, 0.6) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(226, 232, 240, 0.6) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 100% 100%, 48px 48px, 48px 48px;
        }

        .card-command {
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03), 0 4px 12px -2px rgba(15, 23, 42, 0.04);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-command:hover {
            border-color: rgba(59, 130, 246, 0.4);
            box-shadow: 0 16px 32px -6px rgba(15, 23, 42, 0.08), 0 4px 12px -2px rgba(59, 130, 246, 0.1);
            transform: translateY(-3px);
        }

        .card-command-primary {
            background: linear-gradient(135deg, #ffffff 0%, #f0f7ff 100%);
            border: 1px solid rgba(147, 197, 253, 0.85);
            box-shadow: 0 4px 20px -2px rgba(37, 99, 235, 0.12);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-command-primary:hover {
            border-color: rgba(37, 99, 235, 0.7);
            box-shadow: 0 20px 38px -6px rgba(37, 99, 235, 0.2), 0 6px 16px -2px rgba(37, 99, 235, 0.15);
            transform: translateY(-4px);
        }

        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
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
<body class="bg-slate-50 text-slate-800 font-sans antialiased overflow-x-hidden selection:bg-blue-600 selection:text-white" 
      x-data="{ 
          mobileMenuOpen: false, 
          currentTime: '',
          initClock() {
              const update = () => {
                  const now = new Date();
                  this.currentTime = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
              };
              update();
              setInterval(update, 1000);
          }
      }"
      x-init="initClock(); window.addEventListener('keydown', (e) => {
          if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
              e.preventDefault();
              window.location.href = '{{ url('/pos') }}';
          }
      });">

    <!-- Top Store Announcement & Operational Status Strip -->
    <div class="bg-slate-950 text-slate-300 border-b border-slate-800/80 text-xs py-2 px-4 sm:px-6">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2.5 text-center sm:text-left">
            <!-- Left: Terminal Status & Live Clock -->
            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2.5 sm:gap-3">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 shadow-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse mr-1.5"></span> Live Terminal
                </span>
                <span class="text-slate-300 font-medium text-[11px] sm:text-xs">Cash Register & POS Engine Active</span>
                
                <span class="text-slate-700 hidden md:inline">•</span>
                <span class="text-slate-400 font-mono text-[11px] hidden md:flex items-center gap-1.5">
                    <i class="far fa-clock text-blue-400 text-xs"></i>
                    <span x-text="currentTime || 'Live Clock'"></span>
                </span>

                @if(!empty($storeBusinessHours))
                    <span class="text-slate-700 hidden lg:inline">•</span>
                    <span class="text-slate-400 hidden lg:inline text-[11px]"><i class="fas fa-calendar-alt text-amber-400 mr-1 text-xs"></i> {{ $storeBusinessHours }}</span>
                @endif
            </div>

            <!-- Right: Store Hotline & Support Email -->
            <div class="flex items-center justify-center gap-3.5 text-slate-300 text-[11px] font-medium">
                @if(!empty($storePhone))
                    <a href="tel:{{ $storePhone }}" class="hover:text-white transition-colors flex items-center gap-1.5 bg-slate-900/80 px-2.5 py-1 rounded-md border border-slate-800 hover:border-slate-700">
                        <i class="fas fa-phone-alt text-blue-400 text-[10px]"></i>
                        <span>{{ $storePhone }}</span>
                    </a>
                @endif
                @if(!empty($storeEmail))
                    <a href="mailto:{{ $storeEmail }}" class="hover:text-white transition-colors flex items-center gap-1.5 bg-slate-900/80 px-2.5 py-1 rounded-md border border-slate-800 hover:border-slate-700">
                        <i class="fas fa-envelope text-blue-400 text-[10px]"></i>
                        <span>{{ $storeEmail }}</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- Header & Navigation Bar (Glassmorphic Sticky) -->
    <header class="sticky top-0 z-50 bg-white/90 backdrop-blur-xl border-b border-slate-200/80 shadow-xs transition-all">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <!-- Store Brand Logo & Identity -->
                <a href="{{ url('/') }}" class="flex items-center gap-3.5 group">
                    @if(!empty($storeLogoUrl))
                        <img src="{{ $storeLogoUrl }}" alt="{{ $storeName ?: $tenantName }}" class="h-10 w-auto max-w-[190px] object-contain object-left transition-transform group-hover:scale-105">
                    @else
                        <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-blue-600 via-indigo-600 to-blue-500 flex items-center justify-center text-white shadow-md shadow-blue-500/25 group-hover:shadow-blue-500/40 transition-all font-black text-lg border border-blue-400/30">
                            {{ substr($storeName ?: $tenantName ?? 'S', 0, 1) }}
                        </div>
                    @endif
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xl font-black tracking-tight text-slate-900 group-hover:text-blue-600 transition-colors">{{ ($storeName ?? null) ?: ($tenantName ?? 'POS System') }}</span>
                            <span class="text-[10px] uppercase font-extrabold tracking-wider px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Store Active
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 font-medium hidden sm:block">{{ ($storeTagline ?? null) ?: 'Enterprise Retail & POS Operations' }}</p>
                    </div>
                </a>

                <!-- Desktop Navigation Links -->
                <nav class="hidden lg:flex items-center gap-7 text-sm font-semibold text-slate-600">
                    <a href="#quick-launch" class="hover:text-blue-600 transition-colors py-1.5 px-1 relative">
                        <span>Command Center</span>
                    </a>
                    <a href="#terminal" class="hover:text-blue-600 transition-colors py-1.5 px-1">
                        <span>Live Terminal</span>
                    </a>
                    <a href="#workflow" class="hover:text-blue-600 transition-colors py-1.5 px-1">
                        <span>Checkout Flow</span>
                    </a>
                    <a href="#features" class="hover:text-blue-600 transition-colors py-1.5 px-1">
                        <span>ERP Services</span>
                    </a>
                    <a href="#contact" class="hover:text-blue-600 transition-colors py-1.5 px-1">
                        <span>Store Details</span>
                    </a>
                </nav>

                <!-- Desktop Action Buttons -->
                <div class="hidden md:flex items-center gap-3">
                    <a href="{{ url('/pos') }}" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-600/20 hover:shadow-lg hover:shadow-blue-600/30 hover:-translate-y-0.5 transition-all flex items-center gap-2.5 group">
                        <i class="fas fa-cash-register text-xs group-hover:rotate-6 transition-transform"></i>
                        <span>Launch POS Terminal</span>
                        <span class="text-[10px] font-mono font-semibold bg-blue-500/50 px-1.5 py-0.5 rounded text-blue-100 hidden xl:inline">Ctrl+P</span>
                    </a>
                    <a href="{{ route('tenant.login') }}" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200/90 transition-all flex items-center gap-2">
                        <i class="fas fa-user-shield text-slate-500 text-xs"></i>
                        <span>Staff Login</span>
                    </a>
                </div>

                <!-- Mobile Menu Toggle Button -->
                <button @click="mobileMenuOpen = !mobileMenuOpen" 
                        class="lg:hidden p-2.5 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200 transition-colors focus:outline-hidden focus:ring-2 focus:ring-blue-500" 
                        aria-label="Toggle navigation menu">
                    <i class="fas fa-bars text-lg" x-show="!mobileMenuOpen"></i>
                    <i class="fas fa-times text-lg" x-show="mobileMenuOpen" x-cloak></i>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer Navigation -->
        <div x-show="mobileMenuOpen" 
             x-cloak 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="lg:hidden bg-white/98 backdrop-blur-xl border-b border-slate-200 px-5 pt-3 pb-6 space-y-2 shadow-xl">
            <a @click="mobileMenuOpen = false" href="#quick-launch" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition-colors">
                <i class="fas fa-desktop text-xs text-slate-400 w-5"></i>
                <span>Command Center</span>
            </a>
            <a @click="mobileMenuOpen = false" href="#terminal" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition-colors">
                <i class="fas fa-cash-register text-xs text-slate-400 w-5"></i>
                <span>Live Terminal</span>
            </a>
            <a @click="mobileMenuOpen = false" href="#workflow" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition-colors">
                <i class="fas fa-stream text-xs text-slate-400 w-5"></i>
                <span>Checkout Flow</span>
            </a>
            <a @click="mobileMenuOpen = false" href="#features" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition-colors">
                <i class="fas fa-layer-group text-xs text-slate-400 w-5"></i>
                <span>ERP Services</span>
            </a>
            <a @click="mobileMenuOpen = false" href="#contact" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition-colors">
                <i class="fas fa-map-marker-alt text-xs text-slate-400 w-5"></i>
                <span>Store Details & Contact</span>
            </a>
            <div class="pt-3 border-t border-slate-100 space-y-2.5">
                <a href="{{ url('/pos') }}" class="flex items-center justify-center gap-2 text-center w-full py-3 rounded-xl text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/25 transition-all">
                    <i class="fas fa-cash-register"></i>
                    <span>Launch POS Terminal</span>
                </a>
                <a href="{{ route('tenant.login') }}" class="flex items-center justify-center gap-2 text-center w-full py-2.5 rounded-xl text-sm font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-all">
                    <i class="fas fa-user-shield text-slate-500"></i>
                    <span>Staff Login</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Retail Operations Command Center Hero -->
    <section id="quick-launch" class="relative enterprise-mesh pt-12 pb-16 lg:pt-16 lg:pb-24 border-b border-slate-200/90 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <!-- Header Text & Pill -->
            <div class="text-center max-w-4xl mx-auto mb-10 lg:mb-14">
                <!-- Status Pill -->
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-blue-50/80 border border-blue-200/80 text-xs font-bold text-blue-800 shadow-xs mb-6 backdrop-blur-xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Store Gateway • Multi-Tenant POS Engine</span>
                </div>

                <!-- Headline -->
                <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-slate-900 leading-[1.12] mb-5">
                    Welcome to <span class="bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 bg-clip-text text-transparent">{{ ($storeName ?? null) ?: ($tenantName ?? 'Store') }}</span>
                </h1>

                <!-- Subtitle -->
                <p class="text-base sm:text-lg lg:text-xl text-slate-600 max-w-2xl mx-auto font-normal leading-relaxed">
                    {{ ($storeTagline ?? null) ?: 'Streamline retail checkouts, barcode billing, multi-warehouse stock, and customer loyalty rewards.' }}
                </p>
            </div>

            <!-- Dynamic Operational Metrics / KPI Strip -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 max-w-5xl mx-auto mb-10 lg:mb-12">
                <div class="p-4 rounded-xl bg-white/90 border border-slate-200/90 shadow-soft-xs flex items-center gap-3.5 backdrop-blur-xs">
                    <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-base border border-blue-100 shrink-0">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500 font-medium">Barcode Speed</div>
                        <div class="text-base sm:text-lg font-black text-slate-900 font-mono tracking-tight">&lt; 0.8s Scan</div>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-white/90 border border-slate-200/90 shadow-soft-xs flex items-center gap-3.5 backdrop-blur-xs">
                    <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-base border border-emerald-100 shrink-0">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500 font-medium">Double-Entry</div>
                        <div class="text-base sm:text-lg font-black text-slate-900 font-mono tracking-tight">100% Audit</div>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-white/90 border border-slate-200/90 shadow-soft-xs flex items-center gap-3.5 backdrop-blur-xs">
                    <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-base border border-indigo-100 shrink-0">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500 font-medium">Payment Tender</div>
                        <div class="text-base sm:text-lg font-black text-slate-900 tracking-tight">Multi-Split</div>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-white/90 border border-slate-200/90 shadow-soft-xs flex items-center gap-3.5 backdrop-blur-xs">
                    <div class="w-10 h-10 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center font-bold text-base border border-purple-100 shrink-0">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500 font-medium">Database Security</div>
                        <div class="text-base sm:text-lg font-black text-slate-900 tracking-tight">PostgreSQL</div>
                    </div>
                </div>
            </div>

            <!-- 4 Touch-Friendly Modern Action Launchers -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6 max-w-6xl mx-auto">
                <!-- Card 1: Launch POS Terminal (Primary Action) -->
                <a href="{{ url('/pos') }}" class="card-command-primary p-6 rounded-2xl flex flex-col justify-between group">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-xl bg-blue-600 text-white flex items-center justify-center text-xl shadow-md shadow-blue-500/30 group-hover:scale-105 transition-transform">
                                <i class="fas fa-cash-register"></i>
                            </div>
                            <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-full bg-blue-100/80 text-blue-800 border border-blue-200">
                                Primary App
                            </span>
                        </div>
                        <h3 class="text-lg font-extrabold text-slate-900 mb-1.5 flex items-center justify-between">
                            <span>POS Terminal</span>
                            <i class="fas fa-arrow-right text-xs text-blue-600 group-hover:translate-x-1 transition-transform"></i>
                        </h3>
                        <p class="text-xs text-slate-600 leading-relaxed font-normal">
                            Open sales register, scan optical barcodes, take split tenders, and print 58/80mm receipts.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-blue-100/90 flex items-center justify-between text-xs font-bold text-blue-600">
                        <span class="flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                            Launch Register
                        </span>
                        <span class="text-[10px] font-mono bg-white text-blue-700 px-2 py-0.5 rounded-md border border-blue-200 shadow-2xs">Ctrl+P</span>
                    </div>
                </a>

                <!-- Card 2: Staff Login -->
                <a href="{{ route('tenant.login') }}" class="card-command p-6 rounded-2xl flex flex-col justify-between group">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-800 flex items-center justify-center text-xl border border-slate-200/90 group-hover:bg-slate-900 group-hover:text-white transition-colors">
                                <i class="fas fa-user-lock"></i>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                                Shift Lock
                            </span>
                        </div>
                        <h3 class="text-lg font-extrabold text-slate-900 mb-1.5 flex items-center justify-between">
                            <span>Staff & Shift Login</span>
                            <i class="fas fa-arrow-right text-xs text-slate-400 group-hover:text-slate-800 group-hover:translate-x-1 transition-all"></i>
                        </h3>
                        <p class="text-xs text-slate-500 leading-relaxed font-normal">
                            Authenticate cashier shifts, track sales commissions, and reconcile cash drawer balances.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-slate-700">
                        <span>Access Shift</span>
                        <span class="text-[10px] bg-slate-100 text-slate-600 px-2 py-0.5 rounded-md border border-slate-200/70">Secure 2FA</span>
                    </div>
                </a>

                <!-- Card 3: Store Dashboard -->
                <a href="{{ url('/dashboard') }}" class="card-command p-6 rounded-2xl flex flex-col justify-between group">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl border border-purple-200/80 group-hover:bg-purple-600 group-hover:text-white transition-colors">
                                <i class="fas fa-chart-pie"></i>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200">
                                Analytics
                            </span>
                        </div>
                        <h3 class="text-lg font-extrabold text-slate-900 mb-1.5 flex items-center justify-between">
                            <span>Store Dashboard</span>
                            <i class="fas fa-arrow-right text-xs text-purple-400 group-hover:text-purple-600 group-hover:translate-x-1 transition-all"></i>
                        </h3>
                        <p class="text-xs text-slate-500 leading-relaxed font-normal">
                            Analyze daily sales, monitor low stock alerts, view financial ledgers, and manage orders.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-purple-600">
                        <span>View Analytics</span>
                        <span class="text-[10px] bg-purple-50 text-purple-700 px-2 py-0.5 rounded-md border border-purple-200/70">Real-time</span>
                    </div>
                </a>

                <!-- Card 4: Customer Wallet & Credit -->
                <a href="{{ route('tenant.login') }}" class="card-command p-6 rounded-2xl flex flex-col justify-between group">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl border border-amber-200/80 group-hover:bg-amber-600 group-hover:text-white transition-colors">
                                <i class="fas fa-wallet"></i>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                                Rewards
                            </span>
                        </div>
                        <h3 class="text-lg font-extrabold text-slate-900 mb-1.5 flex items-center justify-between">
                            <span>Customer Wallet</span>
                            <i class="fas fa-arrow-right text-xs text-amber-400 group-hover:text-amber-600 group-hover:translate-x-1 transition-all"></i>
                        </h3>
                        <p class="text-xs text-slate-500 leading-relaxed font-normal">
                            Look up customer store credit, loyalty points redemption, and settle customer due balances.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-amber-600">
                        <span>Check Balance</span>
                        <span class="text-[10px] bg-amber-50 text-amber-700 px-2 py-0.5 rounded-md border border-amber-200/70">Loyalty Hub</span>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- Interactive 3-Step Checkout Flow Simulation Section -->
    <section id="workflow" class="py-16 lg:py-24 bg-white border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-14">
                <span class="text-xs uppercase font-extrabold tracking-widest text-blue-700 bg-blue-50 px-3 py-1 rounded-full border border-blue-200/80">
                    Checkout Workflow
                </span>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-slate-900 mt-3.5 tracking-tight">
                    High-Velocity Point of Sale Architecture
                </h2>
                <p class="text-slate-500 text-sm sm:text-base mt-2.5">
                    Engineered for sub-second checkout cycles and instant financial ledger synchronization.
                </p>
            </div>

            <!-- 3 Modern Step Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 max-w-6xl mx-auto">
                <!-- Step 1 -->
                <div class="relative p-6 lg:p-7 rounded-2xl bg-slate-50/80 border border-slate-200/80 shadow-soft-xs hover:shadow-soft-md transition-all">
                    <div class="flex items-center justify-between mb-5">
                        <div class="w-12 h-12 rounded-xl bg-blue-600 text-white flex items-center justify-center font-black text-lg shadow-md shadow-blue-500/20">
                            1
                        </div>
                        <span class="text-[11px] font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-full border border-blue-200/60">
                            Scan & Lookup
                        </span>
                    </div>
                    <h3 class="text-base lg:text-lg font-bold text-slate-900 mb-2">Instant Barcode & Serial Search</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Continuous optical or USB scanner input. Automatic cart additions with dynamic price-tier calculations, warranty serial tracking, and stock checks.
                    </p>
                    <div class="mt-5 pt-4 border-t border-slate-200/60 flex items-center gap-2 text-[11px] font-mono text-slate-600">
                        <i class="fas fa-check-circle text-emerald-500"></i>
                        <span>Zero lag response (&lt;50ms)</span>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="relative p-6 lg:p-7 rounded-2xl bg-slate-50/80 border border-slate-200/80 shadow-soft-xs hover:shadow-soft-md transition-all">
                    <div class="flex items-center justify-between mb-5">
                        <div class="w-12 h-12 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-black text-lg shadow-md shadow-indigo-500/20">
                            2
                        </div>
                        <span class="text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded-full border border-indigo-200/60">
                            Split Payment
                        </span>
                    </div>
                    <h3 class="text-base lg:text-lg font-bold text-slate-900 mb-2">Multi-Tender Gateway</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Accept split tenders in a single ticket: Cash drawer change calculation, bKash tokenized payment, Nagad, POS card swiper, and Customer Store Credit.
                    </p>
                    <div class="mt-5 pt-4 border-t border-slate-200/60 flex items-center gap-2 text-[11px] font-mono text-slate-600">
                        <i class="fas fa-check-circle text-emerald-500"></i>
                        <span>Auto coupon & promo validation</span>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="relative p-6 lg:p-7 rounded-2xl bg-slate-50/80 border border-slate-200/80 shadow-soft-xs hover:shadow-soft-md transition-all">
                    <div class="flex items-center justify-between mb-5">
                        <div class="w-12 h-12 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-black text-lg shadow-md shadow-emerald-500/20">
                            3
                        </div>
                        <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200/60">
                            Receipt & Sync
                        </span>
                    </div>
                    <h3 class="text-base lg:text-lg font-bold text-slate-900 mb-2">Thermal Print & Double-Entry</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Instant 58mm or 80mm ESC/POS thermal receipt printing with barcode, VAT invoice, and automated debit/credit entry in general ledger accounts.
                    </p>
                    <div class="mt-5 pt-4 border-t border-slate-200/60 flex items-center gap-2 text-[11px] font-mono text-slate-600">
                        <i class="fas fa-check-circle text-emerald-500"></i>
                        <span>Auto ledger post & stock deduction</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Live Terminal Status & Capabilities Section -->
    <section id="terminal" class="py-16 lg:py-24 bg-slate-50/70 border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-6xl mx-auto rounded-3xl bg-white border border-slate-200/90 shadow-soft-lg p-6 sm:p-8 lg:p-12">
                <!-- Section Header Row -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-6 sm:pb-8 border-b border-slate-200/80">
                    <div>
                        <span class="text-xs font-extrabold uppercase tracking-wider text-blue-700 bg-blue-50 px-3 py-1 rounded-full border border-blue-200/80">
                            Cashier Operations Matrix
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-2.5">Active Store Terminal Capabilities</h2>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1">Ready-to-use cashier features optimized for daily retail operations.</p>
                    </div>
                    <a href="{{ url('/pos') }}" class="w-full sm:w-auto px-6 py-3 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/20 hover:shadow-lg transition-all flex items-center justify-center gap-2">
                        <i class="fas fa-cash-register"></i>
                        <span>Enter Sales Register</span>
                    </a>
                </div>

                <!-- 6 Store Operational Matrix Items -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6 mt-8">
                    <!-- Item 1 -->
                    <div class="p-5 sm:p-6 rounded-2xl bg-slate-50/70 border border-slate-200/80 hover:bg-white hover:border-blue-300 hover:shadow-soft-md transition-all group">
                        <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold mb-4 border border-blue-100 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                            <i class="fas fa-barcode text-lg"></i>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 mb-1.5">Instant Barcode Scanning</h4>
                        <p class="text-xs text-slate-500 leading-relaxed font-normal">
                            Continuous optical or USB scanner input with auto-add to cart, quick-keys, and auditory sound signals.
                        </p>
                    </div>

                    <!-- Item 2 -->
                    <div class="p-5 sm:p-6 rounded-2xl bg-slate-50/70 border border-slate-200/80 hover:bg-white hover:border-emerald-300 hover:shadow-soft-md transition-all group">
                        <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold mb-4 border border-emerald-100 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                            <i class="fas fa-credit-card text-lg"></i>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 mb-1.5">Split Payment Engine</h4>
                        <p class="text-xs text-slate-500 leading-relaxed font-normal">
                            Accept Cash, bKash tokenize, Nagad, Card POS, and Customer Store Credit in a single ticket.
                        </p>
                    </div>

                    <!-- Item 3 -->
                    <div class="p-5 sm:p-6 rounded-2xl bg-slate-50/70 border border-slate-200/80 hover:bg-white hover:border-amber-300 hover:shadow-soft-md transition-all group">
                        <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold mb-4 border border-amber-100 group-hover:bg-amber-600 group-hover:text-white transition-colors">
                            <i class="fas fa-print text-lg"></i>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 mb-1.5">Thermal Receipt Printing</h4>
                        <p class="text-xs text-slate-500 leading-relaxed font-normal">
                            Auto-cut 58mm and 80mm thermal receipts with store logo, VAT/tax lines, and warranty barcodes.
                        </p>
                    </div>

                    <!-- Item 4 -->
                    <div class="p-5 sm:p-6 rounded-2xl bg-slate-50/70 border border-slate-200/80 hover:bg-white hover:border-purple-300 hover:shadow-soft-md transition-all group">
                        <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold mb-4 border border-purple-100 group-hover:bg-purple-600 group-hover:text-white transition-colors">
                            <i class="fas fa-boxes-stacked text-lg"></i>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 mb-1.5">Multi-Warehouse Stock</h4>
                        <p class="text-xs text-slate-500 leading-relaxed font-normal">
                            Real-time inventory deduction with instant stock checking across all connected retail branches.
                        </p>
                    </div>

                    <!-- Item 5 -->
                    <div class="p-5 sm:p-6 rounded-2xl bg-slate-50/70 border border-slate-200/80 hover:bg-white hover:border-rose-300 hover:shadow-soft-md transition-all group">
                        <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold mb-4 border border-rose-100 group-hover:bg-rose-600 group-hover:text-white transition-colors">
                            <i class="fas fa-phone text-lg"></i>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 mb-1.5">BD Mobile Normalization</h4>
                        <p class="text-xs text-slate-500 leading-relaxed font-normal">
                            Strict 11-digit 01XXXXXXXXX formatting on customer registration, eliminating duplicate accounts.
                        </p>
                    </div>

                    <!-- Item 6 -->
                    <div class="p-5 sm:p-6 rounded-2xl bg-slate-50/70 border border-slate-200/80 hover:bg-white hover:border-indigo-300 hover:shadow-soft-md transition-all group">
                        <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold mb-4 border border-indigo-100 group-hover:bg-indigo-600 group-hover:text-white transition-colors">
                            <i class="fas fa-shield-alt text-lg"></i>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 mb-1.5">Shift Drawer Audit</h4>
                        <p class="text-xs text-slate-500 leading-relaxed font-normal">
                            Cash drawer opening balance, mid-shift payouts, end-of-day reconciliation, and manager PINs.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Store Features & Services Section -->
    <section id="features" class="py-16 lg:py-24 bg-white border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-14">
                <span class="text-xs uppercase font-extrabold tracking-widest text-slate-700 px-3 py-1 rounded-full bg-slate-100 border border-slate-200/80">
                    Store Operations
                </span>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-slate-900 mt-3.5 tracking-tight">
                    Full Retail & Wholesale Management
                </h2>
                <p class="text-slate-500 text-sm sm:text-base mt-2.5">
                    Built to manage high transactional volume with automated ledger reconciliation.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 max-w-6xl mx-auto">
                <!-- Feature 1 -->
                <div class="card-command p-7 rounded-2xl flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl mb-4 border border-blue-200/80">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 mb-2">Automated Double-Entry</h3>
                        <p class="text-xs text-slate-600 leading-relaxed font-normal">
                            Sales, customer due balance settlements, and vendor payments automatically synchronize with the general ledger without manual debit/credit posting.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100 flex items-center gap-2 text-[11px] font-semibold text-blue-700">
                        <i class="fas fa-check text-xs"></i>
                        <span>Automated Ledger Journals</span>
                    </div>
                </div>

                <!-- Feature 2 -->
                <div class="card-command p-7 rounded-2xl flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl mb-4 border border-emerald-200/80">
                            <i class="fas fa-award"></i>
                        </div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 mb-2">Customer Loyalty & Wallet</h3>
                        <p class="text-xs text-slate-600 leading-relaxed font-normal">
                            Every purchase earns customer loyalty points that can be redeemed for store credit, encouraging repeat business and customer retention.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100 flex items-center gap-2 text-[11px] font-semibold text-emerald-700">
                        <i class="fas fa-check text-xs"></i>
                        <span>Tiered Point Conversion</span>
                    </div>
                </div>

                <!-- Feature 3 -->
                <div class="card-command p-7 rounded-2xl flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl mb-4 border border-purple-200/80">
                            <i class="fas fa-database"></i>
                        </div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 mb-2">Dedicated Tenant Database</h3>
                        <p class="text-xs text-slate-600 leading-relaxed font-normal">
                            Your store's products, sales records, customer profiles, and accounting entries reside in an isolated PostgreSQL database with daily automated backups.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100 flex items-center gap-2 text-[11px] font-semibold text-purple-700">
                        <i class="fas fa-check text-xs"></i>
                        <span>Zero Data Cross-Talk</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Store Contact, Location & Hours Section -->
    <section id="contact" class="py-16 lg:py-24 bg-slate-50/80 border-b border-slate-200/80">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-white border border-slate-200/90 p-6 sm:p-8 lg:p-12 shadow-soft-md">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 lg:gap-12 items-center">
                    <!-- Left: Contact Details -->
                    <div>
                        <span class="text-xs uppercase font-extrabold tracking-widest text-blue-700 bg-blue-50 px-3 py-1 rounded-full border border-blue-200/80">
                            Store Details
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-3.5 mb-3 tracking-tight">
                            {{ ($storeName ?? null) ?: ($tenantName ?? 'Store Information') }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 mb-6 leading-relaxed font-normal">
                            {{ ($storeTagline ?? null) ?: 'Contact us for retail inquiries, bulk orders, wholesale accounts, or product warranty verification.' }}
                        </p>

                        <div class="space-y-3.5 text-xs text-slate-700">
                            @if(!empty($storeAddress))
                                <div class="flex items-start gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 text-xs">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </div>
                                    <div class="pt-0.5">
                                        <span class="font-bold text-slate-900 block text-[11px] uppercase tracking-wider text-slate-500">Address</span>
                                        <span class="text-slate-800">{{ $storeAddress }}</span>
                                    </div>
                                </div>
                            @endif

                            @if(!empty($storePhone))
                                <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                    <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 text-xs">
                                        <i class="fas fa-phone-alt"></i>
                                    </div>
                                    <div>
                                        <span class="font-bold text-slate-900 block text-[11px] uppercase tracking-wider text-slate-500">Hotline</span>
                                        <a href="tel:{{ $storePhone }}" class="hover:text-blue-600 font-bold text-slate-800 text-sm font-mono">{{ $storePhone }}</a>
                                    </div>
                                </div>
                            @endif

                            @if(!empty($storeEmail))
                                <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                    <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 text-xs">
                                        <i class="fas fa-envelope"></i>
                                    </div>
                                    <div>
                                        <span class="font-bold text-slate-900 block text-[11px] uppercase tracking-wider text-slate-500">Email</span>
                                        <a href="mailto:{{ $storeEmail }}" class="hover:text-blue-600 font-bold text-slate-800 text-xs">{{ $storeEmail }}</a>
                                    </div>
                                </div>
                            @endif

                            @if(!empty($storeBusinessHours))
                                <div class="flex items-start gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                    <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 text-xs">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div class="pt-0.5">
                                        <span class="font-bold text-slate-900 block text-[11px] uppercase tracking-wider text-slate-500">Business Hours</span>
                                        <span class="text-slate-800 font-medium">{{ $storeBusinessHours }}</span>
                                    </div>
                                </div>
                            @endif

                            <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                <div class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 text-xs">
                                    <i class="fas fa-coins"></i>
                                </div>
                                <div>
                                    <span class="font-bold text-slate-900 block text-[11px] uppercase tracking-wider text-slate-500">Primary Currency</span>
                                    <span class="font-mono font-bold text-slate-900">{{ $storeCurrency ?: 'BDT' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Quick Terminal Dispatch Card -->
                    <div class="p-6 sm:p-8 rounded-2xl bg-gradient-to-b from-slate-50 to-slate-100/80 border border-slate-200/90 shadow-soft-xs text-center">
                        <div class="w-14 h-14 rounded-2xl bg-blue-600 text-white flex items-center justify-center mx-auto text-2xl font-bold shadow-md shadow-blue-500/25 mb-4">
                            <i class="fas fa-store"></i>
                        </div>
                        <h3 class="text-lg font-extrabold text-slate-900">Start Your Sales Session</h3>
                        <p class="text-xs text-slate-500 mt-2 mb-6 leading-relaxed font-normal">
                            Authorized cashiers and store supervisors can access the sales register or management console below.
                        </p>
                        <div class="space-y-3">
                            <a href="{{ url('/pos') }}" class="w-full py-3 px-5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/25 hover:shadow-lg transition-all flex items-center justify-center gap-2">
                                <i class="fas fa-cash-register"></i>
                                <span>Launch POS Register</span>
                            </a>
                            <a href="{{ route('tenant.login') }}" class="w-full py-3 px-5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200/90 shadow-2xs transition-all flex items-center justify-center gap-2">
                                <i class="fas fa-user-lock text-slate-500"></i>
                                <span>Staff & Shift Login</span>
                            </a>
                        </div>
                        <div class="mt-5 pt-4 border-t border-slate-200/70 flex items-center justify-center gap-2 text-[11px] text-slate-500">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Shift session records encrypted</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Professional Enterprise Store Footer -->
    <footer class="bg-slate-950 text-slate-400 text-xs py-12 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row items-center justify-between gap-6 pb-8 border-b border-slate-800 text-center md:text-left">
                <div>
                    <span class="text-base font-black text-white flex items-center justify-center md:justify-start gap-2.5 mb-1.5">
                        <div class="w-6 h-6 rounded-md bg-blue-600 text-white flex items-center justify-center text-xs">
                            <i class="fas fa-store"></i>
                        </div>
                        <span>{{ ($storeName ?? null) ?: ($tenantName ?? 'Store Portal') }}</span>
                    </span>
                    <p class="text-slate-400 text-xs">{{ ($storeTagline ?? null) ?: 'Retail & Point of Sale System' }}</p>
                </div>
                <div class="flex flex-wrap items-center justify-center gap-4 text-xs font-semibold">
                    <a href="{{ url('/pos') }}" class="text-slate-300 hover:text-white transition-colors">POS Terminal</a>
                    <span class="text-slate-700 hidden sm:inline">•</span>
                    <a href="{{ route('tenant.login') }}" class="text-slate-300 hover:text-white transition-colors">Staff Login</a>
                    <span class="text-slate-700 hidden sm:inline">•</span>
                    <a href="{{ url('/dashboard') }}" class="text-slate-300 hover:text-white transition-colors">Management Dashboard</a>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-[11px] text-slate-400">
                <p>&copy; {{ date('Y') }} {{ ($storeName ?? null) ?: ($tenantName ?? 'Store') }}. All rights reserved.</p>
                <div class="flex items-center gap-4">
                    <span>Powered by MaccPro ERP Cloud</span>
                    <span>•</span>
                    <span class="text-emerald-400 flex items-center gap-1.5 font-medium"><i class="fas fa-check-circle"></i> Terminal Ready</span>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>
