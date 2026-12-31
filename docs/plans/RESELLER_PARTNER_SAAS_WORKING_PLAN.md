# MACCPRO ERP — RESELLER / PARTNER SAAS ARCHITECTURE
## Production Architectural Working Plan & Deep Repository Audit

---

## 1. Executive Summary

MACCPRO ERP is currently a multi-tenant enterprise ERP platform built on **Laravel 12**, **PostgreSQL**, and **`stancl/tenancy` v3.9**, utilizing a clean **Modular Monolith** architecture across 13 core modules. The system currently provides a two-tier SaaS topology:
1. **Platform Control Plane (SuperAdmin)**: Centralized management of global plans, module catalogs, subscription lifecycles, platform billing invoices, SMS wallets, storage governance, and tenant provisioning.
2. **Tenant Plane (ERP Stores)**: Fully isolated PostgreSQL databases per tenant, containing full-featured ERP domains (POS, Inventory, Accounting, Sales, Purchase, CRM, HR, Banking, and Integrations).

This document establishes the official architectural working plan for expanding MACCPRO into a **Three-Tier Commercial SaaS Platform**, enabling business partners to purchase wholesale SaaS capability, apply white-label branding, assemble bespoke packages, and resell MACCPRO ERP instances to their own customer base.

### Core Architectural Stance
* **Reseller is a Control Plane Authority, NOT an ERP Tenant**: A reseller is a commercial intermediary and administrative authority residing in the central management plane. Resellers must **never** be modeled as regular ERP tenants. Modeling a reseller as a tenant would contaminate the tenant plane with control-plane privileges and force control-plane operations through double-entry ERP ledgers.
* **Reseller Must Never Become SuperAdmin**: Resellers operate within a strictly scoped, isolated organizational perimeter (`Partner` boundary) with restricted privileges. SuperAdmin retains supreme platform governance, catalog definition, physical infrastructure control, and cross-reseller isolation enforcement.
* **Strict Entitlement Boundary (Wholesale Envelope)**: A reseller can only package and resell modules, features, and resource quotas that the platform has explicitly granted to that reseller's wholesale contract. Server-side validation strictly prohibits any package definition from exceeding platform-allocated limits.
* **Decoupled Billing & Ledger Isolation**: Commercial SaaS billing (subscriptions, wholesale credits, recurring invoices) remains strictly isolated in the central control plane. Tenant ERP double-entry accounting (sales, purchases, general ledgers, cash flows) remains untouched and unpolluted.

---

## 2. Repository Audit Findings

An exhaustive, read-only audit of the physical codebase (`composer.json`, `app/`, `database/migrations/`, `routes/`, `config/`, and existing test suites) was performed. Below are the verified empirical findings against initial hypotheses:

| Component / Hypothesis | Actual Codebase Status | Primary Source File(s) | Verification Details |
| :--- | :--- | :--- | :--- |
| **Framework Baseline** | Verified: Laravel 12.0 on PHP 8.3 / 8.4 | `composer.json:12,16` | `"laravel/framework": "^12.0"`, `"php": "^8.3 \|\| ^8.4"` |
| **Multi-Tenancy Engine** | Verified: `stancl/tenancy` v3.9 | `composer.json:22`, `config/tenancy.php` | Multi-database tenancy using PostgreSQL (`PostgreSQLDatabaseManager`). Separate DB per tenant (`tenant<id>`). |
| **Architecture Pattern** | Verified: Modular Monolith | `app/Modules/*` (13 modules) | Modules: `Accounting`, `Banking`, `Crm`, `Hr`, `Identity`, `Integrations`, `Inventory`, `Product`, `Purchase`, `Reports`, `Sales`, `Settings`, `SuperAdmin`. |
| **Central Database** | Verified: Dedicated `central` connection | `config/database.php`, `config/tenancy.php:40` | Models specify `protected $connection = 'central'`. Central tables: `users`, `tenants`, `domains`, `plans`, `modules`, `plan_module`, `subscriptions`, `invoices`, `sms_packages`, `tenant_sms_wallets`, `backup_destinations`. |
| **Tenant Database** | Verified: Dedicated `tenant_template` connection | `config/tenancy.php:46`, `database/migrations/tenant/*` | 195 tenant migrations. Tenant database hosts ERP business models (`products`, `sales_orders`, `vouchers`, `customers`, `users`, `roles`, etc.). |
| **Plan Management** | Verified: Global `Plan` model on Central DB | `app/Modules/SuperAdmin/Models/Plan.php` | Relational columns: `price`, `yearly_price`, `max_users`, `max_products`, `max_warehouses`, `max_orders_per_month`, `storage_limit_mb`, `features` (JSON). BelongsToMany `Module`. |
| **Subscription Lifecycle** | Verified: Central `Subscription` model | `app/Modules/SuperAdmin/Models/Subscription.php` | Tracks `STATUS_TRIAL`, `STATUS_ACTIVE`, `STATUS_PAST_DUE`, `STATUS_CANCELLED`, `STATUS_EXPIRED`. End dates, amounts, billing periods (`monthly`, `yearly`). |
| **Tenant Provisioning** | Verified: Action + Job Pipeline | `app/Modules/SuperAdmin/Actions/CreateTenantAction.php`, `app/Providers/TenancyServiceProvider.php:28` | Synchronous/Asynchronous pipeline: `CreateTenantDatabase` -> `MigrateTenantDatabase` -> `CreateTenantAdminUser`. |
| **Access & Grace Period** | Verified: Multi-stage lockout | `app/Modules/SuperAdmin/Models/Tenant.php:148-267`, `app/Ship/Middleware/TenantAuth.php` | Active -> Read-only Grace Period (7 days) -> Captive Renewal Mode -> Full Suspension/Deactivation. |
| **Impersonation / SSO** | Verified: Token-based cross-domain auth | `app/Modules/SuperAdmin/Actions/ImpersonateTenantAction.php`, `TenantAuthController.php:548-645` | SuperAdmin impersonation via encrypted payload; Tenant Owner SSO via Central Client Portal (`verifyTenantOwnerSsoToken`). |
| **Limit Enforcement** | Verified: Server-side `ResourceLimitService` | `app/Modules/SuperAdmin/Services/ResourceLimitService.php` | Validates limits on Users, Products, Customers, Warehouses, and Monthly Orders before creation. Wired across 10+ modules. |
| **Module Enforcement** | Verified: `CheckPlanModule` middleware & Blade directives | `app/Ship/Middleware/CheckPlanModule.php`, `AppServiceProvider.php:90` | Evaluates `$tenant->hasModule($slug)`. Enterprise plan has hardcoded bypass (`plan === 'enterprise'`). |

---

## 3. Current Architecture Map

```text
===================================================================================================
                                MACCPRO PLATFORM CONTROL PLANE (Central DB)
===================================================================================================
 [SuperAdmin UI & APIs]
   │
   ├── User (is_super_admin = true)
   ├── Platform Plans (global catalog: basic, pro, enterprise)
   ├── Platform Modules (registry of ERP capabilities: pos, inventory, accounts, etc.)
   ├── Plan_Module (pivot table assigning modules to platform plans)
   ├── Central Invoices (SaaS subscription invoices, bKash/PipraPay/UddoktaPay checkout)
   ├── Backup Destinations (S3, Cloudflare R2, Local storage governance)
   ├── Central SMS Wallets (Tenant SMS credit balances & packages)
   └── Central Tenant Registry (`tenants` table)
         │
         ├── Tenant Record (id, user_id, plan, is_active, is_suspended, subscription_ends_at)
         ├── Domains (e.g. store1.maccpro.test, clientdomain.com)
         └── Subscriptions (`subscriptions` table tracking start/ends_at, billing status)
                                 │
                                 │ stancl/tenancy Domain Resolver
                                 ▼
===================================================================================================
                                     TENANT PLANE (Tenant DB)
===================================================================================================
 [Tenant Store / Instance: pgsql connection 'tenant<id>']
   │
   ├── Tenant Users (`users`, `roles`, `permissions` - Spatie-like custom RBAC)
   ├── Store Settings (`settings` table - store name, receipt templates, manager PIN)
   ├── Product & Catalog (`products`, `categories`, `batches`, `product_serials`, `warranties`)
   ├── Inventory (`warehouses`, `stock_ledgers`, `stock_adjustments`, `stock_transfers`)
   ├── Sales & POS (`sales_orders`, `sales_order_items`, `payments`, `cash_registers`, `coupons`)
   ├── Purchase (`purchase_orders`, `purchase_order_items`, `suppliers`, `purchase_returns`)
   ├── Accounting Ledger (`account_groups`, `ledger_accounts`, `vouchers`, `voucher_entries`)
   ├── Banking (`banks`, `bank_transfers`, `cash_bank_movements`)
   ├── CRM (`customers`, `customer_due_transactions`, `customer_store_credit_transactions`)
   └── HR (`employees`, `employee_commissions`, `attendance`, `shifts`)
===================================================================================================
```

---

## 4. Current SaaS Model Analysis

### Answers to Critical Architectural Questions:
1. **Is `Plan` a platform product definition or a commercial package?**
   It is currently both. `app/Modules/SuperAdmin/Models/Plan.php` combines technical entitlement definitions (`max_users`, `max_products`, modules pivot) with retail commercial definitions (`price`, `yearly_price`, `billing_period`).
2. **Can a `Plan` safely be owned by a reseller?**
   **No.** Current `Plan` models are global on the `central` connection with unique slug constraints (`slug` unique index in `2025_12_01_034249_create_plans_table.php`). If resellers create plans directly on this table, name collisions, plan hijacking, and global catalog corruption will occur.
3. **Is `Plan` global or tenant-specific?**
   Global. Tenants reference the plan via `tenants.plan` (slug/name) and `subscriptions.plan_id` (foreign key).
4. **Who controls Plan pricing?**
   SuperAdmin exclusively via `app/Modules/SuperAdmin/UI/WEB/Controllers/PlanController.php`.
