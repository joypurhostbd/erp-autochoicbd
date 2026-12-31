@php
    $summary = $payload['status_summary'] ?? ['rows' => [], 'totals' => []];
    $rows = $summary['rows'] ?? [];
    $totals = $summary['totals'] ?? [];
    $footCell = 'px-3 py-2.5 text-[13px] font-bold tabular-nums text-emerald-900';
@endphp
@if(!empty($rows))
    <tr class="border-t-2 border-emerald-200 bg-gradient-to-r from-emerald-50 to-teal-50/60">
        <td class="{{ $footCell }} text-left">
            <span class="inline-flex items-center gap-1.5">
                <i class="fas fa-equals text-emerald-600 text-[10px]"></i> Total
            </span>
        </td>
        <td class="{{ $footCell }} text-right">{{ number_format($totals['count'] ?? 0) }}</td>
        <td class="{{ $footCell }} text-right">
            @include('reports.partials.todays-profit.amount', ['amount' => $totals['amount'] ?? 0, 'pinVerified' => $pinVerified, 'buttonClass' => 'text-emerald-700 hover:text-emerald-900'])
        </td>
        <td class="{{ $footCell }} text-right">
            @include('reports.partials.todays-profit.amount', [
                'display' => number_format($totals['percentage'] ?? 100, 1) . '%',
                'pinVerified' => $pinVerified,
                'mask' => '****',
            ])
        </td>
    </tr>
@endif
