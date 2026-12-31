<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>General Ledger Statement</title>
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
        <h1>General Ledger Statement</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'ERP System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">
            Account: <strong>{{ $ledgerAccount ? $ledgerAccount->name : 'All Accounts' }}</strong> ({{ $ledgerAccount->code ?? 'N/A' }}) |
            Period: {{ \Carbon\Carbon::parse($date_from)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($date_to)->format('M d, Y') }}
        </p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Opening Balance:</strong> {{ number_format($openingBalance, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Total Debits:</strong> {{ number_format($totalDebits ?? 0, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Total Credits:</strong> {{ number_format($totalCredits ?? 0, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Closing Balance:</strong> {{ number_format($closingBalance, 2) }} {{ $currency ?? 'BDT' }}</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Voucher #</th>
                <th>Narration</th>
                <th class="text-right">Debit ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Credit ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Running Balance</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ \Carbon\Carbon::parse($date_from)->format('Y-m-d') }}</td>
                <td><em>OPENING</em></td>
                <td><strong>Opening Balance Brought Forward</strong></td>
                <td class="text-right">-</td>
                <td class="text-right">-</td>
                <td class="text-right font-bold">{{ number_format($openingBalance, 2) }}</td>
            </tr>
            @foreach($transactions as $tx)
            <tr>
                <td>{{ \Carbon\Carbon::parse($tx->transaction_date)->format('Y-m-d') }}</td>
                <td>{{ $tx->voucher?->voucher_number ?? 'N/A' }}</td>
                <td>{{ $tx->narration ?: 'Ledger entry' }}</td>
                <td class="text-right">{{ $tx->entry_type === 'debit' ? number_format($tx->amount, 2) : '-' }}</td>
                <td class="text-right">{{ $tx->entry_type === 'credit' ? number_format($tx->amount, 2) : '-' }}</td>
                <td class="text-right font-bold">{{ number_format($tx->running_balance, 2) }}</td>
            </tr>
            @endforeach
            <tr style="background-color: #E2E8F0; font-weight: bold;">
                <td colspan="3" class="text-right">Period Totals & Closing Balance:</td>
                <td class="text-right">{{ number_format($totalDebits ?? 0, 2) }}</td>
                <td class="text-right">{{ number_format($totalCredits ?? 0, 2) }}</td>
                <td class="text-right">{{ number_format($closingBalance, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