5. **Who controls modules?**
   SuperAdmin exclusively via `app/Modules/SuperAdmin/Models/Module.php` and `ManagePlanModulesAction.php`.
6. **Can a tenant have custom package rules?**
   Yes. `Tenant::$resource_limits` JSON column can store store-specific limits overriding the plan defaults.
7. **Are limits hard-coded, JSON-driven, or relational?**
   Hybrid. Default limits are defined as relational columns on `plans` (`max_users`, `max_products`, `max_warehouses`, `max_orders_per_month`, `storage_limit_mb`). When assigned to a tenant, they are cached into `tenants.resource_limits` JSON column.
8. **What is the actual entitlement evaluation path?**
   - **Module Access**: `CheckPlanModule` middleware -> `$tenant->hasModule($slug)` -> checks if `$tenant->plan === 'enterprise'` (bypass) OR queries `Plan::hasModule($slug)` via `plan_module` table.
   - **Resource Limits**: Business Action -> `ResourceLimitService::getLimitError($resource)` -> compares current DB count against `$tenant->resource_limits` -> aborts with error if exceeded.
9. **What is the actual subscription source of truth?**
   `subscriptions` table on `central` connection, combined with mirrored cache columns on `tenants` (`subscription_ends_at`, `trial_ends_at`).
10. **Can the current subscription architecture support a reseller?**
    Not without extension. Currently, a `Subscription` belongs strictly to `Tenant` and `Plan`. It lacks any concept of wholesale pricing, partner margins, reseller ownership, or partner-level billing accounts.
11. **Which existing parts should be reused?**
    - The provisioning pipeline (`CreateTenantDatabase`, `MigrateTenantDatabase`, `CreateTenantAdminUser`).
    - The multi-tenant connection manager (`PostgreSQLDatabaseManager`).
    - Entitlement evaluation engines (`CheckPlanModule`, `ResourceLimitService`).
    - Tenant grace period and captive renewal logic (`Tenant.php:148-267`).
12. **Which existing parts are structurally incompatible?**
    - Single-tier billing: `Invoice` assumes the platform directly bills the tenant owner.
    - Global plan selector: `TenantSubscriptionController::changePlan` queries all active global plans.
    - Hardcoded `enterprise` bypass: `Tenant::hasModule()` automatically returns `true` if `plan === 'enterprise'`.

---

## 5. Core Business Requirement

A reseller/partner organization requires an autonomous commercial boundary:
```text
                       MACCPRO Platform SuperAdmin
                                   │
                ┌──────────────────┴──────────────────┐
                ▼                                     ▼
        Reseller / Partner A                  Reseller / Partner B
       ("CloudERP Solutions")                ("RetailHub Systems")
                │                                     │
         Packages:                             Packages:
         - SME Starter (৳1,200/mo)             - Retail Basic (৳1,000/mo)
         - Enterprise Pro (৳3,000/mo)          - Super POS (৳2,500/mo)
                │                                     │
       ┌────────┴────────┐                   ┌────────┴────────┐
       ▼                 ▼                   ▼                 ▼
Customer Tenant 1   Customer Tenant 2 Customer Tenant 3 Customer Tenant 4
 (Dhaka Mart)      (Chittagong Store) (Sylhet Outlet)   (Khulna Traders)
```

### Critical Reseller Capabilities
* Manage customer accounts and provision dedicated ERP tenants under partner governance.
* Formulate custom retail packages from an approved platform wholesale catalog.
* Establish independent end-customer pricing, billing intervals, and package limits.
* Manage customer subscription states (activate, renew, suspend, upgrade, downgrade).
* Maintain isolated staff accounts with role-based permissions (Partner Owner, Billing, Support).
* White-label the end-customer portal and ERP login experience (custom domain, logo, brand colors).
* Access authorized customer tenants for technical support via audited, time-boxed sessions.

### Critical System Invariant
> **THE RESELLER MUST NEVER BECOME A SUPERADMIN OR GAIN ACCESS TO PLATFORM INFRASTRUCTURE OR OTHER RESELLERS' DATA.**

---

## 6. Most Important Design Decision: Reseller Identity Model

### Evaluation of Options

| Architectural Option | Description | Pros | Cons | Verdict |
| :--- | :--- | :--- | :--- | :--- |
| **Option A: Reseller = Special Tenant** | Reseller is treated as a tenant inside the tenant plane with a "reseller" flag or module. | Quickest naive implementation. Reuses existing tenant registration. | **Severe architectural anti-pattern.** Contaminates ERP databases with SaaS control-plane logic. Mixes ERP accounting ledger with platform wholesale subscriptions. Tenancy isolation prevents cross-tenant management without constant dynamic DB switching. | **REJECTED** |
| **Option B: Reseller = Control Plane Domain Entity** | Reseller (`Partner`) is a first-class control-plane entity residing exclusively in the Central Database. | Clean domain boundary. Zero pollution of ERP tenant databases. Clean RBAC. Native multi-reseller scalability. Strict security isolation. | Requires new central migrations and a dedicated Reseller Portal UI/API. | **SELECTED (RECOMMENDED)** |
| **Option C: Reseller = Organization above Tenant** | Hierarchical multi-tenancy where Tenant extends into sub-tenants (`parent_tenant_id`). | Simple parent-child tree. | Breaks `stancl/tenancy` single-tenant connection assumptions. Complex database routing. High risk of data leakage. | **REJECTED** |
| **Option D: Hybrid Model** | Reseller control plane in Central DB, but reseller operational ERP in a dedicated tenant DB. | Reseller can use MACCPRO ERP for their own business. | Over-engineered for initial rollout. Can be added later simply by provisioning a tenant for the partner. | **DEFERRED (Phase 2)** |

### Architectural Decision
**Option B is selected.** The Reseller is an administrative and commercial domain in the Platform Control Plane. All reseller models, package configurations, staff credentials, wholesale accounts, and audit records reside strictly within the Central Database.

---

## 7. Ownership Model & Matrix

```text
                                PLATFORM (SuperAdmin)
                                         │
                   Owns Platform Infrastructure, Engine & Wholesale Catalog
                                         │
                                         ▼
                               RESELLER / PARTNER
                                         │
                       Owns Commercial Relationship & Package
                                         │
                                         ▼
                               CUSTOMER / TENANT
                                         │
                       Owns ERP Instance & Operational Data
                                         │
                                         ▼
                                   ERP END USER
                              Performs Daily Transactions
```

### Formal Ownership & Authority Matrix

| Entity / Domain | Primary Owner | Commercial Authority | Administrative Authority | Data Ownership |
| :--- | :--- | :--- | :--- | :--- |
| **Customer Organization** | Reseller | Reseller sets retail price & terms | Reseller onboards & manages | Customer owns legal identity |
| **ERP Tenant Instance** | Platform (Infrastructure) | Reseller (Subscription) | Reseller (Tenant Lifecycle) | Customer owns database contents |
| **Tenant ERP Business Data** | **Customer Exclusively** | None (Confidential) | None (Zero data access without consent) | **Customer 100%** |
| **Retail Subscription** | Reseller | Reseller configures & bills | Reseller renews / cancels | Reseller & Customer |
| **Wholesale Subscription** | Platform | Platform charges Reseller | Platform regulates & meters | Platform & Reseller |
| **Platform Plan Catalog** | Platform (SuperAdmin) | Platform sets wholesale pricing | Platform defines max limits | Platform |
| **Reseller Package** | Reseller | Reseller sets retail pricing | Reseller selects modules (within envelope) | Reseller |
| **ERP Modules / Features** | Platform (SuperAdmin) | Platform grants wholesale license | Platform governs availability | Platform |
| **Tenant Suspension** | Reseller & Platform | Reseller (for billing non-payment) | Platform (for ToS / security breach) | N/A |
| **Tenant Transfer** | Platform (Dual Consent) | Origin & Target Reseller consent | Platform executes transfer | Customer data remains intact |

---

## 8. Platform Plan vs Reseller Package Model

The existing global `Plan` model must **not** be replaced or overloaded. Instead, a clean separation of concerns is established between the **Platform Capability Envelope** and the **Reseller Commercial Package**.

```text
┌────────────────────────────────────────────────────────────────────────┐
│                      PLATFORM WHOLESALE PLAN                           │
│  - wholesale_price: ৳600/month                                         │
│  - max_users: 20                                                       │
│  - max_products: 2,000                                                 │
│  - storage_limit_mb: 10,240 (10 GB)                                    │
│  - allowed_modules: ['pos', 'inventory', 'sales', 'crm', 'accounting'] │
└──────────────────────────────────┬─────────────────────────────────────┘
                                   │
            Server-Side Envelope Validation (Hard Enforcement)
            Reseller Package CANNOT exceed Wholesale Plan boundary!
                                   │
                                   ▼
┌────────────────────────────────────────────────────────────────────────┐
│                      RESELLER RETAIL PACKAGE                           │
│  - partner_id: 42 ("ABC Tech")                                         │
│  - name: "Retail Standard"                                             │
│  - retail_price: ৳1,500/month (Margin: ৳900/month)                     │
│  - max_users: 10          (<= 20 [Platform Limit])                     │
│  - max_products: 1,000    (<= 2,000 [Platform Limit])                  │
│  - storage_limit_mb: 5,120 (<= 10,240 [Platform Limit])                │
│  - modules: ['pos', 'inventory', 'sales'] (Subset of Wholesale)        │
└────────────────────────────────────────────────────────────────────────┘
```

### Server-Side Validation Invariants
1. **Module Containment**: `ResellerPackage::modules` $\subseteq$ `WholesalePlan::modules`. Any payload containing an unauthorized module slug fails validation with `422 Unprocessable Entity`.
2. **Resource Quota Containment**: For every resource metric $M \in \{\text{users}, \text{products}, \text{warehouses}, \text{orders}, \text{storage}\}$:
   $$\text{ResellerPackage}(M) \le \text{WholesalePlan}(M) \quad (\text{if WholesalePlan}(M) \neq \text{unlimited})$$
