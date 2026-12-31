# POS-2 Multi-Tenant System - Complete Work System Documentation

## 📋 Table of Contents

1. [System Overview](#system-overview)
2. [Architecture & Design](#architecture--design)
3. [Core Features & Modules](#core-features--modules)
4. [Workflows & Processes](#workflows--processes)
5. [Database Structure](#database-structure)
6. [Authentication & Authorization](#authentication--authorization)
7. [Payment Processing](#payment-processing)
8. [API & Integration](#api--integration)
9. [Development Workflow](#development-workflow)
10. [Deployment & Operations](#deployment--operations)

---

## 🎯 System Overview

**POS-2** is a comprehensive **Multi-Tenant Point of Sale (POS) System** built with Laravel 12, designed to manage multiple independent businesses from a single application instance. Each tenant operates in complete isolation with their own database, users, products, customers, and settings.

### Key Characteristics

- **Multi-Tenant Architecture**: Complete data isolation per tenant
- **Domain-Based Routing**: Tenants accessed via subdomains or custom domains
- **Subscription-Based**: Plan and module-based feature access
- **Payment Gateway Integration**: Multiple payment methods supported
- **Comprehensive POS**: Full-featured point of sale system
- **Inventory Management**: Advanced stock tracking and management
- **Accounting System**: Complete financial management
- **Customer Management**: Loyalty points, store credit, and wallet system

---

## 🏗️ Architecture & Design

### Multi-Tenancy Model

#### Central Database
- **Purpose**: Manages system-wide data
- **Contains**:
  - Tenant records and domains
  - Subscription plans and modules
  - Payment invoices
  - Super admin users
  - System settings

#### Tenant Databases
- **Purpose**: Isolated data per tenant
- **Naming Convention**: `tenant{tenant_id}` (e.g., `tenantdemo1`)
- **Contains**:
  - Users, roles, and permissions
  - Products and inventory
  - Customers and sales
  - Accounting data
  - Settings and configurations

#### Domain Routing
- **Central Domain**: Main application domain (e.g., `your-domain.com`)
- **Tenant Domains**: Subdomains or custom domains (e.g., `tenant1.your-domain.com`)
- **Routing Logic**: Middleware automatically detects tenant from domain

### Technology Stack

| Component | Technology |
|-----------|-----------|
| **Backend Framework** | Laravel 12 (PHP 8.2+) |
| **Database** | PostgreSQL 12+ (Primary) / MySQL 8.0+ (Supported) |
| **Frontend** | Blade Templates + React.js 18 |
| **Styling** | Tailwind CSS 4.0 |
| **Multi-Tenancy** | Stancl Tenancy Package v3.9 |
| **Payment Gateways** | bKash, PipraPay, UddoktaPay |
| **Asset Bundling** | Vite 7.0 |
| **Queue System** | Laravel Queue (Database driver) |

### System Components

```
┌─────────────────────────────────────────────────────────────┐
│                    Central Application                      │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐    │
│  │ Super Admin  │  │   Tenant     │  │   Payment    │    │
│  │   Panel      │  │  Management  │  │   Gateway    │    │
│  └──────────────┘  └──────────────┘  └──────────────┘    │
└─────────────────────────────────────────────────────────────┘
                          │
        ┌─────────────────┼─────────────────┐
        │                 │                 │
   ┌────▼────┐      ┌────▼────┐      ┌────▼────┐
   │ Tenant  │      │ Tenant  │      │ Tenant  │
   │   1     │      │   2     │      │   3     │
   └─────────┘      └─────────┘      └─────────┘
        │                 │                 │
   ┌────▼────┐      ┌────▼────┐      ┌────▼────┐
   │  DB 1   │      │  DB 2   │      │  DB 3   │
   └─────────┘      └─────────┘      └─────────┘
```

---

## 🎯 Core Features & Modules

### 1. Super Admin Panel

#### Tenant Management
- **Create Tenant**: Set up new tenant with domain, admin credentials, and plan
- **Edit Tenant**: Update tenant information and settings
- **Suspend/Activate**: Control tenant access
- **Delete Tenant**: Remove tenant and associated database
- **Master Password Access**: Super admin can access any tenant with master password
- **Usage Statistics**: Track tenant activity and resource usage

#### Plan & Module Management
- **Plans**: Basic, Pro, Enterprise tiers with different pricing
- **Modules**: Feature-based modules (POS, Inventory, Sales, Customers, Reports, etc.)
- **Plan-Module Linking**: Assign modules to plans
- **Feature Access Control**: Tenants only access features in their plan

#### Invoice & Payment Management
- **Invoice Generation**: Automatic invoice creation for paid plans
- **Payment Processing**: Multiple payment gateway support
- **Payment Tracking**: Monitor payment status and history
- **Tenant Activation**: Activate tenant after successful payment

#### Settings
- **Payment Gateway Configuration**: Configure bKash, PipraPay, UddoktaPay
- **System Settings**: Global application settings
- **Email Configuration**: SMTP settings for notifications

### 2. Point of Sale (POS) System

#### Features
- **Fast Checkout**: Quick product scanning and checkout
- **Multiple Payment Methods**:
  - Cash
  - Card
  - bKash (mobile payment)
  - Wallet (customer store credit)
  - Due (credit sales)
- **Customer Selection**: Quick customer lookup and selection
- **Product Search**: Barcode scanning and text search
- **Discount Application**: Percentage or fixed amount discounts
- **Manager Override**: PIN-protected discount and price overrides
- **Receipt Printing**: Print or email receipts
- **Cart Management**: Add, remove, update quantities

#### POS Workflow
1. Open POS interface
2. Scan/search products
3. Select customer (optional)
4. Apply discounts (if needed, requires manager PIN)
5. Select payment method
6. Process payment
7. Print/email receipt
8. Complete sale

### 3. Inventory Management

#### Product Management
- **Product CRUD**: Create, read, update, delete products
- **Product Variants**: Size, color, and other attribute variants
- **Product Attributes**: Custom attributes (e.g., Brand, Material)
- **Price Tiers**: Different prices for different customer groups
- **Composite Products**: Products made from multiple items
- **Barcode Management**: Assign and track barcodes
- **Product Images**: Upload and manage product images

#### Stock Management
- **Warehouse Management**: Multiple warehouse locations
- **Stock Tracking**: Real-time stock levels per warehouse
- **Stock Ledger**: Complete audit trail of stock movements
- **Stock Adjustments**: Manual stock corrections
- **Batch/Expiry Management**: Track batches and expiry dates
- **Low Stock Alerts**: Notifications for low inventory

#### Purchase Orders
- **Create PO**: Create purchase orders from suppliers
- **Approve PO**: Approval workflow for purchase orders
- **Receive Stock**: Receive items from purchase orders
- **PO Reminders**: Automated reminders for pending POs
- **PO History**: Track all purchase order activities

### 4. Sales Management

#### Sales Orders
- **Create Sales Order**: Manual sales order creation
- **View Sales History**: Complete sales transaction history
- **Sales Details**: Detailed view of each sale
- **Complete Sales**: Mark sales as completed
- **Void Sales**: Cancel sales (requires authorization)
- **Suspend/Resume**: Suspend sales for later completion
- **Payment Collection**: Collect due payments from sales

#### Sales Reports
- **Sales Analytics**: Revenue, profit, and trend analysis
- **Product Performance**: Best-selling products
- **Customer Analytics**: Customer purchase patterns
- **Time-based Reports**: Daily, weekly, monthly reports

### 5. Customer System

#### Customer Management
- **Customer Profiles**: Complete customer information
- **Customer History**: Purchase history and transactions
- **Customer Search**: Quick customer lookup

#### Loyalty Points System
- **Earn Points**: Automatic points on purchases
- **Redeem Points**: Use points for discounts
- **Points History**: Track all points transactions
- **Points Settings**: Configure earning and redemption rates

#### Store Credit & Wallet
- **Store Credit**: Credit balance for customers
- **Wallet Balance**: Net balance (credit - due)
- **Due Amount**: Track customer outstanding payments
- **Credit Transactions**: Add, deduct, and transfer credits
- **Credit History**: Complete audit trail

### 6. Accounting System

#### Chart of Accounts
- **Account Groups**: Organize accounts by type
- **Ledger Accounts**: Main accounting accounts
- **Sub-Ledgers**: Detailed sub-accounts
- **Account Hierarchy**: Parent-child account relationships

#### Voucher Entry
- **Journal Vouchers**: General journal entries
- **Payment Vouchers**: Payment transactions
- **Receipt Vouchers**: Receipt transactions
- **Voucher Posting**: Post vouchers to ledger
- **Voucher Cancellation**: Cancel posted vouchers

#### Financial Reports
- **Ledger Statement**: Account-wise statements
- **Trial Balance**: Trial balance report
- **Income Statement**: Profit & Loss statement
- **Balance Sheet**: Assets and liabilities
- **Cash Flow**: Cash flow statement
- **Outstanding Report**: Receivables and payables

#### Accounting Years
- **Year Management**: Create and manage accounting years
- **Year Locking**: Lock closed years
- **Current Year**: Set active accounting year

### 7. Accounts & Banking System

#### Core Accounts
- **Expenses**: Expense tracking, attachments, category-wise classification, and reporting
- **Expense Categories**: Hierarchy and classification of expense types
- **Income & Profit**: Profit & Loss calculation, revenue monitoring, and PIN-secured verification
- **Capital Amounts**: Capital investment tracking, partner equity contributions, and adjustments

#### Business Loans & Liabilities
- **Loan Recording**: Disburse incoming loans into designated bank/cash accounts with interest rate and term
- **Installment Management**: Automated installment scheduling, tracking principal vs interest
- **Loan Repayments**: Record repayments with auto-calculated interest and outstanding balance reductions
- **Liability Audit**: Complete historical ledger of disbursements and repayments

#### Banks & Cash Management
- **Bank Accounts**: Multiple bank account management with balance tracking
- **Fund Transfers**: Inter-bank and bank-to-cash fund transfers with audit trail
- **Cash Movements**: Track physical cash register deposits and withdrawals

### 8. Payment Gateway Integration

#### Supported Gateways

**bKash**
- Tokenized payment integration
- Sandbox and production modes
- Automatic payment verification

**PipraPay**
- Full API integration
- Webhook support for payment notifications
- Payment status tracking

**UddoktaPay**
- Full API integration
- Webhook support
- Real-time payment updates

#### Payment Flow
1. Invoice generated for tenant creation
2. User selects payment method
3. Redirect to payment gateway
4. Payment processed
5. Webhook/callback received
6. Payment verified
7. Tenant activated

### 8. Subscription & Billing

#### Plans
- **Basic Plan**: Core POS features
- **Pro Plan**: Advanced features
- **Enterprise Plan**: All features + custom modules

#### Modules
- Core modules: POS, Inventory, Sales, Customers, Reports
- Additional modules: Purchase Orders, Accounting, Coupons, Store Credit, Loyalty Points, Price Tiers

#### Billing Process
1. Super admin creates tenant
2. Plan selected (free or paid)
3. If paid: Invoice generated
4. Payment processed
5. Tenant activated after payment
6. Modules enabled based on plan

---

## 🔄 Workflows & Processes

### Tenant Creation Workflow

```
1. Super Admin Login
   ↓
2. Navigate to Tenants → Create
   ↓
3. Fill Tenant Details:
   - Tenant ID (unique identifier)
   - Domain (subdomain or custom domain)
   - Admin Name, Email, Password
   - Plan Selection
   ↓
4. If Paid Plan:
   - Invoice Generated
   - Redirect to Payment Page
   - Process Payment
   ↓
5. Tenant Creation Process:
   - Tenant Record Created
   - Database Created (tenant{id})
   - Domain Mapped
   - Migrations Run
   - Seeders Executed:
     * PermissionSeeder
     * TenantDatabaseSeeder
     * ReceiptTemplateSeeder
   - Admin User Created
   ↓
6. Tenant Activated
   ↓
7. Access Tenant:
   - Via domain: http://tenant1.your-domain.com
   - Login with admin credentials
```

### Sales Order Workflow

```
1. Open POS Interface
   ↓
2. Add Products:
   - Scan barcode OR
   - Search by name
   - Select product variant (if applicable)
   ↓
3. Select Customer (Optional):
   - Search customer
   - Select or create new
   ↓
4. Apply Discounts (Optional):
   - Enter discount amount/percentage
   - Manager PIN required for override
   ↓
5. Select Payment Method:
   - Cash
   - Card
   - bKash
   - Wallet (if customer selected)
   - Due (credit sale)
   ↓
6. Process Payment:
   - If bKash: Redirect to gateway
   - If Wallet: Deduct from balance
   - If Due: Create due record
   ↓
7. Complete Sale:
   - Stock updated
   - Sales order created
   - Customer points updated (if applicable)
   - Accounting entries created (if enabled)
   ↓
8. Print/Email Receipt
```

### Purchase Order Workflow

```
1. Create Purchase Order:
   - Select supplier
   - Add products and quantities
   - Set expected delivery date
   ↓
2. Submit for Approval:
   - PO status: Pending
   ↓
3. Approve PO (if required):
   - Manager approval
   - PO status: Approved
   ↓
4. Receive Stock:
   - Open receive form
   - Enter received quantities
   - Select warehouse
   - Update batch/expiry (if applicable)
   ↓
5. Complete Receipt:
   - Stock updated
   - PO status: Completed
   - Accounting entries created
```

### Payment Collection Workflow

```
1. View Sales Orders with Due Amount
   ↓
2. Select Sales Order
   ↓
3. Click "Make Payment"
   ↓
4. Enter Payment Details:
   - Payment method
   - Amount
   - Reference number
   ↓
5. Process Payment:
   - Payment record created
   - Due amount updated
   - Customer wallet updated (if applicable)
   - Accounting entries created
```

---

## 🗄️ Database Structure

### Central Database Tables

| Table | Purpose |
|-------|---------|
| `tenants` | Tenant records |
| `domains` | Domain mappings for tenants |
| `plans` | Subscription plans |
| `modules` | Available modules |
| `plan_module` | Plan-module relationships |
| `invoices` | Payment invoices |
| `users` | Super admin users |
| `settings` | System settings |

### Tenant Database Tables

#### Core Tables
- `users` - Tenant users
- `roles` - User roles
- `permissions` - System permissions
- `role_user` - User-role assignments
- `permission_role` - Role-permission assignments

#### Product & Inventory
- `categories` - Product categories
- `products` - Product master data
- `product_variants` - Product variants
- `product_attributes` - Product attributes
- `product_attribute_values` - Attribute values
- `product_price_tiers` - Price tiers
- `composite_products` - Composite product definitions
- `composite_product_items` - Composite product components
- `warehouses` - Warehouse locations
- `batches` - Batch/expiry tracking
- `stock_ledger` - Stock movement ledger

#### Sales & Customers
- `customers` - Customer data
- `sales_orders` - Sales transactions
- `sales_order_items` - Sales order line items
- `payments` - Payment records
- `store_credit_transactions` - Store credit transactions
- `coupons` - Discount coupons

#### Purchasing
- `suppliers` - Supplier information
- `purchase_orders` - Purchase orders
- `purchase_order_items` - PO line items
- `po_reminders` - PO reminder records

#### Accounting
- `account_groups` - Account group hierarchy
- `ledger_accounts` - Main ledger accounts
- `sub_ledgers` - Sub-ledger accounts
- `accounting_years` - Accounting year management
- `vouchers` - Accounting vouchers
- `voucher_entries` - Voucher line items
- `ledger_transactions` - Posted ledger transactions
- `accounting_audit_logs` - Accounting audit trail

#### System
- `settings` - Tenant settings
- `audit_logs` - System audit logs
- `cash_register_sessions` - Cash register sessions
- `receipt_templates` - Receipt templates
- `payment_gateways` - Payment gateway configurations
- `employees` - Employee records
- `manager_pin_overrides` - Manager PIN override logs

---

## 🔐 Authentication & Authorization

### Super Admin Authentication

- **Route**: `/super-admin/login`
- **Middleware**: `SuperAdminMiddleware`
- **Storage**: Central database `users` table
- **Session**: Central session storage
- **Default Credentials**: `admin@pos.local` / `password`

### Tenant Authentication

- **Route**: `/login` (on tenant domain)
- **Middleware**: `TenantAuth`
- **Storage**: Tenant database `users` table
- **Session**: Tenant-specific session storage
- **Cross-Domain Access**: Super admin can access with master password

### Authorization System

#### Role-Based Access Control (RBAC)

**Default Roles:**
- **Admin**: Full access to all features
- **Manager**: Most features, some restrictions
- **Cashier**: Limited to POS and basic operations

**Permission System:**
- Granular permissions per feature
- Permissions assigned to roles
- Users assigned to roles
- Middleware checks permissions on routes

**Permission Examples:**
- `pos.access` - Access POS system
- `products.view` - View products
- `products.create` - Create products
- `products.edit` - Edit products
- `products.delete` - Delete products
- `sales-orders.view` - View sales orders
- `sales-orders.create` - Create sales orders
- `inventory.adjust` - Adjust inventory
- `customers.view` - View customers
- `accounting.view` - View accounting

#### Manager PIN System

- **Purpose**: Additional security for sensitive operations
- **Use Cases**:
  - Discount overrides
  - Price overrides
  - Void sales
  - Stock adjustments
- **Storage**: Encrypted in database
- **Audit**: All PIN uses logged

---

## 💳 Payment Processing

### Payment Methods

1. **Cash**
   - Direct cash payment
   - No gateway integration
   - Immediate confirmation

2. **Card**
   - Card payment processing
   - Manual entry or card reader
   - Receipt generation

3. **bKash**
   - Mobile payment gateway
   - Tokenized integration
   - Redirect flow
   - Automatic verification

4. **Wallet**
   - Customer store credit
   - Balance check before payment
   - Balance deduction

5. **Due**
   - Credit sales
   - Customer due tracking
   - Payment collection later

### Payment Gateway Configuration

#### bKash Configuration
```env
BKASH_SANDBOX=true
BKASH_APP_KEY=your_app_key
BKASH_APP_SECRET=your_app_secret
BKASH_USERNAME=your_username
BKASH_PASSWORD=your_password
```

#### PipraPay Configuration
```env
PIPRAPAY_SANDBOX=true
PIPRAPAY_API_KEY=your_api_key
PIPRAPAY_API_SECRET=your_api_secret
```

#### UddoktaPay Configuration
```env
UDDOKTAPAY_SANDBOX=true
UDDOKTAPAY_API_KEY=your_api_key
```

### Payment Flow

```
1. User Initiates Payment
   ↓
2. Payment Method Selected
   ↓
3. If Gateway Payment:
   - Redirect to Gateway
   - User Completes Payment
   - Callback/Webhook Received
   ↓
4. Payment Verification:
   - Verify payment status
   - Check amount matches
   - Validate transaction ID
   ↓
5. Payment Recorded:
   - Payment record created
   - Invoice updated
   - Tenant activated (if applicable)
   ↓
6. Confirmation:
   - Success message
   - Receipt generated
```

---

## 🔌 API & Integration

### API Endpoints

#### POS API
- `GET /api/pos/products` - Get products for POS
- `GET /api/pos/customers/{id}/wallet` - Get customer wallet balance
- `POST /api/pos/sales` - Create sales order
- `POST /api/pos/payments` - Process payment

#### Product API
- `GET /api/products` - List products
- `POST /api/products` - Create product
- `PUT /api/products/{id}` - Update product
- `DELETE /api/products/{id}` - Delete product

#### Customer API
- `GET /api/customers` - List customers
- `POST /api/customers` - Create customer
- `GET /api/customers/{id}` - Get customer details

### Webhook Endpoints

- `POST /super-admin/piprapay/webhook` - PipraPay webhook
- `POST /super-admin/uddoktapay/webhook` - UddoktaPay webhook

---

## 🛠️ Development Workflow

### Local Development Setup

```bash
# 1. Clone repository
git clone <repository-url>
cd maccpro

# 2. Install dependencies
composer install
npm install

# 3. Configure environment
cp .env.example .env
php artisan key:generate

# 4. Setup database
php artisan migrate
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder
php artisan db:seed --class=Database\\Seeders\\PlanModuleSeeder

# 5. Build assets
npm run build

# 6. Start development server
composer run dev
# OR separately:
php artisan serve
npm run dev
php artisan queue:work
```

### Code Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Web/          # Web controllers
│   │   ├── API/          # API controllers
│   │   └── SuperAdmin/   # Super admin controllers
│   ├── Middleware/       # Custom middleware
│   └── Requests/         # Form requests
├── Models/               # Eloquent models
├── Services/             # Business logic services
├── Jobs/                 # Queue jobs
└── Traits/               # Reusable traits

database/
├── migrations/           # Central migrations
├── migrations/tenant/   # Tenant migrations
└── seeders/             # Database seeders

resources/
├── views/                # Blade templates
├── js/                   # React components
└── css/                  # Stylesheets

routes/
├── web.php              # Central routes
├── tenant.php           # Tenant routes
└── api.php              # API routes
```

### Testing

```bash
# Run tests
php artisan test

# Run specific test
php artisan test --filter TestName
```

### Code Quality

```bash
# Format code
./vendor/bin/pint

# Check code style
./vendor/bin/pint --test
```

---

## 🚀 Deployment & Operations

### Production Deployment

See `VPS_DEPLOYMENT_GUIDE.md` for detailed deployment instructions.

### Key Operations

#### Tenant Management
```bash
# List tenants
php artisan tenants:list

# Migrate tenant database
php artisan tenants:migrate

# Seed tenant database
php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\TenantDatabaseSeeder

# Run command for tenant
php artisan tenants:run {tenant_id} -- tinker
```

#### Cache Management
```bash
# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Cache for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

#### Queue Management
```bash
# Process queue
php artisan queue:work

# Restart queue workers
php artisan queue:restart
```

### Monitoring

#### Log Files
- Application: `storage/logs/laravel.log`
- Queue: `storage/logs/queue.log`
- Tenant-specific: `storage/logs/tenant{id}.log`

#### Health Checks
- Database connectivity
- Queue worker status
- Storage permissions
- Cache functionality

### Backup Strategy

#### Database Backup
```bash
# Backup central database
pg_dump -U user central_db > backup_central.sql

# Backup tenant database
pg_dump -U user tenant{id} > backup_tenant{id}.sql
```

#### File Backup
```bash
# Backup storage
tar -czf storage_backup.tar.gz storage/
```

---

## 📊 System Requirements

### Server Requirements
- **PHP**: 8.2 or higher
- **Database**: PostgreSQL 12+ or MySQL 8.0+
- **Web Server**: Nginx or Apache
- **Node.js**: 18+ (for asset compilation)
- **Composer**: Latest version
- **Memory**: Minimum 2GB RAM (4GB+ recommended)
- **Storage**: 20GB+ free space

### PHP Extensions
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

---

## 🔒 Security Features

- **Data Isolation**: Complete tenant data separation
- **Role-Based Access Control**: Granular permissions
- **Manager PIN**: Additional security for sensitive operations
- **Audit Logging**: Complete activity tracking
- **CSRF Protection**: Laravel built-in CSRF protection
- **SQL Injection Prevention**: Eloquent ORM protection
- **XSS Protection**: Blade template escaping
- **Secure Payment Processing**: Encrypted payment data
- **Session Security**: Secure session handling

---

## 📈 Scalability

- **Multi-Tenant Architecture**: Supports unlimited tenants
- **Isolated Databases**: Performance isolation per tenant
- **Queue System**: Background job processing
- **Caching**: Improved performance with caching
- **Optimized Queries**: Efficient database queries
- **Asset Optimization**: Minified and compressed assets

---

## 📝 Key URLs

### Central (Super Admin)
- Dashboard: `/super-admin/dashboard`
- Tenants: `/super-admin/tenants`
- Create Tenant: `/super-admin/tenants/create`
- Invoices: `/super-admin/invoices`
- Settings: `/super-admin/settings`
- Login: `/super-admin/login`

### Tenant
- Login: `/login`
- Dashboard: `/dashboard`
- POS: `/pos`
- Products: `/products`
- Customers: `/customers`
- Sales Orders: `/sales-orders`
- Reports: `/reports`
- Settings: `/settings`

---

## 🎨 UI/UX Features

- Modern gradient design
- Responsive mobile-friendly layouts
- Real-time updates
- Smooth animations
- Color-coded status indicators
- Tabbed interfaces
- Card-based layouts
- Search and filter functionality
- Pagination for large datasets
- Toast notifications
- Modal dialogs
- Loading states

---

**Version**: 1.0  
**Last Updated**: December 29, 2025  
**License**: MIT

