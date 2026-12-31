# MaccPro ERP — Enterprise Modular Monolith Conversion Roadmap

## 1. Purpose

This document is the implementation roadmap for converting the existing **MaccPro DEV** Laravel application into the production-grade architecture defined in:

`ERP_Modular_Monolith_Architecture_Production_Grade.md`

The goal is **not** to rewrite the ERP from zero.

The goal is to perform an incremental refactor:

```text
Existing Laravel Monolith
        ↓
Stabilize / Audit
        ↓
Define Module Boundaries
        ↓
Introduce Application Contracts
        ↓
Move Business Logic
        ↓
Introduce Repository Boundaries
        ↓
Introduce DTOs / Actions
        ↓
Introduce Domain Rules
        ↓
Harden Tenancy
        ↓
Harden Accounting / Inventory
        ↓
Production Testing
        ↓
Enterprise Modular Monolith
```

---

# 2. Current Project Audit

The uploaded `MaccPro DEV.zip` was statically inspected excluding `.git`, `vendor`, `node_modules`, generated storage/debug data, and other generated artifacts.

## 2.1 Current scale

Approximate relevant source inventory:

| Area | Current count / observation |
|---|---:|
| Web Controllers | 81 |
| API Controllers | 20 |
| Additional Controllers | Existing SuperAdmin/module controllers |
| Models | 90 |
| Services | 29 |
| Repository Interfaces / Implementations | 2 |
| DTOs | 5 |
| Jobs | 4 |
| Observers | 0 |
| Policies | 0 |
| Events | 0 application-level business events found |
| Listeners | 0 application-level listeners found |
| Tenant migrations | 156 |
| Total migrations | 176 |
| Blade views | ~360 relevant view files |
| Middleware | 18 |
| Tests | Very small compared with application size |

The exact number can change slightly depending on generated or module-specific files, but the architectural pattern is clear.

---

# 3. Current Architecture Diagnosis

## 3.1 Current state

The project is a **feature-rich Laravel monolith**, but it is not yet a true Modular Monolith.

Current conceptual architecture:

```text
Routes
   ↓
Controllers
   ↓
Eloquent Models
   ↓
PostgreSQL

Controllers
   ├── Direct Model queries
   ├── Direct DB queries
   ├── Business calculations
   ├── Transactions
   ├── Tenant handling
   └── View rendering
```

There are already useful architectural pieces:

```text
Laravel 12
PostgreSQL
stancl/tenancy
Sanctum
DTOs
Services
Repositories
Jobs
Middleware
Blade
React/Vite
Auditing
2FA
Plan/module controls
```

The problem is that these pieces are not yet consistently enforced across the entire codebase.

---

# 4. Critical Findings

## 4.1 Controller layer is heavily coupled

Static analysis found approximately:

```text
Controller ::where()          ~490 occurrences
Controller ::find()            ~77 occurrences
Controller DB:: calls         ~395 occurrences
Controller DB::transaction()   ~30 occurrences
Controller tenant('id')       ~187 occurrences
Controller return view()      ~281 occurrences
```

This means the Controller layer currently owns substantial persistence and business logic.

### Target

```text
Controller
   ↓
Form Request
   ↓
DTO
   ↓
Service / Action
   ↓
Repository
   ↓
Database
```

This is the **largest refactoring area**.

---

# 5. Repository Layer Is Underdeveloped

Current:

```text
Repositories
 ├── ProfitRepository
 └── ProfitRepositoryInterface
```

Only a very small portion of the application uses the repository pattern.

Target:

```text
SalesRepository
CustomerRepository
ProductRepository
InventoryRepository
PurchaseRepository
PaymentRepository
AccountingRepository
...
```

But repositories must NOT simply become copies of current Controllers.

Repository responsibility remains:

> Model / Query Builder / DB access only.

---

# 6. Service Layer Is Partially Present

Current services include:

```text
AccountingSyncService
BackupRestoreService
BatchPricingService
BatchService
CommissionService
CompositeStockService
CustomerService
ManagerPinService
ProductSerialService
PurchaseOrderReceiveService
ReceiptService
SalesAccountingService
SalesOrderVoidService
SalesRevenueService
StockService
WooCommerceSyncService
ProfitCalculationService
ReturnService
...
```

This is a strong starting point.

However, some business logic still lives in Controllers while some is already in Services.

Target:

```text
Controller
   ↓
Application Service / Action
   ↓
Domain Rules
   ↓
Repository
```

---

# 7. DTO Layer Is Underdeveloped

Only a small number of DTOs exist.

Current examples include:

```text
ProfitItemDTO
ProfitReportDTO
ProfitReturnItemDTO
ProfitSummaryDTO
```

Target:

