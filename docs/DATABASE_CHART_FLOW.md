# Database Structure Chart Flow

## System Architecture Flow

```mermaid
graph TB
    subgraph "Central Database (Main)"
        A[Tenants] --> B[Plans]
        A --> C[Domains]
        B --> D[Modules]
        B --> E[Plan_Module]
        F[Users] --> A
        G[Invoices] --> A
        H[System_Settings]
    end
    
    subgraph "Tenant Database (demo)"
        I[Users] --> J[Roles]
        J --> K[Permissions]
        I --> L[Customers]
        I --> M[Suppliers]
        I --> N[Products]
        I --> O[Warehouses]
        N --> P[Stock_Ledgers]
        L --> Q[Sales_Orders]
        Q --> R[Sales_Order_Items]
        M --> S[Purchase_Orders]
        S --> T[Purchase_Order_Items]
        Q --> U[Payments]
        P --> O
        P --> N
        V[Accounting_Years] --> W[Ledger_Accounts]
        W --> X[Sub_Ledgers]
        W --> Y[Vouchers]
        Y --> Z[Voucher_Entries]
        AA[Capital_Amounts]
        BB[Expenses]
        CC[Incomes]
        DD[Settings]
        EE[Receipt_Templates]
    end
    
    A -.->|Creates| I
    A -.->|Manages| DD
```

## Database Relationship Flow

```mermaid
erDiagram
    CENTRAL_TENANTS ||--o{ TENANT_DATABASES : "has"
    CENTRAL_TENANTS ||--o{ CENTRAL_DOMAINS : "has"
    CENTRAL_TENANTS }o--|| CENTRAL_PLANS : "subscribes"
    CENTRAL_PLANS ||--o{ CENTRAL_PLAN_MODULE : "includes"
    CENTRAL_PLAN_MODULE }o--|| CENTRAL_MODULES : "references"
    
    TENANT_USERS ||--o{ TENANT_USER_ROLE : "has"
    TENANT_USER_ROLE }o--|| TENANT_ROLES : "references"
    TENANT_ROLES ||--o{ TENANT_ROLE_PERMISSION : "has"
    TENANT_ROLE_PERMISSION }o--|| TENANT_PERMISSIONS : "references"
    
    TENANT_PRODUCTS ||--o{ TENANT_STOCK_LEDGERS : "tracks"
    TENANT_WAREHOUSES ||--o{ TENANT_STOCK_LEDGERS : "stores"
    TENANT_PRODUCTS ||--o{ TENANT_SALES_ORDER_ITEMS : "sold_in"
    TENANT_PRODUCTS ||--o{ TENANT_PURCHASE_ORDER_ITEMS : "purchased_in"
    
    TENANT_CUSTOMERS ||--o{ TENANT_SALES_ORDERS : "places"
    TENANT_SALES_ORDERS ||--o{ TENANT_SALES_ORDER_ITEMS : "contains"
    TENANT_SALES_ORDERS ||--o{ TENANT_PAYMENTS : "paid_by"
    
    TENANT_SUPPLIERS ||--o{ TENANT_PURCHASE_ORDERS : "supplies"
    TENANT_PURCHASE_ORDERS ||--o{ TENANT_PURCHASE_ORDER_ITEMS : "contains"
    
    TENANT_ACCOUNTING_YEARS ||--o{ TENANT_LEDGER_ACCOUNTS : "manages"
    TENANT_LEDGER_ACCOUNTS ||--o{ TENANT_SUB_LEDGERS : "has"
    TENANT_LEDGER_ACCOUNTS ||--o{ TENANT_VOUCHERS : "posted_to"
    TENANT_VOUCHERS ||--o{ TENANT_VOUCHER_ENTRIES : "contains"
    
    TENANT_WAREHOUSES ||--o{ TENANT_CAPITAL_AMOUNTS : "receives"
```

## Data Flow Chart

```mermaid
flowchart TD
    Start([System Start]) --> CheckTenant{Check Tenant}
    CheckTenant -->|Central| CentralDB[Central Database]
    CheckTenant -->|Tenant| TenantDB[Tenant Database]
    
    CentralDB --> TenantList[List Tenants]
    TenantList --> SelectTenant[Select Tenant]
    SelectTenant --> LoadTenantDB[Load Tenant Database]
    
    TenantDB --> Auth[Authentication]
    Auth -->|Success| UserAccess[User Access Control]
    Auth -->|Fail| Reject[Access Denied]
    
    UserAccess --> ModuleCheck{Module Enabled?}
    ModuleCheck -->|Yes| AllowAccess[Allow Access]
    ModuleCheck -->|No| BlockAccess[Block Access]
    
    AllowAccess --> SalesModule[Sales Module]
    AllowAccess --> PurchaseModule[Purchase Module]
    AllowAccess --> InventoryModule[Inventory Module]
    AllowAccess --> AccountingModule[Accounting Module]
    
    SalesModule --> SalesOrder[Create Sales Order]
    SalesOrder --> StockOut[Stock Out Transaction]
    StockOut --> UpdateStock[Update Stock Ledger]
    UpdateStock --> UpdateProduct[Update Product Stock]
    
    PurchaseModule --> PurchaseOrder[Create Purchase Order]
    PurchaseOrder --> StockIn[Stock In Transaction]
    StockIn --> UpdateStock
    
    InventoryModule --> ViewStock[View Stock Report]
    ViewStock --> StockLedger[Query Stock Ledger]
    
    AccountingModule --> CreateVoucher[Create Voucher]
    CreateVoucher --> PostLedger[Post to Ledger]
    PostLedger --> UpdateBalance[Update Account Balance]
```

