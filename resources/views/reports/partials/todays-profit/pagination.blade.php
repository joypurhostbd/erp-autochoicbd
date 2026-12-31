@php
    $pag = $pagination ?? [];
    $current = (int) ($pag['current_page'] ?? 1);
    $last = (int) ($pag['last_page'] ?? 1);
    $total = (int) ($pag['total'] ?? 0);
    $target = $target ?? 'products';
@endphp
@if($last <= 1)
    <span class="text-gray-500">{{ number_format($total) }} record(s)</span>
@else
    <span class="text-gray-500">Page {{ $current }} of {{ $last }} · {{ number_format($total) }} record(s)</span>
    <div class="flex gap-2">
        <button type="button"
            class="tp-page-btn px-3 py-1.5 rounded border text-sm {{ $current > 1 ? 'hover:bg-gray-50' : 'opacity-40 cursor-not-allowed' }}"
            data-target="{{ $target }}" data-page="{{ max($current - 1, 1) }}" {{ $current > 1 ? '' : 'disabled' }}>
            Previous
        </button>
        <button type="button"
            class="tp-page-btn px-3 py-1.5 rounded border text-sm {{ $current < $last ? 'hover:bg-gray-50' : 'opacity-40 cursor-not-allowed' }}"
            data-target="{{ $target }}" data-page="{{ min($current + 1, $last) }}" {{ $current < $last ? '' : 'disabled' }}>
            Next
        </button>
    </div>
@endif
