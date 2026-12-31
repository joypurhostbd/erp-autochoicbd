@extends('layouts.app')

@section('title', 'Reports & Business Intelligence — Enterprise Analytics')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8 space-y-7">

    {{-- Header & Breadcrumbs --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-1.5 text-xs text-gray-500 mb-1.5 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-orange-600 transition-colors">Dashboard</a>
                <i class="fas fa-chevron-right text-3xs text-gray-400"></i>
                <span class="text-gray-800 font-semibold">Reports &amp; Analytics</span>
            </nav>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center border border-orange-100 shadow-2xs">
                    <i class="fas fa-chart-pie text-base"></i>
                </div>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                        Reports &amp; Business Intelligence
                    </h1>
                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                        Comprehensive enterprise reporting, real-time financial metrics, inventory analytics, accounting statements, and automated schedules.
                    </p>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            @if(Route::has('reports.scheduled-reports.index'))
            <a href="{{ route('reports.scheduled-reports.index') }}" class="inline-flex items-center px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition-colors">
                <i class="fas fa-clock mr-2 text-orange-400"></i>
                Scheduled Reports
            </a>
            @endif
        </div>
    </div>

    {{-- Executive Quick Metric Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs border-l-4 border-l-orange-500">
            <div class="flex items-center justify-between">
                <p class="text-2xs font-bold text-gray-500 uppercase tracking-wider">Report Directory</p>
                <div class="w-8 h-8 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center border border-orange-100 shadow-2xs">
                    <i class="fas fa-file-invoice-dollar text-xs"></i>
                </div>
            </div>
            <p class="text-2xl sm:text-3xl font-black text-gray-900 mt-2">35+</p>
            <p class="text-xs text-orange-700 mt-1.5 font-medium flex items-center gap-1">
                <i class="fas fa-layer-group text-2xs"></i> Across 7 enterprise modules
            </p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs border-l-4 border-l-emerald-500">
            <div class="flex items-center justify-between">
                <p class="text-2xs font-bold text-gray-500 uppercase tracking-wider">Financial Engine</p>
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100 shadow-2xs">
                    <i class="fas fa-bolt text-xs"></i>
                </div>
            </div>
            <p class="text-2xl sm:text-3xl font-black text-gray-900 mt-2">Real-Time</p>
            <p class="text-xs text-emerald-700 mt-1.5 font-medium flex items-center gap-1">
                <i class="fas fa-circle-check text-2xs"></i> Synchronized double-entry ledger
            </p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs border-l-4 border-l-blue-500">
            <div class="flex items-center justify-between">
                <p class="text-2xs font-bold text-gray-500 uppercase tracking-wider">Export Formats</p>
                <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100 shadow-2xs">
                    <i class="fas fa-file-export text-xs"></i>
                </div>
            </div>
            <p class="text-2xl sm:text-3xl font-black text-gray-900 mt-2">PDF &amp; Excel</p>
            <p class="text-xs text-blue-700 mt-1.5 font-medium flex items-center gap-1">
                <i class="fas fa-print text-2xs"></i> Formatted printable layouts
            </p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs border-l-4 border-l-purple-500">
            <div class="flex items-center justify-between">
                <p class="text-2xs font-bold text-gray-500 uppercase tracking-wider">Automation</p>
                <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center border border-purple-100 shadow-2xs">
                    <i class="fas fa-paper-plane text-xs"></i>
                </div>
            </div>
            <p class="text-2xl sm:text-3xl font-black text-gray-900 mt-2">Automated</p>
            <p class="text-xs text-purple-700 mt-1.5 font-medium flex items-center gap-1">
                <i class="fas fa-clock text-2xs"></i> Cron scheduled email dispatches
            </p>
        </div>
    </div>

    {{-- Interactive Live Filter & Search Toolbar --}}
    <div class="bg-white rounded-2xl p-4 border border-gray-200/90 shadow-xs space-y-3">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="relative w-full sm:w-80">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 text-xs">
                    <i class="fas fa-search"></i>
                </div>
                <input type="text" id="reportSearchInput" placeholder="Search reports by keyword (e.g., profit, stock, ledger)..."
                    class="block w-full pl-9 pr-8 py-2 text-xs sm:text-sm rounded-xl border border-gray-300 bg-white text-gray-900 placeholder-gray-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs">
                <button type="button" id="clearSearchBtn" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 hidden">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto overflow-x-auto pb-1 sm:pb-0 text-xs font-semibold" id="categoryPills">
                <button type="button" data-category="all" class="category-pill px-3.5 py-1.5 rounded-xl bg-orange-600 text-white shadow-2xs transition-colors whitespace-nowrap">
                    All Reports
                </button>
                <button type="button" data-category="profit" class="category-pill px-3.5 py-1.5 rounded-xl bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors whitespace-nowrap">
                    Profit &amp; Executive
                </button>
                <button type="button" data-category="sales" class="category-pill px-3.5 py-1.5 rounded-xl bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors whitespace-nowrap">
                    Sales &amp; CRM
                </button>
                <button type="button" data-category="inventory" class="category-pill px-3.5 py-1.5 rounded-xl bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors whitespace-nowrap">
                    Inventory &amp; Stock
                </button>
                <button type="button" data-category="purchases" class="category-pill px-3.5 py-1.5 rounded-xl bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors whitespace-nowrap">
                    Procurement &amp; Suppliers
                </button>
                @canModule('accounting')
                <button type="button" data-category="accounting" class="category-pill px-3.5 py-1.5 rounded-xl bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors whitespace-nowrap">
                    Accounting &amp; GL
                </button>
                @endcanModule
                @if(Route::has('emi.reports.active'))
                <button type="button" data-category="emi" class="category-pill px-3.5 py-1.5 rounded-xl bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors whitespace-nowrap">
                    EMI &amp; Loans
                </button>
                @endif
                <button type="button" data-category="governance" class="category-pill px-3.5 py-1.5 rounded-xl bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors whitespace-nowrap">
                    Governance &amp; HR
                </button>
            </div>
        </div>
    </div>

    {{-- Executive Spotlight: Today's Real-time Profit Dashboard --}}
    @if(Route::has('reports.todays-profit'))
    <div class="report-card" data-category="profit" data-keywords="profit today real-time revenue margin gross net cashier trends hourly pos sales returns">
        <div class="bg-slate-900 text-white rounded-2xl p-6 sm:p-7 border border-slate-800 shadow-md">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="space-y-3 max-w-3xl">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-2xs font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                            <span class="w-2 h-2 mr-1.5 bg-emerald-400 rounded-full animate-pulse"></span> LIVE STREAM P&amp;L
                        </span>
                        <span class="px-2.5 py-0.5 bg-slate-800 text-slate-300 text-2xs font-bold rounded-full border border-slate-700">
                            Executive Profit Engine
                        </span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                        Today's Real-Time Profit &amp; Revenue Analytics
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                        Live stream dashboard tracking real-time sales volume, gross margin, net profitability after operational costs, cashier-wise contributions, payment gateway distributions, and hourly trends.
                    </p>
                    <div class="flex flex-wrap items-center gap-3 pt-1 text-2xs text-slate-300 font-semibold">
                        <span class="flex items-center gap-1.5"><i class="fas fa-check-circle text-emerald-400"></i> Gross &amp; Net Margin</span>
                        <span class="flex items-center gap-1.5"><i class="fas fa-check-circle text-emerald-400"></i> Cashier Profitability</span>
                        <span class="flex items-center gap-1.5"><i class="fas fa-check-circle text-emerald-400"></i> Payment Gateways</span>
                        <span class="flex items-center gap-1.5"><i class="fas fa-check-circle text-emerald-400"></i> Hourly Trends</span>
                    </div>
                </div>
                <div class="flex-shrink-0">
                    <a href="{{ route('reports.todays-profit') }}" class="inline-flex items-center justify-center px-6 py-3 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs sm:text-sm rounded-xl transition-colors shadow-sm">
                        <span>Open Live Profit Dashboard</span>
                        <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- 1. Executive & Profit Intelligence Section --}}
    <div class="report-section space-y-4" data-section="profit">
        <div class="flex items-center space-x-2.5 pb-1 border-b border-gray-200">
            <div class="w-2.5 h-2.5 bg-emerald-500 rounded-full"></div>
            <h2 class="text-base font-bold text-gray-900 uppercase tracking-wider">Executive &amp; Profit Intelligence</h2>
            <span class="text-2xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 rounded-full">Profit &amp; Margins</span>
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {{-- Single Product Profit --}}
            @if(Route::has('reports.single-product-profit'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-emerald-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="profit" data-keywords="single product profit margin item cost sale return price markup">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center border border-emerald-100 shadow-2xs">
                            <i class="fas fa-boxes text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-700 text-2xs font-bold rounded-full border border-emerald-200">Item Margin</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Single Product Profit &amp; Margin</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Analyze product-by-product profitability. View exactly how much profit every sold item generated against its purchase and landed cost.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('reports.single-product-profit') }}" class="inline-flex items-center text-xs font-bold text-emerald-600 hover:text-emerald-800 transition-colors">
                        <span>View Item Profit Report</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- COGS Report --}}
            @if(Route::has('reports.cogs'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-green-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="profit" data-keywords="cogs cost of goods sold cost margin gross accounting inventory valuation">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-green-50 text-green-600 rounded-xl flex items-center justify-center border border-green-100 shadow-2xs">
                            <i class="fas fa-calculator text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-green-50 text-green-700 text-2xs font-bold rounded-full border border-green-200">COGS / Cost</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Cost of Goods Sold (COGS)</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Cost of Goods Sold analytics. Compare inventory acquisition costs with realized sales to evaluate true gross margin performance.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('reports.cogs') }}" class="inline-flex items-center text-xs font-bold text-green-600 hover:text-green-800 transition-colors">
                        <span>Analyze COGS Details</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Purchase vs Sale Comparison --}}
            @if(Route::has('reports.purchase-vs-sale'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-teal-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="profit" data-keywords="purchase vs sale ratio compare procurement sales velocity replenish turnover">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-teal-50 text-teal-600 rounded-xl flex items-center justify-center border border-teal-100 shadow-2xs">
                            <i class="fas fa-balance-scale-left text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-teal-50 text-teal-700 text-2xs font-bold rounded-full border border-teal-200">Velocity Ratio</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Purchase vs Sale Comparison</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Side-by-side volume and revenue comparison for products to monitor replenishment versus sales velocity and stock turnover.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('reports.purchase-vs-sale') }}" class="inline-flex items-center text-xs font-bold text-teal-600 hover:text-teal-800 transition-colors">
                        <span>Compare Trends</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Product Performance & Velocity --}}
            @if(Route::has('reports.product-performance'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-purple-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="profit" data-keywords="product performance top best seller volume revenue ranking velocity catalog">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-purple-50 text-purple-600 rounded-xl flex items-center justify-center border border-purple-100 shadow-2xs">
                            <i class="fas fa-trophy text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-purple-50 text-purple-700 text-2xs font-bold rounded-full border border-purple-200">Product Ranking</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Product Velocity &amp; Ranking</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Rank products by total revenue, volume sold, or profit margin to identify top-performing items and slow-moving inventory.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('reports.product-performance') }}" class="inline-flex items-center text-xs font-bold text-purple-600 hover:text-purple-800 transition-colors">
                        <span>View Product Rankings</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Top Customers & Staff Ranking --}}
            @if(Route::has('reports.top-customers-staff'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-rose-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="profit" data-keywords="top customers staff performance sales staff repeat clients revenue contributions">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center border border-rose-100 shadow-2xs">
                            <i class="fas fa-users-cog text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-rose-50 text-rose-700 text-2xs font-bold rounded-full border border-rose-200">CRM &amp; Staff</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Top Customers &amp; Staff Ranking</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Identify highest-grossing repeat customers and top-performing sales representatives ranked by completed volume and gross sales.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('reports.top-customers-staff') }}" class="inline-flex items-center text-xs font-bold text-rose-600 hover:text-rose-800 transition-colors">
                        <span>View Staff &amp; Client Rankings</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- 2. Sales, POS & Commercial Intelligence Section --}}
    <div class="report-section space-y-4" data-section="sales">
        <div class="flex items-center space-x-2.5 pb-1 border-b border-gray-200">
            <div class="w-2.5 h-2.5 bg-blue-500 rounded-full"></div>
            <h2 class="text-base font-bold text-gray-900 uppercase tracking-wider">Sales, POS &amp; Commercial Intelligence</h2>
            <span class="text-2xs font-semibold bg-blue-50 text-blue-700 border border-blue-200 px-2.5 py-0.5 rounded-full">Revenue &amp; CRM</span>
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {{-- Sales Summary Report --}}
            @if(Route::has('reports.sales'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-blue-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="sales" data-keywords="sales report daily weekly monthly revenue orders cash card invoice pos summary">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center border border-blue-100 shadow-2xs">
                            <i class="fas fa-chart-line text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-blue-50 text-blue-700 text-2xs font-bold rounded-full border border-blue-200">Sales Flow</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Sales Register &amp; Breakdown</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Daily, weekly, monthly, and custom range sales register with cashier breakdown, payment method breakdown, and PDF/Excel export.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('reports.sales') }}" class="inline-flex items-center text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">
                        <span>View Sales Analytics</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Sales Orders Master Ledger --}}
            @if(Route::has('sales-orders.index'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-indigo-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="sales" data-keywords="sales orders invoices pos register receipts transactions fulfillments">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center border border-indigo-100 shadow-2xs">
                            <i class="fas fa-file-invoice-dollar text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-indigo-50 text-indigo-700 text-2xs font-bold rounded-full border border-indigo-200">Orders Master</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Sales Orders Master Register</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Audit and search all completed, pending, hold, and fulfilled sales transactions with customer receipts and print capabilities.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('sales-orders.index') }}" class="inline-flex items-center text-xs font-bold text-indigo-600 hover:text-indigo-800 transition-colors">
                        <span>Open Orders Register</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Customer Due Transactions --}}
            @if(Route::has('due-transactions.index'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-amber-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="sales" data-keywords="customer due transactions credit ledger outstanding payment collection receivables">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center border border-amber-100 shadow-2xs">
                            <i class="fas fa-hand-holding-usd text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-amber-50 text-amber-700 text-2xs font-bold rounded-full border border-amber-200">Receivables</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Customer Due Ledger</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Track customer credit history, outstanding due balances, repayment receipts, and individual customer credit statements.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('due-transactions.index') }}" class="inline-flex items-center text-xs font-bold text-amber-600 hover:text-amber-800 transition-colors">
                        <span>View Due Ledger</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Customer Directory & Credit Profile --}}
            @if(Route::has('customers.index'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-sky-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="sales" data-keywords="customers directory client database credit limits balances contact">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-sky-50 text-sky-600 rounded-xl flex items-center justify-center border border-sky-100 shadow-2xs">
                            <i class="fas fa-address-book text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-sky-50 text-sky-700 text-2xs font-bold rounded-full border border-sky-200">Customer CRM</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Customer Directory &amp; Credit</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Full customer CRM directory, contact details, total orders placed, credit limits, and historical purchasing behavior.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('customers.index') }}" class="inline-flex items-center text-xs font-bold text-sky-600 hover:text-sky-800 transition-colors">
                        <span>Open Customer Directory</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Coupons & Promotion Analytics --}}
            @if(Route::has('coupons.analytics'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-fuchsia-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="sales" data-keywords="coupons discount promo analytics redemptions performance marketing">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-fuchsia-50 text-fuchsia-600 rounded-xl flex items-center justify-center border border-fuchsia-100 shadow-2xs">
                            <i class="fas fa-tags text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-fuchsia-50 text-fuchsia-700 text-2xs font-bold rounded-full border border-fuchsia-200">Promotions</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Coupons &amp; Promo Analytics</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Measure promo code redemptions, total discounts granted, sales uplift, and customer conversion rates across campaigns.</p>
                </div>
                <div class="flex items-center gap-2 pt-2 border-t border-gray-100">
                    <a href="{{ route('coupons.analytics') }}" class="inline-flex items-center px-3 py-1.5 bg-fuchsia-50 hover:bg-fuchsia-100 text-fuchsia-700 text-xs font-bold rounded-lg transition-colors">
                        <i class="fas fa-chart-pie mr-1 text-2xs"></i> Analytics
                    </a>
                    @if(Route::has('coupons.performance'))
                    <a href="{{ route('coupons.performance') }}" class="inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition-colors">
                        <i class="fas fa-list-ol mr-1 text-2xs"></i> Performance
                    </a>
                    @endif
                </div>
            </div>
            @endif

            {{-- Loyalty Points Program --}}
            @if(Route::has('loyalty-points.overview'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-yellow-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="sales" data-keywords="loyalty points rewards redemptions customer retention membership credits">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-yellow-50 text-yellow-600 rounded-xl flex items-center justify-center border border-yellow-100 shadow-2xs">
                            <i class="fas fa-award text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-yellow-50 text-yellow-700 text-2xs font-bold rounded-full border border-yellow-200">Rewards</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Customer Loyalty Points</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Overview of customer earned points, redemption history, active reward balances, and tier configuration.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('loyalty-points.overview') }}" class="inline-flex items-center text-xs font-bold text-yellow-600 hover:text-yellow-800 transition-colors">
                        <span>Manage Loyalty Points</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- 3. Inventory & Supply Chain Intelligence Section --}}
    <div class="report-section space-y-4" data-section="inventory">
        <div class="flex items-center space-x-2.5 pb-1 border-b border-gray-200">
            <div class="w-2.5 h-2.5 bg-indigo-500 rounded-full"></div>
            <h2 class="text-base font-bold text-gray-900 uppercase tracking-wider">Inventory &amp; Supply Chain Intelligence</h2>
            <span class="text-2xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 px-2.5 py-0.5 rounded-full">Stock &amp; Traceability</span>
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {{-- Warehouse Stock --}}
            @if(Route::has('reports.warehouse-stock'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-indigo-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="inventory" data-keywords="warehouse stock multi warehouse inventory quantity low stock physical count">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center border border-indigo-100 shadow-2xs">
                            <i class="fas fa-warehouse text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-indigo-50 text-indigo-700 text-2xs font-bold rounded-full border border-indigo-200">Multi-Warehouse</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Warehouse Stock Levels</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Multi-warehouse stock levels, real-time inventory quantity, low stock alert thresholds, and warehouse export.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('reports.warehouse-stock') }}" class="inline-flex items-center text-xs font-bold text-indigo-600 hover:text-indigo-800 transition-colors">
                        <span>View Warehouse Stock</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Inventory Valuation & Cost --}}
            @if(Route::has('reports.product'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-orange-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="inventory" data-keywords="inventory valuation fifo lifo cost price purchase holding assets stock valuation asset">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-orange-50 text-orange-600 rounded-xl flex items-center justify-center border border-orange-100 shadow-2xs">
                            <i class="fas fa-box text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-orange-50 text-orange-700 text-2xs font-bold rounded-full border border-orange-200">Stock Assets</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Inventory Valuation &amp; Cost</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Cost-based inventory valuation. Product-wise current stock, purchase price, retail potential, and total assets holding.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('reports.product') }}" class="inline-flex items-center text-xs font-bold text-orange-600 hover:text-orange-800 transition-colors">
                        <span>View Stock Valuation</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Stock Ageing Report --}}
            @if(Route::has('reports.stock-ageing'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-amber-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="inventory" data-keywords="stock ageing days slow moving liquidation batch age inventory turnover holding days">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center border border-amber-100 shadow-2xs">
                            <i class="fas fa-hourglass-half text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-amber-50 text-amber-700 text-2xs font-bold rounded-full border border-amber-200">Age Analysis</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Stock Ageing Report</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Inventory age distribution by batch (0-30, 31-60, 61-90, 90+ days) to identify and liquidate slow-moving stock.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('reports.stock-ageing') }}" class="inline-flex items-center text-xs font-bold text-amber-600 hover:text-amber-800 transition-colors">
                        <span>View Ageing Analysis</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Stock Movement Ledger (Double-Entry Inventory) --}}
            @if(Route::has('stock-ledger.index'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-slate-400 hover:shadow-md transition-all flex flex-col justify-between" data-category="inventory" data-keywords="stock movement ledger audit trail transactions adjustments double entry transfers in out">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-slate-100 text-slate-800 rounded-xl flex items-center justify-center border border-slate-200 shadow-2xs">
                            <i class="fas fa-clipboard-list text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 text-2xs font-bold rounded-full border border-slate-200">Audit Trail</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Stock Movement Ledger</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Complete chronological stock audit trail. View every sale deduction, purchase receive, transfer, adjustment, and return.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('stock-ledger.index') }}" class="inline-flex items-center text-xs font-bold text-slate-800 hover:text-black transition-colors">
                        <span>View Stock Ledger</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Batch Management & Expiry --}}
            @if(Route::has('batches.index'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-yellow-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="inventory" data-keywords="batch expiry lot numbers manufacturing expiry near alert medicines perishable">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-yellow-50 text-yellow-600 rounded-xl flex items-center justify-center border border-yellow-100 shadow-2xs">
                            <i class="fas fa-layer-group text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-yellow-50 text-yellow-700 text-2xs font-bold rounded-full border border-yellow-200">Batch &amp; Expiry</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Batch Expiry &amp; Lot Status</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Track lot/batch numbers, manufacturing dates, near-expiry alerts, and expired items across all warehouses.</p>
                </div>
                <div class="flex items-center gap-1.5 pt-2 border-t border-gray-100">
                    <a href="{{ route('batches.index') }}" class="inline-flex items-center px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition-colors">
                        All Batches
                    </a>
                    @if(Route::has('batches.expiring'))
                    <a href="{{ route('batches.expiring') }}" class="inline-flex items-center px-2.5 py-1.5 bg-yellow-50 hover:bg-yellow-100 text-yellow-800 border border-yellow-200 text-xs font-bold rounded-lg transition-colors">
                        Expiring
                    </a>
                    @endif
                    @if(Route::has('batches.expired'))
                    <a href="{{ route('batches.expired') }}" class="inline-flex items-center px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold rounded-lg transition-colors">
                        Expired
                    </a>
                    @endif
                </div>
            </div>
            @endif

            {{-- Stock Transfers History --}}
            @if(Route::has('transfers.index'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-cyan-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="inventory" data-keywords="stock transfers transit warehouse move shipments dispatch">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-cyan-50 text-cyan-600 rounded-xl flex items-center justify-center border border-cyan-100 shadow-2xs">
                            <i class="fas fa-truck-moving text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-cyan-50 text-cyan-700 text-2xs font-bold rounded-full border border-cyan-200">Inter-Branch</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Stock Transfers History</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Audit inter-warehouse and inter-branch stock transfer dispatches, in-transit shipments, and received confirmations.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('transfers.index') }}" class="inline-flex items-center text-xs font-bold text-cyan-600 hover:text-cyan-800 transition-colors">
                        <span>View Transfers</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Stock Adjustments & Damage --}}
            @if(Route::has('stock-adjustments.index'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-red-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="inventory" data-keywords="stock adjustments damage wastage shrinkage count reconcile loss">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-red-50 text-red-600 rounded-xl flex items-center justify-center border border-red-100 shadow-2xs">
                            <i class="fas fa-sliders-h text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-red-50 text-red-700 text-2xs font-bold rounded-full border border-red-200">Wastage / Loss</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Stock Adjustments &amp; Damage</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Record and monitor inventory reconciliation, damages, theft, shrinkage, and physical stock correction vouchers.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('stock-adjustments.index') }}" class="inline-flex items-center text-xs font-bold text-red-600 hover:text-red-800 transition-colors">
                        <span>View Adjustments</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- 4. Procurement & Supplier Intelligence Section --}}
    <div class="report-section space-y-4" data-section="purchases">
        <div class="flex items-center space-x-2.5 pb-1 border-b border-gray-200">
            <div class="w-2.5 h-2.5 bg-teal-500 rounded-full"></div>
            <h2 class="text-base font-bold text-gray-900 uppercase tracking-wider">Procurement &amp; Supplier Intelligence</h2>
            <span class="text-2xs font-semibold bg-teal-50 text-teal-700 border border-teal-200 px-2.5 py-0.5 rounded-full">Purchases &amp; Vendors</span>
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {{-- Purchase Summary & Inward Report --}}
            @if(Route::has('reports.purchase'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-teal-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="purchases" data-keywords="purchase procurement supplier purchase orders goods received grn vendor volume invoices">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-teal-50 text-teal-600 rounded-xl flex items-center justify-center border border-teal-100 shadow-2xs">
                            <i class="fas fa-shopping-bag text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-teal-50 text-teal-700 text-2xs font-bold rounded-full border border-teal-200">Procurement</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Purchase Summary &amp; Inward</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Supplier purchase orders, item procurement volume, received goods status, payment logs, and PDF/Excel export.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('reports.purchase') }}" class="inline-flex items-center text-xs font-bold text-teal-600 hover:text-teal-800 transition-colors">
                        <span>View Purchase Summary</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Purchase Orders Master Register --}}
            @if(Route::has('purchase-orders.index'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-emerald-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="purchases" data-keywords="purchase orders po invoices receipts vendor procurement approved received">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center border border-emerald-100 shadow-2xs">
                            <i class="fas fa-file-invoice text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-700 text-2xs font-bold rounded-full border border-emerald-200">PO Register</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Purchase Orders Master Register</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Detailed directory of all draft, approved, received, and paid supplier purchase orders with full invoice history.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('purchase-orders.index') }}" class="inline-flex items-center text-xs font-bold text-emerald-600 hover:text-emerald-800 transition-colors">
                        <span>Open PO Register</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif

            {{-- Supplier Payables & Directory --}}
            @if(Route::has('suppliers.index'))
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-blue-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="purchases" data-keywords="suppliers vendor directory payables outstanding debt ledger contact bills">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center border border-blue-100 shadow-2xs">
                            <i class="fas fa-truck text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-blue-50 text-blue-700 text-2xs font-bold rounded-full border border-blue-200">Vendor Directory</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Supplier Directory &amp; Payables</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Supplier master directory, vendor contact information, total purchase volume, and outstanding payable balances.</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('suppliers.index') }}" class="inline-flex items-center text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">
                        <span>View Supplier Accounts</span>
                        <i class="fas fa-arrow-right ml-1.5 text-2xs"></i>
                    </a>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- 5. Financial & Double-Entry Accounting Reports Section --}}
    @canModule('accounting')
    <div class="report-section space-y-4" data-section="accounting">
        <div class="flex items-center space-x-2.5 pb-1 border-b border-gray-200">
            <div class="w-2.5 h-2.5 bg-purple-600 rounded-full"></div>
            <h2 class="text-base font-bold text-gray-900 uppercase tracking-wider">Financial &amp; Accounting Statements</h2>
            <span class="text-2xs font-semibold bg-purple-50 text-purple-700 border border-purple-200 px-2.5 py-0.5 rounded-full">Double-Entry Ledger</span>
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {{-- Ledger Statement --}}
            @if(Route::has('accounting.reports.ledger-statement'))
            <a href="{{ route('accounting.reports.ledger-statement') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-blue-300 hover:shadow-md transition-all block" data-category="accounting" data-keywords="ledger statement accounting chart of accounts double entry journal transactions general ledger">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center border border-blue-100 shadow-2xs">
                        <i class="fas fa-file-invoice text-base"></i>
                    </div>
                    <i class="fas fa-arrow-right text-gray-400 group-hover:text-blue-600 group-hover:translate-x-0.5 transition-all text-xs"></i>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">General Ledger Statement</h3>
                <p class="text-xs text-gray-600">Comprehensive double-entry transaction statement for any active chart of accounts.</p>
            </a>
            @endif

            {{-- Trial Balance --}}
            @if(Route::has('accounting.reports.trial-balance'))
            <a href="{{ route('accounting.reports.trial-balance') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-emerald-300 hover:shadow-md transition-all block" data-category="accounting" data-keywords="trial balance debit credit ledger balance accounting verification balance audit">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center border border-emerald-100 shadow-2xs">
                        <i class="fas fa-balance-scale text-base"></i>
                    </div>
                    <i class="fas fa-arrow-right text-gray-400 group-hover:text-emerald-600 group-hover:translate-x-0.5 transition-all text-xs"></i>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Trial Balance</h3>
                <p class="text-xs text-gray-600">Verification summary comparing total debit and credit ledger balances for exact reconciliation.</p>
            </a>
            @endif

            {{-- Income Statement (P&L) --}}
            @if(Route::has('accounting.reports.income-statement'))
            <a href="{{ route('accounting.reports.income-statement') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-purple-300 hover:shadow-md transition-all block" data-category="accounting" data-keywords="income statement profit loss revenue cost operational expenses net profit pl statement">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-purple-50 text-purple-600 rounded-xl flex items-center justify-center border border-purple-100 shadow-2xs">
                        <i class="fas fa-chart-pie text-base"></i>
                    </div>
                    <i class="fas fa-arrow-right text-gray-400 group-hover:text-purple-600 group-hover:translate-x-0.5 transition-all text-xs"></i>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Income Statement (P&amp;L)</h3>
                <p class="text-xs text-gray-600">Revenue, cost of sales, operating overheads, and net profit statement for the fiscal period.</p>
            </a>
            @endif

            {{-- Balance Sheet --}}
            @if(Route::has('accounting.reports.balance-sheet'))
            <a href="{{ route('accounting.reports.balance-sheet') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-teal-300 hover:shadow-md transition-all block" data-category="accounting" data-keywords="balance sheet assets liabilities owners equity capital position financial health">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-teal-50 text-teal-600 rounded-xl flex items-center justify-center border border-teal-100 shadow-2xs">
                        <i class="fas fa-file-contract text-base"></i>
                    </div>
                    <i class="fas fa-arrow-right text-gray-400 group-hover:text-teal-600 group-hover:translate-x-0.5 transition-all text-xs"></i>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Balance Sheet</h3>
                <p class="text-xs text-gray-600">Financial position snapshot summarizing Total Assets, Total Liabilities, and Owner's Equity.</p>
            </a>
            @endif

            {{-- Cash Flow Statement --}}
            @if(Route::has('accounting.reports.cash-flow'))
            <a href="{{ route('accounting.reports.cash-flow') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-cyan-300 hover:shadow-md transition-all block" data-category="accounting" data-keywords="cash flow statement operating investing financing inflows outflows liquidity cash bank">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-cyan-50 text-cyan-600 rounded-xl flex items-center justify-center border border-cyan-100 shadow-2xs">
                        <i class="fas fa-money-bill-wave text-base"></i>
                    </div>
                    <i class="fas fa-arrow-right text-gray-400 group-hover:text-cyan-600 group-hover:translate-x-0.5 transition-all text-xs"></i>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Cash Flow Statement</h3>
                <p class="text-xs text-gray-600">Analysis of operational cash generated, investing activities, and financing liquidity movements.</p>
            </a>
            @endif

            {{-- Outstanding Report (Receivables & Payables) --}}
            @if(Route::has('accounting.reports.outstanding'))
            <a href="{{ route('accounting.reports.outstanding') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-rose-300 hover:shadow-md transition-all block" data-category="accounting" data-keywords="outstanding report receivables payables aging customer supplier pending due credit">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center border border-rose-100 shadow-2xs">
                        <i class="fas fa-exclamation-circle text-base"></i>
                    </div>
                    <i class="fas fa-arrow-right text-gray-400 group-hover:text-rose-600 group-hover:translate-x-0.5 transition-all text-xs"></i>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Outstanding Aging Analysis</h3>
                <p class="text-xs text-gray-600">Aging schedule of unpaid customer receivables and pending supplier bills.</p>
            </a>
            @endif

            {{-- Expenses & Income Ledgers --}}
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-amber-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="accounting" data-keywords="expenses income ledgers expense categories receipts revenue voucher cost overheads">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center border border-amber-100 shadow-2xs">
                            <i class="fas fa-receipt text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-amber-50 text-amber-700 text-2xs font-bold rounded-full border border-amber-200">Income &amp; Expense</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Expenses &amp; Income Ledgers</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Direct operational expense categorization, payment vouchers, and auto-synced revenue from POS sales.</p>
                </div>
                <div class="flex items-center gap-2 pt-2 border-t border-gray-100">
                    @if(Route::has('expenses.index'))
                    <a href="{{ route('expenses.index') }}" class="inline-flex items-center px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold rounded-lg transition-colors border border-rose-200">
                        <i class="fas fa-minus-circle mr-1 text-2xs"></i> Expenses
                    </a>
                    @endif
                    @if(Route::has('income.index'))
                    <a href="{{ route('income.index') }}" class="inline-flex items-center px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold rounded-lg transition-colors border border-emerald-200">
                        <i class="fas fa-plus-circle mr-1 text-2xs"></i> Income
                    </a>
                    @endif
                </div>
            </div>

            {{-- Capital Investments & Loans --}}
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-emerald-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="accounting" data-keywords="capital amounts investment equity owners capital loans liabilities borrowings debt">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center border border-emerald-100 shadow-2xs">
                            <i class="fas fa-coins text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-700 text-2xs font-bold rounded-full border border-emerald-200">Equity &amp; Debt</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Capital Investments &amp; Loans</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Owner capital contributions, equity deposits, business borrowings, and loan repayment installments.</p>
                </div>
                <div class="flex items-center gap-2 pt-2 border-t border-gray-100">
                    @if(Route::has('capital-amounts.index'))
                    <a href="{{ route('capital-amounts.index') }}" class="inline-flex items-center px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold rounded-lg transition-colors border border-emerald-200">
                        <i class="fas fa-piggy-bank mr-1 text-2xs"></i> Capital
                    </a>
                    @endif
                    @if(Route::has('loans.index'))
                    <a href="{{ route('loans.index') }}" class="inline-flex items-center px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold rounded-lg transition-colors border border-blue-200">
                        <i class="fas fa-landmark mr-1 text-2xs"></i> Loans
                    </a>
                    @endif
                </div>
            </div>

            {{-- Bank Wallets & Cash Registers --}}
            <div class="report-card bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-blue-300 hover:shadow-md transition-all flex flex-col justify-between" data-category="accounting" data-keywords="bank accounts mfs wallets bkash nagad cash register counter sessions shifts drawer">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center border border-blue-100 shadow-2xs">
                            <i class="fas fa-wallet text-base"></i>
                        </div>
                        <span class="px-2.5 py-0.5 bg-blue-50 text-blue-700 text-2xs font-bold rounded-full border border-blue-200">Liquid Funds</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Banks, MFS &amp; Cash Registers</h3>
                    <p class="text-xs text-gray-600 leading-relaxed mb-5">Physical cash drawer register shift sessions, bank account reconciliations, and mobile banking wallets.</p>
                </div>
                <div class="flex items-center gap-2 pt-2 border-t border-gray-100">
                    @if(Route::has('banks.index'))
                    <a href="{{ route('banks.index') }}" class="inline-flex items-center px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold rounded-lg transition-colors border border-blue-200">
                        <i class="fas fa-university mr-1 text-2xs"></i> Banks &amp; MFS
                    </a>
                    @endif
                    @if(Route::has('cash-register.index'))
                    <a href="{{ route('cash-register.index') }}" class="inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-lg transition-colors">
                        <i class="fas fa-cash-register mr-1 text-2xs"></i> Registers
                    </a>
                    @endif
                </div>
            </div>

            {{-- Double-Entry Journal Vouchers --}}
            @if(Route::has('vouchers.index'))
            <a href="{{ route('vouchers.index') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-slate-400 hover:shadow-md transition-all block" data-category="accounting" data-keywords="vouchers journal receipt payment contra credit debit double entry transactions">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-slate-100 text-slate-800 rounded-xl flex items-center justify-center border border-slate-200 shadow-2xs">
                        <i class="fas fa-book text-base"></i>
                    </div>
                    <i class="fas fa-arrow-right text-gray-400 group-hover:text-slate-800 group-hover:translate-x-0.5 transition-all text-xs"></i>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Journal Vouchers Register</h3>
                <p class="text-xs text-gray-600">Audit all posted, draft, and reversed double-entry journal, receipt, and payment vouchers.</p>
            </a>
            @endif
        </div>
    </div>
    @endcanModule

    {{-- 6. EMI & Installment Loan Reports Section --}}
    @if(Route::has('emi.reports.active'))
    <div class="report-section space-y-4" data-section="emi">
        <div class="flex items-center space-x-2.5 pb-1 border-b border-gray-200">
            <div class="w-2.5 h-2.5 bg-blue-600 rounded-full"></div>
            <h2 class="text-base font-bold text-gray-900 uppercase tracking-wider">EMI &amp; Installment Loan Intelligence</h2>
            <span class="text-2xs font-semibold bg-blue-50 text-blue-700 border border-blue-200 px-2.5 py-0.5 rounded-full">Installments &amp; Default Risk</span>
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            {{-- Active EMI Accounts --}}
            <a href="{{ route('emi.reports.active') }}" class="report-card group bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs hover:border-blue-300 hover:shadow-md transition-all block" data-category="emi" data-keywords="active emi installment ongoing loan customers running plans">
                <div class="w-10 h-10 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center border border-blue-100 shadow-2xs mb-3">
                    <i class="fas fa-business-time text-sm"></i>
                </div>
                <h3 class="text-sm font-bold text-gray-900 mb-1">Active EMI Agreements</h3>
                <p class="text-2xs text-gray-600">Running installment accounts, total financed amount, and upcoming collection dates.</p>
            </a>

            {{-- Overdue Installments --}}
            @if(Route::has('emi.reports.overdue'))
            <a href="{{ route('emi.reports.overdue') }}" class="report-card group bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs hover:border-rose-300 hover:shadow-md transition-all block" data-category="emi" data-keywords="overdue installments missed payments default risk emi loan penalty">
                <div class="w-10 h-10 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center border border-rose-100 shadow-2xs mb-3">
                    <i class="fas fa-exclamation-triangle text-sm"></i>
                </div>
                <h3 class="text-sm font-bold text-gray-900 mb-1">Overdue Installments &amp; Risk</h3>
                <p class="text-2xs text-gray-600">Late payments, default risks, penalty accruals, and customer collection contact history.</p>
            </a>
            @endif

            {{-- Completed EMI --}}
            @if(Route::has('emi.reports.completed'))
            <a href="{{ route('emi.reports.completed') }}" class="report-card group bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs hover:border-emerald-300 hover:shadow-md transition-all block" data-category="emi" data-keywords="completed emi fully cleared paid installment loan settled closed">
                <div class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center border border-emerald-100 shadow-2xs mb-3">
                    <i class="fas fa-check-double text-sm"></i>
                </div>
                <h3 class="text-sm font-bold text-gray-900 mb-1">Completed EMI Agreements</h3>
                <p class="text-2xs text-gray-600">Fully recovered installment agreements, clearance certificates, and settled accounts.</p>
            </a>
            @endif

            {{-- EMI Markup & Profit --}}
            @if(Route::has('emi.reports.profit'))
            <a href="{{ route('emi.reports.profit') }}" class="report-card group bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs hover:border-orange-300 hover:shadow-md transition-all block" data-category="emi" data-keywords="emi profit interest income markups earned loan installment revenue">
                <div class="w-10 h-10 bg-orange-50 text-orange-600 rounded-xl flex items-center justify-center border border-orange-100 shadow-2xs mb-3">
                    <i class="fas fa-percent text-sm"></i>
                </div>
                <h3 class="text-sm font-bold text-gray-900 mb-1">EMI Profit &amp; Markups</h3>
                <p class="text-2xs text-gray-600">Interest and markup revenue earned from financing installment purchases.</p>
            </a>
            @endif
        </div>
    </div>
    @endif

    {{-- 7. Governance, Auditing & Workforce Section --}}
    <div class="report-section space-y-4" data-section="governance">
        <div class="flex items-center space-x-2.5 pb-1 border-b border-gray-200">
            <div class="w-2.5 h-2.5 bg-slate-700 rounded-full"></div>
            <h2 class="text-base font-bold text-gray-900 uppercase tracking-wider">Governance, Auditing &amp; Workforce</h2>
            <span class="text-2xs font-semibold bg-gray-100 text-gray-700 border border-gray-300 px-2.5 py-0.5 rounded-full">Compliance &amp; Security</span>
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {{-- Scheduled Reports --}}
            @if(Route::has('reports.scheduled-reports.index'))
            <a href="{{ route('reports.scheduled-reports.index') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-teal-300 hover:shadow-md transition-all block" data-category="governance" data-keywords="scheduled reports automated email sales stock purchase cron background">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-teal-50 text-teal-600 rounded-xl flex items-center justify-center border border-teal-100 shadow-2xs">
                        <i class="fas fa-clock text-base"></i>
                    </div>
                    <span class="px-2.5 py-0.5 bg-teal-50 text-teal-700 text-2xs font-bold rounded-full border border-teal-200">Cron</span>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Automated Scheduled Reports</h3>
                <p class="text-xs text-gray-600">Configure automated daily, weekly, or monthly report dispatches directly to stakeholder inboxes.</p>
            </a>
            @endif

            {{-- System Audit Logs --}}
            @if(Route::has('audit-logs.index'))
            <a href="{{ route('audit-logs.index') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-indigo-300 hover:shadow-md transition-all block" data-category="governance" data-keywords="system audit logs user actions ip security pin override staff traceability">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center border border-indigo-100 shadow-2xs">
                        <i class="fas fa-shield-alt text-base"></i>
                    </div>
                    <span class="px-2.5 py-0.5 bg-indigo-50 text-indigo-700 text-2xs font-bold rounded-full border border-indigo-200">Security</span>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">System Audit Trail &amp; Logs</h3>
                <p class="text-xs text-gray-600">Chronological activity logs tracking user logins, critical data mutations, and supervisor PIN overrides.</p>
            </a>
            @endif

            {{-- Staff Profiles & Payroll Directory --}}
            @if(Route::has('employees.index'))
            <a href="{{ route('employees.index') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-orange-300 hover:shadow-md transition-all block" data-category="governance" data-keywords="employees staff directory workforce roles salaries departments payroll compensation hr">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-orange-50 text-orange-600 rounded-xl flex items-center justify-center border border-orange-100 shadow-2xs">
                        <i class="fas fa-users text-base"></i>
                    </div>
                    <span class="px-2.5 py-0.5 bg-orange-50 text-orange-700 text-2xs font-bold rounded-full border border-orange-200">Directory</span>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Staff Profiles &amp; Payroll Directory</h3>
                <p class="text-xs text-gray-600">Employee roster, department allocations, basic salary compensation, and active workforce status.</p>
            </a>
            @endif

            {{-- Shift Logs & Cash Float --}}
            @if(Route::has('shifts.index'))
            <a href="{{ route('shifts.index') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-emerald-300 hover:shadow-md transition-all block" data-category="governance" data-keywords="shift logs register opening float closing cash variance cashier reconciliation hr">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center border border-emerald-100 shadow-2xs">
                        <i class="fas fa-cash-register text-base"></i>
                    </div>
                    <span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-700 text-2xs font-bold rounded-full border border-emerald-200">Registers</span>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Shift Sessions &amp; Float Reconciliations</h3>
                <p class="text-xs text-gray-600">Cash register shift sessions, opening/closing cash floats, variance audits, and cashier handovers.</p>
            </a>
            @endif

            {{-- Staff Attendance Summary --}}
            @if(Route::has('attendance.index'))
            <a href="{{ route('attendance.index') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-blue-300 hover:shadow-md transition-all block" data-category="governance" data-keywords="employee attendance workforce check in check out working hours shifts hr">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center border border-blue-100 shadow-2xs">
                        <i class="fas fa-user-clock text-base"></i>
                    </div>
                    <span class="px-2.5 py-0.5 bg-blue-50 text-blue-700 text-2xs font-bold rounded-full border border-blue-200">Workforce</span>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Staff Attendance Summary</h3>
                <p class="text-xs text-gray-600">Employee daily check-in, check-out, working hours, and monthly attendance percentage metrics.</p>
            </a>
            @endif

            {{-- Staff Sales Commissions --}}
            @if(Route::has('commissions.index'))
            <a href="{{ route('commissions.index') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-amber-300 hover:shadow-md transition-all block" data-category="governance" data-keywords="sales staff commissions payouts disbursement performance incentives">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center border border-amber-100 shadow-2xs">
                        <i class="fas fa-hand-holding-usd text-base"></i>
                    </div>
                    <span class="px-2.5 py-0.5 bg-amber-50 text-amber-700 text-2xs font-bold rounded-full border border-amber-200">Incentives</span>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Staff Commissions Ledger</h3>
                <p class="text-xs text-gray-600">Track and disburse sales performance commissions, tier-based incentives, and staff payout records.</p>
            </a>
            @endif

            {{-- GDPR & Customer Privacy --}}
            @if(Route::has('reports.gdpr'))
            <a href="{{ route('reports.gdpr') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-slate-400 hover:shadow-md transition-all block" data-category="governance" data-keywords="gdpr customer data privacy portability erasure export compliance">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-slate-100 text-slate-700 rounded-xl flex items-center justify-center border border-slate-200 shadow-2xs">
                        <i class="fas fa-user-shield text-base"></i>
                    </div>
                    <span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 text-2xs font-bold rounded-full border border-slate-200">GDPR</span>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">GDPR &amp; Data Privacy Hub</h3>
                <p class="text-xs text-gray-600">Customer personal data portability, verified right-to-be-forgotten erasure, and regulatory compliance.</p>
            </a>
            @endif

            {{-- System Diagnostic & Error Logs --}}
            @if(Route::has('settings.logs'))
            <a href="{{ route('settings.logs') }}" class="report-card group bg-white rounded-2xl p-6 border border-gray-200/90 shadow-xs hover:border-rose-300 hover:shadow-md transition-all block" data-category="governance" data-keywords="system diagnostic error logs exceptions server health debugging">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center border border-rose-100 shadow-2xs">
                        <i class="fas fa-terminal text-base"></i>
                    </div>
                    <span class="px-2.5 py-0.5 bg-rose-50 text-rose-700 text-2xs font-bold rounded-full border border-rose-200">Diagnostics</span>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">System Diagnostic &amp; Logs</h3>
                <p class="text-xs text-gray-600">Inspect server runtime logs, background job exceptions, and performance diagnostic alerts.</p>
            </a>
            @endif
        </div>
    </div>

    {{-- Empty State when search returns 0 results --}}
    <div id="noResultsContainer" class="hidden bg-white rounded-2xl p-12 text-center border border-gray-200/90 shadow-xs">
        <div class="w-16 h-16 bg-gray-100 text-gray-400 rounded-2xl flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-search text-2xl"></i>
        </div>
        <h3 class="text-lg font-bold text-gray-900 mb-1">No reports matching your search</h3>
        <p class="text-xs sm:text-sm text-gray-500 max-w-md mx-auto mb-5">
            We couldn't find any reports or statements matching your query. Try searching for other terms like <code class="bg-gray-100 px-1.5 py-0.5 rounded text-orange-600">profit</code>, <code class="bg-gray-100 px-1.5 py-0.5 rounded text-orange-600">stock</code>, or <code class="bg-gray-100 px-1.5 py-0.5 rounded text-orange-600">ledger</code>.
        </p>
        <button type="button" onclick="resetReportSearch()" class="inline-flex items-center px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold rounded-xl transition-colors shadow-2xs">
            <i class="fas fa-undo mr-1.5"></i> Reset Search Filter
        </button>
    </div>

