#!/bin/bash

# Webuzo Deployment Script for POS-2
# This script automates the deployment process on Webuzo server

set -e  # Exit on error

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Configuration
PROJECT_DIR="/home/webuzo/public_html/pos-2"
APP_URL="${APP_URL:-https://your-domain.com}"
DB_NAME="${DB_NAME:-pos_central}"
DB_USER="${DB_USER:-pos_user}"
DB_PASS="${DB_PASS:-}"

echo -e "${GREEN}========================================${NC}"
echo -e "${GREEN}POS-2 Webuzo Deployment Script${NC}"
echo -e "${GREEN}========================================${NC}"
echo ""

# Check if running as root or webuzo user
if [ "$EUID" -eq 0 ]; then
    echo -e "${YELLOW}Warning: Running as root. Some commands may need adjustment.${NC}"
fi

# Function to check command existence
check_command() {
    if ! command -v $1 &> /dev/null; then
        echo -e "${RED}Error: $1 is not installed${NC}"
        exit 1
    fi
}

# Check required commands
echo -e "${GREEN}[1/15] Checking prerequisites...${NC}"
check_command php
check_command composer
check_command node
check_command npm
check_command git
echo -e "${GREEN}✓ All prerequisites met${NC}"
echo ""

# Navigate to project directory
echo -e "${GREEN}[2/15] Navigating to project directory...${NC}"
if [ ! -d "$PROJECT_DIR" ]; then
    echo -e "${RED}Error: Project directory not found: $PROJECT_DIR${NC}"
    echo "Please clone or upload your project first."
    exit 1
fi
cd "$PROJECT_DIR"
echo -e "${GREEN}✓ In project directory${NC}"
echo ""

# Pull latest changes (if using Git)
if [ -d ".git" ]; then
    echo -e "${GREEN}[3/15] Pulling latest changes from Git...${NC}"
    git pull origin main || git pull origin master
    echo -e "${GREEN}✓ Git pull completed${NC}"
else
    echo -e "${YELLOW}[3/15] Skipping Git pull (not a Git repository)${NC}"
fi
echo ""

# Install PHP dependencies
echo -e "${GREEN}[4/15] Installing PHP dependencies...${NC}"
composer install --optimize-autoloader --no-dev --no-interaction
echo -e "${GREEN}✓ PHP dependencies installed${NC}"
echo ""

# Install Node dependencies
echo -e "${GREEN}[5/15] Installing Node dependencies...${NC}"
npm install --production
echo -e "${GREEN}✓ Node dependencies installed${NC}"
echo ""

# Build assets
echo -e "${GREEN}[6/15] Building frontend assets...${NC}"
npm run build
echo -e "${GREEN}✓ Assets built${NC}"
echo ""

# Check .env file
echo -e "${GREEN}[7/15] Checking .env file...${NC}"
if [ ! -f ".env" ]; then
    if [ -f ".env.example" ]; then
        cp .env.example .env
        echo -e "${YELLOW}Created .env from .env.example${NC}"
        echo -e "${YELLOW}Please configure .env file before continuing${NC}"
        echo "Press Enter to continue after configuring .env..."
        read
    else
        echo -e "${RED}Error: .env file not found${NC}"
        exit 1
    fi
fi
echo -e "${GREEN}✓ .env file exists${NC}"
echo ""

# Generate application key if not set
echo -e "${GREEN}[8/15] Checking application key...${NC}"
if ! grep -q "APP_KEY=base64:" .env; then
    php artisan key:generate
    echo -e "${GREEN}✓ Application key generated${NC}"
else
    echo -e "${YELLOW}Application key already exists${NC}"
fi
echo ""

# Run central database migrations
echo -e "${GREEN}[9/15] Running central database migrations...${NC}"
php artisan migrate --force --database=central
echo -e "${GREEN}✓ Central migrations completed${NC}"
echo ""

# Seed central database (optional)
read -p "Do you want to seed central database? (y/n): " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    echo -e "${GREEN}[10/15] Seeding central database...${NC}"
    php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force
    php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder --force
    echo -e "${GREEN}✓ Central database seeded${NC}"
else
    echo -e "${YELLOW}[10/15] Skipping central database seeding${NC}"
fi
echo ""

# Run tenant migrations
echo -e "${GREEN}[11/15] Running tenant migrations...${NC}"
php artisan tenants:migrate --force
echo -e "${GREEN}✓ Tenant migrations completed${NC}"
echo ""

# Set file permissions
echo -e "${GREEN}[12/15] Setting file permissions...${NC}"
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 storage bootstrap/cache
chown -R webuzo:webuzo storage bootstrap/cache 2>/dev/null || true
echo -e "${GREEN}✓ Permissions set${NC}"
echo ""

# Create storage link
echo -e "${GREEN}[13/15] Creating storage link...${NC}"
php artisan storage:link
echo -e "${GREEN}✓ Storage link created${NC}"
echo ""

# Clear and cache
echo -e "${GREEN}[14/15] Clearing and caching configuration...${NC}"
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
echo -e "${GREEN}✓ Cache cleared and optimized${NC}"
echo ""

# Restart services
echo -e "${GREEN}[15/15] Restarting services...${NC}"
if command -v supervisorctl &> /dev/null; then
    sudo supervisorctl restart pos-2-queue:* 2>/dev/null || echo -e "${YELLOW}Queue workers not configured${NC}"
fi
sudo systemctl reload nginx 2>/dev/null || echo -e "${YELLOW}Nginx reload skipped${NC}"
echo -e "${GREEN}✓ Services restarted${NC}"
echo ""

# Final summary
echo -e "${GREEN}========================================${NC}"
echo -e "${GREEN}Deployment Completed Successfully!${NC}"
echo -e "${GREEN}========================================${NC}"
echo ""
echo "Next steps:"
echo "1. Access Super Admin: ${APP_URL}/super-admin/login"
echo "2. Create your first tenant"
echo "3. Configure payment gateways (if needed)"
echo "4. Set up SSL certificate"
echo "5. Configure queue workers in Supervisor"
echo ""
echo "For detailed documentation, see: WEBUZO_DEPLOYMENT_COMPLETE_GUIDE.md"
echo ""
