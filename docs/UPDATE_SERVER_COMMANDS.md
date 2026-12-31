# Server Update Commands

## Commands for server update (after pulling latest code)

When you pull recent work (e.g. after several days of changes) and **new tables or schema changes** are in the repo, run these in order on the server:

```bash
# 1. Go to project directory
cd /path/to/your/project

# 2. Pull latest code
git pull origin main

# 3. PHP dependencies
composer install --optimize-autoloader --no-dev

# 4. Node dependencies
npm install

# 5. Build frontend
npm run build

# 6. Central database (new/updated central tables)
php artisan migrate --force --database=central

# 7. Tenant databases (new/updated tenant tables: loans, banks, customer_refund_payouts, etc.)
php artisan tenants:migrate --force

# 8. Re-seed modules & permissions (when new modules/permissions are added)
php artisan db:seed --class=ModuleSeeder --force
php artisan db:seed --class=PlanModuleSeeder --force
php artisan tenants:seed --class=PermissionSeeder --force

# 9. Clear and recache
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**Optional – run migrations for one tenant only (e.g. demo):**
```bash
php artisan tenants:migrate --force --tenants=demo
```

**Optional – restart PHP/webserver:**
```bash
sudo systemctl restart php8.2-fpm
sudo systemctl reload nginx
```

---

## Quick Update Script

Use these commands to pull latest changes and update the server:

### Step 1: Navigate to Project Directory
```bash
cd /path/to/your/project
# Example: cd /home/webuzo/public_html/pos-2
# Or: cd /var/www/html/maccpro
```

### Step 2: Pull Latest Changes from Git
```bash
git pull origin main
# Or: git pull origin master
# Or: git pull origin <your-branch-name>
```

### Step 3: Install/Update PHP Dependencies
```bash
composer install --optimize-autoloader --no-dev
# For development: composer install
```

### Step 4: Install/Update Node Dependencies
```bash
npm install
```

### Step 5: Build Frontend Assets
```bash
npm run build
# For development: npm run dev
```

### Step 6: Run Database Migrations

**For Central Database:**
```bash
php artisan migrate --force --database=central
```

**For All Tenant Databases:**
```bash
php artisan tenants:migrate --force
```

**For Specific Tenant:**
```bash
php artisan tenant:migrate-manual {tenant_id}
# Example: php artisan tenant:migrate-manual demo
```

### Step 7: Clear and Cache Configuration
```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

# Then cache for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Step 8: Restart Services (if needed)
```bash
# Restart PHP-FPM
sudo systemctl restart php8.2-fpm
# Or: sudo systemctl restart php-fpm

# Restart Nginx
sudo systemctl restart nginx
# Or: sudo systemctl reload nginx

# Restart Queue Workers (if using Supervisor)
sudo supervisorctl restart all
# Or: sudo supervisorctl restart pos-queue:*
```

---

## Complete Update Script (All-in-One)

```bash
#!/bin/bash

# Navigate to project directory
cd /path/to/your/project

# Pull latest changes
echo "Pulling latest changes..."
git pull origin main

# Install PHP dependencies
echo "Installing PHP dependencies..."
composer install --optimize-autoloader --no-dev

# Install Node dependencies
echo "Installing Node dependencies..."
npm install

# Build assets
echo "Building frontend assets..."
npm run build

# Run migrations for central database
echo "Running central database migrations..."
php artisan migrate --force --database=central

# Run migrations for all tenants
echo "Running tenant database migrations..."
php artisan tenants:migrate --force

# Clear caches
echo "Clearing caches..."
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

# Cache for production
echo "Caching for production..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Restart services
echo "Restarting services..."
sudo systemctl restart php8.2-fpm
sudo systemctl reload nginx

echo "Update completed successfully!"
```

---

## Windows PowerShell Script

