<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <div>
            <label for="name" class="block text-sm font-semibold text-gray-700 mb-1.5">Plan name</label>
            <input type="text" name="name" id="name" value="{{ old('name', $plan->name ?? '') }}" required
                class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm transition-colors"
                placeholder="e.g. 6 Months">
            @error('name')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="months" class="block text-sm font-semibold text-gray-700 mb-1.5">Tenure (months)</label>
            <input type="number" name="months" id="months" value="{{ old('months', $plan->months ?? '') }}" required min="1" max="120"
                class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm transition-colors"
                placeholder="e.g. 6">
            @error('months')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="interest_rate" class="block text-sm font-semibold text-gray-700 mb-1.5">Default interest rate (%)</label>
        <input type="number" name="interest_rate" id="interest_rate" value="{{ old('interest_rate', $plan->interest_rate ?? 0) }}" min="0" max="100" step="0.01"
            class="block w-full max-w-xs rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm transition-colors">
        <p class="mt-1.5 text-xs text-gray-500">Used when no bank is selected. Use 0 for no interest. You can set bank-specific rates when editing.</p>
        @error('interest_rate')
            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center gap-3 p-4 rounded-xl bg-gray-50 border border-gray-100">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $plan->is_active ?? true) ? 'checked' : '' }}
            class="h-5 w-5 rounded border-gray-300 text-orange-600 focus:ring-orange-500">
        <label for="is_active" class="text-sm font-medium text-gray-700">Active — available for new orders</label>
    </div>
</div>
