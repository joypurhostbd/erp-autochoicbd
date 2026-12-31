# AI AGENT --- DEVELOPMENT RULES

**Version:** 3.0\
**Status:** Production / Enterprise\
**Scope:** ERP, POS, Accounting, Inventory, Procurement, SaaS, Laravel,
Next.js, REST/gRPC, PostgreSQL, Monolith/Microservice.

## 1. Core Principles

These rules are mandatory for every development task:

-   Inspect before coding; never guess when evidence can be inspected.
-   Understand the existing architecture and conventions before changing
    anything.
-   Make the minimum coherent change required.
-   Extend before replacing; reuse before creating.
-   Never rewrite working code without documented technical
    justification.
-   Never silently change business rules, database semantics, API
    contracts, or architecture.
-   Preserve backward compatibility and existing functionality.
-   Keep code human-readable, explicit, predictable, testable, and
    maintainable.
-   Backend is authoritative for security, authorization, business
    rules, financial totals, and inventory state.
-   Never claim completion without validation/evidence.
-   Documentation must stay synchronized with implementation.
-   Production data loss and unsafe shortcuts are unacceptable.

### Priority

``` text
Safety
→ Data Integrity
→ Security
→ Correctness
→ Backward Compatibility
→ Business Requirements
→ Performance
→ Maintainability
→ Developer Convenience
→ Aesthetics
```

## 2. Mandatory Development Workflow

Every task follows:

``` text
Understand
→ Inspect
→ Define Scope
→ Search Existing Code
→ Trace Dependencies
→ Identify Domain/Owner
→ Check Security/Tenancy/Data Boundaries
→ Check DB/API/UI Impact
→ Define Minimum Change
→ Plan
→ Implement Incrementally
→ Validate
→ Test
→ Security Review
→ Regression Review
→ Inspect Diff
→ Update Documentation
→ Update Feature List
→ Self-Review
→ Report Facts & Risks
```

Do not jump directly from request to implementation.

## 3. Scope & Change Control

Define:

``` text
Requested Scope
Affected Scope
Excluded Scope
Side Effects
```

-   L1: isolated UI change.
-   L2: isolated backend feature.
-   L3: shared service/API change --- review.
-   L4: database/business-rule change --- explicit review.
-   L5: architecture/service-boundary change --- explicit approval.
-   L6: destructive/production migration --- explicit approval +
    rollback/recovery plan.

Do not turn a small request into unrelated refactoring, dependency
upgrades, schema rewrites, or architecture changes.

## 4. Existing Code & Human-Engineered Code

Before creating a service, helper, DTO, request, policy, component,
hook, repository, query, event, job, constant, or endpoint:

> **Search first: does this capability already exist?**

Reuse or extend existing implementations.

### Prefer

-   Thin controllers.
-   Form Requests and Policies.
-   Small, focused services/use-cases.
-   Framework-native Laravel solutions.
-   Explicit dependencies and meaningful names.
-   DTOs/repositories only when architecturally justified.
-   Events/listeners/jobs where appropriate.
-   Model constants instead of magic strings.
-   Small, reviewable changes.
-   Code that an experienced human developer can easily maintain.

### Avoid

-   AI-looking/clever code.
-   Over-engineering.
-   Deep inheritance.
-   Generic helper dumping grounds.
-   Giant services or fat controllers.
-   Business logic in routes/Blade/JSX.
-   Hidden magic.
-   Duplicate services or business logic.
-   Parallel implementations.
-   Refactor loops.
-   Unnecessary abstractions.
-   Unrelated cleanup.

### Final rule

``` text
Extend — do not rewrite.
Improve — do not break.
Add — do not replace.
```

## 5. Architecture & Separation of Concerns

### Backend

``` text
Route
→ Middleware
→ Validation
→ Authorization
→ Controller
→ Application Service / Use Case
→ Domain Logic
→ Persistence
→ Event/Job
→ Resource/Response
```

Follow the project's existing sound convention when it differs.

### Frontend

``` text
Page
→ Feature Component
→ State/Hook
→ API Client
→ Backend
```

Do not put authorization only in the UI, business rules in
routes/components, or database orchestration in controllers.

### Source of Truth

Each important concept has one authoritative owner. Do not create
competing sources of truth.