```text
CreateSaleDTO
UpdateSaleDTO
ApproveSaleDTO

CreatePurchaseDTO
ReceivePurchaseDTO

CreateProductDTO
UpdateProductDTO

CreatePaymentDTO
RefundPaymentDTO

StockAdjustmentDTO
StockTransferDTO

PostJournalEntryDTO
...
```

DTO introduction should be incremental, not a big-bang rewrite.

---

# 8. Form Request Layer Is Underdeveloped

Only a very small number of Form Requests were found compared with the number of controllers.

The existing:

```text
ProfitReportFilterRequest
```

shows the correct direction.

Target:

```text
CreateSaleRequest
UpdateSaleRequest
ApproveSaleRequest
ReturnSaleRequest

CreatePurchaseRequest
ReceivePurchaseRequest

CreateProductRequest
UpdateProductRequest

CreatePaymentRequest
RefundPaymentRequest

StockAdjustmentRequest
StockTransferRequest
...
```

---

# 9. Authorization / Policy Layer Gap

There are:

```text
Permission middleware
Role models
Permission models
```

but no application Policy layer was found.

Current:

```text
CheckPermission Middleware
```

Target:

```text
Route
 ↓
Permission Middleware
 ↓
Controller
 ↓
Policy
 ↓
Specific Resource
 ↓
Service
```

Use middleware for broad route access and policies for resource/state authorization.

---

# 10. Event / Listener Gap

No meaningful application-level Event/Listener architecture was found.

Target:

```text
SaleCreated
SaleApproved
SaleCancelled
SaleReturned

PaymentReceived
PaymentRefunded

StockAdjusted
StockTransferred

PurchaseReceived

JournalPosted
JournalReversed
```

Events should be introduced only after transactional business services are stabilized.

---

# 11. Observer Gap

No application observers were found.

This is not automatically a problem.

Do NOT add observers simply to satisfy an architecture checklist.

Observers should be introduced only for:

```text
Audit metadata
Cache invalidation
Search synchronization
Persistence-level side effects
```

Critical ERP workflows must remain explicit in Services/Actions.

---

# 12. Tenancy Architecture Findings

The project already uses **multi-database tenancy** with `stancl/tenancy`.

Current configuration contains:

```text
central connection
tenant_template connection
PostgreSQL tenant database manager
DatabaseTenancyBootstrapper
CacheTenancyBootstrapper
FilesystemTenancyBootstrapper
QueueTenancyBootstrapper
ViteBundler
```

This is a strong foundation.

The project also has:

```text
HasTenantScope
```

which applies:

```text
tenant_id = tenant('id')
```

to Eloquent models.

However, because the project is using **separate tenant databases**, this creates a duplicated tenancy mechanism:

```text
stancl/tenancy
    +
tenant_id global scope
```

This must be audited before removal.

### Important

Do not remove `tenant_id` or `HasTenantScope` immediately.

First establish:

```text
Which tables are tenant-local?
Which tables are central?
Which code relies on tenant_id?
Which reports depend on tenant_id?
Which legacy queries bypass tenancy?
```

Then decide whether:

```text
A. Keep tenant_id as defense-in-depth
B. Remove redundant tenant_id from tenant-local tables
C. Keep it only on selected audit/sync structures
```

The decision must be made per data model, not globally.

---

# 13. Critical Tenancy Finding — EnsureTenantContext

The project contains:

```text
app/Http/Middleware/EnsureTenantContext.php
```

which reads:

```text
X-Tenant-ID
tenant_id request parameter
```

and manually calls:

```text
tenancy()->initialize($tenant)
```

This is a security risk if used for normal tenant web/API routing because a client-controlled tenant identifier can become a tenant-switching mechanism.

### Target

Normal tenant identification must use the configured trusted mechanism:

```text
Tenant Domain / Subdomain
        ↓
stancl/tenancy
        ↓
Tenant Context
```

If request-data identification is intentionally required for a separate API architecture, it must use a dedicated authenticated resolver and strict membership verification.

`EnsureTenantContext` must therefore be classified as:

```text
REMOVE
REPLACE
or
RESTRICT TO CONTROLLED INTERNAL USE
```

during the tenancy hardening phase.

---

# 14. Current Tenancy Package Version Mismatch

The current `composer.json` contains:

```text
stancl/tenancy: ^3.9
```

while the architecture baseline references current Tenancy v4 concepts.

Do NOT upgrade blindly during business refactoring.

Create a dedicated decision:

```text
Phase 1:
Freeze current v3 architecture

Phase 2:
Stabilize application boundaries

Phase 3:
Run compatibility branch

Phase 4:
Upgrade stancl/tenancy to v4 if approved

Phase 5:
Re-test all tenant provisioning, routing, queues and database switching
```

