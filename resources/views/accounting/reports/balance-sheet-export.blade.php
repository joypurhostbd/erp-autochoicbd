<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Balance Sheet Report</title>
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
        <h1>Balance Sheet Statement</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'ERP System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">As of {{ \Carbon\Carbon::parse($date)->format('F d, Y') }}</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Total Assets:</strong> {{ number_format($totalAssets, 2) }} {{ $currency }}</td>
                <td style="border: none;"><strong>Total Liabilities:</strong> {{ number_format($totalLiabilities, 2) }} {{ $currency }}</td>
                <td style="border: none;"><strong>Total Equity:</strong> {{ number_format($totalEquity, 2) }} {{ $currency }}</td>
                <td style="border: none;"><strong>Liabilities + Equity:</strong> {{ number_format($totalLiabilitiesAndEquity, 2) }} {{ $currency }}</td>
                <td style="border: none;"><strong>Status:</strong> {{ $isBalanced ? 'BALANCED' : 'UNBALANCED' }}</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Classification</th>
                <th>Account Name</th>
                <th class="text-right">Amount ({{ $currency }})</th>
            </tr>
        </thead>
        <tbody>
            <tr style="background-color: #EFF6FF; font-weight: bold;"><td colspan="3">1. ASSETS</td></tr>
            @foreach($assets as $asset)
            <tr>
                <td>{{ $asset['account']?->accountGroup?->name ?? $asset['group'] }}</td>
                <td>{{ $asset['account']?->name ?? $asset['name'] }}</td>
                <td class="text-right">{{ number_format($asset['amount'], 2) }}</td>
            </tr>
            @endforeach
            <tr style="background-color: #DBEAFE; font-weight: bold;"><td colspan="2">TOTAL ASSETS</td><td class="text-right">{{ number_format($totalAssets, 2) }}</td></tr>

            <tr style="background-color: #FEF3C7; font-weight: bold;"><td colspan="3">2. LIABILITIES</td></tr>
            @foreach($liabilities as $liab)
            <tr>
                <td>{{ $liab['account']?->accountGroup?->name ?? $liab['group'] }}</td>
                <td>{{ $liab['account']?->name ?? $liab['name'] }}</td>
                <td class="text-right">{{ number_format($liab['amount'], 2) }}</td>
            </tr>
            @endforeach
            <tr style="background-color: #FDE68A; font-weight: bold;"><td colspan="2">TOTAL LIABILITIES</td><td class="text-right">{{ number_format($totalLiabilities, 2) }}</td></tr>

            <tr style="background-color: #F3E8FF; font-weight: bold;"><td colspan="3">3. EQUITY</td></tr>
            @foreach($equity as $eq)
            <tr>
                <td>{{ $eq['account']?->accountGroup?->name ?? $eq['group'] }}</td>
                <td>{{ $eq['account']?->name ?? $eq['name'] }}</td>
                <td class="text-right">{{ number_format($eq['amount'], 2) }}</td>
            </tr>
            @endforeach
            <tr style="background-color: #E9D5FF; font-weight: bold;"><td colspan="2">TOTAL EQUITY</td><td class="text-right">{{ number_format($totalEquity, 2) }}</td></tr>
        </tbody>
    </table>

    <div style="margin-top: 15px; font-size: 8px; color: #64748B; border-top: 1px solid #E2E8F0; padding-top: 6px;">
        <em>Note: Prepared in accordance with standard ERP accounting principles (IFRS IAS 1 / GAAP). Operating expenses are recognized in the Profit &amp; Loss Statement and incorporated into Equity via Retained Earnings.</em>
    </div>
</body>
</html>
