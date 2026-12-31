@extends('layouts.super-admin')

@section('title', 'Plan Details')
@section('subtitle', $plan->name)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">{{ $plan->name }}</h1>
            <p class="text-sm text-gray-600 mt-1 font-mono">{{ $plan->slug }}</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('super-admin.plans.edit', $plan) }}" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200 shadow-sm transition-all">
                <i class="fas fa-edit mr-2"></i>Edit
            </a>
            <a href="{{ route('super-admin.plans.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-all">
                <i class="fas fa-arrow-left mr-2"></i>Back to Plans
            </a>
        </div>
    </div>

    <!-- Plan Overview Card -->
    <div class="bg-gradient-to-r from-orange-500 to-orange-600 rounded-2xl shadow-lg p-8 text-white">
        <div class="flex items-start justify-between">
            <div class="flex-1">
                <div class="flex items-center space-x-3 mb-4">
                    <h2 class="text-2xl font-bold">{{ $plan->name }}</h2>
                    @if($plan->is_active)
                    <span class="px-3 py-1 bg-white/20 backdrop-blur-sm rounded-full text-white text-xs font-semibold">
                        <i class="fas fa-check-circle mr-1"></i>Active
                    </span>
                    @else
                    <span class="px-3 py-1 bg-white/20 backdrop-blur-sm rounded-full text-white text-xs font-semibold">
                        <i class="fas fa-pause-circle mr-1"></i>Inactive
                    </span>
                    @endif
                </div>
                @if($plan->description)
                <p class="text-orange-100 text-lg mb-6">{{ $plan->description }}</p>
                @endif
                <div class="flex flex-wrap items-baseline gap-4">
                    <div class="flex items-baseline space-x-2">
                        <span class="text-4xl font-bold">{{ $currencySymbol ?? '৳' }}{{ number_format($plan->getMonthlyPrice(), 0) }}</span>
                        <span class="text-orange-100 text-sm">/month</span>
                    </div>
                    @if($plan->hasYearlyOption())
                    <div class="flex items-baseline space-x-2 bg-white/20 backdrop-blur-sm px-3 py-1 rounded-lg">
                        <span class="text-2xl font-bold">{{ $currencySymbol ?? '৳' }}{{ number_format($plan->getYearlyPrice(), 0) }}</span>
                        <span class="text-orange-100 text-xs">/year</span>
                        @if($plan->getYearlySavingsPercent() > 0)
                        <span class="ml-1 px-2 py-0.5 bg-emerald-500 text-white rounded-full text-xs font-bold">
                            Save {{ $plan->getYearlySavingsPercent() }}%
                        </span>
                        @endif
                    </div>
                    @endif
                </div>
                @if($plan->trial_days > 0)
                <div class="mt-4 flex items-center text-orange-100">
                    <i class="fas fa-gift mr-2"></i>
                    <span class="font-semibold">{{ $plan->trial_days }} days free trial</span>
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Plan Information Card -->
        <div class="bg-white rounded-2xl shadow-lg border border-gray-200 p-6">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-blue-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-info-circle text-blue-600 text-xl"></i>
                </div>
                <div>
                    <h3 class="text-xl font-bold text-gray-900">Plan Information</h3>
                    <p class="text-sm text-gray-600">Basic plan details</p>
                </div>
            </div>
            <dl class="space-y-4">
                <div class="flex items-center justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-medium text-gray-600 flex items-center">
                        <i class="fas fa-toggle-on mr-2 text-gray-400"></i>Status
                    </dt>
                    <dd>
                        @if($plan->is_active)
                        <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm font-semibold">
                            <i class="fas fa-check-circle mr-1"></i>Active
                        </span>
                        @else
                        <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-sm font-semibold">
                            <i class="fas fa-pause-circle mr-1"></i>Inactive
                        </span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-center justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-medium text-gray-600 flex items-center">
                        <i class="fas fa-money-bill-wave mr-2 text-gray-400"></i>Monthly Price
                    </dt>
                    <dd class="text-lg font-bold text-gray-900">৳{{ number_format($plan->getMonthlyPrice(), 2) }}</dd>
                </div>
                @if($plan->hasYearlyOption())
                <div class="flex items-center justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-medium text-gray-600 flex items-center">
                        <i class="fas fa-calendar-check mr-2 text-gray-400"></i>Yearly Price
                    </dt>
                    <dd class="text-lg font-bold text-emerald-600">
                        ৳{{ number_format($plan->getYearlyPrice(), 2) }}
                        @if($plan->getYearlySavingsPercent() > 0)
                        <span class="text-xs bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full font-semibold ml-1">
                            Save {{ $plan->getYearlySavingsPercent() }}%
                        </span>
                        @endif
                    </dd>
                </div>
                @endif
                <div class="flex items-center justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-medium text-gray-600 flex items-center">
                        <i class="fas fa-calendar-alt mr-2 text-gray-400"></i>Billing Cycle
                    </dt>
                    <dd class="text-sm font-semibold text-gray-900 capitalize">{{ $plan->billing_period }}</dd>
                </div>
                @if($plan->trial_days > 0)
                <div class="flex items-center justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-medium text-gray-600 flex items-center">
                        <i class="fas fa-gift mr-2 text-gray-400"></i>Trial Period
                    </dt>
                    <dd class="text-sm font-semibold text-gray-900">{{ $plan->trial_days }} days</dd>
                </div>
                @endif
                @if($plan->description)
                <div class="pt-2">
                    <dt class="text-sm font-medium text-gray-600 mb-2 flex items-center">
                        <i class="fas fa-align-left mr-2 text-gray-400"></i>Description
                    </dt>
                    <dd class="text-sm text-gray-700">{{ $plan->description }}</dd>
                </div>
                @endif
            </dl>
        </div>

        <!-- Resource Limits Card -->
        <div class="bg-white rounded-2xl shadow-lg border border-gray-200 p-6">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-br from-green-100 to-green-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-sliders-h text-green-600 text-xl"></i>
                </div>
                <div>
                    <h3 class="text-xl font-bold text-gray-900">Resource Limits</h3>
                    <p class="text-sm text-gray-600">Usage restrictions</p>
                </div>
            </div>
            <dl class="space-y-3">
                <div class="flex items-center justify-between py-2.5 px-4 bg-gray-50 rounded-lg">
                    <dt class="text-sm font-medium text-gray-600 flex items-center">
                        <i class="fas fa-users mr-2 text-gray-400"></i>Max Users
                    </dt>
                    <dd class="text-sm font-bold text-gray-900">{{ $plan->max_users ? number_format($plan->max_users) : '<span class="text-green-600">Unlimited</span>' }}</dd>
                </div>
                <div class="flex items-center justify-between py-2.5 px-4 bg-gray-50 rounded-lg">
                    <dt class="text-sm font-medium text-gray-600 flex items-center">
                        <i class="fas fa-box mr-2 text-gray-400"></i>Max Products
                    </dt>
                    <dd class="text-sm font-bold text-gray-900">{{ $plan->max_products ? number_format($plan->max_products) : '<span class="text-green-600">Unlimited</span>' }}</dd>
                </div>
                <div class="flex items-center justify-between py-2.5 px-4 bg-gray-50 rounded-lg">
                    <dt class="text-sm font-medium text-gray-600 flex items-center">
                        <i class="fas fa-warehouse mr-2 text-gray-400"></i>Max Warehouses
                    </dt>
                    <dd class="text-sm font-bold text-gray-900">{{ $plan->max_warehouses ? number_format($plan->max_warehouses) : '<span class="text-green-600">Unlimited</span>' }}</dd>
                </div>
                <div class="flex items-center justify-between py-2.5 px-4 bg-gray-50 rounded-lg">
                    <dt class="text-sm font-medium text-gray-600 flex items-center">
                        <i class="fas fa-shopping-cart mr-2 text-gray-400"></i>Max Orders/Month
                    </dt>
                    <dd class="text-sm font-bold text-gray-900">{{ $plan->max_orders_per_month ? number_format($plan->max_orders_per_month) : '<span class="text-green-600">Unlimited</span>' }}</dd>
                </div>
                <div class="flex items-center justify-between py-2.5 px-4 bg-gray-50 rounded-lg">
                    <dt class="text-sm font-medium text-gray-600 flex items-center">
                        <i class="fas fa-hdd mr-2 text-gray-400"></i>Storage Limit
                    </dt>
                    <dd class="text-sm font-bold text-gray-900">{{ $plan->storage_limit_mb ? number_format($plan->storage_limit_mb) . ' MB' : '<span class="text-green-600">Unlimited</span>' }}</dd>
                </div>
                <div class="flex items-center justify-between py-2.5 px-4 bg-amber-50/60 rounded-lg border border-amber-200/60">
                    <dt class="text-sm font-medium text-amber-900 flex items-center">
                        <i class="fas fa-sms mr-2 text-amber-600"></i>Free SMS Credits
                    </dt>
                    <dd class="text-sm font-bold text-amber-950">
                        {{ $plan->default_sms_credits ? number_format($plan->default_sms_credits) . ' SMS' : 'None' }}
                        @if($plan->smsPackage)
                            <span class="ml-1 text-xs font-normal text-amber-700">({{ $plan->smsPackage->name }})</span>
                        @endif
                    </dd>
                </div>
                @if(is_array($plan->features) && count($plan->features) > 0)
                    @foreach($plan->features as $fKey => $fVal)
                    <div class="flex items-center justify-between py-2.5 px-4 bg-indigo-50/50 rounded-lg border border-indigo-100">
                        <dt class="text-sm font-medium text-indigo-900 flex items-center">
                            <i class="fas fa-check-circle mr-2 text-indigo-500"></i>{{ ucwords(str_replace('_', ' ', (string) $fKey)) }}
                        </dt>
                        <dd class="text-sm font-bold text-indigo-950">
                            @if(is_bool($fVal) || $fVal === '1' || $fVal === 1)
                                <span class="px-2 py-0.5 bg-green-100 text-green-700 text-xs font-semibold rounded">Enabled</span>
                            @elseif($fVal === '0' || $fVal === 0 || $fVal === false)
                                <span class="px-2 py-0.5 bg-gray-100 text-gray-600 text-xs font-semibold rounded">Disabled</span>
                            @else
                                {{ $fVal }}
                            @endif
                        </dd>
                    </div>
                    @endforeach
                @endif
            </dl>
        </div>
    </div>

    <!-- Modules Card -->
    <div class="bg-white rounded-2xl shadow-lg border border-gray-200 overflow-hidden">
        <div class="px-6 py-5 bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-purple-100 to-purple-200 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-puzzle-piece text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">Assigned Modules</h3>
                        <p class="text-sm text-gray-600">{{ $plan->modules->count() }} modules assigned</p>
                    </div>
                </div>
                <a href="{{ route('super-admin.plans.edit', $plan) }}" class="px-4 py-2 bg-blue-50 text-blue-600 rounded-lg text-sm font-medium hover:bg-blue-100 transition-all shadow-sm">
                    <i class="fas fa-edit mr-2"></i>Edit Modules
                </a>
            </div>
        </div>
        
        <div class="p-6">
            @php
                $parentModulesInPlan = $plan->modules->whereNull('parent_id');
                $subModules = $plan->modules->whereNotNull('parent_id');
                $parentIds = $subModules->pluck('parent_id')->unique();
                $parentModules = \App\Modules\SuperAdmin\Models\Module::whereIn('id', $parentIds)->whereNull('parent_id')->get()->keyBy('id');
            @endphp
            
            @if($plan->modules->count() > 0)
                @foreach($parentModules as $parentId => $parentModule)
                    @php
                        $parentModulesList = $plan->modules->where('parent_id', $parentId);
                        $parentModuleInPlan = $plan->modules->where('id', $parentId)->first();
                    @endphp
                    @if($parentModuleInPlan || $parentModulesList->count() > 0)
                    <div class="mb-6 last:mb-0">
                        <div class="flex items-center space-x-3 mb-4">
                            <div class="w-10 h-10 bg-gradient-to-br from-orange-100 to-orange-200 rounded-lg flex items-center justify-center">
                                <i class="{{ $parentModule->icon ?? 'fas fa-cube' }} text-orange-600"></i>
                            </div>
                            <h4 class="text-lg font-bold text-gray-900">{{ $parentModule->name }}</h4>
                            @if($parentModulesList->count() > 0)
                            <span class="px-3 py-1 bg-purple-100 text-purple-700 rounded-full text-xs font-semibold">
                                {{ $parentModulesList->count() }} sub-modules
                            </span>
                            @endif
                        </div>
                        @if($parentModulesList->count() > 0)
                        <div class="ml-14 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach($parentModulesList as $module)
                            <div class="border border-gray-200 rounded-lg p-4 hover:border-purple-300 hover:shadow-md transition-all bg-white">
                                <div class="flex items-center space-x-3 mb-2">
                                    <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                        <i class="{{ $module->icon ?? 'fas fa-cube' }} text-purple-600 text-sm"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <span class="font-semibold text-gray-900 text-sm block truncate">{{ $module->name }}</span>
                                        @if($module->is_core)
                                        <span class="text-xs text-red-600">Core</span>
                                        @endif
                                    </div>
                                </div>
                                @if($module->description)
                                <p class="text-xs text-gray-600 line-clamp-2">{{ $module->description }}</p>
                                @endif
                            </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    @endif
                @endforeach
                
                @if($parentModulesInPlan->count() > 0 && !$parentModules->isEmpty())
                @foreach($parentModulesInPlan as $parentModule)
                    @if(!$parentModules->has($parentModule->id))
                    <div class="mb-6 last:mb-0">
                        <div class="flex items-center space-x-3 mb-4">
                            <div class="w-10 h-10 bg-gradient-to-br from-orange-100 to-orange-200 rounded-lg flex items-center justify-center">
                                <i class="{{ $parentModule->icon ?? 'fas fa-cube' }} text-orange-600"></i>
                            </div>
                            <h4 class="text-lg font-bold text-gray-900">{{ $parentModule->name }}</h4>
                            @if($parentModule->is_core)
                            <span class="px-2 py-1 bg-red-100 text-red-700 text-xs font-bold rounded">Core</span>
                            @endif
                        </div>
                        @if($parentModule->description)
                        <p class="text-sm text-gray-600 ml-14">{{ $parentModule->description }}</p>
                        @endif
                    </div>
                    @endif
                @endforeach
                @endif
            @else
            <div class="text-center py-12">
                <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-puzzle-piece text-gray-400 text-3xl"></i>
                </div>
                <p class="text-gray-500 text-lg mb-4">No modules assigned to this plan.</p>
                <a href="{{ route('super-admin.plans.edit', $plan) }}" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg hover:from-orange-600 hover:to-orange-700 shadow-lg transition-all">
                    <i class="fas fa-plus mr-2"></i>Add Modules
                </a>
            </div>
            @endif
        </div>
    </div>

    <!-- Tenant Usage Card -->
    @php
        $tenantCount = \App\Modules\SuperAdmin\Models\Tenant::where('plan', $plan->slug)->count();
        $tenants = \App\Modules\SuperAdmin\Models\Tenant::where('plan', $plan->slug)->latest()->take(10)->get();
    @endphp
    <div class="bg-white rounded-2xl shadow-lg border border-gray-200 overflow-hidden">
        <div class="px-6 py-5 bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-br from-indigo-100 to-indigo-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-users text-indigo-600 text-xl"></i>
                </div>
                <div>
                    <h3 class="text-xl font-bold text-gray-900">Tenants Using This Plan</h3>
                    <p class="text-sm text-gray-600">{{ $tenantCount }} tenant(s)</p>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            @if($tenantCount > 0)
            <div class="space-y-3">
                @foreach($tenants as $tenant)
                <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl hover:bg-gray-100 transition-all border border-gray-200">
                    <div class="flex items-center space-x-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-orange-100 to-orange-200 rounded-xl flex items-center justify-center shadow-md">
                            <i class="fas fa-store text-orange-600"></i>
                        </div>
                        <div>
                            <span class="font-bold text-gray-900 block">{{ $tenant->id }}</span>
                            @if($tenant->domains->count() > 0)
                            <p class="text-xs text-gray-500 font-mono mt-1">{{ $tenant->domains->first()->domain }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center space-x-3">
                        @if($tenant->is_active)
                        <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-semibold">
                            <i class="fas fa-check-circle mr-1"></i>Active
                        </span>
                        @else
                        <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-xs font-semibold">
                            <i class="fas fa-pause-circle mr-1"></i>Inactive
                        </span>
                        @endif
                        <a href="{{ route('super-admin.tenants.show', $tenant->id) }}" class="px-3 py-1.5 bg-blue-50 text-blue-600 rounded-lg text-sm hover:bg-blue-100 transition-all shadow-sm" title="View Tenant">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    </div>
                </div>
                @endforeach
                @if($tenantCount > 10)
                <div class="text-center pt-4 border-t border-gray-200">
                    <p class="text-sm text-gray-600 mb-2">
                        Showing 10 of {{ $tenantCount }} tenants
                    </p>
                    <a href="{{ route('super-admin.tenants') }}?plan={{ $plan->slug }}" class="inline-flex items-center px-4 py-2 bg-blue-50 text-blue-600 rounded-lg text-sm font-medium hover:bg-blue-100 transition-all">
                        <i class="fas fa-eye mr-2"></i>View All Tenants
                    </a>
                </div>
                @endif
            </div>
            @else
            <div class="text-center py-12">
                <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-users text-gray-400 text-3xl"></i>
                </div>
                <p class="text-gray-500 text-lg mb-2">No tenants are using this plan yet.</p>
                <p class="text-sm text-gray-400">Tenants will appear here once they subscribe to this plan.</p>
            </div>
            @endif
        </div>
    </div>
</div>

<style>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
@endsection