The official v4 upgrade guide states that v4 works fundamentally similarly but has significant structural changes, including fresh config/provider work and moved namespaces. citeturn0search7

Therefore, tenancy version migration must be a controlled phase, not an incidental dependency update.

---

# 15. Current Frontend Architecture

The project is primarily:

```text
Laravel Blade
+
Alpine.js
+
Tailwind
+
Vite
```

but also contains:

```text
React
React Router
Axios
Sanctum API integration
```

There are approximately 23 React-related source files.

Therefore the application currently has **two frontend paradigms**:

```text
Blade ERP UI
+
React SPA/API UI
```

This should be rationalized.

Recommended target:

```text
Primary ERP UI
→ choose one canonical Laravel frontend strategy

API
→ remain independently usable

React
→ either become the canonical frontend
   OR be limited to selected interactive modules
```

Do not create a third frontend paradigm such as Livewire unless there is a specific reason.

---

# 16. Current View Architecture

The project contains a large Blade surface:

```text
resources/views/
```

with:

```text
sales
purchase-orders
products
reports
settings
super-admin
tenant
users
warehouses
...
```

This is valuable existing functionality and should be preserved.

Conversion should reorganize ownership rather than rewrite every view.

Target:

```text
Module
 └── Presentation
      ├── Http
      │   ├── Controllers
      │   ├── Requests
      │   └── Resources
      │
      └── Views
```

---

# 17. Recommended Module Boundaries

Based on the existing codebase, the first target module map should be:

```text
01 Identity & Tenant
02 User / Role / Permission
03 Sales
04 POS
05 Inventory
06 Procurement
07 Customer / CRM
08 Supplier
09 Payments / Cash / Banking
10 Accounting
11 Reporting
12 Product Catalog
13 Promotions / Loyalty
14 HR / Employee
15 Integrations
16 Notifications
17 Platform / Super Admin
```

Do not move all modules simultaneously.

---

# 18. Conversion Strategy

## Principle

> **Strangler-pattern refactoring, not rewrite.**

For each feature:

```text
Existing Controller
      ↓
Extract Form Request
      ↓
Extract DTO
      ↓
Extract Service
      ↓
Extract Repository
      ↓
Extract Policy
      ↓
Extract Domain Rules
      ↓
Add Tests
      ↓
Move into Module
      ↓
Remove Legacy Logic
```

Old functionality must continue working during the migration.

---

# 19. Enterprise Conversion Phases

## Phase 0 — Architecture Freeze & Baseline

### Goal

Prevent new technical debt while refactoring.

### Tasks

```text
[ ] Freeze architecture rules
[ ] Freeze new direct DB access from Controllers
[ ] Freeze new business logic in Models
[ ] Freeze new tenant_id manual switching
[ ] Freeze new direct cross-module queries
[ ] Establish coding standards
[ ] Establish module ownership map
[ ] Establish Definition of Done
```

### Deliverables

```text
Architecture rules
Module map
Coding rules
PR checklist
Migration strategy
```

---

# 20. Phase 1 — Production Baseline & Safety

### Goal

Make the current system safe to refactor.

### Tasks

```text
[ ] Full database backup
[ ] Tenant database backup
[ ] Restore test
[ ] Production .env audit
[ ] Secrets audit
[ ] Dependency audit
[ ] Queue configuration audit
[ ] Storage audit
[ ] Cron/scheduler audit
[ ] Error logging audit
[ ] Health-check endpoint
[ ] Baseline performance metrics
```

### Deliverables

```text
Backup/restore procedure
Deployment baseline
Health checks
Observability baseline
```

---

# 21. Phase 2 — Tenancy Hardening

### Priority: CRITICAL

### Goal

Make tenant isolation trustworthy before moving business logic.

### Tasks

```text
[ ] Confirm central DB ownership
[ ] Confirm tenant DB ownership
[ ] Audit all tenant migrations
[ ] Audit Tenant model
[ ] Audit tenant domains
[ ] Audit tenant middleware
[ ] Audit queue tenancy
[ ] Audit cache tenancy
[ ] Audit filesystem tenancy
[ ] Audit central/tenant route separation
[ ] Audit tenant provisioning
[ ] Audit tenant deletion
[ ] Audit tenant backup/restore
[ ] Audit tenant_id duplication
[ ] Audit raw DB queries
[ ] Audit DB::connection() usage
[ ] Remove/restrict unsafe EnsureTenantContext
```

### Security tests

```text
[ ] Tenant A cannot access Tenant B
[ ] Tenant A cannot change tenant through header
[ ] Tenant A cannot change tenant through query/body
[ ] Tenant A cannot change tenant through route manipulation
[ ] Tenant job restores correct tenant
[ ] Central route cannot execute tenant workflow
```