</div>

{{-- Interactive Filter & Search Script --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('reportSearchInput');
        const clearBtn = document.getElementById('clearSearchBtn');
        const categoryPills = document.querySelectorAll('.category-pill');
        const reportCards = document.querySelectorAll('.report-card');
        const reportSections = document.querySelectorAll('.report-section');
        const noResults = document.getElementById('noResultsContainer');

        let activeCategory = 'all';

        function filterReports() {
            const query = (searchInput.value || '').trim().toLowerCase();
            let visibleCount = 0;

            if (query.length > 0) {
                clearBtn.classList.remove('hidden');
            } else {
                clearBtn.classList.add('hidden');
            }

            reportCards.forEach(card => {
                const category = card.getAttribute('data-category') || '';
                const keywords = (card.getAttribute('data-keywords') || '').toLowerCase();
                const cardText = card.innerText.toLowerCase();

                const matchesCategory = (activeCategory === 'all' || category === activeCategory);
                const matchesQuery = !query || keywords.includes(query) || cardText.includes(query);

                if (matchesCategory && matchesQuery) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            // Update sections visibility based on child cards
            reportSections.forEach(section => {
                const visibleCards = section.querySelectorAll('.report-card:not([style*="display: none"])');
                if (visibleCards.length > 0) {
                    section.style.display = '';
                } else {
                    section.style.display = 'none';
                }
            });

            if (visibleCount === 0) {
                noResults.classList.remove('hidden');
            } else {
                noResults.classList.add('hidden');
            }
        }

        searchInput.addEventListener('input', filterReports);

        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            filterReports();
            searchInput.focus();
        });

        window.resetReportSearch = function() {
            searchInput.value = '';
            activeCategory = 'all';
            updatePillStyles();
            filterReports();
        };

        categoryPills.forEach(pill => {
            pill.addEventListener('click', function() {
                activeCategory = this.getAttribute('data-category');
                updatePillStyles();
                filterReports();
            });
        });

        function updatePillStyles() {
            categoryPills.forEach(pill => {
                if (pill.getAttribute('data-category') === activeCategory) {
                    pill.className = 'category-pill px-3.5 py-1.5 rounded-xl bg-orange-600 text-white shadow-2xs transition-colors whitespace-nowrap';
                } else {
                    pill.className = 'category-pill px-3.5 py-1.5 rounded-xl bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors whitespace-nowrap';
                }
            });
        }
    });
</script>
@endsection
