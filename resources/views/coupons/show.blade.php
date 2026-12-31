@extends('layouts.app')

@section('title', 'Coupon Details')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">{{ $coupon->name }}</h1>
            <p class="text-sm text-gray-500 mt-1">Coupon code: <span class="font-mono font-semibold text-orange-600">{{ $coupon->code }}</span></p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('coupons.usage-details', $coupon->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-chart-bar mr-2"></i> Usage Details
            </a>
            <a href="{{ route('coupons.edit', $coupon->id) }}" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 smooth-transition">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <a href="{{ route('coupons.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i> Back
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

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Coupon Information Card -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Basic Information -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-10 h-10 bg-gradient-to-r from-orange-400 to-orange-500 rounded-lg flex items-center justify-center">
                        <i class="fas fa-ticket-alt text-white"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Coupon Information</h2>
                        <p class="text-sm text-gray-500">Basic coupon details and settings</p>
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1 flex items-center">
                            <i class="fas fa-barcode mr-2 text-gray-400"></i>Code
                        </dt>
                        <dd class="text-sm font-mono font-semibold text-orange-600 bg-orange-50 px-3 py-2 rounded-lg border border-orange-200">
                            {{ $coupon->code }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1 flex items-center">
                            <i class="fas fa-tag mr-2 text-gray-400"></i>Name
                        </dt>
                        <dd class="text-sm font-semibold text-gray-900">{{ $coupon->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1 flex items-center">
                            <i class="fas fa-percent mr-2 text-gray-400"></i>Type
                        </dt>
                        <dd class="text-sm">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                {{ $coupon->type === 'percentage' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                                <i class="fas {{ $coupon->type === 'percentage' ? 'fa-percent' : 'fa-money-bill' }} mr-1"></i>
                                {{ ucfirst($coupon->type) }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1 flex items-center">
                            <i class="fas fa-money-bill-wave mr-2 text-gray-400"></i>Discount Value
                        </dt>
                        <dd class="text-lg font-bold text-gray-900">
                            {{ number_format($coupon->discount_value, $coupon->type === 'percentage' ? 0 : 2) }}
                            {{ $coupon->type === 'percentage' ? '%' : ($storeCurrency ?? 'BDT') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1 flex items-center">
                            <i class="fas fa-shopping-cart mr-2 text-gray-400"></i>Minimum Purchase
                        </dt>
                        <dd class="text-sm text-gray-900">{{ number_format($coupon->minimum_purchase ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    @if($coupon->maximum_discount)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1 flex items-center">
                            <i class="fas fa-tag mr-2 text-gray-400"></i>Maximum Discount
                        </dt>
                        <dd class="text-sm font-semibold text-gray-900">{{ number_format($coupon->maximum_discount, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                    </div>
                    @endif
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1 flex items-center">
                            <i class="fas fa-chart-line mr-2 text-gray-400"></i>Usage Limit Per Customer
                        </dt>
                        <dd class="text-sm text-gray-900">{{ $coupon->usage_limit_per_customer ?? 1 }} time(s)</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1 flex items-center">
                            <i class="fas fa-toggle-on mr-2 text-gray-400"></i>Status
                        </dt>
                        <dd class="text-sm">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                {{ $coupon->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                <i class="fas {{ $coupon->is_active ? 'fa-check-circle' : 'fa-times-circle' }} mr-1"></i>
                                {{ $coupon->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </dd>
                    </div>
                    @if($coupon->description)
                    <div class="sm:col-span-2">
                        <dt class="text-sm font-medium text-gray-500 mb-1 flex items-center">
                            <i class="fas fa-align-left mr-2 text-gray-400"></i>Description
                        </dt>
                        <dd class="text-sm text-gray-700 bg-gray-50 rounded-lg p-3 mt-1">{{ $coupon->description }}</dd>
                    </div>
                    @endif
                </dl>
            </div>

            <!-- Validity & Restrictions -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-10 h-10 bg-gradient-to-r from-blue-400 to-blue-500 rounded-lg flex items-center justify-center">
                        <i class="fas fa-calendar-alt text-white"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Validity & Restrictions</h2>
                        <p class="text-sm text-gray-500">Coupon validity period and usage restrictions</p>
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1 flex items-center">
                            <i class="fas fa-calendar-check mr-2 text-gray-400"></i>Valid From
                        </dt>
                        <dd class="text-sm text-gray-900">
                            {{ $coupon->valid_from ? $coupon->valid_from->format('M d, Y') : 'No start date' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1 flex items-center">
                            <i class="fas fa-calendar-times mr-2 text-gray-400"></i>Valid Until
                        </dt>
                        <dd class="text-sm">
                            @if($coupon->valid_until)
                                <span class="font-semibold text-gray-900">{{ $coupon->valid_until->format('M d, Y') }}</span>
                                @if($coupon->valid_until->isPast())
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">
                                        <i class="fas fa-exclamation-triangle mr-1"></i>Expired
                                    </span>
                                @elseif($coupon->valid_until->isToday())
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-clock mr-1"></i>Expires Today
                                    </span>
                                @elseif($coupon->valid_until->diffInDays(now()) < 7)
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-exclamation-triangle mr-1"></i>Expiring Soon
                                    </span>
                                @endif
                            @else
                                <span class="text-gray-500">No expiry</span>
                            @endif
                        </dd>
                    </div>
                    @if($coupon->first_order_only || $coupon->loyalty_only)
                    <div class="sm:col-span-2">
                        <dt class="text-sm font-medium text-gray-500 mb-2 flex items-center">
                            <i class="fas fa-ban mr-2 text-gray-400"></i>Restrictions
                        </dt>
                        <dd class="flex flex-wrap gap-2">
                            @if($coupon->first_order_only)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    <i class="fas fa-star mr-1"></i>First Order Only
                                </span>
                            @endif
                            @if($coupon->loyalty_only)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                    <i class="fas fa-crown mr-1"></i>Loyalty Only
                                </span>
                                @if($coupon->loyalty_level)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                        <i class="fas fa-gem mr-1"></i>{{ ucfirst($coupon->loyalty_level) }} Level
                                    </span>
                                @endif
                            @endif
                        </dd>
                    @if($applicableProducts->isNotEmpty())
                    <div class="sm:col-span-2">
                        <dt class="text-sm font-medium text-gray-500 mb-2 flex items-center">
                            <i class="fas fa-boxes mr-2 text-gray-400"></i>Applicable Products
                        </dt>
                        <dd class="flex flex-wrap gap-2">
                            @foreach($applicableProducts as $p)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-orange-50 text-orange-800 border border-orange-200">
                                    <i class="fas fa-box text-orange-500 mr-1"></i>{{ $p->name }} {{ $p->sku ? "({$p->sku})" : '' }}
                                </span>
                            @endforeach
                        </dd>
                    </div>
                    @endif
                    @if($excludedProducts->isNotEmpty())
                    <div class="sm:col-span-2">
                        <dt class="text-sm font-medium text-gray-500 mb-2 flex items-center">
                            <i class="fas fa-ban mr-2 text-gray-400"></i>Excluded Products
                        </dt>
                        <dd class="flex flex-wrap gap-2">
                            @foreach($excludedProducts as $p)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-50 text-red-800 border border-red-200">
                                    <i class="fas fa-ban text-red-500 mr-1"></i>{{ $p->name }} {{ $p->sku ? "({$p->sku})" : '' }}
                                </span>
                            @endforeach
                        </dd>
                    </div>
                    @endif
                </dl>
            </div>
        </div>

        <!-- Usage Statistics Card -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition sticky top-6">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-10 h-10 bg-gradient-to-r from-green-400 to-green-500 rounded-lg flex items-center justify-center">
                        <i class="fas fa-chart-pie text-white"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Usage Statistics</h2>
                        <p class="text-sm text-gray-500">Coupon performance metrics</p>
                    </div>
                </div>

                <dl class="space-y-6">
                    <div class="bg-gradient-to-r from-orange-50 to-orange-100 rounded-lg p-4 border border-orange-200">
                        <dt class="text-sm font-medium text-gray-600 mb-1">Total Usage</dt>
                        <dd class="text-3xl font-bold text-orange-600">{{ $coupon->usage_count ?? 0 }}</dd>
                    </div>
                    @if($coupon->usage_limit)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-2">Usage Limit</dt>
                        <dd class="text-2xl font-semibold text-gray-900 mb-1">{{ number_format($coupon->usage_limit) }}</dd>
                        <dt class="text-sm font-medium text-gray-500 mb-2">Remaining</dt>
                        <dd class="text-2xl font-semibold text-green-600 mb-4">
                            {{ max(0, $coupon->usage_limit - ($coupon->usage_count ?? 0)) }}
                        </dd>
                        <div>
                            <div class="flex items-center justify-between text-xs text-gray-600 mb-1">
                                <span>Usage Progress</span>
                                <span>{{ number_format(($coupon->usage_count ?? 0) / $coupon->usage_limit * 100, 1) }}%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden">
                                <div class="bg-gradient-to-r from-orange-500 to-orange-600 h-3 rounded-full transition-all duration-300" 
                                     style="width: {{ min((($coupon->usage_count ?? 0) / $coupon->usage_limit) * 100, 100) }}%"></div>
                            </div>
                            @if(($coupon->usage_count ?? 0) >= $coupon->usage_limit)
                                <p class="text-xs text-red-600 mt-2 font-medium">
                                    <i class="fas fa-exclamation-triangle mr-1"></i>Usage limit reached
                                </p>
                            @endif
                        </div>
                    </div>
                    @else
                    <div>
                        <dt class="text-sm font-medium text-gray-500 mb-1">Usage Limit</dt>
                        <dd class="text-2xl font-semibold text-gray-900">Unlimited</dd>
                    </div>
                    @endif
                    <div class="pt-4 border-t border-gray-200">
                        <a href="{{ route('coupons.usage-details', $coupon->id) }}" class="inline-flex items-center w-full justify-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 smooth-transition">
                            <i class="fas fa-chart-bar mr-2"></i> View Detailed Usage
                        </a>
                    </div>
                </dl>
            </div>
        </div>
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

/* Auto-dismiss success alert after 5 seconds */
@keyframes fadeOut {
    from {
        opacity: 1;
    }
    to {
        opacity: 0;
        transform: translateX(-100%);
    }
}

.alert-auto-dismiss {
    animation: slideIn 0.3s ease-out, fadeOut 0.3s ease-out 4.7s forwards;
}
</style>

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
});
</script>
@endsection