### Deliverable

```text
Trusted Tenant Context
```

---

# 22. Phase 3 — Dependency & Codebase Inventory

### Goal

Build an exact dependency graph before moving code.

For every Controller:

```text
Controller
 ↓
Models
 ↓
Services
 ↓
Repositories
 ↓
Views
 ↓
Routes
 ↓
Middleware
```

For every Model:

```text
Model
 ↓
Relations
 ↓
Migrations
 ↓
Services
 ↓
Controllers
 ↓
Views
```

### Deliverables

```text
Controller → dependency matrix
Model → dependency matrix
Route → Controller matrix
Feature → module matrix
```

---

# 23. Phase 4 — Database & Schema Hardening

### Goal

Make PostgreSQL the reliable source of truth.

### Tasks

```text
[ ] Central schema audit
[ ] Tenant schema audit
[ ] FK audit
[ ] Unique constraint audit
[ ] Check constraint audit
[ ] Index audit
[ ] Decimal precision audit
[ ] Timestamp/timezone audit
[ ] Soft-delete audit
[ ] Naming convention audit
[ ] Duplicate migration audit
[ ] Dangerous nullable columns audit
[ ] Concurrency/locking audit
```

### Special focus

```text
Inventory
Payments
Accounting
Sales
Purchases
Returns
```

---

# 24. Phase 5 — Repository Foundation

### Goal

Create the data-access boundary.

Start with the highest-risk domains:

```text
Customer
Product
Warehouse
Sales
Purchase
Payment
Inventory
Accounting
```

For each:

```text
Interface
 ↓
Repository
 ↓
Model / Query Builder
```

### Rule

Repositories must not receive business decisions.

---

# 25. Phase 6 — Form Request + DTO Foundation

### Goal

Remove raw HTTP data from application logic.

For every migrated operation:

```text
Request
 ↓
FormRequest
 ↓
DTO
 ↓
Service
```

Start with:

```text
Create Sale
Complete Sale
Cancel Sale
Return Sale

Create Purchase
Receive Purchase

Create Payment
Refund Payment

Adjust Stock
Transfer Stock
```

---

# 26. Phase 7 — Service / Action Extraction

### Goal

Move business workflows out of Controllers.

Example:

```text
SalesOrderController
```

becomes:

```text
CreateSaleAction
CompleteSaleAction
CancelSaleAction
ReturnSaleAction
```

Service:

```text
SaleService
```

or focused application services.

### Rule

Do not create a single:

```text
Huge ERPService
```

Keep operations focused.

---

# 27. Phase 8 — Authorization Architecture

### Goal

Replace scattered authorization logic with a predictable system.

Target:

```text
Route
 ↓
Permission Middleware
 ↓
Controller
 ↓
Policy
 ↓
Service
```

Create Policies for:

```text
Sale
Purchase
Payment
Product
Customer
Supplier
Inventory
Accounting
Reports
```

Add tests for:

```text
Role
Permission
Resource ownership
Tenant ownership
State transitions
```

---

# 28. Phase 9 — Sales + POS Migration

### Goal

Migrate the most business-critical operational flow.

Recommended order:

```text
Product lookup
Customer
Cart
Sale
Sale Items
Payment
Stock deduction
Customer ledger
Receipt
```

Then:

```text
Complete Sale
Cancel Sale
Void Sale
Return Sale
Refund
```

### Required

```text
Transaction
Idempotency
Concurrency protection
Authorization
Audit
Tests
```

---

# 29. Phase 10 — Inventory + Procurement Migration

### Inventory

```text
Stock
Stock Ledger
Stock Movement
Adjustment
Transfer
Batch
Serial / IMEI
Composite Product
Warehouse
```

### Procurement

```text
Purchase Order
Approval
Receive
Payment
Return
Refund
```

### Critical

Inventory and procurement must not update stock through arbitrary Controllers.

All stock mutations go through:

```text
Inventory Service / Action
```

---

# 30. Phase 11 — Accounting Migration

### Goal

Create a reliable double-entry accounting boundary.

Target:

```text
Source Transaction
      ↓
Accounting Mapping
      ↓
Journal
      ↓
Journal Entries
      ↓
Ledger
```

Rules:

```text
Debit = Credit
Posted entries are immutable
Reversal is explicit
Fiscal period is enforced
Source document is traceable
Tenant isolation is guaranteed
```

Migrate:

```text
Ledger Accounts
Account Groups
Journal
Voucher
Income
Expense
Payment
Customer Ledger
Supplier Ledger
Accounting Sync
```

---

# 31. Phase 12 — Reporting / Query Architecture

### Goal

Separate read-heavy reporting from transactional workflows.

Target:

