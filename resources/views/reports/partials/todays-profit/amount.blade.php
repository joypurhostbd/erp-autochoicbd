@php
    $display = $display ?? number_format((float) ($amount ?? 0), 2) . ' ' . ($storeCurrency ?? 'BDT');
    $mask = $mask ?? '******';
@endphp
@if($pinVerified ?? false)
    <span class="pin-protected-amount" data-unlocked-value="{{ $display }}" data-mask-text="{{ $mask }}">{{ $display }}</span>
@else
    <span class="financial-mask blur-sm select-none" data-value="{{ $display }}" data-mask-text="{{ $mask }}">{{ $mask }}</span>
    <button type="button" onclick="showPinModal()" class="ml-1 {{ $buttonClass ?? 'text-gray-500 hover:text-gray-700' }} text-xs" title="Enter manager PIN to view">
        <i class="fas fa-lock"></i>
    </button>
@endif