3. **Price Floor Enforcement**: `ResellerPackage::retail_price` $\ge$ `WholesalePlan::minimum_retail_price` (to prevent partner dumping and protect brand equity).

---

## 9. Entitlement Architecture

Entitlement evaluation follows a strict, multi-tiered pipeline executed strictly on the server:

```text
                       Tier 1: Platform Capability Registry
                       (Canonical modules in central `modules` table)
                                        │
                                        ▼
                       Tier 2: Reseller Wholesale Envelope
                       (Modules and quotas licensed to Partner)
                                        │
                                        ▼
                       Tier 3: Reseller Retail Package
                       (Specific package assigned to Customer Tenant)
                                        │
                                        ▼
                       Tier 4: Tenant Instance Custom Overrides
                       (Specific add-ons in `tenants.resource_limits`)
                                        │
                                        ▼
                       Tier 5: Tenant User Role & Permissions
                       (Spatie/custom RBAC in Tenant PostgreSQL DB)
```

### Precedence Resolution Matrix
* **Module Availability**: A module is active for a tenant if and only if:
  $$\text{Module} \in \text{PlatformCatalog} \land \text{Module} \in \text{ResellerEnvelope} \land \text{Module} \in \text{ResellerPackage} \land \text{Subscription} = \text{'active'}$$
* **Resource Limit Resolution**:
  $$\text{EffectiveLimit}(R) = \min(\text{TenantOverride}(R) \lor \infty, \, \text{ResellerPackage}(R), \, \text{ResellerEnvelope}(R))$$
* **Enterprise Bypass Elimination**: The existing legacy check `if ($this->plan === 'enterprise') return true;` in `Tenant.php:320` will be refactored to evaluate explicit module assignment rather than hardcoded string matching.

---

## 10. Reseller Pricing & Commercial Models

### Model Comparison for MACCPRO

| Commercial Model | Description | Platform Billing Complexity | Reseller Autonomy | Recommendation |
| :--- | :--- | :--- | :--- | :--- |
| **Model A: Wholesale Margin** | Platform sets wholesale cost (৳X). Reseller sets retail price (৳Y). Reseller keeps (Y - X). | Low | High | **Target Model for Phase 1** |
| **Model B: Minimum Price Floor** | Platform mandates minimum customer price. Reseller bills customer directly. | Very Low | Moderate | Suitable companion to Model A |
| **Model C: Fixed Partner Commission** | Platform collects retail payment from customer and disburses commission to partner. | High (Requires merchant-of-record liability, escrow, payouts) | Low | Rejected for MVP (High compliance overhead) |
| **Model D: Revenue Share (%)** | Platform collects funds, splits 70/30 or 80/20 with partner. | High | Low | Deferred to Phase 3 |
| **Model E: Prepaid Reseller Credit Wallet** | Reseller maintains a prepaid wallet on the platform. Wholesale tenant provisioning deductions occur against wallet balance. | Low & Zero Bad-Debt Risk | Maximum | **Recommended Engine for Phase 1** |

### Selected Architecture: Prepaid Wholesale Wallet + Reseller Direct Billing
1. **Platform $\rightarrow$ Reseller**: Reseller maintains a wholesale billing account (or prepaid balance) with MACCPRO. When a reseller provisions or renews a tenant instance, the platform charges/deducts the negotiated wholesale rate (e.g. ৳500/store/month) from the reseller's central account.
2. **Reseller $\rightarrow$ Customer**: Reseller independently invoices their customers (e.g. ৳1,500/store/month) using their own payment gateway, cash, or bank transfers. MACCPRO has zero merchant-of-record liability for customer collections.

---

## 11. Billing Architecture & Accounting Boundary

### Absolute Boundary Isolation Rule
> **SaaS Commercial Billing must NEVER be mingled with ERP Tenant Accounting.**

```text
┌─────────────────────────────────────────────────────────────────────────────┐
│                 CENTRAL PLATFORM BILLING PLANE (Central DB)                 │
├─────────────────────────────────────────────────────────────────────────────┤
│ - Partner Billing Accounts & Wholesale Ledgers                              │
│ - Wholesale Subscriptions & License Invoices                                │
│ - bKash / PipraPay / UddoktaPay Central Gateways                            │
│ - Prepaid Balance Deposits & Credit Notes                                   │
└─────────────────────────────────────────────────────────────────────────────┘
                                  ║
                                  ║  STRICT BOUNDARY ISOLATION
                                  ║  Zero Cross-Plane Foreign Keys
                                  ║
┌─────────────────────────────────────────────────────────────────────────────┐
│                   TENANT ERP ACCOUNTING PLANE (Tenant DB)                   │
├─────────────────────────────────────────────────────────────────────────────┤
│ - Chart of Accounts (`account_groups`, `ledger_accounts`)                   │
│ - Double-Entry General Ledger (`vouchers`, `voucher_entries`)               │
│ - Commercial Receivables / Payables (`customers`, `suppliers`)              │
│ - Cash Register Sessions, Bank Reconciliation, Asset Valuation              │
└─────────────────────────────────────────────────────────────────────────────┘
```

1. **Central Invoices**: Platform invoices (`App\Modules\Accounting\Models\Invoice`, which is currently on `connection = 'central'`) represent SaaS billing only. In Phase 1, this should be renamed or aliased to `PlatformInvoice` to eliminate naming ambiguity with ERP sales invoices.
2. **Tenant General Ledger**: No reseller transaction, wholesale markup, or SaaS renewal fee shall create vouchers or voucher entries inside any tenant database.

---

## 12. Reseller Lifecycle

```text
    ┌──────────┐
    │ PENDING  │  Partner registers via portal or onboarding form
    └────┬─────┘
         │ KYC verified & wholesale agreement signed by SuperAdmin
         ▼
    ┌──────────┐
    │ APPROVED │  Partner assigned wholesale tier and quota limits
    └────┬─────┘
         │ Wallet funded or billing account activated
         ▼
    ┌──────────┐
    │  ACTIVE  │  Normal operations: provision, renew, customize packages
    └────┬─────┴────────────────────────────────┐
         │                                      │
         │ Overdue wholesale bill               │ Critical ToS violation or fraud
         ▼                                      ▼
    ┌────────────┐                         ┌───────────┐
    │ RESTRICTED │                         │ SUSPENDED │
    └────┬───────┘                         └─────┬─────┘
         │ Continued default (>30 days)          │ Contract terminated
         ▼                                       ▼
    ┌────────────┐                         ┌────────────┐
    │ TERMINATED │◄────────────────────────┤ TERMINATED │
    └────────────┘                         └────────────┘
```

### State Permission Enforcement

| Reseller State | Provision New Tenants | Renew Subscriptions | Access Support Impersonation | Existing Customer Operation |
| :--- | :---: | :---: | :---: | :---: |
| **PENDING** | No | No | No | N/A |
| **APPROVED** | No (until activated) | No | No | N/A |
| **ACTIVE** | Yes | Yes | Yes | Full Operation |
| **RESTRICTED** | **No** (Locked) | Yes (Allowed) | Yes (Support only) | Full Operation |
| **SUSPENDED** | **No** | **No** | **No** | **Enters 14-Day Platform Grace** |
| **TERMINATED** | **No** | **No** | **No** | **Transferred to Direct / Archived** |

---

## 13. Customer / Tenant Lifecycle

```text
  ┌──────────────┐
  │ PROVISIONING │  Database creation, migration, admin seed
  └──────┬───────┘
         │ Provisioning completed
         ▼
  ┌──────────────┐      Trial period expired
  │    TRIAL     ├───────────────────────────────┐
  └──────┬───────┘                               │
         │ Payment received                      ▼
         ▼                               ┌───────────────┐
  ┌──────────────┐   Subscription ends   │   PAST_DUE    │
  │    ACTIVE    ├──────────────────────►│ (Grace 7 Days)│
  └──────▲───────┘                       └───────┬───────┘
         │                                       │ Grace expired
         │ Renewed / Payment                     ▼
         │                               ┌───────────────┐
         │                               │CAPTIVE RENEWAL│
         │                               │  (Read-Only)  │
         │                               └───────┬───────┘
         │                                       │ Hard expiration
         │                                       ▼
         │                               ┌───────────────┐
         └───────────────────────────────┤   SUSPENDED   │
                                         └───────┬───────┘
                                                 │ Retention expired (>90 days)
                                                 ▼
                                         ┌───────────────┐
                                         │   ARCHIVED    │
                                         └───────────────┘
```

### Reseller Suspension Interaction Policy (Enterprise Protection Standard)
If a reseller is suspended:
* **Never immediately lock out innocent end customers**: Customer businesses rely on MACCPRO for daily retail POS and operations. Shutting them down without notice destroys trust and violates enterprise reliability standards.
* **14-Day Partner Resolution Grace**: When a reseller is suspended, all associated customer tenants enter a 14-day "Partner Resolution Grace" period. Store POS and sales continue uninterrupted.
* **Direct Adoption Option**: If the reseller fails to resolve suspension within 14 days, customer tenants receive automated notices offering direct platform migration to prevent business disruption.

---

## 14. Customer Transfer Model

The architecture supports seamless, zero-downtime transfers of customer tenants between commercial entities:
1. **Reseller A $\rightarrow$ Reseller B**
2. **Reseller $\rightarrow$ Direct MACCPRO**
3. **Direct MACCPRO $\rightarrow$ Reseller**

```text
┌────────────────────────┐                  ┌────────────────────────┐
│  Origin Reseller A     │                  │  Target Reseller B     │
│  - Releases ownership  │                  │  - Accepts billing     │
│  - Approves transfer   │                  │  - Maps target package │
└───────────┬────────────┘                  └───────────▲────────────┘
            │                                           │
            └───────────────► ┌───────────────────────┐ ◄┘
                              │ TenantTransferRequest │
                              │ - SuperAdmin Approval │
                              │ - Audit Trail Logged  │
                              └───────────┬───────────┘
                                          │
                                          ▼
                             ┌─────────────────────────┐
                             │    Tenant ERP Store     │
                             │  - ZERO Downtime        │
                             │  - Database Unchanged   │
                             │  - Only Central Pointer │
                             │    `partner_id` Updated │
                             └─────────────────────────┘
```