```text
Report Controller
 ↓
Report Request
 ↓
Report Query DTO
 ↓
Query Service
 ↓
Query Repository / Read Model
 ↓
PostgreSQL
 ↓
Resource / ViewModel
```

Reports should not mutate operational data.

Heavy reports:

```text
Report Request
 ↓
Queue
 ↓
Generate
 ↓
Tenant-isolated File
```

---

# 32. Phase 13 — Events, Listeners & Notifications

Only after transactional workflows are stable.

Introduce:

```text
SaleCreated
SaleCompleted
SaleReturned

PurchaseReceived

PaymentReceived
PaymentRefunded

StockAdjusted
StockTransferred

JournalPosted
```

Then:

```text
Event
 ↓
Listener
 ↓
Queue
 ↓
Notification / Integration
```

---

# 33. Phase 14 — Integrations & Webhooks

Current project already contains WooCommerce and accounting synchronization functionality.

Refactor into:

```text
Integration Contract
 ↓
Provider Adapter
 ↓
External API
```

Webhook:

```text
Receive
 ↓
Signature Verification
 ↓
Idempotency
 ↓
Persist
 ↓
Queue
 ↓
Process
 ↓
Retry
```

Integrations must not directly modify core ERP tables from Controllers.

---

# 34. Phase 15 — Frontend / View Modularization

Current application contains a large Blade UI plus a separate React/Vite application.

First decide:

```text
Canonical ERP frontend:
Blade
OR
React
```

Then standardize.

### Blade target

```text
Module
 └── Presentation
      └── Views
```

### React target

```text
Module
 └── Frontend
      ├── Pages
      ├── Components
      ├── Forms
      ├── Tables
      └── Types
```

Backend remains authoritative for:

```text
Auth
Permission
Validation
Accounting
Inventory
Tenant Isolation
```

---

# 35. Phase 16 — Platform / Super Admin Modularization

Separate:

```text
Platform
Tenant Management
Plans
Modules
Subscriptions
System Settings
Audit
Support
Backup
Security
```

Target:

```text
Platform Module
Identity/Tenant Module
```

Super Admin must not bypass tenant boundaries invisibly.

Tenant access/impersonation must be:

```text
Explicit
Time-limited
Audited
Permission-controlled
```

---

# 36. Phase 17 — Testing Expansion

Current tests are insufficient for a system of this size.

Build:

```text
Unit
Feature
Integration
Authorization
Tenant Isolation
Transaction
Queue
Event
API
Browser/UI
```

Critical matrix:

```text
Tenant × Role × Module × Operation
```

---

# 37. Phase 18 — Performance & Concurrency

Audit:

```text
N+1
Slow Queries
Missing Indexes
Large Reports
Queue Throughput
Lock Contention
Transaction Duration
```

Use:

```text
EXPLAIN ANALYZE
Query logging
Application profiling
Queue metrics
Database metrics
```

Critical concurrency tests:

```text
Two sales consume same stock
Two payments update same invoice
Two returns process same item
Two workers process same webhook
```

---

# 38. Phase 19 — Security Hardening

Final security audit:

```text
Authentication
2FA
RBAC
Policy
Tenant isolation
CSRF
XSS
SQL injection
Mass assignment
Rate limiting
Session security
API security
File upload
Webhook signatures
Secrets
Audit logs
```

Special focus:

```text
tenant switching
super-admin access
master password
API keys
webhooks
file downloads
backup/restore
```

---

# 39. Phase 20 — Production Readiness

Final checklist:

```text
[ ] Zero critical tenant isolation defects
[ ] Zero critical authorization defects
[ ] Database backups tested
[ ] Restore tested
[ ] Queue retry strategy tested
[ ] Failed jobs monitored
[ ] Health checks active
[ ] Logs centralized
[ ] Error monitoring active
[ ] Slow query monitoring active
[ ] Security headers configured
[ ] Production APP_DEBUG=false
[ ] Secrets outside repository
[ ] Scheduler configured
[ ] Workers configured
[ ] Deployment rollback tested
[ ] Tenant provisioning tested
[ ] Tenant migration tested
[ ] Accounting integrity tested
[ ] Inventory integrity tested
```

---

# 40. Phase 21 — Module Completion Gates

A module is considered migrated only when:

```text
[ ] No direct DB query from Controller
[ ] No direct Model query from Controller
[ ] Business logic extracted
[ ] Form Requests implemented
[ ] DTOs implemented
[ ] Service/Actions implemented
[ ] Repository boundary implemented
[ ] Policies implemented
[ ] Tenant context verified
[ ] Transactions verified
[ ] Events reviewed
[ ] Queue reviewed
[ ] Audit reviewed
[ ] API/UI contract reviewed
[ ] Tests implemented
[ ] Performance reviewed
[ ] Security reviewed
```

