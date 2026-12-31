<h2 id="access">Access, login &amp; roles</h2>
<h3>How to access your store</h3>
<p>Each store runs on its own domain (e.g. <code>https://demo.yourdomain.com</code>). Open <code>/login</code>, enter email and password. Registration at <code>/register</code> may be enabled — new self-registered users typically get the <strong>Cashier</strong> role.</p>
<p>From the panel sidebar, open <strong>Documentation</strong> (<code>/documentation</code>) for guides filtered to your role and plan modules.</p>

<h3>When login is blocked</h3>
<ul>
    <li>Tenant is <strong>suspended</strong> by platform admin — contact your provider</li>
    <li>Tenant is <strong>inactive</strong> or subscription/trial <strong>expired</strong></li>
    <li>Wrong email or password</li>
    <li>Two-factor enabled — complete challenge at <code>/login/two-factor-challenge</code></li>
</ul>

<h3>Default roles &amp; permissions</h3>
<table>
    <thead><tr><th>Role</th><th>Typical access</th></tr></thead>
    <tbody>
        <tr><td><strong>Administrator</strong></td><td>Everything including settings, users, roles, backup</td></tr>
        <tr><td><strong>Manager</strong></td><td>Sales, inventory, POs, reports, cash register, HR, commissions — no full settings</td></tr>
        <tr><td><strong>Cashier</strong></td><td>POS, basic sales orders, customers, cash register open/close, clock in/out</td></tr>
    </tbody>
</table>

<h3>Key permissions (examples)</h3>
<table>
    <thead><tr><th>Permission slug</th><th>Allows</th></tr></thead>
    <tbody>
        <tr><td><code>pos.access</code></td><td>Open POS screen</td></tr>
        <tr><td><code>pos.discounts</code></td><td>Apply discounts in POS</td></tr>
        <tr><td><code>pos.payments</code></td><td>Process POS payments</td></tr>
        <tr><td><code>sales-orders.create|edit|void|suspend|refund</code></td><td>Sales order lifecycle actions</td></tr>
        <tr><td><code>purchase-orders.approve|receive</code></td><td>Approve and receive POs</td></tr>
        <tr><td><code>inventory.adjust</code></td><td>Stock adjustments</td></tr>
        <tr><td><code>cash-register.open|close|view</code></td><td>Cash register session</td></tr>
        <tr><td><code>settings.manage</code></td><td>Store settings</td></tr>
        <tr><td><code>roles.manage</code></td><td>Users, roles, permissions</td></tr>
        <tr><td><code>reports.view|export</code></td><td>Reports hub</td></tr>
        <tr><td><code>accounting.view|post</code></td><td>Accounting module</td></tr>
    </tbody>
</table>
<p>Admins assign roles under <strong>Settings → Users &amp; Roles</strong>. If a menu item is missing, your role may lack permission OR your plan may not include that module.</p>
