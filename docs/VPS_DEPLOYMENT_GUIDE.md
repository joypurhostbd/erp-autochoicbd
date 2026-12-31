# VPS Deployment Guide - POS-2 Multi-Tenant System

## 📋 Prerequisites

### Server Requirements
- **OS**: Ubuntu 20.04+ / Debian 11+ / CentOS 8+
- **RAM**: Minimum 2GB (4GB+ recommended)
- **Storage**: 20GB+ free space
- **PHP**: 8.2 or higher
- **Database**: PostgreSQL 12+ or MySQL 8.0+
- **Web Server**: Nginx (recommended) or Apache
- **Node.js**: 18+ (for asset compilation)
- **Composer**: Latest version
- **SSL Certificate**: Let's Encrypt (free)

### Domain Setup
- Domain or subdomain pointing to VPS IP
- DNS A record configured
- Port 80 and 443 open

---

## 🚀 Step-by-Step Deployment

### Step 1: Server Initial Setup

#### Update System
```bash
sudo apt update && sudo apt upgrade -y
```

#### Create Non-Root User (if needed)
```bash
adduser posadmin
usermod -aG sudo posadmin
su - posadmin
```

---

### Step 2: Install Required Software

#### Install PHP 8.2+
```bash
sudo apt install -y software-properties-common
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.2 php8.2-fpm php8.2-cli php8.2-common \
    php8.2-mysql php8.2-pgsql php8.2-zip php8.2-gd php8.2-mbstring \
    php8.2-curl php8.2-xml php8.2-bcmath php8.2-tokenizer \
    php8.2-fileinfo php8.2-opcache php8.2-readline
```

#### Install PostgreSQL
```bash
sudo apt install -y postgresql postgresql-contrib
sudo systemctl start postgresql
sudo systemctl enable postgresql
```

#### Install Nginx
```bash
sudo apt install -y nginx
sudo systemctl start nginx
sudo systemctl enable nginx
```

#### Install Node.js 18+
```bash
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt install -y nodejs
```

#### Install Composer
```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer
```

#### Install Git
```bash
sudo apt install -y git
```

---

### Step 3: Database Setup

#### Create PostgreSQL Database and User
```bash
sudo -u postgres psql

# In PostgreSQL prompt:
CREATE DATABASE pos_central;
CREATE USER pos_user WITH PASSWORD 'your_secure_password';
ALTER ROLE pos_user SET client_encoding TO 'utf8';
ALTER ROLE pos_user SET default_transaction_isolation TO 'read committed';
ALTER ROLE pos_user SET timezone TO 'UTC';
GRANT ALL PRIVILEGES ON DATABASE pos_central TO pos_user;
\q
```

**Note**: Replace `your_secure_password` with a strong password.

---

### Step 4: Deploy Application

#### Clone or Upload Project
```bash
# Option 1: Clone from Git
cd /var/www
sudo git clone <your-repository-url> pos-2
sudo chown -R $USER:$USER pos-2
cd pos-2

# Option 2: Upload via SCP/SFTP
# Upload files to /var/www/pos-2
```

#### Set Permissions
```bash
cd /var/www/pos-2
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
sudo chmod -R 755 public
```

---

### Step 5: Install Dependencies

#### Install PHP Dependencies
```bash
cd /var/www/pos-2
composer install --optimize-autoloader --no-dev
```

#### Install Node Dependencies and Build Assets
```bash
npm install
npm run build
```

---

### Step 6: Environment Configuration

#### Create .env File
```bash
cp .env.example .env
nano .env
```

