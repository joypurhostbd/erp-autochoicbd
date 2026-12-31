# Admin User Credentials Guide

## Overview
This guide provides information about admin user credentials for accessing the POS system tenants.

## Super Admin (Central System)

**Access URL:** `http://127.0.0.1:8000/super-admin/login`

**Default Credentials:**
- **Email:** `admin@pos.local`
- **Password:** `password`

**Note:** Change the password after first login for security.

---

## Tenant Admin Users

### How to Find Admin Credentials

You can retrieve admin credentials using the artisan command:

```bash
# Get credentials for all tenants
php artisan admin:credentials

# Get credentials for a specific tenant
php artisan admin:credentials --tenant=demo1
```

### Current Tenants

#### 1. Demo1 Tenant
- **Login URL:** `http://demo1.localhost:8000/login`
- **Email:** `admin@admin.com`
- **Password:** *(Set during tenant creation - check tenant data or reset)*
- **Manager PIN:** Not set (can be set via settings)
- **Status:** ✅ Admin role assigned

#### 2. Demo2 Tenant
- **Login URL:** `http://demo2.localhost:8000/login`
- **Email:** `admin@admin.com`
- **Password:** *(Set during tenant creation - check tenant data or reset)*
- **Manager PIN:** `1234` ✅ (already set)
- **Status:** ✅ Admin role assigned

#### 3. Jewel Tenant
- **Login URL:** `http://jewel.localhost:8000/login`
- **Email:** Check using command above or tenant data
- **Password:** Check using command above or tenant data
- **Manager PIN:** ✅ Set (value is hashed and cannot be retrieved - reset if needed)

#### 4. Demo Tenant
- **Login URL:** `http://demo.localhost:8000/login`
- **Email:** Check using command above or tenant data
- **Password:** Check using command above or tenant data
- **Manager PIN:** Not set (can be set via settings)

---

## Setting Admin Credentials

### For New Tenants

When creating a new tenant via Super Admin panel:
1. Go to `http://127.0.0.1:8000/super-admin/tenants/create`
2. Fill in the tenant details
3. **Important:** Set the admin credentials:
   - Admin Name
   - Admin Email
   - Admin Password (minimum 8 characters)
   - Confirm Password
4. The admin user will be automatically created with admin role

### For Existing Tenants

#### Option 1: Update via Super Admin Panel
1. Go to `http://127.0.0.1:8000/super-admin/tenants`
2. Click on the tenant you want to update
3. Edit the admin credentials in the tenant settings
4. Save changes

#### Option 2: Use Artisan Command
```bash
php artisan tenant:create-admin --tenant={tenant_id} --email={email} --password={password} --name={name}
```

#### Option 3: Assign Admin Role to Existing User
```bash
php artisan user:assign-admin {user_id} --tenant={tenant_id}
```

---

## Setting Manager PIN

Manager PIN is used for override actions in the POS system (discounts, refunds, etc.).

### Set Manager PIN for a Tenant

```bash
php artisan manager-pin:set {pin} --tenant={tenant_id}
```

**Example:**
```bash
php artisan manager-pin:set 1234 --tenant=demo2
```

### Access Manager PIN Settings

1. Login to tenant dashboard
2. Go to Settings → Manager PIN
3. Set or update the manager PIN
4. Configure which actions require PIN

**Current Manager PINs:**
- **Demo2:** `1234` ✅

---

## Admin Role Permissions

Admin users have:
- ✅ Full access to all modules
- ✅ All permissions assigned automatically
- ✅ Can manage users, roles, and permissions
- ✅ Can access all reports and settings
- ✅ Can perform all system operations

---

## Troubleshooting

### Cannot Login to Tenant

1. **Check if user exists:**
   ```bash
   php artisan admin:credentials --tenant={tenant_id}
   ```

2. **Run PermissionSeeder to ensure roles exist:**
   ```bash
   php artisan tenants:seed --tenants={tenant_id} --class="Database\Seeders\PermissionSeeder"
   ```

3. **Create/Update admin user:**
   ```bash
   php artisan tenant:create-admin --tenant={tenant_id} --email={email} --password={password}
   ```

