@php $rows = $payload['rows'] ?? []; @endphp
@forelse($rows as $row)
    <tr class="hover:bg-emerald-50/40">
        <td class="px-4 py-3 text-sm">
            <div class="font-medium text-gray-900">{{ $row['product_name'] }}</div>
            @if(!empty($row['sku']))
                <div class="text-xs text-gray-500">{{ $row['sku'] }}</div>
            @endif
        </td>
        <td class="px-4 py-3 text-sm">
            <span class="inline-flex items-center px-2 py-0.5 rounded font-mono text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                {{ $row['batch_number'] ?? '—' }}
            </span>
        </td>
        <td class="px-4 py-3 text-sm text-right tabular-nums">{{ number_format($row['sold_qty'] ?? 0, 2) }}</td>
        <td class="px-4 py-3 text-sm text-right tabular-nums font-medium">
            @include('reports.partials.todays-profit.amount', ['amount' => $row['sales_amount'] ?? 0, 'pinVerified' => $pinVerified])
        </td>
        <td class="px-4 py-3 text-sm text-right tabular-nums text-blue-600 font-medium">
            @include('reports.partials.todays-profit.amount', ['amount' => $row['cost_amount'] ?? 0, 'pinVerified' => $pinVerified, 'buttonClass' => 'text-blue-500 hover:text-blue-700'])
        </td>
        <td class="px-4 py-3 text-sm text-right tabular-nums font-semibold {{ ($row['profit'] ?? 0) >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
            @include('reports.partials.todays-profit.amount', ['amount' => $row['profit'] ?? 0, 'pinVerified' => $pinVerified, 'buttonClass' => 'text-emerald-500 hover:text-emerald-700'])
        </td>
    </tr>
@empty
    <tr><td colspan="6" class="px-4 py-12 text-center text-gray-500">No products sold for selected period.</td></tr>
@endforelse
