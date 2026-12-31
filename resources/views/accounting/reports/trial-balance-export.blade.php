<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Trial Balance Audit</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; margin: 15px; color: #333; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #2563EB; padding-bottom: 10px; }
        .header h1 { margin: 0 0 4px 0; color: #1E40AF; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #CBD5E1; padding: 5px 6px; text-align: left; }
        th { background-color: #2563EB; color: white; font-weight: bold; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) { background-color: #F8FAFC; }
        .summary-card { margin-bottom: 12px; padding: 8px; background-color: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 6px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Trial Balance Statement</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'ERP System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">As of {{ \Carbon\Carbon::parse($date)->format('F d, Y') }}</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Total Debit:</strong> {{ number_format($totalDebit, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Total Credit:</strong> {{ number_format($totalCredit, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Status:</strong> {{ $difference < 0.01 ? 'BALANCED' : 'UNBALANCED (' . number_format($difference, 2) . ')' }}</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Account Code</th>
                <th>Account Name</th>
                <th>Account Group</th>
                <th class="text-right">Debit ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Credit ({{ $currency ?? 'BDT' }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($accounts as $item)
            <tr>
                <td>{{ $item['account']->code ?? 'N/A' }}</td>
                <td>{{ $item['account']->name }}</td>
                <td>{{ $item['account_group_name'] ?? ucfirst($item['type']) }}</td>
                <td class="text-right">{{ $item['debit'] > 0 ? number_format($item['debit'], 2) : '-' }}</td>
                <td class="text-right">{{ $item['credit'] > 0 ? number_format($item['credit'], 2) : '-' }}</td>
            </tr>
            @endforeach
            <tr style="background-color: #E2E8F0; font-weight: bold;">
                <td colspan="3" class="text-right">TOTAL:</td>
                <td class="text-right">{{ number_format($totalDebit, 2) }}</td>
                <td class="text-right">{{ number_format($totalCredit, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
