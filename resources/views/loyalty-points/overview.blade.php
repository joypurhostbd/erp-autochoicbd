@php
    $hideLayoutAlerts = true;
@endphp
@extends('layouts.app')

@section('title', 'Loyalty Points Overview')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-star text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Loyalty Points Overview</h1>
                    <p class="text-sm text-gray-600 mt-1">View all customers with loyalty points</p>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3 text-green-500"></i>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').remove()" class="text-green-600 hover:text-green-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if($errors->has('error'))
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-3 text-red-500"></i>
                <p class="font-medium">{{ $errors->first('error') }}</p>
            </div>
            <button onclick="document.getElementById('alert-error').remove()" class="text-red-600 hover:text-red-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <div class="mb-6 rounded-xl border border-gray-100 bg-white p-6 shadow-lg">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-sliders-h mr-2 text-orange-500"></i>
                    Loyalty Configuration
                </h2>
                <p class="mt-1 text-sm text-gray-600">Set how many points customers earn per order and redemption value per point.</p>
            </div>
            <div class="text-xs text-gray-600">
                <p>Current earn rate: <span class="font-semibold text-orange-600">{{ number_format($loyaltyPointsEarnRate, 2) }}</span> point(s) per 100 BDT</p>
                <p class="mt-1">Current redeem value: <span class="font-semibold text-blue-600">{{ number_format($loyaltyPointsRedeemRate, 2) }}</span> BDT per point</p>
            </div>
        </div>

        @hasPermission('customers.edit')
        <form method="POST" action="{{ route('loyalty-points.config.update') }}" class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
            @csrf
            <div>
                <label for="loyalty_points_earn_rate" class="mb-1 block text-sm font-medium text-gray-700">Points per 100 BDT</label>
                <input
                    type="number"
                    name="loyalty_points_earn_rate"
                    id="loyalty_points_earn_rate"
                    step="0.01"
                    min="0"
                    value="{{ old('loyalty_points_earn_rate', number_format($loyaltyPointsEarnRate, 2, '.', '')) }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('loyalty_points_earn_rate') border-red-500 @enderror"
                >
                @error('loyalty_points_earn_rate')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="loyalty_points_redeem_rate" class="mb-1 block text-sm font-medium text-gray-700">BDT per point (redeem)</label>
                <input
                    type="number"
                    name="loyalty_points_redeem_rate"
                    id="loyalty_points_redeem_rate"
                    step="0.01"
                    min="0"
                    value="{{ old('loyalty_points_redeem_rate', number_format($loyaltyPointsRedeemRate, 2, '.', '')) }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('loyalty_points_redeem_rate') border-red-500 @enderror"
                >
                @error('loyalty_points_redeem_rate')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex items-end">
                <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-gradient-to-r from-orange-500 to-orange-600 px-4 py-2 text-sm font-medium text-white hover:from-orange-600 hover:to-orange-700">
                    <i class="fas fa-save mr-2"></i>Save Rules
                </button>
            </div>
        </form>
        <div class="mt-3 rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-600">
            Earn formula: <span class="font-semibold">floor((order total / 100) × points per 100 BDT)</span>
        </div>
        @else
        <div class="mt-4 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-600">
            Only users with customer edit permission can update loyalty rules.
        </div>
        @endhasPermission
    </div>

    <!-- Summary Statistics -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-orange-100 mb-1">Total Points</p>
                    <p class="text-2xl font-bold">{{ number_format($totalPoints, 0) }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-star text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-blue-100 mb-1">Customers with Points</p>
                    <p class="text-2xl font-bold">{{ number_format($customerCount) }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-users text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-green-100 mb-1">Average Points</p>
                    <p class="text-2xl font-bold">{{ number_format($averagePoints, 0) }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-chart-line text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-purple-100 mb-1">Top Level</p>
                    <p class="text-2xl font-bold">
                        @php
                            $topLevel = collect($loyaltyLevels)->filter()->keys()->last();
                            echo $topLevel ? ucfirst($topLevel) : 'N/A';
                        @endphp
                    </p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-trophy text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Loyalty Level Breakdown -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500 mb-1">Bronze</p>
                    <p class="text-2xl font-bold text-amber-600">{{ number_format($loyaltyLevels['bronze']) }}</p>
                </div>
                <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-medal text-amber-600"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500 mb-1">Silver</p>
                    <p class="text-2xl font-bold text-gray-400">{{ number_format($loyaltyLevels['silver']) }}</p>
                </div>
                <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-medal text-gray-400"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500 mb-1">Gold</p>
                    <p class="text-2xl font-bold text-yellow-500">{{ number_format($loyaltyLevels['gold']) }}</p>
                </div>
                <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-medal text-yellow-500"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500 mb-1">Platinum</p>
                    <p class="text-2xl font-bold text-indigo-600">{{ number_format($loyaltyLevels['platinum']) }}</p>
                </div>
                <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-medal text-indigo-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('loyalty-points.overview') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-search mr-1 text-gray-400"></i>Search
                    </label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                        placeholder="Search by name, email, or phone...">
                </div>
                <div>
                    <label for="loyalty_level" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-medal mr-1 text-gray-400"></i>Loyalty Level
                    </label>
                    <select name="loyalty_level" id="loyalty_level" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="">All Levels</option>
                        <option value="bronze" {{ request('loyalty_level') === 'bronze' ? 'selected' : '' }}>Bronze</option>
                        <option value="silver" {{ request('loyalty_level') === 'silver' ? 'selected' : '' }}>Silver</option>
                        <option value="gold" {{ request('loyalty_level') === 'gold' ? 'selected' : '' }}>Gold</option>
                        <option value="platinum" {{ request('loyalty_level') === 'platinum' ? 'selected' : '' }}>Platinum</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end space-x-3">
                <a href="{{ route('loyalty-points.overview') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                    <i class="fas fa-redo mr-2"></i> Clear
                </a>
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 transition-colors">
                    <i class="fas fa-filter mr-2"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Customers Table -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                    <tr>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-user mr-2 text-gray-500"></i>Customer
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-phone mr-2 text-gray-500"></i>Contact
                        </th>
                        <th scope="col" class="px-6 py-4 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-medal mr-2 text-gray-500"></i>Loyalty Level
                        </th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-star mr-2 text-gray-500"></i>Loyalty Points
                        </th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-dollar-sign mr-2 text-gray-500"></i>Total Spent
                        </th>
                        <th scope="col" class="px-6 py-4 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-cog mr-2 text-gray-500"></i>Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($customersWithPoints as $customer)
                    <tr class="hover:bg-gray-50 smooth-transition">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-user text-orange-600"></i>
                                </div>
                                <div class="ml-3">
                                    <div class="text-sm font-semibold text-gray-900">{{ $customer->name }}</div>
                                    @if($customer->email)
                                    <div class="text-sm text-gray-500">{{ $customer->email }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $customer->phone ?? 'N/A' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            @php
                                $levelColors = [
                                    'bronze' => 'bg-amber-100 text-amber-800',
                                    'silver' => 'bg-gray-100 text-gray-800',
                                    'gold' => 'bg-yellow-100 text-yellow-800',
                                    'platinum' => 'bg-indigo-100 text-indigo-800',
                                ];
                                $levelColor = $levelColors[$customer->loyalty_level] ?? 'bg-gray-100 text-gray-800';
                            @endphp
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $levelColor }}">
                                <i class="fas fa-medal mr-1"></i>
                                {{ ucfirst($customer->loyalty_level ?? 'None') }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <span class="text-lg font-bold text-orange-600">{{ number_format($customer->loyalty_points, 0) }}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <span class="text-sm font-medium text-gray-900">{{ number_format($customer->total_spent, 2) }} BDT</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                            <div class="inline-flex items-center gap-3">
                                <a href="{{ route('customers.show', $customer->id) }}" class="text-orange-600 hover:text-orange-900" title="View Customer">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @hasPermission('customers.edit')
                                <button
                                    type="button"
                                    class="text-blue-600 hover:text-blue-900"
                                    title="Manage Loyalty Points"
                                    data-loyalty-open
                                    data-customer-id="{{ $customer->id }}"
                                    data-customer-name="{{ $customer->name }}"
                                    data-current-points="{{ number_format((float)$customer->loyalty_points, 2, '.', '') }}"
                                >
                                    <i class="fas fa-sliders-h"></i>
                                </button>
                                @endhasPermission
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <i class="fas fa-star text-gray-400 text-5xl mb-4"></i>
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">No Customers with Loyalty Points</h3>
                                <p class="text-gray-600">No customers currently have loyalty points.</p>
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
        {{ $customersWithPoints->appends(request()->query())->links() }}
    </div>
</div>

@hasPermission('customers.edit')
<!-- Loyalty Points Manage Modal -->
<div id="loyaltyManageModal" class="hidden fixed inset-0 z-50 bg-black/40 p-4 sm:p-6">
    <div class="mx-auto mt-8 w-full max-w-lg rounded-xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
            <h3 class="text-base font-semibold text-gray-900">Manage Loyalty Points</h3>
            <button type="button" id="loyaltyCloseBtn" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="loyaltyAdjustForm" method="POST" class="space-y-4 px-5 py-5">
            @csrf
            <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm">
                <p class="text-gray-700">Customer: <span id="loyaltyCustomerName" class="font-semibold text-gray-900">-</span></p>
                <p class="mt-1 text-gray-700">Current points: <span id="loyaltyCurrentPoints" class="font-semibold text-orange-600">0</span></p>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="loyaltyAction" class="mb-1 block text-sm font-medium text-gray-700">Action</label>
                    <select name="action" id="loyaltyAction" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                        <option value="add">Add Points</option>
                        <option value="deduct">Deduct Points</option>
                        <option value="set">Set Exact Points</option>
                    </select>
                </div>
                <div>
                    <label for="loyaltyPoints" class="mb-1 block text-sm font-medium text-gray-700">Points</label>
                    <input type="number" step="0.01" min="0.01" name="points" id="loyaltyPoints" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500"
                        placeholder="e.g. 50">
                </div>
            </div>
            <div>
                <label for="loyaltyReason" class="mb-1 block text-sm font-medium text-gray-700">Reason (optional)</label>
                <textarea name="reason" id="loyaltyReason" rows="2"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500"
                    placeholder="Adjustment reason"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" id="loyaltyCancelBtn" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" class="rounded-lg bg-gradient-to-r from-orange-500 to-orange-600 px-4 py-2 text-sm font-medium text-white hover:from-orange-600 hover:to-orange-700">
                    Update Points
                </button>
            </div>
        </form>
    </div>
</div>
@endhasPermission

<style>
.smooth-transition {
    transition: all 0.3s ease-in-out;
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
</style>

@hasPermission('customers.edit')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('loyaltyManageModal');
    const closeBtn = document.getElementById('loyaltyCloseBtn');
    const cancelBtn = document.getElementById('loyaltyCancelBtn');
    const form = document.getElementById('loyaltyAdjustForm');
    const customerNameEl = document.getElementById('loyaltyCustomerName');
    const currentPointsEl = document.getElementById('loyaltyCurrentPoints');

    function closeModal() {
        if (!modal || !form) return;
        modal.classList.add('hidden');
        form.reset();
    }

    document.querySelectorAll('[data-loyalty-open]').forEach((btn) => {
        btn.addEventListener('click', function () {
            if (!modal || !form) return;
            const customerId = this.dataset.customerId;
            const customerName = this.dataset.customerName || 'Customer';
            const currentPoints = this.dataset.currentPoints || '0';
            form.action = "{{ url('/loyalty-points') }}/" + customerId + "/adjust";
            if (customerNameEl) customerNameEl.textContent = customerName;
            if (currentPointsEl) currentPointsEl.textContent = currentPoints;
            modal.classList.remove('hidden');
        });
    });

    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });
});
</script>
@endhasPermission
@endsection