---

# 41. Recommended Migration Order

Do not migrate modules randomly.

Recommended sequence:

```text
PHASE 0  Architecture Freeze
   ↓
PHASE 1  Safety / Backup / Observability
   ↓
PHASE 2  Tenancy Hardening
   ↓
PHASE 3  Codebase Dependency Mapping
   ↓
PHASE 4  PostgreSQL / Schema Hardening
   ↓
PHASE 5  Repository Foundation
   ↓
PHASE 6  FormRequest + DTO
   ↓
PHASE 7  Service / Actions
   ↓
PHASE 8  Authorization / Policies
   ↓
PHASE 9  Sales + POS
   ↓
PHASE 10 Inventory + Procurement
   ↓
PHASE 11 Accounting
   ↓
PHASE 12 Reporting
   ↓
PHASE 13 Events / Notifications
   ↓
PHASE 14 Integrations / Webhooks
   ↓
PHASE 15 Frontend Modularization
   ↓
PHASE 16 Super Admin / Platform
   ↓
PHASE 17 Testing Expansion
   ↓
PHASE 18 Performance / Concurrency
   ↓
PHASE 19 Security Hardening
   ↓
PHASE 20 Production Readiness
   ↓
PHASE 21 Final Module Gates
```

---

# 42. What Must NOT Be Done

## Do not rewrite the whole ERP

```text
❌ Delete app/
❌ Rewrite 90 models
❌ Rewrite 100+ controllers
❌ Rewrite all views
❌ Change tenancy and architecture simultaneously
```

## Do not create empty architecture folders only

Bad:

```text
Modules/
 ├── Sales/
 ├── Inventory/
 └── Accounting/
```

without actually moving ownership and dependencies.

## Do not create repositories mechanically

A repository is not a dumping ground for business logic.

## Do not create one giant service

```text
ERPService.php
```

is forbidden.

## Do not use Observers for critical workflows

Use explicit Services/Actions and Events.

## Do not allow client-controlled tenant switching

Especially:

```text
X-Tenant-ID
tenant_id
```

for ordinary tenant routing.

---

# 43. First Practical Conversion Target

Do not start with the entire application.

Use one representative end-to-end feature.

Recommended:

```text
Sales Return
```

or:

```text
Sales Order Completion
```

because it touches:

```text
Route
Middleware
FormRequest
DTO
Controller
Service
Repository
Transaction
Inventory
Payment
Customer Ledger
Accounting
Audit
Queue/Event
View
```

If this feature can successfully pass the target architecture, use it as the reference implementation for the remaining modules.

---

# 44. Reference Implementation Pattern

Target:

```text
Sales/
├── Domain/
│   ├── Entities/
│   ├── Rules/
│   ├── Exceptions/
│   └── Events/
│
├── Application/
│   ├── DTOs/
│   ├── Services/
│   ├── Actions/
│   ├── Queries/
│   └── Contracts/
│
├── Infrastructure/
│   ├── Persistence/
│   │   ├── Models/
│   │   ├── Repositories/
│   │   └── Migrations/
│   └── Providers/
│
└── Presentation/
    ├── Http/
    │   ├── Controllers/
    │   ├── Requests/
    │   └── Resources/
    └── Views/
```

Reference request:

```text
POST /sales/{sale}/return
        ↓
Tenant Middleware
        ↓
Auth
        ↓
Permission
        ↓
ReturnSaleRequest
        ↓
ReturnSaleDTO
        ↓
ReturnSaleAction
        ↓
BEGIN TRANSACTION
        ↓
SalesRepository
        ↓
InventoryService
        ↓
Payment/Refund Service
        ↓
Ledger Service
        ↓
Accounting Service
        ↓
COMMIT
        ↓
SaleReturned Event
        ↓
Queue / Notification
        ↓
Resource / Redirect
```

---

# 45. Final Target Architecture

```text
                    ┌───────────────────────┐
                    │      Platform         │
                    │    / Super Admin      │
                    └──────────┬────────────┘
                               │
                         Tenant Context
                               │
                               ▼
┌──────────────────────────────────────────────────────────┐
│                 Modular Monolith                         │
│                                                          │
│ Identity │ Sales │ POS │ Inventory │ Procurement         │
│ Accounting │ CRM │ Payments │ Reporting │ Integrations   │
│                                                          │
│ Each module:                                             │
│                                                          │
│ Presentation                                             │
│      ↓                                                   │
│ Application                                              │
│      ↓                                                   │
│ Domain                                                   │
│      ↑                                                   │
│ Infrastructure                                           │
└──────────────────────────────────────────────────────────┘
                               │
                               ▼
                        PostgreSQL
                    Central + Tenant DBs
```

