@extends('layouts.app')

@section('title', 'EMI Plans')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-8 gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 flex items-center">
                <span class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-orange-500 to-amber-500 text-white shadow-lg mr-4">
                    <i class="fas fa-calendar-alt text-xl"></i>
                </span>
                EMI Plans
            </h1>
            <p class="mt-2 text-sm text-gray-500 ml-16">Manage tenure and interest rates for EMI on sales orders</p>
        </div>
        <div class="flex flex-wrap gap-3 ml-0 sm:ml-0">
            @hasPermission('sales-orders.edit')
            <a href="{{ route('emi.plans.create') }}" class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-orange-500 to-orange-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg hover:from-orange-600 hover:to-orange-700 transition-all duration-200 hover:shadow-xl">
                <i class="fas fa-plus mr-2"></i>
                Add Plan
            </a>
            @endhasPermission
            <a href="{{ route('emi.index') }}" class="inline-flex items-center justify-center rounded-xl border-2 border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 transition-all duration-200">
                <i class="fas fa-wallet mr-2"></i>
                EMI Collection
            </a>
        </div>
    </div>

    @php
        $activeCount = $plans->where('is_active', true)->count();
        $totalOrdersOnEmi = $plans->sum(fn($p) => $p->sales_orders_count ?? 0);
    @endphp
    <!-- Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
        <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Total Plans</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $plans->total() }}</p>
                </div>
                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center">
                    <i class="fas fa-list text-slate-600 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Active Plans</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $activeCount }}</p>
                </div>
                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-emerald-100 to-emerald-200 flex items-center justify-center">
                    <i class="fas fa-check-circle text-emerald-600 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-shadow sm:col-span-2 lg:col-span-1">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Orders on EMI</p>
                    <p class="text-2xl font-bold text-orange-600 mt-1">{{ $totalOrdersOnEmi }}</p>
                </div>
                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-orange-100 to-amber-100 flex items-center justify-center">
                    <i class="fas fa-file-invoice-dollar text-orange-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Plans Table Card -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        @if($plans->isEmpty())
            <div class="p-16 text-center">
                <div class="w-20 h-20 mx-auto rounded-2xl bg-gradient-to-br from-orange-100 to-amber-100 flex items-center justify-center mb-6">
                    <i class="fas fa-calendar-plus text-4xl text-orange-400"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">No EMI plans yet</h3>
                <p class="text-gray-500 max-w-sm mx-auto mb-8">Add a plan to offer EMI on sales orders. Set tenure (months) and default interest rate.</p>
                @hasPermission('sales-orders.edit')
                <a href="{{ route('emi.plans.create') }}" class="inline-flex items-center rounded-xl bg-gradient-to-r from-orange-500 to-orange-600 px-6 py-3 text-sm font-semibold text-white shadow-lg hover:from-orange-600 hover:to-orange-700 transition-all">
                    <i class="fas fa-plus mr-2"></i>
                    Add your first plan
                </a>
                @endhasPermission
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead>
                        <tr class="bg-gradient-to-r from-gray-50 to-slate-50">
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Plan</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tenure</th>
                            <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Default rate</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Orders</th>
                            @hasPermission('sales-orders.edit')
                            <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                            @endhasPermission
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @foreach($plans as $plan)
                            <tr class="hover:bg-orange-50/50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <span class="flex items-center justify-center w-10 h-10 rounded-lg bg-orange-100 text-orange-600 font-semibold text-sm mr-3">{{ $plan->months }}</span>
                                        <span class="font-semibold text-gray-900">{{ $plan->name }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $plan->months }} months</td>
                                <td class="px-6 py-4 text-right">
                                    <span class="font-medium text-gray-900">{{ number_format($plan->interest_rate, 2) }}%</span>
                                </td>
                                <td class="px-6 py-4">
                                    @if($plan->is_active)
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                            Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <span class="text-gray-700 font-medium">{{ $plan->sales_orders_count ?? 0 }}</span>
                                </td>
                                @hasPermission('sales-orders.edit')
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('emi.plans.edit', $plan) }}" class="inline-flex items-center rounded-lg px-3 py-1.5 text-sm font-medium text-orange-700 bg-orange-50 hover:bg-orange-100 transition-colors">
                                            <i class="fas fa-pen mr-1.5 text-xs"></i>
                                            Edit
                                        </a>
                                        @if(($plan->sales_orders_count ?? 0) === 0)
                                            <form action="{{ route('emi.plans.destroy', $plan) }}" method="POST" class="inline" onsubmit="return confirm('Delete this EMI plan?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center rounded-lg px-3 py-1.5 text-sm font-medium text-red-700 bg-red-50 hover:bg-red-100 transition-colors">
                                                    <i class="fas fa-trash-alt mr-1.5 text-xs"></i>
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                                @endhasPermission
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100">{{ $plans->links() }}</div>
        @endif
    </div>
</div>
@endsection