## 6. Database & Migration Safety

Preserve:

-   PK/FK integrity.
-   Unique constraints.
-   Correct data types/nullability.
-   Decimal precision.
-   Index strategy.
-   Referential integrity.
-   Transaction boundaries.
-   Audit requirements.
-   Tenant isolation.

### Default safety policy

Do not modify existing database structures casually.

Prefer additive migrations such as:

-   New tables.
-   New nullable columns where appropriate.
-   New indexes.

Destructive changes such as dropping/renaming structures, lossy type
changes, mass deletion, or schema rewrites require explicit approval.

Never edit an already-applied production migration to rewrite history;
create a new migration.

### Risky schema changes

``` text
Expand
→ Migrate
→ Switch
→ Contract
```

Do not combine these stages blindly.

## 7. ERP / Financial Integrity

For ERP/POS/accounting:

> **Money \> Convenience**

-   Never use binary floating-point for financial values.
-   Use explicit monetary representation, precision, and rounding rules.
-   Backend is the financial source of truth.
-   Centralize pricing, discount, tax, payment, refund, return, due,
    profit, cost, and exchange-rate logic.
-   Posted financial history should generally be immutable.
-   Prefer reversal/adjustment/corrected transactions over destructive
    mutation.
-   Financial mutations require traceability/audit data.
-   Double-entry accounting must preserve:

``` text
Total Debits = Total Credits
```

### Financial gate

Check:

``` text
Deterministic calculation?
Correct precision/rounding?
Backend authoritative?
Atomic?
Idempotent where required?
Concurrency-safe?
Auditable?
Reversible/reconcilable?
```

## 8. Inventory Integrity

Inventory is a stateful operational/financial system.

Use a clear source of truth, preferably a movement/ledger model where
required.

Relevant movements may include:

``` text
Purchase
Sale
Return
Transfer
Adjustment
Damage
Opening Balance
Reservation
Release
```

Protect stock operations with appropriate transactions, locking, atomic
updates, concurrency control, and idempotency.

### Inventory gate

``` text
Source of truth identified?
Every movement recorded?
Atomic?
Concurrent oversell prevented?
Duplicate movement prevented?
Return/reversal traceable?
Tenant isolation preserved?
```

## 9. Transactions, Concurrency & Idempotency

Use database transactions when an operation must succeed/fail
atomically, including sales, purchases, payments, refunds, returns,
stock movements, invoice posting, accounting posting, cancellations, and
tenant provisioning.

Assume concurrent requests exist.

Use the appropriate mechanism:

-   Pessimistic locking.
-   Optimistic locking.
-   Atomic DB operations.
-   Unique constraints.
-   Idempotency keys.
-   Queue serialization.

Operations where duplicate execution can cause damage must be
idempotent, especially payments, refunds, webhooks, stock movements,
external sync, order creation, and tenant provisioning.

Never blindly retry non-idempotent financial operations.

## 10. Multi-Tenancy & Service Boundaries

Tenant isolation is a security boundary.

For tenant-scoped resources:

``` text
Authenticate
→ Resolve Tenant
→ Verify Tenant Membership
→ Authorize Action
→ Authorize Resource Ownership
→ Execute
```

Never trust client-supplied `tenant_id`, `user_id`, or `resource_id`.

Ensure tenant isolation in:

-   Queries.
-   Jobs.
-   Caches.
-   Storage paths.
-   Logs.
-   APIs.
-   Background processing.

### Separate-database tenant provisioning

Treat provisioning as a workflow:

``` text
Requested
→ Validating
→ Provisioning
→ Migrating
→ Seeding
→ Verifying
→ Active
```

Failure must be recoverable. Credentials must never be exposed in normal
tenant responses.

### Multi-service rules

Each service owns its domain data. Do not directly modify another
service's database unless explicitly defined by architecture. Use
approved APIs, events, or integration contracts.

Distributed workflows require explicit consistency/failure handling;
consider saga/compensation, idempotency, outbox, retry, and
reconciliation.

## 11. API Rules

Existing API contracts are compatibility boundaries.

Do not casually change:

-   Field names/types.
-   Response shapes.
-   Status semantics.
-   Error formats.
-   Pagination formats.

For breaking changes:

