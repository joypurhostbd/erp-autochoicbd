@extends($docLayout ?? 'docs.layout')

@section('title', 'Installation Guide')
@section('doc_heading', 'Project Installation Guide')
@section('doc_subheading', 'Everything you need to deploy, configure, migrate, seed, and maintain the maccpro multi-tenant POS platform — from first install to production updates.')
@section('doc_icon', 'fa-server')
@section('doc_badge', 'Technical Setup')

@section('doc_meta')
<div class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white shadow-sm text-sm">
    <i class="fa-solid fa-clock text-brand"></i>
    <span class="text-slate-600"><strong class="text-slate-900">~45 min</strong> first install</span>
</div>
<div class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white shadow-sm text-sm">
    <i class="fa-solid fa-database text-brand"></i>
    <span class="text-slate-600"><strong class="text-slate-900">PostgreSQL</strong> required for production</span>
</div>
@endsection

@section('sidebar')
<a href="#overview">Overview</a>
<a href="#requirements">Requirements</a>
<a href="#architecture">Architecture</a>
<a href="#first-install">First-time installation</a>
<a href="#env">Environment variables</a>
<a href="#central-seed">Central seeding</a>
<a href="#tenants">Tenant provisioning</a>
<a href="#local-dev">Local development</a>
<a href="#updates">Server updates</a>
<a href="#artisan">Artisan commands</a>
<a href="#services">Queue, cron, SSL</a>
<a href="#dns-ssl">DNS &amp; SSL</a>
<a href="#troubleshooting">Troubleshooting</a>
<a href="#checklist">Post-install checklist</a>
@endsection

@section('doc_body')
<div class="doc-callout doc-callout-tip not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-link text-brand"></i> Documentation URLs (central domain)</p>
    <p class="text-sm text-slate-600 mb-0">Super Admin panel: <code>/super-admin/documentation</code> (Installation · Super Admin · Tenant · Database). Tenant store users: <code>/documentation</code> on their store domain.</p>
</div>

<h2 id="overview">Overview</h2>
<p><strong>maccpro</strong> is a Laravel 12 multi-tenant point-of-sale and business management platform. Each store (tenant) gets its own isolated PostgreSQL database. A separate <strong>central</strong> database holds platform data: tenants, domains, subscription plans, modules, invoices, and Super Admin users.</p>

<h3>Two application contexts</h3>
<table>
    <thead><tr><th>Context</th><th>Who uses it</th><th>Typical URL</th><th>Database</th></tr></thead>
    <tbody>
        <tr><td><strong>Central domain</strong></td><td>Platform owner / Super Admin</td><td><code>https://yourdomain.com</code></td><td>Central DB only</td></tr>
        <tr><td><strong>Tenant domain</strong></td><td>Store staff (Admin, Manager, Cashier)</td><td><code>https://demo.yourdomain.com</code></td><td>That tenant's DB</td></tr>
    </tbody>
</table>

<h3>What happens when you create a tenant</h3>
<ol class="doc-steps">
    <li>A row is inserted in the central <code>tenants</code> and <code>domains</code> tables.</li>
    <li>PostgreSQL creates a new database named <code>tenant{tenant_id}</code> (prefix <code>tenant</code> + ID, e.g. <code>tenantdemo</code>).</li>
    <li>All migrations in <code>database/migrations/tenant/</code> run on the new database.</li>
    <li><code>PermissionSeeder</code> runs — roles and permissions are created.</li>
    <li>The tenant admin user is created with the password you supplied.</li>
    <li>Default warehouse <strong>Main Warehouse</strong> (code WH-001) and default Manager PIN <strong>1234</strong> are set if missing.</li>
</ol>

<div class="doc-callout doc-callout-info not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-circle-info text-blue-600"></i> Important</p>
    <p class="text-sm text-slate-600 mb-0">Super Admin panel routes exist only on hosts listed in <code>CENTRAL_DOMAINS</code>. Tenant panel routes exist on registered tenant domains. The same Laravel codebase serves both — the hostname decides which context loads.</p>
</div>

