# Complete Webuzo Server Deployment Guide

## 📋 Table of Contents
1. [Prerequisites](#prerequisites)
2. [Server Preparation](#server-preparation)
3. [Webuzo Setup](#webuzo-setup)
4. [Application Deployment](#application-deployment)
5. [Database Configuration](#database-configuration)
6. [Environment Configuration](#environment-configuration)
7. [Dependencies Installation](#dependencies-installation)
8. [Database Migration & Seeding](#database-migration--seeding)
9. [File Permissions](#file-permissions)
10. [Nginx Configuration](#nginx-configuration)
11. [SSL Certificate Setup](#ssl-certificate-setup)
12. [Queue Worker Setup](#queue-worker-setup)
13. [Cron Jobs](#cron-jobs)
14. [Post-Deployment Tasks](#post-deployment-tasks)
15. [Troubleshooting](#troubleshooting)
16. [Maintenance Commands](#maintenance-commands)

---

## Prerequisites

### Server Requirements
- **OS**: CentOS 7+, Ubuntu 18.04+, or Debian 9+
- **RAM**: Minimum 2GB (4GB+ recommended)
- **Storage**: 20GB+ free space
- **Webuzo**: Latest version installed
- **PHP**: 8.2 or higher
- **Database**: PostgreSQL 12+ or MySQL 8.0+
- **Node.js**: 18+ (for asset compilation)
- **Composer**: Latest version

### Domain Setup
- Domain or subdomain pointing to server IP
- DNS A record configured
- Port 80 and 443 open in firewall

---

## Server Preparation

### 1. Update System Packages

```bash
# For CentOS/RHEL
sudo yum update -y

# For Ubuntu/Debian
sudo apt update && sudo apt upgrade -y
```

### 2. Install Required Software via Webuzo

1. Login to Webuzo Panel: `http://your-server-ip:2004`
2. Go to **Apps** → **Install Apps**
3. Install the following:
   - **PHP 8.2** (or higher)
   - **PostgreSQL** (or MySQL)
   - **Node.js 18+**
   - **Composer**
   - **Git**

### 3. Install via Terminal (Alternative)

```bash
# Install PHP 8.2
sudo yum install php82 php82-php-fpm php82-php-cli php82-php-pgsql php82-php-mysql \
    php82-php-zip php82-php-gd php82-php-mbstring php82-php-curl php82-php-xml \
    php82-php-bcmath php82-php-tokenizer php82-php-fileinfo php82-php-opcache

# Or for Ubuntu/Debian
sudo apt install php8.2 php8.2-fpm php8.2-cli php8.2-pgsql php8.2-mysql \
    php8.2-zip php8.2-gd php8.2-mbstring php8.2-curl php8.2-xml \
    php8.2-bcmath php8.2-tokenizer php8.2-fileinfo php8.2-opcache

# Install PostgreSQL
sudo yum install postgresql postgresql-server postgresql-contrib
# Or
sudo apt install postgresql postgresql-contrib

# Install Node.js 18
curl -fsSL https://rpm.nodesource.com/setup_18.x | sudo bash -
sudo yum install -y nodejs
# Or
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo bash -
sudo apt install -y nodejs

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer

# Install Git
sudo yum install git -y
# Or
sudo apt install git -y
```

---

## Webuzo Setup

### 1. Create Application in Webuzo

1. Login to Webuzo Panel
2. Go to **Apps** → **PHP Apps** → **Add PHP App**
3. Fill in the details:
   - **App Name**: `pos-2` (or your preferred name)
   - **Domain**: `your-domain.com` or `subdomain.your-domain.com`
   - **PHP Version**: 8.2 or higher
   - **App Directory**: `/home/webuzo/public_html/pos-2`
4. Click **Create**

### 2. Note Important Paths

After creating the app, note these paths:
- **App Directory**: `/home/webuzo/public_html/pos-2`
- **Public Directory**: `/home/webuzo/public_html/pos-2/public`
- **Logs Directory**: `/home/webuzo/public_html/pos-2/storage/logs`

---

## Application Deployment

### Option 1: Deploy via Git (Recommended)

```bash
# Navigate to Webuzo public_html directory
cd /home/webuzo/public_html

# Clone your repository
git clone https://github.com/your-username/your-repo.git pos-2

# Or if using SSH
git clone git@github.com:your-username/your-repo.git pos-2

# Navigate to project directory
cd pos-2

# Checkout to production branch (if applicable)
git checkout main
# Or
git checkout production
```

### Option 2: Deploy via File Upload

1. **Compress your project locally**:
   ```bash
   # On your local machine
   tar -czf pos-2.tar.gz /path/to/your/project
   ```

2. **Upload via Webuzo File Manager**:
   - Go to **File Manager** in Webuzo
   - Navigate to `/home/webuzo/public_html/`
   - Upload `pos-2.tar.gz`
   - Extract the archive

3. **Or upload via SCP**:
   ```bash
   # From your local machine
   scp pos-2.tar.gz webuzo@your-server-ip:/home/webuzo/public_html/
   
   # SSH into server
   ssh webuzo@your-server-ip
   cd /home/webuzo/public_html
   tar -xzf pos-2.tar.gz
   mv your-project-folder pos-2
   ```

### Option 3: Deploy via SFTP

Use an SFTP client (FileZilla, WinSCP, etc.):
1. Connect to your server
2. Navigate to `/home/webuzo/public_html/`
3. Upload all project files
4. Ensure proper file permissions

---

## Database Configuration

### 1. Create Databases via Webuzo

1. Go to **Databases** → **Add Database**
2. Create **Central Database**:
   - **Database Name**: `pos_central`
   - **Database User**: `pos_user`
   - **Password**: (Generate strong password)
   - **Database Type**: PostgreSQL (or MySQL)
3. Note down the credentials

### 2. Create Databases via Terminal

```bash
# For PostgreSQL
sudo -u postgres psql

# In PostgreSQL prompt:
CREATE DATABASE pos_central;
CREATE USER pos_user WITH PASSWORD 'your_secure_password';
ALTER ROLE pos_user SET client_encoding TO 'utf8';
ALTER ROLE pos_user SET default_transaction_isolation TO 'read committed';
ALTER ROLE pos_user SET timezone TO 'UTC';
GRANT ALL PRIVILEGES ON DATABASE pos_central TO pos_user;
\q

# For MySQL
mysql -u root -p

# In MySQL prompt:
CREATE DATABASE pos_central CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'pos_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON pos_central.* TO 'pos_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 3. Test Database Connection

```bash
# PostgreSQL
psql -U pos_user -d pos_central -h localhost

# MySQL
mysql -u pos_user -p pos_central
```

---

## Environment Configuration

### 1. Create .env File

```bash
cd /home/webuzo/public_html/pos-2

# Copy example environment file
cp .env.example .env

# Edit .env file
nano .env
# Or use Webuzo File Manager to edit
```

### 2. Configure .env File

```env
APP_NAME="POS-2"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://your-domain.com

LOG_CHANNEL=stack
LOG_LEVEL=error

# Database Configuration (Central)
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

# Mail Configuration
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

### 3. Generate Application Key

```bash
cd /home/webuzo/public_html/pos-2
php artisan key:generate
```

---

## Dependencies Installation

### 1. Install PHP Dependencies

```bash
cd /home/webuzo/public_html/pos-2

# Install Composer dependencies (production)
composer install --optimize-autoloader --no-dev

# If composer is not in PATH, use full path
/usr/local/bin/composer install --optimize-autoloader --no-dev
```

### 2. Install Node Dependencies

```bash
cd /home/webuzo/public_html/pos-2

# Install Node packages
npm install

# Build production assets
npm run build

# If npm is not found, check Node.js installation
which node
which npm
```

### 3. Verify Installations

```bash
# Check PHP version
php -v

# Check Composer
composer --version

# Check Node.js
node -v
npm -v
```

---

## Database Migration & Seeding

### 1. Run Central Database Migrations

```bash
cd /home/webuzo/public_html/pos-2

# Run migrations
php artisan migrate --force --database=central

# Check migration status
php artisan migrate:status --database=central
```

### 2. Seed Central Database

```bash
# Seed Super Admin
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force

# Seed Plans and Modules
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force

# Or run all central seeders
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force && \
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force
```

### 3. Create First Tenant

```bash
# Option 1: Via Web Interface
# Login to: https://your-domain.com/super-admin/login
# Go to: Tenants → Create New Tenant

# Option 2: Via Artisan Command
php artisan tenants:create

# Follow the prompts to create tenant
```

### 4. Run Tenant Migrations

```bash
# For specific tenant
php artisan tenant:migrate-manual {tenant_id}

# For all tenants
php artisan tenants:migrate --force

# Example for demo tenant
php artisan tenant:migrate-manual demo
```

### 5. Seed Tenant Database

```bash
# Replace {tenant_id} with actual tenant ID (e.g., demo)

# Seed Permissions and Roles
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\PermissionSeeder

# Seed Default Data
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\TenantDatabaseSeeder

# Seed Receipt Template
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\ReceiptTemplateSeeder

# Seed Accounting Account Groups
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\DefaultAccountGroupsSeeder

# Seed Loyalty Points Settings
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\LoyaltyPointsSettingsSeeder
```

---

## File Permissions

### 1. Set Proper Permissions

```bash
cd /home/webuzo/public_html/pos-2

# Set ownership (adjust user/group as needed)
sudo chown -R webuzo:webuzo .

# Set directory permissions
find . -type d -exec chmod 755 {} \;

# Set file permissions
find . -type f -exec chmod 644 {} \;

# Set special permissions for storage and cache
sudo chmod -R 775 storage bootstrap/cache
sudo chown -R webuzo:webuzo storage bootstrap/cache

# Set public directory permissions
sudo chmod -R 755 public
```

### 2. Verify Permissions

```bash
# Check storage permissions
ls -la storage/
ls -la bootstrap/cache/

# Should show drwxrwxr-x (775) for directories
```

---

## Nginx Configuration

### 1. Configure Nginx via Webuzo

1. Go to **Apps** → **PHP Apps** → Select your app
2. Click **Edit**
3. Configure:
   - **Document Root**: `/home/webuzo/public_html/pos-2/public`
   - **PHP Version**: 8.2+
   - **Enable SSL**: Yes (after SSL setup)

### 2. Manual Nginx Configuration

```bash
# Edit Nginx configuration
sudo nano /etc/nginx/conf.d/pos-2.conf
```

Add the following configuration:

```nginx
server {
    listen 80;
    server_name your-domain.com www.your-domain.com;
    root /home/webuzo/public_html/pos-2/public;
    index index.php index.html;

    # Logging
    access_log /var/log/nginx/pos-2-access.log;
    error_log /var/log/nginx/pos-2-error.log;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    # Main location block
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP handling
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php-fpm/webuzo.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 300;
    }

    # Deny access to hidden files
    location ~ /\. {
        deny all;
    }

    # Deny access to storage and bootstrap
    location ~ ^/(storage|bootstrap/cache) {
        deny all;
    }

    # Allow access to public storage
    location ~ ^/storage/ {
        alias /home/webuzo/public_html/pos-2/storage/app/public/;
        try_files $uri =404;
    }

    # Static files caching
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

### 3. Test and Reload Nginx

```bash
# Test Nginx configuration
sudo nginx -t

# If test passes, reload Nginx
sudo systemctl reload nginx
# Or
sudo service nginx reload
```

---

## SSL Certificate Setup

### 1. Install Certbot

```bash
# For CentOS/RHEL
sudo yum install certbot python3-certbot-nginx -y

# For Ubuntu/Debian
sudo apt install certbot python3-certbot-nginx -y
```

### 2. Obtain SSL Certificate

```bash
# Obtain certificate
sudo certbot --nginx -d your-domain.com -d www.your-domain.com

# Follow the prompts:
# - Enter email address
# - Agree to terms
# - Choose whether to redirect HTTP to HTTPS (recommended: Yes)
```

### 3. Auto-Renewal Setup

```bash
# Test renewal
sudo certbot renew --dry-run

# Certbot automatically sets up renewal cron job
# Verify it exists:
sudo crontab -l | grep certbot
```

---

## Queue Worker Setup

### 1. Install Supervisor

```bash
# For CentOS/RHEL
sudo yum install supervisor -y

# For Ubuntu/Debian
sudo apt install supervisor -y

# Start and enable Supervisor
sudo systemctl start supervisord
sudo systemctl enable supervisord
```

### 2. Create Supervisor Configuration

```bash
sudo nano /etc/supervisord.d/pos-2-queue.ini
```

Add the following:

```ini
[program:pos-2-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /home/webuzo/public_html/pos-2/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=webuzo
numprocs=2
redirect_stderr=true
stdout_logfile=/home/webuzo/public_html/pos-2/storage/logs/queue.log
stopwaitsecs=3600
```

### 3. Start Queue Workers

```bash
# Reload Supervisor configuration
sudo supervisorctl reread
sudo supervisorctl update

# Start queue workers
sudo supervisorctl start pos-2-queue:*

# Check status
sudo supervisorctl status

# View logs
tail -f /home/webuzo/public_html/pos-2/storage/logs/queue.log
```

---

## Cron Jobs

### 1. Setup Laravel Scheduler

```bash
# Edit crontab
crontab -e

# Add the following line (replace webuzo with your user)
* * * * * cd /home/webuzo/public_html/pos-2 && php artisan schedule:run >> /dev/null 2>&1
```

### 2. Verify Cron Job

```bash
# List current crontab
crontab -l

# Check cron service
sudo systemctl status crond  # CentOS/RHEL
sudo systemctl status cron   # Ubuntu/Debian
```

---

## Post-Deployment Tasks

### 1. Clear and Cache Configuration

```bash
cd /home/webuzo/public_html/pos-2

# Clear all caches
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

# Cache for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

### 2. Create Storage Link

```bash
php artisan storage:link
```

### 3. Verify Application

```bash
# Check application status
php artisan about

# Test database connection
php artisan tinker
# Then in tinker: DB::connection('central')->getPdo();
```

### 4. Access Application

- **Super Admin**: `https://your-domain.com/super-admin/login`
- **Tenant**: `https://tenant-domain.com` (if configured)

---

## Troubleshooting

### 1. Permission Issues

```bash
# Fix storage permissions
sudo chmod -R 775 storage bootstrap/cache
sudo chown -R webuzo:webuzo storage bootstrap/cache

# Fix all file permissions
sudo find . -type d -exec chmod 755 {} \;
sudo find . -type f -exec chmod 644 {} \;
```

### 2. Database Connection Issues

```bash
# Test database connection
php artisan tinker
# DB::connection('central')->getPdo();

# Check .env file
cat .env | grep DB_

# Verify database exists
psql -U pos_user -d pos_central -h localhost
```

### 3. 500 Internal Server Error

```bash
# Check Laravel logs
tail -f storage/logs/laravel.log

# Check Nginx error logs
sudo tail -f /var/log/nginx/pos-2-error.log

# Check PHP-FPM logs
sudo tail -f /var/log/php-fpm/error.log
```

### 4. Queue Not Working

```bash
# Check Supervisor status
sudo supervisorctl status

# Restart queue workers
sudo supervisorctl restart pos-2-queue:*

# Check queue logs
tail -f storage/logs/queue.log

# Manually test queue
php artisan queue:work --once
```

### 5. Assets Not Loading

```bash
# Rebuild assets
npm run build

# Clear view cache
php artisan view:clear

# Check public directory permissions
ls -la public/
```

### 6. Tenant Database Issues

```bash
# List all tenants
php artisan tenants:list

# Check tenant database connection
php artisan tinker
# tenant('demo')->run(function() { DB::getPdo(); });

# Re-run tenant migrations
php artisan tenant:migrate-manual demo
```

---

## Maintenance Commands

### 1. Update Application

```bash
cd /home/webuzo/public_html/pos-2

# Backup first
pg_dump -U pos_user pos_central > backup_$(date +%Y%m%d).sql

# Pull latest changes
git pull origin main

# Install dependencies
composer install --optimize-autoloader --no-dev
npm install
npm run build

# Run migrations
php artisan migrate --force --database=central
php artisan tenants:migrate --force

# Clear and cache
php artisan optimize:clear
php artisan optimize

# Restart services
sudo supervisorctl restart pos-2-queue:*
sudo systemctl reload nginx
```

### 2. Backup Database

```bash
# Backup central database
pg_dump -U pos_user pos_central > backup_central_$(date +%Y%m%d_%H%M%S).sql

# Backup tenant database
pg_dump -U pos_user tenant_demo > backup_tenant_demo_$(date +%Y%m%d_%H%M%S).sql

# Backup all tenant databases (script)
for tenant in $(php artisan tenants:list --format=json | jq -r '.[].id'); do
    pg_dump -U pos_user tenant_$tenant > backup_tenant_${tenant}_$(date +%Y%m%d_%H%M%S).sql
done
```

### 3. Restore Database

```bash
# Restore central database
psql -U pos_user pos_central < backup_central_20250101_120000.sql

# Restore tenant database
psql -U pos_user tenant_demo < backup_tenant_demo_20250101_120000.sql
```

### 4. Clear Logs

```bash
# Clear Laravel logs (keep last 7 days)
find storage/logs -name "*.log" -mtime +7 -delete

# Clear old queue logs
find storage/logs -name "queue.log*" -mtime +30 -delete
```

### 5. Monitor Application

```bash
# Monitor Laravel logs
tail -f storage/logs/laravel.log

# Monitor queue logs
tail -f storage/logs/queue.log

# Monitor Nginx logs
sudo tail -f /var/log/nginx/pos-2-access.log
sudo tail -f /var/log/nginx/pos-2-error.log

# Check disk space
df -h

# Check memory usage
free -h

# Check PHP-FPM processes
ps aux | grep php-fpm
```

---

## Quick Reference Commands

### Application Commands

```bash
# Navigate to project
cd /home/webuzo/public_html/pos-2

# Artisan commands
php artisan list
php artisan about
php artisan migrate:status
php artisan tenants:list

# Clear caches
php artisan optimize:clear

# Cache for production
php artisan optimize

# Queue commands
php artisan queue:work
php artisan queue:restart
```

### Service Management

```bash
# Nginx
sudo systemctl status nginx
sudo systemctl restart nginx
sudo systemctl reload nginx

# PHP-FPM
sudo systemctl status php-fpm
sudo systemctl restart php-fpm

# Supervisor
sudo supervisorctl status
sudo supervisorctl restart all
sudo supervisorctl restart pos-2-queue:*

# PostgreSQL
sudo systemctl status postgresql
sudo systemctl restart postgresql
```

### Database Commands

```bash
# PostgreSQL
psql -U pos_user -d pos_central
\dt                    # List tables
\d table_name          # Describe table
\l                     # List databases
\q                     # Quit

# MySQL
mysql -u pos_user -p pos_central
SHOW TABLES;
DESCRIBE table_name;
EXIT;
```

---

## Security Checklist

- [ ] Change default passwords
- [ ] Set `APP_DEBUG=false` in `.env`
- [ ] Set strong database passwords
- [ ] Enable SSL/HTTPS
- [ ] Configure firewall (allow only 80, 443, 22)
- [ ] Set proper file permissions
- [ ] Enable security headers in Nginx
- [ ] Regular backups configured
- [ ] Update system packages regularly
- [ ] Monitor logs for suspicious activity

---

## Support & Resources

- **Laravel Documentation**: https://laravel.com/docs
- **Webuzo Documentation**: https://webuzo.com/docs
- **PostgreSQL Documentation**: https://www.postgresql.org/docs/
- **Nginx Documentation**: https://nginx.org/en/docs/

---

## Notes

- Replace `your-domain.com` with your actual domain
- Replace `pos_user` and database passwords with your actual credentials
- Adjust paths if your Webuzo installation uses different directories
- Keep backups before making major changes
- Test in staging environment before production deployment

---

**Last Updated**: January 2025
**Version**: 1.0
