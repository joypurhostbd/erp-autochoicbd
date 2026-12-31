@extends($docLayout ?? 'docs.layout')

@section('title', 'Database Schema Reference')
@section('doc_heading', 'Database Schema & Relationships')
@section('doc_subheading', 'Complete reference for the central platform database and per-tenant store databases — table inventory, grouping, foreign keys, and how data flows between entities.')
@section('doc_icon', 'fa-database')
@section('doc_badge', 'Technical Reference')

@section('doc_meta')
<div class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white shadow-sm text-sm">
    <i class="fa-solid fa-table text-brand"></i>
    <span class="text-slate-600"><strong class="text-slate-900">~30</strong> central tables</span>
</div>
<div class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white shadow-sm text-sm">
    <i class="fa-solid fa-table text-brand"></i>
    <span class="text-slate-600"><strong class="text-slate-900">~86</strong> tenant tables each</span>
</div>
@endsection

@section('sidebar')
<a href="#overview">Overview</a>
<a href="#architecture">Architecture</a>
<a href="#cross-db">Cross-database links</a>
<a href="#central-tables">Central table list</a>
<a href="#central-relations">Central relationships</a>
<a href="#tenant-tables">Tenant table list</a>
<a href="#tenant-relations">Tenant relationships</a>
<a href="#domain-diagrams">Domain diagrams</a>
<a href="#migrations">Migration paths</a>
<a href="#inspect">Inspect live schema</a>
@endsection

@section('doc_body')
<div class="doc-callout doc-callout-info not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-circle-info text-blue-600"></i> Direct URL</p>
    <p class="text-sm text-slate-600 mb-0">This page: <code>/docs/database</code> on the central domain. Table counts may vary slightly if migrations have been added since this document was written — use <code>php artisan db:structure</code> for live counts.</p>
</div>

<h2 id="overview">Overview</h2>
<p>maccpro uses a <strong>database-per-tenant</strong> model powered by <strong>stancl/tenancy</strong>:</p>
<table>
    <thead><tr><th>Database</th><th>Connection</th><th>Naming</th><th>Contents</th></tr></thead>
    <tbody>
        <tr><td><strong>Central</strong></td><td><code>central</code></td><td><code>DB_DATABASE</code> in <code>.env</code> (e.g. <code>multi-pos</code>)</td><td>Platform: tenants, domains, plans, modules, invoices, Super Admin users</td></tr>
        <tr><td><strong>Tenant</strong></td><td>Dynamic per request</td><td><code>tenant</code> + tenant ID (e.g. <code>tenantdemo</code>)</td><td>Store data: products, orders, stock, accounting, employees, settings</td></tr>
    </tbody>
</table>
<p>There are <strong>no foreign keys</strong> between central and tenant databases. Links are logical — e.g. central <code>tenants.id</code> matches tenant DB name suffix and appears as <code>tenant_id</code> string column inside many tenant tables for indexing.</p>

<h2 id="architecture">Architecture</h2>
<pre><code>┌─────────────────────────────────────────────────────────────┐
│                    CENTRAL DATABASE                          │
│  tenants ──┬── domains                                      │
│            ├── invoices (tenant_id nullable until paid)       │
│            └── (logical) ──────────────────────────────┐    │
│  plans ──── plan_module ──── modules                     │    │
│  users (super admin)                                     │    │
│  support_requests, super_admin_audit_logs, ...           │    │
└──────────────────────────────────────────────────────────│────┘
                                                           │
                    One PostgreSQL database per tenant     │
                                                           ▼
┌─────────────────────────────────────────────────────────────┐
│              TENANT DATABASE (e.g. tenantdemo)               │
│  users ── user_role ── roles ── role_permission ── perms  │
│  warehouses, categories, products, product_variants, ...   │
│  customers, suppliers, employees                          │
│  sales_orders ── sales_order_items ── payments            │
│  purchase_orders ── purchase_order_items ── payments        │
│  stock_ledgers, batches, product_serials                  │
│  account_groups ── ledger_accounts ── vouchers ── ledger_tx │
│  settings, banks, cash_register_sessions, ...             │
└─────────────────────────────────────────────────────────────┘</code></pre>

