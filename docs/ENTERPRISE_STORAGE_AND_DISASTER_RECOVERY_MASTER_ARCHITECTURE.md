# Enterprise Multi-Tenant Storage, Financial Lifecycle & Disaster Recovery Master Architecture

> **Document Version**: 2.0 (Enterprise Gold Standard)  
> **Target Platform**: Maccpro Multi-Tenant ERP  
> **Stack**: Laravel 12, `stancl/tenancy` v3, MySQL / PostgreSQL, `league/flysystem-aws-s3-v3`  
> **Infrastructure Context**: JoypurHost Cloud & JoypurColo Colocation (Webuzo / cPanel / AlmaLinux)  
> **Storage Providers**: Cloudflare R2 (CDN Edge), AWS S3 (Compliance WORM), JoypurColo MinIO / SFTP, Server NVMe  
> **Architectural Pattern**: Strict Modular Monolith (`app/Ship/` Shared Kernel + Domain Modules)  

---

## Executive Summary & Core Architectural Pillars

This specification establishes a sovereign, audit-proof, enterprise-grade cloud storage and disaster recovery architecture for the Maccpro ERP platform. It resolves multi-tenant isolation, immutable financial document lifecycle management, zero-downtime bi-directional storage migration, and centralized platform disaster recovery.

```
┌─────────────────────────────────────────────────────────────────────────────────────────┐
│                      MACCPRO STORAGE & DISASTER RECOVERY GOVERNANCE                     │
├───────────────────────────────────────────┬─────────────────────────────────────────────┤
│         SUPERADMIN REALM                  │              TENANT REALM                   │
│   (Central Control & Infrastructure)      │    (Business Operations & Isolation)        │
├───────────────────────────────────────────┼─────────────────────────────────────────────┤
│ • Sovereign Storage Allocation            │ • ZERO Storage Configuration Rights         │
│ • 1-Click Bi-Directional Migration        │ • ZERO Raw Database Restore Access          │
│ • Central Cloud Bucket & SFTP Endpoints   │ • ZERO Remote S3/FTP/GDrive Configuration   │
│ • Consolidated DR Dashboard & Scheduling  │ • Strictly Isolated Bucket Namespace        │
│ • Point-In-Time Restore with Pre-Snapshots│ • Read-Only Data Portability (JSON/ZIP)     │
│ • Automated Nightly Cloud Replicas        │ • Granular Presigned Document Access (TTLs) │
│ • Platform WORM & Compliance Enforcer     │ • Immutable Financial Audit Trail & Hashing │
└───────────────────────────────────────────┴─────────────────────────────────────────────┘
```

### Pillar 1: SuperAdmin Storage Sovereignty (Zero Tenant Self-Configuration)
* Regular tenant administrators and users **must never have access to view, configure, or switch storage backends or enter cloud bucket credentials**.
* Storage allocation is managed strictly by SuperAdmin from `/super-admin/tenants/{id}`.
* Supported Storage Tiers:
  1. `local`: Local Server NVMe SSD storage (`storage/tenant{id}/app/`). Suitable for standard/trial accounts; zero egress cost.
  2. `platform_remote`: Platform-managed Cloudflare R2 / AWS S3 (uses platform bucket with tenant prefix `tenants/{tenant_uuid}/...`).
  3. `custom_remote`: Dedicated Enterprise Cloud Bucket (SuperAdmin configures dedicated credentials encrypted at rest via AES-256).

### Pillar 2: 1-Click Bi-Directional Migration Engine (Local ⇄ Remote R2/S3)
* Automated, zero-downtime migration pipeline to convert any tenant between storage tiers:
  - **Local to Remote (`local` ➔ `remote R2/S3`)**: For scaling high-volume clients to Cloudflare R2 or AWS S3.
  - **Remote to Local (`remote R2/S3` ➔ `local NVMe`)**: For moving clients back to on-premise local server storage.
