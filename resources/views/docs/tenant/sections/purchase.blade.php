<h2 id="purchase">Purchase orders</h2>
<p><strong>URL:</strong> <code>/purchase-orders</code></p>

<h3>Create PO — fields</h3>
<table>
    <thead><tr><th>Field</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td>Supplier, warehouse</td><td>Who you buy from; where stock will arrive</td></tr>
        <tr><td>Order date, expected delivery, payment due date</td><td>Scheduling; drives reminders</td></tr>
        <tr><td>Recurring / next renewal</td><td>For repeat purchase schedules</td></tr>
        <tr><td>Line items</td><td>Product, variant, quantity, unit cost, selling price, line discount %</td></tr>
        <tr><td>Order discount, shipping</td><td>Header-level adjustments</td></tr>
        <tr><td>Notes, terms</td><td>Internal and supplier-facing text</td></tr>
    </tbody>
</table>

<h3>PO workflow</h3>
<ol class="doc-steps">
    <li><strong>Create</strong> — status draft or pending</li>
    <li><strong>Approve</strong> (<code>purchase-orders.approve</code>) — if approval workflow used</li>
    <li><strong>Receive</strong> (<code>/purchase-orders/{id}/receive</code>) — enter received qty per line; add batch #, expiry, serial/IMEI — stock increases</li>
    <li><strong>Pay supplier</strong> — from PO payment section or supplier bulk payment; requires sufficient cash or bank balance</li>
    <li><strong>Return</strong> — return goods to supplier; may trigger refund</li>
</ol>

<h3>PO payment</h3>
<p>Methods: cash, card, bkash, nagad, rocket, bank_transfer, cheque. For cash, available balance comes from your open cash register session (or store cash). For bank methods, select bank account — balance validated before payment succeeds.</p>
<p><strong>Reminders:</strong> <code>/purchase-orders/reminders</code> — overdue/upcoming delivery and payment dates.</p>
