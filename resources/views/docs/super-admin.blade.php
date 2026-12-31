@extends($docLayout ?? 'docs.layout')

@section('title', 'Super Admin User Guide')
@section('doc_heading', 'Super Admin Panel — Complete User Guide')
@section('doc_subheading', 'Step-by-step instructions for managing tenants, plans, modules, billing, settings, security, and platform compliance — every field and action explained.')
@section('doc_icon', 'fa-shield-halved')
@section('doc_badge', 'Platform Admin')

@section('doc_meta')
<div class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white shadow-sm text-sm">
    <i class="fa-solid fa-right-to-bracket text-brand"></i>
    <span class="text-slate-600">Login: <code>/super-admin/login</code></span>
</div>
<div class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white shadow-sm text-sm">
    <i class="fa-solid fa-key text-brand"></i>
    <span class="text-slate-600">Default: <code>admin@pos.local</code> / <code>password</code></span>
</div>
@endsection

@section('sidebar')
<a href="#access">Access &amp; login</a>
<a href="#dashboard">Dashboard</a>
<a href="#tenants">Tenant management</a>
<a href="#create-tenant">Create tenant (fields)</a>
<a href="#plans">Plans</a>
<a href="#modules">Modules</a>
<a href="#invoices">Invoices &amp; billing</a>
<a href="#settings">Settings hub</a>
<a href="#branding">Branding &amp; account</a>
<a href="#security-pages">Security &amp; compliance</a>
<a href="#support">Support requests</a>
<a href="#duplicate">Duplicate store</a>
<a href="#backup">Backup &amp; restore</a>
<a href="#master-access">Master password access</a>
<a href="#notifications">Notifications</a>
<a href="#urls">URL reference</a>
@endsection

@section('doc_body')
<div class="doc-callout doc-callout-warning not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-triangle-exclamation text-amber-600"></i> Central domain only</p>
    <p class="text-sm text-slate-600 mb-0">The Super Admin panel is available only on hosts in <code>CENTRAL_DOMAINS</code> (e.g. your main domain or <code>127.0.0.1</code> in local dev). It does not appear on tenant store domains unless you use Master Password access to enter a tenant.</p>
</div>

<h2 id="access">Access &amp; login</h2>
<h3>Login URL</h3>
<p><code>{APP_URL}/super-admin/login</code></p>

<h3>Default credentials (after SuperAdminSeeder)</h3>
<table>
    <thead><tr><th>Field</th><th>Value</th></tr></thead>
    <tbody>
        <tr><td>Email</td><td><code>admin@pos.local</code></td></tr>
        <tr><td>Password</td><td><code>password</code></td></tr>
    </tbody>
</table>
<p>Change the password immediately after first login via Settings → System Branding → Account.</p>

<h3>Two-factor authentication (2FA)</h3>
<ol class="doc-steps">
    <li>Go to <code>/super-admin/settings/two-factor</code>.</li>
    <li>Enter your current password and click setup — a QR code and secret are generated.</li>
    <li>Scan with Google Authenticator (or similar) and enter the 6-digit code to confirm.</li>
    <li>Save the <strong>8 recovery codes</strong> shown — each can be used once if you lose your phone.</li>
</ol>
<p>After 2FA is enabled, login flow is: email + password → redirect to <code>/super-admin/login/two-factor-challenge</code> → enter TOTP code or recovery code.</p>

<h3>Logout</h3>
<p>Use the logout action in the panel header. Your session ends on the central domain only.</p>

<h2 id="dashboard">Dashboard</h2>
<p><strong>URL:</strong> <code>/super-admin/dashboard</code></p>
<p>The dashboard is your daily health check. It shows:</p>
<ul>
    <li><strong>Tenant counts</strong> — total, active, suspended, on trial</li>
    <li><strong>Platform totals</strong> — revenue, orders, users, products, customers, warehouses across all tenants</li>
    <li><strong>Plan distribution</strong> — how many tenants on Basic, Pro, Enterprise, etc.</li>
    <li><strong>Top tenants</strong> — by revenue</li>
    <li><strong>Recent invoices</strong> and payment gateway status indicators</li>
    <li><strong>Open support requests</strong> count (badge in sidebar)</li>
