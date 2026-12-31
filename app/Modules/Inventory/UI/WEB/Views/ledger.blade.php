@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Stock Ledger</h1>

    <form method="GET" class="mb-4 flex gap-2 flex-wrap">
        <select name="product_id" class="border rounded p-2">
            <option value="">All Products</option>
            @foreach(\App\Modules\Product\Models\Product::latest()->get() as $p)
                <option value="{{ $p->id }}" {{ request('product_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
            @endforeach
        </select>
        <select name="warehouse_id" class="border rounded p-2">
            <option value="">All Warehouses</option>
            @foreach(\App\Modules\Inventory\Models\Warehouse::latest()->get() as $w)
                <option value="{{ $w->id }}" {{ request('warehouse_id') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
            @endforeach
        </select>
        <select name="transaction_type" class="border rounded p-2">
            <option value="">All Types</option>
            <option value="in" {{ request('transaction_type') == 'in' ? 'selected' : '' }}>In</option>
            <option value="out" {{ request('transaction_type') == 'out' ? 'selected' : '' }}>Out</option>
            <option value="adjustment" {{ request('transaction_type') == 'adjustment' ? 'selected' : '' }}>Adjustment</option>
            <option value="transfer" {{ request('transaction_type') == 'transfer' ? 'selected' : '' }}>Transfer</option>
        </select>
        <button type="submit" class="bg-gray-200 px-4 py-2 rounded">Filter</button>
    </form>

    <table class="w-full border text-sm">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Date</th>
                <th class="p-2 text-left">Product</th>
                <th class="p-2 text-left">Type</th>
                <th class="p-2 text-right">Qty</th>
                <th class="p-2 text-right">Unit Cost</th>
                <th class="p-2 text-right">Balance Qty</th>
                <th class="p-2 text-left">Notes</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ledgers as $entry)
            <tr class="border-t">
                <td class="p-2">{{ $entry->transaction_date }}</td>
                <td class="p-2">{{ $entry->product->name ?? '-' }}</td>
                <td class="p-2">{{ ucfirst($entry->transaction_type) }}</td>
                <td class="p-2 text-right">{{ number_format($entry->quantity, 2) }}</td>
                <td class="p-2 text-right">{{ number_format($entry->unit_cost, 2) }}</td>
                <td class="p-2 text-right">{{ number_format($entry->balance_quantity, 2) }}</td>
                <td class="p-2">{{ $entry->notes ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $ledgers->links() }}
</div>
@endsection