### Transfer Execution Protocol
* **Physical Database Integrity**: The tenant's PostgreSQL database (`tenant<id>`) is never moved, recreated, or wiped. Only central records (`tenants.partner_id`, `tenants.partner_package_id`, and `subscriptions`) are updated.
* **Package Mapping**: Target reseller must map the tenant to an equivalent or superior package.
* **Audit & Reversibility**: All transfers generate cryptographic audit records in `tenant_transfer_requests` with complete rollback capability within 24 hours.

---

## 15. White-Label Architecture

White-labeling must be strictly separated across three isolated layers:

```text
[Layer 1: Platform Level]
  - Governed by .env and central config (`GetSystemBrandingAction`)
  - Used on SuperAdmin backend and default platform landing

[Layer 2: Reseller Partner Level]
  - Stored in `partner_branding` table in Central DB
  - Controls: Reseller Portal, Reseller Customer Login, Branded Subdomains / Custom Domains
  - Assets: Partner Logo, Partner Favicon, Partner Brand Colors, Custom Support Contact, Branded Email Header

[Layer 3: Customer Tenant Level]
  - Stored in tenant DB `settings` table
  - Controls: Store name, store logo, POS receipt template, invoice print header
```

### Domain Resolution & Routing
* **Subdomains**: `partnername.maccpro.com` resolves automatically to the Partner's branded portal via existing `TenantDomain::lookupCandidates()` logic.
* **Custom Apex Domains**: `portal.abctech.com.bd` is verified via DNS CNAME pointer to MACCPRO edge proxy (Nginx / Cloudflare), and SSL is issued dynamically via Let's Encrypt / Cloudflare for SaaS.

---

## 16. Reseller Admin Portal Architecture

The Reseller Portal is an independent, isolated control-plane web interface:

### 1. Dashboard
* Total Customers, Active Stores, Expiring Subscriptions (Next 7/30 days).
* Monthly Recurring Revenue (MRR), Wholesale Cost, Net Margin.
* Wholesale Prepaid Balance / Credit limit alert widget.
* Aggregate usage meters across all managed tenants (storage, active users, orders).

### 2. Customer & Store Management
* Onboard new customer organization (`CreatePartnerCustomerAction`).
* Provision dedicated ERP store instance (`ProvisionPartnerTenantAction` wrapping `CreateTenantAction`).
* Manage store state (suspend, activate, renew subscription).
* Initiate audited technical support session (time-limited impersonation).

### 3. Package Management
* Assemble custom retail packages using available platform module catalog.
* Configure retail price (BDT), trial days, billing cycle (`monthly`, `yearly`).
* Set package resource limits within platform wholesale quotas.

### 4. Staff & RBAC
* Invite partner team members (`PartnerUser`).
* Assign roles: `Partner Owner`, `Partner Admin`, `Partner Billing`, `Partner Support`.

---

## 17. Authorization Model & Isolation

### Hard Rule: Cross-Reseller Isolation
```text
           Reseller A (Partner ID: 10)       Reseller B (Partner ID: 20)
                     │                                 │
           ┌─────────┴─────────┐             ┌─────────┴─────────┐
           ▼                   ▼             ▼                   ▼
      Tenant 101          Tenant 102    Tenant 201          Tenant 202
```
* **Zero Cross-Visibility**: Query scoping on central tenant models must strictly enforce:
  ```php
  $query->where('partner_id', Auth::user()->partner_id);
  ```
* **Global Scope**: An Eloquent global scope (`PartnerScope`) will automatically be applied to all central partner-aware models when running in the `partner` guard context.

### Reseller Permission Matrix

| Permission | Partner Owner | Partner Admin | Billing Manager | Support Agent | Viewer |
| :--- | :---: | :---: | :---: | :---: | :---: |
| `partner.tenants.view` | Yes | Yes | Yes | Yes | Yes |
| `partner.tenants.create` | Yes | Yes | No | No | No |
| `partner.tenants.suspend` | Yes | Yes | Yes | No | No |
| `partner.tenants.impersonate` | Yes | Yes | No | **Yes (Audited)** | No |
| `partner.packages.manage` | Yes | Yes | No | No | No |
| `partner.billing.manage` | Yes | No | Yes | No | No |
| `partner.staff.manage` | Yes | No | No | No | No |

---

## 18. Audited Support Impersonation

The existing impersonation action (`App\Modules\SuperAdmin\Actions\ImpersonateTenantAction.php`) generates an encrypted token allowing direct login into the tenant store. 

### Critical Security Flaw in Existing Implementation
Currently, `ImpersonateTenantAction` sets `session(['super_admin_access' => true])`, granting the user full unrestricted SuperAdmin capability inside the tenant store. If a reseller support agent used this, it would constitute an **extreme privilege escalation**.

### Secure Reseller Support Access Protocol
```text
Reseller Support Agent 
        │ Requests Support Session (Ticket #, Reason required)
        ▼
Generate Partner Support Token (HMAC-SHA256 Signed Payload)
  - `type`: 'partner_support'
  - `partner_id`: 42
  - `agent_id`: 105
  - `tenant_id`: 'tenant-xyz'
  - `role_scope`: 'support_restricted' (NO access to store accounting or manager PIN)
  - `expires_at`: now() + 30 minutes
        ▼
Tenant Store Authenticates Agent
  - Logs session in tenant `audit_logs`
  - Restricts access strictly to non-financial modules (POS troubleshooting, product catalog)
  - Auto-terminates session after 30 minutes
```

---

## 19. Security Threat Model

```text
┌────────────────────────────┬─────────────────────────────┬──────────────────────────────────────────┐
│ Attack Vector              │ Threat Description          │ Architectural Mitigation                 │
├────────────────────────────┼─────────────────────────────┼──────────────────────────────────────────┤
│ 1. IDOR / Cross-Tenant     │ Partner A attempts to view  │ Strict Eloquent Global Scope             │
│    Tampering               │ or modify Partner B's store │ (`PartnerScope`) + Route Model Binding   │
│                            │ via ID manipulation.        │ policy verification (`PartnerPolicy`).   │
├────────────────────────────┼─────────────────────────────┼──────────────────────────────────────────┤
│ 2. Package Privilege       │ Partner manipulates API     │ Server-side strict containment check:    │
│    Escalation              │ payload to inject           │ `ResellerPackage::modules` must be       │
│                            │ unlicensed modules.         │ a strict subset of licensed wholesale.   │
├────────────────────────────┼─────────────────────────────┼──────────────────────────────────────────┤
│ 3. Resource Quota Bypass   │ Partner creates package     │ Action validates against platform        │
│                            │ with 10,000 users when      │ wholesale ceiling before saving.         │
│                            │ platform limit is 20.       │ Rejects with 422 if ceiling exceeded.    │
├────────────────────────────┼─────────────────────────────┼──────────────────────────────────────────┤
│ 4. Support Privilege       │ Partner support agent       │ Restricted support session profile;      │
│    Escalation              │ uses impersonation to gain  │ explicit exclusion from manager PIN      │
│                            │ SuperAdmin rights.          │ overrides and financial ledgers.         │
├────────────────────────────┼─────────────────────────────┼──────────────────────────────────────────┤
│ 5. Background Queue        │ Background jobs run with    │ Tenancy bootstrapper re-initializes      │
│    Contamination           │ wrong partner or tenant     │ exact tenant context on every queued job │
│                            │ context.                    │ (`QueueTenancyBootstrapper`).            │
├────────────────────────────┼─────────────────────────────┼──────────────────────────────────────────┤
│ 6. Cache Poisoning         │ Cross-tenant cached data    │ Cache tagging per tenant (`tenant:<id>`) │
│                            │ leaked across stores.       │ and per partner (`partner:<id>`).        │
└────────────────────────────┴─────────────────────────────┴──────────────────────────────────────────┘
```

---

## 20. Proposed Entity Data Models

All proposed reseller entities are stored strictly on the **Central Database** (`protected $connection = 'central'`).

```text
┌─────────────────────────────────────────────────────────────────────────────┐
│                             PROPOSED ENTITIES                               │
├─────────────────────────────────────────────────────────────────────────────┤
│ 1. `partners`                     - Reseller organization profile & status  │
│ 2. `partner_users`                - Reseller staff credentials & RBAC       │
│ 3. `partner_roles` & permissions  - Partner-level granular permissions      │
│ 4. `partner_customers`            - Commercial customer entities            │
│ 5. `partner_packages`             - Reseller customized retail packages     │
│ 6. `partner_package_modules`      - Pivot mapping packages to central mods  │
│ 7. `partner_billing_accounts`     - Prepaid wholesale wallet & credit terms │
│ 8. `partner_transactions`         - Wholesale debit/credit audit trail      │
│ 9. `partner_branding`             - White-label domain, logo, colors        │
│ 10.`partner_domains`              - Custom domain mappings with SSL status  │
│ 11.`partner_audit_logs`           - Immutable partner administrative log    │
│ 12.`tenant_transfer_requests`     - Multi-party customer transfer workflow  │
└─────────────────────────────────────────────────────────────────────────────┘
```

### Key Entity Schemas & Indexing Rules
* **`partners`**: `id (bigint PK)`, `name`, `slug (unique)`, `status (enum)`, `tier (string)`, `contact_email`, `contact_phone`, `max_tenants_quota (int)`, `created_at`, `updated_at`.
* **`partner_packages`**: `id (bigint PK)`, `partner_id (FK)`, `platform_plan_id (FK)`, `name`, `slug`, `retail_price (decimal)`, `billing_period (enum)`, `max_users (int)`, `max_products (int)`, `max_warehouses (int)`, `storage_limit_mb (int)`, `is_active (bool)`. Unique index on `[partner_id, slug]`.
* **`tenants` (Modified)**: Add `partner_id (nullable FK)`, `partner_package_id (nullable FK)`. Existing direct tenants retain `partner_id = NULL`. Index on `partner_id`.