</ul>

<h2 id="tenants">Tenant management</h2>
<p><strong>List URL:</strong> <code>/super-admin/tenants</code></p>

<h3>List filters</h3>
<table>
    <thead><tr><th>Filter</th><th>What it does</th></tr></thead>
    <tbody>
        <tr><td><strong>Search</strong></td><td>Matches tenant ID or domain</td></tr>
        <tr><td><strong>Plan</strong></td><td>Filter by plan slug (basic, pro, enterprise, etc.)</td></tr>
        <tr><td><strong>Status</strong></td><td>active, suspended, inactive, trial, expired</td></tr>
        <tr><td><strong>Refresh stats</strong></td><td>Button to recalculate usage statistics for all tenants (users, products, orders vs limits)</td></tr>
    </tbody>
</table>

<h3>Tenant detail page</h3>
<p><strong>URL:</strong> <code>/super-admin/tenants/{id}</code></p>
<ul>
    <li>Contact info, plan, subscription/trial dates, suspension status</li>
    <li>Usage vs plan limits (users, products, warehouses, monthly orders, storage)</li>
    <li>Resource limit violation warnings</li>
    <li>Revenue trend and recent orders (aggregated from tenant DB)</li>
    <li>Actions: Edit, Suspend, Activate, Delete, Access Tenant, Download Backup, Restore Backup</li>
</ul>

<h3>Suspend a tenant</h3>
<ol class="doc-steps">
    <li>On tenant detail or list, click <strong>Suspend</strong>.</li>
    <li>Enter a <strong>suspension reason</strong> (required, max 255 characters) — shown to tenant users if they try to log in.</li>
    <li>Confirm — tenant staff cannot log in until activated.</li>
</ol>

<h3>Activate a tenant</h3>
<p>Clears suspension, sets <code>is_active=true</code>. Tenant staff can log in again immediately.</p>

<h3>Delete a tenant</h3>
<div class="doc-callout doc-callout-danger not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-circle-xmark text-red-600"></i> Irreversible</p>
    <p class="text-sm text-slate-600 mb-0">Deleting a tenant removes the central record and <strong>drops the PostgreSQL database</strong>. Download a JSON backup first if you may need the data later.</p>
</div>

<h3>Edit a tenant</h3>
<p><strong>URL:</strong> <code>/super-admin/tenants/{id}/edit</code></p>
<p>Tenant ID and domain are <strong>read-only</strong> after creation. You can change plan, dates, contact info, resource limits, active/suspended flags, notes, and reset the tenant admin password.</p>

<h2 id="create-tenant">Create tenant — every field explained</h2>
<p><strong>URL:</strong> <code>/super-admin/tenants/create</code></p>

