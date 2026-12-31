<h2 id="integrations">Integrations</h2>
<h3>WooCommerce</h3>
<p>Configure store URL, consumer key/secret, sync mode (manual/scheduled). Webhook URL + secret for inbound events (order created/updated/refunded, product/stock updated). Actions: test connection, sync now, disconnect.</p>

<h3>API keys</h3>
<p>Generate named keys; authenticate with <code>Authorization: Bearer {key}</code> on <code>/api/*</code> endpoints.</p>

<h3>Outbound webhooks</h3>
<p>Events: <code>sale.created</code>, <code>sale.completed</code>, <code>payment.received</code>, <code>customer.created</code>, <code>product.low_stock</code>. Configure URL and secret per webhook.</p>

<h3>Support request</h3>
<p>Submit from tenant panel — appears in Super Admin support inbox. Replies arrive as email + notification at <code>/notifications</code>.</p>
