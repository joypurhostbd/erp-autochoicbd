# MACCPRO — Multi Accounting Program

**MACCPRO (Multi Accounting Program)** is a modern, scalable, multi-tenant business management and Point of Sale platform built with Laravel.

It is designed to simplify day-to-day retail, sales, inventory, customer, and business operations from a centralized application.

MACCPRO uses a **multi-tenant architecture**, allowing multiple businesses or organizations to operate independently while sharing the same application infrastructure.

---

## Key Features

- 🏪 Multi-tenant business management
- 🛒 Point of Sale (POS) and sales management
- 📦 Product and inventory management
- 👥 Customer and user management
- 🔐 Role-based access control
- 👑 Super Admin management
- 📊 Business and sales reporting
- 🧩 Modular feature management
- 💳 Subscription and plan-based module management
- 🗄️ Central and tenant database support
- 🚀 Production-ready Laravel architecture

---

## Technology Stack

| Layer                 | Technology                                 |
| --------------------- | ------------------------------------------ |
| Backend               | Laravel 12 / PHP 8.4+                      |
| Frontend              | Vite / JavaScript / React / Tailwind CSS   |
| Database              | PostgreSQL (Multi-database Tenancy)        |
| Multi-Tenancy         | stancl/tenancy v3.9                        |
| PHP Dependencies      | Composer                                   |
| Frontend Dependencies | npm                                        |
| Architecture          | Enterprise Modular Monolith (Porto SAP Inspired) |
| Application Pattern   | Controller → FormRequest → DTO → Policy → Action → Repository Interface → Repository → Model → Resource → Response |
| Cross-Cutting Pipeline| Transaction → Event/Listener → Job/Queue → Notification → Cache → Audit Log → Exception Handling → Observer |
| Deployment            | Production-optimized Laravel configuration |

---

# Installation & Deployment

This guide explains how to install and deploy MACCPRO on a production server.

Before starting, make sure your server meets the required Laravel, PHP, PostgreSQL, Composer, Node.js, and npm requirements for the version of the application being deployed.

---

## 1. Clone or Update the Application

For a fresh installation:

```bash
git clone https://github.com/maccpro/pos.git
cd pos
git switch dev
```

For an existing installation:

```bash
git switch dev
git pull origin dev
```

> For production environments, consider deploying from a stable/release branch or tagged release instead of deploying directly from an active development branch.

---

## 2. Configure the Environment

Create the environment file if it does not already exist:

```bash
cp .env.example .env
```

Review and configure the `.env` file carefully.

Important production settings typically include:

```env
APP_NAME="MULTI ACCOUNTING PROGRAM"
APP_DOMAIN="MACCPRO.COM"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://ap.maccpro.test
CENTRAL_DOMAIN=maccpro.test

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=your_database
DB_USERNAME=your_database_user
DB_PASSWORD=your_secure_password
DB_TEMPLATE_DATABASE=postgres
```

Also review application-specific configuration for:

- Central database
- Tenant database configuration
- Cache
- Sessions
- Queues
- Mail
- Filesystem/storage
- Logging
- Third-party services

### Security

Never commit your production `.env` file, database credentials, API keys, passwords, or other secrets to Git.

---

## 3. Generate the Application Key

For a fresh installation:

```bash
php artisan key:generate
```

> Do not regenerate `APP_KEY` on an existing production installation unless you fully understand the impact. Changing it can invalidate encrypted application data and active sessions.

---

## 4. Install PHP Dependencies

Install optimized production dependencies:

```bash
composer install --no-dev --optimize-autoloader
```

---

## 5. Install Frontend Dependencies

Install frontend dependencies using the lock file:

```bash
npm ci
```

---

## 6. Build Frontend Assets

Compile production frontend assets:

```bash
npm run build
```

---

## 7. Clear Existing Application Caches

Before running migrations or rebuilding production caches:

```bash
php artisan optimize:clear
```

This clears previously generated Laravel caches so outdated configuration does not interfere with deployment.

---

