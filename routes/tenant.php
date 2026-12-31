<?php

declare(strict_types=1);

use App\Modules\Accounting\UI\WEB\Controllers\AccountGroupController;
use App\Modules\Accounting\UI\WEB\Controllers\AccountingReportController;
use App\Modules\Accounting\UI\WEB\Controllers\AccountingSyncController;
use App\Modules\Accounting\UI\WEB\Controllers\AccountingYearController;
use App\Modules\Accounting\UI\WEB\Controllers\CapitalAmountController;
use App\Modules\Accounting\UI\WEB\Controllers\DueTransactionController;
use App\Modules\Accounting\UI\WEB\Controllers\ExpenseCategoryController;
use App\Modules\Accounting\UI\WEB\Controllers\ExpenseController;
use App\Modules\Accounting\UI\WEB\Controllers\IncomeController;
use App\Modules\Accounting\UI\WEB\Controllers\LedgerAccountController;
use App\Modules\Accounting\UI\WEB\Controllers\SubLedgerController;
use App\Modules\Accounting\UI\WEB\Controllers\VoucherController;
use App\Modules\Banking\UI\WEB\Controllers\BankController;
use App\Modules\Banking\UI\WEB\Controllers\CashRegisterController;
use App\Modules\Banking\UI\WEB\Controllers\LoanController;
use App\Modules\Banking\UI\WEB\Controllers\PaymentController;
use App\Modules\Crm\Actions\CreateCustomerAction;
use App\Modules\Crm\Actions\DeleteCustomerAction;
use App\Modules\Crm\Actions\PayCustomerDueAction;
use App\Modules\Crm\Actions\SendBulkCustomerDueNotificationAction;
use App\Modules\Crm\Actions\SendCustomerDueNotificationAction;
use App\Modules\Crm\Actions\UpdateCustomerAction;
use App\Modules\Crm\UI\WEB\Controllers\CustomerController;
use App\Modules\Hr\UI\WEB\Controllers\AttendanceController;
use App\Modules\Hr\UI\WEB\Controllers\CommissionController;
use App\Modules\Hr\UI\WEB\Controllers\CommissionSettingsController;
use App\Modules\Hr\UI\WEB\Controllers\EmployeeController;
use App\Modules\Hr\UI\WEB\Controllers\ShiftController;
use App\Modules\Identity\UI\WEB\Controllers\LoginSecurityController;
use App\Modules\Identity\UI\WEB\Controllers\ManagerPinController;
use App\Modules\Identity\UI\WEB\Controllers\PermissionController;
use App\Modules\Identity\UI\WEB\Controllers\ProfileController;
use App\Modules\Identity\UI\WEB\Controllers\ReadOnlyComplianceController;
use App\Modules\Identity\UI\WEB\Controllers\RoleController;
use App\Modules\Identity\UI\WEB\Controllers\TwoFactorAuthController;
use App\Modules\Identity\UI\WEB\Controllers\UserController;
use App\Modules\Integrations\UI\WEB\Controllers\ApiKeyController;
use App\Modules\Integrations\UI\WEB\Controllers\PaymentGatewayController;
use App\Modules\Integrations\UI\WEB\Controllers\WebhookController;
use App\Modules\Integrations\UI\WEB\Controllers\WooCommerceIntegrationController;
use App\Modules\Inventory\Actions\CreateWarehouseAction;
use App\Modules\Inventory\Actions\DeleteWarehouseAction;
use App\Modules\Inventory\Actions\ListWarehousesAction;
use App\Modules\Inventory\Actions\UpdateWarehouseAction;
use App\Modules\Inventory\UI\WEB\Controllers\AdjustmentController;
use App\Modules\Inventory\UI\WEB\Controllers\BatchController;
use App\Modules\Inventory\UI\WEB\Controllers\StockReportController;
use App\Modules\Inventory\UI\WEB\Controllers\TransferController;
use App\Modules\Inventory\UI\WEB\Controllers\WarehouseController;
use App\Modules\Partner\Middleware\EnsureSupportSessionScope;
use App\Modules\Product\Actions\ArchiveProductAction;
use App\Modules\Product\Actions\BulkUploadBrandsAction;
use App\Modules\Product\Actions\BulkUploadCategoriesAction;
use App\Modules\Product\Actions\BulkUploadProductsAction;
use App\Modules\Product\Actions\CreateBrandAction;
use App\Modules\Product\Actions\CreateProductAction;
use App\Modules\Product\Actions\CreateProductVariantAction;
use App\Modules\Product\Actions\DeleteBrandAction;
use App\Modules\Product\Actions\DeleteProductAction;
use App\Modules\Product\Actions\DeleteProductVariantAction;
use App\Modules\Product\Actions\ExportBrandsAction;
use App\Modules\Product\Actions\ExportCategoriesAction;
use App\Modules\Product\Actions\PreviewProductAiImageAction;
use App\Modules\Product\Actions\UpdateBrandAction;
use App\Modules\Product\Actions\UpdateProductAction;
use App\Modules\Product\Actions\UpdateProductVariantAction;
use App\Modules\Product\UI\WEB\Controllers\BrandController;
use App\Modules\Product\UI\WEB\Controllers\CategoryController;
use App\Modules\Product\UI\WEB\Controllers\ProductController;
use App\Modules\Product\UI\WEB\Controllers\ProductPriceTierController;
use App\Modules\Product\UI\WEB\Controllers\ProductVariantController;
use App\Modules\Product\UI\WEB\Controllers\ProductWarrantyController;
use App\Modules\Purchase\Actions\ApprovePurchaseOrderAction;
use App\Modules\Purchase\Actions\CreatePurchaseOrderAction;
use App\Modules\Purchase\Actions\CreateSupplierAction;
use App\Modules\Purchase\Actions\DeletePurchaseOrderAction;
use App\Modules\Purchase\Actions\DeleteSupplierAction;
use App\Modules\Purchase\Actions\ListSuppliersAction;
use App\Modules\Purchase\Actions\ReceivePurchaseOrderAction;
use App\Modules\Purchase\Actions\RecordPurchasePaymentAction;
use App\Modules\Purchase\Actions\UpdatePurchaseOrderAction;
use App\Modules\Purchase\Actions\UpdateSupplierAction;
use App\Modules\Purchase\UI\WEB\Controllers\POReminderController;
use App\Modules\Purchase\UI\WEB\Controllers\PurchaseOrderController;
use App\Modules\Purchase\UI\WEB\Controllers\ReceiptController;
use App\Modules\Purchase\UI\WEB\Controllers\ReceiptTemplateController;
use App\Modules\Purchase\UI\WEB\Controllers\SupplierController;
use App\Modules\Reports\UI\WEB\Controllers\AuditLogController;
use App\Modules\Reports\UI\WEB\Controllers\ProfitReportController;
use App\Modules\Reports\UI\WEB\Controllers\ReportsHubController;
use App\Modules\Reports\UI\WEB\Controllers\ScheduledReportController;
use App\Modules\Reports\UI\WEB\Controllers\SystemNotificationController;
use App\Modules\Reports\UI\WEB\Controllers\SystemStatusController;
use App\Modules\Reports\UI\WEB\Controllers\ViewController;
use App\Modules\Sales\Actions\CreateSalesOrderAction;
use App\Modules\Sales\Actions\ProcessSalesPaymentAction;
use App\Modules\Sales\Actions\ProcessSalesRefundAction;
use App\Modules\Sales\Actions\QuickCreatePosCustomerAction;
use App\Modules\Sales\Actions\SearchSalesOrdersAction;
use App\Modules\Sales\Actions\UpdateSalesOrderAction;
use App\Modules\Sales\Actions\VoidSaleAction;
use App\Modules\Sales\UI\WEB\Controllers\CouponController;
use App\Modules\Sales\UI\WEB\Controllers\CouponReportingController;
use App\Modules\Sales\UI\WEB\Controllers\EmiController;
use App\Modules\Sales\UI\WEB\Controllers\EmiPlanController;
use App\Modules\Sales\UI\WEB\Controllers\LoyaltyPointsController;
use App\Modules\Sales\UI\WEB\Controllers\POSController;
use App\Modules\Sales\UI\WEB\Controllers\SalesOrderController;
use App\Modules\Sales\UI\WEB\Controllers\SalesReturnController;
use App\Modules\Sales\UI\WEB\Controllers\StoreCreditController;
use App\Modules\Settings\UI\WEB\Controllers\BackupRestoreController;
use App\Modules\Settings\UI\WEB\Controllers\NotificationSettingsController;
use App\Modules\Settings\UI\WEB\Controllers\TenantImageWalletController;
use App\Modules\Settings\UI\WEB\Controllers\TenantSmsWalletController;
use App\Modules\Settings\UI\WEB\Controllers\TenantSubscriptionController;
use App\Modules\Settings\UI\WEB\Controllers\UserSettingsController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\GdprController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\LandingController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\TenantAuthController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\TenantDocumentationController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\TenantRegistrationController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\TenantSupportController;
use App\Ship\Middleware\ApplyTenantRouteDefaults;
use App\Ship\Middleware\TenantAuth;
use App\Ship\Storage\Http\Controllers\SecureDocumentAccessController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/

