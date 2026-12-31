<h2 id="plan-modules">Subscription plans &amp; modules</h2>
<p>Each tenant is assigned a plan (Basic, Pro, Enterprise, etc.) by the platform Super Admin. The plan controls which sidebar modules appear and resource limits (users, products, warehouses, monthly orders, storage).</p>

<h3>Plan behavior</h3>
<ul>
    <li><strong>Enterprise</strong> — all modules enabled automatically.</li>
    <li><strong>Other plans</strong> — only modules linked to the plan in Super Admin → Plans are visible.</li>
    <li>If a menu item is missing, check both the user role <em>and</em> the tenant plan modules.</li>
</ul>

<h3>Parent modules &amp; sub-modules</h3>
<table>
    <thead><tr><th>Parent module</th><th>Sub-modules</th><th>Description</th></tr></thead>
    <tbody>
        <tr>
            <td><strong>Master Data</strong></td>
            <td>products, product-attributes, composite-products, price-tiers, categories, customers, suppliers, warehouses, employees</td>
            <td>Core catalog, contacts, locations, and staff records</td>
        </tr>
        <tr>
            <td><strong>Orders</strong></td>
            <td>sales-orders, purchase-orders, po-reminders, cash-register, product-warranty</td>
            <td>Sales, purchases, POS, cash sessions, warranty tracking</td>
        </tr>
        <tr>
            <td><strong>Inventory</strong></td>
            <td>stock-ledger, adjustments, batches</td>
            <td>Stock movements, corrections, batch/expiry tracking</td>
        </tr>
        <tr>
            <td><strong>Reports</strong></td>
            <td>sales-reports, inventory-reports, financial-reports, customer-reports, product-reports, purchase-reports</td>
            <td>Business intelligence and exports</td>
        </tr>
        <tr>
            <td><strong>Accounting</strong></td>
            <td>chart-of-accounts, vouchers, sub-ledgers, ledger-statement, trial-balance, income-statement, balance-sheet, cash-flow, outstanding</td>
            <td>Full general-ledger accounting</td>
        </tr>
        <tr>
            <td><strong>Accounts</strong></td>
            <td>expenses, expense-categories, income, capital-amounts</td>
            <td>Operating expenses, P&amp;L income view, capital tracking</td>
        </tr>
        <tr>
            <td><strong>Marketing</strong></td>
            <td>coupons, loyalty-points, store-credit, promotions, gift-cards</td>
            <td>Discounts, loyalty, wallets, promotions, gift cards</td>
        </tr>
    </tbody>
</table>

<h3>Resource limits (typical)</h3>
<table>
    <thead><tr><th>Limit</th><th>Enforced when</th></tr></thead>
    <tbody>
        <tr><td>Max users</td><td>Creating staff accounts</td></tr>
        <tr><td>Max products</td><td>Creating products</td></tr>
        <tr><td>Max warehouses</td><td>Creating warehouses</td></tr>
        <tr><td>Max orders/month</td><td>Completing sales orders</td></tr>
        <tr><td>Storage limit</td><td>Uploading images and attachments</td></tr>
    </tbody>
</table>
