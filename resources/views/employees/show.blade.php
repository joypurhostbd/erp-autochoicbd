@extends('layouts.app')

@section('title', $employee->full_name)

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center sm:justify-between mb-6">
        <div class="flex items-center space-x-4">
            @if($employee->photo)
                <img src="{{ tenant_storage_url($employee->photo) }}" alt="{{ $employee->full_name }}" class="w-16 h-16 rounded-full object-cover border-2 border-gray-200" onerror="this.style.display='none'">
            @endif
            @if(!$employee->photo)
                <div class="w-16 h-16 bg-gradient-to-r from-orange-400 to-orange-500 rounded-full flex items-center justify-center text-white text-2xl font-semibold">
                    {{ strtoupper(substr($employee->first_name ?? 'E', 0, 1)) }}{{ strtoupper(substr($employee->last_name ?? '', 0, 1)) }}
                </div>
            @endif
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $employee->full_name }}</h1>
                <p class="text-sm text-gray-500">{{ $employee->employee_id }} · {{ $employee->position ?? '—' }}</p>
            </div>
        </div>
        <div class="mt-4 sm:mt-0 flex flex-wrap gap-2">
            @hasPermission('employees.manage')
            <a href="{{ route('employees.activity-log', $employee->id) }}" class="inline-flex items-center px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-history mr-2"></i>Activity log
            </a>
            @endhasPermission
            @hasPermission('employees.manage')
            <a href="{{ route('employees.edit', $employee->id) }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-orange-600 text-sm font-medium text-white hover:bg-orange-700">
                <i class="fas fa-edit mr-2"></i>Edit
            </a>
            @endhasPermission
            <a href="{{ route('employees.index') }}" class="inline-flex items-center px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i>Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Contact & role</h2>
            <dl class="space-y-3">
                <div>
                    <dt class="text-sm font-medium text-gray-500">Email</dt>
                    <dd class="mt-0.5 text-sm text-gray-900">{{ $employee->email ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Phone</dt>
                    <dd class="mt-0.5 text-sm text-gray-900">{{ $employee->phone ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Position</dt>
                    <dd class="mt-0.5 text-sm text-gray-900">{{ $employee->position ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Department</dt>
                    <dd class="mt-0.5 text-sm text-gray-900">{{ $employee->department ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Status</dt>
                    <dd class="mt-0.5">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                            {{ $employee->status === 'active' ? 'bg-green-100 text-green-800' : ($employee->status === 'on_leave' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') }}">
                            {{ \App\Modules\Hr\Models\Employee::getStatuses()[$employee->status] ?? ucfirst($employee->status) }}
                        </span>
                    </dd>
                </div>
            </dl>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Employment</h2>
            <dl class="space-y-3">
                <div>
                    <dt class="text-sm font-medium text-gray-500">Type</dt>
                    <dd class="mt-0.5 text-sm text-gray-900">{{ \App\Modules\Hr\Models\Employee::getEmploymentTypes()[$employee->employment_type] ?? $employee->employment_type }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Hire date</dt>
                    <dd class="mt-0.5 text-sm text-gray-900">{{ $employee->hire_date ? $employee->hire_date->format('M d, Y') : '—' }}</dd>
                </div>
                @if($employee->address || $employee->city)
                <div>
                    <dt class="text-sm font-medium text-gray-500">Address</dt>
                    <dd class="mt-0.5 text-sm text-gray-900">{{ trim(($employee->address ?? '') . ', ' . ($employee->city ?? '') . ' ' . ($employee->zip_code ?? ''), ' ,') ?: '—' }}</dd>
                </div>
                @endif
            </dl>
            @hasPermission('employees.manage')
            <div class="mt-6 pt-4 border-t border-gray-200">
                <a href="{{ route('employees.activity-log', $employee->id) }}" class="text-sm font-medium text-orange-600 hover:text-orange-700">
                    View activity log (shifts, clock in/out) →
                </a>
            </div>
            @endhasPermission
        </div>

        {{-- Compensation & Payroll Card --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-900"><i class="fas fa-wallet text-orange-600 mr-2"></i>Compensation & Payroll</h2>
                @hasPermission('employees.manage')
                <button type="button" onclick="openSalaryModal()" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-orange-600 text-xs font-semibold text-white hover:bg-orange-700 shadow-sm transition-colors">
                    <i class="fas fa-hand-holding-usd mr-1.5"></i>Disburse Salary
                </button>
                @endhasPermission
            </div>
            <dl class="space-y-3">
                <div class="flex justify-between py-1 border-b border-gray-50">
                    <dt class="text-sm font-medium text-gray-500">Basic Salary</dt>
                    <dd class="text-sm font-semibold text-gray-900">{{ number_format($employee->basic_salary ?? 0, 2) }} BDT</dd>
                </div>
                <div class="flex justify-between py-1 border-b border-gray-50">
                    <dt class="text-sm font-medium text-gray-500">Hourly Rate</dt>
                    <dd class="text-sm font-semibold text-gray-900">{{ number_format($employee->hourly_rate ?? 0, 2) }} BDT</dd>
                </div>
                @if($employee->bank_name || $employee->bank_account_number)
                <div class="py-1 border-b border-gray-50">
                    <dt class="text-xs font-medium text-gray-400 uppercase">Bank Details</dt>
                    <dd class="text-sm font-medium text-gray-800">{{ $employee->bank_name }} - {{ $employee->bank_account_number }} @if($employee->bank_branch) ({{ $employee->bank_branch }}) @endif</dd>
                </div>
                @endif
                @if($employee->bkash_number || $employee->nagad_number || $employee->rocket_number)
                <div class="py-1">
                    <dt class="text-xs font-medium text-gray-400 uppercase">Mobile Wallets</dt>
                    <dd class="text-sm text-gray-700 flex flex-wrap gap-2 mt-1">
                        @if($employee->bkash_number) <span class="inline-flex items-center px-2 py-0.5 rounded bg-pink-50 text-pink-700 text-xs font-medium">bKash: {{ $employee->bkash_number }}</span> @endif
                        @if($employee->nagad_number) <span class="inline-flex items-center px-2 py-0.5 rounded bg-orange-50 text-orange-700 text-xs font-medium">Nagad: {{ $employee->nagad_number }}</span> @endif
                        @if($employee->rocket_number) <span class="inline-flex items-center px-2 py-0.5 rounded bg-purple-50 text-purple-700 text-xs font-medium">Rocket: {{ $employee->rocket_number }}</span> @endif
                    </dd>
                </div>
                @endif
            </dl>
        </div>
    </div>

    @if(!empty($showCommissionSection))
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center justify-between">
            <span><i class="fas fa-coins text-amber-500 mr-2"></i>Commissions</span>
            @hasPermission('employees.manage')
            <a href="{{ route('commissions.index', ['employee_id' => $employee->id]) }}" class="text-sm font-medium text-orange-600 hover:text-orange-700">View all →</a>
            @endhasPermission
        </h2>
        <p class="text-sm text-gray-500 mb-4">Two types: one-time when you add a customer (assign at creation), and per-sale when that customer buys. Configure in Settings.</p>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-4">
            <div class="bg-amber-50 rounded-lg p-3 border border-amber-100">
                <p class="text-xs font-medium text-amber-800">Pending total</p>
                <p class="text-xl font-bold text-amber-900">{{ number_format($commissionPending ?? 0, 2) }} BDT</p>
            </div>
            <div class="bg-blue-50 rounded-lg p-3 border border-blue-100">
                <p class="text-xs font-medium text-blue-800">Pending — Customer added</p>
                <p class="text-lg font-bold text-blue-900">{{ number_format($commissionPendingCustomerAdded ?? 0, 2) }} BDT</p>
            </div>
            <div class="bg-indigo-50 rounded-lg p-3 border border-indigo-100">
                <p class="text-xs font-medium text-indigo-800">Pending — Sales</p>
                <p class="text-lg font-bold text-indigo-900">{{ number_format($commissionPendingSale ?? 0, 2) }} BDT</p>
            </div>
            <div class="bg-green-50 rounded-lg p-3 border border-green-100">
                <p class="text-xs font-medium text-green-800">Paid</p>
                <p class="text-xl font-bold text-green-900">{{ number_format($commissionPaid ?? 0, 2) }} BDT</p>
            </div>
        </div>

        {{-- Commission payment: mark pending as paid --}}
        @hasPermission('employees.manage')
        @if(isset($pendingCommissions) && $pendingCommissions->isNotEmpty())
        <div class="border-t border-gray-200 pt-4 mt-4">
            <h3 class="text-sm font-semibold text-gray-900 mb-3"><i class="fas fa-money-bill-wave text-green-600 mr-1"></i>Commission payment</h3>
            <p class="text-sm text-gray-500 mb-3">Mark pending commissions as paid. You can pay individually or pay all at once. <strong>Payment method is required</strong> for end-of-day reconciliation.</p>
            <form action="{{ route('commissions.mark-paid-multiple') }}" method="POST" id="commission-pay-form">
                @csrf
                <input type="hidden" name="return_to" value="{{ route('employees.show', $employee->id) }}">
                <div class="mb-3">
                    <label for="commission_payment_method" class="block text-sm font-medium text-gray-700 mb-1">Payment method <span class="text-red-500">*</span></label>
                    <select name="payment_method" id="commission_payment_method" required class="block w-full max-w-xs rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="">Select payment method</option>
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="bkash">bKash</option>
                        <option value="nagad">Nagad</option>
                        <option value="rocket">Rocket</option>
                        <option value="sslcommerz">SSLCommerz</option>
                        @foreach($banks ?? [] as $bank)
                            <option value="bank_{{ $bank->id }}">{{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }}</option>
                        @endforeach
                    </select>
                    <p class="mt-0.5 text-xs text-gray-500">Required for reconciliation.</p>
                </div>
                <div class="overflow-x-auto rounded-lg border border-gray-200 mb-3">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left">
                                    <label class="inline-flex items-center cursor-pointer">
                                        <input type="checkbox" id="select-all-pending" class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                                        <span class="ml-2 text-xs font-medium text-gray-600">Select all</span>
                                    </label>
                                </th>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-600">Type</th>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-600">Reference</th>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-600">Date</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-600">Amount</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-600">Action</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            @foreach($pendingCommissions as $c)
                            <tr>
                                <td class="px-3 py-2">
                                    <input type="checkbox" name="commission_ids[]" value="{{ $c->id }}" class="commission-row-check rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                                </td>
                                <td class="px-3 py-2">
                                    @if(($c->type ?? 'sale') === 'customer_added')
                                        <span class="inline-flex px-1.5 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">Customer added</span>
                                    @else
                                        <span class="inline-flex px-1.5 py-0.5 rounded text-xs font-medium bg-indigo-100 text-indigo-800">Sale</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-gray-700">
                                    @if(($c->type ?? 'sale') === 'customer_added')
                                        {{ $c->customer->name ?? '—' }}
                                    @else
                                        {{ $c->salesOrder->order_number ?? 'Order #'.$c->sales_order_id }}
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-gray-500">{{ $c->created_at ? $c->created_at->format('M d, Y') : '—' }}</td>
                                <td class="px-3 py-2 text-right font-medium">{{ number_format($c->amount, 2) }} BDT</td>
                                <td class="px-3 py-2 text-right">
                                    <button type="button" class="commission-mark-paid-btn text-orange-600 hover:text-orange-800 text-xs font-medium"
                                        data-commission-id="{{ $c->id }}"
                                        data-ref="{{ e(($c->type ?? 'sale') === 'customer_added' ? ($c->customer->name ?? '—') : ($c->salesOrder->order_number ?? 'Order #'.$c->sales_order_id)) }}"
                                        data-amount="{{ number_format($c->amount, 2, '.', '') }}">Mark paid</button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                        <i class="fas fa-check-double mr-2"></i>Mark selected as paid
                    </button>
                    <button type="button" onclick="document.querySelectorAll('.commission-row-check').forEach(c => c.checked = true); document.getElementById('select-all-pending').checked = true;" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200">
                        Select all
                    </button>
                </div>
            </form>
            {{-- Modal: single commission payment (payment method required) --}}
            <div id="commission-single-pay-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden">
                <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-lg bg-white">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Mark commission as paid</h3>
                        <button type="button" onclick="closeCommissionPayModal()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    <p class="text-sm text-gray-500 mb-2">Reference: <span id="commission-pay-modal-ref" class="font-medium text-gray-800"></span> — <span id="commission-pay-modal-amount" class="font-medium text-gray-800"></span> BDT</p>
                    <form id="commission-single-pay-form" action="" method="POST">
                        @csrf
                        <input type="hidden" name="return_to" value="{{ route('employees.show', $employee->id) }}">
                        <div class="mb-4">
                            <label for="commission_single_payment_method" class="block text-sm font-medium text-gray-700 mb-1">Payment method <span class="text-red-500">*</span></label>
                            <select name="payment_method" id="commission_single_payment_method" required class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                                <option value="">Select payment method</option>
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="bkash">bKash</option>
                                <option value="nagad">Nagad</option>
                                <option value="rocket">Rocket</option>
                                <option value="sslcommerz">SSLCommerz</option>
                                @foreach($banks ?? [] as $bank)
                                    <option value="bank_{{ $bank->id }}">{{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }}</option>
                                @endforeach
                            </select>
                            <p class="mt-0.5 text-xs text-gray-500">Required for end-of-day reconciliation.</p>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="closeCommissionPayModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Cancel</button>
                            <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700">Mark as paid</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif
        @endhasPermission

        @if(isset($recentCommissions) && $recentCommissions->isNotEmpty())
        <div class="mt-4 pt-4 border-t border-gray-100">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-2">Recent activity</p>
            <ul class="space-y-2 text-sm">
                @foreach($recentCommissions as $c)
                <li class="flex justify-between items-center py-1 border-b border-gray-100 last:border-0">
                    <span>
                        @if(($c->type ?? 'sale') === 'customer_added')
                            <span class="inline-flex px-1.5 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 mr-1">Customer added</span>
                            {{ $c->customer->name ?? 'Customer' }}
                        @else
                            <span class="inline-flex px-1.5 py-0.5 rounded text-xs font-medium bg-indigo-100 text-indigo-800 mr-1">Sale</span>
                            {{ $c->salesOrder->order_number ?? 'Order #'.$c->sales_order_id }}
                        @endif
                    </span>
                    <span class="font-medium">{{ number_format($c->amount, 2) }} BDT <span class="text-gray-400 font-normal">({{ ucfirst($c->status) }}@if($c->status === 'paid' && !empty($c->payment_method)) · {{ ucfirst(str_replace('_', ' ', $c->payment_method)) }}@endif)</span></span>
                </li>
                @endforeach
            </ul>
        </div>
        @endif
        @if((!isset($recentCommissions) || $recentCommissions->isEmpty()) && (empty($pendingCommissions) || $pendingCommissions->isEmpty()))
        <p class="text-sm text-gray-500">No commissions yet. Assign this employee to customers; commission is created when those customers complete a purchase.</p>
        @endif
    </div>
    @endif

    {{-- Assigned customers (assigned_employee_id = this employee) --}}
    <div class="mt-6 bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center justify-between">
            <span><i class="fas fa-users text-orange-500 mr-2"></i>Customer list</span>
            @if(auth()->user()?->hasPermission('customers.view'))
            <a href="{{ route('customers.index', ['assigned_employee_id' => $employee->id]) }}" class="text-sm font-medium text-orange-600 hover:text-orange-700">View all →</a>
            @endif
        </h2>
        <p class="text-sm text-gray-500 mb-4">Customers assigned to this employee (for commission and marketing).</p>
        @if(isset($assignedCustomers) && $assignedCustomers->isNotEmpty())
        <ul class="divide-y divide-gray-100">
            @foreach($assignedCustomers as $customer)
            <li class="py-3 flex items-center justify-between">
                <div class="flex-1 min-w-0">
                    <span class="font-medium text-gray-900">{{ $customer->name ?: '—' }}</span>
                    @if($customer->phone)
                        <span class="text-sm text-gray-500 ml-2">{{ $customer->phone }}</span>
                    @endif
                </div>
                @if(auth()->user()?->hasPermission('customers.view'))
                <a href="{{ route('customers.show', $customer->id) }}" class="ml-3 inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium text-orange-600 hover:bg-orange-50">
                    View
                </a>
                @endif
            </li>
            @endforeach
        </ul>
        @else
        <p class="text-sm text-gray-500">No customers assigned. Assign this employee when creating or editing a customer.</p>
        @endif
    </div>

    @hasPermission('employees.manage')
    @if(isset($recentActivity) && $recentActivity->isNotEmpty())
    <div class="mt-6 bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Recent activity</h2>
        <ul class="space-y-2">
            @foreach($recentActivity as $log)
            <li class="flex items-start gap-3 text-sm">
                <span class="text-gray-500 whitespace-nowrap">{{ $log->created_at->format('M d, H:i') }}</span>
                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium
                    @if($log->action === 'shift_start') bg-green-100 text-green-800
                    @elseif($log->action === 'shift_end') bg-gray-100 text-gray-800
                    @elseif($log->action === 'clock_in') bg-blue-100 text-blue-800
                    @elseif($log->action === 'clock_out') bg-orange-100 text-orange-800
                    @else bg-gray-100 text-gray-800
                    @endif">{{ str_replace('_', ' ', $log->action) }}</span>
                <span class="text-gray-700">{{ $log->description ?? '—' }}</span>
                <span class="text-gray-400">· {{ $log->user->name ?? 'System' }}</span>
            </li>
            @endforeach
        </ul>
        <div class="mt-4 pt-3 border-t border-gray-100">
            <a href="{{ route('employees.activity-log', $employee->id) }}" class="text-sm font-medium text-orange-600 hover:text-orange-700">View full activity log →</a>
        </div>
    </div>
    @endif
    @hasPermission('employees.manage')
    {{-- Salary Disbursement Modal --}}
    <div id="salary-disburse-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden">
        <div class="relative top-20 mx-auto p-6 border w-full max-w-md shadow-xl rounded-2xl bg-white">
            <div class="flex items-center justify-between mb-4 border-b border-gray-100 pb-3">
                <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-hand-holding-usd text-orange-600"></i> Disburse Staff Salary
                </h3>
                <button type="button" onclick="closeSalaryModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <form action="{{ route('employees.disburse-salary', $employee->id) }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="return_to" value="{{ route('employees.show', $employee->id) }}">
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Disbursement Month <span class="text-red-500">*</span></label>
                    <input type="month" name="month_year" value="{{ now()->format('Y-m') }}" required
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-sm py-2 px-3">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Amount (BDT) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="1" name="amount" value="{{ $employee->basic_salary ?? 0 }}" required
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-sm py-2 px-3">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Payment Method <span class="text-red-500">*</span></label>
                    <select name="payment_method" id="salary_payment_method" required onchange="toggleSalaryBankSelect(this.value)"
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-sm py-2 px-3">
                        <option value="cash">Cash Account</option>
                        <option value="bank">Bank Account</option>
                        <option value="bkash">bKash</option>
                        <option value="nagad">Nagad</option>
                        <option value="rocket">Rocket</option>
                        <option value="petty_cash">Petty Cash</option>
                    </select>
                </div>

                <div id="salary-bank-field" class="hidden">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Select Bank <span class="text-red-500">*</span></label>
                    <select name="bank_id" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-sm py-2 px-3">
                        <option value="">Choose Bank Account</option>
                        @foreach($banks ?? [] as $bank)
                            <option value="{{ $bank->id }}">{{ $bank->name }} ({{ $bank->account_number }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Notes / Narration</label>
                    <textarea name="notes" rows="2" placeholder="Optional disbursement notes"
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-sm py-2 px-3 resize-none"></textarea>
                </div>

                <p class="text-xs text-gray-500 bg-orange-50 p-2.5 rounded-lg border border-orange-100">
                    <i class="fas fa-info-circle text-orange-600 mr-1"></i> A payment voucher will automatically be posted to Accounting (EXP_SAL001) deducting money from the chosen payment account.
                </p>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeSalaryModal()" class="px-4 py-2 rounded-xl border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-orange-600 text-sm font-semibold text-white shadow-sm hover:bg-orange-700">Confirm & Disburse</button>
                </div>
            </form>
        </div>
    </div>
    @endhasPermission
</div>

@hasPermission('employees.manage')
<script>
function openSalaryModal() {
    var modal = document.getElementById('salary-disburse-modal');
    if (modal) modal.classList.remove('hidden');
}
function closeSalaryModal() {
    var modal = document.getElementById('salary-disburse-modal');
    if (modal) modal.classList.add('hidden');
}
function toggleSalaryBankSelect(val) {
    var field = document.getElementById('salary-bank-field');
    if (!field) return;
    if (val === 'bank') {
        field.classList.remove('hidden');
        field.querySelector('select').setAttribute('required', 'required');
    } else {
        field.classList.add('hidden');
        field.querySelector('select').removeAttribute('required');
    }
}

@if(!empty($showCommissionSection))
document.getElementById('select-all-pending')?.addEventListener('change', function() {
    document.querySelectorAll('.commission-row-check').forEach(function(cb) { cb.checked = this.checked; }, this);
});
document.querySelectorAll('.commission-mark-paid-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var id = this.getAttribute('data-commission-id');
        var ref = this.getAttribute('data-ref') || '—';
        var amount = this.getAttribute('data-amount') || '0';
        openCommissionPayModal(id, ref, amount);
    });
});
function openCommissionPayModal(commissionId, ref, amount) {
    var modal = document.getElementById('commission-single-pay-modal');
    var form = document.getElementById('commission-single-pay-form');
    if (!modal || !form) return;
    form.action = '{{ route("commissions.mark-paid", ["commission" => "__ID__"]) }}'.replace('__ID__', commissionId);
    document.getElementById('commission-pay-modal-ref').textContent = ref;
    document.getElementById('commission-pay-modal-amount').textContent = Number(amount).toFixed(2);
    modal.classList.remove('hidden');
}
function closeCommissionPayModal() {
    var modal = document.getElementById('commission-single-pay-modal');
    if (modal) modal.classList.add('hidden');
}
@endif
</script>
@endhasPermission
@endsection
