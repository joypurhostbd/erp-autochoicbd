@if($pinVerified ?? false)
    <span class="pin-protected-amount {{ $class ?? '' }}" data-mask-text="{{ $mask ?? '******' }}">{{ $display }}</span>
@else
    <span class="blur-sm select-none {{ $class ?? '' }}">{{ $mask ?? '******' }}</span>
    <button type="button" onclick="showPinModal()" class="ml-1 {{ $buttonClass ?? 'text-gray-500 hover:text-gray-700' }} text-xs" title="Enter manager PIN to view">
        <i class="fas fa-lock"></i>
    </button>
@endif