## 8. Run Database Migrations

Run all pending database migrations:

```bash
php artisan migrate --force
```

The `--force` flag is required when running migrations in a production environment.

### Important

Always create a database backup before running production migrations.

Never use destructive migration commands against a production database unless you intentionally want to remove production data.

---

## 9. Run Required Seeders

Run the required system seeders:

```bash
php artisan db:seed --class="Database\\Seeders\\SuperAdminSeeder" --force
php artisan db:seed --class="Database\\Seeders\\PlanModuleSeeder" --force
php artisan db:seed --class="Database\\Seeders\\ModuleSeeder" --force
```

These seeders initialize important application data such as:

- Super Admin configuration
- Plans
- Modules
- Plan-to-module relationships

> Review seeders before running them on an existing production database to confirm that they are safe to execute multiple times.

---

## 10. Configure Storage

If the application uses Laravel's public storage disk, create the symbolic link:

```bash
php artisan storage:link
```

Make sure the web server has the necessary permissions to write to Laravel's required directories, especially:

```text
storage/
bootstrap/cache/
```

---

## 11. Rebuild Production Caches

Generate optimized Laravel caches:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

## 12. Optimize the Application

Run Laravel's production optimization command:

```bash
php artisan optimize
```

---

# Recommended Production Deployment Order

For a standard deployment, the commands can be executed in approximately this order:

```bash
git pull origin dev

composer install --no-dev --optimize-autoloader

npm ci
npm run build

php artisan optimize:clear

php artisan migrate --force

php artisan db:seed --class="Database\\Seeders\\SuperAdminSeeder" --force
php artisan db:seed --class="Database\\Seeders\\PlanModuleSeeder" --force
php artisan db:seed --class="Database\\Seeders\\ModuleSeeder" --force

php artisan storage:link

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

php artisan optimize
```

---

# Production Configuration Checklist

Before making the application publicly accessible, verify the following:

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_URL` uses the correct production domain
- [ ] PostgreSQL credentials are correct
- [ ] Central database configuration is correct
- [ ] Tenant database configuration is correct
- [ ] Production database has been backed up
- [ ] Application key is configured
- [ ] Composer production dependencies are installed
- [ ] Frontend assets are built
- [ ] Database migrations completed successfully
- [ ] Required seeders completed successfully
- [ ] Storage link is configured if required
- [ ] `storage` and `bootstrap/cache` permissions are correct
- [ ] Laravel caches have been rebuilt
- [ ] HTTPS/SSL is enabled
- [ ] Sensitive credentials are not stored in the repository
- [ ] Production logging is configured
- [ ] Queue workers are configured if queues are used
- [ ] Scheduled tasks are configured if Laravel Scheduler is used

---

# Laravel Scheduler

If MACCPRO uses scheduled Laravel commands, configure your server's cron job to run the Laravel scheduler.

Example:

```bash
* * * * * php /path/to/maccpro/artisan schedule:run >> /path/to/maccpro/schedule_log.txt 2>&1
```

Replace `/path/to/maccpro` with the actual application directory.

---

# Queue Workers

If the application uses Laravel queues, configure a process manager such as Supervisor or another supported process manager to keep queue workers running.

Example Laravel worker command:

```bash
php artisan queue:work --sleep=3 --tries=3
```

Queue worker configuration should be adjusted according to the production environment and workload.

After deploying new application code, queue workers may also need to be restarted:

```bash
php artisan queue:restart
```

If MACCPRO uses queue Laravel commands, configure your server's cron job to run the Laravel scheduler.

Example:

```bash
* * * * * php /path/to/maccpro/artisan queue:work --stop-when-empty >> /path/to/maccpro/cron_log.txt 2>&1
```

Replace `/path/to/maccpro` with the actual application directory.

---

# Web Server

The web server document root must point to Laravel's:

```text
/public
```

directory.

Do not expose the Laravel project root directly through the web server.

For example:

```text
/path/to/maccpro/public
```

should be configured as the site's document root.

---

# Production Safety

## Never Run Destructive Database Commands

Do **not** run commands such as:

```bash
php artisan migrate:fresh
```

or:

```bash
php artisan migrate:reset
```

against a production database unless destroying the existing database is explicitly intended.

These commands can permanently remove production data.

Use:

```bash
php artisan migrate --force
```

for normal production migrations.

---

## Back Up Before Deployment

Before performing database migrations or other major production changes, create a verified backup of:

- PostgreSQL databases
- Tenant databases
- Uploaded files
- Important application storage
- Production environment configuration

---

# Updating an Existing Production Installation

A typical application update can follow this process:

```bash
git pull origin dev