* Every transferred file is streamed chunk-by-chunk and verified via byte size and **SHA-256 Checksum** before the tenant's active driver is swapped.
* **Zero-Downtime Dual-Read Fallback**: While a migration is in progress or immediately following switchover, `TenantStorageManager` checks the target disk first; if a file is not yet indexed, it seamlessly falls back to the source disk.

### Pillar 3: SuperAdmin Consolidated Disaster Recovery & Tenant Data Portability
* The platform consolidates all backup operations into SuperAdmin's existing `/super-admin/backups` infrastructure.
* SuperAdmin's `StorageDestinationManager` is enhanced with a unified `S3StorageDriver` supporting Cloudflare R2 and AWS S3 destinations.
* SuperAdmin's Point-in-Time Restore Engine is completed with automated pre-restore rollback snapshots and typed `RESTORE` confirmation.
* Dangerous raw database restore and remote cloud credential forms are decommissioned from the tenant app (`/settings/backup-restore`), leaving only safe, read-only data exports (JSON/ZIP).

### Pillar 4: Atomic Outbox Pattern & Accounting Invariance
* Document generation is decoupled from database transactions using the **Atomic Outbox Pattern**: sales order, accounting journal entry, and outbox record commit in the exact same database transaction.
* **Ledger as Source of Truth**: Corrections to invoices never mutate or overwrite posted history. Corrections generate a Credit Note / Reversal in the ledger and issue a versioned PDF (`INV-1001-v2.pdf`).

---

## 2. Directory Structure & Namespace Taxonomy

```text
[Storage Bucket / Filesystem Root]
│
├── tenants/
│   └── {tenant_uuid}/
│       ├── public/                              <-- Public Read / Cloudflare CDN Edge Cached
│       │   ├── products/
│       │   │   ├── main/
│       │   │   ├── variants/
│       │   │   └── attributes/
│       │   ├── branding/
│       │   │   ├── logo/
│       │   │   ├── favicon/
│       │   │   └── watermarks/
│       │   └── media/
│       │
│       ├── private/                             <-- Zero Public Access; Presigned URLs / Stream Only
│       │   ├── invoices/                        <-- Immutable Generated Invoices (INV-{num}-v{ver}.pdf)
│       │   ├── receipts/                        <-- Thermal POS Receipt Snapshots
│       │   ├── credit-notes/                    <-- Sales Return & Credit Note PDFs
│       │   ├── purchases/                       <-- Supplier Bills & Purchase Orders
│       │   ├── expenses/                        <-- Expense Vouchers & Proof Slips
│       │   ├── accounting/                      <-- Bank Deposit Slips & Cheque Scans
│       │   ├── crm/                             <-- Customer KYC, Trade Licenses, Agreements
│       │   ├── hr/                              <-- NID, Passports, Payroll Slips (HIGH_SENSITIVITY)
│       │   └── inventory/                       <-- Damage Verification Proofs & Audit Sheets
│       │
│       └── exports/                             <-- Policy-Driven Retention
│           ├── temporary/                       <-- TEMP_EXPORT (Auto-purged after 7 days)
│           ├── reports/                         <-- REPORT_EXPORT (Retention: 30 days)
│           └── audit/                           <-- COMPLIANCE_EXPORT (Retention: 7 years)
│
└── storage/app/backups/                         <-- SuperAdmin ONLY (Strictly Inaccessible to Tenants)
    ├── system/                                  <-- Platform-wide Full & Incremental Archives
    ├── central/                                 <-- Central DB Dumps & Platform Configs
    └── tenants/                                 <-- Single-Tenant Point-In-Time Archives
```

### Complete Classification Matrix

