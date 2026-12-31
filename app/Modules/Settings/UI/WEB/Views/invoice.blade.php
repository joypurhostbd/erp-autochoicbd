@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Invoice Settings</h1>
    <form method="POST" action="{{ route('settings.invoice.update') }}">
        @csrf
        <div class="grid grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium">Invoice Prefix</label>
                <input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', \App\Modules\Settings\Models\Setting::getValue('invoice_prefix', 'INV-')) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Start Number</label>
                <input type="number" name="invoice_start_number" value="{{ old('invoice_start_number', \App\Modules\Settings\Models\Setting::getValue('invoice_start_number', 1)) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Default Tax Rate (%)</label>
                <input type="number" step="0.01" name="default_tax_rate" value="{{ old('default_tax_rate', \App\Modules\Settings\Models\Setting::getValue('default_tax_rate', 0)) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Currency Symbol</label>
                <input type="text" name="currency_symbol" value="{{ old('currency_symbol', \App\Modules\Settings\Models\Setting::getValue('currency_symbol', '৳')) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Primary Color</label>
                <input type="color" name="invoice_color_primary" value="{{ old('invoice_color_primary', \App\Modules\Settings\Models\Setting::getValue('invoice_color_primary', '#f97316')) }}" class="w-12 h-10 border rounded">
            </div>
            <div>
                <label class="block text-sm font-medium">Secondary Color</label>
                <input type="color" name="invoice_color_secondary" value="{{ old('invoice_color_secondary', \App\Modules\Settings\Models\Setting::getValue('invoice_color_secondary', '#1e293b')) }}" class="w-12 h-10 border rounded">
            </div>
        </div>
        <div class="mt-3">
            <label class="block text-sm font-medium">Footer Text</label>
            <textarea name="invoice_footer_text" rows="2" class="w-full border rounded p-2">{{ old('invoice_footer_text', \App\Modules\Settings\Models\Setting::getValue('invoice_footer_text')) }}</textarea>
        </div>
        <button type="submit" class="mt-4 bg-orange-600 text-white px-6 py-2 rounded">Save</button>
    </form>
</div>
@endsection
