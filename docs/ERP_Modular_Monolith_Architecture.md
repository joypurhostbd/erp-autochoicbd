# ERP Modular Monolith — Production Architecture Standard

## 1. Project Baseline

| Item | Standard |
|---|---|
| Architecture | Modular Monolith |
| Backend | Laravel 12 |
| PHP | 8.5 |
| Database | PostgreSQL |
| Multi-tenancy | `stancl/tenancy` |
| API | Versioned REST API |
| Goal | Production-grade Enterprise ERP |
| Future | Microservice extraction readiness |

> **Important:** Multi-tenancy is a core architectural concern. Because this ERP uses `stancl/tenancy`, tenancy rules must be part of database design, routing, repositories, queues, security, testing, deployment, and module boundaries.

`stancl/tenancy` v4 documentation currently targets Laravel 12 and PHP 8.4 and supports both single-database and multi-database tenancy.

---

# 2. Core Request Flow

```text
Client
  ↓
Route
  ↓
Tenant Identification
  ↓
stancl/tenancy
  ↓
Authentication
  ↓
Role / Permission
  ↓
Controller
  ↓
Form Request
  ↓
DTO
  ↓
Service Interface
  ↓
Service / Action
  ↓
Transaction
  ↓
Repository Interface
  ↓
Repository
  ↓
Model / Query Builder
  ↓
PostgreSQL
  ↓
Resource
  ↓
JSON Response
```

Asynchronous flow:

```text
Service
  ↓
Event / Job
  ↓
Queue
  ↓
Tenant Context Restoration
  ↓
Listener / Job
  ↓
Repository
  ↓
PostgreSQL
```

---

# 3. Multi-Tenancy Standard

## 3.1 Package

The project uses:

```text
stancl/tenancy
```

Tenancy must not be manually reimplemented inside every Controller, Service, or Repository.

The package should own tenant-context initialization and infrastructure-level tenant switching.

### Rule

> Application modules implement ERP business functionality; `stancl/tenancy` manages tenant context and tenancy infrastructure.

---

# 4. Recommended Production Tenancy Model

For an enterprise SaaS ERP, the preferred baseline is **multi-database tenancy**:

```text
Central PostgreSQL
├── tenants
├── domains
├── plans
├── subscriptions
├── platform_settings
├── provisioning_metadata
└── central administration

Tenant DB #1
├── users
├── roles
├── customers
├── products
├── sales
├── POS
├── inventory
├── procurement
└── accounting

Tenant DB #2
├── users
├── roles
├── customers
├── products
├── sales
├── POS
├── inventory
├── procurement
└── accounting
```

This gives strong tenant isolation and clear ownership.

`stancl/tenancy` supports both multi-database and single-database tenancy. If the current implementation is already single-database, do not migrate only for architectural appearance; document and enforce the existing strategy properly.

---

# 5. Central vs Tenant Data

## Central database

Platform-level data:

```text
tenants
domains
plans
subscriptions
platform_settings
tenant_provisioning
central administration
```

## Tenant database

ERP business data:

```text
users
roles
permissions
customers
suppliers
products
categories
units
sales
sale_items
payments
purchases
purchase_items
warehouses
stock
stock_movements
accounts
journals
ledger_entries
```

### Mandatory rule

Every table must be explicitly classified:

```text
CENTRAL
or
TENANT
```

No ambiguous ownership is allowed.

---

# 6. Tenant Context Lifecycle

```text
HTTP Request
   ↓
Tenant Resolution
   ↓
tenancy()->initialize()
   ↓
Tenancy Bootstrappers
   ↓
Tenant Database / Cache / Filesystem Context
   ↓
Authentication
   ↓
Authorization
   ↓
Application
```

When manually entering a tenant context, the application must ensure the context is properly ended:

```text
tenancy()->end()
```

Prefer package-supported context helpers rather than manual connection switching.

---

# 7. Tenant Identification and Routing

Preferred SaaS production identification:

```text
tenant.example.com
```

or:

```text
customer-domain.com
```

Recommended route separation:

```text
routes/
├── web.php
├── api.php
├── tenant.php
└── central.php
```

Conceptually:

```text
Central Routes
    ↓
Central Context
    ↓
Central Database

Tenant Routes
    ↓
Tenant Identification
    ↓
Tenancy Middleware
    ↓
Tenant Database
```

Central and tenant routes must not be allowed to accidentally cross contexts.

---

# 8. Tenant Database Connection Rules

With multi-database tenancy:

```text
Tenant Context
    ↓
tenant connection
    ↓
Tenant PostgreSQL
```

Central operations must use explicit central connection semantics.

```text
Tenant Repository
    → Tenant Context / Tenant DB

Central Repository
    → Explicit Central Connection
```

Never assume the default connection is central.

For stricter safety, use the tenancy package's central/tenant connection concerns where appropriate.

---

# 9. Migration Strategy

Migrations must be separated by ownership.

```text
database/
├── migrations/
│   └── central migrations
│
└── migrations/
    └── tenant/
        └── tenant migrations
```

Conceptually:

```text
Central Migration
    ↓
Central PostgreSQL

Tenant Migration
    ↓
All Tenant PostgreSQL Databases
```

For multi-database tenancy, `database/migrations/tenant` is the tenant migration boundary.

### Feature rule

Before creating a migration, determine:

```text
Is this Central data?
or
Is this Tenant data?
```

---

# 10. Tenant Provisioning

Tenant onboarding should be an explicit workflow:

```text
Create Tenant
   ↓
Create Tenant Database
   ↓
Run Tenant Migrations
   ↓
Seed Required Base Data
   ↓
Configure Domain
   ↓
Provision Resources
   ↓
Activate Tenant
```

Possible provisioning:

```text
Database
Migrations
Seeders
Default Roles
Default Permissions
Default Accounts
Default Warehouse
Tax Settings
Numbering Settings
Tenant Configuration
Storage
```

Large or slow provisioning can use supported queued provisioning mechanisms.

---

# 11. Tenant Model

Use a project-specific Tenant model based on the package's tenant model where appropriate.

Tenant metadata may include:

```text
id
name
status
plan_id
settings
created_at
updated_at
```

Tenant identifiers should be unique and non-enumerable. UUID is a strong default.

---

# 12. Development Sequence

Every major ERP feature follows:

```text
01. Determine Module
02. Determine Central/Tenant Ownership
03. Design Database Schema
04. Migration
05. Model
06. Relationships
07. Route
08. Tenant Context
09. Authentication
10. Permission / Policy
11. Controller
12. Form Request
13. DTO
14. Service Interface
15. Service
16. Repository Interface
17. Repository
18. Transaction Boundary
19. Events / Listeners
20. Queue / Jobs
21. Observer if required
22. API Resource
23. API Response
24. Audit
25. Tests
26. Tenant-Isolation Tests
27. Performance Review
28. Security Review
29. Documentation
```

---

# 13. Step 01 — Migration

Migration is the database source of truth.

Must define:

- Primary keys
- Foreign keys
- Unique constraints
- Check constraints
- Indexes
- Composite indexes
- Partial indexes where justified
- Soft deletes
- Audit timestamps
- Tenant ownership

PostgreSQL rules:

- Use UUID/ULID where appropriate.
- Use `numeric/decimal` for monetary values.
- Never use floating-point for money.
- Use timezone-aware timestamps.
- Enforce critical integrity at database level.
- Keep ERP transaction data relational.
- Use JSONB only for genuinely flexible metadata.

---

# 14. Step 02 — Model

Models represent persistence structures.

Responsibilities:

