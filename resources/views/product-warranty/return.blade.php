@extends('layouts.app')

@section('title', 'Return under warranty')

@section('content')
<div class="min-h-screen bg-slate-50/60">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <nav class="flex items-center gap-2 text-sm text-slate-500 mb-6">
            <a href="{{ route('product-warranty.index') }}" class="hover:text-orange-600 font-medium">Product Warranty</a>
            <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
            <a href="{{ route('product-warranty.show', $productWarranty) }}" class="hover:text-orange-600 font-medium">#{{ $productWarranty->id }}</a>
            <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
            <span class="text-slate-700 font-medium">Return product</span>
        </nav>

        <h1 class="text-2xl font-semibold text-slate-900 tracking-tight mb-2">Return product under warranty</h1>
        <p class="text-sm text-slate-500 mb-8">Choose how to process this return. Send to supplier for repair/replacement, or return to stock only.</p>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-100">
                <h2 class="text-sm font-semibold text-slate-900">Warranty details</h2>
            </div>
            <dl class="px-6 py-4 grid grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-slate-500">Product</dt>
                    <dd class="font-medium text-slate-900">{{ $productWarranty->product_name ?? $productWarranty->product?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Warranty valid until</dt>
                    <dd class="font-semibold text-slate-900">{{ $productWarranty->end_date->format('M j, Y') }}</dd>
                </div>
                @if($productWarranty->serial_imei)
                <div class="col-span-2">
                    <dt class="text-slate-500">Serial / IMEI</dt>
                    <dd class="font-mono text-slate-900">{{ $productWarranty->serial_imei }}</dd>
                </div>
                @endif
            </dl>
        </div>

        @if($errors->any())
        <div class="mb-6 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc list-inside space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
        @endif

        {{-- Option 1: Receive from customer (start warranty claim – will send to supplier) --}}
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-slate-100 bg-teal-50/80">
                <h2 class="text-base font-semibold text-slate-900">Send to supplier (warranty claim)</h2>
                <p class="text-sm text-slate-600 mt-1">Customer has given you the product. You will send it to the supplier; they will check and send it back. Then you notify the customer to collect.</p>
            </div>
            <form action="{{ route('product-warranty.receive-from-customer', $productWarranty) }}" method="POST" class="p-6">
                @csrf
                <div class="mb-4">
                    <label for="receive_notes" class="block text-sm font-medium text-slate-700 mb-1">Notes (optional)</label>
                    <textarea id="receive_notes" name="notes" rows="2" placeholder="Condition, packaging, etc." class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">{{ old('notes') }}</textarea>
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">Receive from customer (start claim)</button>
            </form>
        </div>

        {{-- Option 2: Return to stock only (no supplier) --}}
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-amber-50/80">
                <h2 class="text-base font-semibold text-slate-900">Return to stock only</h2>
                <p class="text-sm text-slate-600 mt-1">Product will be added back to inventory. Use when you are not sending the product to a supplier (e.g. write-off, in-store repair, or replacement already given).</p>
            </div>
            <form action="{{ route('product-warranty.process-return', $productWarranty) }}" method="POST" class="p-6">
                @csrf
                <div class="mb-4">
                    <label for="return_notes" class="block text-sm font-medium text-slate-700 mb-1">Return notes (optional)</label>
                    <textarea id="return_notes" name="return_notes" rows="2" placeholder="Reason, condition, etc." class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">{{ old('return_notes') }}</textarea>
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-amber-700">Return to stock only</button>
            </form>
        </div>

        <p class="mt-6 text-center">
            <a href="{{ route('product-warranty.show', $productWarranty) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">← Back to warranty</a>
        </p>
    </div>
</div>
@endsection
