@extends('layouts.app')

@section('title', 'Edit Stock Adjustment')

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
                <i class="fas fa-edit mr-3 text-orange-600"></i>
                Edit Stock Adjustment
            </h1>
            <p class="text-sm text-gray-500 mt-1">Update adjustment information</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('adjustments.show', $adjustment->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                <i class="fas fa-eye mr-2"></i> View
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

    @if(session('error') || $errors->any())
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <p class="font-semibold text-red-900">{{ session('error') ?? $errors->first() }}</p>
                </div>
            </div>
            <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="ml-4 text-red-600 hover:text-red-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <form action="{{ route('adjustments.update', $adjustment->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Adjustment Information (Read-only) -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-gray-500 to-gray-600 rounded-lg flex items-center justify-center">
                    <i class="fas fa-info-circle text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Adjustment Information</h2>
                    <p class="text-sm text-gray-500">Product and warehouse information (read-only)</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                    <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-2">
                        <i class="fas fa-warehouse mr-1"></i>Warehouse
                    </label>
                    <div class="text-lg font-semibold text-gray-900">{{ $adjustment->warehouse->name ?? 'N/A' }}</div>
                </div>

                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                    <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-2">
                        <i class="fas fa-boxes mr-1"></i>Products
                    </label>
                    <div class="text-lg font-semibold text-gray-900">{{ $relatedAdjustments->count() }} product(s)</div>
                </div>

                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                    <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-2">
                        <i class="fas fa-user mr-1"></i>Created By
                    </label>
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
            </div>

            <!-- Products List -->
            <div class="mt-6">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Products in this adjustment:</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Adjustment Qty</th>
                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Total Cost</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($relatedAdjustments as $adj)
                                @php
                                    $isIncrease = $adj->quantity > 0;
                                    $type = $isIncrease ? 'addition' : 'subtraction';
                                    $adjustmentQty = abs($adj->quantity);
                                @endphp
                                <tr>
                                    <td class="px-4 py-2 text-sm text-gray-900">{{ $adj->product->name ?? 'N/A' }}</td>
                                    <td class="px-4 py-2 text-sm">
                                        @if($type === 'addition')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                <i class="fas fa-plus mr-1"></i>Addition
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                <i class="fas fa-minus mr-1"></i>Subtraction
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-sm text-right">
                                        <span class="font-semibold {{ $type === 'addition' ? 'text-green-600' : 'text-red-600' }}">
                                            @if($type === 'addition')
                                                +{{ number_format($adjustmentQty, 2) }}
                                            @else
                                                -{{ number_format($adjustmentQty, 2) }}
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-4 py-2 text-sm text-right text-gray-900">{{ number_format($adj->total_cost ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Editable Fields -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-orange-500 to-orange-600 rounded-lg flex items-center justify-center">
                    <i class="fas fa-edit text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Editable Fields</h2>
                    <p class="text-sm text-gray-500">Update date & time, reference number, and note</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="datetime" class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-calendar-alt mr-2 text-gray-400"></i>
                        Date & Time <span class="text-red-500 ml-1">*</span>
                    </label>
                    <input type="datetime-local" name="datetime" id="datetime" 
                        value="{{ old('datetime', $adjustment->transaction_date ? $adjustment->transaction_date->format('Y-m-d\TH:i') : date('Y-m-d\TH:i')) }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm transition-colors @error('datetime') border-red-500 @enderror">
                    @error('datetime')
                        <p class="mt-1 text-sm text-red-600 flex items-center">
                            <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="reference_no" class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-hashtag mr-2 text-gray-400"></i>
                        Reference No
                    </label>
                    <input type="text" name="reference_no" id="reference_no" 
                        value="{{ old('reference_no', $referenceNo) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm transition-colors @error('reference_no') border-red-500 @enderror"
                        placeholder="Enter reference number">
                    @error('reference_no')
                        <p class="mt-1 text-sm text-red-600 flex items-center">
                            <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                        </p>
                    @enderror
                </div>

                @if(!empty($attachments))
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Attachments</label>
                    <div class="flex flex-wrap gap-3">
                        @foreach($attachments as $attachment)
                            @php
                                $attachment = trim($attachment);
                                $fileName = basename($attachment);
                                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                                $isImage = in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                // Use tenant-aware storage URL
                                $fileUrl = url('/storage/' . $attachment);
                                $fileExists = Storage::disk('public')->exists($attachment);
                            @endphp
                            @if($fileExists)
                            <div class="border border-gray-200 rounded-lg p-3">
                                @if($isImage)
                                    <a href="{{ $fileUrl }}" target="_blank" class="block">
                                        <img src="{{ $fileUrl }}" alt="{{ $fileName }}" class="h-16 w-16 object-cover rounded mb-1" onerror="this.parentElement.parentElement.querySelector('.file-icon').classList.remove('hidden'); this.style.display='none';">
                                        <div class="file-icon hidden h-16 w-16 flex items-center justify-center bg-gray-100 rounded mb-1">
                                            <i class="fas fa-file text-2xl text-gray-400"></i>
                                        </div>
                                    </a>
                                @else
                                    <div class="h-16 w-16 flex items-center justify-center bg-gray-100 rounded mb-1">
                                        <i class="fas fa-file text-2xl text-gray-400"></i>
                                    </div>
                                @endif
                                <a href="{{ $fileUrl }}" target="_blank" class="text-xs text-gray-600 hover:text-orange-600 truncate block max-w-[100px]" title="{{ $fileName }}">
                                    {{ $fileName }}
                                </a>
                            </div>
                            @endif
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Attachments cannot be changed after creation</p>
                </div>
                @endif
            </div>

            <div class="mt-6">
                <label for="note" class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                    <i class="fas fa-comment-alt mr-2 text-gray-400"></i>
                    Note
                </label>
                <textarea name="note" id="note" rows="4" 
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm transition-colors @error('note') border-red-500 @enderror"
                    placeholder="Enter adjustment reason or notes...">{{ old('note', $note) }}</textarea>
                @error('note')
                    <p class="mt-1 text-sm text-red-600 flex items-center">
                        <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                    </p>
                @enderror
                <p class="mt-1 text-xs text-gray-500">Maximum 2000 characters</p>
            </div>

            <div class="mt-6 bg-blue-50 rounded-lg p-4 border border-blue-200">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-400 mt-1"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-semibold text-blue-900 mb-1">Quick Tips</h3>
                        <ul class="text-xs text-blue-700 space-y-1">
                            <li>• Only date, reference number, and note can be edited</li>
                            <li>• Products and warehouse cannot be changed</li>
                            <li>• Attachments cannot be modified after creation</li>
                            <li>• To change products, create a new adjustment</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end space-x-3">
            <a href="{{ route('adjustments.show', $adjustment->id) }}" class="inline-flex items-center px-5 py-2.5 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                <i class="fas fa-times mr-2"></i> Cancel
            </a>
            <button type="submit" class="inline-flex items-center px-5 py-2.5 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 transition-colors">
                <i class="fas fa-save mr-2"></i> Update Adjustment
            </button>
        </div>
    </form>
</div>
@endsection
