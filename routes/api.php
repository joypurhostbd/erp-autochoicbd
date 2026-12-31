<?php

use App\Modules\Accounting\UI\API\Controllers\PaymentWebhookController;
use App\Modules\Banking\UI\API\Controllers\CashRegisterController;
use App\Modules\Banking\UI\API\Controllers\PaymentController;
use App\Modules\Crm\UI\API\Controllers\CustomerController;
use App\Modules\Identity\UI\API\Controllers\AuthController;
use App\Modules\Integrations\UI\API\Controllers\PaymentGatewayController;
use App\Modules\Integrations\UI\WEB\Controllers\WooCommerceWebhookController;
use App\Modules\Inventory\UI\API\Controllers\StockLedgerController;
use App\Modules\Inventory\UI\API\Controllers\WarehouseController;
use App\Modules\Inventory\UI\WEB\Controllers\TransferController;
use App\Modules\Product\UI\API\Controllers\CategoryController;
use App\Modules\Product\UI\API\Controllers\ProductController;
use App\Modules\Purchase\UI\API\Controllers\PurchaseOrderController;
use App\Modules\Purchase\UI\API\Controllers\ReceiptController;
use App\Modules\Purchase\UI\API\Controllers\ReceiptTemplateController;
use App\Modules\Purchase\UI\API\Controllers\SupplierController;
use App\Modules\Reports\UI\API\Controllers\ProfitReportController;
use App\Modules\Reports\UI\API\Controllers\ReportsController;
use App\Modules\Sales\Actions\PosCheckoutAction;
use App\Modules\Sales\UI\API\Controllers\CouponController;
use App\Modules\Sales\UI\API\Controllers\POSController;
use App\Modules\Sales\UI\API\Controllers\SalesOrderController;
use App\Modules\SuperAdmin\UI\API\Controllers\CentralAuthApiController;
use App\Modules\SuperAdmin\UI\API\Controllers\CentralHeartbeatApiController;
use App\Modules\SuperAdmin\UI\API\Controllers\CentralImageWalletApiController;
use App\Modules\SuperAdmin\UI\API\Controllers\CentralSmsWalletApiController;
use App\Modules\SuperAdmin\UI\API\Controllers\CentralSubscriptionApiController;
use App\Modules\SuperAdmin\UI\API\Controllers\CentralSupportApiController;
use App\Ship\Middleware\AllowWebAuthForAPI;
use App\Ship\Middleware\ApiRateLimit;
use App\Ship\Middleware\AuthenticateCentralTenantApi;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
// Public read-only routes (storefront — product/category catalog only)
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{id}', [CategoryController::class, 'show']);

// WooCommerce inbound webhook — public, HMAC-authenticated, excluded from CSRF/auth.
Route::post('/webhooks/woocommerce', WooCommerceWebhookController::class)
    ->middleware([
        InitializeTenancyByDomain::class,
        'throttle:120,1',
    ]);

// Central Payment Gateway Webhooks (bKash, PipraPay, UddoktaPay)
Route::post('/v1/payments/webhook/{gateway}', [PaymentWebhookController::class, 'handle'])
    ->middleware('throttle:60,1');
// POS read routes (require tenant context so serial/IMEI and products are tenant-scoped)
Route::middleware([
    InitializeTenancyByDomain::class,
    'auth:sanctum',
])->group(function () {
    Route::get('/pos/lookup-by-code', [POSController::class, 'lookupByCode']);
    Route::get('/pos/product-by-serial', [POSController::class, 'getProductBySerial']);
    Route::get('/pos/products/{id}/available-serials', [POSController::class, 'getAvailableSerials']);
    Route::get('/pos/products/{id}/batches-preview', [POSController::class, 'getBatchesPreview']);
    Route::get('/pos/products/{id}', [POSController::class, 'getProduct']);
    Route::get('/pos/products', [POSController::class, 'searchProducts']);
    Route::get('/pos/customers/{customerId}/store-credit', [POSController::class, 'getCustomerStoreCredit']); // Backward compatibility
    Route::get('/pos/customers/{customerId}/wallet', [POSController::class, 'getCustomerWallet']);
});

