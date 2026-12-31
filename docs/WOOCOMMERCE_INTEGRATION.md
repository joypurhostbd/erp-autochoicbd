# WooCommerce Integration Guide

This guide explains how to connect WooCommerce with this POS system, test the connection, configure webhooks, and troubleshoot common issues.

## Access the integration page

- Local: `http://demo.localhost:8000/settings/woocommerce`
- Live: `https://your-tenant-domain/settings/woocommerce`

## Prerequisites

- WordPress + WooCommerce is installed and active.
- Your WooCommerce store URL is reachable from the POS server.
- You have WooCommerce admin access.
- You are logged in to the correct tenant in POS.

## Step 1: Create WooCommerce REST API keys

In WooCommerce admin:

1. Go to `WooCommerce -> Settings -> Advanced -> REST API`.
2. Click **Add key**.
3. Set permissions to **Read/Write**.
4. Save and copy:
   - Consumer Key (`ck_...`)
   - Consumer Secret (`cs_...`)

## Step 2: Save credentials in POS

Open `Settings -> WooCommerce` and fill:

- **Store URL** (example: `https://yourstore.com`)
- **Consumer Key**
- **Consumer Secret**
- **Sync mode** (`manual`, `realtime`, or `scheduled`)
- **Enable WooCommerce integration** checked

Click **Save credentials**.

Notes:

- A webhook secret is generated automatically on save.
- If credentials are already saved, leaving key/secret blank keeps existing values.

## Step 3: Configure WooCommerce webhooks

On the POS WooCommerce settings page, copy the **Webhook endpoint URL**.

In WooCommerce:

1. Go to `WooCommerce -> Settings -> Advanced -> Webhooks`.
2. Add webhook(s) with:
   - Status: **Active**
   - Delivery URL: POS webhook endpoint
   - Secret: same secret generated in POS
   - API Version: **WP REST API Integration v3**

Recommended events:

- `order.created`
- `order.updated`
- `order.refunded`
- `product.updated`
- `stock.updated`

## Supported app routes

- Settings page: `GET /settings/woocommerce`
- Save credentials: `POST /settings/woocommerce/credentials`
- Test connection: `POST /settings/woocommerce/test`
- Manual sync: `POST /settings/woocommerce/sync`
- Re-sync order by ID: `POST /settings/woocommerce/resync-order`
- Disconnect: `POST /settings/woocommerce/disconnect`
- Webhook receiver: `POST /integrations/woocommerce/webhook`

## Step 4: Test and first sync

From POS WooCommerce settings page:

1. Click **Test connection**.
2. Click **Sync now**.
3. Check **Recent sync activity** and **Webhook event history**.

## Data mapping behavior

### Order import

- Orders are fetched from WooCommerce API: `/wp-json/wc/v3/orders`.
- Imported orders are linked in `woocommerce_order_syncs`.

### Product matching

Line items are matched in this order:

1. SKU
2. Product name

If no product match is found, that line item fails and sync may become partial.

### Customer matching

Customers are matched in this order:

1. Billing email
2. Billing phone
3. Create new customer if no match

### Status mapping

- `pending`, `on-hold` -> POS pending
- `processing` -> POS processing
- `completed` -> POS completed
- `cancelled`, `failed` -> POS cancelled
- `refunded` -> POS refunded

## Localhost webhook note

WooCommerce cannot call `localhost` directly from the internet.

For local webhook testing, expose local URL with a tunnel:

- `ngrok` or `cloudflared`

Then use tunnel URL as webhook delivery host.

Example:

- App URL: `http://demo.localhost:8000`
- Tunnel URL: `https://xxxx.ngrok-free.app`
- Webhook delivery: `https://xxxx.ngrok-free.app/integrations/woocommerce/webhook`

## Troubleshooting

### 1) Works locally but not on live

- Deploy latest code to server.
- Clear Laravel caches:
  - `php artisan optimize:clear`
  - `php artisan view:clear`
- Restart PHP-FPM/Apache (for OPcache refresh).
- Confirm live file has latest WooCommerce view/controller code.

### 2) "Attempt to read property ... on null"

- Usually means no WooCommerce config row exists yet, or old cached view/code is loaded.
- Save credentials once, and clear caches on server.

### 3) Webhook 401 invalid signature

- Ensure WooCommerce webhook secret matches POS stored secret exactly.
- Verify no extra spaces.
- Confirm webhook request reaches correct tenant URL.

### 4) Connection test fails

- Verify store URL is correct and reachable.
- Confirm Consumer Key/Secret are valid and active.
- Check WordPress firewall/security plugin blocks.
- Confirm WooCommerce REST API is enabled.

### 5) Partial sync

- Usually product matching issue (SKU/name mismatch).
- Align product SKU/name between WooCommerce and POS.

## Operational tips

- Keep product SKUs consistent across systems.
- Start with manual sync before enabling scheduled/realtime flows.
- Monitor webhook event history for repeated failures.
- Re-sync specific failed orders using Woo order ID.
