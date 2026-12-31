<h2 id="product-warranty">Product warranty</h2>
<p><strong>URL:</strong> <code>/product-warranty</code> — requires <strong>Product Warranty</strong> sub-module under Orders.</p>

<h3>Purpose</h3>
<p>Register warranties when selling products and process returns or replacements while warranty is valid. Works with serial-tracked and standard products.</p>

<h3>Register warranty (on sale)</h3>
<ul>
    <li>Enable warranty on product (warranty period in days/months).</li>
    <li>On POS or sales order completion, warranty is registered to customer + serial (if applicable).</li>
    <li>Warranty start date = sale date; end date calculated from product warranty terms.</li>
</ul>

<h3>Warranty management — <code>/product-warranty</code></h3>
<table>
    <thead><tr><th>Action</th><th>Description</th></tr></thead>
    <tbody>
        <tr><td><strong>Search</strong></td><td>Find by customer, serial, invoice, or product</td></tr>
        <tr><td><strong>Validate</strong></td><td>Check if warranty is active (within date range)</td></tr>
        <tr><td><strong>Claim / return</strong></td><td>Process warranty return — restock or write off per policy</td></tr>
        <tr><td><strong>History</strong></td><td>View all warranty registrations and claims</td></tr>
    </tbody>
</table>

<h3>Integration with sales</h3>
<p>Refunds on warranty claims may link to sales order refund flow. Expired warranties are rejected automatically with visible status in the warranty list.</p>