<h3>Tenant provisioning pipeline</h3>
<ol class="doc-steps">
    <li>Row inserted in central <code>tenants</code> + <code>domains</code>.</li>
    <li>PostgreSQL creates database <code>tenant{id}</code>.</li>
    <li>Migrations from <code>database/migrations/tenant/</code> run.</li>
    <li><code>PermissionSeeder</code> + admin user created in tenant DB.</li>
</ol>

<h2 id="cross-db">Cross-database logical links</h2>
<p>These relationships are enforced in application code, not SQL foreign keys:</p>
<table>
    <thead><tr><th>Central table.column</th><th>Links to</th><th>How</th></tr></thead>
    <tbody>
        <tr><td><code>domains.tenant_id</code></td><td><code>tenants.id</code></td><td>FK — which tenant owns this hostname</td></tr>
        <tr><td><code>invoices.tenant_id</code></td><td><code>tenants.id</code></td><td>Set after tenant created or for billing before create</td></tr>
        <tr><td><code>support_requests.tenant_id</code></td><td><code>tenants.id</code></td><td>Ticket from tenant panel</td></tr>
        <tr><td><code>tenants.id</code></td><td>Tenant DB name</td><td>Database named <code>tenant</code> + ID</td></tr>
        <tr><td><code>tenants.data</code> (JSON)</td><td>Tenant <code>users</code></td><td>Stores admin email/password reference for provisioning</td></tr>
        <tr><td><code>plans.slug</code></td><td><code>tenants.plan</code> (in data JSON)</td><td>Subscription tier; drives module access via <code>plan_module</code></td></tr>
        <tr><td><code>plan_module</code></td><td><code>modules</code> + <code>plans</code></td><td>Which features each plan includes</td></tr>
    </tbody>
</table>

<h2 id="central-tables">Central database — all tables</h2>
<p>Migrations: <code>database/migrations/</code>. Typical count: <strong>30 tables</strong>.</p>

<h3>Platform core</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>tenants</code></td><td>Tenant registry — ID (PK string), JSON <code>data</code> (plan, limits, admin info, dates), suspension flags, contact fields</td></tr>
        <tr><td><code>domains</code></td><td>Hostname → <code>tenant_id</code> mapping for stancl tenancy bootstrap</td></tr>
        <tr><td><code>tenant_user_impersonation_tokens</code></td><td>Stancl package tokens for user impersonation</td></tr>
        <tr><td><code>plans</code></td><td>Subscription plans — price, billing period, resource limits, trial days</td></tr>
        <tr><td><code>modules</code></td><td>Feature modules tree — parent_id, slug, category, is_core, actions</td></tr>
        <tr><td><code>plan_module</code></td><td>Pivot: which modules belong to which plan</td></tr>
        <tr><td><code>invoices</code></td><td>Platform billing invoices for tenant onboarding/subscription — <code>tenant_id</code> nullable until provisioned</td></tr>
        <tr><td><code>support_requests</code></td><td>Support tickets submitted from tenant stores</td></tr>
    </tbody>
</table>

<h3>Super Admin users &amp; audit</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>users</code></td><td>Central users — Super Admin accounts (<code>is_super_admin</code>), 2FA columns</td></tr>
        <tr><td><code>super_admin_audit_logs</code></td><td>Audit trail of Super Admin write actions</td></tr>
        <tr><td><code>super_admin_roles</code></td><td>Super Admin RBAC roles (optional)</td></tr>
        <tr><td><code>super_admin_permissions</code></td><td>Super Admin permission definitions</td></tr>
        <tr><td><code>super_admin_role_permissions</code></td><td>Role ↔ permission pivot</td></tr>
        <tr><td><code>super_admin_user_roles</code></td><td>User ↔ role pivot</td></tr>
        <tr><td><code>super_admin_notifications</code></td><td>Super Admin notification records</td></tr>
        <tr><td><code>password_reset_tokens</code></td><td>Password reset tokens for central users</td></tr>
        <tr><td><code>personal_access_tokens</code></td><td>Sanctum API tokens</td></tr>
    </tbody>
