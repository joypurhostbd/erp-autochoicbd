# Database Structure Guide

## Commands to Check Database Structure

### Main/Central Database Structure

#### PostgreSQL - List All Tables
```bash
# Connect to PostgreSQL
psql -U pos_user -d pos_central

# List all tables
\dt

# Or using SQL
SELECT table_name 
FROM information_schema.tables 
WHERE table_schema = 'public' 
ORDER BY table_name;
```

#### PostgreSQL - Get Table Structure
```bash
# Describe a specific table
\d table_name

# Or using SQL
SELECT 
    column_name,
    data_type,
    character_maximum_length,
    is_nullable,
    column_default
FROM information_schema.columns
WHERE table_name = 'table_name'
ORDER BY ordinal_position;
```

#### PostgreSQL - Get All Tables with Column Count
```bash
SELECT 
    t.table_name,
    COUNT(c.column_name) as column_count
FROM information_schema.tables t
LEFT JOIN information_schema.columns c ON t.table_name = c.table_name
WHERE t.table_schema = 'public'
GROUP BY t.table_name
ORDER BY t.table_name;
```

#### PostgreSQL - Export Schema
```bash
# Export schema only (no data)
pg_dump -U pos_user -d pos_central --schema-only > central_schema.sql

# Export full structure with data
pg_dump -U pos_user -d pos_central > central_full.sql
```

---

### Tenant Database Structure

#### List All Tenant Databases
```bash
# Using Laravel Artisan
php artisan tenants:list

# Or directly in PostgreSQL
psql -U pos_user -d postgres -c "SELECT datname FROM pg_database WHERE datname LIKE 'tenant%';"
```

#### Check Specific Tenant Database Structure
```bash
# Replace 'tenant_demo' with actual tenant database name
psql -U pos_user -d tenant_demo

# List all tables
\dt

# Get table structure
\d table_name
```

#### Get Tenant Database Structure via Artisan
```bash
# Run migrations status for a tenant
php artisan tenants:migrate --tenant=demo --pretend

# Or check migration status
php artisan migrate:status --database=tenant
```

---

## Laravel Artisan Commands

### Check Migration Status

#### Central Database
```bash
php artisan migrate:status --database=central
```

#### Tenant Database
```bash
# For specific tenant
php artisan tenant:migrate-manual demo --pretend

# Or check all tenant migrations
php artisan tenants:migrate --pretend
```

### Generate Database Schema Documentation
```bash
# Install doctrine/dbal if not already installed
composer require doctrine/dbal

# Generate schema documentation
php artisan schema:dump
```

---

## Quick Database Structure Check Script

### PHP Script to Check Database Structure

Create a file `check_db_structure.php`:

```php
<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== CENTRAL DATABASE STRUCTURE ===\n\n";

// Central Database Tables
try {
    $centralTables = DB::connection('central')->select("
        SELECT table_name 
        FROM information_schema.tables 
        WHERE table_schema = 'public' 
        ORDER BY table_name
    ");
    
    echo "Central Database Tables:\n";
    echo str_repeat("-", 50) . "\n";
    foreach ($centralTables as $table) {
        $tableName = $table->table_name;
        $columns = DB::connection('central')->select("
            SELECT column_name, data_type, is_nullable
            FROM information_schema.columns
            WHERE table_name = ?
            ORDER BY ordinal_position
        ", [$tableName]);
        
        echo "\nTable: {$tableName}\n";
        echo "Columns (" . count($columns) . "):\n";
        foreach ($columns as $column) {
            $nullable = $column->is_nullable === 'YES' ? 'NULL' : 'NOT NULL';
            echo "  - {$column->column_name} ({$column->data_type}) {$nullable}\n";
        }
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n\n=== TENANT DATABASES STRUCTURE ===\n\n";

// Get all tenants
try {
    $tenants = \App\Models\Tenant::all();
    
    foreach ($tenants as $tenant) {
        echo "\nTenant: {$tenant->id}\n";
        echo str_repeat("-", 50) . "\n";
        
        $tenant->run(function () use ($tenant) {
            try {
                $tables = DB::select("
                    SELECT table_name 
                    FROM information_schema.tables 
                    WHERE table_schema = 'public' 
                    ORDER BY table_name
                ");
                
                echo "Tables (" . count($tables) . "):\n";
                foreach ($tables as $table) {
                    $tableName = $table->table_name;
                    $columns = DB::select("
                        SELECT column_name, data_type, is_nullable
                        FROM information_schema.columns
                        WHERE table_name = ?
                        ORDER BY ordinal_position
                    ", [$tableName]);
                    
                    echo "  - {$tableName} (" . count($columns) . " columns)\n";
                }
            } catch (\Exception $e) {
                echo "Error accessing tenant database: " . $e->getMessage() . "\n";
            }
        });
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n";
```

Run with:
```bash
php check_db_structure.php
```

---

## SQL Queries for Database Structure

### Get All Tables with Row Counts (Central)
```sql
SELECT 
    schemaname,
    tablename,
    pg_size_pretty(pg_total_relation_size(schemaname||'.'||tablename)) AS size,
    (SELECT COUNT(*) FROM information_schema.columns WHERE table_name = tablename) AS column_count
FROM pg_tables
WHERE schemaname = 'public'
ORDER BY tablename;
```