- Table mapping
- Casts
- Relationships
- Scopes
- Persistence-level behavior

Example:

```text
Sale
 ├── customer()
 ├── warehouse()
 ├── items()
 ├── payments()
 └── scopePaid()
```

Do not place large business workflows inside models.

---

# 15. Step 03 — Route

Routes define HTTP entry points.

Examples:

```text
/api/v1/sales
/api/v1/purchases
/api/v1/products
/api/v1/inventory
/api/v1/accounting
```

Routes handle:

- Endpoint definition
- Middleware
- API versioning
- Route naming

No business logic.

---

# 16. Step 04 — Middleware / Authorization

Recommended security flow:

```text
Tenant Resolution
   ↓
Authentication
   ↓
Role
   ↓
Permission
   ↓
Policy
   ↓
Controller
```

Example permissions:

```text
sale.create
sale.view
sale.update
sale.delete
sale.approve
sale.refund

inventory.adjust
inventory.transfer

accounting.journal.create
accounting.journal.post
```

Tenant context must be established before tenant business data is accessed.

---

# 17. Step 05 — Controller

Controller is a thin HTTP orchestration layer.

```text
Controller
 ↓
Form Request
 ↓
DTO
 ↓
Service Interface
 ↓
Service
 ↓
Resource
 ↓
Response
```

Controllers must NOT:

```text
❌ Query Models
❌ Query DB
❌ Calculate stock
❌ Calculate accounting
❌ Process refunds
❌ Implement business rules
❌ Manage complex transactions
```

---

# 18. Step 06 — Form Request

Form Request owns HTTP-level validation and authorization boundaries.

Examples:

```text
CreateSaleRequest
UpdateSaleRequest
ApproveSaleRequest
CancelSaleRequest
ReturnSaleRequest
```

Validation:

```text
Required
Type
Format
Range
Exists
Unique
Nested fields
Conditional rules
```

Authorization must verify the user can perform the operation in the current tenant.

---

# 19. Step 07 — DTO

DTO separates transport data from application logic.

```text
FormRequest
   ↓
DTO
   ↓
Service
```

Example:

```text
CreateSaleDTO
 ├── customerId
 ├── warehouseId
 ├── items
 ├── discount
 ├── tax
 ├── payment
 └── notes
```

Services must not depend directly on HTTP Request objects.

---

# 20. Step 08 — Service Interface

Major application capabilities should expose explicit contracts.

Example:

```text
SaleServiceInterface

createSale()
updateSale()
approveSale()
cancelSale()
returnSale()
```

Flow:

```text
Controller
   ↓
SaleServiceInterface
   ↓
SaleService
```

---

# 21. Step 09 — Service

Service owns business orchestration.

Responsibilities:

- Business logic
- Workflow orchestration
- Transaction management
- Repository coordination
- Domain rules
- Event dispatch
- Queue dispatch
- External integration coordination

Example:

```text
SaleService
 ├── Validate business rules
 ├── Create Sale
 ├── Create Items
 ├── Update Inventory
 ├── Process Payment
 ├── Update Customer Ledger
 ├── Create Accounting Impact
 └── Dispatch Events
```

### Forbidden

```text
Service → Model::query()
Service → DB::table()
Service → Raw SQL
```

### Required

```text
Service
   ↓
RepositoryInterface
   ↓
Repository
```

---

# 22. Step 10 — Repository Interface

Repository defines the data-access contract.

Example:

```text
SaleRepositoryInterface

find()
findById()
findByUuid()
create()
update()
delete()
exists()
paginate()
search()
```

Application code depends on the interface.

---

# 23. Step 11 — Repository

## Non-negotiable rule

> **Repository may only access Model, Query Builder, and database queries.**

Allowed:

```text
findSale()
createSale()
updateSale()
searchSales()
paginateSales()
```

Forbidden:

```text
❌ Business logic
❌ Permission logic
❌ Stock decisions
❌ Accounting decisions
❌ Refund workflow
❌ Notification workflow
❌ Event orchestration
```

### Tenancy rule

Repository must never bypass tenant isolation.

```text
Tenant Context
   ↓
Tenant Repository
   ↓
Tenant Model
   ↓
Tenant PostgreSQL
```

Central:

```text
Central Repository
   ↓
Explicit Central Connection
```

---

# 24. Step 12 — Database Transaction

ERP multi-write operations must be transaction-safe.

Example:

```text
BEGIN

Create Sale
 ↓
Create Sale Items
 ↓
Update Stock
 ↓
Create Payment
 ↓
Update Customer Ledger
 ↓
Create Accounting Entries

COMMIT
```

Failure:

```text
ROLLBACK
```

Transaction ownership normally belongs to the Service/Application layer.

---

# 25. Step 13 — Events / Listeners

Recommended business events:

```text
SaleCreated
SaleApproved
SaleCancelled
SaleReturned

PaymentReceived
PaymentRefunded

PurchaseCreated
PurchaseApproved
PurchaseReceived

StockAdjusted
StockTransferred

InvoiceCreated
InvoiceReturned
```

Flow:

```text
Service
 ↓
Event
 ↓
Listener
 ↓
Optional Queue Job
```

Events should not hide the primary transactional workflow.

---

# 26. Step 14 — Queue / Jobs

Heavy or asynchronous operations:

```text
Email
SMS
Notifications
PDF
Excel Export
Large Reports
Webhooks
External API Sync
Search Indexing
Analytics
```

Flow:

```text
Service
 ↓
Job
 ↓
Queue
 ↓
Worker
 ↓
Handler / Service
```

## Tenant Queue Rule

Tenant jobs must execute in the same tenant context.

```text
Tenant Request
   ↓
Service
   ↓
Dispatch Job
   ↓
Tenant Context
   ↓
Queue
   ↓
Worker
   ↓
Restore Tenant Context
   ↓
Execute
```

`stancl/tenancy` provides `QueueTenancyBootstrapper` for tenant-aware queued jobs.

For multi-database tenancy, database-backed queue storage should remain central so workers can process jobs from all tenants.

---

# 27. Central vs Tenant Jobs

## Tenant jobs

```text
GenerateTenantReport
SyncTenantInventory
SendTenantInvoiceEmail
ProcessTenantWebhook
```

Must run in tenant context.

## Central jobs

```text
ProvisionTenant
SuspendTenant
PlatformBillingSync
GlobalMaintenance
UsageAggregation
```

Must run in central context.

The distinction must be explicit.

---

# 28. Step 15 — Observer

Observers are appropriate for:

```text
Audit metadata
Activity tracking
Cache invalidation
Search synchronization
Persistence side effects
```

Do NOT use observers for hidden critical workflows.

Bad:

```text
SaleObserver
 ↓
Accounting
 ↓
Inventory
 ↓
Ledger
 ↓
Notification
```

Good:

```text
SaleService
 ↓
Explicit Workflow
 ↓
Events
 ↓
Listeners / Jobs
```

---

# 29. Step 16 — API Resource

Never expose Eloquent models directly as the public API contract.

```text
Service
 ↓
Result / DTO / Model
 ↓
Resource
 ↓
JSON
```

Examples:

```text
SaleResource
CustomerResource
ProductResource
InvoiceResource
PaymentResource
```

---

# 30. API Response Standard

Success:

```json
{
  "success": true,
  "message": "Sale created successfully.",
  "data": {}
}
```

Validation error:

```json
{
  "success": false,
  "message": "Validation failed.",
  "errors": {}
}
```

Business error:

```json
{
  "success": false,
  "message": "Insufficient stock.",
  "code": "INSUFFICIENT_STOCK"
}
```

All modules must use a consistent response contract.

