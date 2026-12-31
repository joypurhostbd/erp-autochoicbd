@php $totals = $payload['totals'] ?? []; @endphp
@if(!empty($totals) && ($payload['pagination']['total'] ?? 0) > 0)
    <tr class="bg-gray-50/80 font-semibold border-t border-gray-200">
        <td class="px-4 py-3 text-sm" colspan="2">Totals</td>
        <td class="px-4 py-3 text-sm text-right tabular-nums">{{ number_format($totals['sold_qty'] ?? 0, 2) }}</td>
        <td class="px-4 py-3 text-sm text-right tabular-nums font-medium">
            @include('reports.partials.todays-profit.amount', ['amount' => $totals['sales_amount'] ?? 0, 'pinVerified' => $pinVerified])
        </td>
        <td class="px-4 py-3 text-sm text-right tabular-nums text-blue-600 font-medium">
            @include('reports.partials.todays-profit.amount', ['amount' => $totals['cost_amount'] ?? 0, 'pinVerified' => $pinVerified, 'buttonClass' => 'text-blue-500 hover:text-blue-700'])
        </td>
        <td class="px-4 py-3 text-sm text-right tabular-nums text-emerald-700 font-semibold">
            @include('reports.partials.todays-profit.amount', ['amount' => $totals['profit'] ?? 0, 'pinVerified' => $pinVerified, 'buttonClass' => 'text-emerald-500 hover:text-emerald-700'])
        </td>
    </tr>
@endif
