<h2 id="warehouses">Warehouses</h2>
<p><strong>URL:</strong> <code>/warehouses</code> — requires <code>warehouses.view</code> and Master Data module.</p>

<h3>Purpose</h3>
<p>Warehouses represent stock locations (stores, branches, godowns). Every product's quantity is tracked per warehouse. POS, sales orders, and purchase orders require a warehouse selection.</p>

<h3>Create warehouse — fields</h3>
<table>
    <thead><tr><th>Field</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><strong>Name</strong></td><td>Display name (e.g. Main Warehouse)</td></tr>
        <tr><td><strong>Code</strong></td><td>Short code (e.g. WH-001) — used in reports</td></tr>
        <tr><td><strong>Address, phone, email</strong></td><td>Contact details for the location</td></tr>
        <tr><td><strong>Is active</strong></td><td>Inactive warehouses hidden from order forms</td></tr>
        <tr><td><strong>Is default</strong></td><td>Pre-selected on new orders when applicable</td></tr>
    </tbody>
</table>

<h3>Default provisioning</h3>
<p>New tenants receive <strong>Main Warehouse</strong> (code WH-001) automatically during tenant creation.</p>

<h3>Multi-warehouse operations</h3>
<ul>
    <li>Stock ledger shows movements per warehouse.</li>
    <li>Transfers between warehouses use stock adjustments or internal transfer workflows.</li>
    <li>Reports can filter by warehouse (stock levels, sales by outlet).</li>
    <li>Shifts and cash register sessions are tied to a warehouse.</li>
</ul>
