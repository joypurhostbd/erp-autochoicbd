@extends('layouts.app')

@section('title', 'Customer Loyalty History — ' . $customer->name)

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 bg-purple-50 text-purple-700 rounded-xl flex items-center justify-center border border-purple-200 shadow-2xs font-bold text-lg">
                <i class="fas fa-star"></i>
            </div>
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Loyalty Points Ledger</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-purple-50 text-purple-800 border border-purple-200">
                        {{ ucfirst($calculatedLevel ?? 'bronze') }} Member
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-2">
                    <span>Customer: <a href="{{ route('customers.show', $customer->id) }}" class="font-bold text-slate-800 hover:text-orange-600 underline">{{ $customer->name }}</a></span>
                    <span>•</span>
                    <span>ID: #{{ $customer->id }}</span>
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('customers.show', $customer->id) }}" class="inline-flex items-center px-3.5 py-2 border border-slate-200 rounded-xl shadow-2xs text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition-colors">
                <i class="fas fa-arrow-left mr-1.5 text-slate-500"></i> Back to Profile
            </a>
        </div>
    </div>

    <!-- Active Loyalty Policy Banner (Flat Clean Design) -->
    <div class="rounded-xl border border-purple-200 bg-purple-50/60 p-3.5 text-xs text-purple-950 flex items-center justify-between flex-wrap gap-2">
        <div class="flex items-center gap-2">
            <i class="fas fa-circle-info text-purple-600 text-sm"></i>
            <span>
                Earn Rate: <strong>{{ number_format((float)($loyaltyPointsEarnRate ?? 1), 2) }} pt(s)</strong> per 100 {{ $storeCurrency ?? 'BDT' }} spent • 
                Redeem Value: <strong>{{ number_format((float)($loyaltyPointsRedeemRate ?? 1), 2) }} {{ $storeCurrency ?? 'BDT' }}</strong> per point.
            </span>
        </div>
        <span class="text-2xs font-semibold text-purple-800 uppercase tracking-wider">Automated Rewards Engine</span>
    </div>

    <!-- Summary KPI Metric Cards (Flat Standard ERP Theme) -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Membership Tier -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Tier Status</p>
                    <p class="text-xl font-bold text-purple-800">{{ ucfirst($calculatedLevel ?? 'bronze') }}</p>
                </div>
                <div class="w-11 h-11 bg-purple-50 text-purple-700 rounded-xl border border-purple-100 flex items-center justify-center shrink-0">
                    <i class="fas fa-award text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 text-2xs text-slate-500">
                <span>Active reward tier</span>
            </div>
        </div>

        <!-- Available Balance -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Available Points</p>
                    <p class="text-2xl font-bold text-slate-900 font-mono">{{ number_format($actualLoyaltyPoints ?? $customer->loyalty_points, 0) }} <span class="text-xs font-semibold text-slate-500">pts</span></p>
                </div>
                <div class="w-11 h-11 bg-emerald-50 text-emerald-700 rounded-xl border border-emerald-100 flex items-center justify-center shrink-0">
                    <i class="fas fa-coins text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 text-2xs text-slate-500 flex items-center justify-between">
                <span>Monetary Value:</span>
                <span class="font-bold text-emerald-700 font-mono">{{ number_format(($actualLoyaltyPoints ?? 0) * ($loyaltyPointsRedeemRate ?? 1), 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
            </div>
        </div>

        <!-- Lifetime Spent -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Lifetime Gross Spent</p>
                    <p class="text-2xl font-bold text-slate-900 font-mono">{{ number_format($actualTotalSpent ?? $customer->total_spent, 2) }}</p>
                </div>
                <div class="w-11 h-11 bg-blue-50 text-blue-700 rounded-xl border border-blue-100 flex items-center justify-center shrink-0">
                    <i class="fas fa-receipt text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 text-2xs text-slate-500">
                <span>Completed orders only</span>
            </div>
        </div>

        <!-- Total Orders -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Completed Orders</p>
                    <p class="text-2xl font-bold text-slate-900 font-mono">{{ number_format($actualTotalOrders ?? $customer->total_orders) }}</p>
                </div>
                <div class="w-11 h-11 bg-slate-100 text-slate-700 rounded-xl border border-slate-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-shopping-cart text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 text-2xs text-slate-500">
                <span>Eligible purchase transactions</span>
            </div>
        </div>
    </div>

    <!-- Loyalty Transaction Ledger Table (Flat ERP Theme) -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 bg-slate-100 text-slate-700 rounded-lg flex items-center justify-center border border-slate-200">
                    <i class="fas fa-history text-xs"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Points Accrual &amp; Redemption History</h2>
                    <p class="text-2xs text-slate-500">Order-level ledger of loyalty points earned and redeemed</p>
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-2xs font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="px-4 py-3.5">Date</th>
                        <th scope="col" class="px-4 py-3.5">Order Number</th>
                        <th scope="col" class="px-4 py-3.5 text-right">Order Amount</th>
                        <th scope="col" class="px-4 py-3.5 text-right">Points Earned (+)</th>
                        <th scope="col" class="px-4 py-3.5 text-right">Points Redeemed (&minus;)</th>
                        <th scope="col" class="px-4 py-3.5">Order Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                    @forelse($loyaltyHistory as $order)
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">
                            {{ $order->order_date ? $order->order_date->format('M d, Y') : '—' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 font-mono font-bold text-orange-600">
                            <a href="{{ route('sales-orders.show', $order->id) }}" class="hover:underline">{{ $order->order_number }}</a>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-slate-900 text-right font-mono font-semibold">
                            {{ number_format($order->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-emerald-700 text-right font-mono font-bold">
                            @if($order->loyalty_points_earned > 0)
                                <span class="inline-flex items-center">
                                    <i class="fas fa-plus mr-1 text-3xs"></i>{{ number_format($order->loyalty_points_earned, 0) }}
                                </span>
                            @else
                                <span class="text-slate-300 font-normal">—</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-rose-600 text-right font-mono font-bold">
                            @if($order->loyalty_points_used > 0)
                                <span class="inline-flex items-center">
                                    <i class="fas fa-minus mr-1 text-3xs"></i>{{ number_format($order->loyalty_points_used, 0) }}
                                </span>
                            @else
                                <span class="text-slate-300 font-normal">—</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            @php
                                $st = $order->status;
                                $stClass = match($st) {
                                    'completed' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'pending' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    'cancelled', 'voided' => 'bg-rose-50 text-rose-800 border-rose-200',
                                    default => 'bg-slate-100 text-slate-800 border-slate-200',
                                };
                            @endphp
                            <span class="inline-flex rounded-full px-2 py-0.5 text-2xs font-semibold border {{ $stClass }}">
                                {{ ucfirst($st) }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-xs text-slate-500">
                            <i class="fas fa-history text-3xl text-slate-300 mb-2 block"></i>
                            <p class="font-bold text-slate-800 text-sm">No Loyalty Transactions</p>
                            <p class="text-2xs text-slate-400 mt-1">This customer has not earned or redeemed points on any orders yet.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        @if($loyaltyHistory->hasPages())
        <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
            {{ $loyaltyHistory->appends(request()->query())->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
