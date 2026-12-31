@php
    $hideLayoutAlerts = true;
@endphp
@extends('layouts.app')

@section('title', 'Income Details')

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Income Details</h1>
                <p class="text-sm text-gray-600 mt-1">Income #{{ $income->income_number }}</p>
            </div>
            <div class="flex items-center space-x-3">
                <button onclick="printIncome()" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-print mr-2"></i>Print
                </button>
                <a href="{{ route('income.edit', $income->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-edit mr-2"></i>Edit
                </a>
                <a href="{{ route('income.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-arrow-left mr-2"></i>Back to List
                </a>
            </div>
        </div>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3 text-green-500"></i>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').remove()" class="text-green-600 hover:text-green-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Income Details Card -->
    <div id="income-content" class="bg-white rounded-lg shadow-sm overflow-hidden mb-6">
        <div class="px-6 py-4 bg-gradient-to-r from-green-50 to-green-100 border-b border-green-200">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">{{ $income->income_title }}</h2>
                    <p class="text-sm text-gray-600 mt-1">{{ $income->income_date->format('F d, Y h:i A') }}</p>
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-green-600">{{ number_format($income->amount, 2) }} BDT</div>
                </div>
            </div>
        </div>

        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Basic Information -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Basic Information</h3>
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Income Number</dt>
                            <dd class="mt-1 text-sm text-gray-900 font-semibold">{{ $income->income_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Datetime</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $income->income_date->format('M d, Y h:i A') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Category</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $income->category ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Warehouse</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $income->warehouse->name ?? 'N/A' }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- User & Amount Information -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">User & Amount</h3>
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">User</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $income->user->name ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Amount</dt>
                            <dd class="mt-1 text-2xl font-bold text-green-600">{{ number_format($income->amount, 2) }} BDT</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Created By</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                @if($income->creator)
                                    {{ $income->creator->name }}
                                @else
                                    System
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Created At</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $income->created_at->format('M d, Y h:i A') }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Details -->
            @if($income->details)
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Details</h3>
                    <div class="text-sm text-gray-900 bg-gray-50 rounded-md p-4 whitespace-pre-wrap">
                        {{ $income->details }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Actions -->
    <div class="bg-white rounded-lg shadow-sm p-6">
        <div class="flex items-center justify-between">
            <button type="button" onclick="showDeleteConfirm({{ $income->id }}, '{{ addslashes($income->income_title) }}', '{{ $income->income_number }}')" class="inline-flex items-center px-4 py-2 border border-red-300 rounded-md shadow-sm text-sm font-medium text-red-700 bg-white hover:bg-red-50">
                <i class="fas fa-trash mr-2"></i>Delete Income
            </button>
            <div class="flex items-center space-x-3">
                <a href="{{ route('income.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    Back to List
                </a>
                <a href="{{ route('income.edit', $income->id) }}" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700">
                    <i class="fas fa-edit mr-2"></i>Edit Income
                </a>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    #income-content, #income-content * {
        visibility: visible;
    }
    #income-content {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        margin: 0;
        padding: 20px;
    }
    .no-print {
        display: none !important;
    }
}
</style>

