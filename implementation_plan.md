# Implementation Plan: Dynamic Classic Cash Memo (A4) Receipt Template

## 1. Objective
- **User request:** Create a new Receipt Template at `http://acb.maccpro.com.test/receipt-templates` matching the uploaded **Auto Choice BD** Cash Memo / Invoice Pad design, engineered with Senior Laravel Modular Monolith architecture, zero duplicate code, zero hardcoding, SOLID principles, and incremental changes without breaking existing functionality.
- **Confirmed User Decisions:**
  1. **Default paper size:** A4 Portrait (`210mm` width), editable anytime in template settings (`58mm`, `80mm`, `148mm` A5, `210mm` A4).
  2. **Default activation & print integration:** Create the new template, mark it as **Default**, and automatically apply it on Sales Order **Print Receipt** (`sales-orders.receipt`) and **Download Invoice PDF** (`sales-orders.invoice`) — while keeping the existing `Default Receipt` (`80mm` thermal) and legacy Enterprise ERP A4 layout 100% intact and switchable anytime.
  3. **Dynamic Store Profile population:** Add the missing store contact fields (`WhatsApp`, `Facebook`, `Footer Tagline`) to `/settings` (Store Branding & Contact) and save the Auto Choice BD business details dynamically into the tenant `settings` DB table (zero hardcoding in source code).

## 2. Repository Findings
- **Application/framework versions:** Laravel `12.78.0`, PHP `8.5.14` (`herd php`), PostgreSQL `18.4` (`autochoice`, Dedicated Standalone Mode for tenant `autochoicebd`), `stancl/tenancy ^3.9`, `barryvdh/laravel-dompdf ^3.1`.
- **Relevant architecture:**
  - `Settings`: `Setting`, `UserSettingsController`, `resources/views/settings/index.blade.php`.
  - `Sales`: `ReceiptTemplate`, `ReceiptTemplatePresetRegistry` (new), `ReceiptService`, `InvoiceSnapshotService`.
  - `Purchase`: `StoreReceiptTemplateRequest`, `UpdateReceiptTemplateRequest`, WEB/API `ReceiptTemplateController`, WEB `ReceiptController`.
  - Views: `resources/views/receipt-templates/{index,create,edit,show}.blade.php` + `partials/_template_form.blade.php` (new).
- **Existing instructions:** `.ai/rules/index.md`, `.ai/rules/modules.md`, `.ai/rules/migrations.md`, `.ai/rules/accounting.md`.
- **Working-tree state:** Branch `main` at commit `594eb91` (tracked files clean; pre-existing untracked files untouched).

## 3. Scope
### In scope
- Add `store_whatsapp`, `store_facebook`, `store_footer_tagline` constants, validation, persistence, and UI inputs in `/settings`.
- Add layout/dimension constants, domain helpers, and standalone-safe default-switching hook to `ReceiptTemplate`.
- Create `ReceiptTemplatePresetRegistry` as the single source of truth for presets (`thermal`, `cash_memo`), variable definitions, and live tenant preview data.
- Extend `ReceiptService` with Cash Memo placeholders, DomPDF-safe SVG/watermark/dotted-grid rendering, and smart `forInvoice: true` dispatch preserving legacy `generateA4Invoice()`.
- Fix `width` validation (`50..210mm`) and validate structured `settings` JSON across Web & API requests/controllers.
- Unify `create.blade.php` and `edit.blade.php` via `partials/_template_form.blade.php`; upgrade `show.blade.php` and `index.blade.php`.
- Provision `autochoicebd` tenant `settings` and `Classic Cash Memo (A4)` (`is_default: true`) dynamically in PostgreSQL.

### Out of scope
- Rebuilding the POS inline JS receipt popup (`resources/views/pos/index.blade.php`).
- Altering accounting ledgers, invoice snapshots, or sales order calculations.
- Deleting or altering the existing `Default Receipt` (`80mm`) template record.
- Installing new Composer/npm packages or bundling large custom font binaries.

## 4. Proposed Changes
| Step | File/module | Proposed change | Reason | Risk |
|---|---|---|---|---|
| 1 | `app/Modules/Settings/Models/Setting.php` | Add `KEY_STORE_WHATSAPP`, `KEY_STORE_FACEBOOK`, `KEY_STORE_FOOTER_TAGLINE` | Zero magic strings | Low |
| 2 | `app/Modules/Settings/UI/WEB/Controllers/UserSettingsController.php` & `resources/views/settings/index.blade.php` | Load, validate, save, and display WhatsApp, Facebook, Footer Tagline | Dynamic DB-backed store contact info | Low |
| 3 | `app/Modules/Sales/Models/ReceiptTemplate.php` | Add layout/width constants, helpers, standalone-safe `saving` hook | Clean domain API & default switching | Low |
| 4 | `app/Modules/Sales/Services/ReceiptTemplatePresetRegistry.php` [NEW] | Centralize `thermal` & `cash_memo` presets, variable catalog, and live preview data | Zero duplicate code & zero hardcoding | Low |
| 5 | `app/Modules/Sales/Services/ReceiptService.php` | Add Cash Memo placeholders, corner SVG, dotted-grid watermark table, totals block, and `generateCustomInvoiceTemplate()` dispatch | Faithful Cash Memo print & PDF output without breaking legacy ERP A4 | Medium |
| 6 | `StoreReceiptTemplateRequest`, `UpdateReceiptTemplateRequest`, Web/API `ReceiptTemplateController`, Web `ReceiptController` | Allow `width` `50..210`, validate structured `settings`, inject registry, match PDF paper size | A4 validation fix & safe JSON persistence | Low |
| 7 | `resources/views/receipt-templates/partials/_template_form.blade.php` [NEW], `create`, `edit`, `show`, `index` | Unified template builder, Cash Memo styling controls, scaled A4 preview, layout/paper badges | Zero duplicate Blade/JS | Low |
| 8 | Tenant DB (`settings` & `receipt_templates`) | Provision `autochoicebd` profile and `Classic Cash Memo (A4)` record | Ready-to-use default template | Low |

