<!-- Sales Orders Table (Modern Enterprise ERP Table Presentation) -->
<div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
    <!-- Table Header & Action Toolbar -->
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-3 bg-gradient-to-r from-slate-50/50 via-white to-slate-50/30">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 bg-slate-100 text-slate-700 rounded-xl flex items-center justify-center border border-slate-200 shadow-2xs shrink-0">
                <i class="fas fa-list text-xs"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold text-slate-900 tracking-tight">Orders Registry</h2>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        {{ number_format($salesOrders->total()) }} total
                    </span>
                </div>
                <p class="text-2xs text-slate-500 mt-0.5">
                    Showing <span class="font-bold text-slate-700 font-mono">{{ $salesOrders->firstItem() ?? 0 }} - {{ $salesOrders->lastItem() ?? 0 }}</span> of <span class="font-bold text-slate-700 font-mono">{{ number_format($salesOrders->total()) }}</span> orders
                    @if(request('search'))
                        • <span class="text-orange-600 font-semibold">Matched: "{{ request('search') }}"</span>
                    @endif
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            @php $currentParams = request()->all(); @endphp
            <a href="{{ route('sales-orders.preview', $currentParams) }}" target="_blank"
               class="inline-flex items-center px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-semibold border border-slate-200 shadow-2xs transition-colors cursor-pointer">
                <i class="fas fa-eye mr-1.5 text-3xs text-slate-500"></i>
                <span>Preview PDF</span>
            </a>
            <a href="{{ route('sales-orders.export', $currentParams) }}"
               class="inline-flex items-center px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold shadow-xs transition-colors cursor-pointer">
                <i class="fas fa-file-pdf mr-1.5 text-3xs text-slate-300"></i>
                <span>Export PDF</span>
            </a>
        </div>
    </div>

    <!-- Scrollable Table Wrapper -->
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
            <thead class="bg-slate-50/80 text-2xs font-bold text-slate-600 uppercase tracking-wider border-b border-slate-200/80">
                <tr>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Order Number</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Customer</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Salesperson</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Store / Warehouse</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Channel</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Date &amp; Time</th>
                    <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap">Total Invoice</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Status</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Settlement / Due</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Method</th>
                    <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-slate-100 text-slate-700">
                @forelse($salesOrders as $order)
                <tr class="hover:bg-orange-50/20 transition-colors">
                    <!-- Order Number -->
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <a href="{{ route('sales-orders.show', $order->id) }}" class="font-bold text-orange-600 hover:text-orange-700 transition-colors inline-flex items-center gap-1.5 font-mono text-xs group">
                            <span class="w-6 h-6 rounded-lg bg-orange-50 text-orange-600 border border-orange-100 flex items-center justify-center text-3xs group-hover:bg-orange-100 transition-colors shrink-0">
                                <i class="fas fa-file-invoice"></i>
                            </span>
                            <span class="group-hover:underline decoration-orange-300 underline-offset-2">{{ $order->order_number }}</span>
                        </a>
                    </td>

                    <!-- Customer -->
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        @if($order->customer)
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-3xs border border-slate-200 shrink-0">
                                    {{ mb_substr($order->customer->name, 0, 1, 'UTF-8') }}
                                </div>
                                <div>
                                    <span class="font-semibold text-slate-900 block leading-tight">{{ $order->customer->name }}</span>
                                    @if($order->customer->phone)
                                        <span class="text-3xs text-slate-400 font-mono block mt-0.5">
                                            <i class="fas fa-phone-alt text-4xs mr-0.5"></i>{{ $order->customer->phone }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-2xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                <i class="fas fa-user text-3xs text-slate-400"></i> Walk-in Customer
                            </span>
                        @endif
                    </td>

                    <!-- Salesperson -->
                    <td class="px-4 py-3.5 whitespace-nowrap text-slate-600">
                        <span class="inline-flex items-center gap-1.5">
                            <i class="fas fa-user-tie text-3xs text-slate-400"></i>
                            <span>{{ $order->salesperson->name ?? $order->creator->name ?? '—' }}</span>
                        </span>
                    </td>

                    <!-- Warehouse -->
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <span class="inline-flex items-center gap-1.5 font-medium text-slate-800">
                            <i class="fas fa-warehouse text-3xs text-slate-400"></i>
                            <span>{{ $order->warehouse->name ?? 'N/A' }}</span>
                        </span>
                    </td>

                    <!-- Channel -->
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        @php
                            $channelBadges = [
                                'pos' => 'bg-orange-50 text-orange-800 border-orange-200',
                                'online' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                                'wholesale' => 'bg-blue-50 text-blue-800 border-blue-200',
                                'retail' => 'bg-slate-100 text-slate-800 border-slate-200',
                            ];
                            $channelIcons = [
                                'pos' => 'fa-cash-register',
                                'online' => 'fa-globe',
                                'wholesale' => 'fa-boxes-stacked',
                                'retail' => 'fa-store',
                            ];
                            $cClass = $channelBadges[$order->order_type] ?? 'bg-slate-100 text-slate-800 border-slate-200';
                            $cIcon = $channelIcons[$order->order_type] ?? 'fa-tag';
                        @endphp
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-semibold border {{ $cClass }}">
                            <i class="fas {{ $cIcon }} mr-1 text-3xs"></i> {{ strtoupper($order->order_type) }}
                        </span>
                    </td>

                    <!-- Date & Time -->
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <div class="font-medium text-slate-900 leading-tight">{{ $order->order_date ? $order->order_date->format('M d, Y') : '—' }}</div>
                        <div class="text-3xs text-slate-400 font-mono mt-0.5">{{ optional($order->created_at)->format('h:i A') }}</div>
                    </td>

                    <!-- Total Amount -->
                    <td class="px-4 py-3.5 whitespace-nowrap text-right font-mono">
                        @if($pinVerified ?? false)
                            <div class="font-bold text-slate-900 text-xs sm:text-sm">
                                {{ number_format($order->total_amount, 2) }}
                                <span class="text-2xs font-sans text-slate-500 font-normal">{{ $storeCurrency ?? 'BDT' }}</span>
                            </div>
                            @if($order->hasRoundOff())
                                <div class="text-3xs text-slate-400 font-sans">
                                    Round off: {{ number_format($order->roundOffAmount(), 2) }}
                                </div>
                            @endif
                        @else
                            <div class="flex items-center justify-end gap-1.5 font-bold text-slate-900">
                                <span class="tracking-widest select-none text-slate-700">••••••</span>
                                <button type="button" onclick="showPinModal()" class="text-amber-600 hover:text-amber-700 p-1 rounded hover:bg-amber-50 transition-colors" title="Enter PIN to unlock amount">
                                    <i class="fas fa-lock text-2xs"></i>
                                </button>
                            </div>
                        @endif
                    </td>

                    <!-- Order Status -->
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        @php
                            $statusClasses = [
                                'completed' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                'pending' => 'bg-amber-50 text-amber-800 border-amber-200',
                                'draft' => 'bg-slate-100 text-slate-700 border-slate-200',
                                'confirmed' => 'bg-blue-50 text-blue-800 border-blue-200',
                                'processing' => 'bg-purple-50 text-purple-800 border-purple-200',
                                'cancelled' => 'bg-rose-50 text-rose-800 border-rose-200',
                                'voided' => 'bg-rose-50 text-rose-800 border-rose-200',
                                'suspended' => 'bg-slate-100 text-slate-800 border-slate-200',
                            ];
                            $statusDotClasses = [
                                'completed' => 'bg-emerald-500',
                                'pending' => 'bg-amber-500',
                                'draft' => 'bg-slate-400',
                                'confirmed' => 'bg-blue-500',
                                'processing' => 'bg-purple-500',
                                'cancelled' => 'bg-rose-500',
                                'voided' => 'bg-rose-500',
                                'suspended' => 'bg-slate-500',
                            ];
                            $statusBadge = $statusClasses[$order->status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                            $dotColor = $statusDotClasses[$order->status] ?? 'bg-slate-400';
                        @endphp
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-2xs font-semibold border {{ $statusBadge }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $dotColor }}"></span>
                            <span>{{ ucfirst($order->status) }}</span>
                        </span>
                    </td>

                    <!-- Payment Status & Due -->
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        @php
                            $payClasses = [
                                'paid' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                'partial' => 'bg-amber-50 text-amber-800 border-amber-200',
                                'pending' => 'bg-rose-50 text-rose-800 border-rose-200',
                            ];
                            $pBadge = $payClasses[$order->payment_status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                        @endphp
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-semibold border {{ $pBadge }}">
                            {{ ucfirst($order->payment_status) }}
                        </span>
                        @if(!in_array($order->status, ['voided', 'cancelled', 'refunded']) && $order->due_amount > 0)
                            <div class="mt-1 text-2xs font-bold text-rose-600 font-mono flex items-center gap-1">
                                <i class="fas fa-exclamation-circle text-4xs"></i>
                                <span>Due: {{ number_format($order->due_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                            </div>
                        @endif
                    </td>

                    <!-- Payment Method -->
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        @if($order->payment_method)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-2xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                {{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}
                            </span>
                        @else
                            <span class="text-slate-400 text-2xs italic">—</span>
                        @endif
                    </td>

                    <!-- Actions -->
                    <td class="px-4 py-3.5 whitespace-nowrap text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            <a href="{{ route('sales-orders.show', $order->id) }}" 
                               class="inline-flex items-center px-2.5 py-1 bg-white hover:bg-slate-50 text-slate-700 rounded-lg text-2xs font-semibold border border-slate-200 shadow-2xs transition-colors cursor-pointer"
                               title="View Order Details">
                                <i class="fas fa-eye mr-1 text-3xs text-slate-500"></i>
                                <span>View</span>
                            </a>
                            
                            @if(in_array($order->status, ['draft', 'pending']))
                            <a href="{{ route('sales-orders.edit', $order->id) }}" 
                               class="inline-flex items-center px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 rounded-lg text-2xs font-semibold border border-amber-200 transition-colors cursor-pointer"
                               title="Edit Order">
                                <i class="fas fa-pen mr-1 text-3xs text-amber-600"></i>
                                <span>Edit</span>
                            </a>
                            @endif

                            @if($order->due_amount > 0 && $order->status === 'completed')
                                <button type="button" onclick="openPaymentModal({{ $order->id }}, '{{ addslashes($order->order_number) }}', {{ $order->due_amount }}, {{ $order->total_amount }}, {{ $order->paid_amount }}, {{ $order->customer_id ?? 'null' }})" 
                                    class="inline-flex items-center px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-2xs font-bold shadow-xs transition-colors cursor-pointer"
                                    title="Collect Due Payment">
                                    <i class="fas fa-hand-holding-dollar mr-1 text-3xs"></i>
                                    <span>Pay Due</span>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11" class="px-6 py-14 text-center text-slate-500">
                        <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                            <div class="w-14 h-14 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center mb-3.5 border border-slate-200 shadow-2xs">
                                <i class="fas fa-cart-arrow-down text-xl"></i>
                            </div>
                            <h3 class="text-sm font-bold text-slate-900 mb-1">No Sales Orders Found</h3>
                            <p class="text-xs text-slate-500 mb-4 leading-relaxed">No order records matched your current search criteria or active filters.</p>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('sales-orders.index') }}" class="px-3.5 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 rounded-xl border border-slate-200 shadow-2xs transition-colors">
                                    Reset Filters
                                </a>
                                <a href="{{ route('sales-orders.create') }}" class="px-4 py-1.5 text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 rounded-xl shadow-xs transition-colors">
                                    <i class="fas fa-plus mr-1"></i> Create Order
                                </a>
                            </div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination Footer -->
    @if($salesOrders->hasPages())
    <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/60 flex items-center justify-between flex-wrap gap-3 text-xs text-slate-600">
        <div>
            Showing <span class="font-bold text-slate-900 font-mono">{{ $salesOrders->firstItem() }}</span> to <span class="font-bold text-slate-900 font-mono">{{ $salesOrders->lastItem() }}</span> of <span class="font-bold text-slate-900 font-mono">{{ number_format($salesOrders->total()) }}</span> records
        </div>
        <div>
            {{ $salesOrders->appends(request()->query())->links() }}
        </div>
    </div>
    @endif
</div>
