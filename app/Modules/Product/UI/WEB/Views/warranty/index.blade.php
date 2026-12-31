@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Warranty Claims</h1>
    <div class="flex gap-2 mb-4">
        <a href="?status=" class="px-3 py-1 rounded border {{ !request('status') ? 'bg-orange-600 text-white' : '' }}">All</a>
        @foreach(['returned','received','sent_to_supplier','at_supplier','returned_from_supplier','notified','collected'] as $s)
        <a href="?status={{ $s }}" class="px-3 py-1 rounded border {{ request('status') === $s ? 'bg-orange-600 text-white' : '' }}">{{ ucfirst(str_replace('_',' ',$s)) }}</a>
        @endforeach
    </div>
    <table class="w-full border rounded-lg">
        <thead class="bg-gray-100"><tr><th class="p-2">Product</th><th class="p-2">Serial</th><th class="p-2">Customer</th><th class="p-2">Status</th><th class="p-2">Date</th><th class="p-2">Actions</th></tr></thead>
        <tbody>
            @foreach($warranties as $w)
            <tr class="border-t"><td class="p-2">{{ $w->product->name ?? '-' }}</td><td class="p-2">{{ $w->serial_number ?? '-' }}</td><td class="p-2">{{ $w->customer_name ?? '-' }}</td><td class="p-2"><span class="px-2 py-0.5 rounded text-xs bg-blue-100">{{ ucfirst(str_replace('_',' ',$w->status)) }}</span></td><td class="p-2">{{ $w->created_at->format('d M Y') }}</td>
                <td class="p-2"><a href="{{ route('product-warranty.show', $w) }}" class="text-blue-600">View</a></td></tr>
            @endforeach
        </tbody>
    </table>
    {{ $warranties->links() }}
</div>
@endsection