</table>

<h3>Settings &amp; framework</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>settings</code></td><td>Central key-value settings (legacy/alternate)</td></tr>
        <tr><td><code>system_settings</code></td><td>Platform system settings</td></tr>
        <tr><td><code>categories</code></td><td>Central categories (legacy/shared data if used)</td></tr>
        <tr><td><code>currencies</code></td><td>Currency reference data</td></tr>
        <tr><td><code>chats</code>, <code>messages</code>, <code>leads</code></td><td>CRM/chat module tables (if enabled on central)</td></tr>
        <tr><td><code>sessions</code></td><td>Central session storage when <code>SESSION_DRIVER=database</code></td></tr>
        <tr><td><code>cache</code>, <code>cache_locks</code></td><td>Database cache when <code>CACHE_STORE=database</code></td></tr>
        <tr><td><code>jobs</code>, <code>job_batches</code>, <code>failed_jobs</code></td><td>Queue workers when <code>QUEUE_CONNECTION=database</code></td></tr>
        <tr><td><code>migrations</code></td><td>Laravel migration history</td></tr>
    </tbody>
</table>

<h2 id="central-relations">Central database — relationships</h2>
<table>
    <thead><tr><th>From</th><th>To</th><th>Relationship</th></tr></thead>
    <tbody>
        <tr><td><code>domains.tenant_id</code></td><td><code>tenants.id</code></td><td>Many domains → one tenant (usually one domain per tenant)</td></tr>
        <tr><td><code>plan_module.plan_id</code></td><td><code>plans.id</code></td><td>Many modules per plan</td></tr>
        <tr><td><code>plan_module.module_id</code></td><td><code>modules.id</code></td><td>Many plans per module</td></tr>
        <tr><td><code>modules.parent_id</code></td><td><code>modules.id</code></td><td>Self-referential tree (up to 3 levels)</td></tr>
        <tr><td><code>invoices.tenant_id</code></td><td><code>tenants.id</code></td><td>Logical — invoice for a tenant (nullable during pending create)</td></tr>
        <tr><td><code>invoices.created_by</code></td><td><code>users.id</code></td><td>Super Admin who created invoice</td></tr>
        <tr><td><code>support_requests.tenant_id</code></td><td><code>tenants.id</code></td><td>Ticket originating tenant</td></tr>
        <tr><td><code>tenants.parent_tenant_id</code></td><td><code>tenants.id</code></td><td>Optional parent for duplicated/franchise stores</td></tr>
    </tbody>
</table>

<h2 id="tenant-tables">Tenant database — all tables</h2>
<p>Migrations: <code>database/migrations/tenant/</code>. Typical count: <strong>86 tables</strong> per tenant.</p>

<h3>Auth, RBAC &amp; framework (9)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>users</code></td><td>Store staff logins — linked to employees optionally; 2FA columns</td></tr>
        <tr><td><code>roles</code></td><td>Admin, Manager, Cashier, custom roles</td></tr>
        <tr><td><code>permissions</code></td><td>Granular permission slugs (pos.access, sales-orders.refund, …)</td></tr>
        <tr><td><code>role_permission</code></td><td>Role ↔ permission pivot</td></tr>
        <tr><td><code>user_role</code></td><td>User ↔ role pivot</td></tr>
        <tr><td><code>sessions</code></td><td>Staff session storage</td></tr>
        <tr><td><code>password_reset_tokens</code></td><td>Password reset</td></tr>
        <tr><td><code>migrations</code></td><td>Migration history</td></tr>
        <tr><td><code>notifications</code></td><td>Laravel database notifications (legacy channel)</td></tr>
    </tbody>