// Sensitive business data routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Suppliers
    Route::get('/suppliers', [SupplierController::class, 'index']);
    Route::get('/suppliers/{id}', [SupplierController::class, 'show']);

    // Customers
    Route::get('/customers', [CustomerController::class, 'index']);
    Route::get('/customers/{id}', [CustomerController::class, 'show']);

    // Warehouses
    Route::get('/warehouses', [WarehouseController::class, 'index']);
    Route::get('/warehouses/{id}', [WarehouseController::class, 'show']);

    // Purchase Orders
    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index']);
    Route::get('/purchase-orders/{id}', [PurchaseOrderController::class, 'show']);

    // Sales Orders
    Route::get('/sales-orders', [SalesOrderController::class, 'index']);
    Route::get('/sales-orders/{id}', [SalesOrderController::class, 'show']);

    // Stock Ledger
    Route::get('/stock-ledger', [StockLedgerController::class, 'index']);
    Route::get('/stock-ledger/report', [StockLedgerController::class, 'stockReport']);

    // Reports
    Route::get('/reports/sales-summary', [ReportsController::class, 'salesSummary']);
    Route::get('/reports/stock', [ReportsController::class, 'stockReport']);
    Route::get('/reports/purchase-summary', [ReportsController::class, 'purchaseSummary']);
    Route::get('/reports/dashboard', [ReportsController::class, 'dashboard']);
    Route::get('/reports/product-performance', [ReportsController::class, 'productPerformance']);
    Route::get('/reports/profit', [ProfitReportController::class, 'index']);

    // Coupons
    Route::get('/coupons', [CouponController::class, 'index']);
    Route::get('/coupons/{id}', [CouponController::class, 'show']);

    // Payment Gateways
    Route::get('/payment-gateways', [PaymentGatewayController::class, 'index']);
    Route::get('/payment-gateways/{id}', [PaymentGatewayController::class, 'show']);

    // Payments
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::get('/payments/{id}', [PaymentController::class, 'show']);
});

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Stock Ledger - Current Stock (requires auth for tenant context)
    Route::get('/stock-ledger/current-stock', [StockLedgerController::class, 'getCurrentStock'])->middleware('permission:inventory.current-stock');

    // Products - Write operations
    Route::post('/products', [ProductController::class, 'store'])->middleware('permission:products.create');
    Route::put('/products/{id}', [ProductController::class, 'update'])->middleware('permission:products.edit');
    Route::post('/products/{id}/archive', [ProductController::class, 'archive'])->middleware('permission:products.edit');
    Route::delete('/products/{id}', [ProductController::class, 'destroy'])->middleware('permission:products.delete');

    // Categories - Write operations
    Route::post('/categories', [CategoryController::class, 'store'])->middleware('permission:categories.create');
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->middleware('permission:categories.edit');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->middleware('permission:categories.delete');

    // Suppliers - Write operations
    Route::post('/suppliers', [SupplierController::class, 'store'])->middleware('permission:suppliers.create');
    Route::put('/suppliers/{id}', [SupplierController::class, 'update'])->middleware('permission:suppliers.edit');
    Route::delete('/suppliers/{id}', [SupplierController::class, 'destroy'])->middleware('permission:suppliers.delete');

    // Customers - Write operations
    Route::post('/customers', [CustomerController::class, 'store'])->middleware('permission:customers.create');
    Route::put('/customers/{id}', [CustomerController::class, 'update'])->middleware('permission:customers.edit');
    Route::delete('/customers/{id}', [CustomerController::class, 'destroy'])->middleware('permission:customers.delete');

    // Warehouses - Write operations
    Route::post('/warehouses', [WarehouseController::class, 'store'])->middleware('permission:warehouses.create');
    Route::put('/warehouses/{id}', [WarehouseController::class, 'update'])->middleware('permission:warehouses.edit');
    Route::delete('/warehouses/{id}', [WarehouseController::class, 'destroy'])->middleware('permission:warehouses.delete');

    // Purchase Orders - Write operations
    Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->middleware('permission:purchase-orders.create');
    Route::put('/purchase-orders/{id}', [PurchaseOrderController::class, 'update'])->middleware('permission:purchase-orders.edit');
    Route::delete('/purchase-orders/{id}', [PurchaseOrderController::class, 'destroy'])->middleware('permission:purchase-orders.delete');
    Route::post('purchase-orders/{id}/approve', [PurchaseOrderController::class, 'approve'])->middleware('permission:purchase-orders.approve');
    Route::post('purchase-orders/{id}/cancel', [PurchaseOrderController::class, 'cancel'])->middleware('permission:purchase-orders.cancel');

    // Stock Ledger - Write operations
    Route::post('stock-ledger/adjust', [StockLedgerController::class, 'adjust'])->middleware('permission:inventory.adjust');
    Route::post('stock-ledger/transfer', [TransferController::class, 'store'])->middleware('permission:inventory.transfer');

    // Sales Orders - Write operations
    Route::post('/sales-orders', [SalesOrderController::class, 'store'])->middleware('permission:sales-orders.create');
    Route::put('/sales-orders/{id}', [SalesOrderController::class, 'update'])->middleware('permission:sales-orders.edit');
    Route::delete('/sales-orders/{id}', [SalesOrderController::class, 'destroy'])->middleware('permission:sales-orders.delete');
    Route::post('sales-orders/{id}/complete', [SalesOrderController::class, 'complete'])->middleware('permission:sales-orders.complete');
    Route::post('sales-orders/{id}/cancel', [SalesOrderController::class, 'cancel'])->middleware('permission:sales-orders.cancel');
    Route::post('sales-orders/{id}/void', [SalesOrderController::class, 'void'])->middleware('permission:sales-orders.void');
    Route::post('sales-orders/{id}/suspend', [SalesOrderController::class, 'suspend'])->middleware('permission:sales-orders.suspend');
    Route::post('sales-orders/{id}/resume', [SalesOrderController::class, 'resume'])->middleware('permission:sales-orders.resume');

    // Payments
    Route::post('/payments', [PaymentController::class, 'store'])->middleware('permission:payments.create');
    Route::put('/payments/{id}', [PaymentController::class, 'update'])->middleware('permission:payments.edit');
    Route::delete('/payments/{id}', [PaymentController::class, 'destroy'])->middleware('permission:payments.delete');
    Route::post('payments/{id}/update-status', [PaymentController::class, 'updateStatus'])->middleware('permission:payments.status');
    Route::post('payments/{id}/refund', [PaymentController::class, 'refund'])->middleware('permission:payments.refund');

    // Coupons - Write operations
    Route::post('/coupons', [CouponController::class, 'store'])->middleware('permission:coupons.create');
    Route::put('/coupons/{id}', [CouponController::class, 'update'])->middleware('permission:coupons.edit');
    Route::delete('/coupons/{id}', [CouponController::class, 'destroy'])->middleware('permission:coupons.delete');

    // Payment Gateways - Write operations
    Route::post('/payment-gateways', [PaymentGatewayController::class, 'store'])->middleware('permission:settings.manage');
    Route::put('/payment-gateways/{id}', [PaymentGatewayController::class, 'update'])->middleware('permission:settings.manage');
    Route::delete('/payment-gateways/{id}', [PaymentGatewayController::class, 'destroy'])->middleware('permission:settings.manage');

    // Cash Register Sessions
    Route::get('/cash-register/active', [CashRegisterController::class, 'active'])->middleware('permission:cash-register.view');
    Route::get('/cash-register', [CashRegisterController::class, 'index'])->middleware('permission:cash-register.view');
    Route::post('/cash-register/open', [CashRegisterController::class, 'open'])->middleware('permission:cash-register.open');
    Route::get('/cash-register/{id}', [CashRegisterController::class, 'show'])->middleware('permission:cash-register.view');
    Route::post('/cash-register/{id}/close', [CashRegisterController::class, 'close'])->middleware('permission:cash-register.close');

    // Receipts
    Route::get('/receipts/templates', [ReceiptController::class, 'templates'])->middleware('permission:receipt-templates.view');
    Route::get('/sales-orders/{id}/receipt', [ReceiptController::class, 'generate']);
    Route::get('/sales-orders/{id}/receipt/print', [ReceiptController::class, 'print']);
    Route::post('/sales-orders/{id}/receipt/email', [ReceiptController::class, 'email'])->middleware('permission:receipts.email');

});