<h3>Basic information</h3>
<table>
    <thead><tr><th>Field</th><th>Required</th><th>Explanation</th></tr></thead>
    <tbody>
        <tr><td><strong>Tenant ID</strong></td><td>Yes</td><td>Short unique slug (e.g. <code>demo</code>, <code>shop01</code>). Becomes part of database name <code>tenant{id}</code>. Cannot be changed later. Letters, numbers, underscores recommended.</td></tr>
        <tr><td><strong>Domain</strong></td><td>Yes</td><td>Hostname for the store (e.g. <code>demo.yourdomain.com</code> or <code>demo.localhost</code>). Must be unique. DNS must point to your server before users can access it.</td></tr>
        <tr><td><strong>Plan</strong></td><td>Optional</td><td>Subscription plan slug. Controls which modules appear in tenant panel and default resource limits. If plan price &gt; 0, billing flow may require invoice payment before tenant is created.</td></tr>
        <tr><td><strong>Contact email</strong></td><td>No</td><td>Billing/contact email stored on central tenant record — used for renewal reminders and broadcast emails.</td></tr>
        <tr><td><strong>Contact phone</strong></td><td>No</td><td>Contact phone for platform communications.</td></tr>
        <tr><td><strong>Trial ends at</strong></td><td>No</td><td>Date when trial expires. If empty and plan has <code>trial_days</code>, trial end is calculated automatically from today.</td></tr>
        <tr><td><strong>Subscription ends at</strong></td><td>No</td><td>Date when paid subscription expires. Used for renewal reminder notifications.</td></tr>
        <tr><td><strong>Active</strong></td><td>Checkbox</td><td>When unchecked, tenant cannot operate (similar to inactive status).</td></tr>
        <tr><td><strong>Suspended</strong></td><td>Checkbox</td><td>When checked at create time, tenant starts suspended.</td></tr>
        <tr><td><strong>Suspension reason</strong></td><td>If suspended</td><td>Text shown when tenant users are blocked.</td></tr>
        <tr><td><strong>Notes</strong></td><td>No</td><td>Internal notes visible only to Super Admin.</td></tr>
    </tbody>
</table>