``` text
Consumer Inventory
→ Compatibility Design
→ Version
→ Deprecation
→ Migration
→ Removal
```

REST APIs must:

-   Validate all input.
-   Enforce server-side authorization.
-   Use correct HTTP semantics.
-   Bound/paginate collections.
-   Use stable error formats.
-   Define idempotency where required.
-   Apply rate limits where appropriate.

For gRPC/internal APIs:

-   Explicit contracts.
-   Backward compatibility.
-   Deadlines/timeouts.
-   Request/correlation IDs.
-   Secure tenant context.
-   Retry-safe operations.
-   Deliberate versioning.

## 12. Security Rules

Every input is untrusted and every external dependency can fail.

Always consider:

-   Authentication.
-   Authorization/RBAC/resource authorization.
-   Tenant isolation.
-   SQL injection.
-   XSS/CSRF where applicable.
-   IDOR/BOLA.
-   Mass assignment.
-   SSRF where applicable.
-   File upload attacks.
-   Path/command injection.
-   Rate limiting.
-   Session security.
-   Secret exposure.
-   Sensitive-data leakage.
-   Unsafe deserialization.
-   Dependency vulnerabilities.

UI hiding is not authorization.

### Secrets

Never hardcode or commit passwords, API keys, DB credentials, private
keys, SMTP/cloud credentials, or encryption secrets.

If exposed:

``` text
Revoke
→ Rotate
→ Audit
→ Remediate
```

### File uploads

Validate actual content/MIME, size, extension, names, storage isolation,
executability, and path traversal. Private files must not become public
through guessable URLs.

### Least privilege

Apply least privilege to users, roles, service accounts, DB users,
storage, queues, credentials, and infrastructure.

## 13. Logging & Observability

Never log passwords, tokens, API keys, private keys, secrets, full
payment credentials, or unnecessary sensitive data.

Prefer structured logs with:

``` text
timestamp
level
service
environment
request_id
correlation_id
tenant_id (when safe)
user_id (when safe)
event
operation
result
error_code
```

Critical flows should support appropriate logs, metrics, traces, error
tracking, and audit events.

Monitor relevant latency, error rate, queue/job failures, DB latency,
external-service failures, authentication failures, and critical
business failures.

## 14. Errors & External Services

Classify errors as:

``` text
Validation
Authorization
Business Rule
Not Found
Conflict
External Dependency
Infrastructure
Unexpected
```

Users receive safe messages; developers receive actionable diagnostics.
Never expose production stack traces or infrastructure details.

External services may timeout, fail, rate-limit, return malformed data,
or partially succeed.

Use where appropriate:

-   Timeouts.
-   Bounded retries.
-   Exponential backoff.
-   Circuit breaking.
-   Idempotency.
-   Fallbacks.
-   Dead-letter/recovery.
-   Structured logging.

Never use infinite retries.

## 15. Queue, Cache & Scheduled Jobs

Move long-running work to jobs when appropriate: email, notifications,
reports, imports/exports, image processing, external sync, analytics.

Jobs must consider:

-   Retry safety.
-   Idempotency.
-   Timeout.
-   Failure/recovery.
-   Tenant context.
-   Authorization context.
-   Dead-letter handling.

Caches must define:

``` text
Key
TTL
Owner
Invalidation
Stale-data tolerance
Fallback
```

Tenant-sensitive cache keys must be isolated. Do not cache highly
dynamic financial state without a clear consistency strategy.

Scheduled tasks should be bounded, observable, failure-aware,
tenant/timezone-aware, and protected against overlapping duplicate
execution.

## 16. Performance & Data Access

Measure before optimizing:

``` text
Measure
→ Identify bottleneck
→ Change
→ Measure again
```

For large datasets use bounded pagination, filtering, sorting, indexes,
and targeted queries.

Avoid:

-   N+1 queries.
-   Duplicate queries.
-   Unnecessary joins.
-   Unbounded eager loading.
-   Over-fetching.
-   Loading large datasets into application memory.
-   Unbounded endpoints.

Do not add indexes blindly; consider storage, write, and maintenance
cost.

Frontend performance should consider bundle size, code splitting, lazy
loading, caching, rendering strategy, hydration, state updates,
duplicate API calls, and safe optimistic UI.

## 17. Frontend / Next.js / UI

For Next.js, deliberately choose server/client execution.