<h2 id="requirements">Server requirements</h2>
<table>
    <thead><tr><th>Component</th><th>Minimum</th><th>Recommended</th></tr></thead>
    <tbody>
        <tr><td>PHP</td><td>8.2+</td><td>8.2 or 8.3 with OPcache enabled</td></tr>
        <tr><td>Database</td><td>PostgreSQL 12+ or MySQL 8.0+</td><td>PostgreSQL 14+ (production default)</td></tr>
        <tr><td>Web server</td><td>Nginx or Apache</td><td>Nginx + PHP-FPM</td></tr>
        <tr><td>Node.js</td><td>18+</td><td>20 LTS for Vite builds</td></tr>
        <tr><td>Composer</td><td>2.x</td><td>Latest stable</td></tr>
        <tr><td>RAM</td><td>2 GB</td><td>4 GB+ with queue workers</td></tr>
        <tr><td>Disk</td><td>20 GB</td><td>50 GB+ if many tenants / backups</td></tr>
    </tbody>
</table>

<h3>Required PHP extensions</h3>
<p>Enable these in <code>php.ini</code> (Windows: uncomment lines like <code>extension=pdo_pgsql</code> and <code>extension=pgsql</code>, then restart PHP-FPM or <code>php artisan serve</code>):</p>
<table>
    <thead><tr><th>Extension</th><th>Why it is needed</th></tr></thead>
    <tbody>
        <tr><td><code>pdo_pgsql</code> + <code>pgsql</code></td><td>PostgreSQL database (production). Error <strong>"could not find driver"</strong> means these are missing.</td></tr>
        <tr><td><code>pdo_mysql</code></td><td>Only if you use MySQL instead of PostgreSQL</td></tr>
        <tr><td><code>openssl</code>, <code>mbstring</code>, <code>tokenizer</code>, <code>xml</code>, <code>ctype</code>, <code>json</code></td><td>Laravel core</td></tr>
        <tr><td><code>curl</code></td><td>Payment gateways, SMS, WooCommerce</td></tr>
        <tr><td><code>zip</code></td><td>Composer, exports</td></tr>
        <tr><td><code>bcmath</code></td><td>Decimal math for POS totals and accounting</td></tr>
        <tr><td><code>fileinfo</code></td><td>File uploads (logos, product images)</td></tr>
        <tr><td><code>gd</code></td><td>Images, PDF receipts, QR codes</td></tr>
        <tr><td><code>intl</code></td><td>Required by Laravel for some number formatting commands (e.g. <code>php artisan db:show</code>)</td></tr>
        <tr><td><code>opcache</code></td><td>Production performance (strongly recommended)</td></tr>
    </tbody>
</table>

<div class="doc-callout doc-callout-warning not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-triangle-exclamation text-amber-600"></i> Database user privileges</p>
    <p class="text-sm text-slate-600 mb-0">The PostgreSQL user in <code>.env</code> must have permission to <strong>CREATE DATABASE</strong>. Without this, tenant creation fails silently or with a database error. On shared hosting, confirm with your provider.</p>
</div>

<h3>PHP.ini production settings (suggested)</h3>
<pre><code>upload_max_filesize = 20M
post_max_size = 20M
memory_limit = 256M
max_execution_time = 300
expose_php = Off
display_errors = Off</code></pre>

<h2 id="architecture">Database architecture</h2>
<h3>Central database</h3>
<dl>
    <dt>Connection name</dt><dd><code>central</code> — set <code>DB_CONNECTION=central</code> in <code>.env</code></dd>
    <dt>Migrations folder</dt><dd><code>database/migrations/</code></dd>
    <dt>Stores</dt><dd>Tenants, domains, plans, modules, plan–module links, Super Admin users, invoices, support requests, audit logs, jobs/cache/sessions (if using database driver)</dd>
</dl>

<h3>Tenant databases</h3>
<dl>
    <dt>One database per tenant</dt><dd>Completely isolated — products, sales, stock, accounting, employees, settings</dd>
    <dt>Naming</dt><dd>Prefix <code>tenant</code> + tenant ID → e.g. ID <code>demo</code> → database <code>tenantdemo</code></dd>
    <dt>Migrations folder</dt><dd><code>database/migrations/tenant/</code> (100+ migration files)</dd>
    <dt>Template connection</dt><dd><code>tenant_template</code> connects to <code>DB_TEMPLATE_DATABASE</code> (usually <code>postgres</code>) when creating new databases</dd>
