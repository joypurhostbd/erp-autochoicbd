# Quick Start Deployment Guide - Webuzo

## 🚀 Quick Deployment Steps

### 1. Upload Project Files

**Option A: Via Git (Recommended)**
```bash
cd /home/webuzo/public_html
git clone https://github.com/your-username/your-repo.git pos-2
cd pos-2
```

**Option B: Via File Manager**
- Upload project files to `/home/webuzo/public_html/pos-2`
- Extract if compressed

**Option C: Via SFTP**
- Use FileZilla/WinSCP to upload files

### 2. Run Deployment Script

```bash
cd /home/webuzo/public_html/pos-2
chmod +x deploy-webuzo.sh
./deploy-webuzo.sh
```

### 3. Manual Deployment (If Script Fails)

```bash
# Navigate to project
cd /home/webuzo/public_html/pos-2

# Install dependencies
composer install --optimize-autoloader --no-dev
npm install
npm run build

# Configure environment
cp .env.example .env
nano .env  # Edit with your settings
php artisan key:generate

# Run migrations
php artisan migrate --force --database=central
php artisan tenants:migrate --force

# Seed database
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force

# Set permissions
chmod -R 775 storage bootstrap/cache
chown -R webuzo:webuzo storage bootstrap/cache

# Optimize
php artisan optimize
```

### 4. Configure .env File

Edit `/home/webuzo/public_html/pos-2/.env`:

```env
APP_NAME="POS-2"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=pos_central
DB_USERNAME=pos_user
DB_PASSWORD=your_password

TENANCY_DATABASE_PREFIX=tenant
```

### 5. Create Database via Webuzo

1. Login to Webuzo: `http://your-server-ip:2004`
2. Go to **Databases** → **Add Database**
3. Create database: `pos_central`
4. Create user: `pos_user`
5. Note the password

### 6. Configure Nginx via Webuzo

1. Go to **Apps** → **PHP Apps** → **Add PHP App**
2. Set:
   - **App Name**: pos-2
   - **Domain**: your-domain.com
   - **Document Root**: `/home/webuzo/public_html/pos-2/public`
   - **PHP Version**: 8.2+

### 7. Access Application

- **Super Admin**: `https://your-domain.com/super-admin/login`
- Default credentials: Check seeder or create via command

### 8. Create First Tenant

1. Login as Super Admin
2. Go to **Tenants** → **Create New Tenant**
3. Fill in tenant details
4. Tenant database will be created automatically

---

## 📋 Essential Commands

### Update Application
```bash
cd /home/webuzo/public_html/pos-2
git pull
composer install --no-dev
npm run build
php artisan migrate --force
php artisan optimize
```

### Backup Database
```bash
pg_dump -U pos_user pos_central > backup_$(date +%Y%m%d).sql
```

### Check Logs
```bash
tail -f storage/logs/laravel.log
```

### Clear Cache
```bash
php artisan optimize:clear
php artisan optimize
```

---

## 🔧 Troubleshooting

### Permission Issues
```bash
chmod -R 775 storage bootstrap/cache
chown -R webuzo:webuzo storage bootstrap/cache
```

### Database Connection Error
- Check `.env` file database credentials
- Verify database exists: `psql -U pos_user -d pos_central`
- Check database user permissions

### 500 Error
- Check logs: `tail -f storage/logs/laravel.log`
- Verify `.env` file exists and is configured
- Check file permissions
- Verify `APP_KEY` is set

### Assets Not Loading
```bash
npm run build
php artisan view:clear
```

---

## 📚 Full Documentation

For complete deployment guide, see: **WEBUZO_DEPLOYMENT_COMPLETE_GUIDE.md**

---

## ✅ Post-Deployment Checklist

- [ ] Application accessible via domain
- [ ] Super Admin login works
- [ ] Database connected
- [ ] First tenant created
- [ ] SSL certificate installed
- [ ] Queue workers running
- [ ] Cron jobs configured
- [ ] Backups scheduled
- [ ] File permissions correct
- [ ] Logs accessible

---

**Need Help?** Check the complete guide: `WEBUZO_DEPLOYMENT_COMPLETE_GUIDE.md`
