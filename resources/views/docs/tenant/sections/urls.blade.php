<h2 id="urls">Complete URL reference</h2>
@if($fullCatalog ?? false)
<p>All tenant panel paths below. Paths are relative to the tenant domain (e.g. <code>https://demo.yourdomain.com</code>).</p>

<h3>Core</h3>
<table>
    <thead><tr><th>Page</th><th>Path</th></tr></thead>
    <tbody>
        <tr><td>Login</td><td><code>/login</code></td></tr>
        <tr><td>Register</td><td><code>/register</code></td></tr>
        <tr><td>Dashboard</td><td><code>/dashboard</code></td></tr>
        <tr><td>Documentation</td><td><code>/documentation</code></td></tr>
        <tr><td>Due transactions</td><td><code>/due-transactions</code></td></tr>
        <tr><td>Notifications</td><td><code>/notifications</code></td></tr>
        <tr><td>Profile</td><td><code>/profile</code></td></tr>
        <tr><td>Audit logs</td><td><code>/audit-logs</code></td></tr>
    </tbody>
</table>

<h3>Master data</h3>
<table>
    <thead><tr><th>Page</th><th>Path</th></tr></thead>
    <tbody>
        <tr><td>Products</td><td><code>/products</code></td></tr>
        <tr><td>Product bulk upload</td><td><code>/products/bulk-upload</code></td></tr>
        <tr><td>Product attributes</td><td><code>/product-attributes</code></td></tr>
        <tr><td>Composite products</td><td><code>/composite-products</code></td></tr>
        <tr><td>Price tiers</td><td><code>/price-tiers</code></td></tr>
        <tr><td>Categories</td><td><code>/categories</code></td></tr>
        <tr><td>Brands</td><td><code>/brands</code></td></tr>
        <tr><td>Customers</td><td><code>/customers</code></td></tr>
        <tr><td>Suppliers</td><td><code>/suppliers</code></td></tr>
        <tr><td>Warehouses</td><td><code>/warehouses</code></td></tr>
        <tr><td>Employees</td><td><code>/employees</code></td></tr>
    </tbody>
</table>

<h3>Orders &amp; POS</h3>
<table>
    <thead><tr><th>Page</th><th>Path</th></tr></thead>
    <tbody>
        <tr><td>POS</td><td><code>/pos</code></td></tr>
        <tr><td>Sales orders</td><td><code>/sales-orders</code></td></tr>
        <tr><td>EMI</td><td><code>/emi</code></td></tr>
        <tr><td>Purchase orders</td><td><code>/purchase-orders</code></td></tr>
        <tr><td>PO reminders</td><td><code>/purchase-orders/reminders</code></td></tr>
        <tr><td>Product warranty</td><td><code>/product-warranty</code></td></tr>
        <tr><td>Cash register</td><td><code>/cash-register</code></td></tr>
    </tbody>
</table>

<h3>Inventory</h3>
<table>
    <thead><tr><th>Page</th><th>Path</th></tr></thead>
    <tbody>
        <tr><td>Stock ledger</td><td><code>/stock-ledger</code></td></tr>
        <tr><td>Adjustments</td><td><code>/adjustments</code></td></tr>
        <tr><td>Batches &amp; expiry</td><td><code>/batches</code></td></tr>
    </tbody>
</table>

<h3>Payments &amp; banks</h3>
<table>
    <thead><tr><th>Page</th><th>Path</th></tr></thead>
    <tbody>
        <tr><td>Banks</td><td><code>/banks</code></td></tr>
        <tr><td>Payments log</td><td><code>/payments</code></td></tr>
    </tbody>
</table>

<h3>Accounting &amp; accounts</h3>
<table>
    <thead><tr><th>Page</th><th>Path</th></tr></thead>
    <tbody>
        <tr><td>Account groups</td><td><code>/account-groups</code></td></tr>
        <tr><td>Ledger accounts</td><td><code>/ledger-accounts</code></td></tr>
        <tr><td>Sub-ledgers</td><td><code>/sub-ledgers</code></td></tr>
        <tr><td>Vouchers</td><td><code>/vouchers</code></td></tr>
        <tr><td>Accounting years</td><td><code>/accounting/years</code></td></tr>
        <tr><td>Expenses</td><td><code>/expenses</code></td></tr>
        <tr><td>Expense categories</td><td><code>/expense-categories</code></td></tr>
        <tr><td>Income</td><td><code>/income</code></td></tr>
        <tr><td>Capital amounts</td><td><code>/capital-amounts</code></td></tr>
    </tbody>
</table>

<h3>Marketing &amp; HR</h3>
<table>
    <thead><tr><th>Page</th><th>Path</th></tr></thead>
    <tbody>
        <tr><td>Coupons</td><td><code>/coupons</code></td></tr>
        <tr><td>Loyalty points</td><td><code>/loyalty-points</code></td></tr>
        <tr><td>Store credit</td><td><code>/store-credit</code></td></tr>
        <tr><td>Commission settings</td><td><code>/marketing/commission-settings</code></td></tr>
        <tr><td>Commissions</td><td><code>/commissions</code></td></tr>
        <tr><td>Shifts</td><td><code>/shifts</code></td></tr>
        <tr><td>Attendance</td><td><code>/attendance</code></td></tr>
    </tbody>
</table>

<h3>Reports &amp; settings</h3>
<table>
    <thead><tr><th>Page</th><th>Path</th></tr></thead>
    <tbody>
        <tr><td>Reports hub</td><td><code>/reports</code></td></tr>
        <tr><td>Settings</td><td><code>/settings</code></td></tr>
        <tr><td>Manager PIN</td><td><code>/settings/manager-pin</code></td></tr>
        <tr><td>Users</td><td><code>/users</code></td></tr>
        <tr><td>Roles</td><td><code>/roles</code></td></tr>
        <tr><td>Receipt templates</td><td><code>/receipt-templates</code></td></tr>
        <tr><td>WooCommerce</td><td><code>/settings/woocommerce</code></td></tr>
        <tr><td>Webhooks &amp; API keys</td><td><code>/settings/webhooks-api-keys</code></td></tr>
        <tr><td>Accounting sync</td><td><code>/settings/accounting-sync</code></td></tr>
        <tr><td>Backup &amp; restore</td><td><code>/settings/backup-restore</code></td></tr>
    </tbody>
</table>
@else
<p>Paths relative to your store domain. Rows shown only for features your role and plan allow.</p>
<table>
    <thead><tr><th>Page</th><th>Path</th></tr></thead>
    <tbody>
        <tr><td>Login</td><td><code>/login</code></td></tr>
        <tr><td>Register</td><td><code>/register</code></td></tr>
        <tr><td>Dashboard</td><td><code>/dashboard</code></td></tr>
        <tr><td>Due transactions</td><td><code>/due-transactions</code></td></tr>
        <tr><td>Notifications</td><td><code>/notifications</code></td></tr>
        <tr><td>Documentation</td><td><code>/documentation</code></td></tr>
        @hasPermission('pos.access')
        <tr><td>POS</td><td><code>/pos</code></td></tr>
        @endhasPermission
        @hasPermission('products.view')
        <tr><td>Products</td><td><code>/products</code></td></tr>
        @endhasPermission
        @hasPermission('categories.view')
        <tr><td>Categories</td><td><code>/categories</code></td></tr>
        @endhasPermission
        @hasPermission('products.view')
        <tr><td>Brands</td><td><code>/brands</code></td></tr>
        <tr><td>Product attributes</td><td><code>/product-attributes</code></td></tr>
        @endhasPermission
        @hasPermission('customers.view')
        <tr><td>Customers</td><td><code>/customers</code></td></tr>
        @endhasPermission
        @hasPermission('suppliers.view')
        <tr><td>Suppliers</td><td><code>/suppliers</code></td></tr>
        @endhasPermission
        @hasPermission('warehouses.view')
        <tr><td>Warehouses</td><td><code>/warehouses</code></td></tr>
        @endhasPermission
        @hasPermission('employees.manage')
        <tr><td>Employees</td><td><code>/employees</code></td></tr>
        @endhasPermission
        @hasPermission('sales-orders.view')
        <tr><td>Sales orders</td><td><code>/sales-orders</code></td></tr>
        <tr><td>EMI</td><td><code>/emi</code></td></tr>
        @endhasPermission
        @hasPermission('purchase-orders.view')
        <tr><td>Purchase orders</td><td><code>/purchase-orders</code></td></tr>
        <tr><td>PO reminders</td><td><code>/purchase-orders/reminders</code></td></tr>
        @endhasPermission
        @hasPermission('inventory.ledger')
        <tr><td>Stock ledger</td><td><code>/stock-ledger</code></td></tr>
        @endhasPermission
        @hasPermission('inventory.adjust')
        <tr><td>Adjustments</td><td><code>/adjustments</code></td></tr>
        @endhasPermission
        @hasPermission('inventory.view')
        <tr><td>Batches</td><td><code>/batches</code></td></tr>
        @endhasPermission
        @hasPermission('cash-register.view')
        <tr><td>Cash register</td><td><code>/cash-register</code></td></tr>
        @endhasPermission
        @hasPermission('payments.view')
        <tr><td>Banks</td><td><code>/banks</code></td></tr>
        <tr><td>Payments log</td><td><code>/payments</code></td></tr>
        @endhasPermission
        @hasAnyPermission(['accounting.view', 'accounting.post'])
        <tr><td>Vouchers</td><td><code>/vouchers</code></td></tr>
        @endhasAnyPermission
        @hasAnyPermission(['accounting.view', 'accounting.post'])
        @canModule('expenses')
        <tr><td>Expenses</td><td><code>/expenses</code></td></tr>
        @endcanModule
        @canModule('income')
        <tr><td>Income</td><td><code>/income</code></td></tr>
        @endcanModule
        @endhasAnyPermission
        @canModule('coupons')
        @hasPermission('coupons.view')
        <tr><td>Coupons</td><td><code>/coupons</code></td></tr>
        @endhasPermission
        @endcanModule
        @hasPermission('employees.manage')
        <tr><td>Commissions</td><td><code>/commissions</code></td></tr>
        @endhasPermission
        @hasPermission('shifts.view')
        <tr><td>Shifts</td><td><code>/shifts</code></td></tr>
        @endhasPermission
        @hasPermission('employees.manage')
        <tr><td>Attendance</td><td><code>/attendance</code></td></tr>
        @endhasPermission
        @hasPermission('reports.view')
        <tr><td>Reports</td><td><code>/reports</code></td></tr>
        @endhasPermission
        <tr><td>Audit logs</td><td><code>/audit-logs</code></td></tr>
        @hasPermission('settings.manage')
        <tr><td>Settings</td><td><code>/settings</code></td></tr>
        @endhasPermission
        <tr><td>Profile</td><td><code>/profile</code></td></tr>
    </tbody>
</table>
@endif
