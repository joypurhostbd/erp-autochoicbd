<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Cash Flow Statement</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; margin: 15px; color: #333; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #059669; padding-bottom: 10px; }
        .header h1 { margin: 0 0 4px 0; color: #065F46; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #CBD5E1; padding: 5px 6px; text-align: left; }
        th { background-color: #059669; color: white; font-weight: bold; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) { background-color: #F8FAFC; }
        .summary-card { margin-bottom: 12px; padding: 8px; background-color: #ECFDF5; border: 1px solid #A7F3D0; border-radius: 6px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .section-header { background-color: #F1F5F9; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Cash Flow Statement</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'ERP System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Period: {{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Opening Cash:</strong> {{ number_format($openingCash ?? 0, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Net Cash Flow:</strong> {{ number_format($netCashFlow, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Closing Cash:</strong> {{ number_format($closingCash ?? ($openingCash + $netCashFlow), 2) }} {{ $currency ?? 'BDT' }}</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Activity Category</th>
                <th class="text-right">Inflows ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Outflows ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Net Flow ({{ $currency ?? 'BDT' }})</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>1. Operating Activities</strong> (Sales Receipts & Operating Expenses)</td>
                <td class="text-right">{{ number_format($operatingActivities['inflows'], 2) }}</td>
                <td class="text-right">{{ number_format($operatingActivities['outflows'], 2) }}</td>
                <td class="text-right font-bold">{{ number_format($operatingActivities['total'], 2) }}</td>
            </tr>
            <tr>
                <td><strong>2. Investing Activities</strong> (Fixed Assets, Plant & Equipment)</td>
                <td class="text-right">{{ number_format($investingActivities['inflows'], 2) }}</td>
                <td class="text-right">{{ number_format($investingActivities['outflows'], 2) }}</td>
                <td class="text-right font-bold">{{ number_format($investingActivities['total'], 2) }}</td>
            </tr>
            <tr>
                <td><strong>3. Financing Activities</strong> (Capital Injections, Loans & Drawings)</td>
                <td class="text-right">{{ number_format($financingActivities['inflows'], 2) }}</td>
                <td class="text-right">{{ number_format($financingActivities['outflows'], 2) }}</td>
                <td class="text-right font-bold">{{ number_format($financingActivities['total'], 2) }}</td>
            </tr>
            <tr style="background-color: #E2E8F0; font-weight: bold;">
                <td colspan="3" class="text-right">NET CASH MOVEMENT:</td>
                <td class="text-right">{{ number_format($netCashFlow, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