</dl>

<div class="doc-callout doc-callout-info not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-circle-info text-blue-600"></i> Prefix note</p>
    <p class="text-sm text-slate-600 mb-0">The tenant DB prefix is set in <code>config/tenancy.php</code> as <code>tenant</code>. It is not controlled by a <code>TENANCY_DATABASE_PREFIX</code> env variable unless you customize that config file.</p>
</div>

<h2 id="first-install">First-time installation</h2>
<ol class="doc-steps">
    <li><strong>Clone the repository</strong> and enter the project directory.</li>
    <li><strong>Install PHP dependencies:</strong><br><code>composer install --optimize-autoloader --no-dev</code></li>
    <li><strong>Install Node dependencies and build frontend assets:</strong><br><code>npm install &amp;&amp; npm run build</code></li>
    <li><strong>Create environment file:</strong><br><code>cp .env.example .env</code> — then edit for PostgreSQL (see Environment variables).</li>
    <li><strong>Generate application key:</strong><br><code>php artisan key:generate</code></li>
    <li><strong>Create storage symlink</strong> (required for uploaded logos/images):<br><code>php artisan storage:link</code></li>
    <li><strong>Run central migrations:</strong><br><code>php artisan migrate --force --database=central</code></li>
    <li><strong>Seed central database</strong> in exact order (see Central seeding) — ModuleSeeder → PlanModuleSeeder → SuperAdminSeeder.</li>
    <li><strong>Set filesystem permissions</strong> (Linux):<pre><code>sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
sudo chmod -R 755 public</code></pre></li>
    <li><strong>Cache for production:</strong><pre><code>php artisan config:cache
php artisan route:cache
php artisan view:cache</code></pre></li>
    <li><strong>Configure web server</strong> document root to the <code>public/</code> folder (not project root).</li>
    <li><strong>Log in to Super Admin</strong> at <code>{APP_URL}/super-admin/login</code> with default credentials (change password immediately).</li>
    <li><strong>Create your first tenant</strong> from <code>/super-admin/tenants/create</code>.</li>
    <li><strong>Set up cron</strong> for Laravel scheduler and a queue worker (see Queue, cron, SSL).</li>
</ol>

<h3>Web server document root</h3>
<p>The only folder that should be publicly accessible is <code>public/</code>. Example Nginx:</p>
<pre><code>root /var/www/maccpro/public;
index index.php;
location / { try_files $uri $uri/ /index.php?$query_string; }
location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
    fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    include fastcgi_params;
}
client_max_body_size 20M;</code></pre>

<h3>Composer shortcuts (local only)</h3>
<pre><code>composer setup   # install, copy .env, key, migrate (SQLite default), npm build
composer dev     # php artisan serve + queue + pail + vite dev server</code></pre>
<p><code>composer setup</code> uses <code>.env.example</code> which defaults to SQLite — for multi-tenant testing you must switch to PostgreSQL manually.</p>

<h2 id="env">Environment variables</h2>
<p>The checked-in <code>.env.example</code> is minimal. For production multi-tenant deployment, configure at least:</p>
<pre><code>APP_NAME="Maccpro"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-central-domain.com
APP_KEY=                         # php artisan key:generate

DB_CONNECTION=central
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=multi-pos
DB_USERNAME=postgres
DB_PASSWORD=your_secure_password
DB_TEMPLATE_DATABASE=postgres

CENTRAL_DOMAINS=your-central-domain.com,www.your-central-domain.com

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database</code></pre>

<h3>What CENTRAL_DOMAINS does</h3>
<p>Comma-separated hostnames that serve the <strong>central</strong> application (landing page, Super Admin, central docs). Default in config includes <code>127.0.0.1</code>, <code>localhost</code>, and port variants for local dev. Every other hostname must be registered as a tenant domain in the database.</p>