#### Configure .env File
```env
APP_NAME="POS-2"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://your-domain.com

LOG_CHANNEL=stack
LOG_LEVEL=error

# Database Configuration
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=pos_central
DB_USERNAME=pos_user
DB_PASSWORD=your_secure_password

# Tenancy Configuration
TENANCY_DATABASE_PREFIX=tenant

# Session & Cache
SESSION_DRIVER=file
CACHE_DRIVER=file
QUEUE_CONNECTION=database

# Mail Configuration (Optional)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="noreply@your-domain.com"
MAIL_FROM_NAME="${APP_NAME}"

# Payment Gateways (Configure via Settings page)
BKASH_SANDBOX=true
BKASH_APP_KEY=
BKASH_APP_SECRET=
BKASH_USERNAME=
BKASH_PASSWORD=

PIPRAPAY_SANDBOX=true
PIPRAPAY_API_KEY=
PIPRAPAY_API_SECRET=

UDDOKTAPAY_SANDBOX=true
UDDOKTAPAY_API_KEY=
```

#### Generate Application Key
```bash
php artisan key:generate
```

---

### Step 7: Database Migration & Seeding

#### Run Migrations
```bash
php artisan migrate --force
```

#### Seed Central Database (Step by Step)

**Step 7.1: Seed Super Admin User**
```bash
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force
```
**What this does:**
- Creates super admin user
- Email: `admin@pos.local`
- Password: `password`
- ⚠️ **Important**: Change password after first login!

**Step 7.2: Seed Plans and Modules**
```bash
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force
```
**What this does:**
- Creates subscription plans (Basic, Pro, Enterprise)
- Creates system modules (POS, Inventory, Sales, Customers, Reports, etc.)
- Links modules to plans

**Step 7.3: Verify Central Database Seeding**
```bash
# Check if super admin was created
php artisan tinker
# Then run: \App\Models\User::where('is_super_admin', true)->first();

# Check if plans were created
# Then run: \App\Models\Plan::count();
# Exit: exit
```

#### Seed Tenant Database (When Creating Tenants)

**Note:** Tenant seeders run automatically when you create a tenant via Super Admin panel. However, if you need to manually seed a tenant database, use these commands:

**For a specific tenant (replace `tenant_id` with actual tenant ID):**
```bash
# First, set tenant context
php artisan tenants:list  # List all tenants to get tenant ID

# Then seed tenant database (example for tenant 'demo1')
php artisan tenants:seed demo1 --class=Database\\Seeders\\TenantDatabaseSeeder
```

**Tenant Seeders (run in order):**

**Step 7.4: Seed Tenant Permissions and Roles**
```bash
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\PermissionSeeder
```
**What this does:**
- Creates all system permissions (products, sales, inventory, customers, etc.)
- Creates default roles (Admin, Manager, Cashier)
- Assigns permissions to roles
- Assigns admin role to all existing tenant users

**Step 7.5: Seed Tenant Default Data**
```bash
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\TenantDatabaseSeeder
```
**What this does:**
- Creates default warehouse (Main Warehouse)
- Creates sample categories (Electronics, Clothing, Food & Beverages)
- Creates sample products (6 products with inventory)
- Creates sample suppliers (2 suppliers)
- Creates sample customers (3 customers with loyalty points)
- Creates sample coupons (2 coupons)

**Step 7.6: Seed Receipt Template**
```bash
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\ReceiptTemplateSeeder
```
**What this does:**
- Creates default receipt template
- Configures receipt header, body, and footer
- Sets up QR code and logo display options

**Step 7.7: Seed Accounting Data (Optional)**
```bash
# Seed default account groups
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder

# Seed accounting data
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\tenant\\AccountingDataSeeder
```
**What this does:**
- Creates default account groups for accounting
- Sets up chart of accounts structure
- Creates initial accounting data

**Step 7.8: Seed Loyalty Points Settings (Optional)**
```bash
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder
```
**What this does:**
- Configures loyalty points earning rate
- Configures loyalty points redemption rate
- Sets up loyalty points system settings

#### Complete Seeding (All at Once)

**For Central Database:**
```bash
# Run all central seeders in sequence
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force
```

