<h2 id="marketing">Marketing &amp; loyalty</h2>
<p>Requires <strong>Marketing</strong> parent module on the tenant plan. Individual sub-modules (coupons, loyalty, etc.) may be enabled per plan.</p>

<h3>Coupons — <code>/coupons</code></h3>
<p>Requires <code>coupons.view</code>. Create discount codes for POS and sales orders.</p>
<table>
    <thead><tr><th>Field</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><strong>Code &amp; name</strong></td><td>Customer-facing promo code</td></tr>
        <tr><td><strong>Type</strong></td><td>Percentage or fixed amount off</td></tr>
        <tr><td><strong>Discount value</strong></td><td>% or flat amount</td></tr>
        <tr><td><strong>Minimum purchase / qty</strong></td><td>Eligibility thresholds</td></tr>
        <tr><td><strong>Maximum discount</strong></td><td>Cap on percentage discounts</td></tr>
        <tr><td><strong>Usage limits</strong></td><td>Total uses and per-customer limits</td></tr>
        <tr><td><strong>Valid dates</strong></td><td>Start and end date/time</td></tr>
        <tr><td><strong>Categories / products</strong></td><td>Include or exclude specific catalog items</td></tr>
        <tr><td><strong>Customer groups</strong></td><td>Restrict to wholesale, VIP, etc.</td></tr>
        <tr><td><strong>First order only</strong></td><td>New customer acquisition promos</td></tr>
        <tr><td><strong>Loyalty only</strong></td><td>Require loyalty membership to redeem</td></tr>
    </tbody>
</table>
<p>Analytics: redemption count, revenue impact, performance by period.</p>

<h3>Loyalty points — <code>/loyalty-points</code></h3>
<p>Customer earns points on qualifying purchases; redeem at POS or sales orders for discounts.</p>
<ul>
    <li><strong>Overview</strong> — program settings, earn rate, redemption rate, minimum redeem.</li>
    <li><strong>Customer balances</strong> — per-customer point history and adjustments.</li>
    <li><strong>Rules</strong> — category/product multipliers, expiry policy.</li>
</ul>

<h3>Store credit — <code>/store-credit</code></h3>
<p>Customer wallet balance usable as payment method at POS.</p>
<ul>
    <li>Issue credit from refunds, promotions, or manual top-up.</li>
    <li>Deduct on sale when customer selects store credit tender.</li>
    <li>View transaction history per customer.</li>
</ul>

<h3>Promotions — <code>/promotions</code></h3>
<p>Automatic discounts without coupon codes — e.g. buy X get Y, category-wide sales, time-limited offers. Applied at cart calculation when conditions match.</p>

<h3>Gift cards — <code>/gift-cards</code></h3>
<p>Issue prepaid gift cards with unique codes. Redeem partial or full balance at POS. Track issuance, redemption, and remaining balance.</p>