---

# 31. Actions / Use Cases

Large Services should be decomposed into focused Actions.

Examples:

```text
CreateSaleAction
ApproveSaleAction
CancelSaleAction
ProcessSaleReturnAction

ReceivePurchaseAction
AdjustStockAction
TransferStockAction

PostJournalEntryAction
ReverseJournalEntryAction
```

Possible flow:

```text
Controller
 ↓
Service
 ↓
Action
 ↓
Repository
```

An Action represents one meaningful business operation.

---

# 32. Modular Monolith Structure

```text
app/
└── Modules/
    ├── Identity/
    ├── Sales/
    ├── POS/
    ├── Inventory/
    ├── Procurement/
    ├── Accounting/
    ├── CRM/
    ├── HR/
    └── Reporting/
```

Example:

```text
Sales/
├── Domain/
│   ├── Entities/
│   ├── ValueObjects/
│   ├── Events/
│   ├── Exceptions/
│   └── Rules/
│
├── Application/
│   ├── DTOs/
│   ├── Services/
│   ├── Actions/
│   ├── Interfaces/
│   ├── Jobs/
│   └── Queries/
│
├── Infrastructure/
│   ├── Persistence/
│   │   ├── Models/
│   │   ├── Repositories/
│   │   └── Migrations/
│   ├── Observers/
│   └── Providers/
│
└── Presentation/
    ├── Http/
    │   ├── Controllers/
    │   ├── Requests/
    │   ├── Resources/
    │   └── Routes/
    └── Console/
```

---

# 33. Module Boundary Rules

Modules must not directly access another module's internal implementation.

Bad:

```text
Sales Controller
    ↓
Inventory Model
```

Good:

```text
Sales Service
    ↓
Inventory Application Contract
    ↓
Inventory Service
```

or:

```text
Sales Service
    ↓
StockReserved Event
    ↓
Inventory Listener
```

Avoid uncontrolled cross-module database access.

---

# 34. Tenancy + Module Boundary

Tenant isolation and module isolation are separate concerns.

```text
Tenant Boundary
    ↓
Module Boundary
    ↓
Application Boundary
    ↓
Repository Boundary
```

A module must not bypass:

```text
Tenant Context
Module Application Contract
Repository Boundary
```

---

# 35. Cache Isolation

Tenant cache must never leak across tenants.

Conceptually:

```text
Tenant Context
   ↓
Tenant-aware Cache
   ↓
Tenant-specific Namespace
```

Never allow:

```text
Tenant A Cache
   ↓
Tenant B Response
```

Use the tenancy package's supported cache bootstrapping/configuration rather than manually adding tenant prefixes throughout business code.

---

# 36. Filesystem Isolation

Tenant assets should be isolated.

Example:

```text
tenant/{tenant-id}/logos/
tenant/{tenant-id}/documents/
tenant/{tenant-id}/exports/
tenant/{tenant-id}/attachments/
```

Never build storage paths from unsanitized client-provided tenant IDs.

---

# 37. Financial Integrity

Mandatory rules:

- Money uses exact decimal/numeric types.
- No floating-point monetary calculations.
- Every financial mutation has a source transaction.
- Posted accounting transactions are not silently overwritten.
- Corrections use explicit reversal/adjustment workflows.
- Customer/vendor ledger movements are traceable.
- Inventory movements are traceable.
- Accounting entries are auditable.
- Multi-step financial operations use transactions.
- Closed accounting periods cannot be modified without controlled procedures.

---

# 38. Inventory Integrity

Every stock mutation must have a source:

```text
Purchase
Sale
Sale Return
Purchase Return
Transfer
Adjustment
Opening Balance
Damage
Wastage
```

Recommended:

```text
Business Transaction
      ↓
Inventory Service / Action
      ↓
Stock Movement
      ↓
Inventory Balance
```

Do not update stock from arbitrary Controllers or Observers.

---

# 39. Security Baseline

Mandatory:

```text
Authentication
Authorization
RBAC
Permissions
Tenant Isolation
Input Validation
Rate Limiting
Session Security
API Authentication
Audit Logging
Secure Headers
Mass Assignment Protection
SQL Injection Protection
Sensitive Data Protection
```

Never trust client-provided:

```text
tenant_id
user_id
role
permission
stock_available
accounting_state
approval_state
```

Critical state must be verified server-side.

---

# 40. Tenant Isolation Tests

Minimum required:

```text
[ ] Tenant A can read Tenant A data
[ ] Tenant A cannot read Tenant B data
[ ] Tenant A cannot update Tenant B data
[ ] Tenant A cannot delete Tenant B data
[ ] Tenant A cannot access Tenant B files
[ ] Tenant A cannot access Tenant B cache
[ ] Tenant A job executes in Tenant A context
[ ] Central job remains central
[ ] Tenant route cannot access central-only endpoint
[ ] Central route cannot execute tenant workflow
[ ] Tenant migrations run correctly
[ ] Tenant provisioning creates correct schema
```

Cross-tenant access is a critical security defect.

---

# 41. Idempotency

Idempotency is mandatory where duplicate execution can create financial or inventory problems.

Especially:

```text
Payment
Webhook
Invoice
Stock Movement
Accounting Posting
External API Sync
```

Pattern:

```text
Idempotency Key
   ↓
Check Existing Operation
   ↓
Already Processed?
 ├── Yes → Existing Result
 └── No  → Execute Transaction
```

---

# 42. Audit Logging

Audit should capture where appropriate:

```text
Tenant
User
Module
Action
Entity
Entity ID
Timestamp
Request ID
Before State
After State
IP / Request Context
```

Examples:

```text
Sale approved
Payment received
Invoice cancelled
Stock adjusted
Journal posted
Role changed
Permission changed
Tenant configuration changed
```

---

# 43. Error Handling

Business exceptions:

```text
InsufficientStockException
UnauthorizedActionException
InvalidSaleStateException
PaymentMismatchException
TenantAccessException
AccountingPeriodClosedException
TenantNotReadyException
```

Never expose raw SQL/database exceptions to API consumers.

Use:

```text
Internal Log
     +
Standardized API Error
```

---

# 44. Performance

Repository/data-access layer should handle:

- Efficient filtering
- Pagination
- Eager loading
- Query optimization
- Index-aware queries
- Aggregation

Avoid:

```text
N+1 queries
Unbounded pagination
Full-table loading
Repeated expensive queries
Large synchronous reports
```

Heavy reports should use queues.

---

# 45. Reporting

Large ERP reports should not block normal HTTP requests.

```text
Request
 ↓
Create Report Job
 ↓
Queue
 ↓
Generate Report
 ↓
Tenant-isolated Storage
 ↓
Download
```

Reporting queries must respect tenant context.

---

# 46. Observability

Production observability:

```text
Application Logs
Security Logs
Audit Logs
Business Activity Logs
Queue Logs
Integration Logs
Database Monitoring
Performance Monitoring
```

Where practical, logs should include:

```text
tenant_id
user_id
request_id
module
action
```

---

# 47. Deployment

Production deployment should distinguish:

```text
Application Deployment
Central Migrations
Tenant Migrations
Queue Worker Restart
Cache Management
Tenant Provisioning
Health Checks
```

Conceptual:

```text
Deploy Code
   ↓
Central Migrations
   ↓
Tenant Migrations
   ↓
Cache Management
   ↓
Restart Queue Workers
   ↓
Health Check
   ↓
Monitoring
```

Tenant migrations must be designed for large tenant counts.

---

# 48. Backup and Disaster Recovery

For multi-database tenancy:

```text
Central DB Backup
+
Tenant DB Backups
```