<h3>Security &amp; branding (Super Admin)</h3>
<table>
    <thead><tr><th>Variable</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>MASTER_PASSWORD</code></td><td>Password to access any tenant store from Super Admin (default in code: <code>master123</code> if unset — change immediately)</td></tr>
        <tr><td><code>SUPER_ADMIN_READ_ONLY_COMPLIANCE_MODE</code></td><td>When <code>true</code>, blocks all write actions in Super Admin panel</td></tr>
        <tr><td><code>DEMO_MODE</code></td><td>Forces read-only mode across the platform</td></tr>
        <tr><td><code>SUPER_ADMIN_BRAND_*</code></td><td>Tagline, colors, logo path, favicon, support email/phone, maintenance text</td></tr>
        <tr><td><code>SUPER_ADMIN_LOGIN_NOTIFY_*</code></td><td>Email/SMS alerts on Super Admin login success or failure</td></tr>
        <tr><td><code>READ_ONLY_COMPLIANCE_MODE</code></td><td>Tenant-side read-only demo mode</td></tr>
    </tbody>
</table>

<h3>Mail (SMTP)</h3>
<pre><code>MAIL_MAILER=smtp
MAIL_HOST=mail.example.com
MAIL_PORT=465
MAIL_SCHEME=ssl
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="${APP_NAME}"</code></pre>

<h3>SMS</h3>
<pre><code>SMS_ENABLED=true
SMS_PROVIDER=joypur          # or twilio
TWILIO_ACCOUNT_SID=
TWILIO_AUTH_TOKEN=
TWILIO_FROM_NUMBER=
SMS_JOYPUR_API_KEY=
SMS_JOYPUR_SENDER_ID=
SMS_JOYPUR_API_URL=</code></pre>

<h3>Payment gateways (Super Admin invoice billing)</h3>
<p><strong>bKash:</strong> <code>BKASH_SANDBOX</code>, <code>BKASH_APP_KEY</code>, <code>BKASH_APP_SECRET</code>, <code>BKASH_USERNAME</code>, <code>BKASH_PASSWORD</code>, <code>BKASH_CALLBACK_URL</code></p>
<p><strong>PipraPay:</strong> <code>PIPRAPAY_SANDBOX</code>, <code>PIPRAPAY_API_KEY</code>, <code>PIPRAPAY_API_SECRET</code>, callback/webhook URLs, <code>PIPRAPAY_TIMEOUT</code></p>
<p><strong>UddoktaPay:</strong> <code>UDDOKTAPAY_SANDBOX</code>, <code>UDDOKTAPAY_API_KEY</code>, base/production URLs, callback/webhook URLs</p>

<h3>Accounting sync (tenant setting, optional)</h3>
<p><code>QUICKBOOKS_CLIENT_ID</code>, <code>QUICKBOOKS_CLIENT_SECRET</code>, <code>QUICKBOOKS_REDIRECT_URI</code>, <code>QUICKBOOKS_ENVIRONMENT</code></p>
<p><code>XERO_CLIENT_ID</code>, <code>XERO_CLIENT_SECRET</code>, <code>XERO_REDIRECT_URI</code></p>

<h2 id="central-seed">Central seeding (order matters)</h2>
<div class="doc-callout doc-callout-danger not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-circle-xmark text-red-600"></i> Never skip ModuleSeeder</p>
    <p class="text-sm text-slate-600 mb-0"><code>PlanModuleSeeder</code> links plans to modules by slug. If modules do not exist, seeding fails or plans have no features. Always run seeders in the order below on a fresh install.</p>
</div>

<pre><code># 1. Modules (REQUIRED FIRST)
php artisan db:seed --class=Database\\Seeders\\ModuleSeeder --force

# 2. Plans and plan–module links
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force

# 3. Super Admin user
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force</code></pre>

<h3>What each seeder creates</h3>
<table>
    <thead><tr><th>Seeder</th><th>Creates</th><th>Safe to re-run on production?</th></tr></thead>
    <tbody>
        <tr><td><strong>ModuleSeeder</strong></td><td>Full module tree (Master Data, Orders, Inventory, Reports, Accounting, Accounts, Marketing + sub-modules). Truncates and rebuilds modules; preserves plan links by slug.</td><td>Only via Super Admin → Modules → Seed (understand impact first)</td></tr>
        <tr><td><strong>PlanModuleSeeder</strong></td><td>Plans Basic ($0), Pro ($99.99), Enterprise ($299.99) with resource limits and module assignments</td><td>No — deletes and recreates plans</td></tr>
        <tr><td><strong>SuperAdminSeeder</strong></td><td>User <code>admin@pos.local</code> / <code>password</code>, <code>is_super_admin=true</code></td><td>No — may duplicate user</td></tr>
    </tbody>