<script>
function printIncome() {
    const printWindow = window.open('', '_blank');
    
    const printHtml = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Income - {{ $income->income_number }}</title>
            <style>
                @media print {
                    @page {
                        size: A4;
                        margin: 15mm;
                    }
                }
                body {
                    font-family: Arial, sans-serif;
                    padding: 20px;
                    max-width: 800px;
                    margin: 0 auto;
                    color: #333;
                }
                .header {
                    text-align: center;
                    border-bottom: 3px solid #10b981;
                    padding-bottom: 15px;
                    margin-bottom: 20px;
                }
                .header h1 {
                    margin: 0;
                    font-size: 28px;
                    font-weight: bold;
                    color: #10b981;
                }
                .header p {
                    margin: 5px 0;
                    color: #666;
                    font-size: 14px;
                }
                .info-grid {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 20px;
                    margin-bottom: 20px;
                }
                .info-section {
                    background: #f9fafb;
                    padding: 15px;
                    border-radius: 8px;
                    border-left: 4px solid #10b981;
                }
                .info-section h3 {
                    margin: 0 0 10px 0;
                    font-size: 16px;
                    font-weight: bold;
                    color: #111;
                }
                .info-item {
                    margin-bottom: 8px;
                }
                .info-label {
                    font-size: 12px;
                    color: #666;
                    font-weight: 500;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                .info-value {
                    font-size: 14px;
                    color: #111;
                    margin-top: 2px;
                }
                .amount-box {
                    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                    color: white;
                    padding: 20px;
                    border-radius: 8px;
                    text-align: center;
                    margin: 20px 0;
                }
                .amount-label {
                    font-size: 14px;
                    opacity: 0.9;
                    margin-bottom: 5px;
                }
                .amount-value {
                    font-size: 36px;
                    font-weight: bold;
                }
                .details-section {
                    margin-top: 20px;
                    padding-top: 20px;
                    border-top: 2px solid #e5e7eb;
                }
                .details-content {
                    background: #f9fafb;
                    padding: 15px;
                    border-radius: 8px;
                    white-space: pre-wrap;
                    font-size: 14px;
                    line-height: 1.6;
                }
                .footer {
                    margin-top: 30px;
                    padding-top: 15px;
                    border-top: 1px solid #e5e7eb;
                    text-align: center;
                    font-size: 12px;
                    color: #666;
                }
                @media print {
                    button {
                        display: none;
                    }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>INCOME RECEIPT</h1>
                <p>Income #{{ $income->income_number }}</p>
                <p>{{ $income->income_date->format('F d, Y h:i A') }}</p>
            </div>
            
            <div class="amount-box">
                <div class="amount-label">Total Amount</div>
                <div class="amount-value">{{ number_format($income->amount, 2) }} BDT</div>
            </div>
            
            <div class="info-grid">
                <div class="info-section">
                    <h3>Income Information</h3>
                    <div class="info-item">
                        <div class="info-label">Income Title</div>
                        <div class="info-value">{{ $income->income_title }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Category</div>
                        <div class="info-value">{{ $income->category ?? 'N/A' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Warehouse</div>
                        <div class="info-value">{{ $income->warehouse->name ?? 'N/A' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Datetime</div>
                        <div class="info-value">{{ $income->income_date->format('M d, Y h:i A') }}</div>
                    </div>
                </div>
                
                <div class="info-section">
                    <h3>User Information</h3>
                    <div class="info-item">
                        <div class="info-label">User</div>
                        <div class="info-value">{{ $income->user->name ?? 'N/A' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Created By</div>
                        <div class="info-value">{{ $income->creator->name ?? 'System' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Created At</div>
                        <div class="info-value">{{ $income->created_at->format('M d, Y h:i A') }}</div>
                    </div>
                </div>
            </div>
            
            @if($income->details)
            <div class="details-section">
                <h3 style="font-size: 16px; font-weight: bold; margin-bottom: 10px; color: #111;">Details</h3>
                <div class="details-content">{{ $income->details }}</div>
            </div>
            @endif
            
            <div class="footer">
                <p><strong>{{ config('app.name', 'POS System') }}</strong></p>
                <p>Printed on {{ now()->format('F d, Y h:i A') }}</p>
            </div>
            
            <button onclick="window.print()" style="margin-top: 20px; padding: 12px 24px; background: #10b981; color: white; border: none; cursor: pointer; border-radius: 6px; font-weight: 600; display: block; margin: 20px auto;">
                <i class="fas fa-print" style="margin-right: 8px;"></i>Print
            </button>
        </body>
        </html>
    `;
    
    printWindow.document.write(printHtml);
    printWindow.document.close();
    
    setTimeout(() => {
        printWindow.print();
    }, 500);
}

function showDeleteConfirm(incomeId, incomeTitle, incomeNumber) {
    const modal = document.getElementById('deleteConfirmModal');
    const form = document.getElementById('deleteIncomeForm');
    const titleElement = document.getElementById('deleteIncomeTitle');
    const numberElement = document.getElementById('deleteIncomeNumber');
    
    // Set income details
    titleElement.textContent = incomeTitle;
    numberElement.textContent = incomeNumber;
    
    // Set form action
    form.action = '{{ url("income") }}/' + incomeId;
    
    // Show modal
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
</script>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center" style="display: none;">
    <div id="deleteConfirmOverlay" class="fixed inset-0"></div>
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 transform transition-all relative z-50">
        <div class="p-6">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Delete Income</h3>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-2">
                Are you sure you want to delete the income <strong id="deleteIncomeTitle"></strong>?
            </p>
            <p class="text-sm text-gray-500 mb-2">
                Income Number: <strong id="deleteIncomeNumber"></strong>
            </p>
            <p class="text-sm text-gray-500 mb-6">
                This action cannot be undone. All income data will be permanently deleted.
            </p>
            <form id="deleteIncomeForm" method="POST">
                @csrf
                @method('DELETE')
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeDeleteConfirm()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-trash mr-2"></i> Delete Income
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Close modal when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    const overlay = document.getElementById('deleteConfirmOverlay');
    if (overlay) {
        overlay.addEventListener('click', function() {
            closeDeleteConfirm();
        });
    }

    // Close modal on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDeleteConfirm();
        }
    });
});
</script>
@endsection