Required:

- Automated backups
- Encryption
- Retention policy
- Off-site copies
- Restore testing
- Disaster recovery documentation
- Per-tenant restore strategy where required

A backup is not fully trusted until restore has been tested.

---

# 49. Testing Strategy

Each module should include:

```text
Unit Tests
Feature Tests
Integration Tests
Repository Tests
Service Tests
API Tests
Authorization Tests
Transaction Tests
Tenant Isolation Tests
Queue Tests
Event Tests
```

Critical ERP workflows:

```text
Sale
Purchase
Payment
Refund
Return
Stock Adjustment
Stock Transfer
Ledger
Accounting Posting
Tenant Isolation
Permission
Tenant Queue Context
```

---

# 50. Code Quality

Production code must follow:

- PSR standards
- Laravel conventions
- Strong typing where practical
- Single Responsibility Principle
- Dependency Inversion
- Explicit interfaces
- Consistent naming
- Automated tests
- Static analysis
- Formatting/linting
- Clear module boundaries

Avoid:

```text
God Controller
God Service
God Repository
Massive Model
Hidden Observer Workflow
Duplicated Business Logic
Cross-Module DB Coupling
Direct DB from Controller
Direct Model from Service
```

---

# 51. Definition of Done

```text
[ ] Module identified
[ ] Central/Tenant ownership identified
[ ] Migration created
[ ] PostgreSQL constraints reviewed
[ ] Indexes reviewed
[ ] Model created
[ ] Relationships defined
[ ] Route created
[ ] Tenancy context verified
[ ] Authentication applied
[ ] Permission defined
[ ] Policy/authorization implemented
[ ] Form Request created
[ ] Validation completed
[ ] DTO created
[ ] Service Interface created
[ ] Service implemented
[ ] Repository Interface created
[ ] Repository implemented
[ ] Repository tenancy boundary reviewed
[ ] Transaction boundary reviewed
[ ] Events defined where required
[ ] Listeners defined where required
[ ] Queue Jobs defined where required
[ ] Tenant context verified for Jobs
[ ] Observers reviewed
[ ] API Resource created
[ ] Standard response implemented
[ ] Error handling implemented
[ ] Audit requirements reviewed
[ ] Tenant isolation verified
[ ] Unit tests written
[ ] Feature/API tests written
[ ] Authorization tests written
[ ] Cross-tenant tests written
[ ] Queue context tests written
[ ] Performance reviewed
[ ] Security reviewed
[ ] Observability reviewed
[ ] Documentation updated
```

---

# 52. Non-Negotiable Rules

1. **`stancl/tenancy` is part of the architecture, not an optional add-on.**
2. **Every table is explicitly Central or Tenant-owned.**
3. **Tenant context exists before tenant business data is accessed.**
4. **Controller never queries Model/DB directly.**
5. **Service never directly queries Model/DB.**
6. **Repository is the application data-access boundary.**
7. **Repository contains data-access logic only.**
8. **Business logic belongs in Service/Action/Domain layers.**
9. **DTO separates transport data from application logic.**
10. **Form Request handles HTTP validation and authorization boundaries.**
11. **Transactions protect multi-step ERP operations.**
12. **Tenant jobs execute in the correct tenant context.**
13. **Central jobs remain in central context.**
14. **Observers do not hide critical business workflows.**
15. **Events make cross-module side effects explicit.**
16. **API Resources define the response contract.**
17. **Cross-tenant access is a critical security defect.**
18. **Financial and inventory mutations are auditable.**
19. **Tenant cache and filesystem data are isolated.**
20. **Modules cannot bypass another module's application boundary.**
21. **Major features require automated tests.**
22. **Every feature requires tenant-isolation testing.**
23. **Architecture remains suitable for future microservice extraction.**

---

# 53. Future Microservice Readiness

Current:

```text
Modular Monolith
│
├── Identity
├── Sales
├── POS
├── Inventory
├── Procurement
├── Accounting
├── CRM
└── Reporting
```

Future:

```text
Identity Service
      │
      ├── Sales Service
      ├── POS Service
      ├── Inventory Service
      ├── Procurement Service
      ├── Accounting Service
      └── Reporting Service
```

To preserve extraction readiness:

- Keep module-owned data boundaries clear.
- Avoid direct cross-module database queries.
- Communicate through application contracts.
- Use events for loose coupling.
- Keep DTOs/contracts explicit.
- Keep central and tenant responsibilities separate.
- Avoid shared mutable business logic.
- Keep repository interfaces module-local.
- Keep integration boundaries explicit.

> **Final objective:** Build the ERP as a production-grade Modular Monolith today, with strict tenant and module boundaries, so individual modules can later be extracted into microservices without rewriting the core business logic.

---

# 54. Official References

- Tenancy for Laravel v4: https://v4.tenancyforlaravel.com/
- Getting Started: https://v4.tenancyforlaravel.com/getting-started/
- Multi-tenancy: https://v4.tenancyforlaravel.com/what-is-multitenancy/
- Tenants: https://v4.tenancyforlaravel.com/tenants/
- Database Tenancy: https://v4.tenancyforlaravel.com/bootstrappers/database/
- Migrations: https://v4.tenancyforlaravel.com/migrations/
- Queue Tenancy: https://v4.tenancyforlaravel.com/bootstrappers/queue/
- Tenant Initialization: https://v4.tenancyforlaravel.com/initializing-tenancy/


# 8A. Middleware Architecture & Implementation Standard

Middleware is the **HTTP request gatekeeper layer** of the ERP. It executes before the Controller and is responsible for request-level context, security, authentication, authorization boundaries, tenant initialization, rate limiting, and other cross-cutting concerns.

Middleware must remain lightweight and must not contain ERP business workflows.

## 8A.1 Standard Request Pipeline

The production request lifecycle should follow this conceptual order:

```text
Client Request
      ↓
Route Matching
      ↓
Request / Correlation ID
      ↓
Tenant Identification
      ↓
Tenant Initialization
      ↓
Authentication
      ↓
Account / Tenant Status
      ↓
Role / Permission Boundary
      ↓
Rate Limiting
      ↓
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
PostgreSQL
```

The exact Laravel middleware order must be implemented according to the application's Laravel 12 configuration and the installed `stancl/tenancy` version. The architectural rule is that **tenant context must exist before tenant business data is accessed**.

---

## 8A.2 Middleware Responsibilities

Middleware may handle:

```text
✓ Tenant resolution
✓ Tenant initialization
✓ Authentication
✓ Session/API authentication
✓ Account status checks
✓ Tenant status checks
✓ Permission boundary checks
✓ Rate limiting
✓ Request ID / correlation ID
✓ Security-related request checks
✓ API request context
✓ Central vs tenant route protection
✓ Cross-cutting request concerns
```

Middleware must NOT handle:

```text
✗ ERP business logic
✗ Sale calculation
✗ Purchase calculation
✗ Stock calculation
✗ Accounting calculation
✗ Invoice generation workflow
✗ Refund workflow
✗ Payment processing
✗ Complex database queries
✗ Repository operations
✗ Business transactions
✗ Event-driven business workflows
```

---

## 8A.3 Middleware vs Other Layers

### Middleware

Answers:

> "May this request enter the application workflow, and what request context must be established first?"

### Form Request

Answers:

> "Is the submitted HTTP input valid and is the user authorized for this operation?"

### Service / Action

Answers:

> "What business operation should happen?"

### Repository

Answers:

> "How do we read/write the required data?"

Therefore:

```text
Middleware
   ↓
Request Context / Access Gate
   ↓
Form Request
   ↓
Application Business Logic
   ↓
Data Access
```