</table>

<h3>Master data (15)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>categories</code></td><td>Product categories — <code>parent_id</code> self-FK for hierarchy</td></tr>
        <tr><td><code>brands</code></td><td>Product brands</td></tr>
        <tr><td><code>warehouses</code></td><td>Stock locations / outlets</td></tr>
        <tr><td><code>products</code></td><td>Product catalog — <code>category_id</code>, <code>warehouse_id</code>, pricing, stock flags</td></tr>
        <tr><td><code>product_variants</code></td><td>Variable product SKUs — <code>product_id</code>, <code>warehouse_id</code></td></tr>
        <tr><td><code>product_attributes</code></td><td>Attribute definitions (Size, Color, …)</td></tr>
        <tr><td><code>product_attribute_values</code></td><td>Values per attribute — <code>attribute_id</code></td></tr>
        <tr><td><code>product_variant_attribute_value</code></td><td>Pivot: variant ↔ attribute value</td></tr>
        <tr><td><code>product_price_tiers</code></td><td>Quantity/tier pricing — <code>product_id</code></td></tr>
        <tr><td><code>composite_products</code></td><td>Bundle header — <code>product_id</code></td></tr>
        <tr><td><code>composite_product_items</code></td><td>Bundle components — composite + product + optional variant</td></tr>
        <tr><td><code>customers</code></td><td>Customer CRM — credit, due, loyalty, assigned employee</td></tr>
        <tr><td><code>suppliers</code></td><td>Vendor master — credit limit, balance due</td></tr>
        <tr><td><code>employees</code></td><td>HR records — may link to <code>users</code></td></tr>
        <tr><td><code>coupons</code></td><td>Discount codes and promotion rules</td></tr>
    </tbody>
</table>

<h3>Inventory (4)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>batches</code></td><td>Batch/lot tracking — expiry, qty per product/warehouse</td></tr>
        <tr><td><code>product_serials</code></td><td>Serial/IMEI units — <code>product_id</code>, <code>warehouse_id</code>, <code>batch_id</code></td></tr>
        <tr><td><code>stock_ledgers</code></td><td>Every stock movement — polymorphic <code>reference_type/id</code></td></tr>
        <tr><td><code>product_warranties</code></td><td>Warranty registrations — links product, sales order, customer, supplier</td></tr>
    </tbody>
</table>

<h3>Sales (5)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>sales_orders</code></td><td>Sales header — customer, warehouse, totals, payment, EMI, coupon</td></tr>
        <tr><td><code>sales_order_items</code></td><td>Line items — product, variant, qty, discounts, serials</td></tr>
        <tr><td><code>sales_order_refunds</code></td><td>Refund records — <code>sales_order_id</code></td></tr>
        <tr><td><code>payments</code></td><td>Customer payments — <code>sales_order_id</code>, optional <code>bank_id</code>, <code>emi_installment_id</code></td></tr>
        <tr><td><code>receipt_templates</code></td><td>Printable receipt layouts</td></tr>
    </tbody>
</table>

<h3>Purchasing (7)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>purchase_orders</code></td><td>PO header — supplier, warehouse, totals, due dates</td></tr>
        <tr><td><code>purchase_order_items</code></td><td>PO lines — product, variant, qty, costs</td></tr>
        <tr><td><code>purchase_order_payments</code></td><td>Payments to supplier — <code>purchase_order_id</code></td></tr>
        <tr><td><code>purchase_order_returns</code></td><td>Return header — <code>purchase_order_id</code></td></tr>
        <tr><td><code>purchase_order_return_items</code></td><td>Returned lines — return, PO item, product</td></tr>
        <tr><td><code>purchase_order_refunds</code></td><td>Supplier refunds — PO, return, optional bank</td></tr>
        <tr><td><code>po_reminders</code></td><td>Payment/delivery reminder log — <code>purchase_order_id</code></td></tr>
    </tbody>
