<?php

declare(strict_types=1);

use App\Modules\Partner\UI\WEB\Controllers\PartnerAnalyticsController;
use App\Modules\Partner\UI\WEB\Controllers\PartnerAuthController;
use App\Modules\Partner\UI\WEB\Controllers\PartnerBrandingController;
use App\Modules\Partner\UI\WEB\Controllers\PartnerDashboardController;
use App\Modules\Partner\UI\WEB\Controllers\PartnerPackageController;
use App\Modules\Partner\UI\WEB\Controllers\PartnerStaffController;
use App\Modules\Partner\UI\WEB\Controllers\PartnerTenantController;
use App\Modules\Partner\UI\WEB\Controllers\PartnerWalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Partner / Reseller Control Plane Web Routes
|--------------------------------------------------------------------------
|
| Central routes for Partner Staff authentication and control plane management.
|
*/

// Public Authentication Routes
Route::middleware(['web', 'partner.context'])->group(function () {
    Route::get('/partner/login', [PartnerAuthController::class, 'showLoginForm'])->name('partner.login');
    Route::post('/partner/login', [PartnerAuthController::class, 'login'])->name('partner.login.post');
    Route::post('/partner/logout', [PartnerAuthController::class, 'logout'])->name('partner.logout');
});

// Protected Partner Portal Routes
Route::middleware(['web', 'partner.context', 'auth:partner', 'partner.active'])->group(function () {
    Route::redirect('/partner', '/partner/dashboard');
    Route::get('/partner/dashboard', [PartnerDashboardController::class, 'index'])->name('partner.dashboard');
    Route::get('/partner/analytics', [PartnerAnalyticsController::class, 'index'])->name('partner.analytics');

    // Customer Stores (Tenants)
    Route::prefix('/partner/tenants')->name('partner.tenants.')->group(function () {
        Route::get('/', [PartnerTenantController::class, 'index'])->name('index');
        Route::get('/create', [PartnerTenantController::class, 'create'])->name('create');
        Route::post('/', [PartnerTenantController::class, 'store'])->name('store');
        Route::get('/{tenant}', [PartnerTenantController::class, 'show'])->name('show');
        Route::post('/{tenant}/suspend', [PartnerTenantController::class, 'suspend'])->name('suspend');
        Route::post('/{tenant}/activate', [PartnerTenantController::class, 'activate'])->name('activate');
        Route::post('/{tenant}/change-package', [PartnerTenantController::class, 'changePackage'])->name('change-package');
        Route::post('/{tenant}/support', [PartnerTenantController::class, 'launchSupport'])->name('support');
    });

    // Packages Catalog & Assembly
    Route::prefix('/partner/packages')->name('partner.packages.')->group(function () {
        Route::get('/', [PartnerPackageController::class, 'index'])->name('index');
        Route::get('/create', [PartnerPackageController::class, 'create'])->name('create');
        Route::post('/', [PartnerPackageController::class, 'store'])->name('store');
        Route::get('/{package}/edit', [PartnerPackageController::class, 'edit'])->name('edit');
        Route::put('/{package}', [PartnerPackageController::class, 'update'])->name('update');
        Route::delete('/{package}', [PartnerPackageController::class, 'destroy'])->name('destroy');
    });

    // Prepaid Wholesale Wallet & Invoices
    Route::prefix('/partner/wallet')->name('partner.wallet.')->group(function () {
        Route::get('/', [PartnerWalletController::class, 'index'])->name('index');
        Route::post('/deposit', [PartnerWalletController::class, 'deposit'])->name('deposit');
    });

    // White-Label Branding & Domains
    Route::prefix('/partner/branding')->name('partner.branding.')->group(function () {
        Route::get('/', [PartnerBrandingController::class, 'index'])->name('index');
        Route::put('/', [PartnerBrandingController::class, 'update'])->name('update');
    });

    Route::prefix('/partner/domains')->name('partner.domains.')->group(function () {
        Route::post('/', [PartnerBrandingController::class, 'addDomain'])->name('store');
        Route::post('/{domain}/verify', [PartnerBrandingController::class, 'verifyDomain'])->name('verify');
        Route::post('/{domain}/primary', [PartnerBrandingController::class, 'setPrimaryDomain'])->name('primary');
        Route::delete('/{domain}', [PartnerBrandingController::class, 'deleteDomain'])->name('destroy');
    });

    // Staff Members Management
    Route::prefix('/partner/staff')->name('partner.staff.')->group(function () {
        Route::get('/', [PartnerStaffController::class, 'index'])->name('index');
        Route::post('/', [PartnerStaffController::class, 'store'])->name('store');
        Route::put('/{user}', [PartnerStaffController::class, 'update'])->name('update');
        Route::delete('/{user}', [PartnerStaffController::class, 'destroy'])->name('destroy');
    });
});
