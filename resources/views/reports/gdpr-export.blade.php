<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>GDPR Subject Access Request (SAR) Dossier</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; margin: 15px; color: #333; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #334155; padding-bottom: 10px; }
        .header h1 { margin: 0 0 4px 0; color: #1E293B; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #CBD5E1; padding: 5px 6px; text-align: left; }
        th { background-color: #334155; color: white; font-weight: bold; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) { background-color: #F8FAFC; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .section-title { font-size: 12px; font-weight: bold; margin: 15px 0 6px 0; color: #0F172A; }
    </style>
</head>
<body>
    <div class="header">
        <h1>GDPR Subject Access Request (SAR) Dossier</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'ERP System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Generated on {{ date('F d, Y h:i A') }}</p>
    </div>

    <div class="section-title">1. Subject Personal Profile</div>
    <table>
        <tr>
            <th style="width: 25%;">Subject ID</th><td>{{ $customer->id }}</td>
            <th style="width: 25%;">Full Name</th><td>{{ $customer->name }}</td>
        </tr>
        <tr>
            <th>Email</th><td>{{ $customer->email ?? 'N/A' }}</td>
            <th>Phone</th><td>{{ $customer->phone ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Date of Birth</th><td>{{ $customer->date_of_birth?->format('Y-m-d') ?? 'N/A' }}</td>
            <th>Gender</th><td>{{ $customer->gender ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Address</th><td colspan="3">{{ $customer->address }}, {{ $customer->city }}, {{ $customer->state }} {{ $customer->zip_code }} {{ $customer->country }}</td>
        </tr>
        <tr>
            <th>Loyalty Tier & Points</th><td>{{ $customer->loyalty_level ?? 'Standard' }} ({{ number_format($customer->loyalty_points ?? 0) }} pts)</td>
            <th>Store Credit Balance</th><td>{{ number_format($customer->store_credit_balance ?? 0, 2) }}</td>
        </tr>
    </table>

    <div class="section-title">2. Order & Transaction History</div>
    <table>
        <thead>
            <tr>
                <th>Order Number</th>
                <th>Order Date</th>
                <th>Status</th>
                <th class="text-right">Total Amount</th>
                <th class="text-right">Paid Amount</th>
                <th class="text-right">Due Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse($customer->salesOrders as $order)
            <tr>
                <td><strong>{{ $order->order_number }}</strong></td>
                <td>{{ $order->order_date?->format('Y-m-d') }}</td>
                <td>{{ ucfirst($order->status) }}</td>
                <td class="text-right">{{ number_format($order->total_amount, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($order->paid_amount, 2) }}</td>
                <td class="text-right">{{ number_format($order->due_amount, 2) }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center">No sales orders found.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