</table>

<h3>Cash, banks &amp; registers (4)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>cash_register_sessions</code></td><td>Open/close shifts — opening/actual cash, warehouse, user</td></tr>
        <tr><td><code>banks</code></td><td>Bank/mobile wallet accounts — opening balance, active flag</td></tr>
        <tr><td><code>bank_transfers</code></td><td>Transfers between banks — <code>from_bank_id</code>, <code>to_bank_id</code></td></tr>
        <tr><td><code>cash_bank_movements</code></td><td>Cash deposit/withdrawal/add/remove — <code>bank_id</code>, optional <code>warehouse_id</code></td></tr>
    </tbody>
</table>

<h3>Accounting (10)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>account_groups</code></td><td>COA hierarchy — <code>parent_id</code> self-FK</td></tr>
        <tr><td><code>ledger_accounts</code></td><td>GL accounts — <code>account_group_id</code></td></tr>
        <tr><td><code>sub_ledgers</code></td><td>Customer/supplier/employee sub-accounts — <code>ledger_account_id</code></td></tr>
        <tr><td><code>accounting_years</code></td><td>Fiscal years — <code>closed_by</code> → users</td></tr>
        <tr><td><code>vouchers</code></td><td>Journal/payment/receipt/contra headers</td></tr>
        <tr><td><code>voucher_entries</code></td><td>Debit/credit lines — voucher, ledger, sub-ledger</td></tr>
        <tr><td><code>ledger_transactions</code></td><td>Posted ledger movements — voucher, accounts</td></tr>
        <tr><td><code>accounting_audit_logs</code></td><td>Accounting change audit — <code>user_id</code></td></tr>
        <tr><td><code>expense_categories</code></td><td>Expense classification</td></tr>
        <tr><td><code>expenses</code></td><td>Expense transactions — category, ledger, warehouse, user</td></tr>
    </tbody>
</table>

<h3>Accounts module (2)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>incomes</code></td><td>Income/sales revenue snapshots — warehouse, user</td></tr>
        <tr><td><code>capital_amounts</code></td><td>Owner capital/investment tracking</td></tr>
    </tbody>
</table>

<h3>Customer financials (4)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>customer_store_credit_transactions</code></td><td>Wallet ledger — <code>customer_id</code></td></tr>
        <tr><td><code>customer_due_transactions</code></td><td>Due payment/adjustment log — <code>customer_id</code></td></tr>
        <tr><td><code>customer_refund_payouts</code></td><td>Refund payouts to customers</td></tr>
        <tr><td><code>customer_communication_logs</code></td><td>Email/SMS log per customer</td></tr>
    </tbody>
</table>

<h3>EMI (3)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>emi_plans</code></td><td>Installment plan definitions (months, rates)</td></tr>
        <tr><td><code>emi_plan_bank_rates</code></td><td>Bank-specific rates — plan + bank</td></tr>
        <tr><td><code>emi_installments</code></td><td>Installment schedule — sales_order, optional payment</td></tr>
    </tbody>
</table>

<h3>HR &amp; commission (5)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>shifts</code></td><td>Shift sessions — employee, user, warehouse</td></tr>
        <tr><td><code>attendance</code></td><td>Attendance header — employee</td></tr>
        <tr><td><code>attendance_records</code></td><td>Clock in/out records — employee</td></tr>
        <tr><td><code>employee_commissions</code></td><td>Commission earned/paid — employee, customer, sales</td></tr>
        <tr><td><code>employee_activity_logs</code></td><td>Per-employee action audit</td></tr>
    </tbody>
</table>