**For Tenant Database (after tenant creation):**
```bash
# Replace {tenant_id} with actual tenant ID
TENANT_ID="your_tenant_id"

php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\PermissionSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\TenantDatabaseSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\ReceiptTemplateSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\tenant\\AccountingDataSeeder
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder
```

#### Verify Seeding Results

**Check Central Database:**
```bash
php artisan tinker
```
```php
// Check super admin
\App\Models\User::where('is_super_admin', true)->count();
// Should return: 1

// Check plans
\App\Models\Plan::count();
// Should return: 3 (Basic, Pro, Enterprise)

// Check modules
\App\Models\Module::count();
// Should return: Number of modules created

exit
```

**Check Tenant Database (for tenant 'demo1'):**
```bash
php artisan tenants:run demo1 -- tinker
```
```php
// Check permissions
\App\Models\Permission::count();
// Should return: Number of permissions

// Check roles
\App\Models\Role::count();
// Should return: 3 (Admin, Manager, Cashier)

// Check products
\App\Models\Product::count();
// Should return: 6 (if TenantDatabaseSeeder ran)

// Check customers
\App\Models\Customer::count();
// Should return: 3 (if TenantDatabaseSeeder ran)

exit
```

---

### Step 8: Configure Nginx

#### Create Nginx Configuration
```bash
sudo nano /etc/nginx/sites-available/pos-2
```

#### Nginx Configuration
```nginx
server {
    listen 80;
    listen [::]:80;
    server_name your-domain.com www.your-domain.com;
    
    # Redirect HTTP to HTTPS
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name your-domain.com www.your-domain.com;
    
    root /var/www/pos-2/public;
    index index.php index.html;
    
    # SSL Configuration (will be set up in next step)
    ssl_certificate /etc/letsencrypt/live/your-domain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/your-domain.com/privkey.pem;
    
    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    
    # Gzip Compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css text/xml text/javascript application/x-javascript application/xml+rss application/json;
    
    # Logging
    access_log /var/log/nginx/pos-2-access.log;
    error_log /var/log/nginx/pos-2-error.log;
    
    # Main Location Block
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    # PHP-FPM Configuration
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }
    
    # Deny access to hidden files
    location ~ /\. {
        deny all;
    }
    
    # Static files caching
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
    
    # Increase upload size
    client_max_body_size 20M;
}
```

