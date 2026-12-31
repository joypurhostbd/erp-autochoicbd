<h2 id="manager-pin">Manager PIN — protected pages</h2>
<p>Set PIN at <code>/settings/manager-pin</code>. Default on new tenant: <strong>1234</strong>.</p>

<h3>Pages requiring PIN (enter once per session)</h3>
<table>
    <thead><tr><th>Page / action</th><th>Why protected</th></tr></thead>
    <tbody>
        <tr><td>Dashboard financial KPIs</td><td>Revenue/profit visibility</td></tr>
        <tr><td>Sales orders list (amount columns)</td><td>Financial data</td></tr>
        <tr><td>Income page</td><td>Profit figures</td></tr>
        <tr><td>PDF exports (sales, purchase reports)</td><td>Sensitive exports</td></tr>
        <tr><td>GDPR customer delete</td><td>Destructive action</td></tr>
        <tr><td>Backup restore</td><td>Data replacement</td></tr>
        <tr><td>Read-only compliance toggle</td><td>System-wide write lock</td></tr>
        <tr><td>POS overrides</td><td>Discount/refund/price change/delete item beyond limits</td></tr>
    </tbody>
</table>

<h3>Configurable POS restricted actions</h3>
<p>Discount, refund, delete item, price change, force checkout, override limit — each can require PIN and is logged at <code>/settings/manager-pin/logs</code>.</p>
