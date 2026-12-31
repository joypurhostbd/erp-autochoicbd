@extends('layouts.app')

@section('title', 'Product Attributes')

@php
    $hideLayoutAlerts = true; // Hide layout alerts since we have custom ones
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Product Attributes</h1>
            <p class="text-sm text-gray-500 mt-1">Manage product attributes for variants</p>
            <p class="text-sm text-gray-600 mt-2 max-w-2xl">Use type <strong class="text-gray-800">Select</strong> for lists (e.g. S, M, L, XL). After choosing Select, open <strong>Create</strong> or <strong>Edit</strong> and use <strong>Add Value</strong> for each option.</p>
        </div>
        @hasPermission('products.edit')
        <a href="{{ route('product-attributes.create') }}" class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-base font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition transform hover:scale-[1.02]">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            Create Attribute
        </a>
        @endhasPermission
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

    @if(session('error'))
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <p class="font-semibold text-red-900">{{ session('error') }}</p>
                </div>
            </div>
            <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="ml-4 text-red-600 hover:text-red-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Attributes Table -->
    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Values</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Required</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($attributes as $attribute)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $attribute->name }}</div>
                            <div class="text-sm text-gray-500">{{ $attribute->slug }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                {{ ucfirst($attribute->type) }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-900">
                                    @if($attribute->values->count() > 0)
                                        <div class="flex flex-wrap gap-2">
                                            @foreach($attribute->values->take(5) as $value)
                                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-medium bg-gray-100 text-gray-800">
                                                    @if($value->color_code)
                                                        <span class="w-3 h-3 rounded-full mr-1" style="background-color: {{ $value->color_code }}"></span>
                                                    @endif
                                                    {{ $value->display_value ?: $value->value }}
                                                    @if((float) ($value->unit_quantity ?? 1) !== 1.0)
                                                        <span class="ml-1 text-[10px] text-indigo-700">x{{ rtrim(rtrim(number_format((float) ($value->unit_quantity ?? 1), 4, '.', ''), '0'), '.') }}</span>
                                                    @endif
                                                </span>
                                            @endforeach
                                            @if($attribute->values->count() > 5)
                                                <span class="text-xs text-gray-500">+{{ $attribute->values->count() - 5 }} more</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">No values</span>
                                    @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($attribute->is_required)
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Required</span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Optional</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex items-center justify-end space-x-2">
                                <a href="{{ route('product-attributes.show', $attribute) }}" class="text-orange-600 hover:text-orange-900" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @hasPermission('products.edit')
                                <a href="{{ route('product-attributes.edit', $attribute) }}" class="text-blue-600 hover:text-blue-900" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @endhasPermission
                                @hasPermission('products.delete')
                                <button type="button" onclick="showDeleteConfirm({{ $attribute->id }}, '{{ addslashes($attribute->name) }}')" class="text-red-600 hover:text-red-900" title="Delete">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                                @endhasPermission
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">
                            No attributes found. 
                            @hasPermission('products.edit')
                            <a href="{{ route('product-attributes.create') }}" class="text-orange-600 hover:text-orange-700">Create one now</a>
                            @endhasPermission
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.smooth-transition {
    transition: all 0.3s ease-in-out;
}

@keyframes slideIn {
    from {
        transform: translateX(-100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.animate-slide-in {
    animation: slideIn 0.3s ease-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

.animate-fade-in {
    animation: fadeIn 0.2s ease-out;
}

@keyframes slideUp {
    from {
        transform: translateY(20px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.animate-slide-up {
    animation: slideUp 0.3s ease-out;
}
</style>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen p-4 text-center">
        <!-- Background overlay -->
        <div id="deleteConfirmOverlay" class="fixed inset-0 bg-gray-900 bg-opacity-75 backdrop-blur-sm transition-opacity animate-fade-in"></div>

        <!-- Modal panel -->
        <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-2xl text-left overflow-hidden transform transition-all animate-slide-up">
            <div class="bg-gradient-to-r from-red-50 to-orange-50 border-l-4 border-red-500 px-6 py-4">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-red-500 text-3xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-bold text-gray-900">Delete Attribute</h3>
                        <p class="text-sm text-gray-600 mt-1">This action cannot be undone</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white px-6 py-5">
                <p class="text-sm text-gray-700 mb-4">
                    Are you sure you want to delete <strong id="deleteProductName" class="text-gray-900"></strong>?
                </p>
                <p class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg p-3 mb-4">
                    <i class="fas fa-info-circle mr-2"></i>
                    This will permanently delete the attribute and all associated values.
                </p>
            </div>

            <div class="bg-gray-50 px-6 py-4 flex justify-end space-x-3">
                <button type="button" onclick="closeDeleteConfirm()" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                    <i class="fas fa-times mr-2"></i>
                    Cancel
                </button>
                <form id="deleteProductForm" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 smooth-transition">
                        <i class="fas fa-trash-alt mr-2"></i>
                        Delete Attribute
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-dismiss success alerts after 5 seconds
    const successAlert = document.getElementById('alert-success');
    if (successAlert) {
        setTimeout(function() {
            successAlert.style.transition = 'all 0.3s ease-out';
            successAlert.style.transform = 'translateX(-100%)';
            successAlert.style.opacity = '0';
            setTimeout(function() {
                successAlert.classList.add('hidden');
            }, 300);
        }, 5000);
    }

    // Close modal when clicking outside
    document.getElementById('deleteConfirmOverlay').addEventListener('click', function() {
        closeDeleteConfirm();
    });

    // Close modal on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDeleteConfirm();
        }
    });
});

function showDeleteConfirm(attributeId, attributeName) {
    const modal = document.getElementById('deleteConfirmModal');
    const form = document.getElementById('deleteProductForm');
    const nameElement = document.getElementById('deleteProductName');
    
    // Set form action - construct the delete route URL
    const baseUrl = '{{ url("/") }}';
    form.action = baseUrl + '/product-attributes/' + attributeId;
    
    // Set attribute name
    nameElement.textContent = attributeName;
    
    // Show modal
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeDeleteConfirm() {
    const modal = document.getElementById('deleteConfirmModal');
    modal.classList.add('hidden');
    document.body.style.overflow = '';
}
</script>
@endsection