</table>

<h3>Default Super Admin login (after seeding)</h3>
<ul>
    <li>URL: <code>/super-admin/login</code></li>
    <li>Email: <code>admin@pos.local</code></li>
    <li>Password: <code>password</code></li>
</ul>
<p>Change this password on first login. You can also update email/password under Super Admin → Settings → System Branding → Account.</p>

<h2 id="tenants">Tenant provisioning and seeding</h2>
<h3>Recommended: Super Admin UI</h3>
<ol class="doc-steps">
    <li>Go to <code>/super-admin/tenants/create</code>.</li>
    <li>Enter <strong>Tenant ID</strong> (short slug, e.g. <code>demo</code>) — becomes database name suffix.</li>
    <li>Enter <strong>Domain</strong> (e.g. <code>demo.yourdomain.com</code> or <code>demo.localhost</code> for local testing).</li>
    <li>Select a <strong>Plan</strong> — controls modules and resource limits.</li>
    <li>Set trial/subscription dates if needed.</li>
    <li>Enter tenant <strong>Admin name, email, password</strong> (minimum 8 characters, confirmed).</li>
    <li>If plan price &gt; 0, an invoice may be generated — complete payment before tenant is fully created.</li>
    <li>Submit — wait for database creation and migrations to finish.</li>
</ol>

<h3>Artisan alternatives</h3>
<pre><code>php artisan tenant:create demo demo.localhost
php artisan tenant:list
php artisan tenant:migrate-manual demo
php artisan tenant:create-admin demo --email=admin@store.com --password=secret123 --name="Store Admin"
php artisan admin:credentials --tenant=demo
php artisan tenant:add-domain demo shop.localhost</code></pre>

<h3>Optional tenant data seeders</h3>
<p>These are <strong>not</strong> run automatically on tenant create (only PermissionSeeder + admin user are):</p>
<pre><code># Full demo/onboarding dataset for one tenant
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\TenantFullSeeder

# Permissions only
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\PermissionSeeder

# Product attribute presets (all tenants)
php artisan tenants:run product-attributes:seed-preset --option=replace=0

# Set Manager PIN for sensitive pages
php artisan manager-pin:set 1234 --tenant=demo

# Grant admin role to a user
php artisan user:assign-admin 2 --tenant=demo</code></pre>

<h3>TenantFullSeeder includes</h3>
<p>PermissionSeeder, sample warehouse/categories/products/suppliers/customers, receipt template, default account groups, sample accounting data, loyalty settings.</p>

<h2 id="local-dev">Local development</h2>
<h3>Sample .env for 127.0.0.1</h3>
<pre><code>APP_URL=http://127.0.0.1:8000
DB_CONNECTION=central
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=multi-pos
DB_USERNAME=postgres
DB_PASSWORD=yourpassword
DB_TEMPLATE_DATABASE=postgres
CENTRAL_DOMAINS=127.0.0.1,localhost,127.0.0.1:8000,localhost:8000
SESSION_DRIVER=database</code></pre>

<h3>Enable PostgreSQL in PHP (Windows)</h3>
<p>In <code>php.ini</code>, uncomment:</p>
<pre><code>extension=pdo_pgsql
extension=pgsql</code></pre>
<p>Restart <code>php artisan serve</code> after changing <code>php.ini</code>.</p>

<h3>Test tenant subdomains locally</h3>
<p>Add to hosts file (<code>C:\Windows\System32\drivers\etc\hosts</code> or <code>/etc/hosts</code>):</p>
<pre><code>127.0.0.1 demo.localhost</code></pre>
<p>Create tenant with domain <code>demo.localhost</code>, then open <code>http://demo.localhost:8000/login</code>.</p>

<h3>Dev workflow</h3>
<pre><code>composer dev</code></pre>
<p>Runs: HTTP server on :8000, queue listener, log tail (Pail), and Vite dev server concurrently.</p>

