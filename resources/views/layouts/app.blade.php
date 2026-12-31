<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    @php
        $tenantStorage = app(\App\Ship\Storage\Contracts\TenantStorageInterface::class);
        $hasStoreFavicon = !empty($storeFaviconPath) && ($tenantStorage->exists($storeFaviconPath) || \Illuminate\Support\Facades\Storage::disk('public')->exists($storeFaviconPath));
        $hasStoreLogo = !empty($storeLogoPath) && ($tenantStorage->exists($storeLogoPath) || \Illuminate\Support\Facades\Storage::disk('public')->exists($storeLogoPath));
    @endphp
    @if($hasStoreFavicon)
        <link rel="icon" type="image/png" href="{{ tenant_storage_url($storeFaviconPath) }}">
        <link rel="shortcut icon" href="{{ tenant_storage_url($storeFaviconPath) }}">
    @endif
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/tailwind.min.css') : asset('css/tailwind.min.css') }}">
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/app-fallback.css') : asset('css/app-fallback.css') }}">
    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script>
        // Suppress Tailwind CDN production warning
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
                            primary: {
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
                            },
                            navy: {
                                900: '#0f172a',
                                950: '#090d16',
                            }
                        },
                        fontFamily: {
                            sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                        },
                        maxWidth: {
                            '8xl': '96rem',  /* 1536px - wider main container */
                        }
                    }
                }
            };
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        
        /* Clean enterprise scrollbars */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background-color: #94a3b8;
        }

        /* Dark sidebar palette.
           Stated as plain CSS rather than relying on Tailwind arbitrary values
           (bg-[#0F172A]) and opacity modifiers (bg-slate-800/60), which only the
           Tailwind CDN JIT generates — public/css/tailwind.min.css does not
           contain them, so the rail must not depend on the CDN being reachable. */
        #sidebar {
            background-color: #0F172A;
            border-right: 1px solid rgba(51, 65, 85, 0.4);
        }
        #sidebar .sidebar-logo-wrap,
        #sidebar .sidebar-tenant,
        #sidebar .sidebar-foot {
            border-color: rgba(30, 41, 59, 0.6);
        }
        #sidebar .sidebar-tenant { background-color: rgba(15, 23, 42, 0.6); }
        /* Hover state for every nav row except the active (orange) one */
        #sidebar nav a:not(.bg-orange-500):hover,
        #sidebar nav button:not(.bg-orange-500):hover,
        #sidebar #sidebar-minimize-btn:hover {
            background-color: rgba(30, 41, 59, 0.6);
            color: #ffffff;
        }

        /* Submenu chevron: points right when collapsed, down when expanded.
           Deliberately NOT Tailwind's rotate-90 — public/css/tailwind.min.css is
           a v4 build emitting the standalone `rotate: 90deg` property while the
           CDN is v3 and emits `transform: rotate(90deg)`. Both apply and compose,
           giving 180deg (arrow points left). One rotation, stated once, here. */
        #sidebar .sidebar-chevron {
            transform: rotate(0deg);
            transition: transform 0.2s ease;
        }
        #sidebar .sidebar-chevron.is-open {
            transform: rotate(90deg);
        }

        /* Dark sidebar scrollbar */
        #sidebar nav::-webkit-scrollbar-thumb {
            background-color: #334155;
        }
        #sidebar nav::-webkit-scrollbar-thumb:hover {
            background-color: #475569;
        }
        #sidebar { scrollbar-color: #334155 transparent; }

        /* Sidebar minimize */
        #sidebar {
            transition: width 0.2s ease;
            overflow-x: hidden;
        }
        #sidebar nav a > i:first-child,
        #sidebar nav button > i:first-child {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 1.25rem;
            position: relative;
            top: 1px;
        }
        @media (min-width: 1024px) {
            #sidebar { width: 16rem; }
            #sidebar.minimized { width: 4.5rem; }
            #sidebar.minimized .sidebar-label,
            #sidebar.minimized .sidebar-section-header,
            #sidebar.minimized .sidebar-tenant { display: none !important; }
            #sidebar.minimized nav a,
            #sidebar.minimized nav button { justify-content: center; padding-left: 0.75rem; padding-right: 0.75rem; }
            #sidebar.minimized nav a i,
            #sidebar.minimized nav button i { margin-right: 0; }
            #sidebar.minimized .sidebar-logo-wrap { justify-content: center; padding-left: 0.75rem; padding-right: 0.75rem; }
            #sidebar.minimized #sidebar-minimize-btn { justify-content: center; }
            #sidebar.minimized .sidebar-toggle-icon-expand { display: inline-block; }
            #sidebar.minimized .sidebar-toggle-icon-collapse { display: none; }
            #sidebar:not(.minimized) .sidebar-toggle-icon-expand { display: none; }
            #sidebar:not(.minimized) .sidebar-toggle-icon-collapse { display: inline-block; }
            /* Wider content when sidebar minimized */
            body.sidebar-minimized .layout-container,
            body.sidebar-minimized .layout-container .max-w-8xl { max-width: 120rem; }
        }
        /* Global input field padding & border */
        input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="reset"]):not([type="file"]):not([type="image"]):not([type="hidden"]),
        textarea,
        select {
            padding: 7px 10px !important;
            font-size: 0.8125rem !important;
            line-height: 1.25rem !important;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased" data-notif-count="{{ $topbarNotificationCount ?? 0 }}">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-[#0F172A] shadow-xl transform -translate-x-full lg:translate-x-0 lg:static lg:inset-0 border-r border-slate-700/40">
            <div class="flex flex-col h-full">
                <!-- Logo -->
                <div class="flex items-center justify-between h-16 px-4 border-b border-slate-800/60 sidebar-logo-wrap shrink-0">
                    <a href="{{ route('dashboard') }}" class="text-xl font-bold text-white flex items-center min-w-0 {{ $hasStoreLogo ? 'justify-center flex-1' : '' }}">
                        @if($hasStoreLogo)
                            <img src="{{ tenant_storage_url($storeLogoPath) }}" alt="Logo" class="h-10 w-auto max-w-[160px] object-contain flex-shrink-0">
                        @else
                            <span class="w-8 h-8 mr-2 flex-shrink-0 bg-orange-500 rounded-lg flex items-center justify-center text-white shadow-sm shadow-orange-500/20">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                </svg>
                            </span>
                            <span class="sidebar-label truncate text-base">POS System</span>
                        @endif
                    </a>
                    <button type="button" onclick="toggleSidebar()" class="lg:hidden text-white hover:text-orange-100 transition-colors flex-shrink-0 p-1">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Tenant Info -->
                <div class="sidebar-tenant px-4 py-3 border-b border-slate-800/60 bg-slate-900/50 shrink-0">
                    <div class="text-xs text-orange-400 uppercase tracking-wider font-semibold">Company</div>
                    <div class="text-sm font-medium text-slate-100 mt-1 truncate">{{ $storeName ?: tenant()?->name ?: tenant('id') ?? 'Central' }}</div>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 px-3 py-4 overflow-y-auto">
                    <div class="flex flex-col gap-1">
                        @php
                            $showTenantDocumentationMenu = tenant()
                                && auth()->check()
                                && \Illuminate\Support\Facades\Route::has('documentation.index');
                        @endphp
                        <!-- Dashboard -->
                        <a href="{{ route('dashboard') }}" class="order-1 flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                            <i class="fas fa-home w-5 h-5 mr-3"></i>
                            Dashboard
                        </a>

                        @php
                            $sidebarUser = auth()->user();
                            $sidebarTenant = tenant();
                            $hasOrderModules = $sidebarTenant
                                && $sidebarTenant->hasAnyModules()
                                && $sidebarTenant->hasAnyModuleIn(['orders', 'sales-orders', 'purchase-orders', 'po-reminders', 'cash-register']);
                            $hasWarrantyModule = $sidebarTenant
                                && $sidebarTenant->hasAnyModules()
                                && $sidebarTenant->hasAnyModuleIn(['product-warranty']);
                            $productsSalesActive = request()->routeIs('sales-orders.*')
                                || request()->routeIs('emi.*')
                                || request()->routeIs('pos.index')
                                || request()->routeIs('product-warranty.*');
                            $canViewProductsSales = $sidebarUser && (
                                $sidebarUser->hasPermission('pos.access')
                                || ($hasOrderModules && $sidebarUser->hasPermission('sales-orders.view'))
                                || ($hasWarrantyModule && $sidebarUser->hasPermission('warranty.view'))
                            );
                            $canViewOrdersSection = $sidebarUser && $sidebarUser->hasPermission('purchase-orders.view');
                        @endphp
                        @if($canViewProductsSales)
                        <div class="order-2" x-data="{ open: {{ $productsSalesActive ? 'true' : 'false' }} }">
                            <button type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    aria-controls="products-sales-submenu"
                                    class="flex items-center w-full px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ $productsSalesActive ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                <i class="fas fa-shopping-bag w-5 h-5 mr-3"></i>
                                <span class="sidebar-label flex-1 text-left">Products Sales</span>
                                <i class="fas fa-angle-right text-xs sidebar-label sidebar-chevron" :class="{ 'is-open': open }"></i>
                            </button>

                            <div id="products-sales-submenu"
                                 x-show="open"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 -translate-y-1"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 -translate-y-1"
                                 class="mt-1 space-y-1">
                                @if($hasOrderModules)
                                @hasPermission('sales-orders.view')
                                <a href="{{ route('sales-orders.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('sales-orders.*') && !request()->routeIs('emi.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-shopping-bag w-5 h-5 mr-3"></i>
                                    Sales Orders
                                </a>
                                @endhasPermission
                                @endif

                                @hasPermission('pos.access')
                                <a href="{{ route('pos.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('pos.index') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-cash-register w-5 h-5 mr-3"></i>
                                    POS Sales
                                </a>
                                @endhasPermission

                                @hasPermission('returns.view')
                                <a href="{{ route('returns.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('returns.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-undo-alt w-5 h-5 mr-3"></i>
                                    Product Returns
                                </a>
                                @endhasPermission

                                @if($hasOrderModules)
                                @hasPermission('sales-orders.view')
                                <a href="{{ route('emi.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('emi.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-calendar-check w-5 h-5 mr-3"></i>
                                    EMI Collection
                                </a>
                                @endhasPermission
                                @endif

                                @if($hasWarrantyModule)
                                @hasPermission('warranty.view')
                                <a href="{{ route('product-warranty.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('product-warranty.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-shield-alt w-5 h-5 mr-3"></i>
                                    Warranty Claims
                                </a>
                                @endhasPermission
                                @endif
                            </div>
                        </div>
                        @endif

                        @php
                            $hasMasterDataModules = $sidebarTenant
                                && $sidebarTenant->hasAnyModules()
                                && $sidebarTenant->hasAnyModuleIn(['master-data', 'products', 'product-attributes', 'composite-products', 'price-tiers', 'categories', 'customers', 'suppliers', 'warehouses', 'employees', 'inventory', 'stock-ledger', 'adjustments', 'batches']);
                        @endphp
                        <!-- Master Data Section: only show if plan has at least one module in this section -->
                        @if($hasMasterDataModules)
                        <div class="order-4 flex flex-col gap-1">
                            @php
                                $authUser = auth()->user();
                                $hasInventoryProductModules = tenant()->hasAnyModuleIn(['inventory', 'stock-ledger', 'adjustments', 'batches']);
                                $productsMenuActive = request()->routeIs('products.*')
                                    || request()->routeIs('product-attributes.*')
                                    || request()->routeIs('composite-products.*')
                                    || request()->routeIs('price-tiers.*')
                                    || request()->routeIs('product-price-tiers.*')
                                    || request()->routeIs('categories.*')
                                    || request()->routeIs('brands.*')
                                    || request()->routeIs('batches.*')
                                    || request()->routeIs('adjustments.*');
                                $canViewProductsMenu = $authUser && (
                                    $authUser->hasPermission('products.view')
                                    || $authUser->hasPermission('products.edit')
                                    || $authUser->hasPermission('categories.view')
                                    || ($hasInventoryProductModules && (
                                        $authUser->hasPermission('inventory.view')
                                        || $authUser->hasPermission('inventory.adjust')
                                    ))
                                );
                            @endphp
                            @if($canViewProductsMenu)
                            <div x-data="{ open: {{ $productsMenuActive ? 'true' : 'false' }} }">
                                <button type="button"
                                        @click="open = !open"
                                        :aria-expanded="open.toString()"
                                        aria-controls="products-submenu"
                                        class="flex items-center w-full px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ $productsMenuActive ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-box w-5 h-5 mr-3"></i>
                                    <span class="sidebar-label flex-1 text-left">Products</span>
                                    <i class="fas fa-angle-right text-xs sidebar-label sidebar-chevron" :class="{ 'is-open': open }"></i>
                                </button>

                                <div id="products-submenu"
                                     x-show="open"
                                     x-transition:enter="transition ease-out duration-200"
                                     x-transition:enter-start="opacity-0 -translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-150"
                                     x-transition:leave-start="opacity-100 translate-y-0"
                                     x-transition:leave-end="opacity-0 -translate-y-1"
                                     class="mt-1 space-y-1">
                                    @hasPermission('products.view')
                                    <a href="{{ route('products.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('products.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-box w-5 h-5 mr-3"></i>
                                        All Products
                                    </a>
                                    @endhasPermission

                                    @hasPermission('products.edit')
                                    <a href="{{ route('product-attributes.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('product-attributes.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-tags w-5 h-5 mr-3"></i>
                                        Attributes
                                    </a>
                                    @endhasPermission

                                    @canModule('composite-products')
                                    @hasPermission('products.view')
                                    <a href="{{ route('composite-products.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('composite-products.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-layer-group w-5 h-5 mr-3"></i>
                                        Composite
                                    </a>
                                    @endhasPermission
                                    @endcanModule

                                    @canModule('price-tiers')
                                    @hasPermission('products.view')
                                    <a href="{{ route('price-tiers.overview') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('price-tiers.*') || request()->routeIs('product-price-tiers.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-dollar-sign w-5 h-5 mr-3"></i>
                                        Price Tiers
                                    </a>
                                    @endhasPermission
                                    @endcanModule

                                    @hasPermission('categories.view')
                                    <a href="{{ route('categories.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('categories.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-folder w-5 h-5 mr-3"></i>
                                        Categories
                                    </a>
                                    @endhasPermission

                                    @hasPermission('products.view')
                                    <a href="{{ route('brands.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('brands.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-certificate w-5 h-5 mr-3"></i>
                                        Brands
                                    </a>
                                    @endhasPermission

                                    @if($hasInventoryProductModules)
                                    @hasPermission('inventory.view')
                                    <a href="{{ route('batches.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('batches.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-boxes-stacked w-5 h-5 mr-3"></i>
                                        Batches &amp; Expiry
                                    </a>
                                    @endhasPermission

                                    @hasPermission('inventory.adjust')
                                    <a href="{{ route('adjustments.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('adjustments.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-edit w-5 h-5 mr-3"></i>
                                        Adjustments
                                    </a>
                                    @endhasPermission
                                    @endif
                                </div>
                            </div>
                            @endif
                            
                            @php
                                $authUser = auth()->user();
                                $canManageEmployees = $hasMasterDataModules
                                    && $authUser
                                    && $authUser->hasPermission('employees.manage');
                                $employeesRouteActive = request()->routeIs('employees.*')
                                    && !request()->routeIs('employees.activity-log');
                                $employeesActiveInContacts = $employeesRouteActive
                                    && request('menu') === 'contacts';
                                $contactsActive = request()->routeIs('customers.*')
                                    || request()->routeIs('suppliers.*')
                                    || $employeesActiveInContacts;
                                $canViewContacts = $authUser && (
                                    $authUser->hasPermission('customers.view')
                                    || $authUser->hasPermission('suppliers.view')
                                    || $canManageEmployees
                                );
                            @endphp
                            @if($canViewContacts)
                            <div x-data="{ open: {{ $contactsActive ? 'true' : 'false' }} }">
                                <button type="button"
                                        @click="open = !open"
                                        :aria-expanded="open.toString()"
                                        aria-controls="contacts-submenu"
                                        class="flex items-center w-full px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ $contactsActive ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-address-book w-5 h-5 mr-3"></i>
                                    <span class="sidebar-label flex-1 text-left">Contacts</span>
                                    <i class="fas fa-angle-right text-xs sidebar-label sidebar-chevron" :class="{ 'is-open': open }"></i>
                                </button>

                                <div id="contacts-submenu"
                                     x-show="open"
                                     x-transition:enter="transition ease-out duration-200"
                                     x-transition:enter-start="opacity-0 -translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-150"
                                     x-transition:leave-start="opacity-100 translate-y-0"
                                     x-transition:leave-end="opacity-0 -translate-y-1"
                                     class="mt-1 space-y-1">
                                    @hasPermission('customers.view')
                                    <a href="{{ route('customers.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('customers.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-users w-5 h-5 mr-3"></i>
                                        Customers
                                    </a>
                                    @endhasPermission

                                    @hasPermission('suppliers.view')
                                    <a href="{{ route('suppliers.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('suppliers.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-truck w-5 h-5 mr-3"></i>
                                        Suppliers
                                    </a>
                                    @endhasPermission

                                    @if($canManageEmployees)
                                    <a href="{{ route('employees.index', ['menu' => 'contacts']) }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ $employeesActiveInContacts ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-user-tie w-5 h-5 mr-3"></i>
                                        Employees
                                    </a>
                                    @endif

                                </div>
                            </div>
                            @endif

                        </div>
                        @endif

                        @php
                            $canManageEmployees = $hasMasterDataModules
                                && $sidebarUser
                                && $sidebarUser->hasPermission('employees.manage');
                            $canViewShifts = $hasMasterDataModules
                                && $sidebarUser
                                && $sidebarUser->hasPermission('shifts.view');
                            $canViewAttendance = $hasMasterDataModules
                                && $sidebarUser
                                && $sidebarUser->hasPermission('attendance.view');
                            $canClockAttendance = $hasMasterDataModules
                                && $sidebarUser
                                && $sidebarUser->hasPermission('attendance.clock');
                            $canViewCommission = $sidebarTenant
                                && $sidebarTenant->hasAnyModules()
                                && $sidebarUser
                                && $sidebarUser->hasPermission('employees.manage');
                            $employeesRouteActive = request()->routeIs('employees.*')
                                && !request()->routeIs('employees.activity-log');
                            $employeesActiveInContacts = $employeesRouteActive
                                && request('menu') === 'contacts';
                            $hrmActive = ($employeesRouteActive && ! $employeesActiveInContacts)
                                || request()->routeIs('shifts.*')
                                || request()->routeIs('attendance.*')
                                || request()->routeIs('commissions.*')
                                || request()->routeIs('marketing.commission-settings.*');
                            $canViewHrm = $canManageEmployees
                                || $canViewShifts
                                || $canViewAttendance
                                || $canClockAttendance
                                || $canViewCommission;
                        @endphp
                        @if($canViewHrm)
                        <div class="order-8" x-data="{ open: {{ $hrmActive ? 'true' : 'false' }} }">
                            <button type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    aria-controls="hrm-submenu"
                                    class="flex items-center w-full px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ $hrmActive ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                <i class="fas fa-users w-5 h-5 mr-3"></i>
                                <span class="sidebar-label flex-1 text-left">HRM</span>
                                <i class="fas fa-angle-right text-xs sidebar-label sidebar-chevron" :class="{ 'is-open': open }"></i>
                            </button>

                            <div id="hrm-submenu"
                                 x-show="open"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 -translate-y-1"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 -translate-y-1"
                                 class="mt-1 space-y-1">
                                @if($canManageEmployees)
                                <a href="{{ route('employees.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ $employeesRouteActive && ! $employeesActiveInContacts ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-user-tie w-5 h-5 mr-3"></i>
                                    Employees
                                </a>
                                @endif

                                @if($canViewShifts)
                                <a href="{{ route('shifts.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('shifts.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-business-time w-5 h-5 mr-3"></i>
                                    Shifts
                                </a>
                                @endif

                                @if($canViewAttendance || $canClockAttendance)
                                <a href="{{ $canViewAttendance ? route('attendance.index') : route('attendance.clock') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('attendance.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-clock w-5 h-5 mr-3"></i>
                                    Attendance
                                </a>
                                @endif

                                @if($canViewCommission)
                                <a href="{{ route('commissions.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('commissions.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-hand-holding-usd w-5 h-5 mr-3"></i>
                                    Commissions
                                </a>
                                <a href="{{ route('marketing.commission-settings.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('marketing.commission-settings.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-cog w-5 h-5 mr-3"></i>
                                    Commission Settings
                                </a>
                                @endif
                            </div>
                        </div>
                        @endif

                        <!-- Orders Section: only show if plan has at least one module in this section -->
                        @if($hasOrderModules && $canViewOrdersSection)
                        <div class="order-3">
                            @hasPermission('purchase-orders.view')
                            <div x-data="{ open: {{ request()->routeIs('purchase-orders.*') ? 'true' : 'false' }} }">
                                <button type="button"
                                        @click="open = !open"
                                        :aria-expanded="open.toString()"
                                        aria-controls="products-buy-submenu"
                                        class="flex items-center w-full px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('purchase-orders.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-shopping-cart w-5 h-5 mr-3"></i>
                                    <span class="sidebar-label flex-1 text-left">Products Buy</span>
                                    <i class="fas fa-angle-right text-xs sidebar-label sidebar-chevron" :class="{ 'is-open': open }"></i>
                                </button>

                                <div id="products-buy-submenu"
                                     x-show="open"
                                     x-transition:enter="transition ease-out duration-200"
                                     x-transition:enter-start="opacity-0 -translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-150"
                                     x-transition:leave-start="opacity-100 translate-y-0"
                                     x-transition:leave-end="opacity-0 -translate-y-1"
                                     class="mt-1 space-y-1">
                                    <a href="{{ route('purchase-orders.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('purchase-orders.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-file-invoice w-5 h-5 mr-3"></i>
                                        Purchase Orders
                                    </a>

                                    <a href="{{ route('purchase-orders.reminders') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('purchase-orders.reminders*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-bell w-5 h-5 mr-3"></i>
                                        PO Reminders
                                    </a>
                                </div>
                            </div>
                            @endhasPermission

                        </div>
                        @endif

                        @php
                            $canViewStockLedger = $sidebarTenant
                                && $sidebarTenant->hasAnyModules()
                                && $sidebarTenant->hasAnyModuleIn(['inventory', 'stock-ledger', 'adjustments', 'batches'])
                                && $sidebarUser
                                && $sidebarUser->hasPermission('inventory.ledger');
                            $canViewLedgerAccounts = $sidebarTenant
                                && $sidebarTenant->hasAnyModules()
                                && $sidebarTenant->hasModule('accounting')
                                && $sidebarUser
                                && $sidebarUser->hasPermission('accounting.view');
                            $stockLedgerActive = request()->routeIs('stock-ledger.*')
                                || request()->routeIs('ledger-accounts.*')
                                || request()->routeIs('sub-ledgers.*');
                        @endphp
                        @if($canViewStockLedger || $canViewLedgerAccounts)
                        <div class="order-10" x-data="{ open: {{ $stockLedgerActive ? 'true' : 'false' }} }">
                            <button type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    aria-controls="stock-ledger-submenu"
                                    class="flex items-center w-full px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ $stockLedgerActive ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                <i class="fas fa-book w-5 h-5 mr-3"></i>
                                <span class="sidebar-label flex-1 text-left">Stock Ledger</span>
                                <i class="fas fa-angle-right text-xs sidebar-label sidebar-chevron" :class="{ 'is-open': open }"></i>
                            </button>

                            <div id="stock-ledger-submenu"
                                 x-show="open"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 -translate-y-1"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 -translate-y-1"
                                 class="mt-1 space-y-1">
                                @if($canViewStockLedger)
                                <a href="{{ route('stock-ledger.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('stock-ledger.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-book w-5 h-5 mr-3"></i>
                                    Stock Ledger
                                </a>
                                
                                @endif

                                @if($canViewLedgerAccounts)
                                <a href="{{ route('ledger-accounts.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('ledger-accounts.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-book-open w-5 h-5 mr-3"></i>
                                    Ledger Accounts
                                </a>

                                <a href="{{ route('sub-ledgers.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('sub-ledgers.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-list w-5 h-5 mr-3"></i>
                                    Sub-Ledgers
                                </a>
                                @endif
                            </div>
                        </div>
                        @endif

                        <!-- Marketing Section: show when plan includes marketing modules -->
                        @php
                            $tenantCtx = tenant();
                            $showMarketingSection = $tenantCtx
                                && $tenantCtx->hasAnyModules()
                                && (
                                    $tenantCtx->hasAnyModuleIn(['marketing', 'coupons', 'loyalty-points', 'promotions', 'gift-cards'])
                                );
                            $canSeeCouponsLink = $tenantCtx && $tenantCtx->hasModule('coupons') && auth()->check() && auth()->user()->hasPermission('coupons.view');
                            $canSeeLoyaltyLink = $tenantCtx && $tenantCtx->hasModule('loyalty-points') && auth()->check() && auth()->user()->hasPermission('customers.view');
                            $canSeeStoreCreditLink = $tenantCtx && $tenantCtx->hasModule('store-credit') && auth()->check() && auth()->user()->hasPermission('customers.view');
                        @endphp
                        @if($showMarketingSection)
                        <div class="order-7">
                            @if($canSeeCouponsLink || $canSeeLoyaltyLink)
                            <div x-data="{ open: {{ request()->routeIs('coupons.*') || request()->routeIs('loyalty-points.*') ? 'true' : 'false' }} }">
                                <button type="button"
                                        @click="open = !open"
                                        :aria-expanded="open.toString()"
                                        aria-controls="marketing-submenu"
                                        class="flex items-center w-full px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('coupons.*') || request()->routeIs('loyalty-points.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-bullhorn w-5 h-5 mr-3"></i>
                                    <span class="sidebar-label flex-1 text-left">Marketing</span>
                                    <i class="fas fa-angle-right text-xs sidebar-label sidebar-chevron" :class="{ 'is-open': open }"></i>
                                </button>

                                <div id="marketing-submenu"
                                     x-show="open"
                                     x-transition:enter="transition ease-out duration-200"
                                     x-transition:enter-start="opacity-0 -translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-150"
                                     x-transition:leave-start="opacity-100 translate-y-0"
                                     x-transition:leave-end="opacity-0 -translate-y-1"
                                     class="mt-1 space-y-1">
                                    @if($canSeeCouponsLink)
                                    <a href="{{ route('coupons.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('coupons.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-ticket-alt w-5 h-5 mr-3"></i>
                                        Coupons
                                    </a>
                                    @endif

                                    @if($canSeeLoyaltyLink)
                                    <a href="{{ route('loyalty-points.overview') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('loyalty-points.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-star w-5 h-5 mr-3"></i>
                                        Loyalty Points
                                    </a>
                                    @endif
                                </div>
                            </div>
                            @endif
                            
                            @if(!$canSeeCouponsLink && !$canSeeLoyaltyLink)
                            <div class="px-3 py-2 text-xs text-slate-500 italic">
                                Marketing is enabled in your plan. Ask admin to assign marketing permissions.
                            </div>
                            @endif
                        </div>
                        @endif

                        @php
                            $hasCoreAccountsModules = $sidebarTenant
                                && $sidebarTenant->hasAnyModules()
                                && $sidebarTenant->hasModule('accounts')
                                && $sidebarTenant->hasAnyModuleIn(['expenses', 'expense-categories', 'income', 'capital-amounts', 'loans', 'banks']);
                            $hasAccountingModule = $sidebarTenant
                                && $sidebarTenant->hasAnyModules()
                                && $sidebarTenant->hasModule('accounting');
                            $hasAccountingView = $sidebarUser && $sidebarUser->hasPermission('accounting.view');
                            $canViewCashRegister = $hasOrderModules
                                && $sidebarUser
                                && $sidebarUser->hasPermission('cash-register.view');
                            $canViewPayments = $sidebarTenant
                                && $sidebarTenant->hasAnyModules()
                                && $sidebarUser
                                && $sidebarUser->hasPermission('payments.view');
                            $canViewDueTransactions = $sidebarUser && (
                                $sidebarUser->hasPermission('sales-orders.view')
                                || $sidebarUser->hasPermission('purchase-orders.view')
                            );
                            $accountsMenuActive = request()->routeIs('expenses.*')
                                || request()->routeIs('expense-categories.*')
                                || request()->routeIs('income.*')
                                || request()->routeIs('capital-amounts.*')
                                || request()->routeIs('loans.*')
                                || request()->routeIs('account-groups.*')
                                || request()->routeIs('ledger-accounts.*')
                                || request()->routeIs('vouchers.*')
                                || request()->routeIs('accounting.vouchers.*')
                                || request()->routeIs('accounting.ledger*')
                                || request()->routeIs('accounting.reports.ledger-statement*')
                                || request()->routeIs('accounting.years.*')
                                || request()->routeIs('store-credit.*')
                                || request()->routeIs('cash-register.*')
                                || request()->routeIs('banks.*')
                                || request()->routeIs('banking.*')
                                || request()->routeIs('payments.*')
                                || request()->routeIs('due-transactions.*');
                            $canViewAccountsMenu = $hasCoreAccountsModules
                                || ($hasAccountingModule && $hasAccountingView)
                                || $canSeeStoreCreditLink
                                || $canViewCashRegister
                                || $canViewPayments
                                || $canViewDueTransactions;
                        @endphp
                        @if($canViewAccountsMenu)
                        <div class="order-5" x-data="{ open: {{ $accountsMenuActive ? 'true' : 'false' }} }">
                            <button type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    aria-controls="accounts-submenu"
                                    class="flex items-center w-full px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ $accountsMenuActive ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                <i class="fas fa-wallet w-5 h-5 mr-3"></i>
                                <span class="sidebar-label flex-1 text-left">Accounts</span>
                                <i class="fas fa-angle-right text-xs sidebar-label sidebar-chevron" :class="{ 'is-open': open }"></i>
                            </button>

                            <div id="accounts-submenu"
                                 x-show="open"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 -translate-y-1"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 -translate-y-1"
                                 class="mt-1 space-y-1">
                                @if($hasCoreAccountsModules)
                                @canModule('expenses')
                                <a href="{{ route('expenses.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('expenses.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-arrow-down w-5 h-5 mr-3"></i>
                                    Expenses
                                </a>
                                @endcanModule

                                @canModule('expense-categories')
                                <a href="{{ route('expense-categories.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('expense-categories.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-tags w-5 h-5 mr-3"></i>
                                    Expenses Category
                                </a>
                                @endcanModule

                                @canModule('income')
                                <a href="{{ route('income.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('income.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-arrow-up w-5 h-5 mr-3"></i>
                                    Income
                                </a>
                                @endcanModule

                                @canModule('capital-amounts')
                                <a href="{{ route('capital-amounts.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('capital-amounts.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-coins w-5 h-5 mr-3"></i>
                                    Capital Amounts
                                </a>
                                @endcanModule

                                @canModule('loans')
                                @if(auth()->check() && (auth()->user()->hasPermission('loans.view') || auth()->user()->hasPermission('accounting.view') || auth()->user()->is_super_admin))
                                <a href="{{ route('loans.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('loans.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-hand-holding-usd w-5 h-5 mr-3"></i>
                                    Business Loans
                                </a>
                                @endif
                                @endcanModule
                                @endif

                                @if($hasAccountingModule && $hasAccountingView)
                                <a href="{{ Route::has('vouchers.index') ? route('vouchers.index') : '#' }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('vouchers.*') || request()->routeIs('accounting.vouchers.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-file-invoice w-5 h-5 mr-3"></i>
                                    Journal Vouchers
                                </a>

                                <a href="{{ Route::has('accounting.ledger') ? route('accounting.ledger') : (Route::has('accounting.reports.ledger-statement') ? route('accounting.reports.ledger-statement') : '#') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('accounting.ledger*') || request()->routeIs('accounting.reports.ledger-statement*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-book w-5 h-5 mr-3"></i>
                                    General Ledger
                                </a>

                                <a href="{{ Route::has('ledger-accounts.index') ? route('ledger-accounts.index') : '#' }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('ledger-accounts.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-list-ul w-5 h-5 mr-3"></i>
                                    Ledger Accounts
                                </a>

                                <a href="{{ Route::has('account-groups.index') ? route('account-groups.index') : '#' }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('account-groups.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-sitemap w-5 h-5 mr-3"></i>
                                    Chart of Accounts
                                </a>

                                <a href="{{ Route::has('accounting.years.index') ? route('accounting.years.index') : '#' }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('accounting.years.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-calendar-alt w-5 h-5 mr-3"></i>
                                    Accounting Years
                                </a>
                                @endif

                                @if($canSeeStoreCreditLink)
                                <a href="{{ route('store-credit.overview') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('store-credit.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-wallet w-5 h-5 mr-3"></i>
                                    Store Credit
                                </a>
                                @endif

                                @if($canViewCashRegister)
                                <a href="{{ route('cash-register.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('cash-register.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-cash-register w-5 h-5 mr-3"></i>
                                    Cash Register
                                </a>
                                @endif

                                @canModule('banks')
                                @if(auth()->check() && (auth()->user()->hasPermission('banks.view') || auth()->user()->hasPermission('banking.view') || auth()->user()->hasPermission('accounting.view') || auth()->user()->is_super_admin))
                                <a href="{{ route('banks.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('banks.*') || request()->routeIs('banking.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-university w-5 h-5 mr-3"></i>
                                    Banks
                                </a>
                                @endif
                                @endcanModule

                                @if($canViewPayments)
                                <a href="{{ route('payments.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('payments.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-money-bill-wave w-5 h-5 mr-3"></i>
                                    Payments
                                </a>
                                @endif

                                @if($canViewDueTransactions)
                                <a href="{{ route('due-transactions.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('due-transactions.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-file-invoice-dollar w-5 h-5 mr-3"></i>
                                    Due Transactions
                                </a>
                                @endif
                            </div>
                        </div>
                        @endif

                        <!-- Reports Section: only show if plan has at least one module in this section -->
                        @if(tenant() && tenant()->hasAnyModules() && tenant()->hasAnyModuleIn(['reports', 'sales-reports', 'inventory-reports', 'financial-reports', 'customer-reports', 'product-reports', 'purchase-reports']))
                        <div class="order-6">
                            @hasPermission('reports.view')
                            <a href="{{ route('reports.index') }}" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('reports.*') || request()->routeIs('accounting.reports.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                <i class="fas fa-chart-line w-5 h-5 mr-3"></i>
                                Reports
                            </a>
                            @endhasPermission
                        </div>
                        @endif

                        <!-- Accounting Section: only show if plan has this module -->
                        @if(tenant() && tenant()->hasAnyModules() && tenant()->hasModule('accounting'))
                        @canModule('accounting')
                        <div class="order-11">
                            @php
                                $hasAccountingView = auth()->check() && auth()->user()->hasPermission('accounting.view');
                            @endphp
                            
                            @if($hasAccountingView)
                                <!-- Vouchers -->
                                @if($hasAccountingView)
                                <a href="{{ route('vouchers.index') }}" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('vouchers.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-file-invoice w-5 h-5 mr-3"></i>
                                    Vouchers
                                </a>
                                @endif
                                
                            @else
                                <!-- No permissions message -->
                                <div class="px-3 py-2 text-xs text-slate-500 italic">
                                    Contact administrator for access
                                </div>
                            @endif
                        </div>
                        @endcanModule
                        @endif

                        <!-- Settings Section -->
                        <div class="order-12 flex flex-col gap-1">
                            @php
                                $settingsMenuActive = request()->routeIs('settings.index')
                                    || request()->routeIs('settings.subscription*')
                                    || request()->routeIs('settings.sms-wallet*')
                                    || request()->routeIs('settings.image-wallet*')
                                    || request()->routeIs('settings.manager-pin*')
                                    || request()->routeIs('payment-gateways.*')
                                    || request()->routeIs('users.*')
                                    || (request()->routeIs('roles.*') && !request()->routeIs('permissions.*'))
                                    || request()->routeIs('receipt-templates.*')
                                    || request()->routeIs('audit-logs.*')
                                    || request()->routeIs('warehouses.*');
                            @endphp
                            <div class="order-3" x-data="{ open: {{ $settingsMenuActive ? 'true' : 'false' }} }">
                                <button type="button"
                                        @click="open = !open"
                                        :aria-expanded="open.toString()"
                                        aria-controls="settings-submenu"
                                        class="flex items-center w-full px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ $settingsMenuActive ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-cog w-5 h-5 mr-3"></i>
                                    <span class="sidebar-label flex-1 text-left">Settings</span>
                                    <i class="fas fa-angle-right text-xs sidebar-label sidebar-chevron" :class="{ 'is-open': open }"></i>
                                </button>

                                <div id="settings-submenu"
                                     x-show="open"
                                     x-transition:enter="transition ease-out duration-200"
                                     x-transition:enter-start="opacity-0 -translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-150"
                                     x-transition:leave-start="opacity-100 translate-y-0"
                                     x-transition:leave-end="opacity-0 -translate-y-1"
                                     class="mt-1 space-y-1">
                                    <a href="{{ route('settings.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('settings.index') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-cog w-5 h-5 mr-3"></i>
                                        System Settings
                                    </a>

                                    <a href="{{ route('settings.subscription.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('settings.subscription*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-crown w-5 h-5 mr-3 text-amber-400"></i>
                                        Subscription &amp; Plan
                                    </a>

                                    <a href="{{ route('settings.sms-wallet.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('settings.sms-wallet*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-wallet w-5 h-5 mr-3 text-emerald-400"></i>
                                        SMS Wallet &amp; Recharge
                                    </a>

                                    <a href="{{ route('settings.image-wallet.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('settings.image-wallet*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-wand-magic-sparkles w-5 h-5 mr-3 text-violet-400"></i>
                                        Image &amp; AI Wallet
                                    </a>

                                    <a href="{{ route('settings.manager-pin') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('settings.manager-pin*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-key w-5 h-5 mr-3"></i>
                                        Manage PIN
                                    </a>

                                    <a href="{{ route('payment-gateways.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('payment-gateways.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-credit-card w-5 h-5 mr-3 text-indigo-400"></i>
                                        Payment Gateways
                                    </a>

                                    @hasPermission('roles.manage')
                                    <a href="{{ route('users.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('users.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-user-friends w-5 h-5 mr-3"></i>
                                        Users
                                    </a>

                                    <a href="{{ route('roles.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('roles.*') && !request()->routeIs('permissions.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-user-shield w-5 h-5 mr-3"></i>
                                        Role &amp; Permissions
                                    </a>
                                    @endhasPermission

                                    <a href="{{ route('receipt-templates.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('receipt-templates.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-receipt w-5 h-5 mr-3"></i>
                                        Receipt Templates
                                    </a>

                                    <a href="{{ route('audit-logs.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('audit-logs.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-history w-5 h-5 mr-3"></i>
                                        Audit Logs
                                    </a>

                                    @if($hasMasterDataModules)
                                    @hasPermission('warehouses.view')
                                    <a href="{{ route('warehouses.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('warehouses.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-warehouse w-5 h-5 mr-3"></i>
                                        Warehouses
                                    </a>
                                    @endhasPermission
                                    @endif
                                </div>
                            </div>

                            <div class="order-1" x-data="{ open: {{ request()->routeIs('notifications.*') || request()->routeIs('documentation.*') ? 'true' : 'false' }} }">
                                <button type="button"
                                        @click="open = !open"
                                        :aria-expanded="open.toString()"
                                        aria-controls="support-submenu"
                                        class="flex items-center w-full px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('notifications.*') || request()->routeIs('documentation.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                    <i class="fas fa-headset w-5 h-5 mr-3"></i>
                                    <span class="sidebar-label flex-1 text-left">Support</span>
                                    <i class="fas fa-angle-right text-xs sidebar-label sidebar-chevron" :class="{ 'is-open': open }"></i>
                                </button>

                                <div id="support-submenu"
                                     x-show="open"
                                     x-transition:enter="transition ease-out duration-200"
                                     x-transition:enter-start="opacity-0 -translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-150"
                                     x-transition:leave-start="opacity-100 translate-y-0"
                                     x-transition:leave-end="opacity-0 -translate-y-1"
                                     class="mt-1 space-y-1">
                                    <a href="{{ route('notifications.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('notifications.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-headset w-5 h-5 mr-3"></i>
                                        Support Requests
                                    </a>

                                    @if($showTenantDocumentationMenu)
                                    <a href="{{ route('documentation.index') }}" class="flex items-center pl-8 pr-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 {{ request()->routeIs('documentation.*') ? 'bg-orange-500 text-white font-semibold shadow-sm shadow-orange-500/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                                        <i class="fas fa-book w-5 h-5 mr-3"></i>
                                        Documentation
                                    </a>
                                    @endif
                                </div>
                            </div>
                            
                        </div>
                    </div>
                </nav>
                <!-- Minimize toggle (desktop only) -->
                <div class="sidebar-foot shrink-0 p-3 border-t border-slate-800/60 hidden lg:block">
                    <button type="button" id="sidebar-minimize-btn" onclick="toggleSidebarMinimized()" class="w-full flex items-center justify-center gap-2 px-3 py-2.5 text-sm font-medium text-slate-400 rounded-lg hover:bg-slate-800/60 hover:text-white transition-colors" title="Collapse sidebar">
                        <i class="fas fa-chevron-left sidebar-toggle-icon-collapse w-5 h-5"></i>
                        <i class="fas fa-chevron-right sidebar-toggle-icon-expand w-5 h-5"></i>
                        <span class="sidebar-label">Minimize</span>
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col overflow-hidden lg:ml-0">
            <!-- Top Header -->
            <header class="bg-white/95 backdrop-blur-md shadow-xs border-b border-slate-200/80 z-40 relative overflow-visible transition-colors">
                <div class="flex items-center justify-between h-16 px-3 sm:px-5 lg:px-7 gap-3 sm:gap-4 flex-nowrap">
                    <!-- Left: Sidebar Toggle & Page Context -->
                    <div class="flex items-center min-w-0 gap-2.5 sm:gap-3 flex-shrink-0">
                        <button type="button" onclick="toggleSidebar()" class="lg:hidden text-slate-500 hover:text-slate-900 rounded-xl hover:bg-slate-100/80 active:scale-95 transition-all duration-150 p-2 flex-shrink-0 focus:outline-none focus:ring-2 focus:ring-orange-500/30" aria-label="Toggle Navigation">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </button>
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="hidden sm:flex items-center justify-center w-8 h-8 rounded-lg bg-orange-50 text-orange-600 border border-orange-200/60 shadow-2xs flex-shrink-0">
                                <i class="fas fa-layer-group text-xs"></i>
                            </div>
                            <h1 class="text-sm sm:text-base lg:text-lg font-bold text-slate-900 truncate tracking-tight">@yield('title', 'POS System')</h1>
                        </div>
                    </div>

                    <!-- Center: Enterprise Real-Time Sync & Live Clock -->
                    @if($headerClockVisible ?? true)
                    <div id="header-live-clock"
                         data-timezone="{{ $clockTimezone ?? config('app.timezone', 'UTC') }}"
                         data-24hour="{{ ($clock24Hour ?? true) ? '1' : '0' }}"
                         data-date-format="{{ $dateFormat ?? 'd M Y' }}"
                         class="hidden lg:flex items-center gap-2.5 rounded-full bg-slate-50/90 hover:bg-slate-100/80 border border-slate-200/80 px-3.5 py-1 shadow-2xs transition-all duration-200 select-none flex-shrink-0">
                        <span class="relative flex h-2 w-2 flex-shrink-0">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <div class="flex items-center gap-2 text-xs">
                            <span id="header-clock-time" class="font-bold text-slate-800 tabular-nums tracking-wide">--:--:--</span>
                            @if($headerDateVisible ?? true)
                            <span class="h-3 w-px bg-slate-300/80"></span>
                            <span id="header-clock-date" class="font-medium text-slate-500 text-[11px] whitespace-nowrap">--</span>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Right: Quick Actions, Alerts & Profile -->
                    <div class="flex items-center gap-1.5 sm:gap-2.5 flex-1 justify-end min-w-0 flex-nowrap">
                        <!-- Quick Actions Group -->
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-nowrap flex-shrink-0">
                            @hasPermission('purchase-orders.create')
                            <a href="{{ route('purchase-orders.create') }}" 
                               class="hidden sm:inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg border border-emerald-200/90 bg-emerald-50/80 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 text-xs font-semibold shadow-2xs transition-all duration-150 active:scale-95 group" 
                               title="New Purchase Order">
                                <i class="fas fa-shopping-cart text-emerald-600 text-xs transition-transform group-hover:scale-110"></i>
                                <span class="hidden lg:block">Purchase</span>
                            </a>
                            @endhasPermission

                            @hasPermission('sales-orders.create')
                            <a href="{{ route('sales-orders.create') }}" 
                               class="hidden sm:inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg border border-amber-200/90 bg-amber-50/80 text-amber-800 hover:bg-amber-100 hover:border-amber-300 text-xs font-semibold shadow-2xs transition-all duration-150 active:scale-95 group" 
                               title="New Sales Invoice">
                                <i class="fas fa-file-invoice-dollar text-amber-600 text-xs transition-transform group-hover:scale-110"></i>
                                <span class="hidden lg:block">Sales</span>
                            </a>
                            @endhasPermission

                            @hasPermission('pos.access')
                            <a href="{{ route('pos.index') }}" 
                               class="inline-flex items-center gap-1.5 px-2.5 sm:px-3.5 py-1.5 rounded-lg bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-bold shadow-xs shadow-orange-500/20 hover:shadow-orange-500/30 transition-all duration-150 active:scale-95 group" 
                               title="Open POS Terminal">
                                <i class="fas fa-cash-register text-xs transition-transform group-hover:scale-110"></i>
                                <span class="hidden sm:block">POS Terminal</span>
                            </a>
                            @endhasPermission
                        </div>

                        <div class="h-5 w-px bg-slate-200 mx-0.5 hidden sm:block"></div>

                        <!-- Notification Icon -->
                        @if(tenant())
                        <div class="relative" x-data="{ notifOpen: false }">
                            <button @click="notifOpen = !notifOpen; typeof tryNotifySound === 'function' && tryNotifySound()" 
                                    class="relative w-9 h-9 rounded-xl border border-slate-200/80 bg-slate-50/70 hover:bg-slate-100 text-slate-600 hover:text-slate-900 flex items-center justify-center transition-all duration-150 shadow-2xs focus:outline-none focus:ring-2 focus:ring-orange-500/30" 
                                    title="Notifications"
                                    aria-label="Notifications">
                                <i class="fas fa-bell text-sm"></i>
                                @if(($topbarNotificationCount ?? 0) > 0)
                                <span class="absolute -top-1 -right-1 flex h-4 min-w-[16px] px-1 items-center justify-center rounded-full bg-rose-500 text-[10px] font-bold text-white shadow-xs ring-2 ring-white">
                                    {{ min($topbarNotificationCount, 99) }}
                                </span>
                                @endif
                            </button>
                            <div x-cloak
                                 x-show="notifOpen"
                                 @click.outside="notifOpen = false"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden z-50">
                                <!-- Header -->
                                <div class="bg-gradient-to-r from-orange-500 via-orange-600 to-amber-600 px-4 py-3.5">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-9 h-9 rounded-xl bg-white/20 backdrop-blur-xs flex items-center justify-center text-white">
                                                <i class="fas fa-bell text-sm"></i>
                                            </div>
                                            <div>
                                                <p class="text-xs font-bold text-white uppercase tracking-wider">Notifications</p>
                                                <p class="text-[11px] text-white/85">{{ $topbarNotificationCount ?? 0 }} item(s) require attention</p>
                                            </div>
                                        </div>
                                        @if(($topbarNotificationCount ?? 0) > 0)
                                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/25 text-xs font-bold text-white">{{ min($topbarNotificationCount, 99) }}</span>
                                        @endif
                                    </div>
                                    @if(($topbarSystemUnreadCount ?? 0) > 0)
                                    <div class="mt-2.5 flex justify-end">
                                        <form action="{{ route('notifications.mark-all-read') }}" method="POST">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center rounded-lg bg-white/20 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-white/30 transition-colors">
                                                <i class="fas fa-check-double mr-1.5"></i> Mark all read
                                            </button>
                                        </form>
                                    </div>
                                    @endif
                                </div>
                                <!-- Content -->
                                <div class="max-h-[380px] overflow-y-auto divide-y divide-slate-100">
                                    @php
                                        $topbarLowStockProducts = $topbarLowStockProducts ?? collect();
                                        $topbarPendingPOs = $topbarPendingPOs ?? collect();
                                        $topbarSystemNotifications = $topbarSystemNotifications ?? collect();
                                        $topbarLowStockCount = $topbarLowStockCount ?? 0;
                                        $topbarPendingPOCount = $topbarPendingPOCount ?? 0;
                                        $topbarSystemUnreadCount = $topbarSystemUnreadCount ?? 0;
                                    @endphp

                                    <!-- System Alerts Section -->
                                    <div class="p-2">
                                        <a href="{{ route('notifications.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl bg-indigo-50/60 hover:bg-indigo-50 transition-colors group">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center group-hover:bg-indigo-200 transition-colors">
                                                    <i class="fas fa-bullhorn text-xs"></i>
                                                </div>
                                                <div>
                                                    <p class="text-xs font-bold text-slate-800">System Alerts</p>
                                                    <p class="text-[11px] text-slate-500">{{ $topbarSystemUnreadCount }} unread alert(s)</p>
                                                </div>
                                            </div>
                                            <i class="fas fa-chevron-right text-indigo-400 text-xs group-hover:translate-x-0.5 transition-transform"></i>
                                        </a>
                                        @if($topbarSystemNotifications->isNotEmpty())
                                        <div class="mt-1.5 space-y-1">
                                            @foreach($topbarSystemNotifications as $systemNotification)
                                            <a href="{{ route('notifications.open', $systemNotification) }}" class="block rounded-xl px-3 py-2 transition-colors group {{ $systemNotification->is_read ? 'hover:bg-slate-50' : 'bg-indigo-50/40 hover:bg-indigo-50/70' }}">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="min-w-0 flex-1">
                                                        <p class="text-xs font-semibold text-slate-800 truncate group-hover:text-indigo-600">
                                                            {{ $systemNotification->title }}
                                                        </p>
                                                        <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-2">{{ $systemNotification->message }}</p>
                                                    </div>
                                                    @if(!$systemNotification->is_read)
                                                    <span class="mt-1 inline-flex h-2 w-2 rounded-full bg-indigo-500 flex-shrink-0"></span>
                                                    @endif
                                                </div>
                                            </a>
                                            @endforeach
                                            @if($topbarSystemUnreadCount > 0)
                                            <form action="{{ route('notifications.mark-all-read') }}" method="POST" class="pt-1">
                                                @csrf
                                                <button type="submit" class="w-full rounded-lg border border-indigo-200 bg-indigo-50/70 px-2.5 py-1.5 text-[11px] font-semibold text-indigo-700 hover:bg-indigo-100 transition-colors">
                                                    Mark all system alerts as read
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                        @endif
                                    </div>

                                    <!-- PO Reminders Section -->
                                    <div class="p-2">
                                        <a href="{{ route('purchase-orders.reminders') }}" class="flex items-center justify-between px-3 py-2 rounded-xl bg-amber-50/60 hover:bg-amber-50 transition-colors group">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center group-hover:bg-amber-200 transition-colors">
                                                    <i class="fas fa-file-invoice text-xs"></i>
                                                </div>
                                                <div>
                                                    <p class="text-xs font-bold text-slate-800">PO Reminders</p>
                                                    <p class="text-[11px] text-slate-500">{{ $topbarPendingPOCount }} pending order(s)</p>
                                                </div>
                                            </div>
                                            <i class="fas fa-chevron-right text-amber-400 text-xs group-hover:translate-x-0.5 transition-transform"></i>
                                        </a>
                                        @if($topbarPendingPOs->isNotEmpty())
                                        <div class="mt-1.5 space-y-1">
                                            @foreach($topbarPendingPOs as $po)
                                            <a href="{{ route('purchase-orders.show', $po) }}" class="block rounded-xl px-3 py-2 hover:bg-slate-50 transition-colors group">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="min-w-0 flex-1">
                                                        <p class="text-xs font-semibold text-slate-800 truncate group-hover:text-amber-700">{{ $po->po_number }}</p>
                                                        <div class="flex items-center gap-2 mt-1 flex-wrap">
                                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium
                                                                @if($po->status === 'pending') bg-amber-100 text-amber-800
                                                                @elseif($po->status === 'approved') bg-emerald-100 text-emerald-800
                                                                @else bg-blue-100 text-blue-800
                                                                @endif">{{ ucfirst(str_replace('_', ' ', $po->status)) }}</span>
                                                            @if($po->expected_delivery_date)
                                                            <span class="text-[10px] text-slate-500"><i class="fas fa-calendar-alt mr-0.5"></i> {{ $po->expected_delivery_date->format('M d') }}</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    @if($po->due_amount > 0)
                                                    <span class="text-xs font-bold text-amber-700 whitespace-nowrap">{{ number_format($po->due_amount, 0) }} {{ $storeCurrency ?? 'BDT' }}</span>
                                                    @endif
                                                </div>
                                            </a>
                                            @endforeach
                                            @if($topbarPendingPOCount > $topbarPendingPOs->count())
                                            <a href="{{ route('purchase-orders.reminders') }}" class="block text-center text-[11px] font-medium text-amber-700 hover:underline py-1.5">View all {{ $topbarPendingPOCount }} →</a>
                                            @endif
                                        </div>
                                        @endif
                                    </div>

                                    <!-- Low Stock Section -->
                                    <div class="p-2">
                                        <a href="{{ route('adjustments.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl bg-rose-50/60 hover:bg-rose-50 transition-colors group">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center group-hover:bg-rose-200 transition-colors">
                                                    <i class="fas fa-box-open text-xs"></i>
                                                </div>
                                                <div>
                                                    <p class="text-xs font-bold text-slate-800">Low Stock Alerts</p>
                                                    <p class="text-[11px] text-slate-500">{{ $topbarLowStockCount }} item(s) low</p>
                                                </div>
                                            </div>
                                            <i class="fas fa-chevron-right text-rose-400 text-xs group-hover:translate-x-0.5 transition-transform"></i>
                                        </a>
                                        @if($topbarLowStockProducts->isNotEmpty())
                                        <div class="mt-1.5 space-y-1">
                                            @foreach($topbarLowStockProducts as $product)
                                            @php
                                                $stock = (float) $product->stock_quantity;
                                                $min = (float) $product->min_stock_level ?: 1;
                                                $pct = $min > 0 ? min(100, ($stock / $min) * 100) : 0;
                                                $unit = $product->unit ?? 'pcs';
                                            @endphp
                                            <a href="{{ route('adjustments.create', ['product_id' => $product->id]) }}" class="block rounded-xl px-3 py-2 hover:bg-slate-50 transition-colors group">
                                                <p class="text-xs font-semibold text-slate-800 truncate group-hover:text-rose-600">{{ $product->name }}</p>
                                                <div class="flex items-center gap-2 mt-1.5">
                                                    <div class="flex-1 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                                        <div class="h-full rounded-full bg-gradient-to-r from-rose-400 to-rose-500" style="width: {{ $pct }}%"></div>
                                                    </div>
                                                    <span class="text-[10px] font-bold text-rose-600 whitespace-nowrap">{{ number_format($stock, 0) }}/{{ number_format($min, 0) }} {{ $unit }}</span>
                                                </div>
                                            </a>
                                            @endforeach
                                            @if($topbarLowStockCount > $topbarLowStockProducts->count())
                                            <a href="{{ route('adjustments.index') }}" class="block text-center text-[11px] font-medium text-rose-600 hover:underline py-1.5">View all {{ $topbarLowStockCount }} on Adjustments →</a>
                                            @endif
                                        </div>
                                        @endif
                                    </div>

                                    @if($topbarLowStockProducts->isEmpty() && $topbarPendingPOs->isEmpty() && $topbarSystemNotifications->isEmpty())
                                    <div class="px-4 py-8 text-center">
                                        <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center mb-2">
                                            <i class="fas fa-check-circle text-xl"></i>
                                        </div>
                                        <p class="text-xs font-bold text-slate-800">All caught up!</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">No pending alerts right now</p>
                                    </div>
                                    @endif
                                </div>

                                <!-- Footer -->
                                <div class="border-t border-slate-100 bg-slate-50/70 px-3 py-2.5">
                                    <a href="{{ route('notifications.index') }}" class="flex items-center justify-center gap-2 px-3 py-1.5 rounded-lg bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors group">
                                        <span>Open All Notifications</span>
                                        <i class="fas fa-arrow-right text-[10px] text-slate-400 group-hover:translate-x-0.5 transition-transform"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        @endif

                        <!-- Profile Dropdown -->
                        <div class="relative">
                            <button id="profile-toggle-btn" type="button" class="flex items-center gap-2 p-1 sm:px-2.5 sm:py-1 rounded-xl border border-slate-200/80 hover:border-slate-300 bg-slate-50/50 hover:bg-slate-100/80 transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-orange-500/30 shadow-2xs">
                                @php
                                    $currentUser = Auth::user();
                                    $userInitial = $currentUser ? strtoupper(substr($currentUser->name ?? 'U', 0, 1)) : 'U';
                                    $userName = $currentUser ? ($currentUser->name ?? 'User') : 'User';
                                    $userEmail = $currentUser ? ($currentUser->email ?? '') : '';
                                @endphp
                                <div class="w-7 h-7 sm:w-8 sm:h-8 bg-gradient-to-tr from-orange-500 via-orange-600 to-amber-500 rounded-lg flex items-center justify-center text-white font-bold text-xs shadow-xs ring-2 ring-orange-500/20 flex-shrink-0">
                                    {{ $userInitial }}
                                </div>
                                <div class="hidden sm:block text-left min-w-0 max-w-[130px]">
                                    <div class="text-xs font-bold text-slate-800 truncate leading-tight">{{ $userName }}</div>
                                    <div class="hidden lg:block text-[10px] font-medium text-slate-400 truncate leading-tight mt-0.5">{{ $userEmail }}</div>
                                </div>
                                <svg class="w-3.5 h-3.5 text-slate-400 hidden sm:block ml-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            
                            <!-- Dropdown Menu -->
                            <div id="profile-dropdown-menu" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-2xl shadow-xl border border-slate-200/80 py-2 z-50 divide-y divide-slate-100">
                                <!-- Profile Info -->
                                <div class="px-4 py-3 bg-slate-50/60 rounded-t-xl mb-1">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-orange-500 to-amber-500 flex items-center justify-center text-white font-bold text-sm shadow-xs flex-shrink-0">
                                            {{ $userInitial }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-bold text-slate-900 truncate">{{ $userName }}</p>
                                            <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $userEmail }}</p>
                                        </div>
                                    </div>
                                    @if(tenant('id'))
                                    <div class="mt-2.5 inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-orange-50 border border-orange-200/60 text-[10px] font-semibold text-orange-700">
                                        <i class="fas fa-building text-[9px]"></i>
                                        <span>Company: {{ tenant('id') }}</span>
                                    </div>
                                    @endif
                                </div>
                                
                                <!-- Menu Items -->
                                <div class="py-1 px-1.5 space-y-0.5">
                                    <a href="{{ route('profile.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700 transition-colors">
                                        <svg class="w-4 h-4 mr-2.5 text-slate-400 group-hover:text-orange-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                        </svg>
                                        My Profile
                                    </a>

                                    @if(($managerPinLockTimeoutSeconds ?? 15) !== -2)
                                    <form method="POST" action="{{ route('dashboard.clear-pin') }}">
                                        @csrf
                                        <button type="submit" class="w-full flex items-center px-3 py-2 rounded-lg text-xs font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700 transition-colors">
                                            <i class="fas fa-lock w-4 mr-2.5 text-slate-400 flex-shrink-0"></i>
                                            Clear Manager PIN
                                        </button>
                                    </form>
                                    @endif
                                    
                                    <a href="{{ route('settings.subscription.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700 transition-colors">
                                        <i class="fas fa-crown w-4 mr-2.5 text-amber-500 flex-shrink-0"></i>
                                        Subscription &amp; Plan
                                    </a>

                                    <a href="{{ route('settings.sms-wallet.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700 transition-colors">
                                        <i class="fas fa-wallet w-4 mr-2.5 text-emerald-500 flex-shrink-0"></i>
                                        SMS Wallet &amp; Recharge
                                    </a>

                                    <a href="{{ route('settings.image-wallet.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700 transition-colors">
                                        <i class="fas fa-wand-magic-sparkles w-4 mr-2.5 text-violet-500 flex-shrink-0"></i>
                                        Image &amp; AI Studio Wallet
                                    </a>

                                    <a href="{{ route('settings.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700 transition-colors">
                                        <svg class="w-4 h-4 mr-2.5 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        </svg>
                                        System Settings
                                    </a>
                                </div>
                                
                                <div class="py-1 px-1.5">
                                    <form method="POST" action="{{ route('tenant.logout') }}" id="logout-form">
                                        @csrf
                                        <button type="submit" class="w-full flex items-center px-3 py-2 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors">
                                            <svg class="w-4 h-4 mr-2.5 text-rose-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                            </svg>
                                            Sign Out
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 overflow-hidden bg-gray-50 flex flex-col">
                @hasSection('fullWidth')
                    @yield('fullWidth')
                @else
                    <div class="flex-1 overflow-y-auto" style="height: 0;">
                        <div class="py-6">
                            @if(!empty($readOnlyComplianceMode))
                            <div class="layout-container max-w-8xl mx-auto px-4 sm:px-6 lg:px-8 mb-4">
                                @if(!empty($isCaptiveRenewal))
                                <div class="bg-gradient-to-r from-red-600 via-rose-600 to-red-700 text-white px-5 py-4 rounded-xl shadow-lg border-2 border-red-400 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                                            <i class="fas fa-lock text-white text-xl"></i>
                                        </div>
                                        <div>
                                            <div class="font-black text-sm tracking-wide flex items-center gap-2">
                                                <span>সাবস্ক্রিপশন মেয়াদোত্তীর্ণ — ক্যাপটিভ রিনিউয়াল মোড (Subscription Expired: Locked)</span>
                                                <span class="px-2 py-0.5 text-2xs bg-white text-red-700 rounded-full font-bold uppercase">Renewal Required</span>
                                            </div>
                                            <div class="text-xs text-red-100 mt-1">
                                                আপনার সাবস্ক্রিপশন ও গ্রেস পিরিয়ডের মেয়াদ শেষ হয়েছে। স্টোরের সাধারণ ফিচারসমূহ সাময়িকভাবে লক রয়েছে। ড্যাশবোর্ড ও পিওএস চালু করতে অনুগ্রহ করে প্যাকেজ রিনিউ করুন।
                                            </div>
                                        </div>
                                    </div>
                                    <a href="{{ route('settings.subscription.upgrade') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-white text-red-700 hover:bg-red-50 font-black text-xs rounded-lg shadow-md transition-all shrink-0">
                                        <i class="fas fa-arrows-rotate"></i>
                                        <span>এখনই প্যাকেজ রিনিউ করুন (Renew Now)</span>
                                    </a>
                                </div>
                                @elseif(!empty($isSubscriptionGracePeriod))
                                <div class="bg-gradient-to-r from-rose-600 to-red-700 text-white px-5 py-3.5 rounded-xl shadow-md flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-lg bg-white/20 flex items-center justify-center shrink-0">
                                            <i class="fas fa-triangle-exclamation text-white text-lg animate-pulse"></i>
                                        </div>
                                        <div>
                                            <div class="font-bold text-sm tracking-wide">সাবস্ক্রিপশনের মেয়াদ শেষ — রিড-অনলি মোড সক্রিয় (Subscription Expired: Read-Only Mode)</div>
                                            <div class="text-xs text-rose-100 mt-0.5">
                                                আপনার সাবস্ক্রিপশনের মেয়াদ শেষ হয়েছে। গ্রেস পিরিয়ডের আর মাত্র <strong class="text-white font-mono underline">{{ $graceDaysRemaining }} দিন</strong> বাকি আছে। নতুন সেলস বা ডাটা এন্ট্রি লক রয়েছে।
                                            </div>
                                        </div>
                                    </div>
                                    <a href="{{ route('settings.subscription.upgrade') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-white text-rose-700 hover:bg-rose-50 font-bold text-xs rounded-lg shadow-sm transition-all shrink-0">
                                        <i class="fas fa-arrows-rotate"></i>
                                        <span>এখনই রিনিউ করুন (Renew Now)</span>
                                    </a>
                                </div>
                                @else
                                <div class="bg-amber-100 border-l-4 border-amber-500 text-amber-900 px-6 py-3 rounded-r-lg flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <i class="fas fa-lock text-amber-600"></i>
                                        <span class="font-medium">Read-only compliance mode is active.</span>
                                        <span class="text-amber-800">All modifications are blocked.</span>
                                    </div>
                                    <a href="{{ route('settings.read-only-compliance') }}" class="text-sm font-semibold text-amber-700 hover:text-amber-900 underline">
                                        Settings
                                    </a>
                                </div>
                                @endif
                            </div>
                            @endif
                            <!-- Success/Error Messages - Only show if page doesn't have custom alerts -->
                            @if(session('success') && !isset($hideLayoutAlerts))
                                <div class="layout-container max-w-8xl mx-auto px-4 sm:px-6 lg:px-8 mb-4">
                                    <div id="layout-alert-success" class="bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in" role="alert">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0">
                                                <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                                            </div>
                                            <div class="ml-4">
                                                <p class="font-semibold text-green-900">{{ session('success') }}</p>
                                            </div>
                                        </div>
                                        <button onclick="document.getElementById('layout-alert-success').classList.add('hidden')" class="ml-4 text-green-600 hover:text-green-800 transition-colors">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            @endif

                            @if(session('error') && !isset($hideLayoutAlerts))
                                <div class="layout-container max-w-8xl mx-auto px-4 sm:px-6 lg:px-8 mb-4">
                                    <div id="layout-alert-error" class="bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in" role="alert">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0">
                                                <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                                            </div>
                                            <div class="ml-4">
                                                <p class="font-semibold text-red-900">{{ session('error') }}</p>
                                            </div>
                                        </div>
                                        <button onclick="document.getElementById('layout-alert-error').classList.add('hidden')" class="ml-4 text-red-600 hover:text-red-800 transition-colors">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            @endif

                            @if($errors->any() && !isset($hideLayoutAlerts))
                                <div class="layout-container max-w-8xl mx-auto px-4 sm:px-6 lg:px-8 mb-4">
                                    <div id="layout-alert-errors" class="bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg animate-slide-in" role="alert">
                                        <div class="flex items-start">
                                            <div class="flex-shrink-0">
                                                <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                                            </div>
                                            <div class="ml-4 flex-1">
                                                <div class="flex items-center justify-between">
                                                    <p class="font-semibold text-red-900 mb-2">Please fix the following errors:</p>
                                                    <button onclick="document.getElementById('layout-alert-errors').classList.add('hidden')" class="text-red-600 hover:text-red-800 transition-colors">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                                <ul class="list-disc list-inside space-y-1 text-sm text-red-700">
                                                    @foreach($errors->all() as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="layout-container max-w-8xl mx-auto px-4 sm:px-6 lg:px-8">
                                @yield('content')
                            </div>
                        </div>
                    </div>
                @endif
            </main>
        </div>

        <!-- Mobile Sidebar Overlay -->
        <div id="sidebar-overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-gray-900 bg-opacity-50 z-40 lg:hidden hidden transition-opacity"></div>
    </div>

    <!-- Modern toast container (top-right) -->
    <div id="modern-toast-container" class="fixed top-4 right-4 z-[100] flex flex-col gap-3 max-w-sm w-full pointer-events-none" aria-live="polite"></div>

    <!-- Modern Enterprise Confirm Modal -->
    <div id="modern-confirm-backdrop" class="fixed inset-0 z-[110] bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 transition-opacity" role="dialog" aria-modal="true" aria-labelledby="modern-confirm-title">
        <div id="modern-confirm-modal" class="bg-white rounded-2xl shadow-2xl max-w-md w-full border border-slate-200/80 overflow-hidden transform transition-all duration-200 scale-95 opacity-0">
            <!-- Modal Header -->
            <div class="px-6 py-4.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center space-x-3">
                    <div id="modern-confirm-icon-wrap" class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 border border-orange-100 flex items-center justify-center flex-shrink-0 shadow-2xs">
                        <i id="modern-confirm-icon-i" class="fas fa-shield-alt text-base"></i>
                    </div>
                    <div>
                        <h3 id="modern-confirm-title" class="text-base font-bold text-slate-900 tracking-tight">Confirmation Required</h3>
                        <p id="modern-confirm-subtitle" class="text-xs text-slate-500 font-medium">Enterprise Workflow Action</p>
                    </div>
                </div>
                <button type="button" id="modern-confirm-close-btn" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6">
                <p id="modern-confirm-message" class="text-sm text-slate-600 leading-relaxed"></p>
                <div id="modern-confirm-extra" class="mt-3 hidden"></div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 rounded-b-2xl">
                <button type="button" id="modern-confirm-cancel" class="w-full sm:w-auto px-5 py-2.5 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 hover:text-slate-900 transition-colors shadow-2xs text-center">
                    Cancel
                </button>
                <button type="button" id="modern-confirm-ok" class="w-full sm:w-auto inline-flex justify-center items-center px-6 py-2.5 rounded-xl text-xs font-bold text-white shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-offset-2">
                    Confirm Action
                </button>
            </div>
        </div>
    </div>

    <script>
        // Toggle sidebar overlay (mobile)
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }

        document.getElementById('sidebar-overlay').addEventListener('click', function() {
            toggleSidebar();
        });

        // Sidebar minimize (desktop): persist and restore state
        function toggleSidebarMinimized() {
            const sidebar = document.getElementById('sidebar');
            if (!sidebar) return;
            sidebar.classList.toggle('minimized');
            document.body.classList.toggle('sidebar-minimized', sidebar.classList.contains('minimized'));
            try {
                localStorage.setItem('sidebarMinimized', sidebar.classList.contains('minimized') ? '1' : '0');
            } catch (e) {}
        }

        (function initSidebarMinimize() {
            const sidebar = document.getElementById('sidebar');
            if (!sidebar) return;
            try {
                if (localStorage.getItem('sidebarMinimized') === '1') {
                    sidebar.classList.add('minimized');
                    document.body.classList.add('sidebar-minimized');
                }
            } catch (e) {}
            // Wrap nav link text in .sidebar-label so we can hide when minimized
            if (typeof Node !== 'undefined') {
                document.querySelectorAll('#sidebar nav a').forEach(function(a) {
                    for (var i = 0; i < a.childNodes.length; i++) {
                        var n = a.childNodes[i];
                        if (n.nodeType === Node.TEXT_NODE && n.textContent.trim()) {
                            var span = document.createElement('span');
                            span.className = 'sidebar-label';
                            span.textContent = n.textContent;
                            n.replaceWith(span);
                            break;
                        }
                    }
                });
            }
        })();

        // Header live clock – uses store timezone & format from settings
        (function() {
            var wrap = document.getElementById('header-live-clock');
            var timeEl = document.getElementById('header-clock-time');
            var dateEl = document.getElementById('header-clock-date');
            if (!wrap || !timeEl) return;
            var timezone = wrap.getAttribute('data-timezone') || 'UTC';
            var hour12 = wrap.getAttribute('data-24hour') !== '1';
            var dateFormatKey = wrap.getAttribute('data-date-format') || 'd M Y';
            var timeOpts = { timeZone: timezone, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: hour12 };
            function formatDate(date) {
                var parts = new Intl.DateTimeFormat('en-GB', { timeZone: timezone, day: '2-digit', month: 'short', year: 'numeric' }).formatToParts(date);
                var d = '', m = '', y = '';
                parts.forEach(function(p) { if (p.type === 'day') d = p.value; if (p.type === 'month') m = p.value; if (p.type === 'year') y = p.value; });
                if (dateFormatKey === 'd M Y') return d + ' ' + m + ' ' + y;
                if (dateFormatKey === 'M d Y') return m + ' ' + d + ', ' + y;
                if (dateFormatKey === 'Y-m-d') {
                    var p2 = new Intl.DateTimeFormat('en-CA', { timeZone: timezone, year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(date);
                    var y2 = '', mo = '', da = '';
                    p2.forEach(function(p) { if (p.type === 'year') y2 = p.value; if (p.type === 'month') mo = p.value; if (p.type === 'day') da = p.value; });
                    return y2 + '-' + mo + '-' + da;
                }
                return d + ' ' + m + ' ' + y;
            }
            function updateClock() {
                var d = new Date();
                timeEl.textContent = new Intl.DateTimeFormat('en-GB', timeOpts).format(d);
                if (dateEl) {
                    dateEl.textContent = formatDate(d);
                }
            }
            updateClock();
            setInterval(updateClock, 1000);
        })();

        // Modern alerts: toast + confirm modal
        (function() {
            const toastContainer = document.getElementById('modern-toast-container');
            const icons = { info: 'fa-info-circle text-blue-500', success: 'fa-check-circle text-emerald-500', warning: 'fa-exclamation-triangle text-amber-500', error: 'fa-times-circle text-red-500' };
            const bg = { info: 'bg-blue-50 border-blue-200', success: 'bg-emerald-50 border-emerald-200', warning: 'bg-amber-50 border-amber-200', error: 'bg-red-50 border-red-200' };

            window.showAlert = function(message, type) {
                type = type || 'info';
                const id = 'toast-' + Date.now() + '-' + Math.random().toString(36).slice(2, 9);
                const el = document.createElement('div');
                el.id = id;
                el.className = 'pointer-events-auto rounded-xl border shadow-lg p-4 flex items-start gap-3 animate-slide-in-right ' + (bg[type] || bg.info);
                el.setAttribute('role', 'alert');
                const iconCls = icons[type] || icons.info;
                const msg = typeof message === 'string' ? message : (message && message.message) || 'Done';
                el.innerHTML = '<span class="flex-shrink-0 mt-0.5"><i class="fas ' + iconCls.split(' ')[0] + ' ' + iconCls.split(' ')[1] + '"></i></span><p class="text-sm font-medium text-gray-900 flex-1">' + escapeHtml(msg) + '</p><button type="button" onclick="document.getElementById(\'' + id + '\').remove()" class="flex-shrink-0 text-gray-400 hover:text-gray-600 transition-colors"><i class="fas fa-times text-sm"></i></button>';
                toastContainer.appendChild(el);
                setTimeout(function() {
                    const t = document.getElementById(id);
                    if (t) { t.style.opacity = '0'; t.style.transform = 'translateX(100%)'; setTimeout(function() { t.remove(); }, 300); }
                }, 5000);
            };

            window.showConfirm = function(message, optionsOrCallback) {
                var isCallback = typeof optionsOrCallback === 'function';
                var options = isCallback ? {} : (optionsOrCallback || {});
                var callback = isCallback ? optionsOrCallback : null;
                const backdrop = document.getElementById('modern-confirm-backdrop');
                const modal = document.getElementById('modern-confirm-modal');
                const titleEl = document.getElementById('modern-confirm-title');
                const subtitleEl = document.getElementById('modern-confirm-subtitle');
                const msgEl = document.getElementById('modern-confirm-message');
                const cancelBtn = document.getElementById('modern-confirm-cancel');
                const closeBtn = document.getElementById('modern-confirm-close-btn');
                const okBtn = document.getElementById('modern-confirm-ok');
                const iconWrap = document.getElementById('modern-confirm-icon-wrap');
                const iconI = document.getElementById('modern-confirm-icon-i');

                titleEl.textContent = options.title || 'Confirmation Required';
                if (subtitleEl) subtitleEl.textContent = options.subtitle || 'Enterprise Workflow Action';
                msgEl.textContent = typeof message === 'string' ? message : (message && message.message) || '';
                cancelBtn.textContent = options.cancelText || 'Cancel';
                okBtn.innerHTML = options.confirmText ? ('<i class="fas fa-check-circle mr-1.5"></i> ' + escapeHtml(options.confirmText)) : '<i class="fas fa-check-circle mr-1.5"></i> Confirm Action';
                
                if (options.danger) {
                    okBtn.className = 'w-full sm:w-auto inline-flex justify-center items-center px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 focus:ring-rose-500 shadow-sm transition-all';
                    if (iconWrap) iconWrap.className = 'w-10 h-10 rounded-xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center flex-shrink-0 shadow-2xs';
                    if (iconI) iconI.className = 'fas fa-exclamation-triangle text-base';
                } else {
                    okBtn.className = 'w-full sm:w-auto inline-flex justify-center items-center px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 focus:ring-blue-500 shadow-sm transition-all';
                    if (iconWrap) iconWrap.className = 'w-10 h-10 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center flex-shrink-0 shadow-2xs';
                    if (iconI) iconI.className = 'fas fa-shield-alt text-base';
                }

                backdrop.classList.remove('hidden');
                backdrop.classList.add('flex');
                setTimeout(() => {
                    modal.classList.remove('scale-95', 'opacity-0');
                    modal.classList.add('scale-100', 'opacity-100');
                }, 10);

                var promise = new Promise(function(resolve) {
                    function close(result) {
                        modal.classList.add('scale-95', 'opacity-0');
                        modal.classList.remove('scale-100', 'opacity-100');
                        setTimeout(function() {
                            backdrop.classList.add('hidden');
                            backdrop.classList.remove('flex');
                            if (callback) callback(result);
                            resolve(result);
                        }, 150);
                    }
                    cancelBtn.onclick = function() { close(false); };
                    if (closeBtn) closeBtn.onclick = function() { close(false); };
                    okBtn.onclick = function() { close(true); };
                    backdrop.onclick = function(e) { if (e.target === backdrop) close(false); };
                });
                return promise;
            };

            function escapeHtml(s) {
                const div = document.createElement('div');
                div.textContent = s;
                return div.innerHTML;
            }

            window.tryNotifySound = function() {
                try {
                    var c = parseInt(document.body.dataset.notifCount || '0', 10);
                    if (c > 0 && typeof sessionStorage !== 'undefined' && !sessionStorage.getItem('maccpro_notif_sound_played')) {
                        sessionStorage.setItem('maccpro_notif_sound_played', '1');
                        window.playNotificationSound();
                    }
                } catch (e) {}
            };
            window.playNotificationSound = function() {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const playTone = function(freq, startTime, duration) {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.frequency.value = freq;
                        osc.type = 'sine';
                        gain.gain.setValueAtTime(0.15, startTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, startTime + duration);
                        osc.start(startTime);
                        osc.stop(startTime + duration);
                    };
                    playTone(523.25, 0, 0.08);
                    playTone(659.25, 0.1, 0.12);
                } catch (e) {}
            };

            (function() {
                var count = {{ $topbarNotificationCount ?? 0 }};
                if (count > 0 && typeof sessionStorage !== 'undefined' && !sessionStorage.getItem('maccpro_notif_sound_played')) {
                    sessionStorage.setItem('maccpro_notif_sound_played', '1');
                    function play() { setTimeout(window.playNotificationSound, 500); }
                    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', play);
                    else play();
                }
            })();
        })();
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var btn = document.getElementById('profile-toggle-btn');
            var menu = document.getElementById('profile-dropdown-menu');
            if (btn && menu) {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    menu.classList.toggle('hidden');
                });
                document.addEventListener('click', function(e) {
                    if (!menu.contains(e.target) && !btn.contains(e.target)) {
                        menu.classList.add('hidden');
                    }
                });
            }
        });
    </script>
    <style>
        #modern-confirm-backdrop.flex { display: flex !important; }
        @keyframes slide-in-right { from { opacity: 0; transform: translateX(100%); } to { opacity: 1; transform: translateX(0); } }
        .animate-slide-in-right { animation: slide-in-right 0.3s ease-out; }
        #modern-confirm-modal { transition: transform 0.15s ease-out, opacity 0.15s ease-out; }
    </style>

    @stack('scripts')
</body>
</html>
