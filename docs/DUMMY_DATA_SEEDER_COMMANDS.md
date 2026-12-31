# Dummy Data Seeder Commands Guide

## Quick Start - Seed Indra Tenant

### Single Command (Recommended)
```bash
php artisan tenants:seed --tenants=indra --class="Database\Seeders\DummyDataSeeder"
```

**What this does:**
- Seeds permissions and roles (via PermissionSeeder)
- Creates 7 users with different roles (admin, manager, cashier)
- Creates 2 warehouses
- Creates 6 categories
- Creates 19 products
- Creates 4 suppliers
- Creates 6 customers
- Creates 3 coupons
- Creates expense categories and expenses
- Creates capital amounts
- Creates purchase orders with stock transactions
- Creates sales orders with stock transactions and payments
- Creates incomes

---

## Complete Seeding Sequence

If you want to seed everything from scratch for the indra tenant:

### Step 1: Run Migrations (if not already done)
```bash
php artisan tenant:migrate-manual indra
```

### Step 2: Seed Dummy Data (includes permissions, roles, users, and all data)
```bash
php artisan tenants:seed --tenants=indra --class="Database\Seeders\DummyDataSeeder"
```

**That's it!** The DummyDataSeeder automatically calls PermissionSeeder internally, so you don't need to run it separately.

---

## For Other Tenants

Replace `indra` with your tenant ID:

```bash
# List all tenants first
php artisan tenants:list

# Then seed with the tenant ID
php artisan tenants:seed --tenants={tenant_id} --class="Database\Seeders\DummyDataSeeder"
```

### Examples:
```bash
# For tenant "demo"
php artisan tenants:seed --tenants=demo --class="Database\Seeders\DummyDataSeeder"

# For tenant "test"
php artisan tenants:seed --tenants=test --class="Database\Seeders\DummyDataSeeder"
```

---

## Windows PowerShell Commands

### For Indra Tenant:
```powershell
php artisan tenants:seed --tenants=indra --class="Database\Seeders\DummyDataSeeder"
```

### For Multiple Tenants:
```powershell
# Seed indra
php artisan tenants:seed --tenants=indra --class="Database\Seeders\DummyDataSeeder"

# Seed demo
php artisan tenants:seed --tenants=demo --class="Database\Seeders\DummyDataSeeder"
```

---

## Linux/Mac Commands

### For Indra Tenant:
```bash
php artisan tenants:seed --tenants=indra --class="Database\Seeders\DummyDataSeeder"
```

### For Multiple Tenants:
```bash
# Seed indra
php artisan tenants:seed --tenants=indra --class="Database\Seeders\DummyDataSeeder"

# Seed demo
php artisan tenants:seed --tenants=demo --class="Database\Seeders\DummyDataSeeder"
```

---

## What Gets Created

### Users (7 total):
1. **admin@indra.com** - Administrator role (password: `password`)
2. **manager@indra.com** - Manager role (password: `password`)
3. **cashier@indra.com** - Cashier role (password: `password`)
4. **sales.manager@indra.com** - Manager role (password: `password`)
5. **inventory.manager@indra.com** - Manager role (password: `password`)
6. **cashier1@indra.com** - Cashier role (password: `password`)
7. **cashier2@indra.com** - Cashier role (password: `password`)

### Roles (3):
- **Administrator** - Full system access
- **Manager** - Can manage sales, inventory, reports
- **Cashier** - Can process sales and handle cash register

### Permissions (59):
All system permissions including products, sales, inventory, customers, etc.

### Data:
- 2 Warehouses
- 6 Categories
- 19 Products
- 4 Suppliers
- 6 Customers
- 3 Coupons
- 6 Expense Categories
- 5 Expenses
- 3 Capital Amounts
- 8 Purchase Orders (with items and stock IN)
- 15 Sales Orders (with items, stock OUT, and payments)
- 19+ Payments
- 3 Incomes
- Stock Ledger entries for all transactions

---

## Re-running the Seeder

The seeder uses `updateOrCreate` methods, so it's **safe to run multiple times**. It will:
- Update existing records if they exist
- Create new records if they don't exist
- Not create duplicates

### To Re-seed:
```bash
php artisan tenants:seed --tenants=indra --class="Database\Seeders\DummyDataSeeder"
```

---

## Troubleshooting

### Error: "Target class does not exist"
**Solution:** Make sure you're using quotes around the class path:
```bash
# ✅ Correct
php artisan tenants:seed --tenants=indra --class="Database\Seeders\DummyDataSeeder"

# ❌ Wrong
php artisan tenants:seed --tenants=indra --class=Database\Seeders\DummyDataSeeder
```

### Error: "Tenant not found"
**Solution:** Check tenant exists:
```bash
php artisan tenants:list
```

### Error: "Migrations pending"
**Solution:** Run migrations first:
```bash
php artisan tenant:migrate-manual indra
```

### Error: "Duplicate key violation"
**Solution:** The seeder handles this automatically with `updateOrCreate`. If you still get errors, you may need to clear existing data first (use with caution):
```bash
# ⚠️ WARNING: This will delete all data!
# Only use if you want to start completely fresh
```

---

## Quick Reference

### Most Common Command:
```bash
php artisan tenants:seed --tenants=indra --class="Database\Seeders\DummyDataSeeder"
```

### Check What Was Created:
After seeding, you can verify by logging into the tenant:
- URL: `http://indra.localhost:8000` (or your configured domain)
- Login with: `admin@indra.com` / `password`

---

## Batch Seeding Multiple Tenants

### Windows PowerShell Script:
```powershell
$tenants = @("indra", "demo", "test")

foreach ($tenant in $tenants) {
    Write-Host "Seeding tenant: $tenant" -ForegroundColor Green
    php artisan tenants:seed --tenants=$tenant --class="Database\Seeders\DummyDataSeeder"
    Write-Host "✅ Completed: $tenant" -ForegroundColor Green
    Write-Host ""
}
```

### Linux/Mac Bash Script:
```bash
#!/bin/bash
tenants=("indra" "demo" "test")

for tenant in "${tenants[@]}"; do
    echo "Seeding tenant: $tenant"
    php artisan tenants:seed --tenants=$tenant --class="Database\Seeders\DummyDataSeeder"
    echo "✅ Completed: $tenant"
    echo ""
done
```

---

## Summary

**Main Command:**
```bash
php artisan tenants:seed --tenants=indra --class="Database\Seeders\DummyDataSeeder"
```

**All users password:** `password`

**Access:** `http://indra.localhost:8000` (or your configured domain)