---

## 8A.4 Global Middleware

Global middleware applies broadly across the application.

Suitable examples:

```text
Request ID
Security Headers
Request Logging
Input Normalization
Maintenance / Availability Checks
```

Global middleware must be used carefully because it executes for a large portion of requests.

Do not place tenant-only or ERP-module-specific logic into global middleware unless there is a clear architectural reason.

---

## 8A.5 Route Middleware

Route middleware is appropriate for specific route groups.

Examples:

```text
auth
tenant
verified
permission
rate-limit
central
tenant-api
```

Conceptually:

```text
Route
 ↓
Middleware Group
 ↓
Controller
```

Tenant ERP APIs should have an explicit tenant middleware group.

---

## 8A.6 Central vs Tenant Middleware

The ERP must distinguish between central/platform requests and tenant requests.

### Central

```text
Central Domain
   ↓
Central Middleware
   ↓
Central Controller
   ↓
Central Service
   ↓
Central Repository
   ↓
Central PostgreSQL
```

### Tenant

```text
Tenant Domain
   ↓
Tenant Middleware
   ↓
Tenant Context
   ↓
Authentication
   ↓
Permission
   ↓
Tenant Controller
   ↓
Tenant Service
   ↓
Tenant Repository
   ↓
Tenant PostgreSQL
```

A tenant request must not accidentally execute a central-only workflow.

A central request must not accidentally execute tenant business logic.

---

## 8A.7 `stancl/tenancy` Middleware

`stancl/tenancy` should be responsible for tenant identification and initialization according to the configured tenancy strategy.

Conceptual flow:

```text
Tenant Domain
      ↓
Tenant Resolver
      ↓
Tenant Found?
   ├── NO  → Reject Request
   └── YES
         ↓
Initialize Tenant
         ↓
Tenant Database Context
         ↓
Continue Middleware Pipeline
```

Do not manually perform:

```text
DB::connection("tenant")
```

inside every Controller or Service simply to switch tenants.

The tenancy package should establish the tenant context centrally.

---

## 8A.8 Tenant Not Found / Invalid Tenant

If tenant resolution fails:

```text
Tenant Not Found
      ↓
Stop Request
      ↓
Standard Error Response
```

Never:

```text
Tenant Not Found
      ↓
Fallback to Central DB
```

A tenant request must never silently fall back to a central or another tenant database.

Recommended API error:

```json
{
  "success": false,
  "message": "Tenant could not be resolved.",
  "code": "TENANT_NOT_FOUND"
}
```

---

## 8A.9 Tenant Status Middleware

After tenant resolution, the application may verify tenant status.

Possible states:

```text
active
trial
suspended
expired
pending
provisioning
disabled
```

Example:

```text
Tenant Resolved
      ↓
Tenant Status
      ↓
active?
 ├── YES → Continue
 └── NO  → Controlled Response
```

Do not allow suspended or provisioning tenants to execute normal ERP mutations.

Some carefully defined routes, such as billing or account recovery, may remain available according to product requirements.

---

## 8A.10 Authentication Middleware

Authentication answers:

> "Who is making this request?"

It must execute before protected ERP operations.

Conceptual:

```text
Request
 ↓
Authentication
 ↓
Authenticated User
 ↓
Tenant Membership
 ↓
Authorization
```

Authentication must not be confused with authorization.

```text
Authentication = Who are you?
Authorization  = What may you do?
```

---

## 8A.11 Tenant Membership Validation

Authentication alone is insufficient in a multi-tenant ERP.

After authentication:

```text
Authenticated User
      ↓
Current Tenant
      ↓
User belongs to Tenant?
   ├── YES → Continue
   └── NO  → Reject
```

Never trust a client-supplied tenant ID to establish membership.

The server-side tenant context must be authoritative.

---

## 8A.12 Role / Permission Middleware

Permission middleware should provide a coarse-grained access boundary.

Example:

```text
permission:sale.create
permission:sale.approve
permission:sale.refund
permission:inventory.adjust
permission:accounting.journal.post
```

Flow:

```text
Tenant
 ↓
Authenticated User
 ↓
Permission
 ↓
Controller
```

Permission middleware should answer whether the user may enter the operation.

Detailed resource ownership or state rules should be handled by Policies / authorization services.

---

## 8A.13 Middleware vs Policy

Use middleware for broad route-level permission:

```text
Can user access the Sale Approval endpoint?
```

Use Policy for resource-level authorization:

```text
Can this user approve this specific Sale?
```

Example:

```text
Route Middleware
    ↓
permission:sale.approve
    ↓
Controller
    ↓
Policy
    ↓
Specific Sale
```

Do not put complex resource authorization logic into generic middleware.

---

## 8A.14 Rate Limiting

Rate limiting protects public and authenticated endpoints.

Apply stronger controls to:

```text
Login
Password Reset
OTP
Public API
Webhook
Search
Export
Report Generation
Authentication APIs
```

Example conceptual tiers:

```text
Public API
Authenticated API
Sensitive Authentication
Heavy Report
Webhook
```

Rate limiting must not be used as a substitute for authorization.

---

## 8A.15 Request ID / Correlation ID

Every important request should have a unique request/correlation identifier.

Example:

```text
X-Request-ID
```

Flow:

```text
Request
 ↓
Generate / Validate Request ID
 ↓
Attach to Request Context
 ↓
Controller
 ↓
Service
 ↓
Logs
 ↓
Jobs / Events where applicable
```

This allows a single ERP transaction to be traced across:

```text
HTTP
Service
Database
Event
Queue
Worker
External API
```

---

## 8A.16 Security Middleware

Security middleware may enforce cross-cutting controls such as:

```text
Security Headers
Trusted Proxy Configuration
Request Size Limits
Content-Type Restrictions
Suspicious Request Checks
API Security Controls
```

Security controls must be compatible with Laravel and the deployment architecture.

Never rely on middleware alone for:

```text
SQL Injection Protection
Mass Assignment Protection
Tenant Isolation
Accounting Integrity
```

Those require additional layers.

---

## 8A.17 Middleware and Database Access

Middleware should generally avoid database access.

Preferred:

```text
Middleware
   ↓
Context / Identity / Access Gate
   ↓
Controller
```

If a middleware genuinely requires persistence, the query must be:

- Minimal
- Purpose-specific
- Indexed
- Tenant-safe
- Read-only where possible

Never turn middleware into a hidden repository layer.

Forbidden:

```text
Middleware
   ↓
Complex Queries
   ↓
Business Logic
   ↓
Multiple DB Writes
```

---

## 8A.18 Middleware and Transactions

Middleware must not own ERP business transactions.

Wrong:

```text
Middleware
 ↓
BEGIN
 ↓
Business Database Writes
 ↓
COMMIT
```

Correct:

```text
Middleware
 ↓
Authorize / Establish Context
 ↓
Controller
 ↓
Service
 ↓
Transaction
```

---

## 8A.19 Middleware and Queues

Middleware applies to HTTP request pipelines; queued jobs have a different execution lifecycle.

Tenant context for queued jobs must be handled using the tenancy package's supported queue tenancy mechanism.

Do not assume an HTTP middleware automatically runs for a queued job.

```text
HTTP Middleware
      ≠
Queue Middleware
```

Tenant jobs must explicitly preserve/restore tenant context through the configured tenancy queue integration.

---

## 8A.20 Middleware and CLI / Artisan

HTTP middleware does not automatically protect Artisan commands.

Tenant-aware commands must explicitly establish tenant context when operating on tenant data.

Conceptual:

