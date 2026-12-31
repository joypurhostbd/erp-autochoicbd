# Production Deployment & Update Guide (Webuzo / VPS)

**Target Environment:** Webuzo / Ubuntu / AlmaLinux  
**Application:** MaccPro Multi-Tenant ERP  
**Path:** `/home/webuzo/public_html/pos` (or your domain root)

---

## 1. First-Time Full Deployment

### Step 1: Project Directory & Environment
```bash
# 1. Navigate to domain directory
cd /home/webuzo/public_html/pos

# 2. Configure Environment file
cp .env.example .env
nano .env   # Update APP_URL, DB_*, TENANCY_*, MAIL_*

# 3. Generate Application Key & Storage Symlink
php artisan key:generate
php artisan storage:link
```

---

### Step 2: Dependencies & Asset Build
```bash
# 1. Install PHP Composer dependencies (Production)
composer install --optimize-autoloader --no-dev

# 2. Install Node packages and compile production assets
npm install
npm run build
```

---

### Step 3: Central Database Migrations & Seeders
> **IMPORTANT:** Seeder order is strictly required — `ModuleSeeder` must run before `PlanModuleSeeder`.

```bash
# 1. Central database migrations
php artisan migrate --force --database=central

# 2. Seed Module catalog (creates all 50 ERP modules)
php artisan db:seed --class=Database\\Seeders\\ModuleSeeder --force

# 3. Seed Subscription Plans & Plan-Module links
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force

# 4. Seed Super-Admin credentials
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force
```

---

### Step 4: Tenant Database Migrations & Permissions (For Existing Tenants)
```bash
# 1. Run migrations across all tenant databases
php artisan tenants:migrate --force

# 2. Seed tenant roles & permissions across all tenant databases
php artisan tenants:seed --class=Database\\Seeders\\PermissionSeeder --force
```
*(Note: Newly created tenants will automatically run migrations and seeders upon creation via the Super-Admin panel.)*

---

### Step 5: Directory Permissions & Ownership (Linux)
```bash
# Set appropriate ownership and permissions for Webuzo / Webserver
sudo chown -R webuzo:webuzo storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

---

### Step 6: Production Optimization & Cache
```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

### Step 7: Restart Services
```bash
# Restart PHP-FPM (adjust version if needed)
sudo systemctl restart php8.2-fpm || sudo systemctl restart php-fpm

# Reload Nginx / Webuzo Web Server
sudo systemctl reload nginx
```

---

## 2. Server Update Workflow (After Git Pull)

Whenever you pull the latest code updates on the server, execute this standard sequence:

```bash
# 1. Go to project directory & pull latest code
cd /home/webuzo/public_html/pos
git pull origin main

# 2. Update dependencies & rebuild frontend assets
composer install --optimize-autoloader --no-dev
npm install && npm run build

# 3. Run Central & Tenant Migrations
php artisan migrate --force --database=central
php artisan tenants:migrate --force

# 4. Re-seed modules & permissions (preserves plan links & assigns new permissions)
php artisan db:seed --class=Database\\Seeders\\ModuleSeeder --force
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force
php artisan tenants:seed --class=Database\\Seeders\\PermissionSeeder --force

# 5. Rebuild Production Cache
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 6. Reload PHP-FPM
sudo systemctl restart php8.2-fpm || sudo systemctl restart php-fpm
```

---

## 3. Quick Copy-Paste One-Liner (Server Update)

```bash
cd /home/webuzo/public_html/pos && git pull origin main && composer install --optimize-autoloader --no-dev && npm install && npm run build && php artisan migrate --force --database=central && php artisan tenants:migrate --force && php artisan db:seed --class=Database\\Seeders\\ModuleSeeder --force && php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force && php artisan tenants:seed --class=Database\\Seeders\\PermissionSeeder --force && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
```
