<h2 id="settings">Settings — every section</h2>
<p><strong>Main URL:</strong> <code>/settings</code> — requires <code>settings.manage</code></p>

<h3>Store settings</h3>
<table>
    <thead><tr><th>Setting</th><th>Effect</th></tr></thead>
    <tbody>
        <tr><td>Timezone</td><td>All dates/times in panel</td></tr>
        <tr><td>Currency</td><td>Display symbol and formatting</td></tr>
        <tr><td>Default tax rate</td><td>Applied where tax is calculated</td></tr>
        <tr><td>Cash session closing time</td><td>When register sessions expire (default 12:00)</td></tr>
        <tr><td>Header clock visible</td><td>Show/hide clock in panel header</td></tr>
        <tr><td>Hide serial/batch on sales forms</td><td>Simplify sales order UI</td></tr>
        <tr><td>Date format, 24-hour clock</td><td>Display preferences</td></tr>
    </tbody>
</table>

<h3>Store profile (branding)</h3>
<p>Store logo, favicon, name, brand text, address, phone, email, website — appear on receipts and invoices.</p>

<h3>Invoice colors</h3>
<p>Customize header background, text colors, table header, accent colors for printed/PDF invoices. Reset to defaults available.</p>

<h3>Sub-pages</h3>
<table>
    <thead><tr><th>Page</th><th>Path</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td>Manager PIN</td><td><code>/settings/manager-pin</code></td><td>PIN, lock timeout, restricted POS actions, override logs</td></tr>
        <tr><td>Notifications</td><td><code>/settings/notifications</code></td><td>SMTP, Twilio; test email/SMS</td></tr>
        <tr><td>Two-factor</td><td><code>/settings/two-factor</code></td><td>TOTP setup for staff login</td></tr>
        <tr><td>Login security</td><td><code>/settings/login-security</code></td><td>Login alerts, failed attempt log</td></tr>
        <tr><td>System status</td><td><code>/settings/system-status</code></td><td>Health snapshot</td></tr>
        <tr><td>Read-only compliance</td><td><code>/settings/read-only-compliance</code></td><td>Demo mode — blocks writes (PIN to toggle)</td></tr>
        <tr><td>Backup &amp; restore</td><td><code>/settings/backup-restore</code></td><td>Download/restore tenant JSON (PIN for restore)</td></tr>
        <tr><td>Webhooks &amp; API keys</td><td><code>/settings/webhooks-api-keys</code></td><td>API keys for <code>/api/*</code>; outbound webhooks on sale events</td></tr>
        <tr><td>WooCommerce</td><td><code>/settings/woocommerce</code></td><td>Sync products/orders with WooCommerce store</td></tr>
        <tr><td>Accounting sync</td><td><code>/settings/accounting-sync</code></td><td>QuickBooks / Xero OAuth connection</td></tr>
        <tr><td>Receipt templates</td><td><code>/receipt-templates</code></td><td>POS/sales receipt layouts</td></tr>
        <tr><td>Users &amp; roles</td><td><code>/users</code>, <code>/roles</code></td><td>Staff accounts and RBAC</td></tr>
    </tbody>
</table>
