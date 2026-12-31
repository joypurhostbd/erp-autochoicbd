<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Inventory Batches Ledger</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; margin: 15px; color: #333; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #2563EB; padding-bottom: 10px; }
        .header h1 { margin: 0 0 4px 0; color: #1E40AF; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #CBD5E1; padding: 5px 6px; text-align: left; }
        th { background-color: #2563EB; color: white; font-weight: bold; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) { background-color: #F8FAFC; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Inventory Batches Ledger Report</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'ERP System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Generated on {{ date('F d, Y h:i A') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Batch Number</th>
                <th>Product Name</th>
                <th>SKU</th>
                <th>Warehouse</th>
                <th class="text-right">Quantity</th>
                <th>Mfg Date</th>
                <th>Expiry Date</th>
                <th class="text-center">Status</th>
                <th class="text-right">Unit Cost ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Total Cost ({{ $currency ?? 'BDT' }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($batches as $b)
            @php
                $unitCost = ($b->unit_cost && $b->unit_cost > 0) ? (float) $b->unit_cost : (float) ($b->product?->cost_price ?? 0);
                $totalCost = $b->total_cost ?: ($b->quantity * $unitCost);
            @endphp
            <tr>
                <td><strong>{{ $b->batch_number }}</strong></td>
                <td>{{ $b->product?->name ?? 'N/A' }}</td>
                <td>{{ $b->product?->sku ?? 'N/A' }}</td>
                <td>{{ $b->warehouse?->name ?? 'N/A' }}</td>
                <td class="text-right font-bold">{{ number_format($b->quantity, 2) }}</td>
                <td>{{ $b->manufacturing_date?->format('Y-m-d') ?? '-' }}</td>
                <td>{{ $b->expiry_date?->format('Y-m-d') ?? 'No Expiry' }}</td>
                <td class="text-center">{{ ucfirst($b->expiry_status ?? 'valid') }}</td>
                <td class="text-right">{{ number_format($unitCost, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($totalCost, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