Route::middleware([
    'web',
    ApplyTenantRouteDefaults::class,
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    // Public integration endpoint for WooCommerce webhooks.
    Route::post('/integrations/woocommerce/webhook', [WooCommerceIntegrationController::class, 'webhook'])
        ->name('integrations.woocommerce.webhook');

    // Tenant Landing Page (Public - No auth required)
    Route::get('/', [LandingController::class, 'tenantLanding'])->name('tenant.landing');

    // Tenant Authentication Routes (Public - No auth required)
    Route::get('/login', [TenantAuthController::class, 'showLoginForm'])->name('tenant.login');
    Route::post('/login', [TenantAuthController::class, 'login'])->name('tenant.login.post');
    Route::get('/login/two-factor-challenge', [TenantAuthController::class, 'showTwoFactorChallenge'])->name('tenant.login.two-factor');
    Route::post('/login/two-factor-challenge', [TenantAuthController::class, 'verifyTwoFactor'])->name('tenant.login.two-factor.verify');
    Route::post('/logout', [TenantAuthController::class, 'logout'])->name('tenant.logout');

    // Tenant Registration Routes (Public - No auth required)
    Route::get('/register', [TenantRegistrationController::class, 'showRegistrationForm'])->name('tenant.register');
    Route::post('/register', [TenantRegistrationController::class, 'register'])->name('tenant.register.post');

    // Super Admin Token Verification (Public - Allows cross-domain master password access)
    Route::get('/super-admin/verify-token', [TenantAuthController::class, 'verifySuperAdminToken'])->name('tenant.super-admin.verify-token');

    // Partner Support Token Verification (Public - Allows cross-domain audited support access)
    Route::get('/partner/verify-support-token', [TenantAuthController::class, 'verifyPartnerSupportToken'])->name('tenant.partner.verify-support-token');

    // Protected Tenant Routes (Requires tenant user OR super admin with master password OR partner support)
    Route::middleware([TenantAuth::class, EnsureSupportSessionScope::class, 'read-only.compliance'])->group(function () {
        // This app has no tenant-side /admin panel; send admins to the dashboard.
        // Behind TenantAuth, so signed-out visitors land on the login page instead.
        Route::redirect('/admin', '/dashboard');

        // Documentation (no open cash register required)
        Route::redirect('/store-guide', '/documentation');
        Route::get('/documentation', [TenantDocumentationController::class, 'index'])->name('documentation.index');
        Route::get('/documentation/{section}', [TenantDocumentationController::class, 'show'])
            ->name('documentation.show')
            ->where('section', '[a-z0-9-]+');

        // Support System Routes (Tenants submit support requests to Super Admin)
        Route::post('/support/request', [TenantSupportController::class, 'store'])
            ->name('support.request.store');

        // Profile Management Routes
        Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::middleware(['cash.session'])->group(function () {
            // Blade view routes - These work on tenant domains (e.g., pgtest1.localhost:8000)
            Route::get('/dashboard', [ViewController::class, 'dashboard'])->name('dashboard');
            Route::post('/dashboard/verify-pin', [ViewController::class, 'verifyDashboardPin'])->name('dashboard.verify-pin');
            Route::post('/dashboard/clear-pin', [ViewController::class, 'clearDashboardPin'])->name('dashboard.clear-pin');
            Route::get('/due-transactions', [DueTransactionController::class, 'index'])->name('due-transactions.index');
            Route::post('/sales-orders/verify-pin', [ViewController::class, 'verifySalesOrdersPin'])->name('sales-orders.verify-pin');
            Route::get('/notifications', [SystemNotificationController::class, 'index'])
                ->name('notifications.index');
            Route::post('/notifications/mark-all-read', [SystemNotificationController::class, 'markAllRead'])
                ->name('notifications.mark-all-read');
            Route::get('/notifications/{notification}/open', [SystemNotificationController::class, 'open'])
                ->name('notifications.open');

            // POS System
            Route::middleware('permission:pos.access')->group(function () {
                Route::get('/pos', [POSController::class, 'index'])->name('pos.index');
                Route::post('/pos/refresh-stock', [POSController::class, 'refreshProductStock'])->name('pos.refresh-stock');
                // POS Browser AJAX endpoints
                Route::get('/api/pos/lookup-by-code', [App\Modules\Sales\UI\API\Controllers\POSController::class, 'lookupByCode'])->name('pos.api.lookup-by-code');
                Route::get('/api/pos/product-by-serial', [App\Modules\Sales\UI\API\Controllers\POSController::class, 'getProductBySerial'])->name('pos.api.product-by-serial');
                Route::match(['get', 'post'], '/api/pos/products/{id}/available-serials', [App\Modules\Sales\UI\API\Controllers\POSController::class, 'getAvailableSerials'])->name('pos.api.available-serials');
                Route::get('/api/pos/products/{id}/batches-preview', [App\Modules\Sales\UI\API\Controllers\POSController::class, 'getBatchesPreview'])->name('pos.api.batches-preview');
                Route::get('/api/pos/products/{id}', [App\Modules\Sales\UI\API\Controllers\POSController::class, 'getProduct'])->name('pos.api.product');
                Route::get('/api/pos/products', [App\Modules\Sales\UI\API\Controllers\POSController::class, 'searchProducts'])->name('pos.api.products');
            });

            // Customer Wallet & Store Credit (accessible from POS, Sales Orders, Customer Ledger)
            Route::middleware('permission:pos.access|sales-orders.view|sales-orders.edit|customers.view')->group(function () {
                Route::get('/pos/customers/{customerId}/wallet', [App\Modules\Sales\UI\API\Controllers\POSController::class, 'getCustomerWallet'])->name('pos.customers.wallet');
                Route::get('/api/pos/customers/{customerId}/wallet', [App\Modules\Sales\UI\API\Controllers\POSController::class, 'getCustomerWallet'])->name('pos.api.customers.wallet');
            });

            // Products - Full CRUD (specific routes must come before parameterized routes)
            Route::middleware('permission:products.view')->group(function () {
                Route::get('/products', [ProductController::class, 'index'])->name('products.index');
            });
            Route::middleware('permission:products.create|products.edit')->group(function () {
                Route::post('/products/preview-ai-image', PreviewProductAiImageAction::class)->name('products.preview-ai-image');
            });
            Route::middleware('permission:products.create')->group(function () {
                Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
                Route::post('/products', CreateProductAction::class)->name('products.store');
                Route::get('/products/bulk-upload/form', [ProductController::class, 'bulkUploadForm'])->name('products.bulk-upload.form');
                Route::get('/products/bulk-upload/template', [ProductController::class, 'bulkUploadTemplate'])->name('products.bulk-upload.template');
                Route::post('/products/bulk-upload', BulkUploadProductsAction::class)->name('products.bulk-upload');
            });
            Route::middleware('permission:products.edit')->group(function () {
                Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
                Route::patch('/products/{product}/critical-flags', [ProductController::class, 'updateCriticalFlags'])->name('products.update-critical-flags');
                Route::put('/products/{product}', UpdateProductAction::class)->name('products.update');
            });
            Route::middleware('permission:products.view')->group(function () {
                Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
                Route::get('/products/{product}/serials-data', [ProductController::class, 'serialsData'])->name('products.serials-data');
                Route::get('/products/{product}/stock-movements-data', [ProductController::class, 'stockMovementsData'])->name('products.stock-movements-data');
            });
            Route::post('/products/bulk-system/delete', [ProductController::class, 'bulkDestroy'])
                ->name('products.bulk-system.delete')
                ->middleware('permission:products.delete');
            Route::post('/products/{product}/archive', ArchiveProductAction::class)
                ->name('products.archive')
                ->middleware('permission:products.edit');
            Route::delete('/products/{product}', DeleteProductAction::class)->name('products.destroy')->middleware('permission:products.delete');

            // Categories - Full CRUD
            Route::middleware('permission:categories.view')->group(function () {
                Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
                Route::get('/categories/export', ExportCategoriesAction::class)->name('categories.export');
                Route::get('/categories/{category}', [CategoryController::class, 'show'])->name('categories.show');
            });
            Route::middleware('permission:categories.create')->group(function () {
                Route::get('/categories/bulk-upload/template', [CategoryController::class, 'bulkUploadTemplate'])->name('categories.bulk-upload.template');
                Route::post('/categories/bulk-upload', BulkUploadCategoriesAction::class)->name('categories.bulk-upload');
                Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
                Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
            });
            Route::middleware('permission:categories.edit')->group(function () {
                Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
                Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            });
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy')->middleware('permission:categories.delete');

            // Brands - Simple master data CRUD (linked from Categories page)
            Route::middleware('permission:products.view')->group(function () {
                Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
                Route::get('/brands/export', ExportBrandsAction::class)->name('brands.export');
            });
            Route::middleware('permission:products.create')->group(function () {
                Route::get('/brands/bulk-upload/template', [BrandController::class, 'bulkUploadTemplate'])->name('brands.bulk-upload.template');
                Route::post('/brands/bulk-upload', BulkUploadBrandsAction::class)->name('brands.bulk-upload');
                Route::get('/brands/create', [BrandController::class, 'create'])->name('brands.create');
                Route::post('/brands', CreateBrandAction::class)->name('brands.store');
            });
            Route::middleware('permission:products.edit')->group(function () {
                Route::get('/brands/{brand}/edit', [BrandController::class, 'edit'])->name('brands.edit');
                Route::put('/brands/{brand}', UpdateBrandAction::class)->name('brands.update');
            });
            Route::delete('/brands/{brand}', DeleteBrandAction::class)->name('brands.destroy')->middleware('permission:products.delete');

            // Product Price Tiers
            Route::middleware(['plan.module:price-tiers', 'permission:products.view'])->group(function () {
                Route::get('/price-tiers', [ProductPriceTierController::class, 'overview'])->name('price-tiers.overview');
            });
            Route::middleware('permission:products.edit')->group(function () {
                Route::get('/products/{product}/price-tiers', [ProductPriceTierController::class, 'index'])->name('product-price-tiers.index')->middleware('plan.module:price-tiers');
                Route::get('/products/{product}/price-tiers/create', [ProductPriceTierController::class, 'create'])->name('product-price-tiers.create')->middleware('plan.module:price-tiers');
                Route::post('/products/{product}/price-tiers', [ProductPriceTierController::class, 'store'])->name('product-price-tiers.store')->middleware('plan.module:price-tiers');
                Route::get('/products/{product}/price-tiers/{priceTier}/edit', [ProductPriceTierController::class, 'edit'])->name('product-price-tiers.edit')->middleware('plan.module:price-tiers');
                Route::put('/products/{product}/price-tiers/{priceTier}', [ProductPriceTierController::class, 'update'])->name('product-price-tiers.update')->middleware('plan.module:price-tiers');
                Route::delete('/products/{product}/price-tiers/{priceTier}', [ProductPriceTierController::class, 'destroy'])->name('product-price-tiers.destroy')->middleware('plan.module:price-tiers');
            });

            // Product Variants
            Route::middleware('permission:products.edit')->group(function () {
                Route::get('/products/{product}/variants', [ProductVariantController::class, 'index'])->name('products.variants.index');
                Route::get('/products/{product}/variants/create', [ProductVariantController::class, 'create'])->name('products.variants.create');
                Route::post('/products/{product}/variants', CreateProductVariantAction::class)->name('products.variants.store');
                Route::get('/products/{product}/variants/{variant}', [ProductVariantController::class, 'show'])->name('products.variants.show');
                Route::get('/products/{product}/variants/{variant}/edit', [ProductVariantController::class, 'edit'])->name('products.variants.edit');
                Route::put('/products/{product}/variants/{variant}', UpdateProductVariantAction::class)->name('products.variants.update');
                Route::delete('/products/{product}/variants/{variant}', DeleteProductVariantAction::class)->name('products.variants.destroy');
            });

            // Customers - Full CRUD (specific routes must come before parameterized routes)
            Route::middleware('permission:customers.view')->group(function () {
                Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
            });
            Route::middleware('permission:customers.create')->group(function () {
                Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
                Route::post('/customers', CreateCustomerAction::class)->name('customers.store');
                Route::post('/pos/customers/quick-create', QuickCreatePosCustomerAction::class)->name('pos.customers.quick-create');
            });
            Route::middleware('permission:customers.view')->group(function () {
                Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
                Route::get('/customers/{customer}/loyalty-history', [CustomerController::class, 'loyaltyHistory'])->name('customers.loyalty-history');
                Route::get('/customers/{customer}/ledger', [CustomerController::class, 'customerLedger'])->name('customers.ledger');
                Route::get('/customers/{customer}/statement', [CustomerController::class, 'statement'])->name('customers.statement');
            });
            Route::post('/customers/{id}/due-payments/bulk', [CustomerController::class, 'makeBulkDuePayment'])
                ->name('customers.due-payments.bulk')
                ->middleware('permission:sales-orders.edit');
            Route::middleware('permission:customers.edit')->group(function () {
                Route::post('/customers/send-bulk-due-notification', SendBulkCustomerDueNotificationAction::class)->name('customers.send-bulk-due-notification');
                Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
                Route::put('/customers/{customer}', UpdateCustomerAction::class)->name('customers.update');
                Route::post('/customers/{customer}/reassign-staff', [CustomerController::class, 'reassignStaff'])->name('customers.reassign-staff');
                Route::post('/customers/{customer}/pay-due', PayCustomerDueAction::class)->name('customers.pay-due');
                Route::post('/customers/{customer}/add-due', [CustomerController::class, 'addDue'])->name('customers.add-due');
                Route::get('/customers/{customer}/due-receipt/{id?}', [CustomerController::class, 'dueReceipt'])->name('customers.due-receipt');
                Route::post('/customers/{customer}/send-due-notification', SendCustomerDueNotificationAction::class)->name('customers.send-due-notification');
                Route::post('/customers/{customer}/communication-log', [CustomerController::class, 'storeCommunicationLog'])->name('customers.communication-log.store');
            });
            Route::delete('/customers/{customer}', DeleteCustomerAction::class)->name('customers.destroy')->middleware('permission:customers.delete');

            // Store Credit Management - Requires 'store-credit' module from plan (specific routes must come before parameterized routes)
            Route::middleware(['plan.module:store-credit', 'permission:customers.view'])->group(function () {
                Route::get('/store-credit', [StoreCreditController::class, 'overview'])->name('store-credit.overview');
                Route::get('/customers/{customer}/store-credit', [StoreCreditController::class, 'index'])->name('store-credit.index');
            });

            // Loyalty Points Management - Requires 'loyalty-points' module from plan
            Route::middleware(['plan.module:loyalty-points', 'permission:customers.view'])->group(function () {
                Route::get('/loyalty-points', [LoyaltyPointsController::class, 'overview'])->name('loyalty-points.overview');
            });
            Route::middleware(['plan.module:loyalty-points', 'permission:customers.edit'])->group(function () {
                Route::post('/loyalty-points/{customer}/adjust', [LoyaltyPointsController::class, 'adjust'])->name('loyalty-points.adjust');
                Route::post('/loyalty-points/config', [LoyaltyPointsController::class, 'updateConfig'])->name('loyalty-points.config.update');
            });
            Route::middleware(['plan.module:store-credit', 'permission:customers.edit'])->group(function () {
                Route::get('/customers/{customer}/store-credit/create', [StoreCreditController::class, 'create'])->name('store-credit.create');
                Route::post('/customers/{customer}/store-credit', [StoreCreditController::class, 'store'])->name('store-credit.store');
                Route::get('/customers/{customer}/store-credit/edit', [StoreCreditController::class, 'edit'])->name('store-credit.edit');
                Route::put('/customers/{customer}/store-credit', [StoreCreditController::class, 'update'])->name('store-credit.update');
                Route::get('/customers/{customer}/store-credit/refund-payout/create', [StoreCreditController::class, 'createRefundPayout'])->name('store-credit.refund-payout.create');
                Route::post('/customers/{customer}/store-credit/refund-payout', [StoreCreditController::class, 'storeRefundPayout'])->name('store-credit.refund-payout.store');
            });
            Route::middleware(['plan.module:store-credit', 'permission:customers.view'])->group(function () {
                Route::get('/customers/{customer}/store-credit/{transaction}', [StoreCreditController::class, 'show'])->name('store-credit.show');
            });

            // Suppliers - Full CRUD (specific routes must come before parameterized routes)
            Route::middleware('permission:suppliers.view')->group(function () {
                Route::get('/suppliers', ListSuppliersAction::class)->name('suppliers.index');
            });
            Route::middleware('permission:suppliers.create')->group(function () {
                Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
                Route::post('/suppliers', CreateSupplierAction::class)->name('suppliers.store');
            });
            Route::middleware('permission:suppliers.edit')->group(function () {
                Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
                Route::put('/suppliers/{supplier}', UpdateSupplierAction::class)->name('suppliers.update');
                Route::post('/suppliers/{supplier}/make-payment', [SupplierController::class, 'makePayment'])->name('suppliers.make-payment');
                Route::post('/suppliers/{supplier}/communication-log', [SupplierController::class, 'storeCommunicationLog'])->name('suppliers.communication-log.store');
            });
            Route::middleware('permission:suppliers.view')->group(function () {
                Route::get('/suppliers/{supplier}/product-records/export', [SupplierController::class, 'exportProductRecords'])->name('suppliers.product-records.export');
                Route::get('/suppliers/{supplier}/ledger', [SupplierController::class, 'supplierLedger'])->name('suppliers.ledger');
                Route::get('/suppliers/{supplier}/statement', [SupplierController::class, 'statement'])->name('suppliers.statement');
                Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
            });
            Route::delete('/suppliers/{supplier}', DeleteSupplierAction::class)->name('suppliers.destroy')->middleware('permission:suppliers.delete');

            // Warehouses - Full CRUD (specific routes must come before parameterized routes)
            Route::middleware('permission:warehouses.view')->group(function () {
                Route::get('/warehouses', ListWarehousesAction::class)->name('warehouses.index');
            });
            Route::middleware('permission:warehouses.create')->group(function () {
                Route::get('/warehouses/create', [WarehouseController::class, 'create'])->name('warehouses.create');
                Route::post('/warehouses', CreateWarehouseAction::class)->name('warehouses.store');
            });
            Route::middleware('permission:warehouses.edit')->group(function () {
                Route::get('/warehouses/{warehouse}/edit', [WarehouseController::class, 'edit'])->name('warehouses.edit');
                Route::put('/warehouses/{warehouse}', UpdateWarehouseAction::class)->name('warehouses.update');
            });
            Route::middleware('permission:warehouses.view')->group(function () {
                Route::get('/warehouses/{warehouse}', [WarehouseController::class, 'show'])->name('warehouses.show');
            });
            Route::delete('/warehouses/{warehouse}', DeleteWarehouseAction::class)->name('warehouses.destroy')->middleware('permission:warehouses.delete');

            // Employees - Full CRUD
            Route::middleware('permission:employees.manage')->group(function () {
                Route::get('/employees/{id}/activity', [EmployeeController::class, 'activityLog'])->name('employees.activity-log');
                Route::post('/employees/{id}/disburse-salary', [EmployeeController::class, 'disburseSalary'])->name('employees.disburse-salary');
                Route::resource('employees', EmployeeController::class);
                // Employee commissions (marketing: commission when assigned customers make purchases)
                Route::get('/commissions', [CommissionController::class, 'index'])->name('commissions.index');
                Route::get('/commissions/export', [CommissionController::class, 'export'])->name('commissions.export');
                Route::post('/commissions/{commission}/mark-paid', [CommissionController::class, 'markAsPaid'])->name('commissions.mark-paid');
                Route::post('/commissions/{commission}/cancel', [CommissionController::class, 'cancel'])->name('commissions.cancel');
                Route::post('/commissions/mark-paid-multiple', [CommissionController::class, 'markMultipleAsPaid'])->name('commissions.mark-paid-multiple');
                Route::post('/commissions/employee/{employee}/disburse-all', [CommissionController::class, 'disburseEmployeePending'])->name('commissions.disburse-employee');
                // Commission settings (Marketing module – separate from main Settings)
                Route::get('/marketing/commission-settings', [CommissionSettingsController::class, 'index'])->name('marketing.commission-settings.index');
                Route::get('/marketing/commission-settings/search-products', [CommissionSettingsController::class, 'searchProducts'])->name('marketing.commission-settings.search-products');
                Route::put('/marketing/commission-settings', [CommissionSettingsController::class, 'update'])->name('marketing.commission-settings.update');
            });

            // Shifts
            Route::middleware('permission:shifts.view')->group(function () {
                Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
            });
            Route::middleware('permission:shifts.start')->group(function () {
                Route::get('/shifts/start', [ShiftController::class, 'start'])->name('shifts.start');
                Route::post('/shifts/start', [ShiftController::class, 'storeStart'])->name('shifts.store-start');
            });
            Route::middleware('permission:shifts.end')->group(function () {
                Route::get('/shifts/{shift}/end', [ShiftController::class, 'end'])->name('shifts.end');
                Route::post('/shifts/{shift}/end', [ShiftController::class, 'storeEnd'])->name('shifts.store-end');
            });

            // Attendance & timesheet
            Route::middleware('permission:attendance.view')->group(function () {
                Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
            });
            Route::middleware('permission:attendance.clock')->group(function () {
                Route::get('/attendance/clock', [AttendanceController::class, 'clock'])->name('attendance.clock');
                Route::post('/attendance/clock', [AttendanceController::class, 'storeClock'])->name('attendance.store-clock');
            });
            Route::middleware('permission:attendance.manage')->group(function () {
                Route::get('/attendance/{attendance}/edit', [AttendanceController::class, 'edit'])->name('attendance.edit');
                Route::patch('/attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');
            });

            // Coupons - Specific routes must come before resource route to avoid conflicts
            // Coupons - Specific routes must come before parameterized routes
            // Requires 'coupons' module from plan
            Route::middleware(['plan.module:coupons', 'permission:coupons.view'])->group(function () {
                Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
                Route::get('/coupons/search-products', [CouponController::class, 'searchProducts'])->name('coupons.search-products');
                Route::get('/coupons/analytics', [CouponReportingController::class, 'analytics'])->name('coupons.analytics');
                Route::get('/coupons/performance', [CouponReportingController::class, 'performance'])->name('coupons.performance');
            });
            Route::middleware(['plan.module:coupons', 'permission:coupons.create'])->group(function () {
                Route::get('/coupons/create', [CouponController::class, 'create'])->name('coupons.create');
                Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
            });
            Route::middleware(['plan.module:coupons', 'permission:coupons.edit'])->group(function () {
                Route::get('/coupons/{coupon}/edit', [CouponController::class, 'edit'])->name('coupons.edit');
                Route::put('/coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
            });
            Route::middleware(['plan.module:coupons', 'permission:coupons.view'])->group(function () {
                Route::get('/coupons/{id}/usage-details', [CouponReportingController::class, 'usageDetails'])->name('coupons.usage-details');
                Route::get('/coupons/{coupon}', [CouponController::class, 'show'])->name('coupons.show');
            });
            Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy')->middleware(['plan.module:coupons', 'permission:coupons.delete']);

            // Payments - View with detail, export and receipt
            Route::middleware('permission:payments.view')->group(function () {
                Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
                Route::get('/payments/export', [PaymentController::class, 'export'])->name('payments.export');
                Route::get('/payments/{id}', [PaymentController::class, 'show'])->name('payments.show');
                Route::get('/payments/{id}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
            });

            // Sales Orders - Full CRUD
            Route::get('/sales-orders', [ViewController::class, 'salesOrders'])->name('sales-orders.index')->middleware('permission:sales-orders.view');
            Route::get('/sales-orders/preview', [ViewController::class, 'salesOrdersPreview'])->name('sales-orders.preview')->middleware('permission:sales-orders.view');
            Route::get('/sales-orders/export', [ViewController::class, 'salesOrdersExport'])->name('sales-orders.export')->middleware('permission:sales-orders.view');
            Route::post('/sales-orders/verify-pdf-pin', [ViewController::class, 'verifySalesOrdersPdfPin'])->name('sales-orders.verify-pdf-pin')->middleware('permission:sales-orders.view');
            Route::get('/sales-orders/create', [SalesOrderController::class, 'create'])->name('sales-orders.create')->middleware('permission:sales-orders.create');
            Route::post('/sales-orders', CreateSalesOrderAction::class)->name('sales-orders.store')->middleware('permission:sales-orders.create');
            Route::get('/sales-orders/{id}/edit', [SalesOrderController::class, 'edit'])->name('sales-orders.edit')->middleware('permission:sales-orders.edit');
            Route::put('/sales-orders/{id}', UpdateSalesOrderAction::class)->name('sales-orders.update')->middleware('permission:sales-orders.edit');
            Route::get('/sales-orders/search-customers', [SalesOrderController::class, 'searchCustomers'])->name('sales-orders.search-customers');
            Route::post('/sales-orders/quick-create-customer', [SalesOrderController::class, 'quickCreateCustomer'])->name('sales-orders.quick-create-customer');
            Route::get('/sales-orders/search-products', [SalesOrderController::class, 'searchProducts'])->name('sales-orders.search-products');
            Route::post('/sales-orders/line-items-stock', [SalesOrderController::class, 'lineItemsStock'])->name('sales-orders.line-items-stock');
            Route::get('/sales-orders/search-sales-orders', SearchSalesOrdersAction::class)->name('sales-orders.search-sales-orders');
            Route::get('/sales-orders/generate-serial', [SalesOrderController::class, 'generateSerial'])->name('sales-orders.generate-serial');
            Route::match(['get', 'post'], '/sales-orders/available-serials', [SalesOrderController::class, 'getAvailableSerials'])->name('sales-orders.available-serials');
            Route::get('/sales-orders/processing-status', [SalesOrderController::class, 'getProcessingStatus'])->name('sales-orders.processing-status');
            Route::get('/sales-orders/preview-batches', [SalesOrderController::class, 'previewBatches'])->name('sales-orders.preview-batches');
            Route::get('/sales-orders/lookup-product-by-code', [SalesOrderController::class, 'lookupProductByCode'])->name('sales-orders.lookup-product-by-code');
            Route::get('/sales-orders/for-return/{id}', [SalesOrderController::class, 'getOrderForReturn'])->name('sales-orders.for-return')->middleware('permission:sales-orders.create');
            Route::get('/sales-orders/{id}', [ViewController::class, 'salesOrderShow'])->name('sales-orders.show')->middleware('permission:sales-orders.view');
            Route::post('/sales-orders/{id}/start-processing', [SalesOrderController::class, 'startProcessing'])->name('sales-orders.start-processing')->middleware('permission:sales-orders.edit');
            Route::post('/sales-orders/{id}/complete', [SalesOrderController::class, 'complete'])->name('sales-orders.complete')->middleware('permission:sales-orders.edit');
            Route::post('/sales-orders/{id}/void', VoidSaleAction::class)->name('sales-orders.void')->middleware('permission:sales-orders.void');
            Route::post('/sales-orders/{id}/suspend', [SalesOrderController::class, 'suspend'])->name('sales-orders.suspend')->middleware('permission:sales-orders.suspend');
            Route::post('/sales-orders/{id}/resume', [SalesOrderController::class, 'resume'])->name('sales-orders.resume')->middleware('permission:sales-orders.edit');
            Route::post('/sales-orders/{id}/make-payment', ProcessSalesPaymentAction::class)->name('sales-orders.make-payment')->middleware('permission:sales-orders.edit');
            Route::post('/sales-orders/{id}/refund', ProcessSalesRefundAction::class)->name('sales-orders.refund')->middleware('permission:sales-orders.refund');
            Route::post('/sales-orders/{id}/fulfill-backorder', [SalesOrderController::class, 'fulfillBackorder'])->name('sales-orders.fulfill-backorder')->middleware('permission:sales-orders.edit');
            Route::get('/sales-orders/{id}/receipt', [ReceiptController::class, 'print'])->name('sales-orders.receipt');
            Route::get('/sales-orders/{id}/invoice', [ReceiptController::class, 'downloadInvoice'])->name('sales-orders.invoice');
            Route::post('/sales-orders/{id}/receipt/email', [ReceiptController::class, 'email'])->name('sales-orders.receipt.email');

            // Dedicated Product Returns Module
            Route::middleware('permission:returns.view')->group(function () {
                Route::get('/returns', [SalesReturnController::class, 'index'])->name('returns.index');
                Route::get('/returns/create', [SalesReturnController::class, 'create'])->name('returns.create')->middleware('permission:returns.create');
                Route::get('/returns/search-order', [SalesReturnController::class, 'searchOrder'])->name('returns.search-order')->middleware('permission:returns.create');
                Route::post('/returns', [SalesReturnController::class, 'store'])->name('returns.store')->middleware('permission:returns.create');
                Route::get('/returns/{return}', [SalesReturnController::class, 'show'])->name('returns.show');
                Route::post('/returns/{return}/approve', [SalesReturnController::class, 'approve'])->name('returns.approve')->middleware('permission:returns.approve');
                Route::post('/returns/{return}/receive', [SalesReturnController::class, 'receive'])->name('returns.receive')->middleware('permission:returns.receive');
                Route::post('/returns/{return}/qc', [SalesReturnController::class, 'qc'])->name('returns.qc')->middleware('permission:returns.inspect');
                Route::post('/returns/{return}/exchange', [SalesReturnController::class, 'exchange'])->name('returns.exchange')->middleware('permission:returns.create');
                Route::post('/returns/{return}/refund', [SalesReturnController::class, 'refund'])->name('returns.refund')->middleware('permission:returns.refund');
                Route::post('/returns/{return}/refunds/{refund}/reverse', [SalesReturnController::class, 'reverseRefund'])->name('returns.refunds.reverse')->middleware('permission:returns.refund');
                Route::post('/returns/{return}/cancel', [SalesReturnController::class, 'cancel'])->name('returns.cancel')->middleware('permission:returns.cancel');
                Route::post('/returns/{return}/override-cancel', [SalesReturnController::class, 'cancel'])->name('returns.override-cancel')->middleware('permission:returns.override');
                Route::get('/returns/{return}/print', [SalesReturnController::class, 'printSlip'])->name('returns.print-slip');
            });

            // EMI Collection & Reports (sales orders only)
            Route::middleware('permission:sales-orders.view')->group(function () {
                Route::get('/emi', [EmiController::class, 'index'])->name('emi.index');
                Route::get('/emi/reports/active', [EmiController::class, 'reportActive'])->name('emi.reports.active');
                Route::get('/emi/reports/overdue', [EmiController::class, 'reportOverdue'])->name('emi.reports.overdue');
                Route::get('/emi/reports/completed', [EmiController::class, 'reportCompleted'])->name('emi.reports.completed');
                Route::get('/emi/reports/profit', [EmiController::class, 'reportProfit'])->name('emi.reports.profit');
                Route::get('/emi/installments/{installment}/receipt', [EmiController::class, 'printReceipt'])->name('emi.print-receipt');
                // EMI Plan management
                Route::get('/emi/plans', [EmiPlanController::class, 'index'])->name('emi.plans.index');
            });
            Route::middleware('permission:sales-orders.edit')->group(function () {
                Route::get('/emi/plans/create', [EmiPlanController::class, 'create'])->name('emi.plans.create');
                Route::post('/emi/plans', [EmiPlanController::class, 'store'])->name('emi.plans.store');
                Route::get('/emi/plans/{plan}/edit', [EmiPlanController::class, 'edit'])->name('emi.plans.edit');
                Route::put('/emi/plans/{plan}', [EmiPlanController::class, 'update'])->name('emi.plans.update');
                Route::delete('/emi/plans/{plan}', [EmiPlanController::class, 'destroy'])->name('emi.plans.destroy');
            });
            Route::post('/sales-orders/{orderId}/emi-installments/{installmentId}/pay', [EmiController::class, 'payInstallment'])->name('emi.pay-installment')->middleware('permission:sales-orders.edit');

            // Purchase Orders - Full CRUD with receive functionality
            // Purchase Orders - Specific routes must come before parameterized routes
            Route::middleware('permission:purchase-orders.view')->group(function () {
                Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
                Route::get('/purchase-orders/reminders', [POReminderController::class, 'index'])->name('purchase-orders.reminders');
            });
            Route::middleware('permission:purchase-orders.create')->group(function () {
                Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
                Route::post('/purchase-orders', CreatePurchaseOrderAction::class)->name('purchase-orders.store');
                Route::get('/purchase-orders/search-suppliers', [PurchaseOrderController::class, 'searchSuppliers'])->name('purchase-orders.search-suppliers');
                Route::post('/purchase-orders/quick-create-supplier', [PurchaseOrderController::class, 'quickCreateSupplier'])->name('purchase-orders.quick-create-supplier');
                Route::get('/purchase-orders/search-products', [PurchaseOrderController::class, 'searchProducts'])->name('purchase-orders.search-products');
                Route::post('/purchase-orders/quick-create-product', [PurchaseOrderController::class, 'quickCreateProduct'])->name('purchase-orders.quick-create-product');
                Route::post('/purchase-orders/line-items-stock', [PurchaseOrderController::class, 'lineItemsStock'])->name('purchase-orders.line-items-stock');
            });
            Route::middleware('permission:purchase-orders.edit')->group(function () {
                Route::get('/purchase-orders/{id}/edit', [PurchaseOrderController::class, 'edit'])->name('purchase-orders.edit');
                Route::put('/purchase-orders/{id}', UpdatePurchaseOrderAction::class)->name('purchase-orders.update');
                Route::post('/purchase-orders/{id}/make-payment', RecordPurchasePaymentAction::class)->name('purchase-orders.make-payment');
            });
            Route::middleware('permission:purchase-orders.approve')->group(function () {
                Route::post('/purchase-orders/{id}/approve', ApprovePurchaseOrderAction::class)->name('purchase-orders.approve');
            });
            Route::middleware('permission:purchase-orders.receive')->group(function () {
                Route::get('/purchase-orders/receive/status/{runId}', [PurchaseOrderController::class, 'checkReceiveStatus'])->name('purchase-orders.receive.status');
                Route::get('/purchase-orders/{id}/receive', [PurchaseOrderController::class, 'receiveView'])->name('purchase-orders.receive');
                Route::post('/purchase-orders/{po}/receive', ReceivePurchaseOrderAction::class)->name('purchase-orders.receive.store');
                Route::post('/purchase-orders/{id}/receive/reset', [PurchaseOrderController::class, 'resetReceiveRun'])->name('purchase-orders.receive.reset');
            });
            Route::middleware('permission:purchase-orders.view')->group(function () {
                Route::get('/purchase-orders/generate-serial', [PurchaseOrderController::class, 'generateSerial'])->name('purchase-orders.generate-serial');
                Route::get('/purchase-orders/preview', [PurchaseOrderController::class, 'preview'])->name('purchase-orders.preview');
                Route::get('/purchase-orders/export', [PurchaseOrderController::class, 'export'])->name('purchase-orders.export');
                Route::get('/purchase-orders/{id}/invoice', [PurchaseOrderController::class, 'downloadInvoice'])->name('purchase-orders.invoice');
                Route::post('/purchase-orders/verify-pdf-pin', [PurchaseOrderController::class, 'verifyPdfPin'])->name('purchase-orders.verify-pdf-pin');
                Route::get('/purchase-orders/{id}/reminders', [POReminderController::class, 'show'])->name('purchase-orders.reminder-history');
                Route::get('/purchase-orders/{id}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
            });
            // Purchase Return/Refund routes migrated to modular Actions in app/Modules/Purchase/Routes/
            // Legacy paths disabled — web view uses route('purchase.return') and route('purchase.returns.refund')
            Route::post('/purchase-orders/{id}/cancel', DeletePurchaseOrderAction::class)->name('purchase-orders.cancel')->middleware('permission:purchase-orders.edit');
            Route::post('/purchase-orders/{id}/reminders/send', [POReminderController::class, 'send'])->name('purchase-orders.reminders.send')->middleware('permission:purchase-orders.view');

            // Stock Ledger - View only with filtering
            Route::get('/stock-ledger', [ViewController::class, 'stockLedger'])->name('stock-ledger.index')->middleware('permission:inventory.ledger');

            // Accounting & Accounts Module Routes
            Route::middleware('permission:accounting.view|loans.view')->group(function () {
                // Chart of Accounts
                Route::resource('account-groups', AccountGroupController::class)->except(['show']);
                Route::post('/account-groups/{accountGroup}/toggle-status', [AccountGroupController::class, 'toggleStatus'])->name('account-groups.toggle-status');
                Route::resource('ledger-accounts', LedgerAccountController::class);
                Route::resource('sub-ledgers', SubLedgerController::class);
                Route::get('/sub-ledgers', [SubLedgerController::class, 'index'])->name('sub-ledgers.index');

                // Vouchers (Modular Accounting Monolith)
                Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
                Route::get('/vouchers/create', [VoucherController::class, 'create'])->name('vouchers.create');
                Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
                Route::get('/vouchers/{voucher}', [VoucherController::class, 'show'])->name('vouchers.show');
                Route::post('/vouchers/{voucher}/post', [VoucherController::class, 'post'])->name('vouchers.post');
                Route::post('/vouchers/{voucher}/reverse', [VoucherController::class, 'reverse'])->name('vouchers.reverse');
                Route::post('/vouchers/{voucher}/cancel', [VoucherController::class, 'cancel'])->name('vouchers.cancel');

                // Accounting Vouchers Route Group
                Route::prefix('accounting/vouchers')->name('accounting.vouchers.')->group(function () {
                    Route::get('/', [VoucherController::class, 'index'])->name('index');
                    Route::get('/create', [VoucherController::class, 'create'])->name('create');
                    Route::post('/', [VoucherController::class, 'store'])->name('store');
                    Route::get('/{voucher}', [VoucherController::class, 'show'])->name('show');
                    Route::post('/{voucher}/post', [VoucherController::class, 'post'])->name('post');
                    Route::post('/{voucher}/reverse', [VoucherController::class, 'reverse'])->name('reverse');
                    Route::post('/{voucher}/cancel', [VoucherController::class, 'cancel'])->name('cancel');
                });

                // General Ledger (Modular Monolith)
                Route::get('/accounting/ledger', [AccountingReportController::class, 'ledgerStatement'])->name('accounting.ledger');
                Route::get('/accounting/ledger/{ledgerAccount}', [AccountingReportController::class, 'ledgerStatement'])->name('accounting.ledger.show');
                Route::get('/accounting/ledgers', fn () => redirect()->route('accounting.ledger'))->name('accounting.ledgers');

                // Accounting Reports (Modular Monolith)
                Route::prefix('accounting/reports')->name('accounting.reports.')->group(function () {
                    Route::get('/', [AccountingReportController::class, 'index'])->name('index');
                    Route::get('/ledger-statement', [AccountingReportController::class, 'ledgerStatement'])->name('ledger-statement');
                    Route::get('/ledger-statement/export/pdf', [AccountingReportController::class, 'exportLedgerStatementPdf'])->name('ledger-statement.export-pdf');
                    Route::get('/ledger-statement/export/csv', [AccountingReportController::class, 'exportLedgerStatementCsv'])->name('ledger-statement.export-csv');
                    Route::get('/trial-balance', [AccountingReportController::class, 'trialBalance'])->name('trial-balance');
                    Route::get('/trial-balance/export/pdf', [AccountingReportController::class, 'exportTrialBalancePdf'])->name('trial-balance.export-pdf');
                    Route::get('/trial-balance/export/csv', [AccountingReportController::class, 'exportTrialBalanceCsv'])->name('trial-balance.export-csv');
                    Route::get('/income-statement', [AccountingReportController::class, 'incomeStatement'])->name('income-statement');
                    Route::get('/income-statement/export/pdf', [AccountingReportController::class, 'exportIncomeStatementPdf'])->name('income-statement.export-pdf');
                    Route::get('/balance-sheet', [AccountingReportController::class, 'balanceSheet'])->name('balance-sheet');
                    Route::get('/balance-sheet/export/pdf', [AccountingReportController::class, 'exportBalanceSheetPdf'])->name('balance-sheet.export-pdf');
                    Route::get('/balance-sheet/export/csv', [AccountingReportController::class, 'exportBalanceSheetCsv'])->name('balance-sheet.export-csv');
                    Route::get('/cash-flow', [AccountingReportController::class, 'cashFlow'])->name('cash-flow');
                    Route::get('/cash-flow/export/pdf', [AccountingReportController::class, 'exportCashFlowPdf'])->name('cash-flow.export-pdf');
                    Route::get('/cash-flow/export/csv', [AccountingReportController::class, 'exportCashFlowCsv'])->name('cash-flow.export-csv');
                    Route::get('/outstanding', [AccountingReportController::class, 'outstanding'])->name('outstanding');
                    Route::get('/outstanding/export/pdf', [AccountingReportController::class, 'exportOutstandingPdf'])->name('outstanding.export-pdf');
                    Route::get('/outstanding/export/csv', [AccountingReportController::class, 'exportOutstandingCsv'])->name('outstanding.export-csv');
                });

                // Accounting Years
                Route::prefix('accounting/years')->name('accounting.years.')->group(function () {
                    Route::get('/', [AccountingYearController::class, 'index'])->name('index');
                    Route::get('/create', [AccountingYearController::class, 'create'])->name('create');
                    Route::post('/', [AccountingYearController::class, 'store'])->name('store');
                    Route::post('/{year}/set-current', [AccountingYearController::class, 'setCurrent'])->name('set-current');
                    Route::post('/{year}/lock', [AccountingYearController::class, 'lock'])->name('lock');
                });

                // Expenses
                Route::get('/expenses/export', [ExpenseController::class, 'export'])->name('expenses.export');
                Route::resource('expenses', ExpenseController::class);
                Route::resource('expense-categories', ExpenseCategoryController::class);

                // Capital Amounts
                Route::resource('capital-amounts', CapitalAmountController::class);

                // Business Loans & Liabilities
                Route::post('/loans/{id}/repay', [LoanController::class, 'repay'])->name('loans.repay');
                Route::resource('loans', LoanController::class);

                // Income (Auto-generated from sales - no create/edit)
                Route::get('/income', [IncomeController::class, 'index'])->name('income.index');
                Route::post('/income/verify-pin', [IncomeController::class, 'verifyPin'])->name('income.verify-pin');
                Route::get('/income/export', [IncomeController::class, 'export'])->name('income.export');
            });

            // Reports
            Route::middleware('permission:reports.view')->group(function () {
                Route::get('/reports', [ReportsHubController::class, 'index'])->name('reports.index');
                Route::get('/reports/warehouse-stock', [StockReportController::class, 'warehouseStock'])->name('reports.warehouse-stock');
                Route::get('/reports/warehouse-stock/export', [StockReportController::class, 'exportWarehouseStock'])->name('reports.warehouse-stock.export');
                Route::get('/reports/warehouse-stock/export/csv', [StockReportController::class, 'exportWarehouseStockCsv'])->name('reports.warehouse-stock.export-csv');
                Route::get('/reports/product', [StockReportController::class, 'productReport'])->name('reports.product');
                Route::get('/reports/product/export/pdf', [StockReportController::class, 'exportProductReportPdf'])->name('reports.product.export-pdf');
                Route::get('/reports/product/export/csv', [StockReportController::class, 'exportProductReportCsv'])->name('reports.product.export-csv');
                Route::get('/reports/product/{product}', [StockReportController::class, 'productReportShow'])->name('reports.product.show');
                Route::get('/reports/product/{product}/export/pdf', [StockReportController::class, 'exportProductReportShowPdf'])->name('reports.product.show.export-pdf');
                Route::get('/reports/product/{product}/export/csv', [StockReportController::class, 'exportProductReportShowCsv'])->name('reports.product.show.export-csv');
                Route::get('/reports/cogs', [StockReportController::class, 'cogsReport'])->name('reports.cogs');
                Route::get('/reports/cogs/export', [StockReportController::class, 'exportCogsReportPdf'])->name('reports.cogs.export');
                Route::get('/reports/cogs/export/csv', [StockReportController::class, 'exportCogsReportCsv'])->name('reports.cogs.export-csv');
                Route::get('/reports/sales', [StockReportController::class, 'salesReport'])->name('reports.sales');
                Route::post('/reports/sales/verify-pdf-pin', [StockReportController::class, 'verifySalesReportPdfPin'])->name('reports.sales.verify-pdf-pin');
                Route::get('/reports/sales/export', [StockReportController::class, 'exportSalesReport'])->name('reports.sales.export');
                Route::get('/reports/sales/export/csv', [StockReportController::class, 'exportSalesReportCsv'])->name('reports.sales.export-csv');
                Route::get('/reports/purchase', [StockReportController::class, 'purchaseReport'])->name('reports.purchase');
                Route::post('/reports/purchase/verify-pdf-pin', [StockReportController::class, 'verifyPurchaseReportPdfPin'])->name('reports.purchase.verify-pdf-pin');
                Route::get('/reports/purchase/export', [StockReportController::class, 'exportPurchaseReport'])->name('reports.purchase.export');
                Route::get('/reports/purchase/export/csv', [StockReportController::class, 'exportPurchaseReportCsv'])->name('reports.purchase.export-csv');
                Route::get('/reports/stock-ageing', [StockReportController::class, 'stockAgeingReport'])->name('reports.stock-ageing');
                Route::get('/reports/stock-ageing/export', [StockReportController::class, 'exportStockAgeingReportPdf'])->name('reports.stock-ageing.export');
                Route::get('/reports/stock-ageing/export/csv', [StockReportController::class, 'exportStockAgeingReportCsv'])->name('reports.stock-ageing.export-csv');
                Route::get('/reports/purchase-vs-sale', [StockReportController::class, 'purchaseVsSaleReport'])->name('reports.purchase-vs-sale');
                Route::get('/reports/purchase-vs-sale/export/pdf', [StockReportController::class, 'exportPurchaseVsSalePdf'])->name('reports.purchase-vs-sale.export-pdf');
                Route::get('/reports/purchase-vs-sale/export/csv', [StockReportController::class, 'exportPurchaseVsSaleCsv'])->name('reports.purchase-vs-sale.export-csv');
                Route::get('/reports/product-performance', [StockReportController::class, 'productPerformanceReport'])->name('reports.product-performance');
                Route::get('/reports/product-performance/export/pdf', [StockReportController::class, 'exportProductPerformancePdf'])->name('reports.product-performance.export-pdf');
                Route::get('/reports/product-performance/export/csv', [StockReportController::class, 'exportProductPerformanceCsv'])->name('reports.product-performance.export-csv');
                Route::get('/reports/single-product-profit', [StockReportController::class, 'singleProductProfitReport'])->name('reports.single-product-profit');
                Route::get('/reports/single-product-profit/export/pdf', [StockReportController::class, 'exportSingleProductProfitPdf'])->name('reports.single-product-profit.export-pdf');
                Route::get('/reports/single-product-profit/export/csv', [StockReportController::class, 'exportSingleProductProfitCsv'])->name('reports.single-product-profit.export-csv');
                Route::get('/reports/single-product-profit/{product}', [StockReportController::class, 'singleProductProfitShow'])->name('reports.single-product-profit.show');
                Route::get('/reports/single-product-profit/{product}/export/pdf', [StockReportController::class, 'exportSingleProductProfitShowPdf'])->name('reports.single-product-profit.show.export-pdf');
                Route::get('/reports/single-product-profit/{product}/export/csv', [StockReportController::class, 'exportSingleProductProfitShowCsv'])->name('reports.single-product-profit.show.export-csv');
                Route::get('/reports/todays-profit', [ProfitReportController::class, 'index'])->name('reports.todays-profit');
                Route::get('/reports/todays-profit/data', [ProfitReportController::class, 'data'])->name('reports.todays-profit.data');
                Route::get('/reports/todays-profit/export/pdf', [ProfitReportController::class, 'exportPdf'])->name('reports.todays-profit.export-pdf');
                Route::get('/reports/todays-profit/export/csv', [ProfitReportController::class, 'exportCsv'])->name('reports.todays-profit.export-csv');
                Route::get('/reports/top-customers-staff', [StockReportController::class, 'topCustomersStaffReport'])->name('reports.top-customers-staff');
                Route::get('/reports/top-customers-staff/export/pdf', [StockReportController::class, 'exportTopCustomersStaffPdf'])->name('reports.top-customers-staff.export-pdf');
                Route::get('/reports/top-customers-staff/export/csv', [StockReportController::class, 'exportTopCustomersStaffCsv'])->name('reports.top-customers-staff.export-csv');
                Route::get('/reports/gdpr', [GdprController::class, 'index'])->name('reports.gdpr');
                Route::get('/reports/gdpr/search', [GdprController::class, 'search'])->name('reports.gdpr.search');
                Route::get('/reports/gdpr/export/{customer}', [GdprController::class, 'export'])->name('reports.gdpr.export');
                Route::get('/reports/gdpr/export-pdf/{customer}', [GdprController::class, 'exportPdf'])->name('reports.gdpr.export-pdf');
                Route::get('/reports/gdpr/prepare-delete/{customer}', [GdprController::class, 'prepareDelete'])->name('reports.gdpr.prepare-delete');
                Route::get('/reports/gdpr/verify-delete', [GdprController::class, 'verifyDeletePin'])->name('reports.gdpr.verify-delete');
                Route::post('/reports/gdpr/delete', [GdprController::class, 'delete'])->name('reports.gdpr.delete');
                Route::get('/reports/scheduled-reports', [ScheduledReportController::class, 'index'])->name('reports.scheduled-reports.index');
                Route::get('/reports/scheduled-reports/create', [ScheduledReportController::class, 'create'])->name('reports.scheduled-reports.create');
                Route::post('/reports/scheduled-reports', [ScheduledReportController::class, 'store'])->name('reports.scheduled-reports.store');
                Route::get('/reports/scheduled-reports/{scheduledReport}/edit', [ScheduledReportController::class, 'edit'])->name('reports.scheduled-reports.edit');
                Route::put('/reports/scheduled-reports/{scheduledReport}', [ScheduledReportController::class, 'update'])->name('reports.scheduled-reports.update');
                Route::post('/reports/scheduled-reports/{scheduledReport}/send-now', [ScheduledReportController::class, 'sendNow'])->name('reports.scheduled-reports.send-now');
                Route::delete('/reports/scheduled-reports/{scheduledReport}', [ScheduledReportController::class, 'destroy'])->name('reports.scheduled-reports.destroy');
            });

            // Settings - Manager PIN (more specific routes first)
            Route::middleware('permission:settings.manage')->group(function () {
                Route::get('/settings/manager-pin', [ManagerPinController::class, 'settings'])->name('settings.manager-pin');
                Route::put('/settings/manager-pin', [ManagerPinController::class, 'updateSettings'])->name('settings.manager-pin.update');
                Route::get('/settings/manager-pin/logs', [ManagerPinController::class, 'logs'])->name('settings.manager-pin.logs');

                // Settings - User Settings (general settings route after specific routes)
                Route::get('/settings', [UserSettingsController::class, 'index'])->name('settings.index');
                Route::put('/settings', [UserSettingsController::class, 'update'])->name('settings.update');
                Route::post('/settings/store-settings', [UserSettingsController::class, 'updateStoreSettings'])->name('settings.store-settings');
                Route::post('/settings/store-profile', [UserSettingsController::class, 'updateStoreProfile'])->name('settings.store-profile');
                Route::post('/settings/invoice-colors', [UserSettingsController::class, 'updateInvoiceColors'])->name('settings.invoice-colors');
                Route::get('/settings/system-status', [SystemStatusController::class, 'index'])->name('settings.system-status');
                Route::prefix('settings/git-deploy')->name('settings.git-deploy.')->group(function () {
                    Route::get('/', [\App\Modules\Settings\UI\WEB\Controllers\StandaloneGitDeploymentController::class, 'index'])->name('index');
                    Route::get('/status', [\App\Modules\Settings\UI\WEB\Controllers\StandaloneGitDeploymentController::class, 'status'])->name('status');
                    Route::get('/history', [\App\Modules\Settings\UI\WEB\Controllers\StandaloneGitDeploymentController::class, 'history'])->name('history');
                    Route::post('/verify-auth', [\App\Modules\Settings\UI\WEB\Controllers\StandaloneGitDeploymentController::class, 'verifyAuth'])->middleware('throttle:5,1')->name('verify-auth');
                    Route::post('/deploy-key/generate', [\App\Modules\Settings\UI\WEB\Controllers\StandaloneGitDeploymentController::class, 'generateDeployKey'])->name('deploy-key.generate');
                    Route::post('/repository/connect', [\App\Modules\Settings\UI\WEB\Controllers\StandaloneGitDeploymentController::class, 'connectRepository'])->name('repository.connect');
                    Route::post('/fetch', [\App\Modules\Settings\UI\WEB\Controllers\StandaloneGitDeploymentController::class, 'fetch'])->name('fetch');
                    Route::post('/pull', [\App\Modules\Settings\UI\WEB\Controllers\StandaloneGitDeploymentController::class, 'pull'])->name('pull');
                    Route::post('/rollback', [\App\Modules\Settings\UI\WEB\Controllers\StandaloneGitDeploymentController::class, 'rollback'])->name('rollback');
                });
                Route::get('/settings/read-only-compliance', [ReadOnlyComplianceController::class, 'index'])->name('settings.read-only-compliance');
                Route::post('/settings/read-only-compliance/toggle', [ReadOnlyComplianceController::class, 'toggle'])->name('settings.read-only-compliance.toggle');
                Route::get('/settings/two-factor', [TwoFactorAuthController::class, 'index'])->name('settings.two-factor');
                Route::post('/settings/two-factor/setup', [TwoFactorAuthController::class, 'setup'])->name('settings.two-factor.setup');
                Route::post('/settings/two-factor/confirm', [TwoFactorAuthController::class, 'confirm'])->name('settings.two-factor.confirm');
                Route::post('/settings/two-factor/disable', [TwoFactorAuthController::class, 'disable'])->name('settings.two-factor.disable');
                Route::post('/settings/two-factor/regenerate', [TwoFactorAuthController::class, 'regenerateRecoveryCodes'])->name('settings.two-factor.regenerate');
                Route::get('/settings/login-security', [LoginSecurityController::class, 'index'])->name('settings.login-security');
                Route::post('/settings/login-security/toggle', [LoginSecurityController::class, 'toggleNotify'])->name('settings.login-security.toggle');
                Route::get('/settings/notifications', [NotificationSettingsController::class, 'index'])->name('settings.notifications');
                Route::post('/settings/notifications/email', [NotificationSettingsController::class, 'updateEmail'])->name('settings.notifications.email');
                Route::post('/settings/notifications/test-email', [NotificationSettingsController::class, 'sendTestEmail'])->name('settings.notifications.test-email');
                Route::post('/settings/notifications/sms', [NotificationSettingsController::class, 'updateSms'])->name('settings.notifications.sms');
                Route::post('/settings/notifications/test-sms', [NotificationSettingsController::class, 'sendTestSms'])->name('settings.notifications.test-sms');
                Route::post('/settings/notifications/whatsapp', [NotificationSettingsController::class, 'updateWhatsApp'])->name('settings.notifications.whatsapp');
                Route::post('/settings/notifications/test-whatsapp', [NotificationSettingsController::class, 'sendTestWhatsApp'])->name('settings.notifications.test-whatsapp');
                Route::post('/settings/notifications/rules', [NotificationSettingsController::class, 'updateNotificationRules'])->name('settings.notifications.rules');
                Route::post('/settings/notifications/daily-summary-test', [NotificationSettingsController::class, 'sendTestDailySummarySms'])->name('settings.notifications.daily-summary-test');
                Route::get('/settings/subscription', [TenantSubscriptionController::class, 'index'])->name('settings.subscription.index');
                Route::get('/settings/subscription/upgrade', [TenantSubscriptionController::class, 'upgrade'])->name('settings.subscription.upgrade');
                Route::post('/settings/subscription/change-plan', [TenantSubscriptionController::class, 'changePlan'])->name('settings.subscription.change-plan');
                Route::get('/settings/subscription/pay-invoice/{id}', [TenantSubscriptionController::class, 'payInvoice'])->name('settings.subscription.pay-invoice');
                Route::get('/settings/subscription/invoices/{id}/print', [TenantSubscriptionController::class, 'printInvoice'])->name('settings.subscription.print-invoice');
                Route::get('/settings/sms-wallet', [TenantSmsWalletController::class, 'index'])->name('settings.sms-wallet.index');
                Route::post('/settings/sms-wallet/recharge', [TenantSmsWalletController::class, 'recharge'])->name('settings.sms-wallet.recharge');
                Route::post('/settings/addons/purchase', [TenantSmsWalletController::class, 'purchaseAddon'])->name('settings.addons.purchase');
                Route::get('/settings/image-wallet', [TenantImageWalletController::class, 'index'])->name('settings.image-wallet.index');
                Route::post('/settings/image-wallet/recharge', [TenantImageWalletController::class, 'recharge'])->name('settings.image-wallet.recharge');
                Route::get('/settings/backup-restore', [BackupRestoreController::class, 'index'])->name('settings.backup-restore');
                Route::get('/settings/backup-restore/download/full', [BackupRestoreController::class, 'downloadFull'])->name('settings.backup-restore.download.full');
                Route::get('/settings/backup-restore/download/database', [BackupRestoreController::class, 'downloadDatabase'])->name('settings.backup-restore.download.database');
                Route::get('/settings/backup-restore/download/media', [BackupRestoreController::class, 'downloadMedia'])->name('settings.backup-restore.download.media');
                Route::get('/settings/backup-restore/download', [BackupRestoreController::class, 'download'])->name('settings.backup-restore.download');
                Route::post('/settings/backup-restore/restore', [BackupRestoreController::class, 'restore'])->name('settings.backup-restore.restore');
                Route::post('/settings/backup-restore/remote-config', [BackupRestoreController::class, 'saveRemoteConfig'])->name('settings.backup-restore.remote-config');
                Route::post('/settings/backup-restore/test-remote', [BackupRestoreController::class, 'testRemoteConnection'])->name('settings.backup-restore.test-remote');
                Route::post('/settings/backup-restore/sync-remote', [BackupRestoreController::class, 'syncToRemote'])->name('settings.backup-restore.sync-remote');
                Route::get('/settings/backup-restore/gdrive/redirect', [BackupRestoreController::class, 'redirectToGoogleDrive'])->name('settings.backup-restore.gdrive.redirect');
                Route::get('/settings/backup-restore/gdrive/callback', [BackupRestoreController::class, 'handleGoogleDriveCallback'])->name('settings.backup-restore.gdrive.callback');
                Route::post('/settings/backup-restore/gdrive/disconnect', [BackupRestoreController::class, 'disconnectGoogleDrive'])->name('settings.backup-restore.gdrive.disconnect');
                Route::get('/settings/woocommerce', [WooCommerceIntegrationController::class, 'index'])->name('settings.woocommerce');
                Route::post('/settings/woocommerce/credentials', [WooCommerceIntegrationController::class, 'updateCredentials'])->name('settings.woocommerce.credentials');
                Route::post('/settings/woocommerce/test', [WooCommerceIntegrationController::class, 'testConnection'])->name('settings.woocommerce.test');
                Route::post('/settings/woocommerce/sync', [WooCommerceIntegrationController::class, 'syncNow'])->name('settings.woocommerce.sync');
                Route::post('/settings/woocommerce/resync-order', [WooCommerceIntegrationController::class, 'resyncOrder'])->name('settings.woocommerce.resync-order');
                Route::post('/settings/woocommerce/webhook-secret/regenerate', [WooCommerceIntegrationController::class, 'regenerateWebhookSecret'])->name('settings.woocommerce.webhook-secret.regenerate');
                Route::post('/settings/woocommerce/disconnect', [WooCommerceIntegrationController::class, 'disconnect'])->name('settings.woocommerce.disconnect');
                Route::get('/settings/accounting-sync', [AccountingSyncController::class, 'index'])->name('settings.accounting-sync');
                Route::get('/accounting-sync/{provider}/redirect', [AccountingSyncController::class, 'redirect'])->name('settings.accounting-sync.redirect');
                Route::get('/accounting-sync/{provider}/callback', [AccountingSyncController::class, 'callback'])->name('settings.accounting-sync.callback');
                Route::post('/settings/accounting-sync/credentials', [AccountingSyncController::class, 'updateCredentials'])->name('settings.accounting-sync.credentials');
                Route::post('/accounting-sync/{provider}/sync', [AccountingSyncController::class, 'syncNow'])->name('settings.accounting-sync.sync');
                Route::post('/accounting-sync/{provider}/disconnect', [AccountingSyncController::class, 'disconnect'])->name('settings.accounting-sync.disconnect');
                Route::get('/settings/webhooks-api-keys', [WebhookController::class, 'index'])->name('settings.webhooks-api-keys');
                Route::post('/settings/webhooks-api-keys/api-keys', [ApiKeyController::class, 'store'])->name('settings.webhooks-api-keys.api-keys.store');
                Route::delete('/settings/webhooks-api-keys/api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])->name('settings.webhooks-api-keys.api-keys.destroy');
                Route::post('/settings/webhooks-api-keys/webhooks', [WebhookController::class, 'store'])->name('settings.webhooks-api-keys.webhooks.store');
                Route::get('/settings/webhooks-api-keys/webhooks/{webhook}/edit', [WebhookController::class, 'edit'])->name('settings.webhooks-api-keys.webhooks.edit');
                Route::put('/settings/webhooks-api-keys/webhooks/{webhook}', [WebhookController::class, 'update'])->name('settings.webhooks-api-keys.webhooks.update');
                Route::post('/settings/webhooks-api-keys/webhooks/{webhook}/rotate-secret', [WebhookController::class, 'rotateSecret'])->name('settings.webhooks-api-keys.webhooks.rotate-secret');
                Route::delete('/settings/webhooks-api-keys/webhooks/{webhook}', [WebhookController::class, 'destroy'])->name('settings.webhooks-api-keys.webhooks.destroy');

                // Local Payment Gateways (bKash, Nagad, Rocket, SSLCommerz)
                Route::get('/settings/payment-gateways', [PaymentGatewayController::class, 'index'])->name('payment-gateways.index');
                Route::get('/settings/payment-gateways/create', [PaymentGatewayController::class, 'create'])->name('payment-gateways.create');
                Route::post('/settings/payment-gateways', [PaymentGatewayController::class, 'store'])->name('payment-gateways.store');
                Route::get('/settings/payment-gateways/{id}', [PaymentGatewayController::class, 'show'])->name('payment-gateways.show');
                Route::get('/settings/payment-gateways/{id}/edit', [PaymentGatewayController::class, 'edit'])->name('payment-gateways.edit');
                Route::put('/settings/payment-gateways/{id}', [PaymentGatewayController::class, 'update'])->name('payment-gateways.update');
                Route::delete('/settings/payment-gateways/{id}', [PaymentGatewayController::class, 'destroy'])->name('payment-gateways.destroy');
                Route::post('/settings/payment-gateways/{id}/toggle-status', [PaymentGatewayController::class, 'toggleStatus'])->name('payment-gateways.toggle-status');
            });

            // Batches & Expiry Management - Specific routes must come before parameterized routes
            // Batches & Expiry
            Route::middleware('permission:inventory.view')->group(function () {
                Route::get('/batches', [BatchController::class, 'index'])->name('batches.index');
                Route::get('/batches/export/pdf', [BatchController::class, 'exportBatchesPdf'])->name('batches.export-pdf');
                Route::get('/batches/export/csv', [BatchController::class, 'exportBatchesCsv'])->name('batches.export-csv');
                Route::get('/batches/expiring', [BatchController::class, 'expiringReport'])->name('batches.expiring');
                Route::get('/batches/expiring/export/pdf', [BatchController::class, 'exportExpiringPdf'])->name('batches.expiring.export-pdf');
                Route::get('/batches/expiring/export/csv', [BatchController::class, 'exportExpiringCsv'])->name('batches.expiring.export-csv');
                Route::get('/batches/expired', [BatchController::class, 'expiredReport'])->name('batches.expired');
                Route::get('/batches/expired/export/pdf', [BatchController::class, 'exportExpiredPdf'])->name('batches.expired.export-pdf');
                Route::get('/batches/expired/export/csv', [BatchController::class, 'exportExpiredCsv'])->name('batches.expired.export-csv');
                Route::get('/batches/{id}', [BatchController::class, 'show'])->name('batches.show');
            });

            // Editing a batch's selling price changes what customers are charged, so it needs a
            // write permission rather than the read-only inventory.view above.
            Route::middleware('permission:inventory.adjust')->group(function () {
                Route::put('/batches/{id}/selling-price', [BatchController::class, 'updateSellingPrice'])->name('batches.update-selling-price');
            });

            // Stock Adjustments - Specific routes must come before parameterized routes
            // AJAX endpoints (requires inventory.view permission)
            Route::middleware('permission:inventory.view')->group(function () {
                Route::get('/adjustments/current-stock', [AdjustmentController::class, 'getCurrentStock'])->name('adjustments.current-stock');
                Route::get('/adjustments/search-products', [AdjustmentController::class, 'searchProducts'])->name('adjustments.search-products');
            });

            // Write routes (create, store, edit, update, destroy) - require inventory.adjust permission
            Route::middleware('permission:inventory.adjust')->group(function () {
                Route::get('/adjustments/opening-stock', [AdjustmentController::class, 'openingStockForm'])->name('adjustments.opening-stock.create');
                Route::post('/adjustments/opening-stock', [AdjustmentController::class, 'storeOpeningStock'])->name('adjustments.opening-stock.store');
                Route::get('/adjustments/opening-stock/status/{runId}', [AdjustmentController::class, 'checkOpeningStockStatus'])->name('adjustments.opening-stock.status');
                Route::get('/adjustments/create', [AdjustmentController::class, 'create'])->name('adjustments.create');
                Route::post('/adjustments', [AdjustmentController::class, 'store'])->name('adjustments.store');
                Route::get('/adjustments/{id}/edit', [AdjustmentController::class, 'edit'])->whereNumber('id')->name('adjustments.edit');
                Route::put('/adjustments/{id}', [AdjustmentController::class, 'update'])->whereNumber('id')->name('adjustments.update');
                Route::delete('/adjustments/{id}', [AdjustmentController::class, 'destroy'])->whereNumber('id')->name('adjustments.destroy');
            });

            // View routes (index and show) - require inventory.view permission
            // Note: show route must come after create/edit routes to avoid route conflicts
            Route::middleware('permission:inventory.view')->group(function () {
                Route::get('/adjustments', [AdjustmentController::class, 'index'])->name('adjustments.index');
                Route::get('/adjustments/{id}', [AdjustmentController::class, 'show'])->whereNumber('id')->name('adjustments.show');
                Route::get('/adjustments/{id}/preview', [AdjustmentController::class, 'preview'])->whereNumber('id')->name('adjustments.preview');
                Route::get('/adjustments/{id}/print', [AdjustmentController::class, 'print'])->whereNumber('id')->name('adjustments.print');
                Route::get('/adjustments/{id}/export', [AdjustmentController::class, 'export'])->whereNumber('id')->name('adjustments.export');
            });

            // Stock Transfers - modular workflow (source → destination warehouse)
            Route::middleware('permission:inventory.transfer')->group(function () {
                Route::post('/inventory/transfer', [TransferController::class, 'store'])->name('inventory.transfer.store');
            });

            // Product Warranty (create before {productWarranty} so /product-warranty/create matches)
            Route::middleware('permission:warranty.manage')->group(function () {
                Route::get('/product-warranty/create', [ProductWarrantyController::class, 'create'])->name('product-warranty.create');
                Route::post('/product-warranty', [ProductWarrantyController::class, 'store'])->name('product-warranty.store');
                Route::post('/product-warranty/{productWarranty}/return', [ProductWarrantyController::class, 'processReturn'])->name('product-warranty.process-return');
                Route::post('/product-warranty/{productWarranty}/receive-from-customer', [ProductWarrantyController::class, 'receiveFromCustomer'])->name('product-warranty.receive-from-customer');
                Route::post('/product-warranty/{productWarranty}/send-to-supplier', [ProductWarrantyController::class, 'sendToSupplier'])->name('product-warranty.send-to-supplier');
                Route::post('/product-warranty/{productWarranty}/mark-at-supplier', [ProductWarrantyController::class, 'markAtSupplier'])->name('product-warranty.mark-at-supplier');
                Route::post('/product-warranty/{productWarranty}/returned-from-supplier', [ProductWarrantyController::class, 'returnedFromSupplier'])->name('product-warranty.returned-from-supplier');
                Route::post('/product-warranty/{productWarranty}/notify-customer', [ProductWarrantyController::class, 'notifyCustomer'])->name('product-warranty.notify-customer');
                Route::post('/product-warranty/{productWarranty}/mark-collected', [ProductWarrantyController::class, 'markCollected'])->name('product-warranty.mark-collected');
            });
            Route::middleware('permission:warranty.view')->group(function () {
                Route::get('/product-warranty', [ProductWarrantyController::class, 'index'])->name('product-warranty.index');
                Route::get('/product-warranty/{productWarranty}/return', [ProductWarrantyController::class, 'returnForm'])->name('product-warranty.return');
                Route::get('/product-warranty/{productWarranty}', [ProductWarrantyController::class, 'show'])->name('product-warranty.show');
            });

            // Audit Logs
            Route::middleware('permission:audit-logs.view')->group(function () {
                Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
                Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
                Route::get('/audit-logs/{id}', [AuditLogController::class, 'show'])->whereNumber('id')->name('audit-logs.show');
            });

            // Cash Register Sessions - Specific routes must come before parameterized routes
            Route::middleware('permission:cash-register.view')->group(function () {
                Route::get('/cash-register', [CashRegisterController::class, 'index'])->name('cash-register.index');
            });
            Route::middleware('permission:cash-register.open')->group(function () {
                Route::get('/cash-register/create', [CashRegisterController::class, 'create'])->name('cash-register.create');
                Route::post('/cash-register', [CashRegisterController::class, 'store'])->name('cash-register.store');
            });
            Route::middleware('permission:cash-register.close')->group(function () {
                Route::get('/cash-register/{id}/close', [CashRegisterController::class, 'closeForm'])->name('cash-register.close-form');
                Route::post('/cash-register/{id}/close', [CashRegisterController::class, 'close'])->name('cash-register.close');
            });
            Route::middleware('permission:cash-register.view')->group(function () {
                Route::get('/cash-register/{id}', [CashRegisterController::class, 'show'])->name('cash-register.show');
            });

            // Bank Management (POS banks)
            Route::middleware('permission:cash-register.view')->group(function () {
                Route::get('/banks', [BankController::class, 'index'])->name('banks.index');
                Route::get('/banks/transaction-summary', [BankController::class, 'transactionSummary'])->name('banks.transaction-summary');
                Route::get('/banks/available-balance', [BankController::class, 'availableBalance'])->name('banks.available-balance');
                Route::get('/banks/create', [BankController::class, 'create'])->name('banks.create');
                Route::post('/banks', [BankController::class, 'store'])->name('banks.store');
                Route::get('/banks/{bank}', [BankController::class, 'show'])->name('banks.show');
                Route::get('/banks/{bank}/transactions', [BankController::class, 'transactions'])->name('banks.transactions');
                Route::post('/banks/fund-transfer', [BankController::class, 'storeFundTransfer'])->name('banks.store-fund-transfer');
                Route::post('/banks/cash-deposit', [BankController::class, 'storeCashDeposit'])->name('banks.store-cash-deposit');
                Route::post('/banks/cash-withdrawal', [BankController::class, 'storeCashWithdrawal'])->name('banks.store-cash-withdrawal');
                Route::post('/banks/add-cash', [BankController::class, 'storeAddCash'])->name('banks.store-add-cash');
                Route::post('/banks/remove-cash', [BankController::class, 'storeRemoveCash'])->name('banks.store-remove-cash');
                Route::get('/banks/{bank}/edit', [BankController::class, 'edit'])->name('banks.edit');
                Route::put('/banks/{bank}', [BankController::class, 'update'])->name('banks.update');
                Route::delete('/banks/{bank}', [BankController::class, 'destroy'])->name('banks.destroy');
            });

            // Receipt Templates
            Route::middleware('permission:settings.manage')->group(function () {
                Route::resource('receipt-templates', ReceiptTemplateController::class);
            });

            // Users Management
            Route::post('/users/sync-employees', [UserController::class, 'syncEmployees'])->name('users.sync-employees')->middleware('permission:roles.manage');
            Route::resource('users', UserController::class)->middleware('permission:roles.manage');
            Route::post('/users/{id}/assign-roles', [UserController::class, 'assignRoles'])->name('users.assign-roles')->middleware('permission:roles.manage');

            // Roles & Permissions
            Route::resource('roles', RoleController::class)->middleware('permission:roles.manage');
            Route::post('/roles/{id}/assign-user', [RoleController::class, 'assignUser'])->name('roles.assign-user')->middleware('permission:roles.manage');
            Route::post('/roles/{id}/remove-user', [RoleController::class, 'removeUser'])->name('roles.remove-user')->middleware('permission:roles.manage');
            Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index')->middleware('permission:roles.manage');

            // Secure verified document delivery endpoint (Zero-Trust signed URL or RBAC)
            Route::get('/secure-documents/{document}', SecureDocumentAccessController::class)
                ->name('tenant.storage.secure-document');

            // Serve build assets from central public directory
            Route::get('/build/{path}', function ($path) {
                $filePath = public_path("build/{$path}");
                if (file_exists($filePath)) {
                    $mimeType = mime_content_type($filePath);

                    return response()->file($filePath, ['Content-Type' => $mimeType]);
                }
                abort(404);
            })->where('path', '.*');

            // No SPA catch-all here on purpose. Every path the legacy React app can
            // render (/products, /customers, /sales-orders, ...) is already served by
            // the Blade routes above, so a '/{any}' fallback could only ever catch
            // URLs the SPA cannot render - turning an honest 404 into a blank shell
            // in dev and a Vite-manifest 500 in production. Unmatched tenant URLs
            // must 404.
        });
    });
});
