@extends('layouts.app')

@section('title', 'Adjustment Details')

@php
    $hideLayoutAlerts = true; // Hide layout alerts since we have custom ones
    use Illuminate\Support\Facades\Storage;
@endphp

@section('content')
<div class="max-w-6xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 flex items-center">
                <i class="fas fa-eye mr-3 text-orange-600"></i>
                Adjustment Details
            </h1>
            <p class="text-sm text-gray-500 mt-1">View stock adjustment information</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('adjustments.print', $adjustment->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                <i class="fas fa-print mr-2"></i> Print
            </a>
            <a href="{{ route('adjustments.export', $adjustment->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                <i class="fas fa-download mr-2"></i> Export
            </a>
            <button onclick="showPreview()" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                <i class="fas fa-eye mr-2"></i> Preview
            </button>
            <a href="{{ route('adjustments.edit', $adjustment->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <a href="{{ route('adjustments.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <p class="font-semibold text-green-900">{{ session('success') }}</p>
                </div>
            </div>
            <button onclick="document.getElementById('alert-success').classList.add('hidden')" class="ml-4 text-green-600 hover:text-green-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Adjustment Information -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
        <div class="flex items-center space-x-3 mb-6">
            <div class="w-10 h-10 bg-gradient-to-r from-orange-500 to-orange-600 rounded-lg flex items-center justify-center">
                <i class="fas fa-info-circle text-white"></i>
            </div>
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Adjustment Information</h2>
                <p class="text-sm text-gray-500">Stock adjustment details</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Date & Time</label>
                <div class="text-lg font-semibold text-gray-900">{{ $adjustment->transaction_date->format('Y-m-d H:i') }}</div>
            </div>

            @if($referenceNo)
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Reference No</label>
                <div class="text-lg font-semibold text-gray-900">{{ $referenceNo }}</div>
            </div>
            @endif

            @if(!empty($reason))
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Adjustment Reason</label>
                <div class="text-sm font-semibold text-orange-700 bg-orange-50 px-3 py-1.5 rounded-lg inline-block">{{ $reason }}</div>
            </div>
            @endif

            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Warehouse</label>
                <div class="text-lg font-semibold text-gray-900">{{ $adjustment->warehouse->name ?? 'N/A' }}</div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Created By</label>
                <div class="text-sm font-semibold text-gray-900">
                    @if($adjustment->creator)
                        {{ $adjustment->creator->name }}
                    @elseif($adjustment->created_by)
                        User ID: {{ $adjustment->created_by }}
                    @else
                        System
                    @endif
                </div>
                @if($adjustment->creator && $adjustment->creator->email)
                    <div class="text-xs text-gray-500 mt-1">{{ $adjustment->creator->email }}</div>
                @endif
                <div class="text-xs text-gray-500 mt-1">{{ $adjustment->created_at->format('Y-m-d H:i:s') }}</div>
            </div>

            @if(!empty($attachments))
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-500 mb-2">Attachments</label>
                <div class="flex flex-wrap gap-3">
                    @foreach($attachments as $attachment)
                        @php
                            $attachment = trim($attachment);
                            $fileName = basename($attachment);
                            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                            $isImage = in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                            // Use tenant-aware storage URL
                            $fileUrl = tenant_storage_url($attachment);
                            $fileExists = app(\App\Ship\Storage\Contracts\TenantStorageInterface::class)->exists($attachment) || Storage::disk('public')->exists($attachment);
                        @endphp
                        @if($fileExists)
                        <div class="border border-gray-200 rounded-lg p-3 hover:shadow-md transition-shadow">
                            @if($isImage)
                                <a href="{{ $fileUrl }}" target="_blank" class="block">
                                    <img src="{{ $fileUrl }}" alt="{{ $fileName }}" class="h-20 w-20 object-cover rounded mb-2" onerror="this.parentElement.parentElement.querySelector('.file-icon').classList.remove('hidden'); this.style.display='none';">
                                    <div class="file-icon hidden h-20 w-20 flex items-center justify-center bg-gray-100 rounded mb-2">
                                        <i class="fas fa-file text-3xl text-gray-400"></i>
                                    </div>
                                </a>
                            @else
                                <div class="h-20 w-20 flex items-center justify-center bg-gray-100 rounded mb-2">
                                    <i class="fas fa-file text-3xl text-gray-400"></i>
                                </div>
                            @endif
                            <a href="{{ $fileUrl }}" target="_blank" class="text-xs text-gray-600 hover:text-orange-600 truncate block max-w-[100px]" title="{{ $fileName }}">
                                {{ $fileName }}
                            </a>
                        </div>
                        @endif
                    @endforeach
                </div>
            </div>
            @endif

            @if($note)
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-500 mb-1">Note</label>
                <div class="text-sm text-gray-900 bg-gray-50 rounded-lg p-3">{{ $note }}</div>
            </div>
            @endif
        </div>
    </div>

    <!-- Products Table -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
        <div class="flex items-center space-x-3 mb-6">
            <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg flex items-center justify-center">
                <i class="fas fa-boxes text-white"></i>
            </div>
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Products Adjusted</h2>
                <p class="text-sm text-gray-500">{{ $relatedAdjustments->count() }} product(s)</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Batch / Lot</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Serial / IMEI</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Adjustment Qty</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Unit Cost</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Cost</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Balance Qty</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @php $allAdjustedSerials = []; @endphp
                    @foreach($relatedAdjustments as $adj)
                        @php
                            $isIncrease = $adj->quantity > 0;
                            $type = $isIncrease ? 'addition' : 'subtraction';
                            $adjustmentQty = abs($adj->quantity);

                            // Extract batch
                            $batchNumber = $adj->batch?->batch_number;
                            if (!$batchNumber && $adj->notes) {
                                if (preg_match('/Batch:\s*([^\n\r]+)/', $adj->notes, $matches)) {
                                    $batchNumber = trim($matches[1]);
                                }
                            }

                            // Extract serials
                            $serials = [];
                            if ($adj->notes && preg_match('/Serials:\s*([^\n\r]+)/', $adj->notes, $sMatches)) {
                                $serials = array_filter(array_map('trim', explode(',', $sMatches[1])));
                                $allAdjustedSerials = array_merge($allAdjustedSerials, $serials);
                            }
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ $adj->product->name ?? 'N/A' }}</div>
                                <div class="text-xs text-gray-500">
                                    {{ $adj->product->sku ? 'SKU: ' . $adj->product->sku : '' }}
                                    {{ $adj->product->barcode ? ($adj->product->sku ? ' | ' : '') . 'Barcode: ' . $adj->product->barcode : '' }}
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($batchNumber)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                        <i class="fas fa-layer-group mr-1.5 text-2xs text-indigo-500"></i>{{ $batchNumber }}
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if(count($serials) > 0)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700 border border-blue-100">
                                        <i class="fas fa-barcode mr-1.5 text-2xs text-blue-500"></i>{{ count($serials) }} Unit(s)
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($type === 'addition')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                        <i class="fas fa-plus mr-1"></i>Addition
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                        <i class="fas fa-minus mr-1"></i>Subtraction
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-right">
                                <div class="text-sm font-semibold {{ $type === 'addition' ? 'text-green-600' : 'text-red-600' }}">
                                    @if($type === 'addition')
                                        +{{ number_format($adjustmentQty, 2) }}
                                    @else
                                        -{{ number_format($adjustmentQty, 2) }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-right">
                                <div class="text-sm text-gray-900">{{ number_format($adj->unit_cost ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-right">
                                <div class="text-sm font-semibold text-gray-900">{{ number_format($adj->total_cost ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-right">
                                <div class="text-sm font-semibold {{ $adj->balance_quantity < 0 ? 'text-red-600' : 'text-gray-900' }}">
                                    {{ number_format($adj->balance_quantity ?? 0, 2) }}
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Adjusted Serial / IMEI Numbers Details List (if present) --}}
        @if(count($allAdjustedSerials) > 0)
        <div class="mt-6 pt-5 border-t border-gray-100">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-fingerprint text-blue-600"></i>
                    <span>Adjusted Serials &amp; IMEIs ({{ count($allAdjustedSerials) }} Units)</span>
                </h3>
                <span class="text-xs text-gray-500 font-mono">{{ count($allAdjustedSerials) }} individual units affected</span>
            </div>
            <div class="bg-gray-50/70 p-4 rounded-xl border border-gray-200 max-h-60 overflow-y-auto">
                <div class="flex flex-wrap gap-2">
                    @foreach($allAdjustedSerials as $serialNumber)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-gray-200 text-xs font-mono font-bold text-gray-800 shadow-2xs">
                            <i class="fas fa-tag text-3xs text-gray-400"></i>
                            <span>{{ $serialNumber }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Actions -->
    <div class="flex items-center justify-end space-x-3">
        <button type="button" onclick="showDeleteConfirm()" class="inline-flex items-center px-4 py-2 border border-red-300 rounded-lg shadow-sm text-sm font-medium text-red-700 bg-white hover:bg-red-50">
            <i class="fas fa-trash mr-2"></i> Delete
        </button>
        <a href="{{ route('adjustments.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
            <i class="fas fa-arrow-left mr-2"></i> Back to List
        </a>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center" style="display: none;">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 transform transition-all">
        <div class="p-6">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Delete Adjustment</h3>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-2">
                Are you sure you want to delete this adjustment?
            </p>
            <p class="text-sm text-gray-500 mb-6">
                This action will create reversal transactions for all products in this adjustment. This cannot be undone.
            </p>
            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-yellow-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-yellow-700">
                            <strong>Date:</strong> {{ $adjustment->transaction_date->format('Y-m-d H:i') }}<br>
                            <strong>Products:</strong> {{ $relatedAdjustments->count() }} product(s)<br>
                            @if($referenceNo)
                                <strong>Reference:</strong> {{ $referenceNo }}
                            @endif
                        </p>
                    </div>
                </div>
            </div>
            <form id="deleteAdjustmentForm" action="{{ route('adjustments.destroy', $adjustment->id) }}" method="POST">
                @csrf
                @method('DELETE')
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeDeleteConfirm()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-trash mr-2"></i> Delete Adjustment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div id="previewModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center p-4" style="display: none;">
    <div class="bg-white rounded-xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden flex flex-col">
        <div class="flex items-center justify-between p-6 border-b border-gray-200">
            <h3 class="text-xl font-semibold text-gray-900">Adjustment Preview</h3>
            <button onclick="closePreview()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-6">
            <iframe id="previewFrame" src="{{ route('adjustments.preview', $adjustment->id) }}" class="w-full h-full min-h-[600px] border-0"></iframe>
        </div>
        <div class="flex items-center justify-end space-x-3 p-6 border-t border-gray-200 bg-gray-50">
            <button onclick="closePreview()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                Close
            </button>
            <a href="{{ route('adjustments.print', $adjustment->id) }}" target="_blank" class="px-4 py-2 text-sm font-medium text-white bg-orange-600 border border-transparent rounded-lg hover:bg-orange-700 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </a>
            <a href="{{ route('adjustments.export', $adjustment->id) }}" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-lg hover:bg-blue-700 transition-colors">
                <i class="fas fa-download mr-2"></i> Export
            </a>
        </div>
    </div>
</div>

<script>
function showPreview() {
    const modal = document.getElementById('previewModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closePreview() {
    const modal = document.getElementById('previewModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

function showDeleteConfirm() {
    const modal = document.getElementById('deleteConfirmModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeDeleteConfirm() {
    const modal = document.getElementById('deleteConfirmModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

// Close modal when clicking outside
document.getElementById('deleteConfirmModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeDeleteConfirm();
    }
});

document.getElementById('previewModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closePreview();
    }
});

// Close modal on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDeleteConfirm();
        closePreview();
    }
});
</script>
@endsection