## 5. Design and Compatibility
- Table-based HTML + inline CSS + inline SVGs for reliable Chrome Print and DomPDF output.
- DomPDF-safe watermark positioning without CSS `transform: translate`.
- Backward compatibility: switching `Default Receipt` (`80mm`) back to default restores legacy ERP A4 invoice & 80mm thermal output seamlessly.
- `InvoiceSnapshotService` continues working cleanly via `ReceiptService::generateReceipt(..., forInvoice: true, isPdf: true)`.

## 6. Security and Data Integrity
- All `/receipt-templates` routes remain gated by `permission:settings.manage`.
- Dynamic text variables are HTML-escaped in `ReceiptService::prepareTemplateVariables()`.
- Hex colors validated via `/^#([0-9a-fA-F]{6})$/`; `min_rows` bounded `0..30`.
- Tenant isolation preserved via `HasTenantScope` and `resolveCurrentTenantId()`.
- Financial totals reuse `SalesOrder` methods directly (zero duplicated math).

## 7. Database and Operations
- **Migration/backfill:** N/A (existing `receipt_templates.settings` JSON column and `settings` table used).
- **Rollback:** Delete `classic-cash-memo-a4` template record and restore `default-receipt` as default.
- **Production impact:** Local workspace only; no production actions.

## 8. Implementation Sequence
1. Persist approved plan.
2. Update `Settings` module (`Setting`, `UserSettingsController`, `settings/index.blade.php`).
3. Update `ReceiptTemplate` model and create `ReceiptTemplatePresetRegistry`.
4. Upgrade `ReceiptService`.
5. Update validation requests and Web/API controllers.
6. Create `_template_form.blade.php` and update `create`, `edit`, `show`, `index`.
7. Provision tenant DB settings and `Classic Cash Memo (A4)` template record.
8. Verify (`herd php -l`, Blade compile, render/PDF/regression script, EGM audits).
9. Update walkthrough and create local Conventional Commit.

## 9. Verification Plan
| Check | Command/procedure | Expected evidence | Required? |
|---|---|---|---|
| PHP syntax | `herd php -l` on changed PHP files | `No syntax errors detected` | Yes |
| Blade compile | `herd php artisan view:clear` + compile check | Zero errors | Yes |
| Render & PDF regression | `scratch/verify_cash_memo.php` via `herd php` | Cash Memo HTML complete (0 leftover `{{...}}`), valid `%PDF-`, legacy ERP A4 & thermal intact | Yes |
| Validation check | FormRequest rules test via `herd php` | `width=210` passes, bad hex / `width=500` fails | Yes |
| EGM audit | `egm-codebase-details` & `egm-design` | CLEAN / findings resolved | Yes |

## 10. Acceptance Criteria
- [ ] `Classic Cash Memo (A4)` appears at `/receipt-templates` marked **Default** & **Active** alongside preserved `Default Receipt` (`80mm`).
- [ ] `/receipt-templates/{id}` and `/receipt-templates/{id}/edit` display a scaled live visual preview matching the uploaded memo layout.
- [ ] Sales Order **Print Receipt** and **Download Invoice** render the dynamic Cash Memo layout with real order/store data.
- [ ] Switching `Default Receipt` back to default restores legacy ERP A4 & 80mm thermal output.
- [ ] Zero hardcoded store branding/contact strings in PHP, Blade, or JS source code.
- [ ] Zero duplicate form/preset/preview code between `create.blade.php` and `edit.blade.php`.

## 11. Risks, Blockers, and Open Questions
- **DomPDF Bengali glyphs:** Built-in DomPDF fonts lack Bengali glyphs; browser print renders Bengali natively, while server-generated DomPDF PDF may require a Bengali TTF in `storage/fonts` as an optional follow-up.
- **Dev tools:** `vendor/bin/phpunit` and `vendor/bin/pint` are not installed; verified via `herd php -l`, Blade compilation, integration script, and EGM audits.

## 12. Approval
- **Plan status:** Approved
- **Approved scope:** All steps above (dynamic store settings, ReceiptTemplate enhancements, ReceiptTemplatePresetRegistry, ReceiptService Cash Memo renderer, validation/controllers, unified Blade builder & preview views, tenant DB provisioning, verification, EGM audit, local commit)
- **Approval evidence:** User approved incrementally on 2026-12-31 ("Approve incrementally but other function and other logic nosto jeno na hoy problem ti fix korte se dike lokho rakhte hobe and without hardcoding and use EGM plugin").
