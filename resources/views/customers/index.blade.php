@extends('layouts.app')

@section('title', 'Customers')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-users text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Customers</h1>
                    <p class="text-sm text-gray-600 mt-1">Manage your customer database</p>
                </div>
            </div>
            <a href="{{ route('customers.create') }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-lg hover:from-blue-600 hover:to-blue-700 shadow-sm transition-all">
                <i class="fas fa-plus mr-2"></i> Add Customer
            </a>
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

    <!-- Summary Statistics -->
    @php
        $totalCustomers = \App\Modules\Crm\Models\Customer::count();
        $activeCustomers = \App\Modules\Crm\Models\Customer::where('is_active', true)->count();
        $displayNetSpent = $actualTotalNetSpent ?? ($actualTotalSpent ?? \App\Modules\Crm\Models\Customer::sum('total_spent'));
        $displayReturns = $actualTotalReturns ?? 0;
        $displayDues = $actualTotalDues ?? \App\Modules\Crm\Models\Customer::sum('due_balance');
    @endphp

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-blue-100 mb-1">Total Customers</p>
                    <p class="text-2xl font-bold">{{ number_format($totalCustomers) }}</p>
                    <p class="text-xs text-blue-100 mt-1">{{ number_format($activeCustomers) }} active</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-users text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-indigo-100 mb-1">Net Sales (Retained)</p>
                    <p class="text-2xl font-bold">{{ number_format($displayNetSpent, 2) }} BDT</p>
                    @if($displayReturns > 0)
                        <p class="text-xs text-indigo-100 mt-1">Returns: -{{ number_format($displayReturns, 2) }} BDT</p>
                    @else
                        <p class="text-xs text-indigo-100 mt-1">Total customer purchases</p>
                    @endif
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-chart-line text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-rose-500 to-rose-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-rose-100 mb-1">Total Receivables (Due)</p>
                    <p class="text-2xl font-bold">{{ number_format($displayDues, 2) }} BDT</p>
                    <p class="text-xs text-rose-100 mt-1">Outstanding customer dues</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-exclamation-circle text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-amber-100 mb-1">Loyalty Points</p>
                    <p class="text-2xl font-bold">{{ number_format($actualTotalLoyaltyPoints ?? 0, 0) }}</p>
                    <p class="text-xs text-amber-100 mt-1">1 point = {{ number_format((float)($loyaltyPointsRedeemRate ?? 1), 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-star text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 mb-6">
        <form id="customers-filter-form" method="GET" action="{{ route('customers.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-search mr-1 text-gray-400"></i>Search
                    </label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                        placeholder="Search by name, email, or phone...">
                </div>
                <div>
                    <label for="assigned_employee_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user-tie mr-1 text-gray-400"></i>Assigned Staff
                    </label>
                    <select name="assigned_employee_id" id="assigned_employee_id" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="">All Staff</option>
                        @foreach($employees ?? [] as $emp)
                            <option value="{{ $emp->id }}" {{ (string) request('assigned_employee_id') === (string) $emp->id ? 'selected' : '' }}>
                                {{ $emp->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="loyalty_level" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-star mr-1 text-gray-400"></i>Loyalty Level
                    </label>
                    <select name="loyalty_level" id="loyalty_level" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="">All Levels</option>
                        <option value="platinum" {{ request('loyalty_level') == 'platinum' ? 'selected' : '' }}>Platinum</option>
                        <option value="gold" {{ request('loyalty_level') == 'gold' ? 'selected' : '' }}>Gold</option>
                        <option value="silver" {{ request('loyalty_level') == 'silver' ? 'selected' : '' }}>Silver</option>
                        <option value="bronze" {{ request('loyalty_level') == 'bronze' ? 'selected' : '' }}>Bronze</option>
                    </select>
                </div>
                <div>
                    <label for="is_active" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-toggle-on mr-1 text-gray-400"></i>Status
                    </label>
                    <select name="is_active" id="is_active" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="">All</option>
                        <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end space-x-3">
                <a href="{{ route('customers.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                    <i class="fas fa-redo mr-2"></i> Clear
                </a>
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 transition-colors">
                    <i class="fas fa-filter mr-2"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <div id="customers-filter-error" role="alert" aria-live="polite" class="hidden mb-4"></div>

    <!-- Customers Table -->
    <div id="customers-table-card" class="relative bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                    <tr>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-user mr-2 text-gray-500"></i>Customer
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-user-tie mr-2 text-gray-500"></i>Assigned Staff
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-envelope mr-2 text-gray-500"></i>Contact
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-star mr-2 text-gray-500"></i>Loyalty
                        </th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-dollar-sign mr-2 text-gray-500"></i>Total Spent
                        </th>
                        <th scope="col" class="px-6 py-4 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-toggle-on mr-2 text-gray-500"></i>Status
                        </th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-cog mr-2 text-gray-500"></i>Actions
                        </th>
                    </tr>
                </thead>
                <tbody id="customers-tbody" class="bg-white divide-y divide-gray-200">
                    @include('customers.partials.tbody')
                </tbody>
            </table>
        </div>
        <div id="customers-loading" class="hidden absolute inset-0 bg-white/75 backdrop-blur-xs items-center justify-center z-10 rounded-b-xl" style="display: none;">
            <div class="flex flex-col items-center">
                <i class="fas fa-spinner fa-spin text-3xl text-blue-600 mb-2"></i>
                <span class="text-sm text-gray-600">Loading...</span>
            </div>
        </div>
    </div>

    <!-- Pagination -->
    <div id="customers-pagination" class="mt-6">
        @include('customers.partials.pagination')
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center" style="display: none;">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 transform transition-all">
        <div class="p-6">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Delete Customer</h3>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-2">
                Are you sure you want to delete the customer <strong id="deleteCustomerName"></strong>?
            </p>
            <p class="text-sm text-gray-500 mb-6">
                This action cannot be undone. All customer data, orders, and history will be permanently deleted.
            </p>
            <form id="deleteCustomerForm" method="POST">
                @csrf
                @method('DELETE')
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeDeleteConfirm()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-trash mr-2"></i> Delete Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reassign Staff Modal -->
@if(!empty($canAssignAnyStaff))
<div id="reassignStaffModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center" style="display: none;">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 transform transition-all">
        <div class="p-6">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                <div class="flex items-center">
                    <div class="flex-shrink-0 w-10 h-10 bg-indigo-100 text-indigo-600 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-user-tie text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">Assign Staff / Employee</h3>
                        <p class="text-xs text-gray-500" id="reassignCustomerSubtitle">Customer: </p>
                    </div>
                </div>
                <button type="button" onclick="closeReassignStaffModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="reassignStaffForm" onsubmit="submitReassignStaff(event)">
                <input type="hidden" id="reassignCustomerId" name="customer_id" value="">
                <div class="mb-4">
                    <label for="reassignEmployeeSelect" class="block text-sm font-medium text-gray-700 mb-2">
                        Select Staff / Employee <span class="text-gray-400 text-xs">(optional)</span>
                    </label>
                    <select id="reassignEmployeeSelect" name="assigned_employee_id" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        <option value="">— Unassigned —</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">
                                {{ $emp->full_name }} ({{ $emp->employment_position ?? $emp->designation ?? 'Staff' }})
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">The assigned staff will be responsible for handling this customer.</p>
                </div>

                <div id="reassignErrorMsg" class="hidden mb-3 text-xs text-red-600 bg-red-50 p-2 rounded border border-red-200"></div>

                <div class="flex justify-end gap-3 pt-3 border-t border-gray-100">
                    <button type="button" onclick="closeReassignStaffModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" id="reassignSubmitBtn" class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-lg hover:bg-indigo-700 transition-colors">
                        <i class="fas fa-check mr-2"></i> Save Assignment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@include('partials.live-table-filter')
<script>
let currentReassignCustomerName = '';

function openReassignStaffModal(customerId, customerName, currentEmployeeId) {
    const modal = document.getElementById('reassignStaffModal');
    if (!modal) return;
    currentReassignCustomerName = customerName;
    document.getElementById('reassignCustomerId').value = customerId;
    document.getElementById('reassignCustomerSubtitle').textContent = 'Customer: ' + customerName;
    const select = document.getElementById('reassignEmployeeSelect');
    if (select) {
        select.value = currentEmployeeId ? String(currentEmployeeId) : '';
    }
    const err = document.getElementById('reassignErrorMsg');
    if (err) {
        err.classList.add('hidden');
        err.textContent = '';
    }
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeReassignStaffModal() {
    const modal = document.getElementById('reassignStaffModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

function submitReassignStaff(e) {
    e.preventDefault();
    const customerId = document.getElementById('reassignCustomerId').value;
    const employeeId = document.getElementById('reassignEmployeeSelect').value;
    const btn = document.getElementById('reassignSubmitBtn');
    const err = document.getElementById('reassignErrorMsg');
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Saving...';
    if (err) err.classList.add('hidden');

    fetch(`{{ url('customers') }}/${customerId}/reassign-staff`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            assigned_employee_id: employeeId ? parseInt(employeeId) : null
        })
    })
    .then(r => r.json().then(data => ({ status: r.status, ok: r.ok, body: data })))
    .then(res => {
        if (!res.ok) {
            throw new Error(res.body.message || 'Failed to reassign staff');
        }
        
        const cell = document.getElementById(`customer-staff-cell-${customerId}`);
        const safeCustName = currentReassignCustomerName.replace(/'/g, "\\'");
        if (cell && res.body.staff) {
            const staff = res.body.staff;
            const initials = ((staff.first_name ? staff.first_name[0] : '') + (staff.last_name ? staff.last_name[0] : '')).toUpperCase() || '?';
            cell.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center min-w-0">
                        <div class="flex-shrink-0 w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-semibold flex items-center justify-center text-xs">
                            ${initials}
                        </div>
                        <div class="ml-2.5 truncate">
                            <div class="text-sm font-medium text-gray-900 truncate" id="customer-staff-name-${customerId}">
                                ${staff.full_name}
                            </div>
                            <div class="text-xs text-gray-500 truncate" id="customer-staff-position-${customerId}">
                                ${staff.position || 'Staff'}
                            </div>
                        </div>
                    </div>
                    <button type="button"
                            onclick="openReassignStaffModal(${customerId}, '${safeCustName}', ${staff.id})"
                            class="p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-md transition-colors"
                            title="Reassign Staff">
                        <i class="fas fa-user-edit text-xs"></i>
                    </button>
                </div>
            `;
        } else if (cell) {
            cell.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center min-w-0">
                        <div class="flex-shrink-0 w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-semibold flex items-center justify-center text-xs">
                            ?
                        </div>
                        <div class="ml-2.5 truncate">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600" id="customer-staff-name-${customerId}">
                                Unassigned
                            </span>
                        </div>
                    </div>
                    <button type="button"
                            onclick="openReassignStaffModal(${customerId}, '${safeCustName}', null)"
                            class="p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-md transition-colors"
                            title="Reassign Staff">
                        <i class="fas fa-user-edit text-xs"></i>
                    </button>
                </div>
            `;
        }

        closeReassignStaffModal();
    })
    .catch(error => {
        if (err) {
            err.textContent = error.message || 'An error occurred';
            err.classList.remove('hidden');
        }
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check mr-2"></i> Save Assignment';
    });
}

// Close modal when clicking outside
document.getElementById('reassignStaffModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeReassignStaffModal();
    }
});

function showDeleteConfirm(customerId, customerName) {
    const modal = document.getElementById('deleteConfirmModal');
    const form = document.getElementById('deleteCustomerForm');
    const nameElement = document.getElementById('deleteCustomerName');
    
    nameElement.textContent = customerName;
    form.action = `{{ url('customers') }}/${customerId}`;
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeDeleteConfirm() {
    const modal = document.getElementById('deleteConfirmModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.style.display = 'none';
        document.body.style.overflow = '';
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
        closeReassignStaffModal();
    }
});

// AJAX customer search
(function() {
    const loadingEl = document.getElementById('customers-loading');

    function setLoading(show) {
        if (!loadingEl) return;
        if (show) {
            loadingEl.classList.remove('hidden');
            loadingEl.classList.add('flex');
            loadingEl.style.display = 'flex';
        } else {
            loadingEl.classList.add('hidden');
            loadingEl.classList.remove('flex');
            loadingEl.style.display = 'none';
        }
    }

    if (typeof window.createLiveTableFilter === 'function') {
        window.createLiveTableFilter({
            form: '#customers-filter-form',
            baseUrl: '{{ route('customers.index') }}',
            errorContainer: '#customers-filter-error',
            debounceMs: 300,
            resetPageOnFilter: '1',
            syncHistory: true,
            targets: [
                { key: 'tbody', selector: '#customers-tbody', mode: 'innerHTML' },
                { key: 'pagination', selector: '#customers-pagination', mode: 'innerHTML' },
            ],
            paginationSelector: '#customers-pagination',
            onLoadingChange: setLoading,
        });
    }
})();
</script>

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
@endsection
