# Webuzo Installation Guide - POS-2 Multi-Tenant System

## 📋 Table of Contents

1. [Introduction](#introduction)
2. [Prerequisites](#prerequisites)
3. [Webuzo Setup](#webuzo-setup)
4. [Application Installation](#application-installation)
5. [Database Configuration](#database-configuration)
6. [Application Configuration](#application-configuration)
7. [Domain & SSL Setup](#domain--ssl-setup)
8. [Post-Installation](#post-installation)
9. [Troubleshooting](#troubleshooting)
10. [Maintenance](#maintenance)

---

## 🎯 Introduction

This guide will walk you through installing the POS-2 Multi-Tenant System on a server using **Webuzo**, a web hosting control panel that simplifies server management.

### What is Webuzo?

Webuzo is a single-user control panel that provides an easy-to-use interface for managing web applications, databases, and server configurations. It's ideal for developers and small businesses who want a simple hosting solution.

### Why Use Webuzo?

- Easy application deployment
- Built-in PHP version management
- Database management interface
- SSL certificate management
- Domain management
- File manager
- One-click application installation

---

## ✅ Prerequisites

### Server Requirements

- **Operating System**: 
  - CentOS 6/7/8
  - Ubuntu 14.04/16.04/18.04/20.04
  - Debian 7/8/9/10
- **RAM**: Minimum 2GB (4GB+ recommended)
- **Storage**: 20GB+ free space
- **Root Access**: Required for Webuzo installation
- **Domain**: Domain or subdomain pointing to server IP

### Software Requirements

- **Webuzo**: Latest version installed
- **PHP**: 8.2 or higher (managed via Webuzo)
- **Database**: PostgreSQL 12+ or MySQL 8.0+ (managed via Webuzo)
- **Node.js**: 18+ (for asset compilation)
- **Composer**: Latest version

---

## 🚀 Webuzo Setup

### Step 1: Install Webuzo

If Webuzo is not already installed, follow these steps:

#### For CentOS/RHEL:
```bash
# Download Webuzo installer
wget http://files.webuzo.com/install.sh

# Make executable
chmod +x install.sh

# Run installer
./install.sh
```

#### For Ubuntu/Debian:
```bash
# Download Webuzo installer
wget http://files.webuzo.com/install.sh

# Make executable
chmod +x install.sh

# Run installer
./install.sh
```

**Note**: The installer will prompt for:
- Admin email
- Admin password
- Installation directory (default: `/home/webuzo`)

### Step 2: Access Webuzo Panel

1. Open browser and navigate to: `http://your-server-ip:2004`
2. Login with admin credentials
3. Complete initial setup if prompted

### Step 3: Install Required Software via Webuzo

#### Install PHP 8.2+

1. Go to **Apps** → **PHP Versions**
2. Click **Install PHP 8.2** (or latest 8.2+ version)
3. Wait for installation to complete
4. Set PHP 8.2 as default if needed

#### Install PostgreSQL or MySQL

**For PostgreSQL:**
1. Go to **Apps** → **Databases**
2. Click **Install PostgreSQL**
3. Set root password
4. Note the port (default: 5432)

**For MySQL:**
1. Go to **Apps** → **Databases**
2. Click **Install MySQL**
3. Set root password
4. Note the port (default: 3306)

#### Install Node.js (if not available)

1. Go to **Apps** → **Node.js**
2. Click **Install Node.js 18+**
3. Wait for installation

#### Install Composer

1. Go to **Apps** → **Composer**
2. Click **Install Composer**
3. Wait for installation

---

## 📦 Application Installation

### Step 1: Create Application Directory

1. Go to **File Manager** in Webuzo
2. Navigate to `/home/webuzo/public_html/`
3. Create new directory: `pos-2`
4. Or use terminal:
```bash
mkdir -p /home/webuzo/public_html/pos-2
cd /home/webuzo/public_html/pos-2
```

### Step 2: Upload Application Files

#### Option A: Using Webuzo File Manager

1. Go to **File Manager**
2. Navigate to `/home/webuzo/public_html/pos-2`
3. Click **Upload**
4. Upload project files (zip file or individual files)
5. Extract if uploaded as zip

#### Option B: Using Git (Recommended)

1. Go to **Terminal** in Webuzo or SSH to server
2. Navigate to application directory:
```bash
cd /home/webuzo/public_html/pos-2
```

3. Clone repository:
```bash
git clone <your-repository-url> .
```

#### Option C: Using SCP/SFTP

```bash
# From local machine
scp -r /path/to/project/* user@server:/home/webuzo/public_html/pos-2/
```

### Step 3: Set File Permissions

1. Go to **File Manager**
2. Navigate to `/home/webuzo/public_html/pos-2`
3. Right-click on `storage` folder → **Permissions** → Set to `775`
4. Right-click on `bootstrap/cache` folder → **Permissions** → Set to `775`
5. Or use terminal:
```bash
cd /home/webuzo/public_html/pos-2
chmod -R 775 storage bootstrap/cache
chmod -R 755 public
```

---

## 🗄️ Database Configuration

### Step 1: Create Central Database

1. Go to **Databases** in Webuzo
2. Click **Create Database**
3. Enter database details:
   - **Database Name**: `pos_central`
   - **Database User**: `pos_user`
   - **Password**: (generate strong password)
   - **Database Type**: PostgreSQL or MySQL
4. Click **Create**
5. **Note down** the credentials

### Step 2: Configure Database Connection

1. Go to **File Manager**
2. Navigate to `/home/webuzo/public_html/pos-2`
3. Find `.env.example` file
4. Copy it to `.env`:
```bash
cp .env.example .env
```

5. Edit `.env` file (use Webuzo File Editor or terminal):
```bash
nano .env
```

6. Update database configuration:
```env
DB_CONNECTION=pgsql
# OR for MySQL:
# DB_CONNECTION=mysql

DB_HOST=127.0.0.1
DB_PORT=5432
# OR for MySQL:
# DB_PORT=3306

DB_DATABASE=pos_central
DB_USERNAME=pos_user
DB_PASSWORD=your_database_password
```

7. Save and close

### Step 3: Run Database Migrations

1. Go to **Terminal** in Webuzo or SSH to server
2. Navigate to application directory:
```bash
cd /home/webuzo/public_html/pos-2
```

3. Install PHP dependencies:
```bash
composer install --optimize-autoloader --no-dev
```

4. Generate application key:
```bash
php artisan key:generate
```

5. Run migrations:
```bash
php artisan migrate --force
```

6. Seed database:
```bash
# Seed super admin
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force

# Seed plans and modules
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force
```

---

## ⚙️ Application Configuration

### Step 1: Configure Environment Variables

Edit `.env` file with complete configuration:

```env
APP_NAME="POS-2"
APP_ENV=production
APP_KEY=(generated by artisan key:generate)
APP_DEBUG=false
APP_URL=https://your-domain.com

LOG_CHANNEL=stack
LOG_LEVEL=error

# Database (already configured)
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=pos_central
DB_USERNAME=pos_user
DB_PASSWORD=your_password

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

# Payment Gateways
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

### Step 2: Install Node Dependencies and Build Assets

1. Go to **Terminal** in Webuzo
2. Navigate to application directory:
```bash
cd /home/webuzo/public_html/pos-2
```

3. Install Node dependencies:
```bash
npm install
```

4. Build production assets:
```bash
npm run build
```

### Step 3: Configure PHP Settings

1. Go to **Apps** → **PHP Versions** → **PHP 8.2** → **Settings**

2. Ensure these extensions are enabled:
   - `pdo_pgsql` or `pdo_mysql`
   - `openssl`
   - `mbstring`
   - `tokenizer`
   - `xml`
   - `ctype`
   - `json`
   - `bcmath`
   - `fileinfo`
   - `gd` or `imagick`

3. Update PHP settings:
```ini
upload_max_filesize = 20M
post_max_size = 20M
memory_limit = 256M
max_execution_time = 300
```

### Step 4: Configure Web Server

#### Using Webuzo Application Manager

1. Go to **Apps** → **Application Manager**
2. Click **Add Application**
3. Fill in details:
   - **Application Name**: POS-2
   - **Application Path**: `/home/webuzo/public_html/pos-2/public`
   - **Domain**: Your domain
   - **PHP Version**: 8.2
4. Click **Create**

#### Manual Nginx Configuration (if needed)

1. Go to **File Manager**
2. Navigate to `/etc/nginx/conf.d/`
3. Create file: `pos-2.conf`
4. Add configuration:
```nginx
server {
    listen 80;
    server_name your-domain.com www.your-domain.com;
    
    root /home/webuzo/public_html/pos-2/public;
    index index.php index.html;
    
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

5. Test and reload Nginx:
```bash
nginx -t
systemctl reload nginx
```

---

## 🌐 Domain & SSL Setup

### Step 1: Configure Domain in Webuzo

1. Go to **Domains** in Webuzo
2. Click **Add Domain**
3. Enter domain name
4. Point to application directory: `/home/webuzo/public_html/pos-2/public`
5. Click **Add**

### Step 2: Configure DNS

1. Go to your domain registrar
2. Add A record:
   - **Type**: A
   - **Name**: @ (or subdomain)
   - **Value**: Your server IP
   - **TTL**: 3600

3. For subdomains (tenant domains):
   - **Type**: A
   - **Name**: * (wildcard)
   - **Value**: Your server IP
   - **TTL**: 3600

### Step 3: Install SSL Certificate

#### Using Webuzo SSL Manager

1. Go to **SSL** in Webuzo
2. Click **Let's Encrypt**
3. Select your domain
4. Enter email address
5. Click **Install**
6. Wait for certificate installation

#### Manual Let's Encrypt (if needed)

```bash
# Install Certbot
yum install certbot python3-certbot-nginx
# OR for Ubuntu/Debian:
# apt install certbot python3-certbot-nginx

# Obtain certificate
certbot --nginx -d your-domain.com -d www.your-domain.com

# Auto-renewal test
certbot renew --dry-run
```

### Step 4: Update Application URL

1. Edit `.env` file:
```env
APP_URL=https://your-domain.com
```

2. Update `config/tenancy.php`:
```php
'central_domains' => [
    'your-domain.com',
    'www.your-domain.com',
],
```

3. Clear config cache:
```bash
php artisan config:clear
php artisan config:cache
```

---

## ✅ Post-Installation

### Step 1: Optimize Application

1. Go to **Terminal** in Webuzo
2. Navigate to application directory:
```bash
cd /home/webuzo/public_html/pos-2
```

3. Cache configuration:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

4. Optimize autoloader:
```bash
composer dump-autoload --optimize
```

### Step 2: Setup Queue Worker

#### Using Supervisor (Recommended)

1. Install Supervisor:
```bash
yum install supervisor
# OR for Ubuntu/Debian:
# apt install supervisor
```

2. Create supervisor config:
```bash
nano /etc/supervisor/conf.d/pos-2-queue.conf
```

3. Add configuration:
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

4. Start supervisor:
```bash
supervisorctl reread
supervisorctl update
supervisorctl start pos-2-queue:*
```

### Step 3: Setup Cron Job

1. Go to **Cron Jobs** in Webuzo
2. Click **Add Cron Job**
3. Configure:
   - **Command**: `cd /home/webuzo/public_html/pos-2 && php artisan schedule:run >> /dev/null 2>&1`
   - **Minute**: `*`
   - **Hour**: `*`
   - **Day**: `*`
   - **Month**: `*`
   - **Weekday**: `*`
4. Click **Add**

Or use terminal:
```bash
crontab -e
# Add:
* * * * * cd /home/webuzo/public_html/pos-2 && php artisan schedule:run >> /dev/null 2>&1
```

### Step 4: Verify Installation

1. Open browser
2. Navigate to: `https://your-domain.com`
3. Should redirect to: `https://your-domain.com/super-admin/login`
4. Login with default credentials:
   - **Email**: `admin@pos.local`
   - **Password**: `password`
5. **Important**: Change default password immediately!

### Step 5: Create First Tenant

1. Login to Super Admin panel
2. Go to **Tenants** → **Create**
3. Fill tenant details:
   - **Tenant ID**: `demo1`
   - **Domain**: `demo1.your-domain.com`
   - **Admin Name**: Your name
   - **Admin Email**: Your email
   - **Admin Password**: Strong password
   - **Plan**: Select plan
4. Click **Create**
5. Access tenant: `https://demo1.your-domain.com`

---

## 🔧 Troubleshooting

### Issue: Application Not Loading

**Solution:**
1. Check file permissions:
```bash
chmod -R 775 storage bootstrap/cache
```

2. Check Nginx error log:
```bash
tail -f /var/log/nginx/pos-2-error.log
```

3. Check Laravel log:
```bash
tail -f /home/webuzo/public_html/pos-2/storage/logs/laravel.log
```

4. Verify PHP-FPM is running:
```bash
systemctl status php8.2-fpm
```

### Issue: Database Connection Error

**Solution:**
1. Verify database credentials in `.env`
2. Test database connection:
```bash
# For PostgreSQL
psql -U pos_user -d pos_central -h localhost

# For MySQL
mysql -u pos_user -p pos_central
```

3. Check database service:
```bash
systemctl status postgresql
# OR
systemctl status mysql
```

### Issue: 500 Internal Server Error

**Solution:**
1. Check Laravel log:
```bash
tail -f /home/webuzo/public_html/pos-2/storage/logs/laravel.log
```

2. Clear cache:
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

3. Check file permissions:
```bash
chmod -R 775 storage bootstrap/cache
```

### Issue: Assets Not Loading

**Solution:**
1. Rebuild assets:
```bash
npm run build
```

2. Clear cache:
```bash
php artisan view:clear
```

3. Check `public/build` directory exists and has files

### Issue: Queue Not Processing

**Solution:**
1. Check supervisor status:
```bash
supervisorctl status
```

2. Check queue log:
```bash
tail -f /home/webuzo/public_html/pos-2/storage/logs/queue.log
```

3. Restart queue worker:
```bash
supervisorctl restart pos-2-queue:*
```

### Issue: SSL Certificate Not Working

**Solution:**
1. Verify DNS is pointing to server
2. Check port 443 is open:
```bash
netstat -tuln | grep 443
```

3. Verify Nginx SSL configuration
4. Renew certificate:
```bash
certbot renew
```

---

## 🔄 Maintenance

### Regular Maintenance Tasks

#### Daily
- Monitor application logs
- Check queue worker status
- Verify backups are running

#### Weekly
- Review error logs
- Check disk space
- Update dependencies (if needed)

#### Monthly
- Update system packages
- Review security updates
- Optimize database

### Backup Strategy

#### Database Backup

1. Go to **Databases** in Webuzo
2. Select database
3. Click **Backup**
4. Download backup file

Or use terminal:
```bash
# PostgreSQL
pg_dump -U pos_user pos_central > backup_central_$(date +%Y%m%d).sql

# MySQL
mysqldump -u pos_user -p pos_central > backup_central_$(date +%Y%m%d).sql
```

#### File Backup

1. Go to **File Manager**
2. Navigate to `/home/webuzo/public_html/pos-2`
3. Select all files
4. Click **Compress** → **Download**

Or use terminal:
```bash
tar -czf pos-2-backup-$(date +%Y%m%d).tar.gz /home/webuzo/public_html/pos-2
```

### Update Application

1. Backup database and files
2. Go to **Terminal** in Webuzo
3. Navigate to application directory:
```bash
cd /home/webuzo/public_html/pos-2
```

4. Pull latest changes (if using Git):
```bash
git pull origin main
```

5. Install dependencies:
```bash
composer install --optimize-autoloader --no-dev
npm install
npm run build
```

6. Run migrations:
```bash
php artisan migrate --force
```

7. Clear and cache:
```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

8. Restart services:
```bash
supervisorctl restart pos-2-queue:*
systemctl reload nginx
```

---

## 📊 Monitoring

### Application Monitoring

1. **Log Files**:
   - Application: `/home/webuzo/public_html/pos-2/storage/logs/laravel.log`
   - Queue: `/home/webuzo/public_html/pos-2/storage/logs/queue.log`
   - Nginx: `/var/log/nginx/pos-2-error.log`

2. **Service Status**:
   - PHP-FPM: `systemctl status php8.2-fpm`
   - Nginx: `systemctl status nginx`
   - Database: `systemctl status postgresql` or `systemctl status mysql`
   - Supervisor: `supervisorctl status`

3. **Resource Usage**:
   - CPU: `top` or `htop`
   - Memory: `free -h`
   - Disk: `df -h`

---

## 🔒 Security Best Practices

1. **Change Default Passwords**: Immediately change super admin password
2. **Keep Software Updated**: Regularly update PHP, database, and system packages
3. **Use SSL**: Always use HTTPS in production
4. **File Permissions**: Set correct file permissions (775 for storage, 644 for files)
5. **Firewall**: Configure firewall to allow only necessary ports
6. **Regular Backups**: Schedule automated backups
7. **Monitor Logs**: Regularly review application and server logs
8. **Limit Access**: Use strong passwords and limit SSH access

---

## 📝 Quick Reference

### Important Paths
- Application: `/home/webuzo/public_html/pos-2`
- Public Directory: `/home/webuzo/public_html/pos-2/public`
- Storage: `/home/webuzo/public_html/pos-2/storage`
- Logs: `/home/webuzo/public_html/pos-2/storage/logs`
- Config: `/home/webuzo/public_html/pos-2/config`

### Common Commands
```bash
# Navigate to application
cd /home/webuzo/public_html/pos-2

# Clear cache
php artisan cache:clear
php artisan config:clear

# Run migrations
php artisan migrate --force

# Seed database
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force

# Build assets
npm run build

# Check queue status
supervisorctl status

# View logs
tail -f storage/logs/laravel.log
```

### Default Credentials
- **Super Admin Email**: `admin@pos.local`
- **Super Admin Password**: `password`
- **⚠️ Change immediately after first login!**

---

## 🆘 Support

If you encounter issues:

1. Check application logs: `storage/logs/laravel.log`
2. Check server logs: `/var/log/nginx/pos-2-error.log`
3. Review this documentation
4. Check Webuzo documentation
5. Contact support team

---

**Version**: 1.0  
**Last Updated**: December 29, 2025  
**Compatible with**: Webuzo Latest, POS-2 v1.0