<h2 id="updates">Updating an existing deployment</h2>
<p>After pulling new code — run migrations only; do not re-seed central database on production unless you know the seeder is safe:</p>
<pre><code>cd /path/to/maccpro
git pull origin main
composer install --optimize-autoloader --no-dev
npm install
npm run build
php artisan migrate --force --database=central
php artisan tenants:migrate --force
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo systemctl restart php8.2-fpm
sudo systemctl reload nginx
sudo supervisorctl restart all</code></pre>

<h3>Single tenant migration</h3>
<pre><code>php artisan tenants:migrate --force --tenants=demo
php artisan migrate:status --database=central
php artisan tenants:migrate --pretend</code></pre>

<h2 id="artisan">Useful Artisan commands</h2>
<table>
    <thead><tr><th>Command</th><th>When to use</th></tr></thead>
    <tbody>
        <tr><td><code>php artisan migrate --database=central</code></td><td>Update central schema</td></tr>
        <tr><td><code>php artisan tenants:migrate --force</code></td><td>Update all tenant schemas</td></tr>
        <tr><td><code>php artisan tenants:seed --tenants=ID --class=...</code></td><td>Run a seeder inside one tenant</td></tr>
        <tr><td><code>php artisan tenant:list</code></td><td>List tenants, domains, DB names</td></tr>
        <tr><td><code>php artisan admin:credentials</code></td><td>Show Super Admin credentials</td></tr>
        <tr><td><code>php artisan admin:credentials --tenant=demo</code></td><td>Show tenant admin credentials stored in tenant data</td></tr>
        <tr><td><code>php artisan db:structure --central</code></td><td>Summary of central tables</td></tr>
        <tr><td><code>php artisan db:structure --tenant=demo</code></td><td>Summary of tenant tables</td></tr>
        <tr><td><code>php artisan up</code> / <code>down</code></td><td>Maintenance mode (also via Super Admin UI)</td></tr>
    </tbody>
</table>

<h3>Scheduled tasks (require cron)</h3>
<table>
    <thead><tr><th>Schedule</th><th>Command</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td>Daily 09:00</td><td><code>pos:send-po-reminders</code></td><td>Purchase order payment/delivery reminders</td></tr>
        <tr><td>Daily 00:05</td><td><code>emi:mark-overdue</code></td><td>Mark overdue EMI installments</td></tr>
        <tr><td>Hourly</td><td><code>reports:send-scheduled</code></td><td>Email scheduled reports</td></tr>
        <tr><td>Every 5 min</td><td><code>woocommerce:sync-scheduled</code></td><td>WooCommerce product/order sync</td></tr>
        <tr><td>Daily 09:10</td><td><code>notifications:auto-smart-alerts</code></td><td>Renewal and resource-limit alerts to tenants</td></tr>
    </tbody>
</table>

<h2 id="services">Queue worker, scheduler, storage</h2>
<h3>Queue worker</h3>
<pre><code>php artisan queue:work --sleep=3 --tries=3 --max-time=3600</code></pre>
<p>Run under Supervisor in production. Default queue driver is <code>database</code> — central migrations must include the <code>jobs</code> table.</p>

<h3>Laravel scheduler (cron)</h3>
<pre><code>* * * * * cd /path/to/maccpro && php artisan schedule:run >> /dev/null 2>&1</code></pre>
<p>Run as the web server user (<code>www-data</code> on Ubuntu).</p>

<h3>Storage link</h3>
<pre><code>php artisan storage:link</code></pre>
<p>Creates <code>public/storage</code> → <code>storage/app/public</code>. Required for product images, store logos, and branding uploads.</p>

<h3>Backups</h3>
<ul>
    <li>Back up the <strong>central</strong> PostgreSQL database regularly.</li>
    <li>Back up each <strong>tenant</strong> database separately (or use Super Admin per-tenant JSON backup from tenant detail page).</li>
    <li>JSON backup from UI supports optional date filter — partial backups are not full disaster recovery unless intentional.</li>
</ul>

<h2 id="dns-ssl">DNS &amp; SSL setup</h2>
<h3>Central domain DNS</h3>
<pre><code>A  @    → server IP
A  www  → server IP</code></pre>