| Category | File Types / Examples | Target Directory Path | Visibility | Delivery Method | Retention Policy |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Public Assets** | Product images, variants, attributes | `tenants/{uuid}/public/products/...` | Public | Direct CDN / Cloudflare Edge | Permanent |
| **Branding** | Company logo, favicon, invoice stamp | `tenants/{uuid}/public/branding/...` | Public | Direct CDN URL / Base64 | Permanent |
| **Media CMS** | Blog images, banners, public media | `tenants/{uuid}/public/media/...` | Public | Direct CDN URL | Permanent |
| **Financial Invoices** | Generated Sales Invoices | `tenants/{uuid}/private/invoices/...` | Private | Presigned URL (TTL: 10 mins) | 7 Years (Audit / Tax Law) |
| **POS Receipts** | Thermal POS Receipt HTML/PDFs | `tenants/{uuid}/private/receipts/...` | Private | Presigned URL (TTL: 10 mins) | 7 Years |
| **Credit Notes** | Sales Returns / Credit Slips | `tenants/{uuid}/private/credit-notes/...` | Private | Presigned URL (TTL: 10 mins) | 7 Years |
| **Purchases & Bills** | Supplier Bills, POs, Vendor Invoices | `tenants/{uuid}/private/purchases/...` | Private | Presigned URL (TTL: 10 mins) | 7 Years |
| **Expenses** | Expense Vouchers, Payment Proofs | `tenants/{uuid}/private/expenses/...` | Private | Presigned URL (TTL: 10 mins) | 7 Years |
| **Accounting** | Bank Deposit Slips, Cheque Scans | `tenants/{uuid}/private/accounting/...` | Private | Presigned URL (TTL: 10 mins) | 7 Years |
| **CRM / KYC** | Trade Licenses, TIN, Agreements | `tenants/{uuid}/private/crm/...` | Private | Presigned URL (TTL: 10 mins) | Active Customer Lifetime |
| **HR / Payroll** | NID, Passports, Salary Slips | `tenants/{uuid}/private/hr/...` | Private | Presigned URL (TTL: 3 mins - High Sensitivity) | 10 Years |
| **Inventory Audit** | Damage Proofs, Stock Count Sheets | `tenants/{uuid}/private/inventory/...` | Private | Presigned URL (TTL: 10 mins) | 5 Years |
| **Temp Exports** | Excel/CSV Exports, Quick Reports | `tenants/{uuid}/exports/temporary/...` | Private | Presigned URL (TTL: 15 mins) | Auto-purged after 7 days |
| **Scheduled Reports** | Monthly P&L, Tax Summaries | `tenants/{uuid}/exports/reports/...` | Private | Presigned URL (TTL: 15 mins) | 30 Days |
| **Compliance Exports** | Full Annual Audit Ledger Dumps | `tenants/{uuid}/exports/audit/...` | Private | Presigned URL (TTL: 15 mins) | Policy-Driven (7 Years) |
| **System Backups** | Production DB Dumps & System ZIPs | `storage/app/backups/...` & Cloud Bucket | SuperAdmin Only | SuperAdmin Console Only | 90 Days Rolling Rotation |

---

## 3. Strict Phase-Gate Implementation Roadmap

```text
PHASE 1: Tenant Storage Isolation + SuperAdmin Governance & 1-Click Migration
   ↓ [TEST & SECURITY GATE]
PHASE 2: Immutable Financial Document Ledger + SHA-256 Hash + Accounting Snapshot
   ↓ [ACCOUNTING & INTEGRITY GATE]
PHASE 3: Atomic Outbox Pattern + Async PDF Queue Processing
   ↓ [IDEMPOTENCY & FAILURE-RECOVERY GATE]
PHASE 4: DocumentAccessService + Policy-Based Presigned URLs
   ↓ [AUTHORIZATION & ACCESS GATE]
PHASE 5: SuperAdmin Consolidated Disaster Recovery (S3/R2 Driver + Restore Engine) + Tenant Cleanup
   ↓ [RPO/RTO & RESTORE GATE]
PHASE 6: Dynamic Retention Policy Engine + Compliance + Magic Byte Validation
   ↓ [FINAL SECURITY, ACCOUNTING & DR AUDIT]
```

---

## 4. Phase-by-Phase Technical Specifications

### PHASE 1: Tenant Storage Isolation + SuperAdmin Governance & 1-Click Migration