composer install --no-dev --optimize-autoloader

npm ci
npm run build

php artisan optimize:clear

php artisan migrate --force

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

php artisan optimize

php artisan queue:restart
```

Run application seeders during an update only when they are required by the release.

---

# Troubleshooting

## Clear Laravel Caches

If configuration, routes, or views appear outdated:

```bash
php artisan optimize:clear
```

Then rebuild production caches:

```bash
php artisan optimize
```

---

## Check Application Logs

Laravel application logs are normally available under:

```text
storage/logs/
```

Review the latest log file when diagnosing application errors.

---

## Database Connection Errors

Verify the PostgreSQL configuration in `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=your_database
DB_USERNAME=your_database_user
DB_PASSWORD=your_secure_password
DB_TEMPLATE_DATABASE=postgres
```

Also verify that:

- PostgreSQL is running
- The database exists
- The database user has the required permissions
- The application server can connect to PostgreSQL
- Central and tenant database configurations are correct

---

## Permission Errors

Ensure the web-server user can write to:

```text
storage/
bootstrap/cache/
```

Avoid giving unnecessarily broad permissions such as `777` on production systems.

---

# Project Architecture

MACCPRO is engineered as an **Enterprise Modular Monolith** inspired by the **Porto Software Architectural Pattern (SAP)** and powered by **stancl/tenancy** multi-database isolation.

The codebase strictly decouples cross-cutting infrastructure into the **Ship** layer and organizes all business domain features into self-contained **Modules**.

---

## 1. Directory Structure Topology

```text
app/
├── Ship/                                    # Core Shared Foundation / Infrastructure (Porto Ship)
│   ├── Abstracts/
│   │   ├── Actions/Action.php               # Base invokable action (asController, run, dual JSON/HTML response)
│   │   └── Dtos/Dto.php                     # Base reflection-cast Data Transfer Object
│   ├── Middleware/                          # Shared middleware (TenantAuth, CheckPermission, CheckPlanModule, etc.)
│   ├── Providers/
│   │   ├── ModuleServiceProvider.php        # Dynamic module auto-discovery & registration
│   │   └── StorageServiceProvider.php       # Dynamic tenant storage binder
│   ├── Services/                            # Cross-cutting enterprise services
│   │   ├── CentralPlatform/                 # Central platform API client & drivers
│   │   ├── EventBus.php                     # Decoupled cross-module domain event bus
│   │   ├── OutboxService.php                # Transactional outbox pattern publisher
│   │   ├── TaxCalculatorService.php         # Universal tax computation service
│   │   ├── BarcodeGeneratorService.php      # Barcode/QR generation engine
│   │   ├── SsrfProtectionService.php        # Webhook SSRF security validator
│   │   └── IdempotencyService.php           # Distributed request idempotency guard
│   ├── Storage/                             # Pluggable multi-tenant file storage engine
│   │   └── Adapters/                        # S3, Cloudflare R2, Local, & BYOS storage adapters
│   └── Tenancy/                             # Multi-tenant execution infrastructure
│       ├── Bootstrappers/                   # Dynamic storage & tenant runtime bootstrappers
│       ├── Commands/                        # Standalone tenant migrate, rollback, and seed commands
│       └── Resolvers/                       # Standalone & normalized domain tenant resolvers
│
└── Modules/                                 # 14 Self-Contained Business Domain Modules
    ├── Accounting/                          # Double-entry general ledger, vouchers, financial accounts
    ├── Banking/                             # Cash registers, bank accounts, balance reconciliations
    ├── Crm/                                 # Customers, credit wallets, loyalty points, dues
    ├── Hr/                                  # Employees, departments, payroll, attendance
    ├── Identity/                            # User authentication, profiles, RBAC roles & permissions
    ├── Integrations/                        # E-commerce (WooCommerce), payment gateways (bKash, PipraPay, UddoktaPay)
    ├── Inventory/                           # Warehouses, stock tracking, FIFO/LIFO batches, transfers
    ├── Partner/                             # Reseller & partner SaaS ecosystem
    ├── Product/                             # Product catalog, variants, barcode generation, serials, units
    ├── Purchase/                            # Purchase orders, vendor management, receiving, returns
    ├── Reports/                             # Comprehensive analytics, sales, stock, and financial reports
    ├── Sales/                               # POS terminal, sales orders, returns, EMI, quotations
    ├── Settings/                            # Business configuration, print receipt templates, tax rules
    └── SuperAdmin/                          # Multi-tenant SaaS administration, plans, module subscriptions