## Central Database Structure Chart

```mermaid
graph LR
    subgraph "Central DB - 28 Tables"
        A1[tenants<br/>16 cols, 3 rows]
        A2[plans<br/>17 cols, 3 rows]
        A3[modules<br/>12 cols, 41 rows]
        A4[plan_module<br/>5 cols, 99 rows]
        A5[domains<br/>5 cols, 3 rows]
        A6[users<br/>9 cols, 1 row]
        A7[invoices<br/>30 cols, 1 row]
        A8[migrations<br/>3 cols, 26 rows]
        A9[system_settings<br/>9 cols]
        A10[Other Tables<br/>19 tables]
    end
    
    A1 --> A2
    A1 --> A5
    A2 --> A4
    A3 --> A4
    A1 --> A7
```

## Tenant Database Structure Chart

```mermaid
graph TB
    subgraph "Tenant DB - 50 Tables"
        subgraph "Core Tables"
            B1[users<br/>10 cols]
            B2[settings<br/>9 cols]
            B3[migrations<br/>3 cols, 70 rows]
        end
        
        subgraph "Product Management"
            B4[products<br/>25 cols, 13 rows]
            B5[categories<br/>12 cols, 3 rows]
            B6[warehouses<br/>29 cols, 1 row]
            B7[stock_ledgers<br/>20 cols, 68 rows]
            B8[batches<br/>16 cols, 12 rows]
        end
        
        subgraph "Sales & Orders"
            B9[customers<br/>23 cols, 14 rows]
            B10[sales_orders<br/>42 cols, 37 rows]
            B11[sales_order_items<br/>19 cols, 73 rows]
            B12[payments<br/>15 cols, 8 rows]
        end
        
        subgraph "Purchase & Suppliers"
            B13[suppliers<br/>19 cols, 7 rows]
            B14[purchase_orders<br/>27 cols, 9 rows]
            B15[purchase_order_items<br/>16 cols, 23 rows]
        end
        
        subgraph "Accounting"
            B16[accounting_years<br/>12 cols, 3 rows]
            B17[ledger_accounts<br/>18 cols, 22 rows]
            B18[sub_ledgers<br/>16 cols, 5 rows]
            B19[vouchers<br/>22 cols, 36 rows]
            B20[voucher_entries<br/>12 cols, 102 rows]
            B21[capital_amounts<br/>13 cols, 2 rows]
            B22[expenses<br/>14 cols, 3 rows]
            B23[incomes<br/>14 cols, 3 rows]
        end
        
        subgraph "User Management"
            B24[roles<br/>9 cols, 3 rows]
            B25[permissions<br/>8 cols, 59 rows]
            B26[role_permission<br/>5 cols, 89 rows]
            B27[user_role<br/>5 cols, 2 rows]
        end
    end
    
    B1 --> B24
    B24 --> B25
    B4 --> B7
    B6 --> B7
    B9 --> B10
    B10 --> B11
    B10 --> B12
    B13 --> B14
    B14 --> B15
    B16 --> B17
    B17 --> B18
    B17 --> B19
    B19 --> B20
```

## Transaction Flow Chart

```mermaid
sequenceDiagram
    participant User
    participant SalesOrder
    participant StockService
    participant StockLedger
    participant Product
    participant Warehouse
    participant Accounting
    
    User->>SalesOrder: Create Sales Order
    SalesOrder->>StockService: Check Stock Availability
    StockService->>Product: Get Current Stock
    Product-->>StockService: Return Stock Qty
    StockService-->>SalesOrder: Stock Available
    
    SalesOrder->>SalesOrder: Mark as Completed
    SalesOrder->>StockService: Record Stock Out
    StockService->>StockLedger: Create Transaction
    StockLedger->>Product: Update Stock Quantity
    StockService->>Warehouse: Update Warehouse Stock
    
    SalesOrder->>Accounting: Post to Ledger
    Accounting->>Accounting: Create Voucher Entries
    Accounting->>Accounting: Update Account Balances
```

## Module Access Flow

```mermaid
flowchart TD
    UserLogin[User Login] --> CheckPlan{Check User Plan}
    CheckPlan -->|Basic Plan| BasicModules[Basic Modules Only]
    CheckPlan -->|Pro Plan| ProModules[Pro + Basic Modules]
    CheckPlan -->|Enterprise| AllModules[All Modules]
    
    BasicModules --> Sales[Sales Module]
    BasicModules --> Purchase[Purchase Module]
    BasicModules --> Inventory[Inventory Module]
    
    ProModules --> BasicModules
    ProModules --> Accounting[Accounting Module]
    ProModules --> Reports[Advanced Reports]
    
    AllModules --> ProModules
    AllModules --> Advanced[Advanced Features]
    AllModules --> API[API Access]
    
    Sales --> SalesAccess[Access Granted]
    Purchase --> PurchaseAccess[Access Granted]
    Inventory --> InventoryAccess[Access Granted]
    Accounting --> AccountingAccess[Access Granted]
```