4. **Assign admin role:**
   ```bash
   php artisan user:assign-admin {user_id} --tenant={tenant_id}
   ```

### Admin Role Not Assigned

If admin user exists but doesn't have admin role:

```bash
# First, ensure permissions and roles are seeded
php artisan tenants:seed --tenants={tenant_id} --class="Database\Seeders\PermissionSeeder"

# Then assign admin role
php artisan user:assign-admin {user_id} --tenant={tenant_id}
```

### Forgot Admin Password

1. **Update via Super Admin Panel:**
   - Go to tenant settings
   - Update admin password
   - Save changes

2. **Or use command:**
   ```bash
   php artisan tenant:create-admin --tenant={tenant_id} --email={email} --password={new_password}
   ```

3. **Reset password for existing admin user:**
   ```bash
   # This will update the existing admin user's password
   php artisan tenant:create-admin --tenant=demo1 --email=admin@admin.com --password=newpassword123
   ```

---

## Security Best Practices

1. ✅ **Change default passwords** immediately after setup
2. ✅ **Use strong passwords** (minimum 8 characters, mix of letters, numbers, symbols)
3. ✅ **Set manager PIN** for sensitive operations
4. ✅ **Regularly review** user roles and permissions
5. ✅ **Keep credentials secure** and don't share publicly
6. ✅ **Use different passwords** for different tenants

---

## Quick Reference Commands

```bash
# Get admin credentials
php artisan admin:credentials
php artisan admin:credentials --tenant=demo1

# Create/Update admin user
php artisan tenant:create-admin --tenant=demo1 --email=admin@demo1.com --password=password123

# Assign admin role
php artisan user:assign-admin {user_id} --tenant=demo1

# Set manager PIN
php artisan manager-pin:set 1234 --tenant=demo1

# Seed permissions and roles
php artisan tenants:seed --tenants=demo1 --class="Database\Seeders\PermissionSeeder"
```

---

## Support

If you encounter any issues:
1. Check the logs: `storage/logs/laravel.log`
2. Verify tenant database exists and is accessible
3. Ensure migrations have been run
4. Check that permissions and roles are seeded

---

---

## Deployment Guides

### Localhost Development Setup

#### Prerequisites
- PHP 8.1 or higher
- Composer
- PostgreSQL or MySQL
- Node.js and NPM
- Git

#### Step 1: Clone/Download Project
```bash
cd /path/to/your/project
# Or if using git:
# git clone <repository-url>
```

#### Step 2: Install Dependencies
```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install
```

#### Step 3: Environment Configuration
1. Copy `.env.example` to `.env`:
   ```bash
   cp .env.example .env
   ```

2. Generate application key:
   ```bash
   php artisan key:generate
   ```

3. Configure database in `.env`:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=your_database
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

4. Configure tenancy in `.env`:
   ```env
   TENANCY_DATABASE_PREFIX=tenant_
   ```

#### Step 4: Database Setup
```bash
# Run migrations for central database
php artisan migrate

# Seed central database
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder
```

#### Step 5: Build Assets
```bash
# Development
npm run dev

# Production
npm run build
```

#### Step 6: Start Development Server
```bash
# Start Laravel server
php artisan serve

# In another terminal, start Vite (if using)
npm run dev
```

#### Step 7: Access Application
- **Super Admin:** `http://127.0.0.1:8000/super-admin/login`
- **Create Tenants:** `http://127.0.0.1:8000/super-admin/tenants/create`

#### Step 8: Create First Tenant
1. Login as Super Admin
2. Go to Tenants → Create New Tenant
3. Fill in tenant details:
   - Tenant ID: `demo1`
   - Domain: `demo1.localhost`
   - Admin Email: `admin@demo1.com`
   - Admin Password: `password123`
4. Save and tenant will be created automatically

#### Step 9: Configure Localhost Domains
Add to your `hosts` file:

**Windows:** `C:\Windows\System32\drivers\etc\hosts`
**Linux/Mac:** `/etc/hosts`

```
127.0.0.1 demo1.localhost
127.0.0.1 demo2.localhost
127.0.0.1 jewel.localhost
```

