# POS-2 Multi-Tenant System - Project Overview

## 📋 System Overview

**POS-2** is a comprehensive **Multi-Tenant Point of Sale (POS) System** built with Laravel 12, designed for managing multiple businesses from a single application instance. Each tenant operates independently with their own database, users, products, and settings.

---

## 🏗️ Architecture

### Multi-Tenancy Model
- **Central Database**: Manages tenants, plans, modules, invoices, and super-admin users
- **Tenant Databases**: Each tenant has an isolated database (PostgreSQL/MySQL)
- **Domain-Based Routing**: Tenants accessed via subdomains or custom domains
- **Isolated Resources**: Products, customers, sales, inventory per tenant

### Technology Stack
- **Backend**: Laravel 12 (PHP 8.2+)
- **Database**: PostgreSQL (primary) / MySQL (supported)
- **Frontend**: Blade Templates + React.js components
- **Styling**: Tailwind CSS 4.0
- **Multi-Tenancy**: Stancl Tenancy Package v3.9
- **Payment Gateways**: bKash, PipraPay, UddoktaPay

---

## 🎯 Core Features

### 1. **Super Admin Panel**
- Tenant management (create, edit, suspend, delete)
- Plan and module management
- Invoice generation and payment tracking
- Payment gateway configuration
- System settings management
- Dashboard with analytics

### 2. **Point of Sale (POS)**
- Fast checkout interface
- Multiple payment methods (Cash, Card, bKash, Wallet, Due)
- Receipt printing
- Customer selection
- Product search and barcode scanning
- Discount and manager override (PIN protected)

### 3. **Inventory Management**
- Product management (with variants, attributes, price tiers)
- Warehouse management
- Stock tracking and ledger
- Batch/expiry management
- Purchase orders
- Stock reports (COGS, Warehouse Stock)

### 4. **Sales Management**
- Sales orders and history
- Customer management
- Loyalty points system
- Store credit and wallet
- Due sales tracking
- Sales reports and analytics

### 5. **Customer System**
- Customer profiles
- Loyalty points (earn and redeem)
- Store credit balance
- Due amount tracking
- Wallet balance (credit - due)
- Customer purchase history

### 6. **Accounting System**
- Chart of accounts
- Ledger accounts
- Voucher entry (Journal, Payment, Receipt)
- Financial reports
- Accounting year management
- Audit logs

### 7. **Payment Gateway Integration**
- **bKash**: Tokenized payment integration
- **PipraPay**: Full API with webhooks
- **UddoktaPay**: Full API with webhooks
- Invoice-based payment processing
- Payment status tracking

### 8. **Subscription & Billing**
- Plan-based subscriptions (Basic, Pro, Enterprise)
- Module-based feature access
- Invoice generation before tenant creation
- Payment required for tenant activation
- Usage statistics tracking

---

## 📁 Project Structure

```
POS-2/
├── app/
│   ├── Http/Controllers/
│   │   ├── Web/              # Web controllers
│   │   ├── API/              # API controllers
│   │   └── SuperAdmin/       # Super admin controllers
│   ├── Models/               # Eloquent models
│   ├── Services/             # Business logic services
│   ├── Middleware/           # Custom middleware
│   └── Jobs/                 # Queue jobs
├── database/
│   ├── migrations/           # Central database migrations
│   ├── migrations/tenant/    # Tenant database migrations
│   └── seeders/              # Database seeders
├── resources/
│   ├── views/                # Blade templates
│   ├── js/                   # React components
│   └── css/                  # Stylesheets
├── routes/
│   ├── web.php               # Central web routes
│   ├── tenant.php            # Tenant-specific routes
│   └── api.php               # API routes
├── config/
│   ├── tenancy.php           # Multi-tenancy config
│   ├── database.php          # Database connections
│   └── [payment-gateways]/   # Payment gateway configs
└── public/                   # Public assets
```

---

## 🔑 Key Concepts

### Tenants
- Each tenant is a separate business entity
- Has unique domain/subdomain
- Isolated database and file storage
- Independent users, products, customers

### Plans
- **Basic**: Core features
- **Pro**: Advanced features
- **Enterprise**: All features + custom modules

### Modules
- Feature-based access control
- Core modules: POS, Inventory, Sales, Customers, Reports
- Additional modules: Purchase Orders, Accounting, etc.

### Payment Flow
1. Super admin creates tenant
2. Invoice generated (if paid plan)
3. Payment processed (Cash/bKash/PipraPay/UddoktaPay)
4. Tenant activated after payment
5. Tenant database created and seeded

---

## 🗄️ Database Architecture

### Central Database
- `tenants` - Tenant information
- `domains` - Tenant domain mappings
- `plans` - Subscription plans
- `modules` - Available modules
- `plan_module` - Plan-module relationships
- `invoices` - Payment invoices
- `users` - Super admin users

