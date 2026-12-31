<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Outstanding {{ ucfirst($type) }} Statement</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; margin: 15px; color: #333; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid {{ $type === 'receivable' ? '#059669' : '#E11D48' }}; padding-bottom: 10px; }
        .header h1 { margin: 0 0 4px 0; color: {{ $type === 'receivable' ? '#065F46' : '#9F1239' }}; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #CBD5E1; padding: 5px 6px; text-align: left; }
        th { background-color: {{ $type === 'receivable' ? '#059669' : '#E11D48' }}; color: white; font-weight: bold; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) { background-color: #F8FAFC; }
        .summary-card { margin-bottom: 12px; padding: 8px; background-color: {{ $type === 'receivable' ? '#ECFDF5' : '#FFE4E6' }}; border: 1px solid {{ $type === 'receivable' ? '#A7F3D0' : '#FDA4AF' }}; border-radius: 6px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Outstanding {{ $type === 'receivable' ? 'Receivables (Customer Dues)' : 'Payables (Supplier Dues)' }}</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'ERP System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">As of {{ \Carbon\Carbon::parse($date)->format('F d, Y') }}</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Total Outstanding:</strong> {{ number_format($summary['total_outstanding'] ?? 0, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Current (0-30d):</strong> {{ number_format($summary['total_current'] ?? 0, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Overdue (31-90d):</strong> {{ number_format($summary['total_30_90'] ?? 0, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Critical (>90d):</strong> {{ number_format($summary['total_over90'] ?? 0, 2) }} {{ $currency ?? 'BDT' }}</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Entity Name</th>
                <th>Code</th>
                <th>Control Account</th>
                <th class="text-right">Total Due</th>
                <th class="text-right">0-30 Days</th>
                <th class="text-right">31-60 Days</th>
                <th class="text-right">61-90 Days</th>
                <th class="text-right">91-120 Days</th>
                <th class="text-right">Over 120 Days</th>
            </tr>
        </thead>
        <tbody>
            @foreach($subLedgers as $item)
            <tr>
                <td><strong>{{ $item->name }}</strong></td>
                <td>{{ $item->code ?? 'N/A' }}</td>
                <td>{{ $item->account_name }}</td>
                <td class="text-right font-bold">{{ number_format($item->current_balance, 2) }}</td>
                <td class="text-right">{{ $item->ageing['current'] > 0 ? number_format($item->ageing['current'], 2) : '-' }}</td>
                <td class="text-right">{{ $item->ageing['days30'] > 0 ? number_format($item->ageing['days30'], 2) : '-' }}</td>
                <td class="text-right">{{ $item->ageing['days60'] > 0 ? number_format($item->ageing['days60'], 2) : '-' }}</td>
                <td class="text-right">{{ $item->ageing['days90'] > 0 ? number_format($item->ageing['days90'], 2) : '-' }}</td>
                <td class="text-right">{{ $item->ageing['over90'] > 0 ? number_format($item->ageing['over90'], 2) : '-' }}</td>
            </tr>
            @endforeach
            <tr style="background-color: #E2E8F0; font-weight: bold;">
                <td colspan="3" class="text-right">TOTAL:</td>
                <td class="text-right">{{ number_format($summary['total_outstanding'] ?? 0, 2) }}</td>
                <td class="text-right">{{ number_format($summary['total_current'] ?? 0, 2) }}</td>
                <td class="text-right">{{ number_format(collect($subLedgers)->sum('ageing.days30'), 2) }}</td>
                <td class="text-right">{{ number_format(collect($subLedgers)->sum('ageing.days60'), 2) }}</td>
                <td class="text-right">{{ number_format(collect($subLedgers)->sum('ageing.days90'), 2) }}</td>
                <td class="text-right">{{ number_format($summary['total_over90'] ?? 0, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
