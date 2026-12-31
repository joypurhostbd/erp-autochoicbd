<div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div class="flex items-center space-x-3">
        <div class="w-10 h-10 bg-orange-600 rounded-xl flex items-center justify-center shadow-xs text-white">
            <i class="fas fa-list-check text-sm"></i>
        </div>
        <div>
            <h2 class="text-base font-bold text-gray-900">Stock Adjustments Registry</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                <span class="font-bold text-gray-800">{{ number_format($adjustments->total()) }}</span> total transaction(s) recorded
                @if($adjustments->currentPage() > 1 || $adjustments->lastPage() > 1)
                    · Page {{ $adjustments->currentPage() }} of {{ $adjustments->lastPage() }}
                @endif
            </p>
        </div>
    </div>
</div>

<div class="adjustments-table-scroll-wrapper">
    <div id="adjustments-table-top-scroll" class="overflow-x-auto overflow-y-hidden border-b border-gray-100" style="height: 12px; scrollbar-width: thin;">
        <div id="adjustments-table-top-spacer" style="height: 1px; min-width: 0;"></div>
    </div>
    <div id="adjustments-table-body-scroll" class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50 text-2xs font-bold text-gray-600 uppercase tracking-wider">
                <tr>
                    <th scope="col" class="py-3.5 pl-6 pr-3 text-left">
                        <div class="flex items-center gap-1.5"><i class="fas fa-calendar-alt text-gray-400"></i> Date &amp; Time</div>
                    </th>
                    <th scope="col" class="px-4 py-3.5 text-left">
                        <div class="flex items-center gap-1.5"><i class="fas fa-hashtag text-gray-400"></i> Reference #</div>
                    </th>
                    <th scope="col" class="px-4 py-3.5 text-left">
                        <div class="flex items-center gap-1.5"><i class="fas fa-box text-gray-400"></i> Items / Products</div>
                    </th>
                    <th scope="col" class="px-4 py-3.5 text-left">
                        <div class="flex items-center gap-1.5"><i class="fas fa-warehouse text-gray-400"></i> Warehouse</div>
                    </th>
                    <th scope="col" class="px-4 py-3.5 text-right">
                        <div class="flex items-center justify-end gap-1.5"><i class="fas fa-sort-amount-up text-gray-400"></i> Quantity Change</div>
                    </th>
                    <th scope="col" class="px-4 py-3.5 text-right">
                        <div class="flex items-center justify-end gap-1.5"><i class="fas fa-coins text-gray-400"></i> Net Value</div>
                    </th>
                    <th scope="col" class="px-4 py-3.5 text-left">
                        <div class="flex items-center gap-1.5"><i class="fas fa-comment-alt text-gray-400"></i> Notes &amp; Reason</div>
                    </th>
                    <th scope="col" class="py-3.5 pr-6 pl-4 text-right">
                        <div class="flex items-center justify-end gap-1.5"><i class="fas fa-ellipsis-vertical text-gray-400"></i> Actions</div>
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-100 text-xs sm:text-sm">
                @forelse($adjustments as $adjustment)
                @php
                    $referenceNo = null;
                    $note = null;
                    if ($adjustment->notes) {
                        $lines = explode("\n", $adjustment->notes);
                        foreach ($lines as $line) {
                            if (str_starts_with($line, 'Reference: ')) {
                                $referenceNo = trim(str_replace('Reference: ', '', $line));
                            } elseif (!str_starts_with($line, 'Reference: ') && !str_starts_with($line, 'Attachments: ')) {
                                $note = $line;
                            }
                        }
                    }

                    if ($referenceNo) {
                        $relatedAdjustments = \App\Modules\Inventory\Models\StockLedger::where('transaction_type', \App\Modules\Inventory\Models\StockLedger::TYPE_ADJUSTMENT)
                            ->where('notes', 'like', "%Reference: {$referenceNo}%")
                            ->with(['product', 'warehouse'])
                            ->get();
                    } else {
                        $relatedAdjustments = \App\Modules\Inventory\Models\StockLedger::where('transaction_type', \App\Modules\Inventory\Models\StockLedger::TYPE_ADJUSTMENT)
                            ->where('transaction_date', $adjustment->transaction_date)
                            ->where('notes', $adjustment->notes)
                            ->with(['product', 'warehouse'])
                            ->get();
                    }

                    $isReversal = $adjustment->notes && str_contains($adjustment->notes, 'Reversal of adjustment #');
                    $borderColor = $isReversal ? 'border-l-4 border-gray-400' : 'border-l-4 border-orange-500';
                    $rowBg = $isReversal ? 'bg-gray-50 text-gray-500' : '';
                    $rowTotalQuantity = $relatedAdjustments->sum('quantity');
                    $rowTotalValue = $relatedAdjustments->sum('total_cost');
                    $productCount = $relatedAdjustments->count();
                @endphp
                <tr class="{{ $borderColor }} {{ $rowBg }} hover:bg-gray-50 transition-colors">
                    {{-- Date --}}
                    <td class="py-3.5 pl-6 pr-3 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold {{ $isReversal ? 'text-gray-500 line-through' : 'text-gray-900' }}">
                                {{ $adjustment->transaction_date->format('Y-m-d') }}
                            </span>
                            <span class="text-2xs text-gray-400 font-mono">
                                {{ $adjustment->transaction_date->format('H:i') }}
                            </span>
                        </div>
                        @if($isReversal)
                            <div class="mt-1">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-gray-200 text-gray-700">
                                    <i class="fas fa-rotate-left mr-1"></i> Reversal
                                </span>
                            </div>
                        @endif
                    </td>

                    {{-- Reference --}}
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        @if($referenceNo)
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-gray-100 text-gray-800 font-mono font-bold text-xs border border-gray-200">
                                {{ $referenceNo }}
                            </span>
                        @else
                            <span class="text-gray-400 font-mono">—</span>
                        @endif
                    </td>

                    {{-- Products --}}
                    <td class="px-4 py-3.5">
                        <div class="font-bold text-gray-900 flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-orange-100 text-orange-700 text-2xs flex items-center justify-center font-black">
                                {{ $productCount }}
                            </span>
                            <span>{{ $productCount }} product(s)</span>
                        </div>
                        <div class="text-2xs text-gray-500 mt-1 max-w-xs truncate font-medium">
                            @foreach($relatedAdjustments->take(2) as $adj)
                                {{ $adj->product->name ?? 'N/A' }}{{ !$loop->last ? ', ' : '' }}
                            @endforeach
                            @if($productCount > 2)
                                <span class="text-orange-600 font-bold">+{{ $productCount - 2 }} more</span>
                            @endif
                        </div>
                    </td>

                    {{-- Warehouse --}}
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <div class="flex items-center text-xs font-semibold text-gray-800">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-gray-100 border border-gray-200">
                                <i class="fas fa-warehouse text-gray-400 mr-1.5 text-2xs"></i>
                                {{ $adjustment->warehouse->name ?? 'Default' }}
                            </span>
                        </div>
                    </td>

                    {{-- Quantity Change --}}
                    <td class="px-4 py-3.5 whitespace-nowrap text-right">
                        @if($isReversal)
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-gray-200 text-gray-700">
                                <i class="fas fa-rotate-left mr-1 text-2xs"></i>{{ $rowTotalQuantity > 0 ? '+' : '' }}{{ number_format($rowTotalQuantity, 2) }}
                            </span>
                        @elseif($rowTotalQuantity > 0)
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <i class="fas fa-arrow-trend-up mr-1 text-2xs"></i>+{{ number_format($rowTotalQuantity, 2) }}
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                <i class="fas fa-arrow-trend-down mr-1 text-2xs"></i>{{ number_format($rowTotalQuantity, 2) }}
                            </span>
                        @endif
                    </td>

                    {{-- Total Value --}}
                    <td class="px-4 py-3.5 whitespace-nowrap text-right">
                        <div class="font-black text-xs text-gray-900 font-mono">
                            {{ number_format($rowTotalValue, 2) }} <span class="text-3xs text-gray-500 font-sans">{{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                    </td>

                    {{-- Note --}}
                    <td class="px-4 py-3.5">
                        <div class="text-xs text-gray-600 max-w-xs truncate" title="{{ $note ?? 'No notes' }}">
                            {{ $note ?: '—' }}
                        </div>
                    </td>

                    {{-- Actions --}}
                    <td class="py-3.5 pr-6 pl-4 whitespace-nowrap text-right font-medium">
                        <div class="flex items-center justify-end gap-1.5">
                            <a href="{{ route('adjustments.show', $adjustment->id) }}"
                               class="p-2 rounded-lg bg-gray-50 hover:bg-orange-50 text-gray-600 hover:text-orange-600 border border-gray-200 hover:border-orange-200 transition shadow-2xs"
                               title="View Adjustment Details">
                                <i class="fas fa-eye text-xs"></i>
                            </a>
                            @if(!$isReversal)
                            <a href="{{ route('adjustments.edit', $adjustment->id) }}"
                               class="p-2 rounded-lg bg-gray-50 hover:bg-blue-50 text-gray-600 hover:text-blue-600 border border-gray-200 hover:border-blue-200 transition shadow-2xs"
                               title="Edit Adjustment">
                                <i class="fas fa-edit text-xs"></i>
                            </a>
                            <button type="button"
                                    onclick="showDeleteConfirm({{ $adjustment->id }}, {{ json_encode($productCount . ' product(s)') }}, {{ json_encode($adjustment->warehouse->name ?? 'N/A') }}, {{ $rowTotalQuantity }})"
                                    class="p-2 rounded-lg bg-gray-50 hover:bg-rose-50 text-gray-600 hover:text-rose-600 border border-gray-200 hover:border-rose-200 transition shadow-2xs"
                                    title="Delete / Reverse Adjustment">
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                            @else
                            <span class="text-gray-400 text-2xs font-semibold px-2 py-1 bg-gray-100 rounded-md">Locked</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                        <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                            <div class="w-16 h-16 rounded-2xl bg-orange-50 border border-orange-100 flex items-center justify-center text-orange-500 mb-4 shadow-xs">
                                <i class="fas fa-boxes-packing text-2xl"></i>
                            </div>
                            <h3 class="text-base font-bold text-gray-900 mb-1">No Stock Adjustments Found</h3>
                            <p class="text-xs text-gray-500 mb-5">There are no stock adjustment entries matching your selected filters.</p>
                            <a href="{{ route('adjustments.create') }}" class="inline-flex items-center px-4 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-xs transition">
                                <i class="fas fa-plus mr-2"></i>Create New Adjustment
                            </a>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