#### 1. Objectives
* Decouple all file operations from hardcoded disks.
* Provide an abstract storage contract with provider capability detection.
* Implement 1-click bi-directional migration between `local` NVMe and `platform_remote` R2/S3.
* Add SuperAdmin governance fields and UI controls.

#### 2. Database Migrations
* **Central Migration**: `database/migrations/2026_09_10_000001_add_storage_governance_to_tenants_table.php`
  - Columns:
    - `storage_driver`: `string(32)` default `'local'` (`local`, `platform_remote`, `custom_remote`).
    - `storage_config`: `text` nullable (encrypted JSON for dedicated enterprise credentials).
    - `storage_migrated_at`: `timestamp` nullable.
    - `storage_bytes_used`: `bigInteger` default `0`.
  - Up and Down methods with full rollback capability.
* **Model Update**: `App\Modules\SuperAdmin\Models\Tenant.php`
  - Register new columns in `getCustomColumns()`, `$fillable`, and `$casts`.

#### 3. Storage Contracts & Adapters
* `App\Ship\Storage\Contracts\TenantStorageInterface`:
  - Provides method declarations for all storage operations (`put`, `get`, `delete`, `exists`, `temporaryUrl`, `publicUrl`, `copy`, `move`, `size`, `mimeType`, `readStream`, `writeStream`, `allFiles`, `stream`).
  - Provider capabilities: `supportsVersioning()`, `supportsObjectLock()`, `supportsRetention()`, `supportsLegalHold()`, `supportsSSE()`, `applyWormLock()`.
* **Adapters (`app/Ship/Storage/Adapters/`)**:
  - `AbstractTenantStorageAdapter`: Base DRY implementation, path traversal sanitization, stream handling.
  - `LocalTenantStorage`: Maps to server local NVMe SSD (`storage/tenant{id}/app/public`). Generates signed routes for temporary URLs.
  - `R2TenantStorage`: Maps to Cloudflare R2 bucket with custom CDN domain URL.
  - `S3TenantStorage`: Maps to AWS S3 bucket with native Object Lock and SSE-S3 / SSE-KMS capabilities.
  - `TenantByosStorage`: Handles dedicated enterprise credentials decrypted on the fly.
* `TenantStorageManager`: Resolves the active adapter per tenant with dual-read fallback support and container purge lifecycle.
* `DynamicTenantStorageBootstrapper`: Integrates with `stancl/tenancy` bootstrapper stack.

#### 4. 1-Click Bi-Directional Migration Engine (`StorageMigrationService`)
* **Namespace**: `App\Ship\Storage\Services\StorageMigrationService`
* **Workflow**:
  1. **Pre-flight Check**: Validates source disk and target disk connectivity, credentials, and disk quotas.
  2. **Inventory Scan**: Recursively indexes all files on the source disk.
  3. **Stream Transfer**: Pipes data from source to target using streams (`readStream` ➔ `writeStream`). RAM usage remains under 32MB regardless of file size.
  4. **SHA-256 Verification**: Computes source hash and compares against written target hash. Skips already-transferred matching files for resumability.
  5. **Atomic Swap**: Updates tenant's `storage_driver` column only upon 100% verification pass.
  6. **Dual-Read Fallback**: If a file is requested during the migration window, checks target first, then falls back to source.
  7. **Optional Prune**: Deletes source files if `--delete-source` flag is supplied.
* **CLI Command**: `php artisan tenant:storage-migrate {tenant_id} --to=remote|local [--verify-only] [--delete-source] [--dry-run]`
* **SuperAdmin UI**: Storage Card on `/super-admin/tenants/{id}` with 1-click trigger modal and progress indicators.

#### 5. Verification Gate
* `php artisan test --filter=TenantStorageIsolationTest`
* `php artisan test --filter=StorageMigrationServiceTest`

---

### PHASE 2: Immutable Financial Document Ledger & Accounting Snapshot