---

## 21. Data Placement Matrix

| Entity / Table | Central DB | Reseller Scope | Tenant DB | Architectural Rationale |
| :--- | :---: | :---: | :---: | :--- |
| **Partner (Reseller)** | **Yes** | N/A | No | Control-plane entity governing multiple customer tenants. |
| **Partner Users** | **Yes** | Yes (`partner_id`) | No | Authenticate at Central Control Plane, not inside any individual store. |
| **Wholesale Packages** | **Yes** | Yes (`partner_id`) | No | Retail package definitions cataloged centrally for provisioning. |
| **Tenant Registry (`tenants`)** | **Yes** | Yes (`partner_id`) | No | Core stancl/tenancy model mapping domains to physical databases. |
| **Subscriptions** | **Yes** | Yes (`partner_id`) | No | SaaS lifecycle tracking and expiration management. |
| **ERP Inventory / Stock** | No | No | **Yes** | Tenant-specific ERP operations, strictly isolated in `tenant<id>` DB. |
| **ERP General Ledger** | No | No | **Yes** | Double-entry bookkeeping belonging strictly to the end business. |
| **ERP POS / Sales** | No | No | **Yes** | Transactional store data strictly isolated in `tenant<id>` DB. |
| **Partner White-Label Branding**| **Yes** | Yes (`partner_id`) | Cached | Central DB stores brand configs; tenant views consume via composer. |

---

## 22. Code Reuse Analysis

| Component / File Path | Classification | Detailed Rationale & Action Plan |
| :--- | :---: | :--- |
| `app/Modules/SuperAdmin/Models/Plan.php` | **REUSE** | Acts as the platform's immutable **Wholesale Capability Template**. Reseller packages reference it as their maximum ceiling. |
| `app/Modules/SuperAdmin/Models/Subscription.php` | **EXTEND** | Add `partner_id` and `partner_package_id` foreign keys to track partner-owned subscriptions. |
| `app/Modules/SuperAdmin/Models/Tenant.php` | **EXTEND** | Add `partner_id` and `partner_package_id` columns to `getCustomColumns()` and fillable attributes. |
| `app/Modules/SuperAdmin/Models/Module.php` | **DO NOT TOUCH** | Canonical registry of system capabilities. Shared by both Platform and Resellers. |
| `app/Modules/SuperAdmin/Actions/CreateTenantAction.php` | **REFACTOR / EXTEND** | Wrap core tenant creation logic so it can be called by both SuperAdmin and Resellers with appropriate scoping. |
| `app/Modules/SuperAdmin/Jobs/CreateTenantDatabase.php` | **REUSE** | Physical PostgreSQL database creation remains completely identical. |
| `app/Modules/SuperAdmin/Jobs/MigrateTenantDatabase.php` | **REUSE** | Standard tenant migration execution (`database/migrations/tenant`). |
| `app/Modules/SuperAdmin/Jobs/CreateTenantAdminUser.php` | **REUSE** | Standard admin user seeding and warehouse initialization in the tenant DB. |
| `app/Modules/SuperAdmin/Services/ResourceLimitService.php`| **REUSE / EXTEND** | Enforces limits seamlessly. Extend to prioritize `partner_package` limits when present. |
| `app/Ship/Middleware/CheckPlanModule.php` | **REUSE / EXTEND** | Evaluates active module access based on effective package boundary. |
| `app/Modules/SuperAdmin/Actions/ImpersonateTenantAction.php`| **REFACTOR** | Decouple SuperAdmin master privileges; create specialized `PartnerImpersonateAction` with restricted role scope. |
| `app/Support/TenantDomain.php` | **REUSE** | Central domain normalization, FQDN resolution, and candidate lookup. |

---

## 23. Architectural Gaps & Remediation

| Area | Current State | Target State | Gap / Risk | Severity | Recommendation |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Plan Ownership** | Global plans only | Reseller-specific packages bound to Wholesale Plans | Reseller cannot create custom packages | **Critical** | Implement `partner_packages` entity referencing wholesale `plans`. |
| **Tenant Ownership** | Tenant owned by central `user_id` | Tenant optionally owned by `partner_id` | No commercial reseller hierarchy | **Critical** | Add `partner_id` to central `tenants` table with global scope. |
| **Entitlement Logic** | Enterprise plan bypasses all module checks | Strict module check for all plans | Hardcoded bypass breaks package packaging | **High** | Refactor `hasModule()` to check assigned modules explicitly. |
| **Subscription Sync** | `RenewSubscriptionAction` updates subscription but misses `tenant.subscription_ends_at` | Atomic update of both records | Inconsistent expiration state | **High** | Unify renewal logic in a shared service with DB transactions. |
| **Wholesale Billing** | Platform directly invoices tenant owner | Platform invoices reseller; reseller bills customer | Incompatible billing hierarchy | **Critical** | Implement `PartnerBillingAccount` with wholesale wallet/ledger. |
| **Branding** | System branding reads from central `.env` | Multi-tier branding (Platform -> Reseller -> Store) | Cannot white-label for partners | **Medium** | Implement `partner_branding` with View Composer resolution. |

---

## 24. Duplication & Conflict Analysis

### Anti-Duplication Directives
* **Do NOT Create a Second Tenant Model**: `App\Modules\SuperAdmin\Models\Tenant` is the single canonical tenant entity. Reseller customer stores are instances of this same model with `partner_id` populated.
* **Do NOT Create a Second Tenancy Bootstrapper**: `stancl/tenancy` bootstrappers remain the single engine for database switching and queue tenancy.
* **Do NOT Replicate ERP Modules**: ERP modules (`Sales`, `Inventory`, `Accounting`) must remain 100% agnostic of whether a tenant is direct or reseller-owned. The tenant database contains zero knowledge of the reseller layer.

---

## 25. Limits & Metering Architecture

```text
┌─────────────────────────┬──────────────┬──────────────┬──────────────────────────────────────────┐
│ Resource Metric         │ Limit Type   │ Enforcement  │ Failure Behavior                         │
├─────────────────────────┼──────────────┼──────────────┼──────────────────────────────────────────┤
│ Maximum Users           │ Hard Limit   │ Real-time    │ UI block & 403 on user creation          │
│ Maximum Products        │ Hard Limit   │ Real-time    │ UI block & 403 on product creation/import│
│ Maximum Warehouses      │ Hard Limit   │ Real-time    │ UI block & 403 on warehouse creation     │
│ Monthly Orders          │ Soft / Hard  │ Real-time    │ Warning at 90%, block at 100% (Config)   │
│ Cloud Storage (MB)      │ Hard Limit   │ Upload Check │ 422 on file/attachment upload over quota │
│ Central SMS Credits     │ Hard Balance │ Pre-send     │ Deduction from tenant SMS wallet         │
└─────────────────────────┴──────────────┴──────────────┴──────────────────────────────────────────┘
```

Metering is executed by `TenantUsageService`, caching statistics into `tenants.usage_stats` every 6 hours via scheduled console command (`tenants:refresh-usage-stats`).

---

## 26. Comprehensive Audit Model

A dedicated central audit table (`partner_audit_logs`) records all administrative actions:
* `partner_id`: Partner context.
* `partner_user_id`: Acting staff member.
* `event`: e.g. `tenant.provisioned`, `tenant.suspended`, `package.created`, `support.impersonation_started`.
* `target_type` & `target_id`: Affected model (e.g. `Tenant`, `PartnerPackage`).
* `ip_address` & `user_agent`.
* `payload_before` & `payload_after`: JSON snapshots of state changes.

All financial and provisioning operations require nonces to ensure complete idempotency.

---

## 27. Backward Compatibility Guarantee

### Zero Disruption to Existing Operations
1. **Existing Tenants**: All current direct MACCPRO customers will have `partner_id = NULL`. All existing scopes interpret `partner_id = NULL` as direct platform-owned stores.
2. **Existing Subscriptions & Invoices**: Continue to function without any schema breakage or route alterations.
3. **Database Migrations**: Additive only (`nullable()` columns). Zero destructive modifications to existing central or tenant tables.

---

## 28. Phased Implementation Roadmap

```text
  Phase 0: Pre-Flight Architecture Validation & ADR Approval
     │
  Phase 1: Partner Core Domain (Entities, Migrations, Repositories)
     │
  Phase 2: Partner Scoped Authorization & Staff Management
     │
  Phase 3: Wholesale Catalog & Reseller Package Engine
     │
  Phase 4: Customer Tenant Management & Provisioning Pipeline
     │
  Phase 5: Wholesale Billing Engine & Prepaid Credit Wallet
     │
  Phase 6: White-Label Branding & Domain Management
     │
  Phase 7: Secure Reseller Support & Impersonation Engine
     │
  Phase 8: Reseller Admin Portal UI (Blade / Inertia)
     │
  Phase 9: Partner Management REST API & Webhooks
     │
  Phase 10: Enterprise Scale, Metering Analytics & Performance Optimization
```

---

## 29. Top-Level Risk Register

| Risk Event | Likelihood | Impact | Severity | Mitigation Strategy |
| :--- | :---: | :---: | :---: | :--- |
| **1. Cross-Reseller Data Leakage** | Low | Critical | **High** | Enforce Eloquent Global Scopes (`PartnerScope`) + Strict Policy Gates on all queries. |
| **2. Package Quota Escalation** | Low | High | **High** | Dual validation: Request validation + Domain Service containment assertion before DB commit. |
| **3. Reseller Bad Debt / Non-Payment** | Medium | High | **High** | Implement Model E (Prepaid Wholesale Wallet); provisioning requires positive credit balance. |
| **4. Customer Store Disruption on Partner Lock** | Medium | High | **High** | 14-day Partner Resolution Grace period; customer POS remains operational. |
| **5. Support Impersonation Abuse** | Low | High | **Medium** | Time-limited tokens (30 min), HMAC signed, restricted role profile, full audit logging. |

