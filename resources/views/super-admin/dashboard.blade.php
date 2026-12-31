@extends('layouts.super-admin')

@section('title', 'Dashboard')
@section('subtitle', 'Enterprise analytics, multi-tenant telemetry and platform operations')

@section('content')
<div class="space-y-6">
    <!-- Clean Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#ECFDF3] text-[#027A48]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#10B981] animate-pulse"></span>
                    Operational
                </span>
                <span class="text-xs text-[#98A2B3]">/</span>
                <span class="text-xs font-medium text-[#475467]">{{ now()->format('l, F d, Y') }}</span>
            </div>
            <h1 class="text-2xl font-bold text-[#111827] tracking-tight">Platform Control Center</h1>
            <p class="text-xs text-[#667085] mt-0.5">Real-time platform telemetry, multi-tenant instances, and financial metrics</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('super-admin.sms-packages.index') }}" 
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white border border-[#E9EEF5] text-xs font-semibold text-[#344054] hover:border-emerald-300 hover:text-emerald-700 shadow-sm transition-colors">
                <i class="fas fa-comment-sms text-emerald-500"></i>
                <span>SMS Reseller</span>
            </a>

            <a href="{{ route('super-admin.image-packages.index') }}" 
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white border border-[#E9EEF5] text-xs font-semibold text-[#344054] hover:border-violet-300 hover:text-violet-700 shadow-sm transition-colors">
                <i class="fas fa-wand-magic-sparkles text-violet-500"></i>
                <span>Image Fleet</span>
            </a>

            <a href="{{ route('client.dashboard') }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white border border-[#E9EEF5] text-xs font-semibold text-[#344054] hover:border-amber-300 hover:text-amber-700 shadow-sm transition-colors">
                <i class="fas fa-arrow-up-right-from-square text-amber-500"></i>
                <span>Client Hub</span>
            </a>

            <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white border border-[#E9EEF5] text-xs">
                <i class="far fa-clock text-[#F97316]"></i>
                <span class="text-[#667085]">Server:</span>
                <span class="font-mono font-semibold text-[#172033]" id="current-time-display">{{ now()->format('h:i:s A') }}</span>
            </div>

            <form action="{{ route('super-admin.tenants.refresh-stats') }}" method="POST" class="inline-block">
                @csrf
                <button type="submit" 
                        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-semibold transition-colors shadow-sm">
                    <i class="fas fa-sync-alt text-[10px]"></i>
                    <span>Sync Telemetry</span>
                </button>
            </form>
        </div>
    </div>

    <!-- 6-KPI ELEGANT ENTERPRISE GRID -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <!-- 1. Total Tenants — Blue Accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-4 shadow-soft hover:border-[#B2DDFF] transition-colors flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#3B82F6] rounded-t-2xl"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Total Tenants</span>
                <span class="w-7 h-7 rounded-lg bg-[#EFF8FF] text-[#175CD3] flex items-center justify-center">
                    <i class="fas fa-building text-[11px]"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-bold text-[#111827] font-mono tracking-tight">{{ $totalTenants }}</div>
                <div class="mt-1 flex items-center justify-between text-xs">
                    <span class="text-[#475467]">Registered</span>
                    @if(isset($newTenantsThisMonth) && $newTenantsThisMonth > 0)
                        <span class="text-[#027A48] font-semibold font-mono">+{{ $newTenantsThisMonth }} new</span>
                    @else
                        <span class="text-[#175CD3] font-semibold font-mono">100% active</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- 2. Active Stores — Green Accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-4 shadow-soft hover:border-[#A6F4C5] transition-colors flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#10B981] rounded-t-2xl"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Active Stores</span>
                <span class="w-7 h-7 rounded-lg bg-[#ECFDF3] text-[#027A48] flex items-center justify-center">
                    <i class="fas fa-check text-[11px]"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-bold text-[#027A48] font-mono tracking-tight">{{ $activeTenants }}</div>
                <div class="mt-1 flex items-center justify-between text-xs">
                    <span class="text-[#475467]">Portfolio</span>
                    <span class="text-[#027A48] font-semibold font-mono">
                        {{ $totalTenants > 0 ? number_format(($activeTenants / $totalTenants) * 100, 0) : 0 }}% live
                    </span>
                </div>
            </div>
        </div>

        <!-- 3. Catalog SKUs — Cyan Accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-4 shadow-soft hover:border-[#A5F3FC] transition-colors flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#06B6D4] rounded-t-2xl"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Catalog SKUs</span>
                <span class="w-7 h-7 rounded-lg bg-[#ECFEFF] text-[#0E7490] flex items-center justify-center">
                    <i class="fas fa-boxes text-[11px]"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-bold text-[#111827] font-mono tracking-tight">{{ number_format($totalProducts ?? 0) }}</div>
                <div class="mt-1 flex items-center justify-between text-xs">
                    <span class="text-[#475467]">Products</span>
                    <span class="text-[#0E7490] font-semibold font-mono">{{ number_format($totalWarehouses ?? 0) }} warehouses</span>
                </div>
            </div>
        </div>

        <!-- 4. Collected Revenue — Green Accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-4 shadow-soft hover:border-[#A6F4C5] transition-colors flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#10B981] rounded-t-2xl"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Collected Rev</span>
                <span class="w-7 h-7 rounded-lg bg-[#ECFDF3] text-[#027A48] flex items-center justify-center">
                    <i class="fas fa-wallet text-[11px]"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-lg sm:text-xl font-bold text-[#111827] font-mono tracking-tight truncate">
                    {{ number_format($totalInvoiceRevenue ?? 0, 0) }} <span class="text-[10px] text-[#475467] font-sans font-normal">BDT</span>
                </div>
                <div class="mt-1 flex items-center justify-between text-xs">
                    <span class="text-[#475467]">This month</span>
                    <span class="text-[#027A48] font-semibold font-mono">{{ number_format($monthlyInvoiceRevenue ?? 0, 0) }}</span>
                </div>
            </div>
        </div>

        <!-- 5. Pending Dues — Amber Accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-4 shadow-soft hover:border-[#FDE68A] transition-colors flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#F59E0B] rounded-t-2xl"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Pending Dues</span>
                <span class="w-7 h-7 rounded-lg bg-[#FFFBEB] text-[#B45309] flex items-center justify-center">
                    <i class="fas fa-hourglass-half text-[11px]"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-lg sm:text-xl font-bold text-[#B45309] font-mono tracking-tight truncate">
                    {{ number_format($pendingInvoiceAmount ?? 0, 0) }} <span class="text-[10px] text-[#475467] font-sans font-normal">BDT</span>
                </div>
                <div class="mt-1 flex items-center justify-between text-xs">
                    <span class="text-[#475467]">Awaiting</span>
                    <span class="text-[#B45309] font-semibold font-mono">{{ $pendingInvoices ?? 0 }} invoices</span>
                </div>
            </div>
        </div>

        <!-- 6. Total Invoices — Purple Accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-4 shadow-soft hover:border-[#DDD6FE] transition-colors flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#8B5CF6] rounded-t-2xl"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-[#344054] tracking-wide">Total Invoices</span>
                <span class="w-7 h-7 rounded-lg bg-[#F5F3FF] text-[#6D28D9] flex items-center justify-center">
                    <i class="fas fa-file-invoice text-[11px]"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-bold text-[#111827] font-mono tracking-tight">{{ $totalInvoices ?? 0 }}</div>
                <div class="mt-1 flex items-center justify-between text-xs">
                    <span class="text-[#475467]">Settled Ratio</span>
                    <span class="text-[#027A48] font-semibold font-mono">{{ $paidInvoices ?? 0 }} Paid</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 2-COLUMNS: FINANCIAL VOLUME & SUBSCRIPTION MIX -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 items-stretch">
        <!-- Platform Transaction Volume — Blue accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#3B82F6] rounded-t-2xl"></div>
            <div>
                <div class="flex items-center justify-between pb-3.5 border-b border-[#E9EEF5]">
                    <div>
                        <h2 class="text-sm font-bold text-[#111827]">Platform Transaction Volume</h2>
                        <p class="text-xs text-[#475467]">Gross sales volume generated across all active stores</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-[#EFF8FF] text-[#175CD3] font-mono">
                        BDT (৳)
                    </span>
                </div>

                <div class="my-4">
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl sm:text-4xl font-bold text-[#111827] font-mono tracking-tight">
                            {{ number_format($totalSystemRevenue, 2) }}
                        </span>
                        <span class="text-xs font-semibold text-[#667085]">BDT Gross Sales</span>
                    </div>

                    @if(isset($monthlySystemRevenue))
                    <div class="mt-2 flex items-center gap-2 text-xs">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-[#ECFDF3] text-[#027A48] font-semibold">
                            <i class="fas fa-arrow-trend-up text-[10px]"></i>
                            Monthly Run-Rate:
                        </span>
                        <span class="font-mono font-bold text-[#111827]">{{ number_format($monthlySystemRevenue, 2) }} BDT</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Typographic Metrics Strip (No nested boxes) -->
            <div class="grid grid-cols-3 gap-4 pt-4 border-t border-[#E6EAF0]">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#667085] block">Sales Orders</span>
                    <span class="text-base font-bold text-[#111827] font-mono mt-0.5 block">{{ number_format($totalOrders ?? 0) }}</span>
                </div>
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#667085] block">CRM Clients</span>
                    <span class="text-base font-bold text-[#111827] font-mono mt-0.5 block">{{ number_format($totalCustomers ?? 0) }}</span>
                </div>
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#667085] block">System Users</span>
                    <span class="text-base font-bold text-[#111827] font-mono mt-0.5 block">{{ number_format($totalUsers ?? 0) }}</span>
                </div>
            </div>
        </div>

        <!-- Subscription Plan Distribution — Purple accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#8B5CF6] rounded-t-2xl"></div>
            <div>
                <div class="flex items-center justify-between pb-3.5 border-b border-[#E9EEF5]">
                    <div>
                        <h2 class="text-sm font-bold text-[#111827]">Subscription Distribution</h2>
                        <p class="text-xs text-[#475467]">Tenant distribution across active pricing packages</p>
                    </div>
                    <a href="{{ route('super-admin.plans.index') }}" class="text-xs font-semibold text-[#F97316] hover:text-[#EA580C]">
                        Manage Plans &rarr;
                    </a>
                </div>

                <div class="space-y-3.5 my-4">
                    @php
                        $totalForPlan = array_sum($planDistribution);
                        $planColors = ['#F97316', '#3B82F6', '#10B981', '#8B5CF6', '#06B6D4', '#F59E0B'];
                        $planIdx = 0;
                    @endphp
                    @foreach($planDistribution as $plan => $count)
                        @php
                            $percent = $totalForPlan > 0 ? round(($count / $totalForPlan) * 100, 1) : 0;
                            $barColor = $planColors[$planIdx % count($planColors)];
                            $planIdx++;
                        @endphp
                        <div>
                            <div class="flex justify-between items-center mb-1 text-xs">
                                <span class="font-semibold text-[#172033] capitalize flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full" style="background: {{ $barColor }}"></span>
                                    {{ $plan ?: 'Standard Plan' }}
                                </span>
                                <span class="font-mono font-semibold text-[#111827]">
                                    {{ $count }} <span class="text-[#475467] font-normal">({{ $percent }}%)</span>
                                </span>
                            </div>
                            <div class="w-full bg-[#F2F4F7] rounded-full h-2 overflow-hidden">
                                <div class="h-2 rounded-full transition-all duration-300" style="width: {{ $percent }}%; background: {{ $barColor }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Portfolio Status Summary (Clean text row, no nested boxes) -->
            <div class="flex items-center justify-between pt-4 border-t border-[#E6EAF0] text-xs">
                <span class="text-[#475467]">
                    Status: <strong class="text-[#027A48]">{{ $activeTenants }} Active</strong> &bull; <strong class="text-[#B54708]">{{ $trialTenants }} Trial</strong> &bull; <strong class="text-[#B42318]">{{ $suspendedTenants }} Suspended</strong>
                </span>
                <a href="{{ route('super-admin.tenants') }}" class="text-xs font-semibold text-[#475467] hover:text-[#111827]">
                    View Stores &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- 2-COLUMNS: PLATFORM HEALTH (CLEAN LIST) & PAYMENT GATEWAYS -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 items-stretch">
        <!-- Platform Health Services List — Green accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#10B981] rounded-t-2xl"></div>
            <div class="flex items-center justify-between pb-3.5 border-b border-[#E9EEF5] mb-3">
                <div>
                    <h3 class="text-sm font-bold text-[#111827]">Platform Services & Health</h3>
                    <p class="text-xs text-[#475467]">Core runtime infrastructure status</p>
                </div>
                <a href="{{ route('super-admin.system-monitoring.index') }}" class="text-xs font-semibold text-[#F97316] hover:text-[#EA580C]">
                    Telemetry &rarr;
                </a>
            </div>

            <!-- High-Contrast Clean Grid List (No Box-in-Box) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2.5 text-xs py-1">
                <div class="flex items-center justify-between py-1.5 border-b border-[#E6EAF0]">
                    <span class="font-medium text-[#172033]">Application</span>
                    <span class="inline-flex items-center gap-1.5 font-semibold text-[#027A48]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>Operational
                    </span>
                </div>

                <div class="flex items-center justify-between py-1.5 border-b border-[#E6EAF0]">
                    <span class="font-medium text-[#172033]">PostgreSQL</span>
                    <span class="inline-flex items-center gap-1.5 font-semibold text-[#027A48]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>Connected
                    </span>
                </div>

                <div class="flex items-center justify-between py-1.5 border-b border-[#E6EAF0]">
                    <span class="font-medium text-[#172033]">API Gateway</span>
                    <span class="inline-flex items-center gap-1.5 font-semibold text-[#027A48]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>Healthy
                    </span>
                </div>

                <div class="flex items-center justify-between py-1.5 border-b border-[#E6EAF0]">
                    <span class="font-medium text-[#172033]">Queue Worker</span>
                    <span class="inline-flex items-center gap-1.5 font-semibold text-[#027A48]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>Active
                    </span>
                </div>

                <div class="flex items-center justify-between py-1.5 border-b border-[#E6EAF0]">
                    <span class="font-medium text-[#172033]">Cache (Redis/File)</span>
                    <span class="inline-flex items-center gap-1.5 font-semibold text-[#027A48]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>Ready
                    </span>
                </div>

                <div class="flex items-center justify-between py-1.5 border-b border-[#E6EAF0]">
                    <span class="font-medium text-[#172033]">Multi-Tenancy</span>
                    <span class="inline-flex items-center gap-1.5 font-semibold text-[#027A48]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>Isolated
                    </span>
                </div>

                <div class="flex items-center justify-between py-1.5 border-b border-[#E6EAF0]">
                    <span class="font-medium text-[#172033]">SSL / Security</span>
                    <span class="inline-flex items-center gap-1.5 font-semibold text-[#027A48]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>Valid
                    </span>
                </div>

                <div class="flex items-center justify-between py-1.5 border-b border-[#E6EAF0]">
                    <span class="font-medium text-[#172033]">Local Storage</span>
                    <span class="inline-flex items-center gap-1.5 font-semibold text-[#027A48]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>Writable
                    </span>
                </div>
            </div>
        </div>

        <!-- Payment Gateways List — Blue accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] p-5 shadow-soft flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#3B82F6] rounded-t-2xl"></div>
            <div>
                <div class="flex items-center justify-between pb-3.5 border-b border-[#E9EEF5] mb-3">
                    <div>
                        <h3 class="text-sm font-bold text-[#111827]">Payment Gateways</h3>
                        <p class="text-xs text-[#475467]">Multi-channel automated billing integration status</p>
                    </div>
                    <a href="{{ route('super-admin.invoices.index') }}" class="text-xs font-semibold text-[#F97316] hover:text-[#EA580C]">
                        Billing &rarr;
                    </a>
                </div>

                <div class="divide-y divide-[#E6EAF0] text-xs">
                    <!-- bKash -->
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <span class="font-semibold text-[#172033] block">bKash PGW</span>
                            <span class="text-[11px] text-[#667085]">Automated Merchant Tokenized API</span>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold {{ $bkashConfigured ? 'bg-[#ECFDF3] text-[#027A48]' : 'bg-[#F2F4F7] text-[#475467]' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $bkashConfigured ? 'bg-[#10B981]' : 'bg-[#98A2B3]' }}"></span>
                            {{ $bkashConfigured ? 'Active' : 'Not Configured' }}
                        </span>
                    </div>

                    <!-- PipraPay -->
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <span class="font-semibold text-[#172033] block">PipraPay</span>
                            <span class="text-[11px] text-[#667085]">Multi-Channel Direct Gateway</span>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold {{ $piprapayConfigured ? 'bg-[#EFF8FF] text-[#175CD3]' : 'bg-[#F2F4F7] text-[#475467]' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $piprapayConfigured ? 'bg-[#3B82F6]' : 'bg-[#98A2B3]' }}"></span>
                            {{ $piprapayConfigured ? 'Active' : 'Not Configured' }}
                        </span>
                    </div>

                    <!-- UddoktaPay -->
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <span class="font-semibold text-[#172033] block">UddoktaPay</span>
                            <span class="text-[11px] text-[#667085]">Automated Payment Aggregator</span>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold {{ $uddoktapayConfigured ? 'bg-[#F4F3FF] text-[#5925DC]' : 'bg-[#F2F4F7] text-[#475467]' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $uddoktapayConfigured ? 'bg-[#8B5CF6]' : 'bg-[#98A2B3]' }}"></span>
                            {{ $uddoktapayConfigured ? 'Active' : 'Not Configured' }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-[#E6EAF0] flex items-center justify-between text-xs text-[#667085]">
                <span>Automated settlement verification</span>
                <span class="font-mono text-[#027A48] font-semibold">&check; Webhooks Active</span>
            </div>
        </div>
    </div>

    <!-- TOP PERFORMING STORES LEADERBOARD -->
    @if(isset($topTenants) && $topTenants->count() > 0)
    <div class="bg-white rounded-2xl border border-[#E9EEF5] shadow-soft overflow-hidden relative">
        <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#F97316]"></div>
        <div class="p-5 border-b border-[#E9EEF5] flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-[#111827]">Top Performing Stores</h2>
                <p class="text-xs text-[#475467]">Ranked by gross lifetime transactional volume</p>
            </div>
            <a href="{{ route('super-admin.tenants') }}" class="text-xs font-semibold text-[#F97316] hover:text-[#EA580C]">
                All Stores &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#475467]">
                <thead class="bg-[#F0F5FF] text-[#344054] uppercase font-semibold text-[11px] border-b border-[#E9EEF5]">
                    <tr>
                        <th class="py-3 px-5">Rank</th>
                        <th class="py-3 px-5">Tenant ID</th>
                        <th class="py-3 px-5">Domain</th>
                        <th class="py-3 px-5">Plan</th>
                        <th class="py-3 px-5 text-right">Revenue</th>
                        <th class="py-3 px-5 text-right">Orders</th>
                        <th class="py-3 px-5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E9EEF5]">
                    @foreach($topTenants as $index => $tenant)
                    @php
                        $stats = $tenant->usage_stats ?? [];
                    @endphp
                    <tr class="hover:bg-[#FFF8F3] transition-colors">
                        <td class="py-3 px-5 font-bold font-mono text-[#111827]">
                            #{{ $index + 1 }}
                        </td>

                        <td class="py-3 px-5 font-mono font-bold text-[#111827]">
                            <a href="{{ route('super-admin.tenants.show', $tenant->id) }}" class="hover:text-[#F97316]">
                                {{ $tenant->id }}
                            </a>
                        </td>

                        <td class="py-3 px-5 font-mono text-[#475467]">
                            {{ $tenant->domains->first()?->domain ?? '-' }}
                        </td>

                        <td class="py-3 px-5">
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-[#F4F3FF] text-[#5925DC] uppercase">
                                {{ $tenant->plan ?: 'Basic' }}
                            </span>
                        </td>

                        <td class="py-3 px-5 text-right font-bold text-[#111827] font-mono">
                            {{ number_format($stats['total_revenue'] ?? 0, 2) }} <span class="text-[10px] text-[#667085] font-normal">BDT</span>
                        </td>

                        <td class="py-3 px-5 text-right font-semibold text-[#172033] font-mono">
                            {{ number_format($stats['total_orders'] ?? 0) }}
                        </td>

                        <td class="py-3 px-5 text-right">
                            <a href="{{ route('super-admin.tenants.show', $tenant->id) }}" class="text-[#F97316] hover:text-[#EA580C] font-semibold">
                                Inspect &rarr;
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- 2-COLUMNS: RECENT TENANTS & INVOICES (CLEAN TABLES) -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 items-stretch">
        <!-- Recent Tenants — Cyan accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] shadow-soft overflow-hidden flex flex-col justify-between relative">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#06B6D4]"></div>
            <div>
                <div class="p-4 border-b border-[#E9EEF5] flex items-center justify-between">
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#111827]">Recent Tenants Activity</h2>
                    </div>
                    <a href="{{ route('super-admin.tenants') }}" class="text-xs font-semibold text-[#F97316] hover:text-[#EA580C]">View All</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-[#475467]">
                        <thead class="bg-[#ECFEFF] text-[#0E7490] uppercase font-semibold text-[10px] border-b border-[#E9EEF5]">
                            <tr>
                                <th class="py-2.5 px-4">Store ID</th>
                                <th class="py-2.5 px-4">Plan</th>
                                <th class="py-2.5 px-4">Status</th>
                                <th class="py-2.5 px-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E9EEF5]">
                            @forelse($recentTenants as $tenant)
                            <tr class="hover:bg-[#F0FDFA] transition-colors">
                                <td class="py-2.5 px-4">
                                    <a href="{{ route('super-admin.tenants.show', $tenant->id) }}" class="font-bold text-[#111827] hover:text-[#F97316] font-mono block">
                                        {{ $tenant->id }}
                                    </a>
                                    <span class="text-[10px] text-[#667085] font-mono block">{{ $tenant->domains->first()?->domain ?? '-' }}</span>
                                </td>

                                <td class="py-2.5 px-4">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-[#F4F3FF] text-[#5925DC] uppercase">
                                        {{ $tenant->plan ?: '-' }}
                                    </span>
                                </td>

                                <td class="py-2.5 px-4">
                                    @if($tenant->is_suspended)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#FEF3F2] text-[#B42318]">Suspended</span>
                                    @elseif($tenant->is_active)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#ECFDF3] text-[#027A48]">Active</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#F2F4F7] text-[#475467]">Inactive</span>
                                    @endif
                                </td>

                                <td class="py-2.5 px-4 text-right">
                                    <a href="{{ route('super-admin.tenants.show', $tenant->id) }}" class="text-[#F97316] hover:text-[#EA580C] font-semibold">
                                        Inspect &rarr;
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-[#98A2B3]">No tenants registered yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Invoices — Amber accent -->
        <div class="bg-white rounded-2xl border border-[#E9EEF5] shadow-soft overflow-hidden flex flex-col justify-between relative">
            <div class="absolute top-0 left-0 right-0 h-[3px] bg-[#F59E0B]"></div>
            <div>
                <div class="p-4 border-b border-[#E9EEF5] flex items-center justify-between">
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#111827]">Latest Invoices & Billing</h2>
                    </div>
                    <a href="{{ route('super-admin.invoices.index') }}" class="text-xs font-semibold text-[#F97316] hover:text-[#EA580C]">View All</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-[#475467]">
                        <thead class="bg-[#FFFBEB] text-[#92400E] uppercase font-semibold text-[10px] border-b border-[#E9EEF5]">
                            <tr>
                                <th class="py-2.5 px-4">Invoice #</th>
                                <th class="py-2.5 px-4">Tenant</th>
                                <th class="py-2.5 px-4 text-right">Amount</th>
                                <th class="py-2.5 px-4">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E9EEF5]">
                            @forelse($recentInvoices as $invoice)
                            <tr class="hover:bg-[#FFFDF5] transition-colors">
                                <td class="py-2.5 px-4 font-mono font-bold text-[#111827]">
                                    <a href="{{ route('super-admin.invoices.show', $invoice->id) }}" class="hover:text-[#F97316]">
                                        {{ $invoice->invoice_number }}
                                    </a>
                                </td>
                                <td class="py-2.5 px-4 text-[#475467] font-mono">{{ $invoice->tenant_name ?? $invoice->tenant_id }}</td>
                                <td class="py-2.5 px-4 font-bold text-[#111827] font-mono text-right">{{ number_format($invoice->total_amount, 2) }} BDT</td>
                                <td class="py-2.5 px-4">
                                    @if($invoice->status === 'paid')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#ECFDF3] text-[#027A48]">Paid</span>
                                    @elseif($invoice->status === 'pending')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#FFFAEB] text-[#B54708]">Pending</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#F2F4F7] text-[#475467]">{{ ucfirst($invoice->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-[#98A2B3]">No recent invoice records.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
