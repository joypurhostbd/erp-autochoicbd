# Tenant Seeder Commands Guide

## How to Use Tenant ID in Seeder Commands

### Step 1: List All Tenants to Get Tenant ID

```bash
php artisan tenants:list
```

**Output Example:**
```
Listing all tenants.
[Tenant] id: demo @ demo.localhost
[Tenant] id: demo_3 @ demo_3.localhost
[Tenant] id: demo_2 @ demo_2.localhost
```

The **tenant ID** is the value after `id:` (e.g., `demo`, `demo_3`, `demo_2`)

### ⚠️ Common error: "Target class [Database\Seeders\titan] does not exist"

If you run:
```bash
php artisan tenants:seed titan --class=Database\\Seeders\\PermissionSeeder   # ❌ WRONG
```
the first word (`titan`) is treated as the **seeder class name**, not the tenant. Use **`--tenants=`** instead:
```bash
php artisan tenants:seed --tenants=titan --class=Database\\Seeders\\PermissionSeeder   # ✅ CORRECT
```

---

## Step 2: Use Tenant ID in Commands

**Important:** Pass the tenant ID with the **`--tenants=`** option. Do **not** put the tenant ID as a positional argument (the first argument is the seeder class and will cause "Target class [Database\\Seeders\\titan] does not exist" if you use `tenants:seed titan --class=...`).

Replace `{tenant_id}` with the actual tenant ID from Step 1.

### Correct syntax:
```bash
php artisan tenants:seed --tenants={tenant_id} --class=Database\\Seeders\\PermissionSeeder
```

### Examples:

#### For tenant "demo":
```bash
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\PermissionSeeder
```

#### For tenant "titan":
```bash
php artisan tenants:seed --tenants=titan --class=Database\\Seeders\\PermissionSeeder
```

#### For tenant "demo_2":
```bash
php artisan tenants:seed --tenants=demo_2 --class=Database\\Seeders\\PermissionSeeder
```

#### For tenant "demo_3":
```bash
php artisan tenants:seed --tenants=demo_3 --class=Database\\Seeders\\PermissionSeeder
```

---

## One Command — Seed All

To run **all** tenant seeders (permissions, default data, receipt template, account groups, accounting data, loyalty settings) in one go:

```bash
php artisan tenants:seed --tenants=titan --class=Database\\Seeders\\TenantFullSeeder
```

Replace `titan` with your tenant ID from `php artisan tenants:list`. **Always use `--tenants=<id>`** — never put the tenant ID as the first word (e.g. `tenants:seed titan --class=...` is wrong and causes "Target class [Database\Seeders\titan] does not exist").

**Runs in order:** PermissionSeeder → TenantDatabaseSeeder → ReceiptTemplateSeeder → DefaultAccountGroupsSeeder → AccountingDataSeeder → LoyaltyPointsSettingsSeeder.

---

## Complete Tenant Seeding Commands

### 1. Seed Permissions and Roles
```bash
# Replace {tenant_id} with actual tenant ID (use --tenants=, not positional)
php artisan tenants:seed --tenants={tenant_id} --class=Database\\Seeders\\PermissionSeeder
```

**Examples:**
```bash
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\PermissionSeeder
php artisan tenants:seed --tenants=titan --class=Database\\Seeders\\PermissionSeeder
php artisan tenants:seed --tenants=demo_2 --class=Database\\Seeders\\PermissionSeeder
```

### 2. Seed Default Data (Warehouse, Products, Customers, etc.)
```bash
php artisan tenants:seed --tenants={tenant_id} --class=Database\\Seeders\\TenantDatabaseSeeder
```

**Examples:**
```bash
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\TenantDatabaseSeeder
php artisan tenants:seed --tenants=demo_2 --class=Database\\Seeders\\TenantDatabaseSeeder
```

### 3. Seed Receipt Template
```bash
php artisan tenants:seed --tenants={tenant_id} --class=Database\\Seeders\\ReceiptTemplateSeeder
```

**Examples:**
```bash
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\ReceiptTemplateSeeder
```

### 4. Seed Accounting Account Groups
```bash
php artisan tenants:seed --tenants={tenant_id} --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder
```

**Examples:**
```bash
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder
```

### 5. Seed Loyalty Points Settings
```bash
php artisan tenants:seed --tenants={tenant_id} --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder
```

**Examples:**
```bash
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder
```

---

## Seed All Tenant Data at Once

### Option 1: Using Tenant ID Variable (Linux/Mac)
```bash
# Set tenant ID
TENANT_ID="demo"

# Run all seeders
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\PermissionSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\TenantDatabaseSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\ReceiptTemplateSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder
```

