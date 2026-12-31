@extends('layouts.super-admin')

@section('title', 'Plans')
@section('subtitle', 'Manage subscription plans and modules')

@section('content')
<div class="space-y-6">
    <!-- Header with Actions -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Plans Management</h1>
            <p class="text-sm text-gray-600 mt-1">Manage subscription plans and module assignments</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('super-admin.plans.create') }}" class="inline-flex items-center space-x-2 px-4 py-2 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg text-sm font-medium hover:from-orange-600 hover:to-orange-700 shadow-lg transition-all">
                <i class="fas fa-plus-circle"></i>
                <span>Create Plan</span>
            </a>
            <a href="{{ route('super-admin.modules.index') }}" class="inline-flex items-center space-x-2 px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-all">
                <i class="fas fa-puzzle-piece"></i>
                <span>Manage Modules</span>
            </a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl shadow-lg p-4 border border-blue-200 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-blue-700">Total Plans</p>
                    <p class="text-2xl font-bold text-blue-900 mt-1">{{ $plans->count() }}</p>
                </div>
                <div class="w-12 h-12 bg-blue-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-tags text-blue-700 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl shadow-lg p-4 border border-green-200 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-green-700">Active Plans</p>
                    <p class="text-2xl font-bold text-green-900 mt-1">{{ $plans->where('is_active', true)->count() }}</p>
                </div>
                <div class="w-12 h-12 bg-green-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-check-circle text-green-700 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl shadow-lg p-4 border border-purple-200 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-purple-700">Total Tenants</p>
                    <p class="text-2xl font-bold text-purple-900 mt-1">{{ \App\Modules\SuperAdmin\Models\Tenant::count() }}</p>
                </div>
                <div class="w-12 h-12 bg-purple-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-users text-purple-700 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl shadow-lg p-4 border border-orange-200 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-orange-700">Total Modules</p>
                    <p class="text-2xl font-bold text-orange-900 mt-1">{{ \App\Modules\SuperAdmin\Models\Module::count() }}</p>
                </div>
                <div class="w-12 h-12 bg-orange-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-puzzle-piece text-orange-700 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Plans Grid -->
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        @forelse($plans as $plan)
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden border-2 {{ $plan->is_active ? 'border-orange-200 hover:border-orange-300' : 'border-gray-200 opacity-75' }} transition-all hover:shadow-xl">
            <!-- Plan Header -->
            <div class="bg-gradient-to-r {{ $plan->is_active ? 'from-orange-500 to-orange-600' : 'from-gray-400 to-gray-500' }} px-6 py-5">
                <div class="flex items-center justify-between mb-2">
                    <div class="flex-1">
                        <h3 class="text-2xl font-bold text-white">{{ $plan->name }}</h3>
                        <p class="text-orange-100 text-sm font-mono mt-1">{{ $plan->slug }}</p>
                    </div>
                    @if($plan->is_active)
                    <span class="px-3 py-1 bg-white/20 backdrop-blur-sm rounded-full text-white text-xs font-semibold shadow-md">
                        <i class="fas fa-check-circle mr-1"></i>Active
                    </span>
                    @else
                    <span class="px-3 py-1 bg-white/20 backdrop-blur-sm rounded-full text-white text-xs font-semibold">
                        <i class="fas fa-pause-circle mr-1"></i>Inactive
                    </span>
                    @endif
                </div>
                @if($plan->description)
                <p class="text-orange-100 text-sm mt-2">{{ \Illuminate\Support\Str::limit($plan->description, 80) }}</p>
                @endif
            </div>
            
            <div class="p-6">
                <!-- Pricing -->
                <div class="mb-6 pb-6 border-b border-gray-200">
                    <div class="flex items-baseline space-x-2">
                        <span class="text-3xl font-bold text-gray-900">৳{{ number_format($plan->getMonthlyPrice(), 0) }}</span>
                        <span class="text-gray-600 text-sm">/month</span>
                    </div>
                    @if($plan->hasYearlyOption())
                    <div class="mt-2 flex items-center justify-between bg-orange-50 px-3 py-1.5 rounded-lg border border-orange-100">
                        <div class="text-xs text-gray-700">
                            <span class="font-semibold text-gray-900">৳{{ number_format($plan->getYearlyPrice(), 0) }}</span> /year
                        </div>
                        @if($plan->getYearlySavingsPercent() > 0)
                        <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-full text-xs font-bold">
                            Save {{ $plan->getYearlySavingsPercent() }}%
                        </span>
                        @endif
                    </div>
                    @elseif($plan->billing_period !== 'monthly')
                    <div class="text-xs text-gray-500 mt-1 capitalize">Billing: {{ $plan->billing_period }}</div>
                    @endif
                    @if($plan->trial_days > 0)
                    <div class="mt-2 flex items-center text-sm text-green-600">
                        <i class="fas fa-gift mr-2"></i>
                        <span class="font-semibold">{{ $plan->trial_days }} days free trial</span>
                    </div>
                    @endif
                </div>

                <!-- Resource Limits -->
                <div class="mb-6">
                    <h4 class="text-sm font-bold text-gray-700 mb-3 uppercase tracking-wide">
                        <i class="fas fa-sliders-h mr-2 text-orange-500"></i>Resource Limits
                    </h4>
                    <div class="space-y-2.5 text-sm">
                        @if($plan->max_users)
                        <div class="flex items-center justify-between py-1.5 px-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 flex items-center">
                                <i class="fas fa-users mr-2 text-gray-400"></i>Max Users
                            </span>
                            <span class="font-bold text-gray-900">{{ number_format($plan->max_users) }}</span>
                        </div>
                        @else
                        <div class="flex items-center justify-between py-1.5 px-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 flex items-center">
                                <i class="fas fa-users mr-2 text-gray-400"></i>Max Users
                            </span>
                            <span class="font-bold text-green-600">Unlimited</span>
                        </div>
                        @endif
                        
                        @if($plan->max_products)
                        <div class="flex items-center justify-between py-1.5 px-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 flex items-center">
                                <i class="fas fa-box mr-2 text-gray-400"></i>Max Products
                            </span>
                            <span class="font-bold text-gray-900">{{ number_format($plan->max_products) }}</span>
                        </div>
                        @else
                        <div class="flex items-center justify-between py-1.5 px-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 flex items-center">
                                <i class="fas fa-box mr-2 text-gray-400"></i>Max Products
                            </span>
                            <span class="font-bold text-green-600">Unlimited</span>
                        </div>
                        @endif
                        
                        @if($plan->max_warehouses)
                        <div class="flex items-center justify-between py-1.5 px-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 flex items-center">
                                <i class="fas fa-warehouse mr-2 text-gray-400"></i>Max Warehouses
                            </span>
                            <span class="font-bold text-gray-900">{{ number_format($plan->max_warehouses) }}</span>
                        </div>
                        @else
                        <div class="flex items-center justify-between py-1.5 px-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 flex items-center">
                                <i class="fas fa-warehouse mr-2 text-gray-400"></i>Max Warehouses
                            </span>
                            <span class="font-bold text-green-600">Unlimited</span>
                        </div>
                        @endif
                        
                        @if($plan->max_orders_per_month)
                        <div class="flex items-center justify-between py-1.5 px-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 flex items-center">
                                <i class="fas fa-shopping-cart mr-2 text-gray-400"></i>Max Orders/Month
                            </span>
                            <span class="font-bold text-gray-900">{{ number_format($plan->max_orders_per_month) }}</span>
                        </div>
                        @else
                        <div class="flex items-center justify-between py-1.5 px-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 flex items-center">
                                <i class="fas fa-shopping-cart mr-2 text-gray-400"></i>Max Orders/Month
                            </span>
                            <span class="font-bold text-green-600">Unlimited</span>
                        </div>
                        @endif
                        
                        @if($plan->storage_limit_mb)
                        <div class="flex items-center justify-between py-1.5 px-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 flex items-center">
                                <i class="fas fa-hdd mr-2 text-gray-400"></i>Storage Limit
                            </span>
                            <span class="font-bold text-gray-900">{{ number_format($plan->storage_limit_mb) }} MB</span>
                        </div>
                        @else
                        <div class="flex items-center justify-between py-1.5 px-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 flex items-center">
                                <i class="fas fa-hdd mr-2 text-gray-400"></i>Storage Limit
                            </span>
                            <span class="font-bold text-green-600">Unlimited</span>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Modules Count -->
                <div class="mb-6 pb-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-semibold text-gray-700">
                            <i class="fas fa-puzzle-piece mr-2 text-orange-500"></i>Modules
                        </span>
                        <span class="px-3 py-1 bg-orange-100 text-orange-700 rounded-full text-sm font-bold">
                            {{ $plan->modules->count() }} modules
                        </span>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center space-x-2">
                    <a href="{{ route('super-admin.plans.show', $plan) }}" class="flex-1 text-center px-4 py-2.5 bg-blue-50 text-blue-600 rounded-lg text-sm font-medium hover:bg-blue-100 transition-all shadow-sm">
                        <i class="fas fa-eye mr-2"></i>View
                    </a>
                    <a href="{{ route('super-admin.plans.edit', $plan) }}" class="flex-1 text-center px-4 py-2.5 bg-gray-50 text-gray-600 rounded-lg text-sm font-medium hover:bg-gray-100 transition-all shadow-sm">
                        <i class="fas fa-edit mr-2"></i>Edit
                    </a>
                    <form action="{{ route('super-admin.plans.destroy', $plan) }}" method="POST" class="inline" onsubmit="return showDeleteConfirm(event, '{{ $plan->name }}')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2.5 bg-red-50 text-red-600 rounded-lg text-sm font-medium hover:bg-red-100 transition-all shadow-sm">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <!-- Empty State -->
        <div class="col-span-full">
            <div class="bg-white rounded-2xl shadow-lg p-12 text-center border-2 border-gray-200">
                <div class="flex flex-col items-center">
                    <div class="w-24 h-24 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center mb-6 shadow-lg">
                        <i class="fas fa-tags text-gray-400 text-4xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">No Plans Found</h3>
                    <p class="text-gray-600 mb-6 max-w-md">Create your first subscription plan to get started with tenant management.</p>
                    <a href="{{ route('super-admin.plans.create') }}" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg hover:from-orange-600 hover:to-orange-700 shadow-lg transition-all transform hover:scale-105">
                        <i class="fas fa-plus-circle mr-2"></i>
                        Create Your First Plan
                    </a>
                </div>
            </div>
        </div>
        @endforelse
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center backdrop-blur-sm" style="display: none;">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 transform transition-all scale-95">
        <div class="p-6">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-14 h-14 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-bold text-gray-900">Delete Plan</h3>
                    <p class="text-sm text-gray-500" id="deletePlanName"></p>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-6">
                Are you sure you want to delete this plan? This action cannot be undone. If this plan is assigned to tenants, you will not be able to delete it.
            </p>
            <form id="deleteForm" method="POST">
                @csrf
                @method('DELETE')
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeDeleteConfirm()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors shadow-sm">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-lg hover:bg-red-700 transition-colors shadow-sm">
                        <i class="fas fa-trash mr-2"></i> Delete Plan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showDeleteConfirm(event, planName) {
    event.preventDefault();
    const form = event.target.closest('form');
    const modal = document.getElementById('deleteConfirmModal');
    const deleteForm = document.getElementById('deleteForm');
    const planNameEl = document.getElementById('deletePlanName');
    
    deleteForm.action = form.action;
    if (planNameEl) {
        planNameEl.textContent = planName;
    }
    modal.style.display = 'flex';
    modal.classList.remove('hidden');
    const modalContent = modal.querySelector('.scale-95, .scale-100');
    if (modalContent) {
        modalContent.classList.remove('scale-95');
        modalContent.classList.add('scale-100');
    }
    document.body.style.overflow = 'hidden';
    return false;
}

function closeDeleteConfirm() {
    const modal = document.getElementById('deleteConfirmModal');
    if (modal) {
        const modalContent = modal.querySelector('.scale-100, .scale-95');
        if (modalContent) {
            modalContent.classList.remove('scale-100');
            modalContent.classList.add('scale-95');
        }
        setTimeout(() => {
            modal.style.display = 'none';
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }, 150);
    }
}

// Close modal when clicking outside
document.getElementById('deleteConfirmModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeDeleteConfirm();
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDeleteConfirm();
    }
});
</script>
@endsection
