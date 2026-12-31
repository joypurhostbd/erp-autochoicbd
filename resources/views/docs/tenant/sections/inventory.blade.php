<h2 id="inventory">Inventory</h2>
<table>
    <thead><tr><th>Feature</th><th>URL</th><th>Description</th></tr></thead>
    <tbody>
        <tr><td><strong>Stock ledger</strong></td><td><code>/stock-ledger</code></td><td>Complete history of every stock in/out (sales, PO receive, adjustments, returns)</td></tr>
        <tr><td><strong>Adjustments</strong></td><td><code>/adjustments</code></td><td>Manual corrections — damage, found stock, count differences. Requires reason/note.</td></tr>
        <tr><td><strong>Batches</strong></td><td><code>/batches</code></td><td>Batch numbers, expiry dates; expiring/expired reports</td></tr>
    </tbody>
</table>
<p>Stock increases on: PO receive, sales returns. Decreases on: sales completion, PO returns, adjustments (negative qty).</p>
