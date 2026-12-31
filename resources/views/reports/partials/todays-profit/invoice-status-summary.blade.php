@php
    $summary = $payload['status_summary'] ?? ['rows' => [], 'totals' => []];
    $rows = $summary['rows'] ?? [];
    $totals = $summary['totals'] ?? [];
    $dots = ['paid' => 'bg-emerald-500', 'partial' => 'bg-amber-500', 'pending' => 'bg-red-500'];
    $bodyCell = 'px-3 py-2 text-[13px] tabular-nums';
    $footCell = 'px-3 py-2.5 text-[13px] font-bold tabular-nums text-emerald-900';
@endphp
@if(empty($rows))
    <tr><td colspan="4" class="px-3 py-5 text-center text-xs text-gray-400">No invoice data for the current filters.</td></tr>
@else
    @foreach($rows as $row)
        @php $dot = $dots[$row['status_key'] ?? ''] ?? 'bg-gray-400'; @endphp
        <tr class="transition-colors hover:bg-slate-50/80">
            <td class="{{ $bodyCell }} text-left">
                <span class="inline-flex items-center gap-2 font-medium text-gray-800">
                    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $dot }}"></span>
                    {{ $row['status'] }}
                </span>
            </td>
            <td class="{{ $bodyCell }} text-right font-medium text-gray-700">{{ number_format($row['count'] ?? 0) }}</td>
            <td class="{{ $bodyCell }} text-right font-medium text-gray-900">
                @include('reports.partials.todays-profit.amount', ['amount' => $row['amount'] ?? 0, 'pinVerified' => $pinVerified])
            </td>
            <td class="{{ $bodyCell }} text-right font-medium text-gray-700">
                @include('reports.partials.todays-profit.amount', [
                    'display' => number_format($row['percentage'] ?? 0, 1) . '%',
                    'pinVerified' => $pinVerified,
                    'mask' => '****',
                ])
            </td>
        </tr>
    @endforeach
@endif

@if(!empty($rows))
    {{-- footer rendered separately into tfoot --}}
@endif