<h3>Admin account (tenant's first user)</h3>
<table>
    <thead><tr><th>Field</th><th>Rules</th></tr></thead>
    <tbody>
        <tr><td><strong>Admin name</strong></td><td>Required, max 255 characters</td></tr>
        <tr><td><strong>Admin email</strong></td><td>Required, valid email — used to log in at <code>/login</code> on tenant domain</td></tr>
        <tr><td><strong>Admin password</strong></td><td>Required, minimum 8 characters, must match confirmation</td></tr>
    </tbody>
</table>
<p>This user receives the <strong>Administrator</strong> role with all permissions in the tenant database.</p>

<h3>Resource limits (optional overrides)</h3>
<p>Leave blank to use plan defaults. Enter a number ≥ 0 to cap usage. Blank = unlimited for that metric.</p>
<table>
    <thead><tr><th>Limit</th><th>What is counted</th></tr></thead>
    <tbody>
        <tr><td><strong>User limit</strong></td><td>Staff user accounts in tenant panel</td></tr>
        <tr><td><strong>Product limit</strong></td><td>Products in catalog</td></tr>
        <tr><td><strong>Outlet / warehouse limit</strong></td><td>Warehouses (outlets)</td></tr>
        <tr><td><strong>Order limit</strong></td><td>Monthly sales orders</td></tr>
        <tr><td><strong>Storage limit</strong></td><td>Storage in MB (uploads)</td></tr>
    </tbody>
</table>

<h3>Paid plan flow</h3>
<ol class="doc-steps">
    <li>You submit create form with a plan that has price &gt; 0.</li>
    <li>Form data is saved in session as <code>pending_tenant_data</code>.</li>
    <li>An invoice is generated — you are redirected to invoice payment.</li>
    <li>After payment (manual or gateway), click <strong>Complete Tenant Creation</strong> on the invoice page.</li>
    <li>System creates tenant database, runs migrations, creates admin user, links invoice to tenant.</li>
</ol>

<h3>What is created automatically</h3>
<ul>
    <li>Tenant PostgreSQL database with all tenant migrations</li>
    <li>Permissions and roles via <code>PermissionSeeder</code></li>
    <li>Admin user with Administrator role</li>
    <li>Default warehouse <strong>Main Warehouse</strong> (WH-001)</li>
    <li>Default Manager PIN <strong>1234</strong> (change in tenant Settings → Manager PIN)</li>
</ul>

<h2 id="plans">Subscription plans</h2>
<p><strong>URL:</strong> <code>/super-admin/plans</code></p>

<h3>Plan form fields</h3>
<table>
    <thead><tr><th>Field</th><th>Explanation</th></tr></thead>
    <tbody>
        <tr><td><strong>Name</strong></td><td>Display name (e.g. Pro Plan)</td></tr>
        <tr><td><strong>Slug</strong></td><td>Unique identifier stored on tenant as <code>plan</code>. Auto-generated from name if empty. Changing slug updates all tenants using old slug.</td></tr>
        <tr><td><strong>Description</strong></td><td>Marketing/description text</td></tr>
        <tr><td><strong>Price</strong></td><td>Amount in BDT. Used for onboarding invoices when creating paid tenants.</td></tr>
        <tr><td><strong>Billing period</strong></td><td>monthly, yearly, or lifetime</td></tr>
        <tr><td><strong>Trial days</strong></td><td>Auto-calculates trial end on tenant create if trial date not set manually</td></tr>
        <tr><td><strong>Max users / products / warehouses / orders per month / storage MB</strong></td><td>Default limits copied to new tenants on this plan</td></tr>
        <tr><td><strong>Features</strong></td><td>JSON feature list for display</td></tr>
        <tr><td><strong>Active</strong></td><td>Inactive plans cannot be assigned to new tenants</td></tr>
        <tr><td><strong>Sort order</strong></td><td>Display order in lists</td></tr>
        <tr><td><strong>Modules</strong></td><td>Checkbox tree — which modules/sub-modules tenants on this plan can access</td></tr>
    </tbody>
</table>

<div class="doc-callout doc-callout-warning not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-triangle-exclamation text-amber-600"></i> Accounts vs Accounting</p>
    <p class="text-sm text-slate-600 mb-0">You cannot assign both parent modules <code>accounts</code> and <code>accounting</code> on the same plan — they overlap in purpose. Choose one.</p>
</div>

<h3>Default plans (after PlanModuleSeeder)</h3>
<table>
    <thead><tr><th>Plan</th><th>Price</th><th>Typical modules</th></tr></thead>
    <tbody>
        <tr><td><strong>Basic</strong></td><td>$0</td><td>Master data, basic orders</td></tr>
        <tr><td><strong>Pro</strong></td><td>$99.99</td><td>+ Inventory, accounts</td></tr>
        <tr><td><strong>Enterprise</strong></td><td>$299.99</td><td>All modules (full platform)</td></tr>
    </tbody>
</table>

<h3>Delete a plan</h3>
<p>Blocked if any tenant is assigned to that plan slug. Reassign tenants first.</p>

<h2 id="modules">Module management</h2>
<p><strong>URL:</strong> <code>/super-admin/modules</code></p>

<h3>Module hierarchy (3 levels)</h3>
<table>
    <thead><tr><th>Level</th><th>Name</th><th>Example</th></tr></thead>
    <tbody>
        <tr><td>0</td><td>Module (parent)</td><td>Orders, Inventory, Marketing</td></tr>
        <tr><td>1</td><td>Sub-module</td><td>sales-orders, purchase-orders</td></tr>
        <tr><td>2</td><td>Sub-sub-module</td><td>Individual features with <strong>actions</strong> (permission verbs)</td></tr>
    </tbody>
</table>

<h3>Module form fields</h3>
<ul>
    <li><strong>Parent</strong> — optional; max depth 2 when creating children</li>
    <li><strong>Name, slug</strong> — slug auto-generated; used for plan linking and tenant gating</li>
    <li><strong>Icon, description, category</strong> — categories: inventory, sales, reports, settings, marketing, analytics, integrations, advanced, other</li>
    <li><strong>Core module</strong> — core modules cannot be deleted</li>
    <li><strong>Active</strong> — inactive modules hidden from plan assignment</li>
    <li><strong>Sort order</strong> — menu ordering in tenant panel</li>
    <li><strong>Actions</strong> — only on level-2 modules; comma/newline list of permission action names</li>
</ul>

<h3>Seed modules button</h3>
<p><code>POST /super-admin/modules/seed</code> — re-runs <code>ModuleSeeder</code>. Rebuilds entire module tree from code. Plan–module links are preserved by matching module slugs. Use after adding new modules in seeder code.</p>

<h2 id="invoices">Invoices &amp; billing</h2>
<p><strong>URL:</strong> <code>/super-admin/invoices</code></p>

<h3>Invoice statuses</h3>
<table>
    <thead><tr><th>Status</th><th>Meaning</th></tr></thead>
    <tbody>
        <tr><td><strong>draft</strong></td><td>Not yet sent/finalized</td></tr>
        <tr><td><strong>pending</strong></td><td>Awaiting payment</td></tr>
        <tr><td><strong>paid</strong></td><td>Fully paid</td></tr>
        <tr><td><strong>partial</strong></td><td>Partially paid — balance remains</td></tr>
        <tr><td><strong>cancelled</strong></td><td>Cancelled invoice</td></tr>
        <tr><td><strong>refunded</strong></td><td>Payment refunded</td></tr>
    </tbody>
</table>
<p>Invoice numbers auto-format as <code>INV-YYYYMM-####</code>. Default due date is 30 days from creation.</p>

<h3>Record payment (manual)</h3>
<p>On invoice detail → Payment section:</p>
<table>
    <thead><tr><th>Field</th><th>Explanation</th></tr></thead>
    <tbody>
        <tr><td><strong>Payment method</strong></td><td>cash, bkash, piprapay, uddoktapay — gateway methods redirect to checkout</td></tr>
        <tr><td><strong>Paid amount</strong></td><td>Required; cannot exceed due amount</td></tr>
        <tr><td><strong>Payment reference</strong></td><td>Transaction ID, cheque number, etc.</td></tr>
        <tr><td><strong>Payment notes</strong></td><td>Internal notes</td></tr>
    </tbody>
</table>

<h3>Payment gateways</h3>
<table>
    <thead><tr><th>Gateway</th><th>Start URL</th><th>Configure in</th></tr></thead>
    <tbody>
        <tr><td><strong>bKash</strong></td><td><code>/super-admin/invoices/{id}/bkash/create</code></td><td>Settings → Payment Gateways → BKASH_* env vars</td></tr>
        <tr><td><strong>PipraPay</strong></td><td><code>.../piprapay/create</code></td><td>PIPRAPAY_* env vars</td></tr>
        <tr><td><strong>UddoktaPay</strong></td><td><code>.../uddoktapay/create</code></td><td>UDDOKTAPAY_* env vars</td></tr>
    </tbody>
</table>
<p>Callbacks update invoice paid amount automatically on successful payment.</p>

<h3>Complete tenant after payment</h3>
<p>When invoice is paid/partial, tenant_id is still null, and pending tenant data exists in session — click <strong>Complete Tenant Creation</strong> (<code>POST .../complete-tenant</code>). This finishes provisioning the tenant that was deferred for billing.</p>

<h2 id="settings">Settings hub</h2>
<p><strong>URL:</strong> <code>/super-admin/settings</code></p>

<h3>Tabs on main settings page</h3>
<table>
    <thead><tr><th>Tab</th><th>What you configure</th></tr></thead>
    <tbody>
        <tr><td><strong>Payment Gateways</strong></td><td>bKash, PipraPay, UddoktaPay credentials — writes to <code>.env</code></td></tr>
        <tr><td><strong>System Info</strong></td><td>Read-only environment overview</td></tr>
        <tr><td><strong>General</strong></td><td>Quick links to all sub-settings pages; email (SMTP); SMS provider</td></tr>
    </tbody>
</table>

<h3>Email fields (SMTP)</h3>
<p><code>MAIL_MAILER</code>, <code>MAIL_HOST</code>, <code>MAIL_PORT</code>, <code>MAIL_USERNAME</code>, <code>MAIL_PASSWORD</code>, <code>MAIL_SCHEME</code>, <code>MAIL_FROM_ADDRESS</code>, <code>MAIL_FROM_NAME</code></p>

<h3>SMS fields</h3>
<p><code>SMS_ENABLED</code>, <code>SMS_PROVIDER</code> (twilio or joypur), provider-specific keys. Use <strong>Send test SMS</strong> with a phone number in international format.</p>

<h2 id="branding">System branding &amp; account</h2>
<p><strong>URL:</strong> <code>/super-admin/settings/system-branding</code></p>
<table>
    <thead><tr><th>Field</th><th>Effect</th></tr></thead>
    <tbody>
        <tr><td><strong>App name</strong></td><td>Platform name on landing page and docs</td></tr>
        <tr><td><strong>Brand tagline</strong></td><td>Subtitle on landing/login</td></tr>
        <tr><td><strong>Maintenance title / message</strong></td><td>Shown when app is in maintenance mode</td></tr>
        <tr><td><strong>Support email / phone</strong></td><td>Contact on maintenance page and communications</td></tr>
        <tr><td><strong>Master password</strong></td><td>Writes <code>MASTER_PASSWORD</code> to <code>.env</code> — used for tenant access and maintenance unlock</td></tr>
        <tr><td><strong>Logo</strong></td><td>jpg/png/webp/svg, max 2MB → stored in branding folder</td></tr>
        <tr><td><strong>Favicon</strong></td><td>ico/png/svg, max 1MB</td></tr>
        <tr><td><strong>Primary color</strong></td><td>Brand accent color</td></tr>
    </tbody>
</table>

<h3>Super Admin account sub-form</h3>
<p>Update your login email. To change password: enter current password + new password (min 8) + confirmation.</p>

<h2 id="security-pages">Security &amp; compliance pages</h2>
<table>
    <thead><tr><th>Page</th><th>URL</th><th>What it does</th></tr></thead>
    <tbody>
        <tr><td><strong>Audit logs</strong></td><td><code>/settings/audit-logs</code></td><td>Every POST/PUT/PATCH/DELETE in Super Admin panel with sanitized payload (passwords masked)</td></tr>
        <tr><td><strong>Action history</strong></td><td><code>/settings/action-history</code></td><td>Focused view: creates, updates, deletes</td></tr>
        <tr><td><strong>IP &amp; session logs</strong></td><td><code>/settings/ip-session-logs</code></td><td>Login, logout, master-password access events with IP</td></tr>
        <tr><td><strong>Login security</strong></td><td><code>/settings/login-security</code></td><td>Toggle email/SMS alerts on login success/failure; view login attempt log</td></tr>
        <tr><td><strong>Two-factor</strong></td><td><code>/settings/two-factor</code></td><td>Setup, disable, regenerate recovery codes</td></tr>
        <tr><td><strong>Read-only compliance</strong></td><td><code>/settings/read-only-compliance</code></td><td>When enabled, blocks all write operations in Super Admin (demo/safety mode). <code>DEMO_MODE=true</code> forces same behavior.</td></tr>
        <tr><td><strong>GDPR compliance</strong></td><td><code>/settings/gdpr-compliance</code></td><td>Export tenant data JSON; anonymize tenant PII (requires confirmation fields)</td></tr>
        <tr><td><strong>Encryption tools</strong></td><td><code>/settings/encryption-tools</code></td><td>Encrypt/decrypt strings using Laravel Crypt (for debugging stored secrets)</td></tr>
        <tr><td><strong>System status</strong></td><td><code>/settings/system-status</code></td><td>Health snapshot; enable/disable maintenance mode with optional message and retry seconds</td></tr>
        <tr><td><strong>Knowledge base</strong></td><td><code>/settings/knowledge-base</code></td><td>In-panel operational runbooks (separate from <code>/docs/*</code> public docs)</td></tr>
    </tbody>
</table>

<h3>GDPR anonymize (step by step)</h3>
<ol class="doc-steps">
    <li>Find tenant in GDPR list (filter by search, plan, status).</li>
    <li>Click anonymize — enter <code>confirm=DELETE</code>, exact tenant ID in <code>confirm_tenant_id</code>, optional reason.</li>
    <li>System sets email to <code>deleted-{id}@anonymized.local</code>, clears phone, scrubs sensitive JSON data and invoice billing fields.</li>
    <li>Operational records (orders, products) remain but PII is removed.</li>
</ol>

<h3>Maintenance mode</h3>
<p>From System Status → set mode to <strong>down</strong> with optional message. Tenants and central users see maintenance page. A secret bypass URL is generated. Alternatively unlock via POST <code>/maintenance/unlock</code> with master password.</p>

<h2 id="support">Support requests</h2>
<p><strong>URL:</strong> <code>/super-admin/support-requests</code></p>
<p>Tenants submit requests from their panel. Super Admin sees inbox sorted with <strong>open</strong> first.</p>

<h3>Reply to a ticket</h3>
<table>
    <thead><tr><th>Field</th><th>Rules</th></tr></thead>
    <tbody>
        <tr><td><strong>Admin reply</strong></td><td>Required, max 5000 characters</td></tr>
        <tr><td><strong>Status</strong></td><td><code>replied</code> (default) or <code>closed</code></td></tr>
    </tbody>
</table>
<p>On reply: email sent to requester; in-app notification created in tenant panel at <code>/notifications</code>.</p>

<h2 id="duplicate">Duplicate store</h2>
<p>From tenant list → <strong>Duplicate Store</strong> (<code>POST /super-admin/tenants/duplicate-store</code>)</p>

<h3>Form fields</h3>
<table>
    <thead><tr><th>Field</th><th>Explanation</th></tr></thead>
    <tbody>
        <tr><td><strong>Source tenant</strong></td><td>Existing tenant to copy from</td></tr>
        <tr><td><strong>New tenant ID</strong></td><td>Lowercase alphanumeric + <code>_</code> <code>-</code> only; must be unique</td></tr>
        <tr><td><strong>New domain</strong></td><td>Unique hostname for new store</td></tr>
        <tr><td><strong>Admin name, email, password</strong></td><td>New store administrator (password min 8, confirmed)</td></tr>
    </tbody>
</table>

<h3>What IS copied</h3>
<ul>
    <li>Plan and resource limits from source</li>
    <li>All settings rows</li>
    <li>Categories (with parent remapping), warehouses (+ logos), customers, suppliers (including soft-deleted)</li>
    <li>Products with images (category/warehouse IDs remapped)</li>
    <li>Receipt templates, store logo file</li>
</ul>

<h3>What is NOT copied</h3>
<ul>
    <li>Users (except new admin you define), sales orders, purchase orders, payments, stock movements, accounting transactions, audit logs</li>
    <li>Contact/subscription dates from source</li>
</ul>

<h2 id="backup">Backup &amp; restore</h2>
<h3>Download backup</h3>
<p><code>GET /super-admin/tenants/{id}/backup/download</code></p>
<ul>
    <li>Optional query <code>backup_date</code> — filters transactional data by date (partial backup)</li>
    <li>File: JSON named <code>backup-{tenantId}[-date]-{timestamp}.json</code></li>
    <li>Includes 70+ tenant tables; excludes sessions, migrations, jobs, cache</li>
</ul>

<h3>Restore backup</h3>
<p><code>POST /super-admin/tenants/{id}/backup/restore</code></p>
<table>
    <thead><tr><th>Field</th><th>Requirement</th></tr></thead>
    <tbody>
        <tr><td><strong>backup_file</strong></td><td>JSON file, max ~512MB</td></tr>
        <tr><td><strong>confirm_restore</strong></td><td>Must be exact string <code>RESTORE</code></td></tr>
    </tbody>
</table>
<div class="doc-callout doc-callout-danger not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-circle-xmark text-red-600"></i> Restore replaces all data</p>
    <p class="text-sm text-slate-600 mb-0">Restore truncates tenant tables and re-imports from backup. Cannot be undone. Backup tenant_id must match target tenant.</p>
</div>

<h2 id="master-access">Master password tenant access</h2>
<p>For support/troubleshooting — log into a tenant store as Super Admin without knowing tenant password.</p>
<ol class="doc-steps">
    <li>From tenant detail, click <strong>Access Tenant</strong> (<code>/super-admin/tenants/{id}/access</code>).</li>
    <li>Enter <strong>master password</strong> (from <code>MASTER_PASSWORD</code> in <code>.env</code> or System Branding).</li>
    <li>On success, encrypted token (5-minute expiry) redirects you to <code>{tenant_domain}/login?token=...</code>.</li>
    <li>Tenant panel validates token and logs you in with elevated session flags (<code>super_admin_access</code>).</li>
    <li>You operate as the first available tenant user — actions are audited.</li>
</ol>
<p>Use only for legitimate support. Rotate master password regularly.</p>

<h2 id="notifications">Notifications &amp; broadcast</h2>
<p><strong>URL:</strong> <code>/super-admin/settings/notifications-communication</code></p>

<h3>Manual actions</h3>
<table>
    <thead><tr><th>Action</th><th>Fields</th><th>Effect</th></tr></thead>
    <tbody>
        <tr><td><strong>Test email</strong></td><td>recipient, subject, message</td><td>Single test message</td></tr>
        <tr><td><strong>Broadcast to tenants</strong></td><td>subject, message, active_only checkbox</td><td>Email to all tenant contact emails + in-app notification per tenant</td></tr>
        <tr><td><strong>Renewal reminders</strong></td><td>renewal_days (1–30, default 7)</td><td>Email + in-app for tenants with subscription ending within window</td></tr>
        <tr><td><strong>Resource limit alerts</strong></td><td>resource_threshold (70–100%, default 90%)</td><td>Alert tenants approaching user/product/warehouse/order limits</td></tr>
    </tbody>
</table>

<h3>Automated (cron)</h3>
<p><code>notifications:auto-smart-alerts</code> runs daily at 09:10 — same renewal and resource logic with deduplication.</p>

<h2 id="urls">Complete URL reference</h2>
<table>
    <thead><tr><th>Page</th><th>Path</th></tr></thead>
    <tbody>
        <tr><td>Login</td><td><code>/super-admin/login</code></td></tr>
        <tr><td>Dashboard</td><td><code>/super-admin/dashboard</code></td></tr>
        <tr><td>Tenants list</td><td><code>/super-admin/tenants</code></td></tr>
        <tr><td>Create tenant</td><td><code>/super-admin/tenants/create</code></td></tr>
        <tr><td>Tenant detail</td><td><code>/super-admin/tenants/{id}</code></td></tr>
        <tr><td>Edit tenant</td><td><code>/super-admin/tenants/{id}/edit</code></td></tr>
        <tr><td>Plans</td><td><code>/super-admin/plans</code></td></tr>
        <tr><td>Modules</td><td><code>/super-admin/modules</code></td></tr>
        <tr><td>Invoices</td><td><code>/super-admin/invoices</code></td></tr>
        <tr><td>Settings</td><td><code>/super-admin/settings</code></td></tr>
        <tr><td>Support</td><td><code>/super-admin/support-requests</code></td></tr>
        <tr><td>Installation docs</td><td><code>/docs/installation</code></td></tr>
        <tr><td>This guide</td><td><code>/docs/super-admin</code></td></tr>
        <tr><td>Tenant guide</td><td><code>/docs/tenant</code></td></tr>
    </tbody>
</table>
@endsection