```text
Artisan Command
   ↓
Resolve Tenant
   ↓
Initialize Tenant
   ↓
Execute Service
   ↓
End Tenant Context
```

Central commands must remain central.

---

## 8A.21 Middleware Naming Standard

Use clear names based on responsibility.

Recommended:

```text
InitializeTenant
EnsureTenantActive
EnsureUserBelongsToTenant
EnsureCentralRequest
EnsureTenantRequest
EnsurePermission
EnsureAccountActive
AddRequestId
SecurityHeaders
```

Avoid vague names:

```text
CheckSomething
ProcessRequest
HandleData
CommonMiddleware
```

A middleware name should communicate exactly what gate/context it owns.

---

## 8A.22 Middleware Directory Standard

For a modular ERP, middleware should be organized by responsibility.

Example:

```text
app/
├── Http/
│   └── Middleware/
│       ├── AddRequestId.php
│       ├── SecurityHeaders.php
│       └── EnsureAccountActive.php
│
└── Modules/
    ├── Identity/
    │   └── Infrastructure/
    │       └── Middleware/
    │
    ├── Sales/
    │   └── Presentation/
    │       └── Http/
    │           └── Middleware/
    │
    └── ...
```

Shared cross-cutting middleware belongs in the shared application layer.

Module-specific middleware should remain inside its module.

---

## 8A.23 Middleware Dependency Rules

Middleware may depend on:

```text
Configuration
Authentication Context
Tenant Context
Authorization Services
Small read-only application contracts where justified
```

Middleware must not depend on:

```text
Controller
View
Large Business Service
Repository for complex workflows
Another module's internal Model
ERP transaction workflow
```

Preferred dependency direction:

```text
Middleware
   ↓
Context / Authorization Boundary
   ↓
Controller
   ↓
Application Layer
```

---

## 8A.24 Middleware Response Rules

When middleware rejects a request, it must return a consistent response.

API example:

```json
{
  "success": false,
  "message": "You do not have permission to perform this action.",
  "code": "FORBIDDEN"
}
```

Possible status codes:

```text
401 → Unauthenticated
403 → Forbidden
404 → Tenant / Resource Not Found
409 → Business State Conflict
422 → Validation Error
429 → Rate Limited
503 → Tenant / Service Temporarily Unavailable
```

Do not expose internal exception details.

---

## 8A.25 Middleware Performance Rules

Middleware executes frequently, so it must remain efficient.

Rules:

```text
✓ Keep middleware small
✓ Avoid unnecessary DB queries
✓ Avoid external API calls
✓ Avoid heavy computation
✓ Avoid file operations
✓ Cache stable authorization metadata where appropriate
✓ Use indexed lookups if persistence is unavoidable
```

Never perform:

```text
Large Report Query
Inventory Recalculation
Accounting Calculation
External API Synchronization
PDF Generation
Excel Export
```

inside middleware.

---

## 8A.26 Middleware Testing

Every important middleware must have automated tests.

Minimum tests:

```text
[ ] Tenant resolves correctly
[ ] Invalid tenant is rejected
[ ] Tenant context is initialized
[ ] Tenant context is not leaked
[ ] Suspended tenant is rejected
[ ] Unauthenticated user is rejected
[ ] User outside tenant is rejected
[ ] Missing permission is rejected
[ ] Correct permission is accepted
[ ] Central route rejects tenant context
[ ] Tenant route rejects central-only context
[ ] Rate limit works
[ ] Request ID exists
[ ] Security middleware works
[ ] Error response contract is correct
```

---

## 8A.27 Middleware Security Tests

Critical security scenarios:

```text
[ ] Tenant A cannot force Tenant B using request parameters
[ ] Tenant A cannot access Tenant B through URL manipulation
[ ] Tenant A cannot access Tenant B through headers
[ ] Tenant A cannot switch tenant by changing a cookie
[ ] Tenant A cannot bypass permission middleware
[ ] Suspended tenant cannot execute normal ERP mutations
[ ] Unauthenticated requests cannot access protected APIs
[ ] Central endpoints cannot be reached through tenant domains
[ ] Tenant endpoints cannot fall back to central DB
```

---

## 8A.28 Final Middleware Rule

The ERP middleware layer must follow this principle:

> **Middleware establishes context and controls access; it does not execute ERP business operations.**

Final separation:

```text
Middleware
    ↓
"Can this request proceed, and under what context?"

Form Request
    ↓
"Is the input valid?"

DTO
    ↓
"What structured data enters the application?"

Service / Action
    ↓
"What business operation should happen?"

Repository
    ↓
"How is data persisted or retrieved?"

PostgreSQL
    ↓
"How is data integrity enforced?"
```

This separation is mandatory for the Modular Monolith and is especially important because the ERP uses `stancl/tenancy`.



# 8B. Routes, Controllers & Laravel Frontend/View Architecture

## 8B.1 Frontend Architecture Decision

This ERP uses Laravel as the backend and frontend application platform.

The frontend architecture must be explicitly selected and kept consistent.

Recommended production options:

```text
Option A
Laravel + Blade

Option B
Laravel + Livewire + Blade

Option C
Laravel + Inertia + Vue/React
```

For a large ERP with highly interactive dashboards, tables, POS screens, filters, and real-time UI behavior, **Laravel + Inertia + Vue/React** or **Laravel + Livewire** should be selected deliberately rather than mixing frontend paradigms without a clear boundary.

The architecture document must treat the selected frontend technology as a presentation implementation detail. The business/application layers must remain independent from Blade, Livewire, Inertia, Vue, or React.

---

# 8B.2 Complete Web Request Flow

For Laravel-rendered ERP pages:

```text
Browser
   ↓
Route
   ↓
Middleware
   ├── Tenant Context
   ├── Authentication
   ├── Account Status
   ├── Permission
   └── Security
   ↓
Controller
   ↓
Form Request
   ↓
DTO
   ↓
Service Interface
   ↓
Service / Action
   ↓
Repository Interface
   ↓
Repository
   ↓
PostgreSQL
   ↓
DTO / Result
   ↓
ViewModel / Resource
   ↓
Blade / Livewire / Inertia
   ↓
Component / Page
   ↓
Browser
```

The Controller must not bypass the application layer.

---

# 8B.3 Route Architecture

Routes are the HTTP entry-point definitions of the application.

Routes must define:

- HTTP method
- URI
- Controller/action
- Middleware
- Route name
- Route parameters
- API version where applicable

Routes must NOT contain business logic.

Bad:

```php
Route::post('/sales', function () {
    // Create sale
    // Update stock
    // Create payment
});
```

Good:

```text
Route
   ↓
Middleware
   ↓
Controller
   ↓
Service
```

---

# 8B.4 Route File Structure

Recommended:

```text
routes/
├── web.php
├── api.php
├── tenant.php
└── central.php
```

Conceptually:

```text
web.php
   ↓
Browser-facing shared routes

tenant.php
   ↓
Tenant ERP routes

central.php
   ↓
Platform / Super Admin routes

api.php
   ↓
API endpoints
```

For a large Modular Monolith, module-specific route files may be loaded through module service providers.

Example:

```text
Sales/
└── Presentation/
    └── Http/
        └── Routes/
            ├── web.php
            └── api.php
```

---

# 8B.5 Central vs Tenant Routes

This is mandatory because the project uses `stancl/tenancy`.

## Central routes

```text
Central Domain
    ↓
Central Middleware
    ↓
Central Controller
    ↓
Central Service
    ↓
Central Repository
    ↓
Central Database
```

Examples:

```text
/platform/login
/platform/tenants
/platform/plans
/platform/subscriptions
/platform/settings
```