## Stock Management Flow

```mermaid
flowchart LR
    A[Product Created] --> B[Stock Ledger Entry]
    C[Purchase Order] --> D[Receive Items]
    D --> E[Stock In Transaction]
    E --> B
    F[Sales Order] --> G[Complete Order]
    G --> H[Stock Out Transaction]
    H --> B
    I[Adjustment] --> J[Stock Adjustment]
    J --> B
    B --> K[Update Product Stock]
    B --> L[Update Warehouse Stock]
    K --> M[Stock Report]
    L --> M
```

## Accounting Flow

```mermaid
flowchart TD
    A[Accounting Year Created] --> B[Create Account Groups]
    B --> C[Create Ledger Accounts]
    C --> D[Create Sub Ledgers]
    
    E[Sales Order Completed] --> F[Post to Ledger]
    G[Purchase Order Received] --> F
    H[Expense Created] --> F
    I[Capital Amount Added] --> F
    
    F --> J[Create Voucher]
    J --> K[Create Voucher Entries]
    K --> L[Update Ledger Accounts]
    L --> M[Update Sub Ledgers]
    M --> N[Generate Reports]
    
    N --> O[Balance Sheet]
    N --> P[Income Statement]
    N --> Q[Trial Balance]
    N --> R[Cash Flow]
```

## Quick Reference Table

### Central Database Tables (28)

| Category | Tables | Count |
|----------|--------|-------|
| **Tenant Management** | tenants, domains | 2 |
| **Plan Management** | plans, modules, plan_module | 3 |
| **User Management** | users, password_reset_tokens | 2 |
| **Billing** | invoices | 1 |
| **System** | system_settings, migrations | 2 |
| **Cache/Queue** | cache, cache_locks, jobs, failed_jobs, job_batches | 5 |
| **Other** | sessions, personal_access_tokens, categories, currencies, chats, messages, leads, super_admin_* | 13 |

### Tenant Database Tables (50)

| Category | Tables | Count |
|----------|--------|-------|
| **Core** | users, settings, migrations | 3 |
| **Products** | products, categories, product_attributes, product_variants, product_price_tiers, composite_products | 6 |
| **Inventory** | warehouses, stock_ledgers, batches | 3 |
| **Sales** | customers, sales_orders, sales_order_items, payments, coupons | 5 |
| **Purchase** | suppliers, purchase_orders, purchase_order_items, po_reminders | 4 |
| **Accounting** | accounting_years, account_groups, ledger_accounts, sub_ledgers, vouchers, voucher_entries, ledger_transactions, accounting_audit_logs | 8 |
| **Financial** | capital_amounts, expenses, incomes, expense_categories | 4 |
| **User Management** | roles, permissions, role_permission, user_role, employees | 5 |
| **Other** | audit_logs, notifications, receipt_templates, payment_gateways, cash_register_sessions, customer_store_credit_transactions, manager_pin_overrides, sessions, password_reset_tokens | 9 |

## Database Connection Flow

```
┌─────────────────────────────────────────────────────────┐
│                    Application Start                     │
└────────────────────┬────────────────────────────────────┘
                     │
                     ▼
         ┌───────────────────────┐
         │  Detect Tenant Domain │
         └───────────┬────────────┘
                     │
         ┌───────────▼────────────┐
         │  Query Central DB      │
         │  (tenants table)       │
         └───────────┬────────────┘
                     │
         ┌───────────▼────────────┐
         │  Get Tenant Config     │
         │  - Database Name      │
         │  - Connection Details │
         └───────────┬────────────┘
                     │
         ┌───────────▼────────────┐
         │  Switch to Tenant DB   │
         └───────────┬────────────┘
                     │
         ┌───────────▼────────────┐
         │  Execute Tenant Query  │
         └────────────────────────┘
```

## Key Relationships Summary

### Central → Tenant
- **Tenants** table stores tenant information
- Each tenant has its own **separate database**
- **Plans** determine which **Modules** are available
- **Plan_Module** links plans to modules

### Tenant Internal Relationships
- **Users** → **Roles** → **Permissions** (Access Control)
- **Products** ↔ **Stock_Ledgers** ↔ **Warehouses** (Inventory)
- **Customers** → **Sales_Orders** → **Sales_Order_Items** (Sales)
- **Suppliers** → **Purchase_Orders** → **Purchase_Order_Items** (Purchasing)
- **Accounting_Years** → **Ledger_Accounts** → **Sub_Ledgers** (Accounting)
- **Vouchers** → **Voucher_Entries** → **Ledger_Accounts** (Posting)

---

**Note:** This chart-flow can be viewed in any Markdown viewer that supports Mermaid diagrams (GitHub, GitLab, VS Code with Mermaid extension, etc.)
