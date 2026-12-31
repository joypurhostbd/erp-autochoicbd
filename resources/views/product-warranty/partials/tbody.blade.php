<tbody id="warranty-tbody" class="divide-y divide-slate-100">
    @forelse($warranties as $w)
    <tr class="hover:bg-slate-50/70 transition-colors group">
        <td class="px-6 py-4">
            <div class="font-semibold text-slate-900">{{ $w->product_name ?? $w->product?->name ?? '—' }}</div>
            @if($w->customer)
            <div class="text-xs text-slate-600 mt-1"><span class="text-slate-500">Customer's product:</span> <strong class="text-slate-700">{{ $w->customer->name }}</strong></div>
            @else
            <div class="text-xs text-slate-400 mt-1">No customer</div>
            @endif
            @if($w->serial_imei)<div class="text-xs text-slate-500 font-mono mt-0.5">{{ Str::limit($w->serial_imei, 32) }}</div>@endif
        </td>
        <td class="px-6 py-4">
            @if($w->customer)
            <a href="{{ route('customers.show', $w->customer) }}" class="font-medium text-orange-600 hover:text-orange-700 transition-colors">{{ $w->customer->name }}</a>
            @if($w->customer->phone)<div class="text-xs text-slate-500 mt-0.5">{{ $w->customer->phone }}</div>@endif
            @else
            <span class="text-slate-400">—</span>
            @endif
        </td>
        <td class="px-6 py-4 text-sm text-slate-600">{{ $w->end_date->format('M j, Y') }}</td>
        <td class="px-6 py-4">
            @if($w->status === 'returned')
                <span class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-semibold bg-slate-100 text-slate-700 ring-1 ring-slate-200/80">Returned</span>
            @elseif($w->status === 'active' && $w->end_date->isFuture())
                <span class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-semibold bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200/80">Active</span>
            @else
                <span class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-semibold bg-amber-100 text-amber-700 ring-1 ring-amber-200/80">Expired</span>
            @endif
        </td>
        @if($hasClaimStage)
        <td class="px-6 py-4">
            @if(isset($w->claim_stage) && isset($claimStageLabels[$w->claim_stage]))
                <span class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold bg-teal-100 text-teal-700 ring-1 ring-teal-200/80">{{ $claimStageLabels[$w->claim_stage] }}</span>
            @else
                <span class="text-xs text-slate-400">—</span>
            @endif
        </td>
        @endif
        <td class="px-6 py-4">
            <div class="flex items-center justify-end gap-2">
                <a href="{{ route('product-warranty.show', $w) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-200 transition-colors">
                    <i class="fas fa-eye text-slate-500"></i> View
                </a>
                @if($w->status === 'active' && $w->end_date->isFuture() && auth()->user()->hasPermission('warranty.manage'))
                    @if($hasClaimStage && (empty($w->claim_stage) || $w->claim_stage === \App\Modules\Product\Models\ProductWarranty::STAGE_WITH_CUSTOMER))
                    <a href="{{ route('product-warranty.show', $w) }}#start-claim" class="inline-flex items-center gap-1.5 rounded-lg bg-teal-100 px-3 py-2 text-xs font-medium text-teal-800 hover:bg-teal-200 transition-colors">
                        <i class="fas fa-truck text-teal-600"></i> Start claim
                    </a>
                    @endif
                    <a href="{{ route('product-warranty.return', $w) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-amber-100 px-3 py-2 text-xs font-medium text-amber-800 hover:bg-amber-200 transition-colors">
                        <i class="fas fa-undo text-amber-600"></i> Return to stock
                    </a>
                @endif
            </div>
        </td>
    </tr>
    @empty
    <tr>
        <td colspan="{{ $hasClaimStage ? 6 : 5 }}" class="px-6 py-20 text-center">
            <div class="flex flex-col items-center">
                <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-5">
                    <i class="fas fa-shield-alt text-4xl"></i>
                </div>
                <p class="text-base font-semibold text-slate-700">No warranties yet</p>
                <p class="mt-2 text-sm text-slate-500 max-w-sm">Warranties are registered automatically when you sell a product with warranty.</p>
            </div>
        </td>
    </tr>
    @endforelse
</tbody>