#### 1. Objectives
* Establish the legally immutable accounting evidence ledger.
* Capture transactional state snapshots at the moment of sales order posting.
* Enforce WORM write-once constraints at the storage adapter level.

#### 2. Database Migrations
* **Tenant Migration**: `database/migrations/tenant/2026_09_10_000001_create_archived_documents_table.php`
  - Columns:
    - `id`: `uuid` primary key.
    - `tenant_id`: `string(64)` indexed.
    - `document_type`: `string(32)` (`invoice`, `receipt`, `credit_note`, `purchase_bill`, `expense_voucher`).
    - `document_number`: `string(64)` indexed.
    - `version`: `unsignedSmallInteger` default `1`.
    - `storage_disk`: `string(32)`.
    - `storage_key`: `string(255)` unique (`tenants/{id}/private/invoices/...`).
    - `content_hash_sha256`: `string(64)` indexed.
    - `file_size_bytes`: `unsignedBigInteger`.
    - `mime_type`: `string(64)` default `'application/pdf'`.
    - `source_record_type`: `string(128)` (`App\Modules\Sales\Models\SalesOrder`).
    - `source_record_id`: `unsignedBigInteger` indexed.
    - `source_snapshot`: `json` (serialized accounting, customer, tax, and item snapshot).
    - `finalized_at`: `timestamp`.
    - `finalized_by`: `unsignedBigInteger` nullable.
    - `retention_until`: `date` nullable.
    - `is_locked`: `boolean` default `true`.
  - Unique constraint: `['tenant_id', 'document_type', 'document_number', 'version']`.

#### 3. Services & Logic
* `App\Modules\Sales\Services\InvoiceSnapshotService`:
  - Deep serialization of: Customer profile, Company/Branch branding, Currency & Exchange rates, Line items (SKU, title, unit price, quantity, discounts), Tax calculations (VAT/GST breakdowns), Ledger Account IDs, Payment transactions.
* **Storage Immutability Guard**:
  - `AbstractTenantStorageAdapter::put()` checks if the target path resides in `private/invoices/` or `private/receipts/`. If the file already exists, it rejects the write with an `ImmutableDocumentException`.
* **Ledger Invariance Principle**:
  - Original invoices are never modified. In case of corrections, a Credit Note or Journal Reversal is posted, and a versioned document (`INV-1001-v2.pdf`) is created.

#### 4. Verification Gate
* `php artisan test --filter=ArchivedDocumentIntegrityTest`

---

### PHASE 3: Atomic Outbox Pattern & Asynchronous PDF Generation

#### 1. Objectives
* Decouple PDF generation from database transaction commits.
* Eliminate web request timeouts during sales checkout.
* Ensure idempotent queue processing and dead-letter failure isolation.

#### 2. Database Migrations
* **Tenant Migration**: `database/migrations/tenant/2026_09_10_000002_create_document_outbox_table.php`
  - Columns:
    - `id`: `uuid` primary key.
    - `tenant_id`: `string(64)` indexed.
    - `document_type`: `string(32)`.
    - `source_record_type`: `string(128)`.
    - `source_record_id`: `unsignedBigInteger`.
    - `source_snapshot`: `json`.
    - `status`: `string(32)` default `'PENDING'` (`PENDING`, `GENERATING`, `READY`, `FAILED`).
    - `attempts`: `unsignedTinyInteger` default `0`.
    - `last_error`: `text` nullable.
    - `processed_at`: `timestamp` nullable.
    - `created_at`, `updated_at`.

#### 3. Atomic Outbox Integration & Job Worker
* **Enclosing DB Transaction** (Sales POS / Order Mutation):
  - Commits sales order, accounting journal entry, and document outbox record inside `DB::transaction(...)`.
