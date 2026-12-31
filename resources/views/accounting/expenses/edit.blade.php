@extends('layouts.app')

@section('title', 'Edit Expense')

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Edit Expense</h1>
                <p class="text-sm text-gray-600 mt-1">Update expense information</p>
            </div>
            <a href="{{ route('expenses.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i>Back to List
            </a>
        </div>
    </div>

    <!-- Form -->
    <form action="{{ route('expenses.update', $expense->id) }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-lg shadow-sm p-6">
        @csrf
        @method('PUT')

        <div class="space-y-6">
            <!-- Basic Information -->
            <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Expense Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="expense_title" class="block text-sm font-medium text-gray-700 mb-2">
                            Expense Title <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="expense_title" id="expense_title" value="{{ old('expense_title', $expense->expense_title) }}" required
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('expense_title') border-red-500 @enderror"
                            placeholder="Enter expense title">
                        @error('expense_title')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="expense_date" class="block text-sm font-medium text-gray-700 mb-2">
                            Datetime <span class="text-red-500">*</span>
                        </label>
                        <input type="datetime-local" name="expense_date" id="expense_date" value="{{ old('expense_date', $expense->expense_date->format('Y-m-d\TH:i')) }}" required
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('expense_date') border-red-500 @enderror">
                        @error('expense_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="warehouse_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Warehouse
                        </label>
                        <select name="warehouse_id" id="warehouse_id"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('warehouse_id') border-red-500 @enderror">
                            <option value="">Select Warehouse</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" {{ old('warehouse_id', $expense->warehouse_id) == $warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }} {{ $warehouse->code ? '(' . $warehouse->code . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('warehouse_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700 mb-2">
                            Expense Category
                        </label>
                        <select name="category" id="category"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('category') border-red-500 @enderror">
                            <option value="">Select Category</option>
                            @foreach($expenseCategories as $expenseCategory)
                                <option value="{{ $expenseCategory->name }}" {{ old('category', $expense->category) == $expenseCategory->name ? 'selected' : '' }}>
                                    {{ $expenseCategory->name }}
                                </option>
                            @endforeach
                            @if($expense->category && !$expenseCategories->contains('name', $expense->category))
                                <option value="{{ $expense->category }}" selected>{{ $expense->category }}</option>
                            @endif
                        </select>
                        <p class="mt-1 text-xs text-gray-500">Or <a href="{{ route('expense-categories.create') }}" target="_blank" class="text-orange-600 hover:text-orange-800">create a new category</a></p>
                        @error('category')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="user_id" class="block text-sm font-medium text-gray-700 mb-2">
                            User
                        </label>
                        <select name="user_id" id="user_id"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('user_id') border-red-500 @enderror">
                            <option value="">Select User</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ old('user_id', $expense->user_id) == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }} {{ $user->email ? '(' . $user->email . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('user_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="amount" class="block text-sm font-medium text-gray-700 mb-2">
                            Amount (BDT) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.01" name="amount" id="amount" value="{{ old('amount', $expense->amount) }}" min="0.01" required
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('amount') border-red-500 @enderror"
                            placeholder="0.00">
                        @error('amount')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Payment & Settlement Information (ERP Standard) -->
            <div class="pt-6 border-t border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-wallet text-orange-500 mr-2"></i> Payment &amp; Settlement Details
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-2">
                            Payment Method <span class="text-red-500">*</span>
                        </label>
                        <select name="payment_method" id="payment_method" onchange="handlePaymentMethodChange(this.value)" required
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('payment_method') border-red-500 @enderror">
                            <option value="cash" {{ old('payment_method', $expense->payment_method ?? 'cash') == 'cash' ? 'selected' : '' }}>Cash (Main Cash Account)</option>
                            <option value="bank" {{ old('payment_method', $expense->payment_method ?? 'cash') == 'bank' ? 'selected' : '' }}>Bank Transfer / Online</option>
                            <option value="cheque" {{ old('payment_method', $expense->payment_method ?? 'cash') == 'cheque' ? 'selected' : '' }}>Bank Cheque</option>
                            <option value="card" {{ old('payment_method', $expense->payment_method ?? 'cash') == 'card' ? 'selected' : '' }}>Card / POS</option>
                            <option value="bkash" {{ old('payment_method', $expense->payment_method ?? 'cash') == 'bkash' ? 'selected' : '' }}>bKash</option>
                            <option value="nagad" {{ old('payment_method', $expense->payment_method ?? 'cash') == 'nagad' ? 'selected' : '' }}>Nagad</option>
                            <option value="rocket" {{ old('payment_method', $expense->payment_method ?? 'cash') == 'rocket' ? 'selected' : '' }}>Rocket</option>
                            <option value="petty_cash" {{ old('payment_method', $expense->payment_method ?? 'cash') == 'petty_cash' ? 'selected' : '' }}>Petty Cash</option>
                        </select>
                        @error('payment_method')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="bankAccountContainer" class="{{ in_array(old('payment_method', $expense->payment_method), ['bank', 'cheque', 'card']) ? '' : 'hidden' }}">
                        <label for="bank_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Select Bank Account
                        </label>
                        <select name="bank_id" id="bank_id"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('bank_id') border-red-500 @enderror">
                            <option value="">-- Primary Bank Account --</option>
                            @foreach($banks as $bank)
                                <option value="{{ $bank->id }}" {{ old('bank_id', $expense->bank_id) == $bank->id ? 'selected' : '' }}>
                                    {{ $bank->name }} {{ $bank->account_number ? '(' . $bank->account_number . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('bank_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="payment_reference" class="block text-sm font-medium text-gray-700 mb-2">
                            Cheque / Trx / Slip Ref
                        </label>
                        <input type="text" name="payment_reference" id="payment_reference" value="{{ old('payment_reference', $expense->payment_reference) }}"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('payment_reference') border-red-500 @enderror"
                            placeholder="e.g. Chq #004512, TrxID: 9X2B...">
                        @error('payment_reference')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-2">
                            Payment Status
                        </label>
                        <select name="payment_status" id="payment_status"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            <option value="paid" {{ old('payment_status', $expense->payment_status ?? 'paid') == 'paid' ? 'selected' : '' }}>Paid (Immediate Settlement)</option>
                            <option value="due" {{ old('payment_status', $expense->payment_status ?? 'paid') == 'due' ? 'selected' : '' }}>Due / Accrued (Payable Later)</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label for="attachment" class="block text-sm font-medium text-gray-700 mb-2">
                            Bill / Receipt Attachment <span class="text-xs text-gray-500 font-normal">(JPG, PNG, PDF up to 5MB)</span>
                        </label>
                        @if($expense->attachment)
                            <div class="mb-2 flex items-center space-x-2 text-sm text-blue-600">
                                <i class="fas fa-paperclip"></i>
                                <a href="{{ tenant_storage_url($expense->attachment) }}" target="_blank" class="hover:underline font-medium">View Current Attachment</a>
                            </div>
                        @endif
                        <input type="file" name="attachment" id="attachment" accept=".jpg,.jpeg,.png,.pdf"
                            class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 border border-gray-300 rounded-md p-1">
                        @error('attachment')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Cash Register Calculation -->
            <div id="cashRegisterSection" class="hidden">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Cash Register Impact</h2>
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-6 border-l-4 border-blue-500">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-700">Selected Warehouse:</span>
                            <span id="selectedWarehouseName" class="text-sm font-semibold text-gray-900">-</span>
                        </div>
                        
                        <div class="border-t border-blue-200 pt-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Opening Cash:</span>
                                <span id="openingCash" class="text-sm font-medium text-gray-900">0.00 BDT</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Cash Sales:</span>
                                <span id="cashSales" class="text-sm font-medium text-green-600">+0.00 BDT</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Cash Purchase Payments:</span>
                                <span id="cashPurchasePayments" class="text-sm font-medium text-red-600">-0.00 BDT</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Expenses (Current Session, excluding this):</span>
                                <span id="expensesDuringSession" class="text-sm font-medium text-red-600">-0.00 BDT</span>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t-2 border-blue-300">
                                <span class="text-sm font-semibold text-gray-700">Current Balance (without this expense):</span>
                                <span id="currentBalance" class="text-base font-bold text-blue-700">0.00 BDT</span>
                            </div>
                        </div>
                        
                        <div class="border-t border-blue-200 pt-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Current Expense Amount:</span>
                                <span id="currentExpenseAmount" class="text-sm font-medium text-gray-600">0.00 BDT</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">New Expense Amount:</span>
                                <span id="expenseAmount" class="text-sm font-medium text-red-600">-0.00 BDT</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Amount Change:</span>
                                <span id="amountChange" class="text-sm font-medium text-orange-600">0.00 BDT</span>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t-2 border-orange-300">
                                <span class="text-base font-semibold text-gray-800">Balance After Update:</span>
                                <span id="balanceAfterExpense" class="text-lg font-bold text-orange-700">0.00 BDT</span>
                            </div>
                        </div>
                        
                        <div class="mt-4 p-3 bg-blue-100 rounded-lg">
                            <p class="text-xs text-blue-800">
                                <i class="fas fa-info-circle mr-1"></i>
                                <span id="cashRegisterInfo">Select a warehouse with an active cash register session to see calculations.</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Details -->
            <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Additional Information</h2>
                <div>
                    <label for="details" class="block text-sm font-medium text-gray-700 mb-2">
                        Details
                    </label>
                    <textarea name="details" id="details" rows="4"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('details') border-red-500 @enderror"
                        placeholder="Enter expense details">{{ old('details', $expense->details) }}</textarea>
                    @error('details')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-200">
                <a href="{{ route('expenses.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700">
                    <i class="fas fa-save mr-2"></i>Update Expense
                </button>
            </div>
        </div>
    </form>
</div>

<script>
// Cash register data from backend
const cashRegisterData = @json($cashRegisterSessions);
const currentExpenseAmount = {{ $expense->amount }};

function handlePaymentMethodChange(val) {
    const bankContainer = document.getElementById('bankAccountContainer');
    if (bankContainer) {
        if (['bank', 'cheque', 'card'].includes(val)) {
            bankContainer.classList.remove('hidden');
        } else {
            bankContainer.classList.add('hidden');
        }
    }
    updateCashRegisterCalculation();
}

function updateCashRegisterCalculation() {
    const warehouseId = document.getElementById('warehouse_id').value;
    const amount = parseFloat(document.getElementById('amount').value) || 0;
    const cashRegisterSection = document.getElementById('cashRegisterSection');
    const paymentMethod = document.getElementById('payment_method') ? document.getElementById('payment_method').value : 'cash';
    const isCash = (paymentMethod === 'cash');
    const drawerImpact = isCash ? amount : 0;
    
    if (!warehouseId) {
        cashRegisterSection.classList.add('hidden');
        return;
    }
    
    const registerInfo = cashRegisterData[warehouseId];
    
    if (!registerInfo) {
        cashRegisterSection.classList.add('hidden');
        return;
    }
    
    // Show the section
    cashRegisterSection.classList.remove('hidden');
    
    // Get warehouse name
    const warehouseSelect = document.getElementById('warehouse_id');
    const selectedOption = warehouseSelect.options[warehouseSelect.selectedIndex];
    const warehouseName = selectedOption.text;
    
    // Calculate amount change
    const amountChange = drawerImpact - ({{ $expense->payment_method === 'cash' ? $expense->amount : 0 }});
    
    // Update display
    document.getElementById('selectedWarehouseName').textContent = warehouseName;
    document.getElementById('openingCash').textContent = formatCurrency(registerInfo.opening_cash);
    document.getElementById('cashSales').textContent = '+' + formatCurrency(registerInfo.cash_sales);
    document.getElementById('cashPurchasePayments').textContent = '-' + formatCurrency(registerInfo.cash_purchase_payments);
    document.getElementById('expensesDuringSession').textContent = '-' + formatCurrency(registerInfo.expenses_during_session);
    document.getElementById('currentBalance').textContent = formatCurrency(registerInfo.current_balance);
    document.getElementById('currentExpenseAmount').textContent = formatCurrency(currentExpenseAmount);
    
    if (isCash) {
        document.getElementById('expenseAmount').textContent = '-' + formatCurrency(amount);
        document.getElementById('expenseAmount').className = 'text-sm font-medium text-red-600';
    } else {
        document.getElementById('expenseAmount').textContent = '0.00 BDT (' + paymentMethod.toUpperCase() + ' - No drawer impact)';
        document.getElementById('expenseAmount').className = 'text-sm font-medium text-gray-500 italic';
    }
    
    // Show amount change
    const amountChangeElement = document.getElementById('amountChange');
    if (amountChange > 0) {
        amountChangeElement.textContent = '-' + formatCurrency(amountChange);
        amountChangeElement.classList.remove('text-green-600', 'text-orange-600');
        amountChangeElement.classList.add('text-red-600');
    } else if (amountChange < 0) {
        amountChangeElement.textContent = '+' + formatCurrency(Math.abs(amountChange));
        amountChangeElement.classList.remove('text-red-600', 'text-orange-600');
        amountChangeElement.classList.add('text-green-600');
    } else {
        amountChangeElement.textContent = '0.00 BDT';
        amountChangeElement.classList.remove('text-red-600', 'text-green-600');
        amountChangeElement.classList.add('text-orange-600');
    }
    
    // Calculate balance after expense update
    const balanceAfterExpense = registerInfo.current_balance - drawerImpact;
    document.getElementById('balanceAfterExpense').textContent = formatCurrency(balanceAfterExpense);
    
    // Update info message
    document.getElementById('cashRegisterInfo').textContent = 
        `Session: ${registerInfo.session_number} | Opened: ${new Date(registerInfo.opened_at).toLocaleString()}` +
        (!isCash ? ' | Expense paid via ' + paymentMethod.toUpperCase() + ', register drawer is unaffected.' : '');
    
    // Highlight if balance would go negative
    const balanceAfterElement = document.getElementById('balanceAfterExpense');
    if (balanceAfterExpense < 0) {
        balanceAfterElement.classList.remove('text-orange-700');
        balanceAfterElement.classList.add('text-red-700');
    } else {
        balanceAfterElement.classList.remove('text-red-700');
        balanceAfterElement.classList.add('text-orange-700');
    }
}

function formatCurrency(amount) {
    return parseFloat(amount || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }) + ' BDT';
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    const warehouseSelect = document.getElementById('warehouse_id');
    const amountInput = document.getElementById('amount');
    const paymentMethodSelect = document.getElementById('payment_method');
    
    if (warehouseSelect) {
        warehouseSelect.addEventListener('change', updateCashRegisterCalculation);
    }
    
    if (amountInput) {
        amountInput.addEventListener('input', updateCashRegisterCalculation);
        amountInput.addEventListener('change', updateCashRegisterCalculation);
    }

    if (paymentMethodSelect) {
        handlePaymentMethodChange(paymentMethodSelect.value);
    }
    
    // Initial calculation if warehouse is pre-selected
    if (warehouseSelect && warehouseSelect.value) {
        updateCashRegisterCalculation();
    }
});
</script>
@endsection