<h3>Integrations (12)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>api_keys</code></td><td>REST API authentication tokens</td></tr>
        <tr><td><code>webhooks</code></td><td>Outbound webhook endpoints and secrets</td></tr>
        <tr><td><code>payment_gateways</code></td><td>POS payment gateway configuration</td></tr>
        <tr><td><code>woocommerce_sync_configs</code></td><td>WooCommerce connection settings</td></tr>
        <tr><td><code>woocommerce_sync_logs</code></td><td>Sync run history</td></tr>
        <tr><td><code>woocommerce_webhook_events</code></td><td>Inbound webhook payload log</td></tr>
        <tr><td><code>woocommerce_product_mappings</code></td><td>Local product ↔ WooCommerce product ID</td></tr>
        <tr><td><code>woocommerce_order_mappings</code></td><td>Local order ↔ WooCommerce order ID</td></tr>
        <tr><td><code>woocommerce_order_syncs</code></td><td>Order sync status — optional <code>sales_order_id</code></td></tr>
        <tr><td><code>woocommerce_customer_mappings</code></td><td>Local customer ↔ WooCommerce customer ID</td></tr>
        <tr><td><code>accounting_sync_config</code></td><td>QuickBooks/Xero OAuth tokens</td></tr>
        <tr><td><code>accounting_sync_logs</code>, <code>accounting_sync_records</code></td><td>External accounting sync trail</td></tr>
    </tbody>
</table>

<h3>System, audit &amp; reports (7)</h3>
<table>
    <thead><tr><th>Table</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>settings</code></td><td>Key-value store settings (timezone, currency, branding, PIN hash, …)</td></tr>
        <tr><td><code>manager_pin_overrides</code></td><td>Log of Manager PIN override events in POS</td></tr>
        <tr><td><code>audit_logs</code></td><td>General user action audit trail</td></tr>
        <tr><td><code>system_notifications</code></td><td>In-app notifications (support replies, broadcasts)</td></tr>
        <tr><td><code>scheduled_reports</code></td><td>Email report schedules</td></tr>
    </tbody>
</table>

<h2 id="tenant-relations">Tenant database — key relationships</h2>

<h3>RBAC chain</h3>
<pre><code>users ←→ user_role ←→ roles ←→ role_permission ←→ permissions</code></pre>

<h3>Product catalog chain</h3>
<table>
    <thead><tr><th>Child</th><th>Parent FK</th><th>Notes</th></tr></thead>
    <tbody>
        <tr><td><code>products.category_id</code></td><td><code>categories</code></td><td>Nullable category</td></tr>
        <tr><td><code>products.warehouse_id</code></td><td><code>warehouses</code></td><td>Default stock location</td></tr>
        <tr><td><code>product_variants.product_id</code></td><td><code>products</code></td><td>Cascade delete</td></tr>
        <tr><td><code>product_attribute_values.attribute_id</code></td><td><code>product_attributes</code></td><td>Option values</td></tr>
        <tr><td><code>product_variant_attribute_value</code></td><td>variant + attribute + value</td><td>Defines each variant's options</td></tr>
        <tr><td><code>composite_product_items</code></td><td>composite + product (+ variant)</td><td>Bundle composition</td></tr>
    </tbody>
</table>