---

## 30. Architectural Decision Records (ADRs)

### ADR-001: Reseller Identity in Central Control Plane
* **Context**: Resellers need to manage packages and customer stores without having access to SuperAdmin capabilities.
* **Decision**: Model `Partner` as a control-plane entity in the Central DB.
* **Consequences**: Complete isolation from ERP tenant databases; zero accounting contamination.

### ADR-002: Separation of Wholesale Plan and Reseller Package
* **Context**: Resellers want to brand, price, and customize packages for their local markets.
* **Decision**: Retain global `Plan` as wholesale template. Introduce `PartnerPackage` as retail offering strictly bounded by the wholesale plan.
* **Consequences**: Guarantees platform technical entitlement boundaries cannot be violated by resellers.

### ADR-003: Two-Tier Decoupled Billing Architecture
* **Context**: Mixing SaaS retail invoicing with platform wholesale accounting creates liability and ledger conflicts.
* **Decision**: Platform bills reseller at wholesale rate via central prepaid wallet/ledger. Reseller independently bills customers.
* **Consequences**: Eliminates platform merchant-of-record liability; isolates ERP general ledgers.

---

## 31. MVP Scope vs Future Scope

### MVP Scope (Required to Safely Onboard First Partner)
* Core Central Entities (`partners`, `partner_users`, `partner_packages`, `partner_billing_accounts`).
* Reseller Staff Authentication & Scoped RBAC (`partner` guard).
* Package Assembly with Server-Side Wholesale Boundary Validation.
* Customer Store Provisioning (wrapping existing `CreateTenantAction`).
* Tenant Suspension & Activation under partner control.
* Prepaid Wholesale Balance Deduction on store provisioning/renewal.
* Basic White-Labeling (Reseller Logo, Brand Name, Primary Colors).
* Scoped, audited support impersonation.

### Future Scope (Post-MVP Enhancements)
* Partner REST API & Outbound Webhook Subscriptions.
* Multi-Tier Distributor Hierarchy (Master Distributor $\rightarrow$ Sub-Reseller).
* Automated Commission Revenue-Share Engine.
* In-Store Reseller Add-on Marketplace.
* Custom Domain Automated SSL Provisioning via Cloudflare for SaaS API.

---

## 32. End-to-End Reseller Walkthrough Example

```text
1. Platform Onboards Partner:
   - SuperAdmin creates Partner: "ABC Technology".
   - Wholesale Contract: Standard Wholesale Plan (৳500/store/mo, max 20 users, 2,000 products).
   - ABC Technology deposits ৳10,000 into prepaid wholesale wallet.

2. ABC Technology Configures Package:
   - Package Name: "Retail Pro".
   - Retail Price: ৳1,500/month.
   - Resource Limits: 10 Users (<= 20), 1,000 Products (<= 2,000), Modules: POS + Sales + Inventory + CRM.
   - Server validates: Allowed by Wholesale Plan -> Package Saved.

3. ABC Technology Provisions Customer:
   - Customer Business: "Rahim Traders" (Domain: `rahim.abctech.com.bd`).
   - Package Selected: "Retail Pro".
   - System checks ABC wallet: ৳10,000 >= ৳500 -> Deducts ৳500 wholesale fee (Balance: ৳9,500).
   - System dispatches `CreateTenantDatabase`, `MigrateTenantDatabase`, `CreateTenantAdminUser`.
   - Tenant created with `partner_id = ABC_ID`, `resource_limits = [users: 10, products: 1000]`.

4. Rahim Traders Uses ERP:
   - Rahim logs into `rahim.abctech.com.bd`.
   - Sees ABC Technology logo and branding.
   - Operates POS, inventory, sales.
   - Tries to create 11th user -> Blocked by `ResourceLimitService` ("Users limit reached (10/10)").
   - All financial vouchers remain 100% strictly inside Rahim's PostgreSQL database.
```

---

## 33. Direct Answers to Core Architectural Questions

### 1. Should reseller be a Tenant, Organization, Partner, or separate Control Plane entity?
**Separate Control Plane Partner entity.** The reseller belongs strictly in the Central Database control plane as a commercial and management authority.

### 2. Should existing `Plan` be reused, extended, or split into Platform Plan + Reseller Package?
**Split into Platform Wholesale Plan + Reseller Package.** The existing `Plan` is retained as the platform's Wholesale Capability Envelope. A new `PartnerPackage` entity represents the reseller's customized retail offering.

### 3. Who owns the subscription?
**Dual-layer ownership**: The Reseller owns the wholesale subscription with MACCPRO Platform; the Customer Tenant owns the retail subscription with the Reseller.

### 4. Who bills the customer?
**The Reseller bills the customer directly.** The Platform bills the Reseller wholesale fees via prepaid wallet deductions.

### 5. Who owns customer ERP data?
**The Customer exclusively owns 100% of their ERP business data.** Neither MACCPRO nor the Reseller owns customer ledgers, sales, or customer records.

### 6. What can the reseller customize?
* Package composition (modules and limits within wholesale boundaries).
* Retail pricing and customer billing intervals.
* Portal branding (logo, favicon, color schemes, support contact).
* Customer tenant lifecycle (suspend, activate, renew).

### 7. What must remain platform-controlled?
* Physical database infrastructure, migrations, and server hardware.
* Master module and capability registry.
* Wholesale pricing floors and maximum resource ceilings.
* Cross-reseller isolation enforcement and emergency suspension powers.

### 8. How is entitlement enforced?
**Server-side multi-tier validation**: Middleware `CheckPlanModule` + `ResourceLimitService` evaluating effective limits calculated as $\min(\text{TenantOverride}, \, \text{ResellerPackage}, \, \text{PlatformWholesale})$.

### 9. How is reseller isolation enforced?
**Eloquent Global Scopes (`PartnerScope`) + Route Model Binding Policies** ensuring no partner can view, query, or mutate any tenant where `partner_id !== Auth::user()->partner_id`.

### 10. How can the architecture support 1, 100, or 10,000 resellers later?
By maintaining a strictly stateless, scoped control-plane architecture in the central PostgreSQL database, indexed on `partner_id`, backed by database-per-tenant physical isolation that scales horizontally across PostgreSQL clusters.

---

## 34. What NOT to Implement Yet (Anti-Overengineering Directive)
* **Do NOT implement multi-tier distributor hierarchies (sub-resellers)** in Phase 1.
* **Do NOT implement an automated customer payment gateway collection engine** for partners (let partners collect via their existing channels).
* **Do NOT build automated Cloudflare SSL API integration** for MVP (use wildcard subdomains `*.partnerhub.com` first).
* **Do NOT build an in-store app store / marketplace** until baseline reseller operations are proven in production.

---

# 35. Production Hardening Amendments & Mandatory Architecture Gates

This section is normative. It supersedes any earlier statement in this document where a weaker rule conflicts with the controls below.

## 35.1 Non-Negotiable Security Rule

`PartnerScope` MUST NOT be treated as the sole authorization boundary.

All partner-owned central resources MUST be protected by defense-in-depth:

```text
Authenticated Partner Context
        ↓
Route / Resource Resolution
        ↓
Policy / Authorization
        ↓
Scoped Query
        ↓
Domain Service Ownership Assertion
        ↓
Database Constraint / Transaction
        ↓
Audit Event
```

A global scope is a convenience and leakage-prevention mechanism; it is NOT a replacement for explicit authorization.

Every sensitive command MUST verify partner ownership in the application/domain layer immediately before mutation.

---

## 35.2 Partner Context Resolution

The active partner context MUST come from trusted authentication/session/API credentials and MUST NOT be accepted from arbitrary request payloads.

Unsafe:

```php
$partnerId = $request->input('partner_id');
```

Safe conceptual pattern:

```text
Authenticated Principal
        ↓
Resolved Partner Context
        ↓
Authorized Resource
```

Rules:

- Partner IDs supplied by clients MUST be treated as untrusted input.
- Cross-partner context switching MUST require an explicit, separately authorized platform operation.
- Partner context MUST be propagated to queued jobs where the job operates on partner-owned central records.
- Long-running workers MUST clear stale partner context after every job.
- Cached data MUST include the partner boundary where partner-scoped.

---

## 35.3 Central Ownership Constraints

Where practical, central tables MUST use database-level constraints in addition to application-level checks.

Examples:

- `partner_packages.partner_id` → `partners.id`
- `partner_packages.platform_plan_id` → `plans.id`
- `partner_users.partner_id` → `partners.id`
- `partner_billing_accounts.partner_id` → `partners.id`
- `partner_domains.partner_id` → `partners.id`
- `tenants.partner_id` → `partners.id` (nullable for direct customers)
- `tenants.partner_package_id` → `partner_packages.id` (nullable for direct customers)

Required uniqueness examples:

```text
partners.slug
(partner_id, package_slug)
(partner_id, customer_external_reference)      [if external reference exists]
(partner_id, domain)
(partner_id, partner_user_email)               [or globally unique identity, per auth design]
```

Foreign key behavior MUST be chosen deliberately. Destructive cascading from a Partner into customer Tenants MUST NOT be enabled.

A partner deletion must be a lifecycle operation (for example `TERMINATED` / archived), not a cascading destructive delete.

---

# 36. Wholesale Contract / Entitlement Model Clarification

The existing plan-versus-package design requires one additional abstraction: the commercial relationship between the Platform and the Partner.

Do not assume that a `PartnerPackage` alone represents the reseller's wholesale rights.

Recommended conceptual structure:

```text
Platform Plan / Capability Template
            ↓
Partner Wholesale Contract / Entitlement
            ↓
Partner Package
            ↓
Customer Subscription
            ↓
Effective Tenant Entitlement
```

The Partner Wholesale Contract determines what the reseller is actually licensed to sell.

It may contain:

- platform plan/template reference
- negotiated wholesale price
- minimum retail price
- maximum retail discount
- resource ceilings
- allowed modules/features
- maximum active tenants
- billing frequency
- start/end date
- status
- grace period
- wallet / credit policy
- commercial terms version

