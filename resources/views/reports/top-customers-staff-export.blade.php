<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Top Customers & Staff Leaderboard</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; margin: 15px; color: #333; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #E11D48; padding-bottom: 10px; }
        .header h1 { margin: 0 0 4px 0; color: #9F1239; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #CBD5E1; padding: 5px 6px; text-align: left; }
        th { background-color: #E11D48; color: white; font-weight: bold; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) { background-color: #F8FAFC; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .section-header { background-color: #F1F5F9; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Top Customers & Sales Staff Leaderboard Report</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'ERP System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Period: {{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}</p>
    </div>

    <h3 style="margin: 10px 0 5px 0; color: #1E40AF;">Top Customers Ranking</h3>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Customer Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th class="text-right">Orders</th>
                <th class="text-right">Revenue ({{ $currency ?? 'BDT' }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($topCustomers as $rank => $c)
            <tr>
                <td class="text-center">{{ $rank + 1 }}</td>
                <td><strong>{{ $c->customer_name }}</strong></td>
                <td>{{ $c->email ?? '-' }}</td>
                <td>{{ $c->phone ?? '-' }}</td>
                <td class="text-right">{{ number_format($c->total_orders) }}</td>
                <td class="text-right font-bold">{{ number_format($c->total_revenue, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <h3 style="margin: 15px 0 5px 0; color: #065F46;">Sales Staff Performance Ranking</h3>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Sales Representative</th>
                <th>Email</th>
                <th class="text-right">Orders Handled</th>
                <th class="text-right">Revenue Generated ({{ $currency ?? 'BDT' }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($staffPerformance as $rank => $s)
            <tr>
                <td class="text-center">{{ $rank + 1 }}</td>
                <td><strong>{{ $s->staff_name }}</strong></td>
                <td>{{ $s->staff_email ?? '-' }}</td>
                <td class="text-right">{{ number_format($s->total_orders) }}</td>
                <td class="text-right font-bold">{{ number_format($s->total_revenue, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
