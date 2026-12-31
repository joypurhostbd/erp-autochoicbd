<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <!-- Customer Information Card -->
        <div class="bg-white rounded-xl shadow-2xs border border-slate-200/90 p-6">
            <div class="flex items-center space-x-3 mb-5 pb-4 border-b border-slate-100">
                <div class="w-10 h-10 bg-slate-100 text-slate-700 rounded-xl flex items-center justify-center border border-slate-200 shadow-2xs">
                    <i class="fas fa-id-card text-sm"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Customer Profile &amp; Contact</h2>
                    <p class="text-2xs text-slate-500">Essential account details and billing parameters</p>
                </div>
            </div>
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-xs">
                <div>
                    <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider mb-1"><i class="fas fa-user mr-1 text-slate-400"></i> Full Name</dt>
                    <dd class="text-xs font-bold text-slate-900">{{ $customer->name }}</dd>
                </div>
                @if(!empty($customer->business_name))
                <div>
                    <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider mb-1"><i class="fas fa-building mr-1 text-slate-400"></i> Business / Organization</dt>
                    <dd class="text-xs font-semibold text-slate-900">{{ $customer->business_name }}</dd>
                </div>
                @endif
                @if($customer->customer_group)
                <div>
                    <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider mb-1"><i class="fas fa-users mr-1 text-slate-400"></i> Customer Group</dt>
                    <dd class="text-xs">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-semibold
                            @if($customer->customer_group === 'vip') bg-purple-50 text-purple-800 border border-purple-200
                            @elseif($customer->customer_group === 'wholesale') bg-blue-50 text-blue-800 border border-blue-200
                            @else bg-slate-100 text-slate-800 border border-slate-200
                            @endif">
                            {{ ucfirst($customer->customer_group) }}
                        </span>
                    </dd>
                </div>
                @endif
                @if($customer->assigned_employee_id && $customer->relationLoaded('assignedEmployee') && $customer->assignedEmployee)
                <div>
                    <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider mb-1"><i class="fas fa-user-tie mr-1 text-slate-400"></i> Account Officer</dt>
                    <dd class="text-xs text-slate-900 font-medium">
                        @if(auth()->user()?->hasPermission('employees.manage'))
                        <a href="{{ route('employees.show', $customer->assignedEmployee->id) }}" class="text-orange-600 hover:text-orange-800 font-semibold">{{ $customer->assignedEmployee->full_name }}</a>{{ $customer->assignedEmployee->position ? ' (' . $customer->assignedEmployee->position . ')' : '' }}
                        @else
                        {{ $customer->assignedEmployee->full_name }}{{ $customer->assignedEmployee->position ? ' (' . $customer->assignedEmployee->position . ')' : '' }}
                        @endif
                    </dd>
                </div>
                @endif
                <div>
                    <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider mb-1"><i class="fas fa-envelope mr-1 text-slate-400"></i> Email Address</dt>
                    <dd class="text-xs text-slate-900">
                        @if($customer->email)
                        <a href="mailto:{{ $customer->email }}" class="text-orange-600 hover:text-orange-800 font-medium">{{ $customer->email }}</a>
                        @else
                        <span class="text-slate-400 italic">Not specified</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider mb-1"><i class="fas fa-phone mr-1 text-slate-400"></i> Contact Phone</dt>
                    <dd class="text-xs text-slate-900 font-mono">
                        @if($customer->phone)
                        <a href="tel:{{ $customer->phone }}" class="text-orange-600 hover:text-orange-800 font-semibold">{{ $customer->phone }}</a>
                        @else
                        <span class="text-slate-400 italic">Not specified</span>
                        @endif
                    </dd>
                </div>
                @if($customer->tax_id)
                <div>
                    <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider mb-1"><i class="fas fa-id-card mr-1 text-slate-400"></i> Tax ID / BIN</dt>
                    <dd class="text-xs text-slate-900 font-mono font-semibold">{{ $customer->tax_id }}</dd>
                </div>
                @endif
                @if($customer->credit_limit > 0)
                <div>
                    <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider mb-1"><i class="fas fa-credit-card mr-1 text-slate-400"></i> Credit Limit</dt>
                    <dd class="text-xs text-slate-900 font-mono font-bold">{{ number_format($customer->credit_limit, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                </div>
                @endif
                @if($customer->payment_terms)
                <div>
                    <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider mb-1"><i class="fas fa-calendar-alt mr-1 text-slate-400"></i> Payment Terms</dt>
                    <dd class="text-xs text-slate-900 font-medium">{{ $customer->payment_terms }}</dd>
                </div>
                @endif
                <div>
                    <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider mb-1"><i class="fas fa-toggle-on mr-1 text-slate-400"></i> Account Status</dt>
                    <dd class="text-xs">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-semibold border
                            {{ $customer->is_active ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200' }}">
                            <i class="fas {{ $customer->is_active ? 'fa-check-circle' : 'fa-times-circle' }} mr-1 text-3xs"></i>
                            {{ $customer->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </dd>
                </div>
                @if($customer->address)
                <div class="sm:col-span-2">
                    <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider mb-1"><i class="fas fa-map-marker-alt mr-1 text-slate-400"></i> Billing / Delivery Address</dt>
                    <dd class="text-xs text-slate-800 bg-slate-50 border border-slate-200 rounded-xl p-3">
                        {{ $customer->address }}{{ $customer->city ? ', ' . $customer->city : '' }}{{ $customer->state ? ', ' . $customer->state : '' }} {{ $customer->zip_code ?? '' }}{{ $customer->country ? ', ' . $customer->country : '' }}
                    </dd>
                </div>
                @endif
                @if($customer->notes)
                <div class="sm:col-span-2">
                    <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider mb-1"><i class="fas fa-sticky-note mr-1 text-slate-400"></i> Customer Remarks</dt>
                    <dd class="text-xs text-slate-800 bg-slate-50 border border-slate-200 rounded-xl p-3">{{ $customer->notes }}</dd>
                </div>
                @endif
            </dl>
        </div>

        <!-- Ageing Analysis (Safe Key Access & Clean Flat Design) -->
        @php
            $currentVal = (float) ($ageing['current'] ?? 0);
            $days30Val = (float) ($ageing['days30'] ?? $ageing['30_days'] ?? 0);
            $days60Val = (float) ($ageing['days60'] ?? $ageing['60_days'] ?? 0);
            $days90Val = (float) ($ageing['days90'] ?? $ageing['90_days'] ?? 0);
            $over90Val = (float) ($ageing['over90'] ?? $ageing['over_90'] ?? 0);
            $ageingTotal = (float) ($ageing['total'] ?? ($currentVal + $days30Val + $days60Val + $days90Val + $over90Val));
        @endphp

        @if($ageingTotal > 0)
        <div class="bg-white rounded-xl shadow-2xs border border-slate-200/90 p-6">
            <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-amber-50 text-amber-700 rounded-xl flex items-center justify-center border border-amber-200 shadow-2xs">
                        <i class="fas fa-chart-bar text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Receivables Ageing Analysis</h2>
                        <p class="text-2xs text-slate-500">Categorization of unsettled receivables by delinquency duration</p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-2xs font-bold uppercase tracking-wider text-slate-500">Total Ageing Due:</span>
                    <span class="text-sm font-bold text-rose-600 font-mono block">{{ number_format($ageingTotal, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <div class="text-center p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                    <p class="text-3xs font-bold uppercase tracking-wider text-emerald-800 mb-0.5">0-30 Days</p>
                    <p class="text-base font-bold text-emerald-900 font-mono">{{ number_format($currentVal, 2) }}</p>
                    <p class="text-3xs text-emerald-700">Current</p>
                </div>
                <div class="text-center p-3 rounded-xl bg-amber-50 border border-amber-200">
                    <p class="text-3xs font-bold uppercase tracking-wider text-amber-800 mb-0.5">31-60 Days</p>
                    <p class="text-base font-bold text-amber-900 font-mono">{{ number_format($days30Val, 2) }}</p>
                    <p class="text-3xs text-amber-700">Follow-up</p>
                </div>
                <div class="text-center p-3 rounded-xl bg-orange-50 border border-orange-200">
                    <p class="text-3xs font-bold uppercase tracking-wider text-orange-800 mb-0.5">61-90 Days</p>
                    <p class="text-base font-bold text-orange-900 font-mono">{{ number_format($days60Val, 2) }}</p>
                    <p class="text-3xs text-orange-700">Past Due</p>
                </div>
                <div class="text-center p-3 rounded-xl bg-rose-50 border border-rose-200">
                    <p class="text-3xs font-bold uppercase tracking-wider text-rose-800 mb-0.5">91-120 Days</p>
                    <p class="text-base font-bold text-rose-900 font-mono">{{ number_format($days90Val, 2) }}</p>
                    <p class="text-3xs text-rose-700">Critical</p>
                </div>
                <div class="text-center p-3 rounded-xl bg-rose-100 border border-rose-300 col-span-2 sm:col-span-1">
                    <p class="text-3xs font-bold uppercase tracking-wider text-rose-900 mb-0.5">Over 120 Days</p>
                    <p class="text-base font-bold text-rose-950 font-mono">{{ number_format($over90Val, 2) }}</p>
                    <p class="text-3xs text-rose-800">Delinquent</p>
                </div>
            </div>
        </div>
        @endif

        <!-- Due Orders -->
        @if(isset($dueOrders) && $dueOrders->count() > 0)
        <div class="bg-white rounded-xl shadow-2xs border border-slate-200/90 p-6">
            <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100 flex-wrap gap-2">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-rose-50 text-rose-700 rounded-xl flex items-center justify-center border border-rose-200 shadow-2xs">
                        <i class="fas fa-exclamation-triangle text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Unsettled Due Orders</h2>
                        <p class="text-2xs text-slate-500">Completed sales invoices awaiting full settlement</p>
                    </div>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-2xs font-bold bg-rose-50 text-rose-800 border border-rose-200">
                    {{ $dueOrders->count() }} {{ $dueOrders->count() === 1 ? 'Order' : 'Orders' }} with Due
                </span>
            </div>
            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-2xs font-bold text-slate-600 uppercase tracking-wider">
                        <tr>
                            <th scope="col" class="py-3 pl-4 pr-2">
                                <input type="checkbox" id="selectAllDueOrders" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer">
                            </th>
                            <th scope="col" class="px-3 py-3">Order Number</th>
                            <th scope="col" class="px-3 py-3">Date</th>
                            <th scope="col" class="px-3 py-3">Salesperson</th>
                            <th scope="col" class="px-3 py-3 text-right">Invoice Total</th>
                            <th scope="col" class="px-3 py-3 text-right">Paid</th>
                            <th scope="col" class="px-3 py-3 text-right">Remaining Due</th>
                            <th scope="col" class="px-3 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white" id="dueOrdersTableBody">
                        @foreach($dueOrders as $order)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="whitespace-nowrap py-3 pl-4 pr-2">
                                <input type="checkbox" class="due-order-checkbox rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer" value="{{ $order->id }}" data-due="{{ $order->due_amount }}">
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 font-mono font-bold text-orange-600">
                                <a href="{{ route('sales-orders.show', $order->id) }}" class="hover:underline">{{ $order->order_number }}</a>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-600">{{ $order->order_date ? $order->order_date->format('M d, Y') : '—' }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-600">{{ $order->salesperson->name ?? $order->creator->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-800 text-right font-mono">{{ number_format($order->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-emerald-700 text-right font-mono font-semibold">{{ number_format($order->paid_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-rose-600 text-right font-mono font-bold">{{ number_format($order->due_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right">
                                <button type="button" onclick="openDuePaymentModal({{ $order->id }}, '{{ addslashes($order->order_number) }}', {{ $order->due_amount }}, {{ $order->total_amount }}, {{ $order->paid_amount }})" 
                                    class="inline-flex items-center px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 rounded-lg text-2xs font-semibold border border-emerald-200 transition-colors cursor-pointer">
                                    <i class="fas fa-hand-holding-dollar mr-1 text-3xs text-emerald-600"></i> Pay Now
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-3 border-t border-slate-100">
                <div class="text-xs text-slate-600">
                    Selected dues total: <span id="selectedDueTotal" class="font-bold text-rose-600 font-mono">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                </div>
                <div class="flex items-center space-x-2 justify-end">
                    <button type="button" id="clearDueSelectionBtn" class="hidden px-3 py-1.5 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition-colors">Clear Selection</button>
                    <button type="button" id="bulkDuePayBtn" onclick="openBulkDuePaymentModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed shadow-xs transition-colors cursor-pointer" disabled>
                        <i class="fas fa-layer-group mr-1.5 text-xs"></i> Settle Selected
                    </button>
                </div>
            </div>
        </div>
        @endif

        <!-- Recent Orders -->
        @if($customer->salesOrders->count() > 0)
        <div class="bg-white rounded-xl shadow-2xs border border-slate-200/90 p-6">
            <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-slate-100 text-slate-700 rounded-xl flex items-center justify-center border border-slate-200 shadow-2xs">
                        <i class="fas fa-shopping-cart text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Recent Sales Invoices</h2>
                        <p class="text-2xs text-slate-500">Latest transactions registered for {{ $customer->name }}</p>
                    </div>
                </div>
                <button type="button" onclick="switchTab('orders')" class="text-xs font-semibold text-orange-600 hover:text-orange-800 transition-colors">
                    View All Orders &rarr;
                </button>
            </div>
            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-2xs font-bold text-slate-600 uppercase tracking-wider">
                        <tr>
                            <th scope="col" class="px-3.5 py-3">Order Number</th>
                            <th scope="col" class="px-3 py-3">Date</th>
                            <th scope="col" class="px-3 py-3">Salesperson</th>
                            <th scope="col" class="px-3 py-3 text-right">Invoice Amount</th>
                            <th scope="col" class="px-3 py-3">Status</th>
                            <th scope="col" class="px-3 py-3">Payment</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @foreach($customer->salesOrders->take(10) as $order)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="whitespace-nowrap px-3.5 py-3 font-mono font-bold text-orange-600">
                                <a href="{{ route('sales-orders.show', $order->id) }}" class="hover:underline">{{ $order->order_number }}</a>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-600">{{ $order->order_date ? $order->order_date->format('M d, Y') : '—' }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-600">{{ $order->salesperson->name ?? $order->creator->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-900 text-right font-mono font-semibold">{{ number_format($order->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                            <td class="whitespace-nowrap px-3 py-3">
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
                            <td class="whitespace-nowrap px-3 py-3">
                                @php
                                    $effPayStatus = $order->effectivePaymentStatus();
                                    $payClass = match($effPayStatus) {
                                        'paid' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                        'partial' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'refunded', 'partially_refunded' => 'bg-orange-50 text-orange-800 border-orange-200',
                                        default => 'bg-rose-50 text-rose-800 border-rose-200',
                                    };
                                @endphp
                                <span class="inline-flex rounded-full px-2 py-0.5 text-2xs font-semibold border {{ $payClass }}">
                                    {{ $order->effectivePaymentStatusLabel() }}
                                </span>
                                @if($order->due_amount > 0)
                                    <div class="text-3xs text-rose-600 font-bold font-mono mt-0.5">Due: {{ number_format($order->due_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <!-- Sidebar -->
    <div class="lg:col-span-1 space-y-6">
        <!-- Wallet & Credit -->
        @include('customers.partials._wallet-card')

        <!-- Loyalty Summary -->
        @include('customers.partials._loyalty-card')
    </div>
</div>

<!-- Due Payment Modals & Scripts -->
@include('customers.partials._due-payment-scripts')