---

# 46. End State

The finished system should satisfy:

```text
Architecture:
Modular Monolith

Backend:
Laravel 12

PHP:
8.4

Database:
PostgreSQL

Tenancy:
stancl/tenancy

Frontend:
One canonical Laravel frontend strategy

Business Logic:
Service / Action / Domain

Data Access:
Repository

Validation:
Form Request

Data Transfer:
DTO

Authorization:
Permission + Policy

Async:
Queue / Jobs

Communication:
Events / Listeners

Persistence:
PostgreSQL

Reporting:
Query / Read architecture

Security:
Tenant isolation + RBAC + Policy + Audit

Testing:
Unit + Feature + Integration + Tenant Isolation

Future:
Microservice extraction ready
```

---

# 47. Official Tenancy References Used for This Assessment

The current uploaded project uses `stancl/tenancy` 3.x. The official v3 documentation confirms multi-database tenancy, domain identification, tenant migrations, automatic database bootstrapping, and tenant-aware queue behavior. citeturn0search0turn0search3

The current project should therefore first be stabilized on its existing tenancy architecture before deciding whether to upgrade to v4. The official v4 upgrade documentation warns that configuration, provider structure, and namespaces require migration work. citeturn0search7

---

# 48. Incremental Module Conversion & Progress Log

### Module 09: Banking & Business Loans (`App\Modules\Banking`) — Status: COMPLETED
- **Actions**: `CreateLoanAction`, `GetLoanAction`, `ListLoansAction`, `RecordLoanRepaymentAction`, `CreateBankAction`, `UpdateBankAction`, `DeleteBankAction`, `GetBankAction`, `ListBanksAction`, `TransferFundsAction`, `RecordCashMovementAction`.
- **Contracts / Repositories**: `LoanRepositoryInterface`, `LoanRepository`, `BankingRepositoryInterface`, `BankingRepository`.
- **DTOs / Requests**: `CreateLoanDto`, `RecordLoanRepaymentDto`, `CreateLoanRequest`, `RecordLoanRepaymentRequest`.
- **Service Provider**: `BankingServiceProvider` (auto-loaded via `ModuleServiceProvider`, bindings and route loading).
- **Tenant Database Migrations**: `loans`, `loan_installments`, `loan_payments`.
- **Super-Admin Integration**:
  - Registered sub-modules `loans` and `banks` under parent module `accounts` (`ModuleSeeder`).
  - Linked to `Pro` and `Enterprise` subscription tiers (`PlanModuleSeeder`).
  - Granular permissions: `loans.view`, `loans.create`, `loans.repay`, `loans.delete`, `banks.view`, `banking.transfer` (`PermissionSeeder`).
- **UI / Blade Navigation**:
  - Dynamic active route state in `$accountsMenuActive` for `loans.*` and `banking.*`.
  - Feature gated by `@canModule('loans')` and `@canModule('banks')` with authorization.

---

# 49. Centralized Enterprise Product Deletion, Archive & SKU Reuse Policy

### 49.1 Business Policy
1. **Unused Product (Zero Historical Dependencies)**:
   - **Operation**: Permanent force delete (`DELETE FROM products`).
   - **Cleanup**: Associated variants, price tiers, composite configurations, pivot rows, and uploaded images are removed.
   - **Identifier Release**: SKU and Barcode are completely freed and immediately reusable for new products.
2. **Historical Product (Has Existing Dependencies)**:
   - **Operation**: Permanent deletion is **strictly blocked and prohibited**.
   - **Preservation**: Historical data (Sales orders, Purchase orders, Invoices, Stock ledgers, Batches, Serials, Warranties, Returns, Refunds, WooCommerce mappings) is preserved.
   - **Action**: Product can only be **Archived / Deactivated** (`is_active = false`).
   - **Behavior**: Cannot be selected or submitted for new sales, POS checkout, purchase orders, stock adjustments, stock transfers, composite bundles, or barcode lookups. Remains resolvable in past historical documents and financial reports.

### 49.2 Architectural Workflow
- **Authoritative Action**: `App\Modules\Product\Actions\DeleteProductAction`
  - **Single Delete**: Calls `DeleteProductAction::run($product)`.
  - **Bulk Delete**: `ProductController::bulkDestroy` loops through each selected ID and delegates to `DeleteProductAction::run($id)` (no bypass, no manual transaction conflict).
  - **API Delete**: API `ProductController::destroy` delegates to `DeleteProductAction::run($product)`.
  - **Legacy Views**: `ViewController::destroyProduct` delegates to `DeleteProductAction::run($product)`.