```powershell
# Navigate to project directory
cd C:\Users\Jp Asher\Documents\GitHub\maccpro

# Pull latest changes
Write-Host "Pulling latest changes..." -ForegroundColor Green
git pull origin main

# Install PHP dependencies
Write-Host "Installing PHP dependencies..." -ForegroundColor Green
composer install --optimize-autoloader --no-dev

# Install Node dependencies
Write-Host "Installing Node dependencies..." -ForegroundColor Green
npm install

# Build assets
Write-Host "Building frontend assets..." -ForegroundColor Green
npm run build

# Run migrations for central database
Write-Host "Running central database migrations..." -ForegroundColor Green
php artisan migrate --force --database=central

# Run migrations for all tenants
Write-Host "Running tenant database migrations..." -ForegroundColor Green
php artisan tenants:migrate --force

# Clear caches
Write-Host "Clearing caches..." -ForegroundColor Green
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

# Cache for production
Write-Host "Caching for production..." -ForegroundColor Green
php artisan config:cache
php artisan route:cache
php artisan view:cache

Write-Host "Update completed successfully!" -ForegroundColor Green
```

---

## Important Notes

1. **Backup Before Update**: Always backup your database and files before updating
   ```bash
   # Backup central database
   pg_dump -U username pos_central > backup_central_$(date +%Y%m%d).sql
   
   # Backup files
   tar -czf backup_$(date +%Y%m%d).tar.gz /path/to/project
   ```

2. **Check Migration Status**: Before running migrations, check what will be executed
   ```bash
   php artisan migrate:status --database=central
   php artisan tenants:migrate --pretend
   ```

3. **Test After Update**: Always test the application after updating
   - Check if the site loads correctly
   - Verify database connections
   - Test key functionalities

4. **Rollback if Needed**: If something goes wrong, you can rollback
   ```bash
   php artisan migrate:rollback --database=central
   git reset --hard HEAD~1  # Revert to previous commit
   ```

---

## Quick Commands Reference

```bash
# Pull and update (minimal)
git pull && composer install --no-dev && npm run build && php artisan migrate --force

# Full update with tenant migrations
git pull && composer install --no-dev && npm run build && php artisan migrate --force --database=central && php artisan tenants:migrate --force && php artisan config:cache && php artisan route:cache

# Clear everything and rebuild
php artisan optimize:clear && composer dump-autoload && npm run build && php artisan optimize
```

---

## Server deploy (first-time / full deploy)

Run these in order on the server. Replace `/path/to/your/project` with your project path (e.g. `/var/www/pos-2` or `/var/www/html/maccpro`).

### 1. Go to project directory
```bash
cd /path/to/your/project
```

### 2. Get code (if not already there)
```bash
git clone <your-repo-url> .
# or: git pull origin main
```

### 3. Install PHP dependencies
```bash
composer install --optimize-autoloader --no-dev
```

### 4. Install Node dependencies and build assets
```bash
npm install
npm run build
```

### 5. Environment
```bash
cp .env.example .env
# Edit .env: APP_KEY, APP_URL, DB_*, TENANCY_*, etc.
php artisan key:generate
```

### 6. Storage link
```bash
php artisan storage:link
```

### 7. Central database migrations
```bash
php artisan migrate --force --database=central
```

### 8. Seed central database (order matters)
```bash
# Modules first (required by PlanModuleSeeder)
php artisan db:seed --class=Database\\Seeders\\ModuleSeeder --force

# Plans and plan–module links
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force

# Super admin user (change password after first login)
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force
```

### 9. Tenant migrations (for existing tenants)
```bash
php artisan tenants:migrate --force
```

### 10. Permissions (Linux)
```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

### 11. Production cache
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 12. Restart services (adjust names for your system)
```bash
sudo systemctl restart php8.2-fpm
sudo systemctl reload nginx
# If using queue workers:
# sudo supervisorctl restart all
```

---

## One-liner: update existing deployment

After the first deploy, use this to pull and refresh the app (no seed, no key/gen):

```bash
cd /path/to/your/project && git pull origin main && composer install --optimize-autoloader --no-dev && npm install && npm run build && php artisan migrate --force --database=central && php artisan tenants:migrate --force && php artisan config:clear && php artisan route:clear && php artisan view:clear && php artisan cache:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
```



php artisan migrate --force --database=central
php artisan tenants:migrate --force

php artisan migrate --force
php artisan tenants:migrate --force