#### Step 10: Access Tenant
- **Tenant Login:** `http://demo1.localhost:8000/login`
- Use the admin credentials you set during tenant creation

---

### cPanel Production Deployment

#### Prerequisites
- cPanel hosting account
- PHP 8.1+ enabled
- PostgreSQL or MySQL database
- SSH access (recommended)
- Domain/subdomain configured

#### Step 1: Upload Files
1. **Via File Manager:**
   - Login to cPanel
   - Open File Manager
   - Navigate to `public_html` (or your domain folder)
   - Upload all project files (except `node_modules`, `vendor`, `.env`)

2. **Via FTP/SFTP:**
   ```bash
   # Using FileZilla or similar
   # Upload to: /home/username/public_html/
   ```

3. **Via SSH (Recommended):**
   ```bash
   # Connect via SSH
   ssh username@your-domain.com
   
   # Navigate to public_html
   cd public_html
   
   # Clone or upload files
   git clone <repository-url> .
   # Or use rsync/scp to upload files
   ```

#### Step 2: Set File Permissions
```bash
# Via SSH or File Manager
chmod -R 755 storage bootstrap/cache
chmod -R 755 public
chown -R username:username storage bootstrap/cache
```

#### Step 3: Install Dependencies
```bash
# Via SSH
cd public_html
composer install --optimize-autoloader --no-dev
npm install
npm run build
```

#### Step 4: Environment Configuration
1. Create `.env` file in root directory:
   ```bash
   cp .env.example .env
   ```

2. Edit `.env` with production settings:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.com
   
   DB_CONNECTION=pgsql
   DB_HOST=localhost
   DB_PORT=5432
   DB_DATABASE=cpanel_username_dbname
   DB_USERNAME=cpanel_username_dbuser
   DB_PASSWORD=your_database_password
   
   TENANCY_DATABASE_PREFIX=tenant_
   ```

3. Generate application key:
   ```bash
   php artisan key:generate
   ```

#### Step 5: Database Setup
1. **Create Central Database:**
   - Go to cPanel → MySQL Databases
   - Create new database: `username_pos_central`
   - Create database user and assign privileges
   - Update `.env` with credentials

2. **Run Migrations:**
   ```bash
   php artisan migrate --force
   php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force
   php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force
   ```

#### Step 6: Configure Document Root
1. **Option 1: Point to public folder (Recommended)**
   - In cPanel, go to **Domains** or **Subdomains**
   - Edit your domain/subdomain
   - Set Document Root to: `/home/username/public_html/public`
   - Save changes

2. **Option 2: Use .htaccess redirect**
   - Create `.htaccess` in `public_html`:
   ```apache
   <IfModule mod_rewrite.c>
       RewriteEngine On
       RewriteRule ^(.*)$ public/$1 [L]
   </IfModule>
   ```

#### Step 7: Configure PHP Settings
1. Go to cPanel → **Select PHP Version**
2. Set PHP version to 8.1 or higher
3. Enable required extensions:
   - `pdo_pgsql` or `pdo_mysql`
   - `openssl`
   - `mbstring`
   - `tokenizer`
   - `xml`
   - `ctype`
   - `json`
   - `bcmath`
   - `fileinfo`

#### Step 8: Configure Cron Jobs
1. Go to cPanel → **Cron Jobs**
2. Add cron job:
   ```bash
   * * * * * cd /home/username/public_html && php artisan schedule:run >> /dev/null 2>&1
   ```

#### Step 9: Set Up Queue Worker (If Using Queues)
1. Via SSH, create a screen session:
   ```bash
   screen -S queue
   cd public_html
   php artisan queue:work --tries=3
   # Press Ctrl+A then D to detach
   ```

2. Or use Supervisor (if available):
   - Configure supervisor to run `php artisan queue:work`

#### Step 10: SSL Certificate
1. Go to cPanel → **SSL/TLS Status**
2. Install Let's Encrypt SSL certificate
3. Force HTTPS in `.env`:
   ```env
   APP_URL=https://your-domain.com
   ```

#### Step 11: Create Production Tenant
1. Login to Super Admin: `https://your-domain.com/super-admin/login`
2. Create tenant with production domain:
   - Tenant ID: `main`
   - Domain: `your-domain.com` or `app.your-domain.com`
   - Admin credentials