## Tenant routes

```text
Tenant Domain
    ↓
Tenant Middleware
    ↓
Authentication
    ↓
Permission
    ↓
Tenant Controller
    ↓
Tenant Service
    ↓
Tenant Repository
    ↓
Tenant Database
```

Examples:

```text
/dashboard
/sales
/pos
/inventory
/purchases
/accounting
/reports
```

A tenant route must never silently fall back to the central database.

---

# 8B.6 Route Naming Standard

Use predictable route names.

Examples:

```text
sales.index
sales.create
sales.store
sales.show
sales.edit
sales.update
sales.destroy

sales.approve
sales.cancel
sales.return
```

For tenant routes:

```text
tenant.sales.index
tenant.sales.create
tenant.sales.store
```

For central/platform routes:

```text
central.tenants.index
central.tenants.create
central.tenants.store
```

Names should remain stable because views, redirects, authorization, tests, and frontend components may depend on them.

---

# 8B.7 RESTful Route Standard

Use REST conventions for CRUD operations.

```text
GET     /sales
GET     /sales/create
POST    /sales
GET     /sales/{sale}
GET     /sales/{sale}/edit
PUT     /sales/{sale}
PATCH   /sales/{sale}
DELETE  /sales/{sale}
```

Business actions should be explicit when they represent state transitions.

Examples:

```text
POST /sales/{sale}/approve
POST /sales/{sale}/cancel
POST /sales/{sale}/return
```

Do not overload:

```text
PUT /sales/{sale}
```

with unrelated hidden business workflows.

---

# 8B.8 Route Model Binding

Use Laravel route model binding where appropriate.

Example:

```text
/sales/{sale}
```

The bound model must still respect tenant boundaries.

Critical rule:

> Route Model Binding must never become a mechanism for cross-tenant data access.

For tenant routes:

```text
Tenant Context
   ↓
Route Model Binding
   ↓
Tenant-scoped Model
```

Never allow:

```text
Tenant A
   ↓
/sales/{tenant-B-sale-id}
   ↓
Tenant B Sale
```

The request must fail.

Where implicit binding could make ownership unclear, use explicit tenant-scoped queries or scoped bindings.

---

# 8B.9 Route Constraints

Use route constraints for identifiers and structured parameters where useful.

Examples:

```text
UUID
ULID
Numeric ID
Date
Slug
```

This improves:

- Routing correctness
- Security
- Debugging
- Performance
- Input predictability

Do not use route constraints as a replacement for authorization.

---

# 8B.10 Route Middleware Assignment

Routes should receive only the middleware they require.

Example conceptual tenant group:

```text
tenant
auth
verified
tenant.active
permission
throttle
```

Flow:

```text
Route
 ↓
Tenant Context
 ↓
Authentication
 ↓
Tenant Status
 ↓
Permission
 ↓
Controller
```

Do not attach excessive middleware globally when route-level protection is more appropriate.

---

# 8B.11 Controller Architecture

Controllers are HTTP orchestration classes.

Recommended responsibilities:

```text
✓ Receive HTTP request
✓ Use Form Request
✓ Construct DTO
✓ Call Service / Action
✓ Prepare ViewModel / Resource
✓ Return View / Inertia / JSON
✓ Redirect when appropriate
```

Controllers must NOT:

```text
✗ Query Eloquent directly
✗ Query DB directly
✗ Execute business rules
✗ Calculate inventory
✗ Calculate accounting
✗ Process payments
✗ Process refunds
✗ Manage complex transactions
✗ Dispatch hidden workflows
```

---

# 8B.12 Thin Controller Standard

Good:

```text
public function store(CreateSaleRequest $request)
{
    $dto = CreateSaleDTO::fromRequest($request);

    $sale = $this->saleService->create($dto);

    return redirect()
        ->route('sales.show', $sale);
}
```

The actual implementation may use a Service Interface and a ViewModel/Resource according to the selected frontend architecture.

The controller should remain an orchestration layer rather than a business layer.

---

# 8B.13 Controller Action Naming

Use predictable REST actions:

```text
index()
create()
store()
show()
edit()
update()
destroy()
```

Business operations:

```text
approve()
cancel()
return()
refund()
post()
reverse()
```

Each action should have one clear responsibility.

Avoid:

```text
processEverything()
handleSale()
doAction()
```

---

# 8B.14 Controller Dependency Injection

Controllers should receive dependencies through constructor/method injection.

Preferred:

```text
Controller
   ↓
ServiceInterface
```

Not:

```text
Controller
   ↓
new Service()
```

Dependency injection keeps implementations replaceable and testable.

---

# 8B.15 Form Request Boundary

Controller flow:

```text
Request
   ↓
FormRequest
   ↓
DTO
   ↓
Service
```

Form Request handles:

```text
Validation
Authorization Boundary
Input Preparation
```

Form Request does not:

```text
Create Sale
Update Stock
Create Ledger
Post Accounting
Send Notification
```

---

# 8B.16 DTO Boundary

Never pass raw HTTP Request objects into Services.

Bad:

```text
Controller
   ↓
Service($request)
```

Good:

```text
Controller
   ↓
FormRequest
   ↓
DTO
   ↓
Service($dto)
```

This keeps the application layer independent of HTTP.

---

# 8B.17 View Architecture

The View layer is responsible only for presentation.

View responsibilities:

```text
✓ Display data
✓ Display validation errors
✓ Display permissions-aware UI state
✓ Render forms
✓ Render tables
✓ Render dashboards
✓ Render navigation
✓ Trigger frontend actions
```

Views must NOT:

```text
✗ Query database
✗ Call repositories
✗ Execute business logic
✗ Perform accounting calculations
✗ Perform inventory calculations
✗ Modify database
```

---

# 8B.18 Blade Standard

If Blade is used:

```text
resources/
└── views/
    ├── layouts/
    ├── components/
    ├── partials/
    └── modules/
```

For a modular architecture, module-owned views are preferred:

```text
Sales/
└── Presentation/
    └── Views/
        ├── sales/
        ├── invoices/
        └── returns/
```

Avoid one massive shared views directory for all ERP modules.

---

# 8B.19 Blade View Rules

Blade should receive prepared data.

Good:

```text
Controller
   ↓
Service
   ↓
ViewModel
   ↓
Blade
```

Bad:

```text
Blade
   ↓
Model Query
   ↓
Database
```

Blade should not contain large conditional business rules.

Small presentation conditions are acceptable:

```text
@if($sale->isPaid())
```

but complex business decisions belong to application/domain logic.

---

# 8B.20 ViewModel / Presentation DTO

For complex ERP pages, use a ViewModel or presentation DTO.

Example:

```text
SaleCreateViewModel
 ├── customerOptions
 ├── products
 ├── warehouses
 ├── taxRates
 ├── paymentMethods
 └── permissions
```

Flow:

```text
Service / Query
      ↓
ViewModel
      ↓
Blade / Inertia / Livewire
```

This prevents controllers from passing large uncontrolled data structures into views.

---

# 8B.21 Inertia Architecture

If Inertia is selected:

```text
Laravel Route
   ↓
Middleware
   ↓
Controller
   ↓
Service / Query
   ↓
ViewModel / Resource
   ↓
Inertia::render()
   ↓
Vue / React Page
```

Example conceptual structure:

```text
resources/js/
├── Pages/
├── Components/
├── Layouts/
├── Forms/
├── Tables/
└── Composables/
```

The frontend must not contain core ERP business rules that need to be trusted by the server.

The browser is untrusted.

---

# 8B.22 Livewire Architecture