- **Concurrency & Locking**:
  - `DB::transaction()` starts transaction boundary.
  - `Product::query()->where('id', $productId)->lockForUpdate()->first()` acquires row lock.
  - `ProductDeletionGuard` re-checks all dependencies inside the locked transaction before deletion.
- **External File & Media Cleanup (Option A)**:
  - Media paths (main product image, variant images, attribute images) are collected inside the transaction.
  - Physical files are deleted strictly **after** database transaction commit. If file deletion fails, it is logged and does not roll back the database or restore the deleted product.
- **Archive Action**: `App\Modules\Product\Actions\ArchiveProductAction` (`POST /products/{product}/archive`)
  - Sets `is_active = false` within an atomic transaction.
- **Server-Side Transaction Blocking for Archived Products**:
  - `CreateSalesOrderAction` & `CreateSalesOrderRequest`: Rejects inactive products.
  - `PosCheckoutAction`: Rejects inactive products.
  - `CreatePurchaseOrderAction` & `CreatePurchaseOrderRequest`: Rejects inactive products.
  - `ProcessStockAdjustmentAction` & `StockAdjustmentRequest`: Rejects inactive products.
  - `TransferStockAction` & `TransferStockRequest`: Rejects inactive products.
  - `CreateCompositeProductAction` & `UpdateCompositeProductAction`: Rejects inactive component products.
  - `ProductRepository::lookupProductOrVariant`: Rejects inactive products from barcode/SKU lookup.

### 49.3 Automated Test Validation Results
- **Module Test Suites Executed**:
  - Product Module (`ProductDeletionPolicyTest`, `CreateProductActionTest`, `ProductRepositoryTest`): **33 passed**
  - Sales Module (`SalesReturnWorkflowTest`, `CreateSalesOrderActionTest`, `PosModularTest`, etc.): **56 passed**
  - Purchase Module (`PurchasePaymentCashBalanceValidationTest`, `PurchaseReceiveTest`, `PurchaseReturnTest`, etc.): **61 passed**
  - Inventory Module (`StockAdjustmentWorkflowTest`, `StockTransferWorkflowTest`, `StockTransferPolicyTest`, etc.): **83 passed**
  - Integrations Module (`ApiKeyWorkflowTest`, `WebhookWorkflowTest`, `InboundWooCommerceWebhookTest`, etc.): **28 passed**
  - Full Application Test Suite: **381 passed, 0 failed (1191 assertions)**.

---

# 50. SuperAdmin Module: Platform Settings & System Branding Modular Monolith Refactor

### 50.1 Business & Architectural Scope
- **Domain**: Central Platform Administration & Governance (`App\Modules\SuperAdmin`)
- **Target Pages**:
  - `/super-admin/settings` (General, Gateways, Communication, Cache & Optimization, System Diagnostics, 15 Quick Actions Hub)
  - `/super-admin/settings/system-branding` (Brand Identity, Maintenance & Security, Super Admin Account)

### 50.2 Architecture Implementation
- **Form Requests (`App\Modules\SuperAdmin\Requests`)**:
  - `UpdatePlatformSettingsRequest`: Validates platform, bKash, PipraPay, UddoktaPay, SMTP Email, and SMS settings.
  - `ClearCacheRequest`: Validates cache flush targets (`config`, `route`, `view`, `cache`, `all`, `optimize`).
  - `SendTestEmailRequest`: Validates diagnostic test recipient email.
  - `UpdateSystemBrandingRequest`: Validates brand identity, logo, favicon, maintenance text, and color palettes.
  - `UpdateSuperAdminAccountRequest`: Validates Super Admin central email and password confirmation with current password check.
- **Enterprise Actions (`App\Modules\SuperAdmin\Actions` extending `App\Ship\Abstracts\Actions\Action`)**:
  - `UpdatePlatformSettingsAction`: Atomic `.env` safe writer and config cache refresher.
  - `ClearSystemCacheAction`: Safe server execution of Artisan cache & optimization commands.
  - `SendTestEmailAction`: Live SMTP connectivity, credential verification, and TLS handshake tester.
  - `GetSystemEnvironmentInfoAction`: Real-time PostgreSQL version, PHP limits, memory, and disk telemetry.
  - `GetSystemBrandingAction`: Reads central branding state and resolves asset existence.
  - `UpdateSystemBrandingAction`: Multi-asset file management with disk cleanup and atomic configuration update.
  - `UpdateSuperAdminAccountAction`: Central user credential management with `Hash::check()` security.
- **Controller Refactoring**:
  - `SettingsController`: Thinned all setting and branding methods, delegating validation to Form Requests and execution to Actions.
- **UI / Blade Overhaul**:
  - Modern tabbed architecture with live JavaScript asset preview, color pickers, and real server-side action buttons.
  - Preserved complete 15-card Security, Governance & Administration Quick Actions Hub.