<h3>Sales order chain</h3>
<table>
    <thead><tr><th>Child</th><th>Parent FK</th></tr></thead>
    <tbody>
        <tr><td><code>sales_orders.customer_id</code></td><td><code>customers</code></td></tr>
        <tr><td><code>sales_orders.warehouse_id</code></td><td><code>warehouses</code></td></tr>
        <tr><td><code>sales_orders.coupon_id</code></td><td><code>coupons</code></td></tr>
        <tr><td><code>sales_orders.emi_plan_id</code></td><td><code>emi_plans</code></td></tr>
        <tr><td><code>sales_orders.emi_bank_id</code></td><td><code>banks</code></td></tr>
        <tr><td><code>sales_orders.salesperson_id</code></td><td><code>users</code></td></tr>
        <tr><td><code>sales_orders.return_sales_order_id</code></td><td><code>sales_orders</code> (self)</td></tr>
        <tr><td><code>sales_order_items.sales_order_id</code></td><td><code>sales_orders</code></td></tr>
        <tr><td><code>sales_order_items.product_id</code></td><td><code>products</code></td></tr>
        <tr><td><code>sales_order_items.variant_id</code></td><td><code>product_variants</code></td></tr>
        <tr><td><code>payments.sales_order_id</code></td><td><code>sales_orders</code></td></tr>
        <tr><td><code>payments.bank_id</code></td><td><code>banks</code></td></tr>
        <tr><td><code>sales_order_refunds.sales_order_id</code></td><td><code>sales_orders</code></td></tr>
        <tr><td><code>emi_installments.sales_order_id</code></td><td><code>sales_orders</code></td></tr>
        <tr><td><code>emi_installments.payment_id</code></td><td><code>payments</code></td></tr>
    </tbody>
</table>

<h3>Purchase order chain</h3>
<table>
    <thead><tr><th>Child</th><th>Parent FK</th></tr></thead>
    <tbody>
        <tr><td><code>purchase_orders.supplier_id</code></td><td><code>suppliers</code></td></tr>
        <tr><td><code>purchase_orders.warehouse_id</code></td><td><code>warehouses</code></td></tr>
        <tr><td><code>purchase_order_items.purchase_order_id</code></td><td><code>purchase_orders</code></td></tr>
        <tr><td><code>purchase_order_items.product_id</code></td><td><code>products</code></td></tr>
        <tr><td><code>purchase_order_items.variant_id</code></td><td><code>product_variants</code></td></tr>
        <tr><td><code>purchase_order_payments.purchase_order_id</code></td><td><code>purchase_orders</code></td></tr>
        <tr><td><code>purchase_order_returns.purchase_order_id</code></td><td><code>purchase_orders</code></td></tr>
        <tr><td><code>purchase_order_return_items</code></td><td>return + PO item + product</td></tr>
        <tr><td><code>purchase_order_refunds</code></td><td>PO + return + optional bank</td></tr>
        <tr><td><code>po_reminders.purchase_order_id</code></td><td><code>purchase_orders</code></td></tr>
    </tbody>
</table>

<h3>Inventory chain</h3>
<table>
    <thead><tr><th>Child</th><th>Parent FK</th><th>Notes</th></tr></thead>
    <tbody>
        <tr><td><code>stock_ledgers.product_id</code></td><td><code>products</code></td><td>Every in/out movement</td></tr>
        <tr><td><code>stock_ledgers.warehouse_id</code></td><td><code>warehouses</code></td><td>Per location</td></tr>
        <tr><td><code>stock_ledgers.batch_id</code></td><td><code>batches</code></td><td>Optional batch tracking</td></tr>
        <tr><td><code>stock_ledgers.reference_type/id</code></td><td>Polymorphic</td><td>SalesOrder, PurchaseOrder, Adjustment, etc.</td></tr>
        <tr><td><code>batches.product_id</code></td><td><code>products</code></td><td>Lot/expiry tracking</td></tr>
        <tr><td><code>product_serials.product_id</code></td><td><code>products</code></td><td>IMEI/serial tracking</td></tr>
        <tr><td><code>product_serials.batch_id</code></td><td><code>batches</code></td><td>Link serial to batch</td></tr>
    </tbody>
</table>

<h3>Accounting chain</h3>
<pre><code>account_groups (parent_id → self)
    └── ledger_accounts (account_group_id)
            └── sub_ledgers (ledger_account_id)
                    └── voucher_entries (sub_ledger_id)
                            └── vouchers
                                    └── ledger_transactions</code></pre>