If Livewire is selected:

```text
Route
 ↓
Middleware
 ↓
Controller / Livewire Component
 ↓
Service
 ↓
Repository
 ↓
Database
```

Livewire components should not become business-logic containers.

Recommended:

```text
Livewire Component
   ↓
DTO
   ↓
Service / Action
   ↓
Repository
```

Avoid:

```text
Livewire Component
   ↓
Complex Eloquent Queries
   ↓
Business Workflow
```

---

# 8B.23 Vue / React Frontend Rules

If Inertia + Vue/React is selected:

```text
resources/js/
├── Pages/
├── Components/
├── Layouts/
├── Forms/
├── Tables/
├── Charts/
├── Composables/
├── Services/
└── Types/
```

Frontend responsibilities:

```text
UI State
Form State
Client-side Interaction
Presentation
Navigation
Optimistic UI where safe
```

Server responsibilities:

```text
Authorization
Validation
Business Logic
Financial Calculation
Inventory Calculation
Accounting
Tenant Isolation
```

Never trust client-side validation for security or business integrity.

---

# 8B.24 ERP UI Layer Structure

Recommended module UI structure:

```text
Sales/
└── Presentation/
    ├── Http/
    │   ├── Controllers/
    │   ├── Requests/
    │   └── Resources/
    │
    └── Views/
        ├── pages/
        ├── components/
        ├── forms/
        ├── tables/
        └── partials/
```

For Inertia:

```text
Sales/
└── Presentation/
    └── Frontend/
        ├── Pages/
        ├── Components/
        ├── Forms/
        └── Types/
```

---

# 8B.25 Dashboard Architecture

ERP dashboards should not load large datasets directly from Controllers.

Recommended:

```text
Dashboard Route
   ↓
Middleware
   ↓
Dashboard Controller
   ↓
Dashboard Query / Service
   ↓
Read Model / Query Repository
   ↓
Aggregated Result
   ↓
ViewModel
   ↓
Dashboard UI
```

Heavy analytics should use:

```text
Queue
Read Models
Aggregations
Caching
```

---

# 8B.26 List / Table Pages

ERP tables should use server-side querying for large datasets.

Recommended:

```text
Filter
 ↓
Request Validation
 ↓
Query DTO
 ↓
Query Service
 ↓
Repository / Query Repository
 ↓
Pagination
 ↓
Resource / ViewModel
 ↓
UI Table
```

Avoid loading thousands of records into the browser.

---

# 8B.27 Forms

All important ERP forms must follow:

```text
UI Form
   ↓
HTTP Request
   ↓
Form Request
   ↓
DTO
   ↓
Service
   ↓
Transaction
```

Client-side validation is for user experience.

Server-side validation is authoritative.

---

# 8B.28 Error Handling in Views

Validation errors should be displayed through the presentation layer.

Business exceptions should be transformed into user-safe messages.

Never expose:

```text
SQL
Stack Trace
Database Credentials
Internal Class Names
Sensitive Tenant Information
```

---

# 8B.29 Authorization in UI

UI may hide unavailable actions:

```text
Edit
Delete
Approve
Refund
Post
```

but UI visibility is NOT authorization.

Correct:

```text
UI hides button
+
Backend Middleware / Policy rejects unauthorized request
```

Never rely on:

```text
v-if="canApprove"
```

or:

```text
@if($canApprove)
```

as the only security control.

---

# 8B.30 Tenant-Aware UI

Tenant UI must be initialized from server-side tenant context.

UI may display:

```text
Tenant Name
Tenant Logo
Currency
Timezone
Locale
Fiscal Settings
Branding
```

But the browser must not be trusted to select another tenant.

Bad:

```text
POST /sale
tenant_id = another-tenant
```

Good:

```text
Current Tenant Context
   ↓
Server-side Tenant
   ↓
Service
```

---

# 8B.31 Central / Super Admin UI

Central UI must be isolated from tenant UI.

```text
Central Admin
   ↓
Central Routes
   ↓
Central Middleware
   ↓
Central Controllers
   ↓
Central Services
   ↓
Central Database
```

Tenant ERP:

```text
Tenant User
   ↓
Tenant Routes
   ↓
Tenant Middleware
   ↓
Tenant Services
   ↓
Tenant Database
```

Super Admin operations that intentionally inspect tenant data must use an explicit, audited tenant-context operation rather than silently bypassing tenant boundaries.

---

# 8B.32 Route Security Checklist

```text
[ ] Correct route group
[ ] Correct central/tenant context
[ ] Authentication applied
[ ] Tenant status checked
[ ] Permission applied
[ ] Policy applied where needed
[ ] Rate limiting reviewed
[ ] Route parameter constrained
[ ] Route model binding tenant-safe
[ ] No business logic in route
[ ] No direct DB access
```

---

# 8B.33 Controller Security Checklist

```text
[ ] Thin controller
[ ] Form Request used
[ ] DTO used
[ ] Service Interface used
[ ] No direct Model query
[ ] No direct DB query
[ ] No business logic
[ ] No financial calculation
[ ] No inventory calculation
[ ] Authorization boundary verified
[ ] Correct tenant context
```

---

# 8B.34 View Security Checklist

```text
[ ] No database query
[ ] No repository call
[ ] No business workflow
[ ] No trusted authorization assumption
[ ] Sensitive data not exposed
[ ] Tenant data displayed only from current context
[ ] CSRF protection where applicable
[ ] XSS-safe output
[ ] Forms use server-side validation
[ ] Permissions only affect presentation, not security
```

---

# 8B.35 Complete Laravel ERP Architecture

The final architecture becomes:

```text
                        Browser
                           │
                           ▼
                         Route
                           │
                           ▼
                      Middleware
                 ┌─────────┼─────────┐
                 │         │         │
              Tenant      Auth    Permission
                 │         │         │
                 └─────────┼─────────┘
                           ▼
                       Controller
                           │
                           ▼
                     Form Request
                           │
                           ▼
                          DTO
                           │
                           ▼
                  Service Interface
                           │
                           ▼
                    Service / Action
                           │
                    ┌──────┼──────┐
                    │      │      │
               Transaction Event Queue
                    │      │      │
                    ▼      ▼      ▼
                 Repository
                    │
                    ▼
                  Model
                    │
                    ▼
               PostgreSQL
                    │
                    ▼
              Result / DTO
                    │
                    ▼
          ViewModel / Resource
                    │
          ┌─────────┼─────────┐
          ▼         ▼         ▼
       Blade    Livewire   Inertia
                              │
                         Vue / React
                              │
                              ▼
                           Browser
```

---

# 8B.36 Non-Negotiable Route/Controller/View Rules

1. **Routes define endpoints; they do not execute business logic.**
2. **Middleware establishes context and access control.**
3. **Controllers remain thin.**
4. **Form Requests validate and authorize HTTP input.**
5. **DTOs cross the HTTP/application boundary.**
6. **Services/Actions own business workflows.**
7. **Repositories own data access.**
8. **Views never query the database.**
9. **Views never implement financial or inventory business logic.**
10. **Client-side authorization is never a security boundary.**
11. **Tenant context is always server-controlled.**
12. **Central and tenant routes remain explicitly separated.**
13. **Route model binding must respect tenant boundaries.**
14. **Large list/report queries must be server-side and paginated.**
15. **Heavy report/export work belongs in queues.**
16. **The frontend must never be trusted for accounting, inventory, payment, or permission decisions.**
17. **The selected Laravel frontend technology must not leak into Domain/Application business logic.**
18. **The architecture must remain suitable for future API/mobile clients and microservice extraction.**