<h3>Tenant subdomains (wildcard recommended)</h3>
<pre><code>A  *    → server IP</code></pre>
<p>Allows <code>demo.yourdomain.com</code>, <code>shop.yourdomain.com</code>, etc. without new DNS records per tenant.</p>

<h3>Environment after DNS is live</h3>
<pre><code>APP_URL=https://your-central-domain.com
CENTRAL_DOMAINS=your-central-domain.com,www.your-central-domain.com</code></pre>
<p>Do <strong>not</strong> put tenant subdomains in <code>CENTRAL_DOMAINS</code>.</p>

<h3>SSL (Let's Encrypt example)</h3>
<pre><code>sudo certbot --nginx -d your-domain.com -d www.your-domain.com
# Wildcard (DNS challenge):
sudo certbot certonly --manual --preferred-challenges dns -d "*.your-domain.com" -d your-domain.com</code></pre>
<p>All domains must point to the same <code>public/</code> document root — one Laravel app serves all tenants by hostname.</p>

<h2 id="troubleshooting">Troubleshooting</h2>
<table>
    <thead><tr><th>Problem</th><th>Cause</th><th>Solution</th></tr></thead>
    <tbody>
        <tr><td><strong>could not find driver</strong> (pgsql)</td><td>PHP missing <code>pdo_pgsql</code></td><td>Enable extension in <code>php.ini</code>; restart PHP-FPM / dev server. Verify: <code>php -m | findstr pgsql</code></td></tr>
        <tr><td>PlanModuleSeeder fails</td><td>Modules not seeded</td><td>Run ModuleSeeder first</td></tr>
        <tr><td>Tenant DB not created</td><td>DB user lacks CREATE DATABASE</td><td>Grant privilege; check <code>DB_TEMPLATE_DATABASE=postgres</code> exists</td></tr>
        <tr><td>Super Admin 404 on tenant domain</td><td>Wrong host context</td><td>Use central domain from <code>CENTRAL_DOMAINS</code></td></tr>
        <tr><td>Tenant domain shows central landing</td><td>Domain not registered</td><td>Add domain in Super Admin or <code>tenant:add-domain</code>; fix DNS</td></tr>
        <tr><td>Blank CSS/JS</td><td>Assets not built</td><td><code>npm run build</code>; confirm web root is <code>public/</code></td></tr>
        <tr><td>500 Internal Server Error</td><td>Permissions / missing key</td><td>Check <code>storage/logs/laravel.log</code>; <code>APP_KEY</code>; chmod 775 on storage</td></tr>
        <tr><td>Session errors on first load</td><td><code>SESSION_DRIVER=database</code> without sessions table</td><td>Run central migrations</td></tr>
        <tr><td>Maintenance lockout</td><td>App in down mode</td><td>POST <code>/maintenance/unlock</code> with <code>MASTER_PASSWORD</code>, or <code>php artisan up</code> on server</td></tr>
        <tr><td><code>/docs/tenant</code> 404</td><td>Route cache / duplicate routes</td><td><code>php artisan route:clear</code>; ensure only web.php defines central docs routes</td></tr>
        <tr><td>cPanel DB connection fails</td><td>Host mismatch</td><td>Try <code>DB_HOST=localhost</code> instead of <code>127.0.0.1</code></td></tr>
    </tbody>
</table>

<h2 id="checklist">Post-install checklist</h2>
<ul class="doc-checklist">
    <li>PostgreSQL PHP extensions enabled and verified</li>
    <li>Central migrations completed</li>
    <li>Seed order: ModuleSeeder → PlanModuleSeeder → SuperAdminSeeder</li>
    <li>Super Admin password changed from default</li>
    <li><code>MASTER_PASSWORD</code> set to a strong secret</li>
    <li><code>storage:link</code> run; storage permissions correct</li>
    <li><code>npm run build</code> completed; assets loading</li>
    <li>Web server document root = <code>public/</code></li>
    <li>First tenant created and login tested on tenant domain</li>
    <li>Cron + queue worker running</li>
    <li>SSL certificates installed for central and tenant domains</li>
    <li><code>APP_DEBUG=false</code> in production</li>
    <li>Backups scheduled for central + tenant databases</li>
</ul>
@endsection
