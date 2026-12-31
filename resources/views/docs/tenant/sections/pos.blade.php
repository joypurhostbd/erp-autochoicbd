<h2 id="pos">Point of Sale (POS)</h2>
<p><strong>URL:</strong> <code>/pos</code> — requires <code>pos.access</code></p>

<h3>Before you start</h3>
<ul>
    <li>If your role requires it, <strong>open cash register</strong> first (<code>/cash-register</code>).</li>
    <li>Select correct <strong>warehouse/outlet</strong> — stock shown is for that location only.</li>
</ul>

<h3>Step-by-step sale</h3>
<ol class="doc-steps">
    <li><strong>Select customer</strong> — search existing or use Walk-in; optional quick-create modal.</li>
    <li><strong>Add products</strong> — search by name, SKU, barcode, or serial/IMEI. For variable products, pick variant in modal.</li>
    <li><strong>Adjust lines</strong> — quantity, line discount %, price override (may require Manager PIN).</li>
    <li><strong>Serial/batch</strong> — enter or scan serial numbers for tracked items; batches assigned automatically (FIFO/LIFO).</li>
    <li><strong>Order discounts</strong> — percentage or flat order discount; coupon code; loyalty points redemption.</li>
    <li><strong>Payment</strong> — enter amounts per payment method row (cash, each active bank, store credit wallet). Cash receive and change calculated automatically. EMI option: select plan + down payment.</li>
    <li><strong>Complete &amp; print</strong> — creates completed sales order, deducts stock, prints receipt. Optional email/SMS receipt.</li>
</ol>

<h3>POS payment methods</h3>
<p>Cash, card, mobile wallets (nagad, etc.), each configured bank account, store credit (customer wallet), mixed tenders, due/credit (customer owes remainder).</p>

<h3>POS actions</h3>
<table>
    <thead><tr><th>Button</th><th>Effect</th></tr></thead>
    <tbody>
        <tr><td><strong>Complete &amp; Print</strong></td><td>Finalize sale</td></tr>
        <tr><td><strong>Void</strong></td><td>Clear current cart without saving</td></tr>
        <tr><td><strong>Exit</strong></td><td>Return to dashboard</td></tr>
    </tbody>
</table>
