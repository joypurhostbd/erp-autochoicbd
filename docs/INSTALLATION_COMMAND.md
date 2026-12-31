# 1. Update application code

```bash
    git pull origin production
```

# 2. Install PHP dependencies

```bash
    composer install --no-dev --optimize-autoloader
```

# 3. Install frontend dependencies

```bash
    npm ci
```

# 4. Build frontend assets

```bash
    npm run build
```

# 5. Clear old caches

```bash
    php artisan optimize:clear
```

# 6. Run database migrations

```bash
    php artisan migrate --force
```

# 7. Run required seeders

```bash
    # Central seeders (ModuleSeeder first, then PlanModuleSeeder, then SuperAdminSeeder)
    php artisan db:seed --class="Database\\Seeders\\ModuleSeeder" --force
    php artisan db:seed --class="Database\\Seeders\\PlanModuleSeeder" --force
    php artisan db:seed --class="Database\\Seeders\\SuperAdminSeeder" --force

    # Tenant migrations & permissions for existing tenants
    php artisan tenants:migrate --force
    php artisan tenants:seed --class="Database\\Seeders\\PermissionSeeder" --force
```

# 8. Rebuild production caches

```bash
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan event:cache
```

# 9. Optimize application

```bash
    php artisan optimize
```