### Get All Tables with Row Counts (Tenant)
```sql
-- Run this in each tenant database
SELECT 
    schemaname,
    tablename,
    pg_size_pretty(pg_total_relation_size(schemaname||'.'||tablename)) AS size,
    (SELECT COUNT(*) FROM information_schema.columns WHERE table_name = tablename) AS column_count
FROM pg_tables
WHERE schemaname = 'public'
ORDER BY tablename;
```

### Get Foreign Key Relationships
```sql
SELECT
    tc.table_name, 
    kcu.column_name, 
    ccu.table_name AS foreign_table_name,
    ccu.column_name AS foreign_column_name 
FROM information_schema.table_constraints AS tc 
JOIN information_schema.key_column_usage AS kcu
    ON tc.constraint_name = kcu.constraint_name
JOIN information_schema.constraint_column_usage AS ccu
    ON ccu.constraint_name = tc.constraint_name
WHERE tc.constraint_type = 'FOREIGN KEY'
ORDER BY tc.table_name;
```

### Get Indexes
```sql
SELECT
    tablename,
    indexname,
    indexdef
FROM pg_indexes
WHERE schemaname = 'public'
ORDER BY tablename, indexname;
```

---

## Artisan Command to Check Database Structure

### Create Custom Artisan Command

```bash
php artisan make:command CheckDatabaseStructure
```

Then edit `app/Console/Commands/CheckDatabaseStructure.php`:

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Tenant;

class CheckDatabaseStructure extends Command
{
    protected $signature = 'db:structure {--tenant= : Check specific tenant} {--central : Check central database only}';
    protected $description = 'Display database structure for central and tenant databases';

    public function handle()
    {
        if ($this->option('central')) {
            $this->checkCentral();
            return;
        }

        if ($tenantId = $this->option('tenant')) {
            $this->checkTenant($tenantId);
            return;
        }

        $this->checkCentral();
        $this->newLine();
        $this->checkAllTenants();
    }

    private function checkCentral()
    {
        $this->info('=== CENTRAL DATABASE STRUCTURE ===');
        
        try {
            $tables = DB::connection('central')->select("
                SELECT table_name 
                FROM information_schema.tables 
                WHERE table_schema = 'public' 
                ORDER BY table_name
            ");

            $this->table(['Table Name', 'Columns'], 
                collect($tables)->map(function ($table) {
                    $tableName = $table->table_name;
                    $columns = DB::connection('central')->select("
                        SELECT COUNT(*) as count
                        FROM information_schema.columns
                        WHERE table_name = ?
                    ", [$tableName]);
                    
                    return [
                        $tableName,
                        $columns[0]->count ?? 0
                    ];
                })->toArray()
            );
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
        }
    }

    private function checkTenant($tenantId)
    {
        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            $this->error("Tenant '{$tenantId}' not found");
            return;
        }

        $this->info("=== TENANT DATABASE: {$tenant->id} ===");
        
        $tenant->run(function () use ($tenant) {
            try {
                $tables = DB::select("
                    SELECT table_name 
                    FROM information_schema.tables 
                    WHERE table_schema = 'public' 
                    ORDER BY table_name
                ");

                $this->table(['Table Name', 'Columns'], 
                    collect($tables)->map(function ($table) {
                        $tableName = $table->table_name;
                        $columns = DB::select("
                            SELECT COUNT(*) as count
                            FROM information_schema.columns
                            WHERE table_name = ?
                        ", [$tableName]);
                        
                        return [
                            $tableName,
                            $columns[0]->count ?? 0
                        ];
                    })->toArray()
                );
            } catch (\Exception $e) {
                $this->error('Error: ' . $e->getMessage());
            }
        });
    }

    private function checkAllTenants()
    {
        $tenants = Tenant::all();
        
        foreach ($tenants as $tenant) {
            $this->checkTenant($tenant->id);
            $this->newLine();
        }
    }
}
```

### Usage:
```bash
# Check central database only
php artisan db:structure --central

# Check specific tenant
php artisan db:structure --tenant=demo

# Check all databases
php artisan db:structure
```

---

## Quick Reference Commands

### PostgreSQL Direct Access
```bash
# Central DB
psql -U pos_user -d pos_central

# Tenant DB (replace demo with tenant ID)
psql -U pos_user -d tenant_demo
```

### Laravel Tinker
```bash
php artisan tinker

# In tinker:
DB::connection('central')->select('SELECT table_name FROM information_schema.tables WHERE table_schema = \'public\'');
```

### Export Database Structure
```bash
# Central
pg_dump -U pos_user -d pos_central --schema-only > central_structure.sql

# Tenant
pg_dump -U pos_user -d tenant_demo --schema-only > tenant_demo_structure.sql
```

---

## Common Tables

### Central Database Tables (Typical)
- `tenants` - Tenant information
- `plans` - Subscription plans
- `modules` - Available modules
- `plan_module` - Plan-module relationships
- `migrations` - Migration history
- `password_reset_tokens` - Password resets
- `personal_access_tokens` - API tokens

### Tenant Database Tables (Typical)
- `users` - Tenant users
- `products` - Products
- `customers` - Customers
- `suppliers` - Suppliers
- `warehouses` - Warehouses
- `sales_orders` - Sales orders
- `purchase_orders` - Purchase orders
- `stock_ledgers` - Stock transactions
- `settings` - Tenant settings
- `migrations` - Migration history
- And many more based on enabled modules...