```

---

## 2. Standard Module Internal Architecture

Every module inside `app/Modules/{ModuleName}/` follows a clean, decoupled layer structure:

```text
app/Modules/{ModuleName}/
├── Actions/              # Single-responsibility business workflows (inherits App\Ship\Abstracts\Actions\Action)
├── Commands/             # Module-scoped Artisan CLI commands
├── Contracts/            # Persistence & domain interfaces (e.g. SalesRepositoryInterface)
├── Dtos/                 # Strongly-typed Data Transfer Objects (inherits App\Ship\Abstracts\Dtos\Dto)
├── Events/               # Domain event declarations (e.g. SaleCompletedEvent, VoucherPostedEvent)
├── Jobs/                 # Background queue jobs (e.g. ProcessSalesOrderFulfillmentJob)
├── Listeners/            # Domain event listeners
├── Models/               # Eloquent models (HasTenantScope, Auditable, OptimisticLock)
├── Policies/             # Authorization policies
├── Providers/            # Module service provider (e.g. SalesServiceProvider)
├── Repositories/         # Repository implementations accessing models/query builder
├── Requests/             # Form Requests handling HTTP validation & authorization
├── Routes/               # Isolated routing definitions
│   ├── api.php           # Module API endpoints
│   └── web.php           # Module Web endpoints
├── Services/             # Domain calculation & business verification services
├── Tests/                # Module-scoped Unit and Feature test suites
└── UI/                   # User Interface presentation layer
    ├── API/
    │   ├── Controllers/  # Thin REST API controllers
    │   └── Resources/    # Eloquent API transformation resources
    └── WEB/
        ├── Controllers/  # Thin Web controllers
        └── Views/        # Module Blade view templates
```

---

## 3. End-to-End Application Execution Flow

Write operations and core business workflows follow an explicit, layered pipeline:

```text
Client Request (Web Browser / POS Client / API)
  │
  ▼
Tenant Identification & Domain Resolution (stancl/tenancy)
  │
  ▼
Middleware Pipeline (TenantAuth, CheckPlanModule, CashSession, ApiRateLimit)
  │
  ▼
Controller (UI/WEB or UI/API thin orchestration)
  │
  ▼
FormRequest (Input validation, type sanitization, permission boundary)
  │
  ▼
Data Transfer Object — DTO (Structured, typed transport payload)
  │
  ▼
Policy / Authorization Gate (Tenant ownership & role capability verification)
  │
  ▼
Domain Action (Single-responsibility business logic orchestration)
  │
  ▼
Repository Interface & Implementation (Persistence contract & database queries)
  │
  ▼
Eloquent Model (PostgreSQL entity with tenant scope, audit timestamps)
  │
  ▼
Resource / Transformer (API Resource or Blade View Template)
  │
  ▼
