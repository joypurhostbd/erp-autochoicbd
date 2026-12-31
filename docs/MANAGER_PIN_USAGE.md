# Manager PIN Usage Documentation

This document lists all locations where Manager PIN has been implemented in the codebase.

## Table of Contents
1. [Routes](#routes)
2. [Controllers](#controllers)
3. [Views/Pages](#viewspages)
4. [Middleware](#middleware)
5. [Services](#services)
6. [Models](#models)
7. [Commands](#commands)
8. [Database](#database)

---

## Routes

### Tenant Routes (`routes/tenant.php`)

1. **Dashboard PIN Verification**
   - Route: `POST /dashboard/verify-pin`
   - Route Name: `dashboard.verify-pin`
   - Controller: `ViewController::verifyDashboardPin`
   - Purpose: Verify PIN to unlock financial data on dashboard

2. **Sales Orders PIN Verification**
   - Route: `POST /sales-orders/verify-pin`
   - Route Name: `sales-orders.verify-pin`
   - Controller: `ViewController::verifySalesOrdersPin`
   - Purpose: Verify PIN to unlock financial data on sales orders index page

3. **Income Page PIN Verification**
   - Route: `POST /income/verify-pin`
   - Route Name: `income.verify-pin`
   - Controller: `IncomeController::verifyPin`
   - Purpose: Verify PIN to unlock financial data on income/profit & loss page

4. **Sales Orders PDF PIN Verification**
   - Route: `POST /sales-orders/verify-pdf-pin`
   - Route Name: `sales-orders.verify-pdf-pin`
   - Controller: `ViewController::verifySalesOrdersPdfPin`
   - Purpose: Verify PIN before generating/exporting sales orders PDF

5. **Purchase Orders PDF PIN Verification**
   - Route: `POST /purchase-orders/verify-pdf-pin`
   - Route Name: `purchase-orders.verify-pdf-pin`
   - Controller: `PurchaseOrderController::verifyPdfPin`
   - Purpose: Verify PIN before generating/exporting purchase orders PDF

6. **Manager PIN Settings**
   - Route: `GET /settings/manager-pin`
   - Route Name: `settings.manager-pin`
   - Controller: `ManagerPinController::settings`
   - Purpose: Display manager PIN settings page

7. **Update Manager PIN Settings**
   - Route: `PUT /settings/manager-pin`
   - Route Name: `settings.manager-pin.update`
   - Controller: `ManagerPinController::updateSettings`
   - Purpose: Update manager PIN and restricted actions

8. **Manager PIN Logs**
   - Route: `GET /settings/manager-pin/logs`
   - Route Name: `settings.manager-pin.logs`
   - Controller: `ManagerPinController::logs`
   - Purpose: View manager PIN override logs

---

## Controllers

### 1. `app/Http/Controllers/Web/IncomeController.php`

**Methods:**
- `verifyPin(Request $request)` - Line 255
  - Validates PIN and returns JSON response
  - Used for unlocking financial data on income page without page reload
  - Route: `income.verify-pin`

### 2. `app/Http/Controllers/Web/ViewController.php`

**Methods:**
- `verifyDashboardPin(Request $request)` - Line ~640
  - Verifies PIN for dashboard financial data
  - Stores verification in session
  - Route: `dashboard.verify-pin`

- `verifySalesOrdersPin(Request $request)` - Line ~640
  - Verifies PIN for sales orders index page
  - Stores verification in session
  - Route: `sales-orders.verify-pin`

- `verifySalesOrdersPdfPin(Request $request)` - Line 666
  - Verifies PIN before generating/exporting sales orders PDF
  - Stores verification in session with redirect info
  - Route: `sales-orders.verify-pdf-pin`

### 3. `app/Http/Controllers/Web/PurchaseOrderController.php`

**Methods:**
- `verifyPdfPin(Request $request)` - Line 722
  - Verifies PIN before generating/exporting purchase orders PDF
  - Stores verification in session with redirect info
  - Route: `purchase-orders.verify-pdf-pin`

### 4. `app/Http/Controllers/Web/ManagerPinController.php`

**Methods:**
- `settings()` - Line 24
  - Displays manager PIN settings page
  - Shows current restricted actions
  - Route: `settings.manager-pin`

- `updateSettings(Request $request)` - Line 50
  - Updates manager PIN (with current PIN verification)
  - Updates restricted actions configuration
  - Route: `settings.manager-pin.update`

- `logs(Request $request)` - Line 113
  - Displays manager PIN override logs
  - Supports filtering by action type, user, date range
  - Route: `settings.manager-pin.logs`

---

## Views/Pages

### 1. **Income Page** (`resources/views/accounting/income/index.blade.php`)
   - **Purpose**: Auto-generated Profit & Loss report
   - **PIN Protection**: All financial amounts are blurred until PIN is verified
   - **Features**:
     - Client-side unlocking (no page reload after PIN verification)
     - Auto-lock on page reload
     - Protects: Revenue, COGS, Profit, Expenses, Capital amounts, Top Warehouses, Top Customers, Sales Orders table
   - **PIN Route**: `income.verify-pin`
   - **JavaScript Functions**:
     - `showPinModal()` - Opens PIN modal
     - `closePinModal()` - Closes PIN modal
     - `verifyPin(event)` - Verifies PIN via AJAX
     - `unlockAllFinancialNumbers()` - Unlocks all blurred financial data

### 2. **Dashboard** (`resources/views/dashboard.blade.php`)
   - **Purpose**: Main dashboard with financial statistics
   - **PIN Protection**: Financial amounts are blurred until PIN is verified
   - **Features**:
     - Page reload after PIN verification
     - Session-based verification
   - **PIN Route**: `dashboard.verify-pin`
   - **JavaScript Functions**: Similar to income page

### 3. **Sales Orders Index** (`resources/views/sales-orders/index.blade.php`)
   - **Purpose**: List of all sales orders
   - **PIN Protection**: Financial amounts are blurred until PIN is verified
   - **Features**:
     - Page reload after PIN verification
     - Session-based verification
   - **PIN Route**: `sales-orders.verify-pin`
   - **JavaScript Functions**: Similar to dashboard

### 4. **COGS Report** (`resources/views/reports/cogs.blade.php`)
   - **Purpose**: Cost of Goods Sold report
   - **PIN Protection**: Financial amounts are blurred until PIN is verified
   - **Features**:
     - Page reload after PIN verification
     - Session-based verification
   - **PIN Route**: `dashboard.verify-pin` (reuses dashboard route)

### 5. **Sales Orders PDF Verification** (`resources/views/sales-orders/verify-pin-pdf.blade.php`)
   - **Purpose**: PIN verification page before generating/exporting sales orders PDF
   - **Route**: `sales-orders.verify-pdf-pin`
   - **Features**: Form to enter PIN before PDF generation

### 6. **Purchase Orders PDF Verification** (`resources/views/purchase-orders/verify-pin-pdf.blade.php`)
   - **Purpose**: PIN verification page before generating/exporting purchase orders PDF
   - **Route**: `purchase-orders.verify-pdf-pin`
   - **Features**: Form to enter PIN before PDF generation

### 7. **Manager PIN Settings** (`resources/views/settings/manager-pin.blade.php`)
   - **Purpose**: Configure manager PIN and restricted actions
   - **Features**:
     - Set/change manager PIN (requires current PIN if PIN exists)
     - Configure which actions require PIN
     - View PIN configuration

### 8. **Manager PIN Logs** (`resources/views/settings/manager-pin-logs.blade.php`)
   - **Purpose**: View audit log of all manager PIN overrides
   - **Features**:
     - Filter by action type, user, date range
     - View PIN usage history
     - See last 4 digits of PIN used

---

## Middleware

### `app/Http/Middleware/RequireManagerPin.php`

**Purpose**: Middleware to require manager PIN for specific actions

**Usage**:
```php
Route::post('/some-action', [Controller::class, 'method'])
    ->middleware('require-manager-pin:ACTION_TYPE');
```

**Action Types** (from `ManagerPinOverride` model):
- `ACTION_DISCOUNT` - Discount override
- `ACTION_REFUND` - Refund authorization
- `ACTION_DELETE_ITEM` - Delete item from order
- `ACTION_PRICE_CHANGE` - Price change
- `ACTION_FORCE_CHECKOUT` - Force checkout
- `ACTION_OVERRIDE_LIMIT` - Override limit
- `ACTION_OTHER` - Other actions

**How it works**:
1. Checks if PIN is required for the action type
2. Validates PIN from request
3. Stores verified PIN in request for logging
4. Returns 403 if PIN is missing or invalid

**Note**: Currently not actively used in routes, but available for future use.

---

## Services

### `app/Services/ManagerPinService.php`

**Methods:**

1. **`verifyPin(string $pin): bool`** - Line 15
   - Verifies manager PIN against stored PIN
   - Supports both hashed and plain text PINs (for migration)
   - Returns `true` if PIN is valid, `false` otherwise

2. **`setPin(string $pin): void`** - Line 37
   - Sets/updates manager PIN
   - Automatically hashes the PIN using `Hash::make()`
   - Stores in `settings` table with key `manager_pin`

3. **`requiresPin(string $actionType): bool`** - Line 51
   - Checks if PIN is required for a specific action type
   - Reads restricted actions from settings
   - Returns `true` if action requires PIN

4. **`logOverride(...)`** - Line 67
   - Logs manager PIN override actions
   - Creates `ManagerPinOverride` record
   - Stores last 4 digits of PIN, action type, user info, IP, user agent

---

## Models

### `app/Models/ManagerPinOverride.php`

**Purpose**: Model to track manager PIN override actions

**Table**: `manager_pin_overrides`

**Fields**:
- `tenant_id` - Tenant identifier
- `action_type` - Type of action (discount, refund, etc.)
- `reference_type` - Type of related model (e.g., 'App\Models\SalesOrder')
- `reference_id` - ID of related model
- `user_id` - User who performed the action
- `manager_id` - Manager who authorized (usually same as user_id)
- `pin_used` - Last 4 digits of PIN used
- `reason` - Optional reason for override
- `old_values` - JSON of old values
- `new_values` - JSON of new values
- `ip_address` - IP address of request
- `user_agent` - User agent of request
- `created_at`, `updated_at` - Timestamps

**Constants**:
- `ACTION_DISCOUNT` - 'discount'
- `ACTION_REFUND` - 'refund'
- `ACTION_DELETE_ITEM` - 'delete_item'
- `ACTION_PRICE_CHANGE` - 'price_change'
- `ACTION_FORCE_CHECKOUT` - 'force_checkout'
- `ACTION_OVERRIDE_LIMIT` - 'override_limit'
- `ACTION_OTHER` - 'other'

**Static Methods**:
- `verifyPin(string $pin): bool` - Line 78
  - Verifies PIN (alternative to ManagerPinService)

**Static Methods (Factory)**:
- `createOverride(...)` - Line 58
  - Creates a new override log entry

---

## Commands

### `app/Console/Commands/SetManagerPin.php`

**Purpose**: Artisan command to set manager PIN from command line

**Usage**:
```bash
php artisan manager-pin:set
```

**Features**:
- Interactive prompt to set manager PIN
- Validates PIN (4-8 characters)
- Hashes PIN before storing
- Useful for initial setup or reset

---

## Database

### Migration: `database/migrations/tenant/2025_01_15_000002_create_manager_pin_overrides_table.php`

**Table**: `manager_pin_overrides`

**Columns**:
- `id` - Primary key
- `tenant_id` - Foreign key to tenants
- `action_type` - String (discount, refund, etc.)
- `reference_type` - String (model class name)
- `reference_id` - Big integer (model ID)
- `user_id` - Foreign key to users
- `manager_id` - Foreign key to users
- `pin_used` - String (last 4 digits)
- `reason` - Text (nullable)
- `old_values` - JSON (nullable)
- `new_values` - JSON (nullable)
- `ip_address` - String (nullable)
- `user_agent` - Text (nullable)
- `created_at`, `updated_at` - Timestamps

**Indexes**:
- `tenant_id`
- `action_type`
- `user_id`
- `created_at`

### Settings Table

**Key**: `manager_pin`
- Stores hashed manager PIN
- Type: `string`
- Category: `security`

**Key**: `manager_pin_restricted_actions`
- Stores array of action types that require PIN
- Type: `json`
- Category: `security`
- Default: `['discount', 'refund', 'delete_item', 'price_change', 'force_checkout']`

---

## Summary

### Pages/Views with PIN Protection:
1. ✅ **Income Page** (`/income`) - Client-side unlock, no reload
2. ✅ **Dashboard** (`/dashboard`) - Session-based, page reload
3. ✅ **Sales Orders Index** (`/sales-orders`) - Session-based, page reload
4. ✅ **COGS Report** (`/reports/cogs`) - Session-based, page reload
5. ✅ **Sales Orders PDF** (`/sales-orders/preview`, `/sales-orders/export`) - PIN required before generation
6. ✅ **Purchase Orders PDF** (`/purchase-orders/preview`, `/purchase-orders/export`) - PIN required before generation

### PIN Verification Routes:
1. `POST /dashboard/verify-pin` - Dashboard
2. `POST /sales-orders/verify-pin` - Sales Orders Index
3. `POST /income/verify-pin` - Income Page
4. `POST /sales-orders/verify-pdf-pin` - Sales Orders PDF
5. `POST /purchase-orders/verify-pdf-pin` - Purchase Orders PDF

### Settings & Management:
1. `GET /settings/manager-pin` - View settings
2. `PUT /settings/manager-pin` - Update PIN and settings
3. `GET /settings/manager-pin/logs` - View override logs

### Implementation Notes:
- **Income Page**: Uses client-side JavaScript unlocking (no page reload)
- **Other Pages**: Use session-based verification with page reload
- **PDF Generation**: Requires PIN verification before generating PDFs
- **PIN Storage**: Hashed using Laravel's `Hash::make()`
- **PIN Logging**: Only last 4 digits are stored for security
- **Auto-lock**: Income page auto-locks on page reload

---

## Future Enhancements

1. **Middleware Integration**: Currently `RequireManagerPin` middleware exists but is not actively used in routes. Could be integrated for API endpoints or specific actions.

2. **Session Timeout**: Could add session timeout for PIN verification (e.g., auto-lock after 30 minutes of inactivity).

3. **PIN Complexity**: Could enforce stronger PIN requirements (e.g., numeric only, minimum length).

4. **Multi-factor Authentication**: Could add additional security layers.

5. **PIN Reset**: Could add forgot PIN functionality with email verification.