This contract MUST be distinct from the retail package visible to the reseller's customers.

Possible canonical naming:

```text
partner_contracts
partner_contract_modules
partner_contract_limits
partner_contract_terms
```

These are candidate entities only. Reuse an existing contract/entitlement abstraction if the repository already has one.

---

# 37. Subscription Architecture — Required Separation

The current plan correctly identifies that reseller billing introduces two commercial relationships. This must be made explicit in implementation planning.

## 37.1 Wholesale Relationship

```text
MACCPRO Platform
      ↓
Partner Wholesale Account
      ↓
Wholesale Contract / License
```

This relationship answers:

- what the Partner is allowed to resell
- what it costs the Partner
- how many customer tenants can be maintained
- what limits apply
- whether the Partner may provision/renew

## 37.2 Retail Relationship

```text
Partner
   ↓
Customer Organization
   ↓
Retail Subscription
   ↓
Tenant
```

This relationship answers:

- which package the customer purchased
- customer retail price
- billing interval
- renewal state
- retail suspension policy
- retail cancellation

## 37.3 Canonical Source of Truth

Do not maintain independent mutable copies of subscription status in multiple places.

The final implementation must define:

- canonical subscription record
- derived/cached tenant access state
- synchronization mechanism
- event ordering
- failure recovery

If `tenants.subscription_ends_at` remains for performance/compatibility, it MUST be treated as a projection/cache rather than an independent business truth.

---

# 38. Wallet / Credit Ledger — Production Requirements

The prepaid reseller wallet MUST NOT be implemented as a single mutable `balance` column without an immutable transaction history.

Required conceptual model:

```text
Partner Billing Account
        ↓
Immutable Wallet Transactions
        ↓
Calculated / cached Balance
```

Transaction types should support, as applicable:

- deposit
- debit
- renewal debit
- provisioning reservation
- provisioning release
- refund
- manual adjustment
- bonus credit
- expiration
- reversal

Every financial transaction MUST have:

- unique transaction/reference ID
- partner ID
- amount
- currency
- transaction type
- direction
- balance-before snapshot
- balance-after snapshot
- source type
- source ID
- idempotency key
- actor/source
- timestamp
- reversal reference where applicable

## 38.1 Atomic Provisioning Rule

Provisioning MUST NOT perform:

```text
Deduct Wallet
→ Later Provision Tenant
```

without a recoverable state model.

The workflow must support:

```text
REQUESTED
→ FUNDS RESERVED
→ PROVISIONING
→ PROVISIONED
→ SETTLED
```

or, on failure:

```text
REQUESTED
→ FUNDS RESERVED
→ PROVISIONING FAILED
→ RESERVATION RELEASED
```

This prevents lost wallet credits when database provisioning or migration fails.

---

# 39. Idempotency Requirements

The following operations MUST be idempotent:

- create partner customer
- create tenant
- provision tenant
- activate subscription
- renew subscription
- suspend subscription
- resume subscription
- upgrade package
- downgrade package
- transfer tenant
- wallet debit
- wallet refund
- webhook processing

Each externally retriable operation MUST have a stable idempotency key or equivalent request identity.

Repeated requests MUST NOT result in:

- duplicate tenant databases
- duplicate subscriptions
- duplicate wallet debits
- duplicate invoices
- duplicate audit events where the business event is intended to be exactly-once

---

# 40. Package Versioning & Immutability

A critical missing production rule is package versioning.

A Partner MUST NOT silently mutate an active package in a way that retroactively changes an existing customer's commercial entitlement unless an explicit policy allows it.

Recommended model:

```text
Partner Package
      ↓
Version 1
Version 2
Version 3
```

A subscription should reference a specific package version or an immutable package snapshot.

At minimum, when a customer subscription is activated, the system should preserve an immutable entitlement snapshot containing:

- package reference
- package version
- module set
- resource limits
- retail price
- billing period
- relevant commercial terms
- activation timestamp

This ensures historical billing and entitlement decisions remain auditable.

---

# 41. Upgrade / Downgrade Policy

Package changes MUST define effective-time semantics.

At minimum support explicit policies for:

### Upgrade

Possible behavior:

```text
Immediate
+ Optional proration
+ New entitlements immediately available
```

### Downgrade

Possible behavior:

```text
Effective at next renewal
```

unless a controlled immediate downgrade is explicitly supported.

Downgrade MUST prevent unsafe data loss.

Example:

```text
Current package: 20 users
New package: 10 users
Current usage: 16 users
```

The system must not silently delete 6 users.

It must enter a controlled non-compliant state and require remediation or preserve the higher quota until renewal, according to the approved policy.

---

# 42. Retail Billing Boundary

Because the selected MVP allows the reseller to bill customers independently, MACCPRO MUST NOT represent the reseller's customer invoice as a MACCPRO platform invoice unless the platform explicitly becomes merchant-of-record in a future phase.

Therefore distinguish:

```text
MACCPRO Platform Invoice
        ≠
Reseller Customer Invoice
        ≠
Tenant ERP Sales Invoice
```

These are three different domains.

The implementation must prevent accidental reuse of the existing ERP `Invoice` concept for reseller commercial billing.

---

# 43. Customer Organization vs Tenant Clarification

A customer organization and an ERP tenant are related but are not automatically the same concept.

Recommended conceptual model:

```text
Partner
  ↓
Customer Organization
  ↓
Tenant Instance(s)
```

This allows future support for:

- one customer with multiple branches/instances
- tenant replacement
- tenant migration
- multiple environments
- ownership transfer

If the current product intentionally guarantees one customer organization = one tenant, that constraint must be explicitly documented rather than accidentally encoded into every service.

The repository's current tenant model may justify a one-to-one MVP, but the domain model should not unnecessarily prevent future expansion.

---

# 44. Customer Data Access Boundary

The reseller should generally manage:

- customer lifecycle
- subscription
- package
- domain
- service status
- authorized support

The reseller should NOT automatically receive unrestricted access to:

- customer ERP accounting
- financial reports
- customer due/ledger
- customer sales history
- payroll
- employee PII
- bank data
- private documents

Support access MUST be explicitly scoped.

A support token must encode an allow-list or role profile, not merely a boolean such as:

```text
support = true
```

The tenant application must enforce the restricted profile independently of the control plane.

---

# 45. Support Session Security Gate

The existing full SuperAdmin impersonation path is a **blocking prerequisite** and MUST be remediated before reseller support impersonation is enabled.

Required properties:

- short-lived token
- one-time or bounded-use semantics
- audience restriction
- tenant restriction
- partner restriction
- support-agent restriction
- explicit reason/ticket
- issued-at timestamp
- expiry timestamp
- nonce / replay protection
- audit event
- immediate revocation capability where needed
- restricted authorization profile inside tenant

Never set a generic SuperAdmin session flag for a reseller support session.

---

# 46. Queue & Event Context Model

Every asynchronous operation must carry enough trusted context to restore the correct control-plane and tenant boundaries.

Conceptually:

```text
Job
 ├── partner_id (when applicable)
 ├── tenant_id (when applicable)
 ├── correlation_id
 ├── idempotency_key
 └── actor / trigger metadata
```

Before execution:

```text
Clear previous context
      ↓
Resolve Partner Context
      ↓
Resolve Tenant Context
      ↓
Validate ownership/status
      ↓
Execute
      ↓
Clear context
```

Jobs must fail closed when required context cannot be resolved.

---

# 47. State Machine Integrity

Partner, contract, package, subscription, wallet transaction, tenant transfer and support session states MUST be treated as explicit state machines.

Do not allow arbitrary string updates such as:

```php
$model->status = 'active';
```

from unrelated controllers.

State transitions should be enforced through domain actions/services and validated against allowed transitions.

Example:

```text
PENDING → APPROVED → ACTIVE
ACTIVE → RESTRICTED
ACTIVE → SUSPENDED
RESTRICTED → ACTIVE
SUSPENDED → ACTIVE
SUSPENDED → TERMINATED
```

Illegal transitions MUST be rejected.

---

# 48. Tenant Transfer Hardening

The existing proposal states zero downtime and a 24-hour rollback window. This must not imply that a database transfer is reversible merely by changing `partner_id`.

Transfer must verify:

1. Origin approval
2. Target acceptance
3. Platform authorization
4. Active subscription state
5. Package compatibility
6. Outstanding financial obligations
7. Domain/branding compatibility
8. Support session termination
9. Cache invalidation
10. Queue invalidation / re-binding
11. Audit event
12. Effective timestamp

Transfer must be performed as a transactional control-plane state change where possible.

If multi-step asynchronous work is required, use a state machine and compensation actions rather than assuming a single DB transaction spans the entire operation.

---

# 49. Direct Tenant Compatibility

Direct MACCPRO tenants MUST remain first-class customers.

Target states:

```text
Direct Tenant
partner_id = NULL
partner_package_id = NULL
```

and:

```text
Reseller Tenant
partner_id != NULL
partner_package_id != NULL
```

However, business logic MUST NOT branch everywhere with:

```php
if ($tenant->partner_id) { ... }
```

Instead use a dedicated policy/domain abstraction such as:

```text
TenantCommercialContext
```

or an equivalent existing project abstraction.

This prevents partner-specific rules from contaminating ERP modules.

---

# 50. Platform Override Model

SuperAdmin must have emergency override capability, but overrides MUST be explicit and auditable.

Examples:

- emergency tenant suspension
- partner suspension
- entitlement override
- billing correction
- migration override
- support session termination

Never implement an implicit “SuperAdmin can do everything” bypass inside domain services without audit context.

Every override should record:

- actor
- reason
- scope
- previous state
- new state
- timestamp
- expiration where applicable

---

# 51. Observability Requirements

The reseller platform should emit structured events for:

- partner lifecycle
- package lifecycle
- contract lifecycle
- subscription lifecycle
- wallet lifecycle
- tenant provisioning
- tenant transfer
- support sessions
- domain verification
- webhook processing
- entitlement changes

