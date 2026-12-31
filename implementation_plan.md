# Implementation Plan: Settings-Controlled Role-Restricted Live Profit (%) on Sales Orders

## 1. Objective
- **User request:** Show live **Profit (%)** on `http://acb.maccpro.com.test/sales-orders/create` (and `edit`, same view), controlled via a toggle on `http://acb.maccpro.com.test/settings`.
- **User-confirmed decisions (2026-12-30):**
  1. **Option 1:** Read-only live display (per-line `Profit (%)` column + Order `Est. Profit (%)` row in Financial Summary).
  2. **Role restriction:** Even when the `/settings` toggle is ON, **ONLY Super Admin, Admin (`admin`), and Manager (`manager`)** roles can view profit margins (`$user->canViewSalesProfitMargin()`).
  3. **No DB migration:** Reuse existing dynamic `settings` key-value table and existing `sales_order_items` (`unit_cost`, `unit_price`, `discount_rate`, `discount_amount`).
- **Constraints:** Zero duplicate code, zero hardcoding, strict Laravel Modular Monolith boundaries (`Sales` depends on `App\Ship` + `resources/views/partials/`, never `Purchase`), preserve 100% of existing Purchase & Sales functionality, and run EGM plugin audit.

## 2. Repository Findings
- `UserSettingsController` and `resources/views/settings/index.blade.php` manage tenant-scoped boolean toggles via `App\Modules\Settings\Models\Setting`.
- `Role` slugs seeded in `PermissionSeeder`: `admin` and `manager` (plus `User::isSuperAdmin()`).
- `SalesOrderController@create` and `SalesOrderController@edit` both render `resources/views/sales-orders/create.blade.php`.
- `app/Ship/Services/` and `resources/views/partials/` are the established shared cross-module layers.
- Prior Purchase Order bidirectional Profit (%) ↔ Selling Price implementation (with 4-table tenant migration) is already complete and verified (`41/41` PHP/PG checks, `13/13` JS checks).

## 3. Scope
### In scope
1. Extract pure `bcmath` calculator & constants into `app/Ship/Services/ProfitMarginCalculator.php`; extend it from `PurchasePricingCalculator` (100% backward-compatible).
2. Add named constants on `Role` (`SLUG_ADMIN`, `SLUG_MANAGER`, `MANAGEMENT_SLUGS`) and `User::canViewSalesProfitMargin()`.
3. Add `Setting::KEY_SALES_ORDER_SHOW_PROFIT_MARGIN`, wire into `UserSettingsController` and `resources/views/settings/index.blade.php` (default `false`).
4. Extract shared `resources/views/partials/_pricing_margin_engine.blade.php` (`window.PricingMarginEngine`, aliased to `window.PurchasePricingEngine`), adding read-only Sales profit helpers; make PO `_pricing_margin_script.blade.php` include it.
5. Pass `$showProfitMargin` from `SalesOrderController@create` and `@edit` (gated by BOTH setting AND `$user->canViewSalesProfitMargin()`); fix variant cost resolution in `create()` `old('items')`.
6. Update `resources/views/sales-orders/create.blade.php` with dynamic `colspan`, conditional `Profit (%)` column between `Disc (%)` and `Total`, in-place live cell updates (no focus loss), and conditional `#summaryProfitRow` in Financial Summary.
7. Unit tests, full PHP/Blade/Node/PG verification (including PO regression suite), and EGM plugin audit (`egm-codebase-details` + `egm-design`).

### Out of scope
- New DB migrations (`settings` and `sales_order_items` already support this).
- Displaying profit margins on customer receipts/invoices or POS screens.
- Editable profit % input on Sales Orders (user selected read-only Option 1).
- Unrelated pre-existing issues outside this feature scope.

## 4. Approval
- **Plan status:** Approved
- **Approval evidence:** User message on 2026-12-30 ("1. Option 1, 2. yes, 3. yes, Approve incrementally... without hardcoding and use EGM plugin").

---

## Follow-Up (2026-12-31): Remove `Est. Profit (%)` Row from Sales Order Financial Summary
- **Status:** Approved
- **Scope:** Remove `#summaryProfitRow` Blade block and `#summaryProfitValue` JS update from `resources/views/sales-orders/create.blade.php`; remove unused `SALES_SUMMARY_*_CLASS`, `calculateSalesOrderProfit()`, and `formatSalesOrderProfitSummary()` from `resources/views/partials/_pricing_margin_engine.blade.php`; update checkbox copy in `resources/views/settings/index.blade.php` to `live per-item profit margin`. Keep Products Table per-item `Profit (%)` column, Settings toggle, Admin/Manager guard, and Purchase Order bidirectional pricing 100% intact.
