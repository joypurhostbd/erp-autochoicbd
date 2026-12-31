@extends('layouts.app')

@section('title', 'Coupons')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Coupons & Discounts</h1>
            <p class="text-sm text-gray-500 mt-1">Manage discount coupons and promotional codes</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('coupons.analytics') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                <i class="fas fa-chart-line mr-2"></i>
                Analytics
            </a>
            <a href="{{ route('coupons.create') }}" class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-base font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition transform hover:scale-[1.02]">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Add Coupon
            </a>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <p class="font-semibold text-green-900">{{ session('success') }}</p>
                </div>
            </div>
            <button onclick="document.getElementById('alert-success').classList.add('hidden')" class="ml-4 text-green-600 hover:text-green-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <p class="font-semibold text-red-900">{{ session('error') }}</p>
                </div>
            </div>
            <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="ml-4 text-red-600 hover:text-red-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Filters Card -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6 card-hover smooth-transition">
        <form method="GET" action="{{ route('coupons.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-4">
                <div>
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-search mr-1 text-gray-400"></i>Search
                    </label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" 
                        placeholder="Search by code or name..." 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>
                <div>
                    <label for="type" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Type
                    </label>
                    <select name="type" id="type" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="">All Types</option>
                        <option value="percentage" {{ request('type') == 'percentage' ? 'selected' : '' }}>Percentage</option>
                        <option value="fixed" {{ request('type') == 'fixed' ? 'selected' : '' }}>Fixed Amount</option>
                    </select>
                </div>
                <div>
                    <label for="is_active" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-toggle-on mr-1 text-gray-400"></i>Status
                    </label>
                    <select name="is_active" id="is_active" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="">All Status</option>
                        <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="flex items-end space-x-2">
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-orange-500 hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                        <i class="fas fa-filter mr-2"></i> Filter
                    </button>
                    <a href="{{ route('coupons.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                        <i class="fas fa-times-circle mr-2"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Coupons Table Card -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-barcode mr-1"></i>Code
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-tag mr-1"></i>Name
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-percent mr-1"></i>Type
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-money-bill-wave mr-1"></i>Discount
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-chart-line mr-1"></i>Usage
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-calendar-alt mr-1"></i>Valid Until
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-toggle-on mr-1"></i>Status
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider min-w-[170px]">
                            <i class="fas fa-sliders-h mr-1.5 text-gray-400"></i>Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($coupons as $coupon)
                    <tr class="hover:bg-gray-50/80 smooth-transition">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="inline-flex items-center space-x-1.5 bg-orange-50/80 px-2.5 py-1 rounded-md border border-orange-200 shadow-2xs">
                                <span class="text-xs font-mono font-bold text-orange-700 tracking-wider select-all">
                                    {{ $coupon->code }}
                                </span>
                                <button type="button" onclick="copyCouponCode('{{ addslashes($coupon->code) }}', this)" class="text-gray-400 hover:text-orange-600 focus:outline-none transition-colors p-0.5" title="Copy Code">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                    </svg>
                                </button>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-medium text-gray-900">{{ $coupon->name }}</div>
                            @if($coupon->description)
                                <div class="text-xs text-gray-500 mt-1 truncate max-w-xs">{{ $coupon->description }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                {{ $coupon->type === 'percentage' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                                <i class="fas {{ $coupon->type === 'percentage' ? 'fa-percent' : 'fa-money-bill' }} mr-1"></i>
                                {{ ucfirst($coupon->type) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-semibold text-gray-900">
                                @if($coupon->type === 'percentage')
                                    {{ number_format($coupon->discount_value, 0) }}%
                                    @if($coupon->maximum_discount)
                                        <div class="text-xs text-gray-500 font-normal">Max: {{ number_format($coupon->maximum_discount, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                                    @endif
                                @else
                                    {{ number_format($coupon->discount_value, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                @endif
                            </div>
                            @if($coupon->minimum_purchase)
                                <div class="text-xs text-gray-500 mt-1">Min: {{ number_format($coupon->minimum_purchase, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium mr-2
                                {{ $coupon->usage_limit === 1 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $coupon->usage_limit === 1 ? 'Single-use' : 'Recurring' }}
                            </span>
                            <div class="text-sm text-gray-900 mt-1">
                                <span class="font-semibold">{{ $coupon->usage_count ?? 0 }}</span>
                                <span class="text-gray-500">/</span>
                                <span class="text-gray-500">{{ $coupon->usage_limit ? number_format($coupon->usage_limit) : '∞' }}</span>
                            </div>
                            @if($coupon->usage_limit && ($coupon->usage_count ?? 0) >= $coupon->usage_limit)
                                <div class="text-xs text-red-600 mt-1">
                                    <i class="fas fa-exclamation-triangle mr-1"></i>Limit Reached
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">
                                @if($coupon->valid_until)
                                    {{ $coupon->valid_until->format('M d, Y') }}
                                    @if($coupon->valid_until->isPast())
                                        <div class="text-xs text-red-600 mt-1">
                                            <i class="fas fa-exclamation-triangle mr-1"></i>Expired
                                        </div>
                                    @elseif($coupon->valid_until->isToday())
                                        <div class="text-xs text-yellow-600 mt-1">
                                            <i class="fas fa-clock mr-1"></i>Expires Today
                                        </div>
                                    @endif
                                @else
                                    <span class="text-gray-500">No expiry</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                {{ $coupon->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                <i class="fas {{ $coupon->is_active ? 'fa-check-circle' : 'fa-times-circle' }} mr-1"></i>
                                {{ $coupon->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex items-center justify-end space-x-1.5">
                                {{-- View Details --}}
                                <a href="{{ route('coupons.show', $coupon->id) }}" 
                                   class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white border border-blue-200/80 transition-all duration-150 shadow-2xs hover:shadow focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1" 
                                   title="View Details">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </a>

                                {{-- Usage History & Details --}}
                                <a href="{{ route('coupons.usage-details', $coupon->id) }}" 
                                   class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white border border-emerald-200/80 transition-all duration-150 shadow-2xs hover:shadow focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1" 
                                   title="Usage History & Reports">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                    </svg>
                                </a>

                                {{-- Edit Coupon --}}
                                <a href="{{ route('coupons.edit', $coupon->id) }}" 
                                   class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white border border-amber-200/80 transition-all duration-150 shadow-2xs hover:shadow focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-1" 
                                   title="Edit Coupon">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </a>

                                {{-- Delete Coupon --}}
                                <button type="button" 
                                        onclick="showDeleteConfirm({{ $coupon->id }}, '{{ addslashes($coupon->code) }}')" 
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-600 hover:text-white border border-red-200/80 transition-all duration-150 shadow-2xs hover:shadow focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-1" 
                                        title="Delete Coupon">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <svg class="w-16 h-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <p class="text-lg font-medium text-gray-900">No coupons found</p>
                                <p class="text-sm text-gray-500 mt-1">Get started by creating a new coupon</p>
                                <a href="{{ route('coupons.create') }}" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700">
                                    <i class="fas fa-plus-circle mr-2"></i> Add Coupon
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $coupons->appends(request()->query())->links() }}
    </div>
</div>

<style>
.smooth-transition {
    transition: all 0.3s ease-in-out;
}
.card-hover:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.08);
}

@keyframes slideIn {
    from {
        transform: translateX(-100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.animate-slide-in {
    animation: slideIn 0.3s ease-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

.animate-fade-in {
    animation: fadeIn 0.2s ease-out;
}

@keyframes slideUp {
    from {
        transform: translateY(20px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.animate-slide-up {
    animation: slideUp 0.3s ease-out;
}
</style>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen p-4 text-center">
        <!-- Background overlay -->
        <div id="deleteConfirmOverlay" class="fixed inset-0 bg-gray-900 bg-opacity-75 backdrop-blur-sm transition-opacity animate-fade-in"></div>

        <!-- Modal panel -->
        <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-2xl text-left overflow-hidden transform transition-all animate-slide-up">
            <div class="bg-gradient-to-r from-red-50 to-orange-50 border-l-4 border-red-500 px-6 py-4">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-red-500 text-3xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-bold text-gray-900">Delete Coupon</h3>
                        <p class="text-sm text-gray-600 mt-1">This action cannot be undone</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white px-6 py-5">
                <p class="text-sm text-gray-700 mb-4">
                    Are you sure you want to delete coupon <strong id="deleteCouponCode" class="text-gray-900 font-mono"></strong>?
                </p>
                <p class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg p-3 mb-4">
                    <i class="fas fa-info-circle mr-2"></i>
                    This will permanently delete the coupon and all associated data. This action cannot be undone.
                </p>
            </div>

            <div class="bg-gray-50 px-6 py-4 flex justify-end space-x-3">
                <button type="button" onclick="closeDeleteConfirm()" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                    <i class="fas fa-times mr-2"></i>
                    Cancel
                </button>
                <form id="deleteCouponForm" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 smooth-transition">
                        <i class="fas fa-trash-alt mr-2"></i>
                        Delete Coupon
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-dismiss success alerts after 5 seconds
    const successAlert = document.getElementById('alert-success');
    if (successAlert) {
        setTimeout(function() {
            successAlert.style.transition = 'all 0.3s ease-out';
            successAlert.style.transform = 'translateX(-100%)';
            successAlert.style.opacity = '0';
            setTimeout(function() {
                successAlert.classList.add('hidden');
            }, 300);
        }, 5000);
    }

    // Auto-dismiss error alerts after 7 seconds
    const errorAlert = document.getElementById('alert-error');
    if (errorAlert) {
        setTimeout(function() {
            errorAlert.style.transition = 'all 0.3s ease-out';
            errorAlert.style.transform = 'translateX(-100%)';
            errorAlert.style.opacity = '0';
            setTimeout(function() {
                errorAlert.classList.add('hidden');
            }, 300);
        }, 7000);
    }

    // Close modal when clicking outside
    const overlay = document.getElementById('deleteConfirmOverlay');
    if (overlay) {
        overlay.addEventListener('click', function() {
            closeDeleteConfirm();
        });
    }

    // Close modal on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDeleteConfirm();
        }
    });
});

function showDeleteConfirm(couponId, couponCode) {
    const modal = document.getElementById('deleteConfirmModal');
    const form = document.getElementById('deleteCouponForm');
    const codeElement = document.getElementById('deleteCouponCode');
    
    // Set form action - construct the delete route URL
    const baseUrl = '{{ url("/") }}';
    form.action = baseUrl + '/coupons/' + couponId;
    
    // Set coupon code
    codeElement.textContent = couponCode;
    
    // Show modal
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeDeleteConfirm() {
    const modal = document.getElementById('deleteConfirmModal');
    if (modal) {
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }
}

function copyCouponCode(code, buttonElement) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(code).then(() => {
            showCopySuccess(buttonElement, code);
        }).catch(() => {
            fallbackCopy(code, buttonElement);
        });
    } else {
        fallbackCopy(code, buttonElement);
    }
}

function fallbackCopy(text, buttonElement) {
    const textArea = document.createElement("textarea");
    textArea.value = text;
    textArea.style.position = "fixed";
    textArea.style.opacity = "0";
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    try {
        document.execCommand('copy');
        showCopySuccess(buttonElement, text);
    } catch (err) {
        console.error('Failed to copy: ', err);
    }
    document.body.removeChild(textArea);
}

function showCopySuccess(buttonElement, code) {
    if (buttonElement) {
        const svg = buttonElement.querySelector('svg');
        if (svg) {
            const originalHTML = svg.innerHTML;
            svg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>';
            buttonElement.classList.add('text-emerald-600');
            setTimeout(() => {
                svg.innerHTML = originalHTML;
                buttonElement.classList.remove('text-emerald-600');
            }, 1500);
        }
    }
    showToast('Copied coupon code: ' + code);
}

function showToast(message) {
    let toast = document.getElementById('coupon-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'coupon-toast';
        toast.className = 'fixed bottom-5 right-5 z-50 bg-gray-900/95 backdrop-blur-sm text-white text-xs font-medium px-4 py-2.5 rounded-xl shadow-2xl flex items-center space-x-2.5 transition-all duration-300 transform translate-y-10 opacity-0 pointer-events-none border border-gray-800';
        toast.innerHTML = '<svg class="w-4 h-4 text-emerald-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg><span id="coupon-toast-msg"></span>';
        document.body.appendChild(toast);
    }
    document.getElementById('coupon-toast-msg').textContent = message;
    toast.classList.remove('translate-y-10', 'opacity-0');
    toast.classList.add('translate-y-0', 'opacity-100');
    setTimeout(() => {
        toast.classList.remove('translate-y-0', 'opacity-100');
        toast.classList.add('translate-y-10', 'opacity-0');
    }, 2200);
}
</script>
@endsection