#### Enable Site
```bash
sudo ln -s /etc/nginx/sites-available/pos-2 /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

---

### Step 9: SSL Certificate (Let's Encrypt)

#### Install Certbot
```bash
sudo apt install -y certbot python3-certbot-nginx
```

#### Obtain SSL Certificate
```bash
sudo certbot --nginx -d your-domain.com -d www.your-domain.com
```

#### Auto-Renewal
```bash
sudo certbot renew --dry-run
```

---

### Step 10: Configure PHP-FPM

#### Edit PHP-FPM Pool
```bash
sudo nano /etc/php/8.2/fpm/pool.d/www.conf
```

#### Update Settings
```ini
user = www-data
group = www-data
listen = /var/run/php/php8.2-fpm.sock
listen.owner = www-data
listen.group = www-data
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
```

#### Restart PHP-FPM
```bash
sudo systemctl restart php8.2-fpm
```

---

### Step 11: Queue Worker Setup

#### Using Supervisor (Recommended)

Install Supervisor:
```bash
sudo apt install -y supervisor
```

Create Supervisor Config:
```bash
sudo nano /etc/supervisor/conf.d/pos-2-queue.conf
```

Supervisor Configuration:
```ini
[program:pos-2-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/pos-2/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/pos-2/storage/logs/queue.log
stopwaitsecs=3600
```

Start Supervisor:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start pos-2-queue:*
```

---

### Step 12: Schedule Task (Cron)

#### Setup Laravel Scheduler
```bash
sudo crontab -e -u www-data
```

Add Cron Job:
```bash
* * * * * cd /var/www/pos-2 && php artisan schedule:run >> /dev/null 2>&1
```

---

### Step 13: Optimize Application

#### Cache Configuration
```bash
cd /var/www/pos-2
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

#### Optimize Autoloader
```bash
composer dump-autoload --optimize
```

---

### Step 14: Firewall Configuration

#### Configure UFW
```bash
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

---

### Step 15: Final Steps

#### Test Application
1. Visit: `https://your-domain.com`
2. Should redirect to: `https://your-domain.com/super-admin/login`
3. Login with default credentials:
   - Email: `admin@pos.local`
   - Password: `password`

#### Change Default Password
1. Login to Super Admin
2. Go to Settings or update user directly
3. Change password immediately

#### Create First Tenant
1. Go to Tenants → Create
2. Fill tenant details
3. Create tenant and access

---

## 🔧 Post-Deployment Configuration

### Domain Configuration for Tenants

#### Option 1: Subdomain-Based (Recommended)
- `tenant1.your-domain.com`
- `tenant2.your-domain.com`
- Add wildcard DNS: `*.your-domain.com` → VPS IP

#### Option 2: Custom Domains
- Point custom domain to VPS IP
- Add domain in tenant settings
- Update Nginx configuration

### Update Central Domains Config
```bash
nano /var/www/pos-2/config/tenancy.php
```

Update `central_domains`:
```php
'central_domains' => [
    'your-domain.com',
    'www.your-domain.com',
],
```

---

## 🔒 Security Hardening

### 1. File Permissions
```bash
cd /var/www/pos-2
sudo find . -type f -exec chmod 644 {} \;
sudo find . -type d -exec chmod 755 {} \;
sudo chmod -R 775 storage bootstrap/cache
```

### 2. Hide Sensitive Files
Ensure `.env` is not accessible:
```nginx
location ~ /\. {
    deny all;
    access_log off;
    log_not_found off;
}
```

### 3. Disable Directory Listing
```nginx
location / {
    autoindex off;
}
```

### 4. Update PHP Settings
```bash
sudo nano /etc/php/8.2/fpm/php.ini
```

Update:
```ini
expose_php = Off
display_errors = Off
log_errors = On
error_log = /var/log/php8.2-fpm.log
```

---

## 📊 Monitoring & Maintenance

### Log Files
- Application: `/var/www/pos-2/storage/logs/laravel.log`
- Nginx: `/var/log/nginx/pos-2-error.log`
- PHP-FPM: `/var/log/php8.2-fpm.log`
- Queue: `/var/www/pos-2/storage/logs/queue.log`

### Check Services
```bash
sudo systemctl status nginx
sudo systemctl status php8.2-fpm
sudo systemctl status postgresql
sudo supervisorctl status
```

### Backup Database
```bash
# Create backup script
sudo nano /usr/local/bin/backup-pos.sh
```

```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/backups/pos-2"
mkdir -p $BACKUP_DIR

# Backup central database
pg_dump -U pos_user pos_central > $BACKUP_DIR/central_$DATE.sql

# Backup tenant databases (example)
# List all tenant databases and backup each

# Keep only last 7 days
find $BACKUP_DIR -name "*.sql" -mtime +7 -delete
```

Make executable:
```bash
sudo chmod +x /usr/local/bin/backup-pos.sh
```

Add to cron:
```bash
sudo crontab -e
# Add: 0 2 * * * /usr/local/bin/backup-pos.sh
```

---

## 🚨 Troubleshooting

### Application Not Loading
1. Check Nginx error log: `sudo tail -f /var/log/nginx/pos-2-error.log`
2. Check PHP-FPM: `sudo systemctl status php8.2-fpm`
3. Check permissions: `ls -la /var/www/pos-2/storage`

### Database Connection Issues
1. Test connection: `psql -U pos_user -d pos_central -h localhost`
2. Check PostgreSQL: `sudo systemctl status postgresql`
3. Verify .env credentials

### Queue Not Processing
1. Check Supervisor: `sudo supervisorctl status`
2. Check queue log: `tail -f /var/www/pos-2/storage/logs/queue.log`
3. Restart: `sudo supervisorctl restart pos-2-queue:*`

### 500 Errors
1. Check Laravel log: `tail -f /var/www/pos-2/storage/logs/laravel.log`
2. Clear cache: `php artisan cache:clear`
3. Check permissions: `sudo chmod -R 775 storage bootstrap/cache`

---

## 📝 Quick Reference Commands

### Application Commands
```bash
# Application Directory
cd /var/www/pos-2

# Clear Cache
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Optimize
php artisan optimize
composer dump-autoload --optimize

# Restart Services
sudo systemctl restart nginx
sudo systemctl restart php8.2-fpm
sudo supervisorctl restart pos-2-queue:*

# Check Logs
tail -f storage/logs/laravel.log
tail -f /var/log/nginx/pos-2-error.log
```

### Database Commands
```bash
# Database Backup
pg_dump -U pos_user pos_central > backup.sql

# Database Restore
psql -U pos_user pos_central < backup.sql

# List Tenants
php artisan tenants:list
```

### Seeding Commands - Quick Reference

#### Central Database Seeders
```bash
# 1. Super Admin User
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force

# 2. Plans and Modules
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force

# Run all central seeders
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force && \
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force
```

#### Tenant Database Seeders
```bash
# Replace {tenant_id} with actual tenant ID (e.g., demo1, demo2)

# 1. Permissions and Roles
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\PermissionSeeder

# 2. Default Data (Warehouse, Products, Customers, etc.)
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\TenantDatabaseSeeder

# 3. Receipt Template
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\ReceiptTemplateSeeder

# 4. Accounting Account Groups
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder

# 5. Accounting Data
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\tenant\\AccountingDataSeeder

# 6. Loyalty Points Settings
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder

# Run all tenant seeders at once
TENANT_ID="your_tenant_id"
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\PermissionSeeder && \
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\TenantDatabaseSeeder && \
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\ReceiptTemplateSeeder && \
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder && \
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\tenant\\AccountingDataSeeder && \
php artisan tenants:seed $TENANT_ID --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder
```

#### Example: Seed Tenant 'demo1'
```bash
# Complete seeding for tenant demo1
php artisan tenants:seed demo1 --class=Database\\Seeders\\PermissionSeeder
php artisan tenants:seed demo1 --class=Database\\Seeders\\TenantDatabaseSeeder
php artisan tenants:seed demo1 --class=Database\\Seeders\\ReceiptTemplateSeeder
php artisan tenants:seed demo1 --class=Database\\Seeders\\tenant\\DefaultAccountGroupsSeeder
php artisan tenants:seed demo1 --class=Database\\Seeders\\tenant\\AccountingDataSeeder
php artisan tenants:seed demo1 --class=Database\\Seeders\\tenant\\LoyaltyPointsSettingsSeeder
```

---

## ✅ Deployment Checklist

- [ ] Server updated and secured
- [ ] PHP 8.2+ installed with all extensions
- [ ] PostgreSQL/MySQL installed and configured
- [ ] Nginx installed and configured
- [ ] Application files deployed
- [ ] Dependencies installed (Composer & NPM)
- [ ] .env file configured
- [ ] Database migrated and seeded
- [ ] SSL certificate installed
- [ ] Queue worker running (Supervisor)
- [ ] Cron job configured
- [ ] Firewall configured
- [ ] Default password changed
- [ ] Backup system configured
- [ ] Monitoring setup

---

## 🎯 Next Steps

1. **Configure Payment Gateways**: Go to Settings → Payment Gateways
2. **Create Production Tenants**: Use Super Admin panel
3. **Setup Domain Routing**: Configure DNS for tenant domains
4. **Enable Monitoring**: Setup log monitoring and alerts
5. **Regular Backups**: Ensure automated backups are running

---

**Last Updated**: December 20, 2025  
**Version**: 1.0

