@php
    $rows = $payload['rows'] ?? [];
    $statusClasses = [
        'paid' => 'bg-green-100 text-green-800',
        'partial' => 'bg-yellow-100 text-yellow-800',
        'pending' => 'bg-red-100 text-red-800',
    ];
@endphp
@forelse($rows as $row)
    @php $statusKey = $row['payment_status'] ?? 'pending'; @endphp
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 text-sm">
            <a href="{{ $row['show_url'] }}" class="font-mono font-medium text-orange-600 hover:text-orange-700">{{ $row['order_number'] }}</a>
        </td>
        <td class="px-4 py-3 text-sm text-gray-900">{{ $row['customer_name'] }}</td>
        <td class="px-4 py-3 text-sm text-gray-600">{{ $row['order_date'] }}</td>
        <td class="px-4 py-3 text-sm text-right tabular-nums font-medium">
            @include('reports.partials.todays-profit.amount', ['amount' => $row['total_amount'] ?? 0, 'pinVerified' => $pinVerified])
        </td>
        <td class="px-4 py-3 text-sm text-right tabular-nums text-blue-600 font-medium">
            @include('reports.partials.todays-profit.amount', ['amount' => $row['cost_amount'] ?? 0, 'pinVerified' => $pinVerified, 'buttonClass' => 'text-blue-500 hover:text-blue-700'])
        </td>
        <td class="px-4 py-3 text-sm text-right tabular-nums font-semibold {{ ($row['profit'] ?? 0) >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
            @include('reports.partials.todays-profit.amount', ['amount' => $row['profit'] ?? 0, 'pinVerified' => $pinVerified, 'buttonClass' => 'text-emerald-500 hover:text-emerald-700'])
        </td>
        <td class="px-4 py-3 text-sm text-right tabular-nums text-green-600">
            @include('reports.partials.todays-profit.amount', ['amount' => $row['paid_amount'] ?? 0, 'pinVerified' => $pinVerified, 'buttonClass' => 'text-green-500 hover:text-green-700'])
        </td>
        <td class="px-4 py-3 text-sm text-right tabular-nums text-red-600">
            @include('reports.partials.todays-profit.amount', ['amount' => $row['due_amount'] ?? 0, 'pinVerified' => $pinVerified, 'buttonClass' => 'text-red-500 hover:text-red-700'])
        </td>
        <td class="px-4 py-3 text-sm">
            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold {{ $statusClasses[$statusKey] ?? 'bg-gray-100 text-gray-800' }}">
                {{ $row['payment_status_label'] ?? ucfirst($statusKey) }}
            </span>
        </td>
    </tr>
@empty
    <tr><td colspan="9" class="px-4 py-12 text-center text-gray-500">No invoices for selected period.</td></tr>
@endforelse
