<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Customer Statement - {{ $customer->name }}</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #333; margin: 0; padding: 20px; }
        h1 { font-size: 20px; margin: 0 0 5px; color: #1a1a1a; }
        h2 { font-size: 14px; margin: 20px 0 10px; color: #1a1a1a; border-bottom: 2px solid #e5e7eb; padding-bottom: 5px; }
        .header { margin-bottom: 20px; border-bottom: 2px solid #3b82f6; padding-bottom: 15px; }
        .company-name { font-size: 24px; font-weight: bold; color: #3b82f6; margin-bottom: 5px; }
        .customer-info { margin-bottom: 15px; }
        .customer-info table { width: auto; }
        .customer-info td { padding: 2px 15px 2px 0; font-size: 12px; }
        .customer-info td:first-child { font-weight: bold; color: #6b7280; width: 100px; }
        .summary-cards { display: flex; gap: 15px; margin-bottom: 20px; }
        .summary-card { flex: 1; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; text-align: center; }
        .summary-card .label { font-size: 10px; color: #6b7280; text-transform: uppercase; margin-bottom: 4px; }
        .summary-card .value { font-size: 16px; font-weight: bold; }
        .summary-card .value.debit { color: #dc2626; }
        .summary-card .value.credit { color: #16a34a; }
        table.ledger { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.ledger th { background-color: #f3f4f6; padding: 8px 10px; text-align: left; font-size: 11px; font-weight: bold; color: #374151; border-bottom: 2px solid #d1d5db; }
        table.ledger td { padding: 6px 10px; font-size: 11px; border-bottom: 1px solid #e5e7eb; }
        table.ledger tr.opening td { background-color: #eff6ff; font-weight: bold; }
        table.ledger tr.closing td { background-color: #f9fafb; font-weight: bold; border-top: 2px solid #d1d5db; }
        table.ledger td.amount { text-align: right; font-family: monospace; }
        table.ledger td.balance { text-align: right; font-family: monospace; font-weight: bold; }
        .footer { margin-top: 30px; padding-top: 15px; border-top: 1px solid #e5e7eb; font-size: 10px; color: #9ca3af; text-align: center; }
        .text-right { text-align: right; }
        .text-red { color: #dc2626; }
        .text-green { color: #16a34a; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company-name">{{ tenant('name') ?? config('app.name', 'POS System') }}</div>
        <div style="font-size: 12px; color: #6b7280;">Customer Account Statement</div>
    </div>

    <div class="customer-info">
        <table>
            <tr><td>Customer:</td><td>{{ $customer->name }}</td></tr>
            @if($customer->business_name)<tr><td>Business:</td><td>{{ $customer->business_name }}</td></tr>@endif
            @if($customer->phone)<tr><td>Phone:</td><td>{{ $customer->phone }}</td></tr>@endif
            @if($customer->email)<tr><td>Email:</td><td>{{ $customer->email }}</td></tr>@endif
            @if($customer->address)<tr><td>Address:</td><td>{{ $customer->address }}{{ $customer->city ? ', ' . $customer->city : '' }}{{ $customer->state ? ', ' . $customer->state : '' }}</td></tr>@endif
            <tr><td>Period:</td><td>{{ $filters['date_from'] }} to {{ $filters['date_to'] }}</td></tr>
            <tr><td>Generated:</td><td>{{ now()->format('M d, Y H:i A') }}</td></tr>
        </table>
    </div>

    <div class="summary-cards">
        <div class="summary-card">
            <div class="label">Opening Balance</div>
            <div class="value">{{ number_format($openingBalance, 2) }}</div>
        </div>
        <div class="summary-card">
            <div class="label">Total Debits</div>
            <div class="value debit">{{ number_format($totalDebits, 2) }}</div>
        </div>
        <div class="summary-card">
            <div class="label">Total Credits</div>
            <div class="value credit">{{ number_format($totalCredits, 2) }}</div>
        </div>
        <div class="summary-card">
            <div class="label">Closing Balance</div>
            <div class="value">{{ number_format($closingBalance, 2) }}</div>
        </div>
    </div>

    <h2>Transaction Details</h2>
    <table class="ledger">
        <thead>
            <tr>
                <th style="width: 15%">Date</th>
                <th style="width: 12%">Type</th>
                <th style="width: 12%">Reference</th>
                <th>Description</th>
                <th style="width: 10%; text-align: right">Debit</th>
                <th style="width: 10%; text-align: right">Credit</th>
                <th style="width: 12%; text-align: right">Balance</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transactions as $index => $transaction)
            <tr class="{{ $index === 0 ? 'opening' : '' }}">
                <td>{{ $transaction->date instanceof \Carbon\Carbon ? $transaction->date->format('M d, Y') : $transaction->date }}</td>
                <td>{{ $transaction->type }}</td>
                <td style="font-family: monospace; font-size: 10px;">{{ $transaction->reference }}</td>
                <td>{{ \Str::limit($transaction->description, 60) }}</td>
                <td class="amount {{ $transaction->debit > 0 ? 'text-red' : '' }}">{{ $transaction->debit > 0 ? number_format($transaction->debit, 2) : '-' }}</td>
                <td class="amount {{ $transaction->credit > 0 ? 'text-green' : '' }}">{{ $transaction->credit > 0 ? number_format($transaction->credit, 2) : '-' }}</td>
                <td class="balance">{{ number_format($transaction->running_balance, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="closing">
                <td colspan="4" class="text-right">Totals:</td>
                <td class="amount text-red">{{ number_format($totalDebits, 2) }}</td>
                <td class="amount text-green">{{ number_format($totalCredits, 2) }}</td>
                <td class="balance">{{ number_format($closingBalance, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        <p>This is a computer-generated statement from {{ tenant('name') ?? config('app.name') }}. Generated on {{ now()->format('M d, Y H:i A') }}.</p>
    </div>
</body>
</html>