### Option 2: Using Tenant ID Variable (Windows PowerShell)
```powershell
# Set tenant ID
$TENANT_ID = "demo"

# Run all seeders
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\PermissionSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\TenantDatabaseSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\ReceiptTemplateSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder
```

### Option 3: Direct Commands (Replace demo with your tenant ID)
```bash
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\PermissionSeeder
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\TenantDatabaseSeeder
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\ReceiptTemplateSeeder
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder
php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder
```

---

## Quick Reference Table

| Command | Tenant ID Placeholder | Example with "demo" |
|---------|---------------------|---------------------|
| List Tenants | N/A | `php artisan tenants:list` |
| Seed Permissions | `{tenant_id}` | `php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\PermissionSeeder` |
| Seed Default Data | `{tenant_id}` | `php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\TenantDatabaseSeeder` |
| Seed Receipt Template | `{tenant_id}` | `php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\ReceiptTemplateSeeder` |
| Seed Account Groups | `{tenant_id}` | `php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder` |
| Seed Loyalty Settings | `{tenant_id}` | `php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder` |

---

## Common Tenant IDs

Based on your current setup, you have these tenants:
- `demo` - Main demo tenant
- `demo_2` - Second demo tenant
- `demo_3` - Third demo tenant

---

## Troubleshooting

### Error: "Tenant not found"
- Make sure you're using the correct tenant ID
- List tenants first: `php artisan tenants:list`
- Tenant ID is case-sensitive

### Error: "Target class [Database\Seeders\titan] does not exist" (or similar with your tenant id)
- You passed the tenant ID as a positional argument. Use the **`--tenants=`** option instead.
- **Wrong:** `php artisan tenants:seed titan --class=Database\\Seeders\\PermissionSeeder`
- **Correct:** `php artisan tenants:seed --tenants=titan --class=Database\\Seeders\\PermissionSeeder`

### Error: "Class not found"
- Check the seeder class path
- Use double backslashes: `Database\\Seeders\\PermissionSeeder`
- For tenant-specific seeders: `Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder`

### Error: "Database connection failed"
- Ensure tenant database exists
- Run migrations first: `php artisan tenant:migrate-manual {tenant_id}`

---

## Batch Seeding Script

### For Linux/Mac (seed-all-tenants.sh)
```bash
#!/bin/bash

# Get all tenant IDs
TENANTS=$(php artisan tenants:list | grep "id:" | awk '{print $3}')

# Seed each tenant
for tenant_id in $TENANTS; do
    echo "Seeding tenant: $tenant_id"
    
    php artisan tenants:seed --tenants=$tenant_id --class=Database\\Seeders\\PermissionSeeder
    php artisan tenants:seed --tenants=$tenant_id --class=Database\\Seeders\\TenantDatabaseSeeder
    php artisan tenants:seed --tenants=$tenant_id --class=Database\\Seeders\\ReceiptTemplateSeeder
    php artisan tenants:seed --tenants=$tenant_id --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder
    php artisan tenants:seed --tenants=$tenant_id --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder
    
    echo "✅ Completed seeding for tenant: $tenant_id"
    echo ""
done
```

### For Windows PowerShell (seed-all-tenants.ps1)
```powershell
# Get all tenant IDs
$tenants = php artisan tenants:list | Select-String "id:" | ForEach-Object { ($_ -split '\s+')[2] }

# Seed each tenant
foreach ($tenant_id in $tenants) {
    Write-Host "Seeding tenant: $tenant_id" -ForegroundColor Green
    
    php artisan tenants:seed --tenants=$tenant_id --class=Database\\Seeders\\PermissionSeeder
    php artisan tenants:seed --tenants=$tenant_id --class=Database\\Seeders\\TenantDatabaseSeeder
    php artisan tenants:seed --tenants=$tenant_id --class=Database\\Seeders\\ReceiptTemplateSeeder
    php artisan tenants:seed --tenants=$tenant_id --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder
    php artisan tenants:seed --tenants=$tenant_id --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder
    
    Write-Host "✅ Completed seeding for tenant: $tenant_id" -ForegroundColor Green
    Write-Host ""
}
```

---

## Summary

**To add tenant ID to the command:**

1. **List tenants first:**
   ```bash
   php artisan tenants:list
   ```

2. **Copy the tenant ID** (the value after `id:`)

3. **Replace `{tenant_id}` in the command:**
   ```bash
   # Before
   php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\PermissionSeeder
   
   # After (example with "demo")
   php artisan tenants:seed --tenants=demo --class=Database\\Seeders\\PermissionSeeder
   ```

**Important Notes:**
- Tenant ID is case-sensitive
- Use double backslashes (`\\`) in class paths
- No quotes needed around tenant ID
- Tenant ID should match exactly what's shown in `tenants:list`