Response (Standardized JSON payload or Web View / Redirect)
```

> **Read-Heavy Optimization:** For high-throughput read operations (reports, data exports, dashboard listings), controllers or query services may query Eloquent models or Query Builder directly to eliminate unnecessary abstraction overhead and maximize database performance.

---

## 4. Enterprise Cross-Cutting Concerns Pipeline

Every critical business action coordinates across a standardized cross-cutting pipeline:

```text
┌────────────────────────────────────────────────────────────────────────────────────────┐
│                              CROSS-CUTTING PIPELINE                                    │
├──────────────────────┬─────────────────────────────────────────────────────────────────┤
│ 1. Transaction       │ DB::transaction() boundaries enclosing all multi-table writes   │
├──────────────────────┼─────────────────────────────────────────────────────────────────┤
│ 2. Event / Listener  │ Domain Events published via EventBus for loose cross-module sync │
├──────────────────────┼─────────────────────────────────────────────────────────────────┤
│ 3. Job / Queue       │ Transactional Outbox pattern & asynchronous worker processing   │
├──────────────────────┼─────────────────────────────────────────────────────────────────┤
│ 4. Notification      │ Multi-channel notifications (SMS, Email, Webhook)               │
├──────────────────────┼─────────────────────────────────────────────────────────────────┤
│ 5. Cache             │ Tenant-isolated Redis cache with tag invalidation               │
├──────────────────────┼─────────────────────────────────────────────────────────────────┤
│ 6. Audit Log         │ Automatic Auditable trait & SuperAdmin audit trail logging      │
├──────────────────────┼─────────────────────────────────────────────────────────────────┤
│ 7. Exception Handler │ Centralized domain exception handling & sanitized API responses │
├──────────────────────┼─────────────────────────────────────────────────────────────────┤
│ 8. Observer          │ Eloquent model lifecycle hooks for stock integrity and tracking │
└──────────────────────┴─────────────────────────────────────────────────────────────────┘
```

---

## 5. Multi-Database Tenancy Architecture

MACCPRO implements strict tenant database isolation:

- **Central PostgreSQL Database:** Manages platform infrastructure, tenants, domains, subscription plans, platform-level configurations, and central administration.
- **Tenant PostgreSQL Databases:** Each tenant operates within an independent, isolated PostgreSQL database containing users, customers, products, sales, inventory, double-entry ledgers, and cash registers.
- **Dynamic Connection Switching:** Handled transparently by `stancl/tenancy` via domain resolution (`subdomain.maccpro.com` or custom domain). Central routes and tenant routes never mix database contexts.

---

# Deployment Notes

Production deployments should be performed carefully and preferably through a controlled deployment process.

Before each release:

1. Back up production data.
2. Review `.env` and infrastructure configuration.
3. Review pending database migrations.
4. Review any required seeders.
5. Deploy the application code.
6. Install production dependencies.
7. Build frontend assets.
8. Run migrations.
9. Rebuild Laravel caches.
10. Restart workers or related services when necessary.
11. Verify critical application functionality after deployment.

---

# Security Recommendations

For production deployments:

- Keep `APP_DEBUG=false`.
- Use HTTPS.
- Protect production credentials.
- Use strong database passwords.
- Restrict database network access.
- Keep PHP, Laravel, Composer packages, Node.js dependencies, PostgreSQL, and the operating system updated.
- Use least-privilege permissions for application and database users.
- Do not expose `.env`, Git metadata, logs, backups, or internal application files publicly.
- Keep regular database and file backups.
- Monitor application and server logs.

---

# Repository

```text
https://github.com/maccpro/pos
```

Default deployment branch documented in this guide:

```text
dev
```

For public or production releases, using a dedicated production/release branch or version tag is recommended.

---

# License

Add the project's applicable license information here.

---

# Support

For deployment questions, bug reports, or project-specific support, use the project's official issue tracker or the support channel maintained by the MACCPRO team.

---

**MACCPRO — Multi Accounting Program**

A scalable multi-tenant platform for modern retail, accounting, sales, inventory, and business operations.