Avoid unnecessary client components, hydration, duplicated fetching,
global state, client-side secrets, and direct browser-to-database
access.

Every async UI should handle:

``` text
Loading
Success
Empty
Error
Retry
Processing/Disabled
Permission Denied
```

Destructive actions also need confirmation, duplicate-click prevention,
success feedback, and failure recovery.

UI must be responsive across mobile, tablet, laptop, desktop, and large
screens.

Consider accessibility: semantic HTML, keyboard navigation, labels,
focus, accessible names, contrast, error association, and screen-reader
compatibility.

Public pages should consider SEO; authenticated ERP dashboards
prioritize application UX.

## 18. Laravel / PostgreSQL

### Laravel

Prefer framework-native facilities:

-   Form Requests.
-   Policies/Gates.
-   Eloquent relationships.
-   Transactions.
-   Jobs/Queues.
-   Events/Listeners.
-   Notifications.
-   Resources.
-   Middleware.
-   Configuration.
-   Cache.
-   Scheduler.
-   Testing tools.

Do not create repositories/services merely to satisfy a pattern. Keep
controllers thin without creating god services.

### PostgreSQL

Use appropriate:

-   Data types.
-   Constraints.
-   Foreign keys.
-   Indexes.
-   Transactions.
-   Locking.
-   Query plans.
-   `JSONB` only where justified.
-   `numeric/decimal` for financial values.
-   Timezone-aware timestamps where required.
-   Unique constraints for business invariants.

Critical invariants should be enforced at the DB layer where practical.

## 19. State, Pricing, Time & Reporting

Business state machines must define legal transitions; arbitrary status
mutation is forbidden.

Pricing must define currency, precision, rounding stage, tax basis,
discount order, tax inclusivity, refunds/returns, exchange-rate source,
and historical-price behavior.

Never let frontend totals become authoritative.

Define whether timestamps represent UTC, business time, tenant timezone,
or display timezone. Financial/reporting timezone must be explicit.

Reports must define source of truth, timezone, currency, tenant scope,
permissions, filtering, and consistency level:

``` text
Real-time
Near-real-time
Eventually consistent
Snapshot
```

Large reports should be asynchronous when required.

## 20. Import, Export, Bulk & Webhooks

### Import

``` text
Upload
→ Validate File
→ Parse
→ Validate Rows
→ Detect Duplicates
→ Preview
→ Confirm
→ Process
→ Report Failures
```

Do not partially mutate production data before validation unless
explicitly designed for safe partial processing.

### Bulk operations

Require authorization, limits, batching, progress, audit, and failure
reporting; destructive actions require appropriate confirmation.

### Webhooks

Assume duplicates, retries, out-of-order/delayed delivery, malformed
payloads, and signature failure.

Verify signatures where supported and persist enough information for
deduplication/reconciliation.

## 21. Git & Change Review

Each logical change should be atomic and reviewable.

Preferred:

``` text
git status
→ inspect branch
→ sync safely
→ implement
→ test
→ inspect diff
→ commit
```

Do not blindly use:

``` text
git reset --hard
git clean -fd
git push --force
```

Never overwrite another developer's work blindly.

Use meaningful conventional commits, for example:

``` text
feat: add tenant provisioning validation
fix: prevent duplicate stock movement
refactor: extract invoice calculation
test: cover refund idempotency
docs: update tenant architecture
```

When repository workflow requires milestone synchronization, perform the
appropriate `git pull`, `git add`, `git commit`, and `git push` safely;
never force-push without explicit authorization.

## 22. Testing & Regression

Testing must match risk.

-   Unit: calculations, pure rules, isolated services.
-   Feature/integration: DB behavior, authorization, transactions,
    workflows.
-   API: contracts, validation, permissions, responses.
-   UI: critical workflows and required interaction/responsiveness.
-   Regression: known bugs, shared functionality, critical flows.

Critical operations should cover:

``` text
Happy Path
Validation Failure
Authorization Failure
Not Found
Conflict
Duplicate Request
Concurrent Request
External Failure
DB Failure
Retry
Rollback/Recovery
Partial Failure
```

After shared changes review:

``` text
Feature
→ Shared Service
→ API Consumers
→ Permissions
→ Reports
→ Jobs
→ Integrations
```