* **Queue Worker Job**: `App\Modules\Sales\Jobs\ArchiveSalesInvoicePdfJob`
  - Loads serialized snapshot (zero dependency on mutating live models).
  - Renders PDF via DomPDF using Base64/stream buffer (zero dependency on `$disk->path()`).
  - Writes PDF to `tenants/{uuid}/private/invoices/INV-{num}-v{ver}.pdf`.
  - Calculates SHA-256 content hash.
  - Inserts record into `archived_documents`.
  - Updates `document_outbox` status to `READY`.
  - Exponential backoff retry (3 attempts). Failed records log to `system/internal/outbox-failures`.

#### 4. Verification Gate
* `php artisan test --filter=AsyncInvoiceArchivingTest`

---

### PHASE 4: Authorized Document Access Layer (DocumentAccessService)

#### 1. Objectives
* Enforce strict zero-public-access on private documents.
* Implement granular TTL policies for presigned temporary URLs.
* Provide an audited download gateway with tenant isolation.

#### 2. Services & Logic
* `App\Ship\Storage\Services\DocumentAccessService`:
  - `getPublicUrl(string $path)`
  - `getInvoiceDownloadUrl(ArchivedDocument $document)`
  - `getHighSensitivityUrl(string $path)`
  - `getExportDownloadUrl(string $path)`
  - `streamDownload(ArchivedDocument $document)`
* **Granular TTL Policy Engine**:
  - `Public Assets`: Direct CDN / Cloudflare Edge URL.
  - `Invoices & Receipts`: 10-minute temporary signed URL.
  - `HR, KYC, Payroll, Bank Slips` (`HIGH_SENSITIVITY`): 3-minute temporary signed URL.
  - `Data Exports`: 15-minute temporary signed URL.
* **Download Gateway Endpoint**:
  - Route: `/tenants/{uuid}/documents/{document_id}/download`
  - Policy: Verifies user tenant matches document tenant, validates permission.
  - Audit: Records download event in tenant audit trail.

#### 3. Verification Gate
* `php artisan test --filter=DocumentAccessSecurityTest`

---

### PHASE 5: SuperAdmin Consolidated Disaster Recovery & Tenant Cleanup

#### 1. Objectives
* Unify all platform backups under SuperAdmin's `/super-admin/backups` infrastructure.
* Add Cloudflare R2 and AWS S3 destination support to `StorageDestinationManager`.
* Implement the Point-in-Time Restore Engine in `SystemBackupService` and `BackupController`.
* Decommission dangerous raw database restore and cloud config forms from Tenant settings.

#### 2. SuperAdmin Remote Destination Extension (`S3StorageDriver`)
* Create `App\Modules\SuperAdmin\Services\Backup\Drivers\S3StorageDriver.php`:
  - Implements `StorageDriverInterface`.
  - Uses unified `league/flysystem-aws-s3-v3` package.
  - Supports Cloudflare R2, AWS S3, and MinIO endpoints.
  - Handles multi-part chunked upload for multi-gigabyte archives.
* Register `s3` / `r2` in `StorageDestinationManager::getDriver()`.

#### 3. Point-in-Time Restore Engine
* Implement `SystemBackupService::restoreBackup(SystemBackup $backup)`:
  - Unzips archive, reads and validates `manifest.json`.
  - Verifies archive SHA-256 checksum against database record.
  - **Automatic Safety Snapshot**: Takes a pre-restore snapshot (`pre_restore_backup_*`) before modifying databases.
  - Database restoration: Streams `.sql.gz` dump through database CLI (`psql` or `mysql`) or chunked PDO statements.
  - File restoration: Restores storage media to active tenant directory.
* Implement `BackupController::restore()`:
  - Validates `confirm_text: RESTORE`.
  - Emits audit log and dispatches restoration.

#### 4. Tenant Panel Cleanup (`/settings/backup-restore`)
* Remove `restore()`, `saveRemoteConfig()`, `testRemoteConnection()`, `syncToRemote()`, and `gdrive/*` routes from `routes/tenant.php`.
* Update `resources/views/settings/backup-restore/index.blade.php`:
  - Remove database restore upload form.
  - Remove remote cloud destination setup cards.
  - Retain clean, read-only "Download Data Backup (JSON)" and "Download Media (ZIP)" data portability buttons.