### Tenant Database (per tenant)
- `users` - Tenant users
- `products` - Products and inventory
- `customers` - Customer data
- `sales_orders` - Sales transactions
- `purchase_orders` - Purchase transactions
- `warehouses` - Warehouse locations
- `ledger_accounts` - Accounting chart
- `vouchers` - Accounting vouchers
- And more...

---

## 🔐 Authentication & Authorization

### Super Admin
- Central authentication
- Full system access
- Tenant management
- Payment gateway configuration

### Tenant Users
- Tenant-specific authentication
- Role-based permissions
- Manager PIN for overrides
- Audit logging

---

## 📊 System Requirements

### Server Requirements
- **PHP**: 8.2 or higher
- **Database**: PostgreSQL 12+ or MySQL 8.0+
- **Web Server**: Nginx or Apache
- **Node.js**: 18+ (for asset compilation)
- **Composer**: Latest version
- **Extensions**: pdo_pgsql/pdo_mysql, openssl, mbstring, tokenizer, xml, ctype, json, bcmath, fileinfo

### PHP Extensions Required
- `pdo_pgsql` or `pdo_mysql`
- `openssl`
- `mbstring`
- `tokenizer`
- `xml`
- `ctype`
- `json`
- `bcmath`
- `fileinfo`
- `gd` or `imagick` (for image processing)

---

## 🚀 Quick Start

### 1. Install Dependencies
```bash
composer install
npm install
```

### 2. Configure Environment
```bash
cp .env.example .env
php artisan key:generate
```

### 3. Setup Database
```bash
php artisan migrate
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder
```

### 4. Build Assets
```bash
npm run build
```

### 5. Start Server
```bash
php artisan serve
```

### 6. Access Application
- **Super Admin**: `http://127.0.0.1:8000/super-admin/login`
- **Default Credentials**: `admin@pos.local` / `password`

---

## 📝 Default Credentials

### Super Admin
- **Email**: `admin@pos.local`
- **Password**: `password`
- **URL**: `/super-admin/login`

**⚠️ Important**: Change default password after first login!

---

## 🔗 Key URLs

### Central (Super Admin)
- Dashboard: `/super-admin/dashboard`
- Tenants: `/super-admin/tenants`
- Create Tenant: `/super-admin/tenants/create`
- Invoices: `/super-admin/invoices`
- Settings: `/super-admin/settings`

### Tenant (Example: demo1.localhost)
- Login: `http://demo1.localhost:8000/login`
- Dashboard: `/dashboard`
- POS: `/pos`
- Products: `/products`
- Customers: `/customers`
- Sales: `/sales-orders`

---

## 📦 Payment Gateways

### Supported Gateways
1. **bKash** - Tokenized payment
2. **PipraPay** - Payment processing
3. **UddoktaPay** - Payment processing
4. **Cash** - Manual payment

### Configuration
- Configure via Super Admin → Settings
- Or edit `.env` file directly
- Supports sandbox and production modes

---

## 🛠️ Development

### Local Development
```bash
# Start development server with all services
composer run dev

# Or separately:
php artisan serve
npm run dev
php artisan queue:work
```

### Testing
```bash
php artisan test
```

### Code Quality
```bash
./vendor/bin/pint
```

---

## 📚 Documentation Files

- `ADMIN_CREDENTIALS_GUIDE.md` - Admin access guide
- `CUSTOMER_SYSTEM_REVIEW.md` - Customer system details
- `POS_WALLET_DUE_SYSTEM.md` - Wallet and due sales
- `WORK_SUMMARY_DEC_20_2025.md` - Recent updates

---

## 🔄 Workflow

### Creating a New Tenant
1. Super admin logs in
2. Navigate to Tenants → Create
3. Fill tenant details (ID, domain, admin credentials)
4. Select plan (free or paid)
5. If paid: Generate invoice → Process payment
6. Tenant database created automatically
7. Admin user created with specified credentials
8. Tenant ready to use

### Tenant Operations
- Each tenant operates independently
- Users, products, sales isolated per tenant
- Can be suspended/activated by super admin
- Usage statistics tracked centrally

---

## 🎨 UI/UX Features

- Modern gradient design
- Responsive mobile-friendly layouts
- Real-time updates
- Smooth animations
- Color-coded status indicators
- Tabbed interfaces
- Card-based layouts

---

## 🔒 Security Features

- Role-based access control
- Manager PIN for sensitive operations
- Audit logging
- Secure payment processing
- Tenant data isolation
- CSRF protection
- SQL injection prevention

---

## 📈 Scalability

- Multi-tenant architecture supports unlimited tenants
- Isolated databases ensure performance
- Queue system for background jobs
- Caching for improved performance
- Optimized database queries

---

**Version**: 1.0  
**Last Updated**: December 20, 2025  
**License**: MIT

