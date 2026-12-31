@forelse($customers as $customer)
@php
    $borderColor = $customer->is_active ? 'border-l-4 border-green-500' : 'border-l-4 border-gray-400';
@endphp
<tr class="{{ $borderColor }} hover:bg-gray-50 smooth-transition">
    <td class="px-6 py-4 whitespace-nowrap">
        <div class="flex items-center">
            <div class="flex-shrink-0 w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                <i class="fas fa-user text-blue-600"></i>
            </div>
            <div class="ml-3">
                <a href="{{ route('customers.show', $customer->id) }}" class="text-sm font-semibold text-gray-900 hover:text-blue-600">
                    {{ $customer->name }}
                </a>
                @if($customer->email)
                <div class="text-sm text-gray-500">{{ $customer->email }}</div>
                @endif
            </div>
        </div>
    </td>
    <td class="px-6 py-4 whitespace-nowrap" id="customer-staff-cell-{{ $customer->id }}">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center min-w-0">
                <div class="flex-shrink-0 w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-semibold flex items-center justify-center text-xs">
                    {{ $customer->assignedEmployee ? strtoupper(substr($customer->assignedEmployee->first_name, 0, 1) . substr($customer->assignedEmployee->last_name ?? '', 0, 1)) : '?' }}
                </div>
                <div class="ml-2.5 truncate">
                    @if($customer->assignedEmployee)
                        <div class="text-sm font-medium text-gray-900 truncate" id="customer-staff-name-{{ $customer->id }}">
                            {{ $customer->assignedEmployee->full_name }}
                        </div>
                        <div class="text-xs text-gray-500 truncate" id="customer-staff-position-{{ $customer->id }}">
                            {{ $customer->assignedEmployee->employment_position ?? $customer->assignedEmployee->designation ?? 'Staff' }}
                        </div>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600" id="customer-staff-name-{{ $customer->id }}">
                            Unassigned
                        </span>
                    @endif
                </div>
            </div>
            @if(isset($canAssignAnyStaff) ? $canAssignAnyStaff : (auth()->user() && auth()->user()->can('assignStaff', $customer)))
                <button type="button"
                        onclick="openReassignStaffModal({{ $customer->id }}, '{{ addslashes($customer->name) }}', {{ $customer->assigned_employee_id ?? 'null' }})"
                        class="p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-md transition-colors"
                        title="Reassign Staff">
                    <i class="fas fa-user-edit text-xs"></i>
                </button>
            @endif
        </div>
    </td>
    <td class="px-6 py-4 whitespace-nowrap">
        <div class="text-sm text-gray-900">
            @if($customer->phone)
            <a href="tel:{{ $customer->phone }}" class="text-blue-600 hover:text-blue-900">
                <i class="fas fa-phone mr-1"></i>{{ $customer->phone }}
            </a>
            @else
            <span class="text-gray-400">N/A</span>
            @endif
        </div>
    </td>
    <td class="px-6 py-4 whitespace-nowrap">
        @php
            $customerTotal = $customerTotals->get($customer->id);
            $actualPoints = 0;
            if ($customerTotal) {
                $actualPoints = max(0, (float)($customerTotal->points_earned ?? 0) - (float)($customerTotal->points_used ?? 0));
            } else {
                $actualPoints = (float)$customer->loyalty_points;
            }
            $actualSpent = $customerTotal ? (float)($customerTotal->total_spent ?? 0) : (float)$customer->total_spent;
            $levels = ['bronze' => 0, 'silver' => 5000, 'gold' => 20000, 'platinum' => 50000];
            $calculatedLevel = 'bronze';
            foreach ($levels as $level => $threshold) {
                if ($actualSpent >= $threshold) {
                    $calculatedLevel = $level;
                }
            }
        @endphp
        <div class="flex items-center space-x-2">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                @if($calculatedLevel === 'platinum') bg-purple-100 text-purple-800
                @elseif($calculatedLevel === 'gold') bg-yellow-100 text-yellow-800
                @elseif($calculatedLevel === 'silver') bg-gray-100 text-gray-800
                @else bg-orange-100 text-orange-800
                @endif">
                <i class="fas fa-star mr-1"></i>{{ ucfirst($calculatedLevel) }}
            </span>
            <span class="text-sm text-gray-600">({{ number_format($actualPoints, 0) }} pts)</span>
        </div>
    </td>
    <td class="px-6 py-4 whitespace-nowrap text-right">
        @php
            $displaySpent = $customerTotal ? (float)($customerTotal->total_spent ?? 0) : (float)$customer->total_spent;
            $retData = isset($customerReturns) ? $customerReturns->get($customer->id) : null;
            $retAmount = $retData ? (float)($retData->total_returns ?? 0) : 0;
            $custOrdersDue = $customerTotal ? (float)($customerTotal->orders_due ?? 0) : 0;
            $custDirectDue = (float)($customer->due_balance ?? 0);
            $custTotalDue = round($custOrdersDue + $custDirectDue, 2);
        @endphp
        <div class="text-sm font-semibold text-gray-900">{{ number_format($displaySpent, 2) }} BDT</div>
        @if($retAmount > 0)
            <div class="text-[11px] text-amber-600 font-medium">Ret: -{{ number_format($retAmount, 2) }} BDT</div>
        @endif
        @if($custTotalDue > 0)
            <div class="text-[11px] text-rose-600 font-semibold mt-0.5">Due: {{ number_format($custTotalDue, 2) }} BDT</div>
        @endif
    </td>
    <td class="px-6 py-4 whitespace-nowrap text-center">
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium
            {{ $customer->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200' }}">
            <span class="w-1.5 h-1.5 rounded-full {{ $customer->is_active ? 'bg-emerald-500' : 'bg-red-500' }} mr-1.5"></span>
            {{ $customer->is_active ? 'Active' : 'Inactive' }}
        </span>
    </td>
    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
        <div class="flex items-center justify-end gap-1.5">
            {{-- View Details --}}
            <a href="{{ route('customers.show', $customer->id) }}"
               class="p-2 text-blue-600 bg-blue-50/80 hover:bg-blue-600 hover:text-white rounded-lg border border-blue-100 transition-all duration-150 shadow-xs group"
               title="View Customer Details">
                <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
            </a>

            {{-- Customer Ledger --}}
            <a href="{{ route('customers.show', $customer->id) }}#ledger"
               class="p-2 text-emerald-600 bg-emerald-50/80 hover:bg-emerald-600 hover:text-white rounded-lg border border-emerald-100 transition-all duration-150 shadow-xs group"
               title="Customer Ledger">
                <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </a>

            {{-- Loyalty History --}}
            <a href="{{ route('customers.loyalty-history', $customer->id) }}"
               class="p-2 text-purple-600 bg-purple-50/80 hover:bg-purple-600 hover:text-white rounded-lg border border-purple-100 transition-all duration-150 shadow-xs group"
               title="Loyalty History">
                <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                </svg>
            </a>

            {{-- Edit Customer --}}
            @hasPermission('customers.edit')
            <a href="{{ route('customers.edit', $customer->id) }}"
               class="p-2 text-amber-600 bg-amber-50/80 hover:bg-amber-600 hover:text-white rounded-lg border border-amber-100 transition-all duration-150 shadow-xs group"
               title="Edit Customer">
                <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </a>
            @endhasPermission

            {{-- Delete Customer --}}
            @hasPermission('customers.delete')
            <button type="button"
                    onclick="showDeleteConfirm({{ $customer->id }}, '{{ addslashes($customer->name) }}')"
                    class="p-2 text-rose-600 bg-rose-50/80 hover:bg-rose-600 hover:text-white rounded-lg border border-rose-100 transition-all duration-150 shadow-xs group"
                    title="Delete Customer">
                <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
            @endhasPermission
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="7" class="px-6 py-12 text-center">
        <div class="flex flex-col items-center">
            <i class="fas fa-users text-gray-400 text-5xl mb-4"></i>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">No Customers Found</h3>
            <p class="text-gray-600 mb-6">Try adjusting your search or filters.</p>
            <a href="{{ route('customers.create') }}" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-lg hover:from-blue-600 hover:to-blue-700 transition-colors">
                <i class="fas fa-plus mr-2"></i>Add Customer
            </a>
        </div>
    </td>
</tr>
@endforelse