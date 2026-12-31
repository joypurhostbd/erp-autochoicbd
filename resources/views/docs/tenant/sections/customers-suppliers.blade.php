<h2 id="customers-suppliers">Customers &amp; suppliers</h2>
<h3>Customers — <code>/customers</code></h3>
<table>
    <thead><tr><th>Field</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td>Name, business name, email, phone</td><td>Contact details</td></tr>
        <tr><td>Address, city, state, zip, country</td><td>Billing/shipping</td></tr>
        <tr><td>Assigned employee</td><td>Links to commission tracking</td></tr>
        <tr><td>Store credit balance</td><td>Wallet (plan module <code>store-credit</code>)</td></tr>
        <tr><td>Initial due balance</td><td>Opening balance owed by customer</td></tr>
        <tr><td>Loyalty points</td><td>Earned/redeemed (plan module <code>loyalty-points</code>)</td></tr>
    </tbody>
</table>
<p><strong>Pay due:</strong> from customer profile — single payment or bulk payment across multiple orders. Methods: cash, bank accounts, store credit.</p>
<p><strong>Store credit:</strong> <code>/store-credit</code> — add credit, debit, adjustment per customer; refund payout.</p>
<p><strong>Loyalty:</strong> configure earn/redeem rates; manual point adjustment; view history per customer.</p>

<h3>Suppliers — <code>/suppliers</code></h3>
<table>
    <thead><tr><th>Field</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td>Name, company, email, phone, tax ID</td><td>Vendor identity</td></tr>
        <tr><td>Credit limit</td><td>Maximum outstanding you allow</td></tr>
        <tr><td>Balance due</td><td>Total owed to supplier</td></tr>
    </tbody>
</table>
<p><strong>Bulk payment</strong> (<code>POST /suppliers/{id}/make-payment</code>): pay down total supplier due across open purchase orders. Select payment method (cash or bank). System validates available cash (from open register session or store cash balance) or bank balance before accepting payment.</p>
