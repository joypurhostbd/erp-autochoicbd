<h2 id="sales">Sales orders</h2>
<p><strong>URL:</strong> <code>/sales-orders</code> — for phone/wholesale orders with full lifecycle (not quick POS).</p>

<h3>Create order — fields</h3>
<table>
    <thead><tr><th>Section</th><th>Fields</th></tr></thead>
    <tbody>
        <tr><td><strong>Order info</strong></td><td>Customer, warehouse, order type (pos/online/wholesale/retail), order date, status</td></tr>
        <tr><td><strong>Line items</strong></td><td>Product, variant (if variable), quantity, unit price, line discount %, serial/IMEI, batch</td></tr>
        <tr><td><strong>Pricing</strong></td><td>Order discount (percentage or flat), shipping cost, coupon code, loyalty points used</td></tr>
        <tr><td><strong>Payment</strong></td><td>Payment type: <strong>full</strong>, <strong>partial</strong> (due), or <strong>EMI</strong>; payment method; paid amount</td></tr>
        <tr><td><strong>Notes</strong></td><td>Internal notes, customer notes</td></tr>
    </tbody>
</table>

<h3>Payment types explained</h3>
<dl>
    <dt>Full payment</dt><dd>Customer pays entire total at once. <code>paid_amount</code> equals total after discounts.</dd>
    <dt>Partial payment</dt><dd>Customer pays part now; remainder recorded as <strong>due_amount</strong>. Collect later via Make Payment.</dd>
    <dt>EMI</dt><dd>Installment plan — select EMI plan and bank; down payment at order; pay installments at <code>/emi</code>. See <a href="#emi">EMI &amp; installments</a>.</dd>
</dl>

<h3>Order statuses</h3>
<p><code>draft</code> → <code>pending</code> → <code>confirmed</code> → <code>processing</code> → <code>completed</code>. Also: <code>suspended</code>, <code>cancelled</code>, <code>voided</code>, <code>refunded</code>.</p>

<h3>Actions on order detail</h3>
<table>
    <thead><tr><th>Action</th><th>Permission</th><th>When available</th></tr></thead>
    <tbody>
        <tr><td><strong>Complete</strong></td><td><code>sales-orders.edit</code></td><td>Non-completed orders — deducts stock, records revenue</td></tr>
        <tr><td><strong>Make payment</strong></td><td><code>sales-orders.edit</code></td><td>Orders with due balance</td></tr>
        <tr><td><strong>Suspend</strong></td><td><code>sales-orders.suspend</code></td><td>Hold incomplete order</td></tr>
        <tr><td><strong>Resume</strong></td><td><code>sales-orders.edit</code></td><td>Continue suspended order</td></tr>
        <tr><td><strong>Void</strong></td><td><code>sales-orders.void</code></td><td>Cancel before/during processing</td></tr>
        <tr><td><strong>Refund</strong></td><td><code>sales-orders.refund</code></td><td>Completed orders — full, partial, or product return</td></tr>
        <tr><td><strong>Receipt / Invoice</strong></td><td>view</td><td>Print, PDF, email</td></tr>
    </tbody>
</table>

<div class="doc-callout doc-callout-info not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-circle-info text-blue-600"></i> Discounts &amp; profit</p>
    <p class="text-sm text-slate-600 mb-0">Line-item discounts and order discounts both reduce <code>total_amount</code>. Income and dashboard profit use this net total — not pre-discount item sums.</p>
</div>
