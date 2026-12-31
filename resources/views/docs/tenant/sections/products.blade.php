<h2 id="products">Products &amp; catalog</h2>
<p><strong>URL:</strong> <code>/products</code></p>

<h3>Product types</h3>
<table>
    <thead><tr><th>Type</th><th>When to use</th><th>Stock tracking</th></tr></thead>
    <tbody>
        <tr><td><strong>Simple</strong></td><td>Single SKU item (e.g. one water bottle)</td><td>Per product per warehouse</td></tr>
        <tr><td><strong>Variable</strong></td><td>Size/color/box variants (e.g. T-shirt S/M/L)</td><td>Per variant per warehouse</td></tr>
        <tr><td><strong>Composite</strong></td><td>Bundle of other products</td><td>Components deducted on sale</td></tr>
        <tr><td><strong>Service</strong></td><td>Non-stock service line</td><td>No inventory</td></tr>
    </tbody>
</table>

<h3>Create product — field reference</h3>
<table>
    <thead><tr><th>Field</th><th>Explanation</th></tr></thead>
    <tbody>
        <tr><td><strong>Name</strong></td><td>Display name (required)</td></tr>
        <tr><td><strong>SKU</strong></td><td>Stock keeping unit code (required, unique)</td></tr>
        <tr><td><strong>Barcode</strong></td><td>Scannable barcode for POS search</td></tr>
        <tr><td><strong>Category</strong></td><td>Product category for filtering and reports</td></tr>
        <tr><td><strong>Brand</strong></td><td>Brand name (also manage at <code>/brands</code>)</td></tr>
        <tr><td><strong>Product type</strong></td><td>simple / variable / composite / service</td></tr>
        <tr><td><strong>Cost price</strong></td><td>Purchase cost — used for profit/COGS</td></tr>
        <tr><td><strong>Selling price</strong></td><td>Default sale price</td></tr>
        <tr><td><strong>Unit</strong></td><td>pcs, kg, g, l, ml, m, cm, box, pack</td></tr>
        <tr><td><strong>Warehouse</strong></td><td>Initial stock location</td></tr>
        <tr><td><strong>Stock quantity</strong></td><td>Opening stock when creating</td></tr>
        <tr><td><strong>Min stock level</strong></td><td>Triggers low-stock alerts on dashboard</td></tr>
        <tr><td><strong>Inventory method</strong></td><td>fifo, lifo, or average — affects batch costing</td></tr>
        <tr><td><strong>Track inventory</strong></td><td>Enable/disable stock tracking</td></tr>
        <tr><td><strong>Track batch</strong></td><td>Enable batch numbers and expiry dates</td></tr>
        <tr><td><strong>Serial numbers</strong></td><td>For IMEI/serial tracked items — enter one per unit</td></tr>
        <tr><td><strong>Image</strong></td><td>Product photo for POS and catalog</td></tr>
        <tr><td><strong>Description, warranty</strong></td><td>Additional details</td></tr>
    </tbody>
</table>

<h3>Variable products</h3>
<ol class="doc-steps">
    <li>Define attributes at <code>/product-attributes</code> (e.g. Size: S, M, L or Box: 12pcs).</li>
    <li>Create product with type <strong>Variable</strong> and select attribute groups.</li>
    <li>Generate variants — each variant has own SKU, prices, and stock.</li>
    <li>Manage variants at <code>/products/{id}/variants</code>.</li>
</ol>
<p>At POS and sales orders, you must select the correct variant before adding to cart.</p>

<h3>Bulk upload</h3>
<p><code>/products/bulk-upload</code> — CSV with columns: <code>name</code>, <code>sku</code> (required); optional: barcode, category_name, description, warranty, cost_price, selling_price, unit, stock_quantity, min_stock_level, is_active, warehouse_name. Max 500 stock units per row. Download template from the page.</p>

<h3>Other catalog pages</h3>
<ul>
    <li><strong>Categories</strong> — <code>/categories</code></li>
    <li><strong>Brands</strong> — <code>/brands</code></li>
    <li><strong>Composite products</strong> — <code>/composite-products</code> (bundle definition)</li>
    <li><strong>Price tiers</strong> — <code>/price-tiers</code> (plan module) — quantity/customer-group pricing</li>
</ul>
<p>Multi-location stock is covered in <a href="#warehouses">Warehouses</a>.</p>