3. Tenant database will be created automatically

#### Step 12: Optimize Application
```bash
# Cache configuration
php artisan config:cache

# Cache routes
php artisan route:cache

# Cache views
php artisan view:cache

# Optimize autoloader
composer dump-autoload --optimize
```

#### Step 13: Security Checklist
- ✅ Set `APP_DEBUG=false` in production
- ✅ Use strong database passwords
- ✅ Enable SSL/HTTPS
- ✅ Set proper file permissions (755 for directories, 644 for files)
- ✅ Protect `.env` file (should not be publicly accessible)
- ✅ Regularly update dependencies
- ✅ Enable firewall rules in cPanel
- ✅ Set up regular backups

#### Step 14: Backup Configuration
1. Go to cPanel → **Backup**
2. Set up automatic backups:
   - Full backups (weekly)
   - Database backups (daily)
3. Download backups regularly

---

### cPanel Multi-Domain Setup

If hosting multiple tenants on the same server:

#### Option 1: Subdomains
1. Create subdomain for each tenant in cPanel
2. Point each subdomain to same `public_html` folder
3. Configure document root to `/home/username/public_html/public`
4. Create tenant with subdomain as domain:
   - `tenant1.your-domain.com`
   - `tenant2.your-domain.com`

#### Option 2: Addon Domains
1. Go to cPanel → **Addon Domains**
2. Add each tenant domain
3. Point to same `public_html` folder
4. Create tenant with full domain

#### Option 3: Path-Based Tenancy
1. Configure application to use path-based tenancy
2. Access tenants via: `your-domain.com/tenant1`, `your-domain.com/tenant2`
3. Update tenancy configuration accordingly

---

### Troubleshooting Deployment

#### Localhost Issues

**Problem: Domain not resolving**
- Solution: Check `hosts` file entries
- Verify domain format: `tenant.localhost`

**Problem: Database connection error**
- Solution: Check `.env` database credentials
- Verify database exists and user has permissions

**Problem: 500 Internal Server Error**
- Solution: Check `storage/logs/laravel.log`
- Verify file permissions on `storage` and `bootstrap/cache`
- Clear cache: `php artisan cache:clear`

#### cPanel Issues

**Problem: 500 Internal Server Error**
- Solution: Check error logs in cPanel
- Verify file permissions
- Check PHP version and extensions
- Review `.env` configuration

**Problem: Database connection fails**
- Solution: Use `localhost` as DB_HOST (not 127.0.0.1)
- Verify database user has proper privileges
- Check database name format: `username_dbname`

**Problem: Tenant database not created**
- Solution: Verify database user has CREATE DATABASE privilege
- Check `TENANCY_DATABASE_PREFIX` in `.env`
- Review tenant creation logs

**Problem: Assets not loading**
- Solution: Run `npm run build` to compile assets
- Verify `public/build` folder exists
- Check file permissions on `public` folder

**Problem: Queue jobs not running**
- Solution: Set up cron job for scheduler
- Configure queue worker via Supervisor or screen
- Check queue connection in `.env`

---

### Post-Deployment Checklist

#### Localhost
- [ ] Application accessible at `http://127.0.0.1:8000`
- [ ] Super Admin login works
- [ ] Can create tenants
- [ ] Tenant domains resolve correctly
- [ ] Can login to tenant dashboard
- [ ] All modules accessible
- [ ] Database migrations completed
- [ ] Seeders run successfully

#### cPanel Production
- [ ] Application accessible via domain
- [ ] SSL certificate installed
- [ ] Super Admin login works
- [ ] Can create tenants
- [ ] Tenant domains/subdomains configured
- [ ] Database connections working
- [ ] File permissions correct
- [ ] Cron jobs configured
- [ ] Queue workers running (if applicable)
- [ ] Assets loading correctly
- [ ] Error logging configured
- [ ] Backups scheduled

---

**Last Updated:** 2025-12-12