Critical events should include:

- correlation ID
- partner ID
- tenant ID
- subscription ID
- actor ID
- request ID
- result/status
- failure reason

Metrics should include:

- provisioning success/failure rate
- wallet debit failures
- subscription renewal failures
- partner suspension count
- support session count
- transfer failures
- entitlement denial count

---

# 52. Approval Gates Before Any Implementation

No production implementation should begin until the following are explicitly approved:

## Gate A — Domain Model

- Partner identity
- Customer organization identity
- Tenant relationship
- Wholesale contract
- Partner package
- Retail subscription

## Gate B — Commercial Model

- Wholesale pricing
- Minimum retail price
- Wallet behavior
- Billing frequency
- Renewal
- Refund
- Credit policy

## Gate C — Security

- Partner authentication
- Partner authorization
- cross-partner isolation
- support access
- impersonation restrictions
- platform override

## Gate D — Entitlement

- module containment
- resource ceilings
- package snapshots
- upgrade/downgrade behavior
- feature deprecation

## Gate E — Financial Integrity

- wallet ledger
- idempotency
- reservation/reversal
- invoice ownership
- accounting boundary

## Gate F — Migration

- existing tenants
- existing plans
- existing subscriptions
- existing domains
- existing jobs
- existing direct customers

## Gate G — Testing

- authorization
- isolation
- provisioning
- concurrency
- billing
- rollback
- queue context

If any Critical/High decision remains unresolved, Phase 1 MUST NOT begin.

---

# 53. Phase 0 — Expanded Working Plan

Phase 0 is not a formality. It is a mandatory architecture hardening phase.

### Deliverables

1. Repository truth map
2. Data ownership matrix
3. Domain model approval
4. Subscription ownership ADR
5. Wholesale contract ADR
6. Package versioning ADR
7. Wallet ledger ADR
8. Support access ADR
9. Partner authorization ADR
10. Tenant transfer ADR
11. Migration/backward compatibility ADR
12. Critical security findings register
13. Test strategy sign-off

### Exit Criteria

Phase 0 is complete only when:

- no Critical architecture ambiguity remains
- no unbounded privilege escalation remains in the proposed design
- financial flows have explicit source-of-truth definitions
- package entitlement has immutable historical semantics
- support access has bounded permissions
- partner isolation has multiple enforcement layers
- existing direct tenants have a documented compatibility path

---

# 54. Recommended Final Domain Architecture

After incorporating the hardening rules above, the target model is:

```text
                         MACCPRO PLATFORM
                              │
             ┌────────────────┴─────────────────┐
             │                                  │
       Platform Catalog                    Platform Governance
       - Modules                           - SuperAdmin
       - Features                          - Infrastructure
       - Platform Plans                    - Global Policies
             │
             ▼
      Partner Wholesale Contract
             │
             ├── allowed modules/features
             ├── resource ceilings
             ├── wholesale price
             ├── tenant quota
             ├── commercial terms
             └── status/lifecycle
             │
             ▼
          PARTNER / RESELLER
             │
             ├── Partner Staff / RBAC
             ├── Partner Branding
             ├── Partner Billing Account
             ├── Partner Packages
             │       │
             │       └── Package Version
             │
             └── Customer Organizations
                     │
                     └── Retail Subscriptions
                             │
                             ▼
                        ERP TENANT
                             │
                  ┌──────────┴──────────┐
                  │                     │
             Tenant Users          ERP Business Data
                                      │
                           Sales / Inventory / POS /
                           Accounting / HR / CRM /
                           Banking / Purchase
```

This is the canonical target architecture for implementation planning.

---

# 55. Recommended Canonical Domains

The following bounded domains are recommended:

```text
PlatformCatalog
PlatformGovernance
PartnerManagement
PartnerAuthorization
PartnerCommercial
PartnerBilling
PartnerPackage
PartnerCustomer
TenantLifecycle
TenantProvisioning
SubscriptionManagement
Entitlement
WhiteLabel
SupportAccess
TenantTransfer
Audit
UsageMetering
```

These domains should remain inside the existing Modular Monolith until scale or independent deployment requirements justify extraction.

Do not create one giant `PartnerService` containing all business logic.

---

# 56. Recommended Canonical Service Responsibilities

Avoid generic god services.

Prefer focused application/domain services such as:

```text
ApprovePartner
ActivatePartner
SuspendPartner
CreatePartnerPackage
PublishPartnerPackageVersion
CreatePartnerCustomer
ProvisionPartnerTenant
ActivateRetailSubscription
RenewRetailSubscription
SuspendRetailSubscription
ReserveWholesaleCredit
SettleWholesaleDebit
ReleaseWholesaleReservation
RequestTenantTransfer
ApproveTenantTransfer
CreatePartnerSupportSession
RevokePartnerSupportSession
ResolveEffectiveEntitlement
```

These are conceptual names and must be mapped to the project's established Action/Service conventions before implementation.

---

# 57. Recommended Implementation Order After Approval

Once Phase 0 is approved, the safest implementation order is:

```text
1. Canonical domain model + migrations
        ↓
2. Partner authentication + authorization
        ↓
3. Wholesale contract / entitlement boundary
        ↓
4. Partner package + immutable versioning
        ↓
5. Customer organization + tenant assignment
        ↓
6. Idempotent provisioning integration
        ↓
7. Retail subscription lifecycle
        ↓
8. Wallet reservation / settlement ledger
        ↓
9. Effective entitlement engine
        ↓
10. White-label
        ↓
11. Support access
        ↓
12. Portal UI
        ↓
13. API/Webhooks
```

This order intentionally moves security, entitlement and financial integrity ahead of convenience UI work.

---

# 58. Final Architectural Acceptance Criteria

The reseller architecture is considered production-ready only when all of the following are true:

### Isolation

- Partner A cannot read Partner B.
- Partner A cannot mutate Partner B.
- Partner A cannot infer unauthorized tenant IDs through response differences where avoidable.
- Partner A cannot bypass ownership through direct model queries.

### Entitlement

- No partner can sell an unlicensed module.
- No partner can exceed its resource ceiling.
- Historical package/entitlement state remains auditable.
- Enterprise hardcoded bypass no longer defeats partner restrictions.

### Financial Integrity

- No wallet debit can be duplicated by retries.
- Failed provisioning releases or compensates reserved funds.
- Wallet balance is reconstructable from transaction history.
- SaaS billing is isolated from tenant ERP ledgers.

### Lifecycle

- Partner state transitions are controlled.
- Tenant state transitions are controlled.
- Subscription renewal cannot leave contradictory dates/statuses.
- Partner suspension follows the approved customer-protection policy.

### Support Access

- Reseller support cannot become SuperAdmin.
- Sessions expire automatically.
- Access is logged.
- Financial/PII modules are denied according to the support profile.

### Compatibility

- Direct tenants continue to work with no reseller dependency.
- Existing tenant databases require no reseller tables.
- Existing ERP modules remain reseller-agnostic.

---

# 59. Final Architecture Decision

The production target is a **three-layer commercial SaaS model**, with a strict separation between platform governance, partner commercial management, and customer ERP operations:

```text
PLATFORM CONTROL PLANE
        ↓
PARTNER / RESELLER CONTROL PLANE
        ↓
CUSTOMER TENANT PLANE
```

The reseller is a **first-class Control Plane Partner**, not a privileged tenant.

The global platform `Plan` remains a capability template, while the reseller operates through a separately owned, versioned `Partner Package` constrained by a platform-granted wholesale contract.

Commercial billing is split into two independent relationships:

```text
MACCPRO → Partner
Partner → Customer
```

Customer ERP accounting remains entirely inside the tenant database.

The most important implementation prerequisites are:

1. Remove entitlement bypass ambiguity.
2. Establish explicit partner authorization.
3. Establish wholesale contract boundaries.
4. Introduce immutable package/version semantics.
5. Design wallet transactions as an immutable ledger with reservation/settlement.
6. Separate retail and wholesale subscription ownership.
7. Harden support impersonation before partner support is enabled.
8. Make all critical commands idempotent.
9. Preserve direct-tenant backward compatibility.
10. Require Phase 0 approval before any implementation begins.

---

# 60. What the Implementation Agent Must NOT Assume

The implementation agent MUST NOT assume that:

- a global scope alone makes the system secure;
- a wallet balance column is sufficient for financial integrity;
- package mutation can safely alter active subscriptions retroactively;
- tenant ownership can be changed with a raw `partner_id` update without lifecycle validation;
- existing SuperAdmin impersonation can be reused for reseller support;
- the existing `Subscription` model can represent both wholesale and retail relationships without an explicit ownership model;
- cached subscription dates are authoritative;
- reseller package pricing is automatically valid merely because it passes form validation;
- a failed queue job can safely be retried without idempotency protection;
- existing direct tenants can be migrated implicitly into the partner hierarchy.

When implementation begins, these assumptions must be verified against the repository and the approved Phase 0 ADRs.

---

# 61. Implementation Handoff Contract

This document is the architecture baseline and working plan.

The future implementation agent must work incrementally:

```text
PLAN
 ↓
ADR APPROVAL
 ↓
SCHEMA DESIGN
 ↓
SECURITY TESTS
 ↓
DOMAIN IMPLEMENTATION
 ↓
APPLICATION SERVICES
 ↓
INTEGRATION
 ↓
UI
 ↓
END-TO-END TESTS
 ↓
PRODUCTION READINESS REVIEW
```

No phase may silently introduce a second source of truth for:

- tenant identity
- partner identity
- subscription state
- entitlement state
- wallet balance
- package version
- authorization

Any deviation from this architecture must be documented as a new ADR before implementation.

---

# 62. Final Status

**Document Status:** Architecture Working Plan — Hardened / Implementation-Gated

**Implementation Status:** NOT APPROVED YET

**Phase 0 Status:** Required before Phase 1

**Production Principle:** Security, isolation, financial integrity, entitlement correctness, and backward compatibility take precedence over implementation speed.