<p><code>expenses.ledger_account_id</code> → <code>ledger_accounts</code>. Vouchers may reference <code>bank_account_id</code> and <code>cash_account_id</code> on ledger accounts.</p>

<h3>HR chain</h3>
<pre><code>employees ← shifts (employee_id, user_id)
employees ← attendance / attendance_records
employees ← employee_commissions
employees ← employee_activity_logs
customers.assigned_employee_id → employees</code></pre>

<h2 id="domain-diagrams">Domain relationship diagrams</h2>

<h3>Sales &amp; payments</h3>
<pre><code>customers ──► sales_orders ──► sales_order_items ──► products
                  │                    └──► product_variants
                  ├──► payments ──► banks
                  ├──► sales_order_refunds
                  ├──► emi_installments ──► emi_plans
                  └──► coupons

sales_orders ──► stock_ledgers (on complete)
sales_orders ──► incomes (reporting)
sales_orders ──► ledger_transactions (when posted)</code></pre>

<h3>Purchasing &amp; stock</h3>
<pre><code>suppliers ──► purchase_orders ──► purchase_order_items ──► products
                    │                      └──► product_variants
                    ├──► purchase_order_payments
                    ├──► purchase_order_returns ──► return_items
                    ├──► purchase_order_refunds
                    └──► po_reminders

purchase_orders (receive) ──► stock_ledgers ──► batches
                                              └──► product_serials</code></pre>

<h3>Cash &amp; banking</h3>
<pre><code>cash_register_sessions ──► warehouses, users
banks ◄── bank_transfers ──► banks
banks ◄── cash_bank_movements
banks ◄── payments (sales)
banks ◄── purchase_order_payments
banks ◄── emi_plan_bank_rates</code></pre>

<h2 id="migrations">Migration file locations</h2>
<table>
    <thead><tr><th>Scope</th><th>Path</th><th>Command</th></tr></thead>
    <tbody>
        <tr><td>Central</td><td><code>database/migrations/</code></td><td><code>php artisan migrate --database=central</code></td></tr>
        <tr><td>All tenants</td><td><code>database/migrations/tenant/</code></td><td><code>php artisan tenants:migrate --force</code></td></tr>
        <tr><td>One tenant</td><td>Same</td><td><code>php artisan tenants:migrate --force --tenants=ID</code></td></tr>
    </tbody>
</table>

<h3>Backup restore order</h3>
<p>Tenant JSON backups restore tables in dependency order defined in <code>BackupRestoreService</code> — parents before children (account groups before ledger accounts before vouchers, etc.). Excluded from backup: <code>sessions</code>, <code>migrations</code>, <code>jobs</code>, <code>cache</code>, <code>password_reset_tokens</code>.</p>

<h2 id="inspect">Inspect live schema</h2>
<p>Run these Artisan commands on the server to see current tables, column counts, and row counts:</p>
<pre><code># Central database only
php artisan db:structure --central

# One tenant database
php artisan db:structure --tenant=demo

# Central + all tenants
php artisan db:structure

# Migration status
php artisan migrate:status --database=central
php artisan tenants:migrate --pretend</code></pre>

<h3>PostgreSQL direct queries</h3>
<pre><code>-- List all tables (central or tenant connection)
SELECT table_name FROM information_schema.tables
WHERE table_schema = 'public' AND table_type = 'BASE TABLE'
ORDER BY table_name;

-- Foreign keys for a table
SELECT conname, pg_get_constraintdef(oid)
FROM pg_constraint
WHERE conrelid = 'sales_orders'::regclass AND contype = 'f';</code></pre>

<div class="doc-callout doc-callout-tip not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-lightbulb text-brand"></i> Related documentation</p>
    <p class="text-sm text-slate-600 mb-0">Installation &amp; migration procedures: <code>/docs/installation</code> · Tenant provisioning: Super Admin guide <code>/docs/super-admin</code> · Business workflows: <code>/docs/tenant</code></p>
</div>
@endsection