// POS - Write operations (outside sanctum group to allow web session authentication)
// Allow web-authenticated users to access POS checkout (for web-based POS interface)
// Note: API routes need web middleware to access sessions and tenant context
Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    AllowWebAuthForAPI::class,
])->group(function () {
    Route::post('pos/checkout', PosCheckoutAction::class)->middleware('permission:pos.checkout');
    Route::post('coupons/validate', [CouponController::class, 'validateCoupon'])->middleware('permission:pos.discounts');
    Route::post('api.receipt-templates', [ReceiptTemplateController::class, 'store'])->middleware('permission:receipt-templates.create')->name('api.receipt-templates.store');
    Route::put('api.receipt-templates/{api_receipt_template}', [ReceiptTemplateController::class, 'update'])->middleware('permission:receipt-templates.edit')->name('api.receipt-templates.update');
    Route::delete('api.receipt-templates/{api_receipt_template}', [ReceiptTemplateController::class, 'destroy'])->middleware('permission:receipt-templates.delete')->name('api.receipt-templates.destroy');
});

/*
|--------------------------------------------------------------------------
| Central Master Platform API Gateway (Dedicated VPS Tenant Endpoints)
|--------------------------------------------------------------------------
*/
Route::prefix('v1/central')
    ->middleware([AuthenticateCentralTenantApi::class, ApiRateLimit::class.':120,1'])
    ->group(function () {
        // Image & AI Studio Wallet
        Route::get('image-wallet', [CentralImageWalletApiController::class, 'index']);
        Route::post('image-wallet/recharge', [CentralImageWalletApiController::class, 'recharge']);
        Route::post('image-wallet/deduct', [CentralImageWalletApiController::class, 'deduct']);
        Route::post('image-wallet/remove-background', [CentralImageWalletApiController::class, 'removeBackground']);

        // SMS Wallet & Dispatch
        Route::get('sms-wallet', [CentralSmsWalletApiController::class, 'index']);
        Route::post('sms-wallet/recharge', [CentralSmsWalletApiController::class, 'recharge']);
        Route::post('sms-wallet/send', [CentralSmsWalletApiController::class, 'send']);

        // Subscriptions, Plans & Invoices
        Route::get('subscription', [CentralSubscriptionApiController::class, 'index']);
        Route::post('subscription/change-plan', [CentralSubscriptionApiController::class, 'changePlan']);
        Route::post('subscription/addons/purchase', [CentralSubscriptionApiController::class, 'purchaseAddon']);
        Route::get('invoices/{id}', [CentralSubscriptionApiController::class, 'invoice']);

        // Support Helpdesk
        Route::post('support/request', [CentralSupportApiController::class, 'store']);

        // Telemetry Heartbeat & Quota Sync
        Route::post('heartbeat', [CentralHeartbeatApiController::class, 'sync']);

        // Platform Authentication & Impersonation Verification
        Route::post('auth/verify-super-admin', [CentralAuthApiController::class, 'verifySuperAdmin']);
        Route::post('auth/verify-partner-support', [CentralAuthApiController::class, 'verifyPartnerSupport']);
    });

/*
|--------------------------------------------------------------------------
| Signed GitHub Push Webhook (Auto-Deploy)
|--------------------------------------------------------------------------
*/
Route::post('webhooks/git-deploy', [\App\Ship\Deployment\Http\Controllers\GitDeployWebhookController::class, 'handle'])
    ->middleware('webhook.rate-limit')
    ->name('api.webhooks.git-deploy');