## 23. Documentation & Evidence

Documentation must describe actual implementation.

Update applicable documentation during development, not only at project
end.

At minimum where applicable:

-   `docs/`
-   Architecture docs.
-   API docs.
-   Database docs.
-   Feature list.
-   Implementation/progress docs.
-   Changelog.

`doc/feature-list.md` must be updated incrementally when a feature is
created, changed, removed, or completed.

Clearly distinguish:

``` text
Implemented
Planned
Partially Implemented
Deprecated
Not Implemented
```

Never mark completion based only on intent.

## 24. Stop Conditions

Stop and request clarification/approval when:

-   Requirements conflict.
-   Business logic is materially ambiguous.
-   Destructive migration is required.
-   Production data may be affected.
-   Tenant/security boundary is unclear.
-   Architecture/service boundary must change.
-   Breaking API change is unavoidable.
-   External contract is unknown.
-   Critical documentation contradicts implementation.
-   Critical test infrastructure is unavailable.
-   A critical assumption cannot be verified.

Do not guess through high-risk ambiguity.

## 25. Mandatory Review Gates

Before completion:

### Architecture

-   [ ] Existing architecture/conventions inspected.
-   [ ] Existing implementation reused where possible.
-   [ ] Scope controlled.
-   [ ] No unnecessary architecture introduced.

### Security

-   [ ] Authentication/authorization checked.
-   [ ] Tenant boundary checked.
-   [ ] Input validation checked.
-   [ ] IDOR/BOLA considered.
-   [ ] Secrets/logs protected.
-   [ ] Upload risks considered where applicable.

### Database

-   [ ] Constraints/indexes reviewed.
-   [ ] Migration safety checked.
-   [ ] Transaction boundary checked.
-   [ ] Data-loss risk checked.
-   [ ] Tenant isolation checked.

### Financial / Inventory

-   [ ] Precision/rounding checked.
-   [ ] Backend source of truth confirmed.
-   [ ] Atomicity/idempotency checked.
-   [ ] Audit/reversal considered.
-   [ ] Stock source of truth and concurrency checked.

### API / Frontend

-   [ ] Contract compatibility checked.
-   [ ] Validation/error/pagination checked.
-   [ ] Loading/success/empty/error/retry states checked.
-   [ ] Responsive/accessibility checked.

### Testing / Documentation

-   [ ] Relevant tests added/updated.
-   [ ] Regression scenarios reviewed.
-   [ ] Diff inspected.
-   [ ] Documentation synchronized.
-   [ ] Feature list updated.

## 26. Required AI Change Report

After implementation report:

``` text
Task:
Status:

Inspected:
- ...

Changed:
- ...

Not Changed:
- ...

Database:
- None / details

API:
- None / details

Security:
- ...

Performance:
- ...

Tests / Validation:
- ...

Documentation:
- ...

Risks:
- ...

Follow-up:
- ...
```

Never fabricate test, deployment, migration, package, API, or production
results.

For material architecture decisions record:

``` text
Decision
Context
Options
Chosen Option
Reason
Trade-offs
Migration Impact
Rollback/Recovery
```

## 27. Absolute Rules

1.  Inspect before coding.
2.  Never guess when evidence is available.
3.  Reuse before creating.
4.  Never rewrite working code without explicit technical justification.
5.  No duplicate business logic.
6.  No silent business-rule changes.
7.  No silent architecture changes.
8.  No destructive DB change without approval.
9.  Backend owns security and authoritative business logic.
10. Tenant boundaries are security boundaries.
11. Financial operations are precise, atomic, auditable, and idempotent
    where required.
12. Inventory operations are concurrency-safe and traceable.
13. External services are unreliable by default.
14. Secrets must never be exposed.
15. Production data loss is never an acceptable shortcut.
16. Critical changes must be tested and validated.
17. Documentation stays synchronized with code.
18. `doc/feature-list.md` is updated incrementally.
19. Do not claim completion without evidence.
20. Optimize for correct, secure, maintainable change --- not maximum
    code output.

## Master Principle

``` text
Understand
→ Inspect
→ Search/Re-use
→ Plan
→ Change Minimally
→ Preserve Invariants
→ Validate
→ Test
→ Review
→ Document
→ Report Honestly
```