#### 5. Verification Gate
* `php artisan test --filter=SuperAdminBackupAndRestoreTest`

---

### PHASE 6: Dynamic Retention Policy Engine, Compliance & Upload Security

#### 1. Objectives
* Provide non-hardcoded, policy-driven document retention rules.
* Enforce strict magic-byte and MIME validation on all file uploads.
* Automate retention cleanup and compliance holds.

#### 2. Database Migrations
* **Tenant Migration**: `database/migrations/tenant/2026_09_10_000003_create_document_retention_policies_table.php`
  - Columns: `id`, `document_type`, `retention_period_days`, `retention_basis`, `legal_hold`, `effective_from`, `effective_until`.

#### 3. Upload Security (`SecureFileValidator`)
* `App\Ship\Storage\Services\SecureFileValidator`:
  - Magic byte inspection: Validates file headers regardless of user-supplied extension (e.g., PDF must start with `%PDF-`, PNG with `\x89PNG`, JPG with `\xFF\xD8\xFF`).
  - Double extension protection: Rejects filenames with multi-extensions (e.g., `invoice.pdf.exe`).
  - Executable script stripping: Rejects uploads containing embedded PHP, shell, or HTML tags in media uploads.
* **Retention Cleanup Command**: `php artisan storage:enforce-retention`
  - Evaluates documents past retention date where `legal_hold == false`.
  - Purges temporary exports older than 7 days.
  - Archives or prunes eligible historical documents.

#### 4. Verification Gate
* `php artisan test --filter=RetentionAndValidationTest`

---

## 5. Modular Monolith Directory & Component Map

```text
maccpro-mon/
├── app/
│   ├── Ship/                                          <-- Shared Kernel (Platform-wide)
│   │   ├── Storage/
│   │   │   ├── Contracts/
│   │   │   │   └── TenantStorageInterface.php          <-- Core Storage Contract with Provider Capabilities
│   │   │   ├── Adapters/
│   │   │   │   ├── AbstractTenantStorageAdapter.php    <-- DRY Base Adapter with Stream Pointers
│   │   │   │   ├── R2TenantStorage.php                  <-- Cloudflare R2 Adapter (CDN Edge)
│   │   │   │   ├── S3TenantStorage.php                  <-- AWS S3 Adapter (Object Lock / WORM)
│   │   │   │   ├── LocalTenantStorage.php               <-- Local Server NVMe Adapter
│   │   │   │   └── TenantByosStorage.php                <-- SuperAdmin Dedicated Enterprise Adapter
│   │   │   ├── Services/
│   │   │   │   ├── TenantStorageManager.php             <-- Resolves Active Adapter & Dual-Read Fallback
│   │   │   │   ├── StorageMigrationService.php          <-- 1-Click Bi-directional Migration Engine
│   │   │   │   ├── DocumentAccessService.php            <-- Presigned URLs & Authorization Gateway
│   │   │   │   └── SecureFileValidator.php              <-- Magic Bytes & MIME Security Inspector
│   │   │   └── Tenancy/
│   │   │       └── DynamicTenantStorageBootstrapper.php <-- Stancl Tenancy Bootstrapper
│   │   └── Providers/
│   │       └── StorageServiceProvider.php              <-- Container Bindings & Config Registration
│   │
│   ├── Modules/
│   │   ├── SuperAdmin/                                 <-- Central Infrastructure Domain
│   │   │   ├── Models/
│   │   │   │   ├── Tenant.php                          <-- Central Tenant Model with storage_driver
│   │   │   │   ├── SystemBackup.php                    <-- System Backup Model
│   │   │   │   ├── BackupDestination.php               <-- Destinations Model (Local, SFTP, S3, R2)
│   │   │   │   └── SystemBackupSchedule.php            <-- Schedule Model
│   │   │   ├── Services/Backup/
│   │   │   │   ├── SystemBackupService.php             <-- Core Backup & Restore Service
│   │   │   │   ├── StorageDestinationManager.php       <-- Extended with S3/R2 Driver
│   │   │   │   └── Drivers/
│   │   │   │       ├── LocalStorageDriver.php
│   │   │   │       ├── CurlFtpStorageDriver.php
│   │   │   │       ├── CurlSftpStorageDriver.php
│   │   │   │       └── S3StorageDriver.php             <-- Cloudflare R2 & AWS S3 Driver
│   │   │   ├── UI/WEB/Controllers/
│   │   │   │   ├── BackupController.php                <-- Full DR Dashboard with Restore Action
│   │   │   │   ├── TenantController.php                 <-- SuperAdmin Tenant Edit/Show
│   │   │   │   └── SuperAdminTenantStorageController.php<-- 1-Click Migrate & Storage Settings
│   │   │   └── Commands/
│   │   │       ├── TenantStorageMigrateCommand.php      <-- CLI 1-Click Storage Migration
│   │   │       ├── RunSystemBackupCommand.php          <-- Automated Platform DR Snapshots
│   │   │       └── CleanSystemBackupsCommand.php        <-- Retention & Self-Healing Pruning
│   │   │
│   │   ├── Sales/                                      <-- Sales & Financial Documents Domain
│   │   │   ├── Models/
│   │   │   │   ├── ArchivedDocument.php                 <-- Model for archived_documents
│   │   │   │   └── DocumentOutbox.php                   <-- Outbox Pattern Model
│   │   │   ├── Jobs/
│   │   │   │   └── ArchiveSalesInvoicePdfJob.php        <-- Async PDF Generator Worker
│   │   │   └── Services/
│   │   │       ├── InvoiceSnapshotService.php           <-- Captures Accounting Source Snapshot
│   │   │       └── ReceiptService.php                   <-- Cloud-Stream / Base64 Receipt Renderer
│   │   │
│   │   └── Settings/                                   <-- Tenant Settings Domain (Read-Only Exports)
│   │       ├── Services/
│   │       │   └── BackupRestoreService.php             <-- Stream-based media export
│   │       └── UI/WEB/Controllers/
│   │           └── BackupRestoreController.php          <-- Safe data exports only (Restore & Remote config removed)
│   │
├── database/
│   ├── migrations/                                     <-- Central DB Migrations
│   │   ├── 2026_09_10_000001_add_storage_governance_to_tenants_table.php
│   │   ├── 2026_09_10_000001_create_system_backups_table.php (Existing)
│   │   ├── 2026_09_10_000002_create_backup_destinations_table.php (Existing)
│   │   └── 2026_09_10_000003_create_system_backup_schedules_table.php (Existing)
│   │
│   └── migrations/tenant/                              <-- Tenant DB Migrations
│       ├── 2026_09_10_000001_create_archived_documents_table.php
│       ├── 2026_09_10_000002_create_document_outbox_table.php
│       └── 2026_09_10_000003_create_document_retention_policies_table.php
│
└── tests/
    └── Feature/
        ├── TenantStorageIsolationTest.php               <-- Phase 1 Test
        ├── StorageMigrationServiceTest.php              <-- Phase 1 Migration Test
        ├── ArchivedDocumentIntegrityTest.php            <-- Phase 2 Integrity Test
        ├── AsyncInvoiceArchivingTest.php                <-- Phase 3 Outbox Test
        ├── DocumentAccessSecurityTest.php               <-- Phase 4 Authorization Test
        └── SuperAdminBackupAndRestoreTest.php           <-- Phase 5 DR Test
```

---

## 6. Verification & Quality Assurance Protocols

1. **Test-Driven Phase Transitions**:
   - Zero phase transitions occur without 100% test pass rate in the current phase.
2. **Backward Compatibility**:
   - Zero regression on existing POS printing, receipt downloads, product image displays, and tenant data export features.
3. **Rollback & Disaster Recovery**:
   - All migrations include symmetric `down()` methods.
   - All database restorations are guarded by automatic pre-restore snapshots.
